<?php
session_start();
require 'conexion.php';

// 1. SEGURIDAD
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'admin') {
    header("Location: login.php");
    exit();
}

$mensaje = "";
$seccion = isset($_GET['ver']) ? $_GET['ver'] : 'inicio'; 
$busqueda = isset($_GET['q']) ? $conexion->real_escape_string($_GET['q']) : '';

// =========================================================
// 0. CARGAR REDES SOCIALES (DINÁMICO)
// =========================================================
$social_links = [];
// Buscamos las redes del admin (ID 1)
$sql_social = "SELECT plataforma, url FROM redes_sociales WHERE entidad_id = 1 AND entidad_tipo = 'usuario'";
$res_social = $conexion->query($sql_social);
while($row = $res_social->fetch_assoc()) {
    $social_links[$row['plataforma']] = $row['url'];
}
// Función auxiliar para no romper si falta una red
function getLink($red, $links) { return isset($links[$red]) ? $links[$red] : '#'; }


// =========================================================
// LÓGICA PHP (CRUDs)
// =========================================================

// --- GASTOS (NUEVO) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_gasto'])) {
    $desc = $_POST['descripcion'];
    $monto = $_POST['monto'];
    $fecha = date('Y-m-d H:i:s');
    $stmt = $conexion->prepare("INSERT INTO gastos (descripcion_gasto, monto_gasto, fecha_gasto) VALUES (?, ?, ?)");
    $stmt->bind_param("sds", $desc, $monto, $fecha);
    if($stmt->execute()) $mensaje = "<div class='toast success'>Gasto registrado.</div>";
    $stmt->close();
}
if (isset($_GET['borrar_gasto'])) {
    $conexion->query("DELETE FROM gastos WHERE gasto_id = " . $_GET['borrar_gasto']);
    $mensaje = "<div class='toast success'>Gasto eliminado.</div>";
}

// --- ACTUALIZAR ESTADO TORNEO ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar_estado_torneo'])) {
    $stmt = $conexion->prepare("UPDATE torneos SET torneo_estado = ? WHERE torneo_id = ?");
    $stmt->bind_param("si", $_POST['nuevo_estado'], $_POST['id_torneo']);
    if($stmt->execute()) $mensaje = "<div class='toast success'>Estado actualizado.</div>";
    $stmt->close();
}

// --- USUARIOS ---
if (isset($_GET['borrar_usuario'])) {
    if($_GET['borrar_usuario'] != 1 && $_GET['borrar_usuario'] != $_SESSION['id_usuario']) {
        $conexion->query("DELETE FROM usuarios WHERE usuario_id = " . $_GET['borrar_usuario']);
        $mensaje = "<div class='toast success'>Usuario eliminado.</div>";
    }
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_usuario'])) {
    $pass = password_hash($_POST['password_nuevo'], PASSWORD_DEFAULT);
    $stmt = $conexion->prepare("INSERT INTO usuarios (usuario_nombre, usuario_email, usuario_clave, rol) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $_POST['nombre_nuevo'], $_POST['email_nuevo'], $pass, $_POST['rol_nuevo']);
    try { if($stmt->execute()) $mensaje = "<div class='toast success'>Usuario creado.</div>"; } catch (Exception $e) { $mensaje = "<div class='toast error'>Error: Datos duplicados.</div>"; }
    $stmt->close();
}

// --- PATROCINADORES ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_patrocinador'])) {
    $stmt = $conexion->prepare("INSERT INTO patrocinadores (nombre_patrocinador, patrocinio) VALUES (?, ?)");
    $stmt->bind_param("ss", $_POST['nombre_patro'], $_POST['detalle_patro']);
    if ($stmt->execute()) $mensaje = "<div class='toast success'>Patrocinador registrado.</div>";
    $stmt->close();
}
if (isset($_GET['borrar_patrocinador'])) {
    $id_p = $_GET['borrar_patrocinador'];
    $conexion->query("UPDATE torneos SET patrocinador_id = NULL WHERE patrocinador_id = $id_p");
    $conexion->query("DELETE FROM patrocinadores WHERE patrocinador_id = $id_p");
    $mensaje = "<div class='toast success'>Patrocinador eliminado.</div>";
}

// --- JUEGOS ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_juego'])) {
    $stmt = $conexion->prepare("INSERT INTO juegos (nombre_juego, genero) VALUES (?, ?)");
    $stmt->bind_param("ss", $_POST['nombre_juego'], $_POST['genero_juego']);
    if ($stmt->execute()) $mensaje = "<div class='toast success'>Juego agregado.</div>";
    $stmt->close();
}

// --- TORNEOS (VINCULAR PATROCINADOR) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar_patrocinador_torneo'])) {
    $pid = ($_POST['patrocinador_id'] == '0') ? NULL : $_POST['patrocinador_id'];
    $stmt = $conexion->prepare("UPDATE torneos SET patrocinador_id = ? WHERE torneo_id = ?");
    $stmt->bind_param("ii", $pid, $_POST['id_torneo']);
    if ($stmt->execute()) $mensaje = "<div class='toast success'>Torneo actualizado.</div>";
    $stmt->close();
}

// --- EQUIPOS ---
if (isset($_GET['borrar_equipo'])) {
    $id_eq = $_GET['borrar_equipo'];
    $conexion->query("DELETE FROM equipo_miembros WHERE equipo_id = $id_eq");
    $conexion->query("DELETE FROM inscripciones WHERE equipo_id = $id_eq");
    $conexion->query("DELETE FROM equipos WHERE equipo_id = $id_eq");
    $mensaje = "<div class='toast success'>Equipo eliminado.</div>";
}

// --- INVENTARIO ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_item'])) {
    $stmt = $conexion->prepare("INSERT INTO inventario (nombre_inventario, stock_inventario) VALUES (?, ?)");
    $stmt->bind_param("si", $_POST['nombre_item'], $_POST['stock_inicial']);
    try { if($stmt->execute()) $mensaje = "<div class='toast success'>Producto agregado.</div>"; } catch(Exception $e){}
    $stmt->close();
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar_stock'])) {
    $cant = intval($_POST['cantidad_cambio']);
    if ($cant > 0) {
        $op = ($_POST['accion'] == 'restar') ? "-" : "+";
        $sql = "UPDATE inventario SET stock_inventario = stock_inventario $op ? WHERE inventario_id = ?";
        if($_POST['accion']=='restar') $sql .= " AND stock_inventario >= ?";
        
        $stmt = $conexion->prepare($sql);
        if($_POST['accion']=='restar') $stmt->bind_param("iii", $cant, $_POST['id_item'], $cant);
        else $stmt->bind_param("ii", $cant, $_POST['id_item']);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) $mensaje = "<div class='toast success'>Stock actualizado.</div>";
        else $mensaje = "<div class='toast error'>Error en stock.</div>";
        $stmt->close();
    }
}
if (isset($_GET['borrar_item'])) {
    $conexion->query("DELETE FROM inventario WHERE inventario_id = " . $_GET['borrar_item']);
    $mensaje = "<div class='toast success'>Producto eliminado.</div>";
}

// =========================================================
// CONSULTAS CON BUSCADOR
// =========================================================

// Usuarios
$sql_users = "SELECT * FROM usuarios";
if ($seccion == 'usuarios' && !empty($busqueda)) $sql_users .= " WHERE usuario_nombre LIKE '%$busqueda%' OR usuario_email LIKE '%$busqueda%'";
$res_usuarios = $conexion->query($sql_users);

// Torneos
$sql_torneos = "SELECT t.*, j.nombre_juego, p.nombre_patrocinador FROM torneos t JOIN juegos j ON t.juego_id = j.juego_id LEFT JOIN patrocinadores p ON t.patrocinador_id = p.patrocinador_id";
if ($seccion == 'torneos' && !empty($busqueda)) $sql_torneos .= " WHERE t.torneo_nombre LIKE '%$busqueda%' OR j.nombre_juego LIKE '%$busqueda%'";
$sql_torneos .= " ORDER BY t.torneo_id DESC";
$res_torneos = $conexion->query($sql_torneos);

// Juegos
$sql_juegos = "SELECT * FROM juegos";
if ($seccion == 'juegos' && !empty($busqueda)) $sql_juegos .= " WHERE nombre_juego LIKE '%$busqueda%' OR genero LIKE '%$busqueda%'";
$res_juegos = $conexion->query($sql_juegos);

// Finanzas (Facturas)
$sql_facturas = "SELECT f.*, u.usuario_nombre, t.torneo_nombre FROM facturas f JOIN usuarios u ON f.usuario_id = u.usuario_id JOIN torneos t ON f.torneo_id = t.torneo_id";
if ($seccion == 'facturas' && !empty($busqueda)) $sql_facturas .= " WHERE u.usuario_nombre LIKE '%$busqueda%' OR t.torneo_nombre LIKE '%$busqueda%'";
$sql_facturas .= " ORDER BY f.fecha_emision DESC";
$res_facturas = $conexion->query($sql_facturas);

// Inventario
$sql_inv = "SELECT * FROM inventario";
if ($seccion == 'inventario' && !empty($busqueda)) $sql_inv .= " WHERE nombre_inventario LIKE '%$busqueda%'";
$res_inventario = $conexion->query($sql_inv);

// Patrocinadores
$sql_patro = "SELECT * FROM patrocinadores";
if ($seccion == 'patrocinadores' && !empty($busqueda)) $sql_patro .= " WHERE nombre_patrocinador LIKE '%$busqueda%'";
$res_patrocinadores = $conexion->query($sql_patro);

// Equipos
$sql_equipos = "SELECT e.equipo_id, e.nombre_equipo, u.usuario_nombre as capitan, (SELECT COUNT(*) FROM equipo_miembros em WHERE em.equipo_id = e.equipo_id) as total_miembros FROM equipos e JOIN usuarios u ON e.capitan_id = u.usuario_id";
if ($seccion == 'equipos' && !empty($busqueda)) $sql_equipos .= " WHERE e.nombre_equipo LIKE '%$busqueda%'";
$res_equipos = $conexion->query($sql_equipos);

// Gastos
$sql_gastos = "SELECT * FROM gastos";
if ($seccion == 'gastos' && !empty($busqueda)) $sql_gastos .= " WHERE descripcion_gasto LIKE '%$busqueda%'";
$res_gastos = $conexion->query($sql_gastos . " ORDER BY fecha_gasto DESC");

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Admin - TeamGOH</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --bg-body: #0F0F12; --bg-panel: #18181B; --bg-card: #222226; --primary: #8A2BE2; --primary-hover: #9D4EDD; --text-main: #FFFFFF; --text-muted: #A1A1AA; --border: #3F3F46; --success: #10B981; --danger: #EF4444; --warning: #F59E0B; }
        body { margin: 0; padding: 0; font-family: 'Inter', sans-serif; background-color: var(--bg-body); color: var(--text-main); height: 100vh; display: flex; flex-direction: column; overflow: hidden; }
        .topbar { height: 70px; background-color: var(--bg-panel); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 30px; z-index: 100; box-shadow: 0 4px 20px rgba(0,0,0,0.5); }
        .logo-wrapper { display: flex; align-items: center; gap: 15px; cursor: pointer; height: 100%; position: relative; }
        .logo-img { height: 45px; width: auto; transition: transform 0.3s; }
        .logo-text-fallback { font-size: 20px; font-weight: 800; color: var(--primary); display: none; }
        .logo-wrapper:hover .logo-img { transform: scale(1.05); }
        
        .dropdown-menu { position: absolute; top: 100%; left: 0; background: var(--bg-card); border: 1px solid var(--border); border-radius: 0 0 8px 8px; padding: 10px; width: 200px; display: none; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5); z-index: 1000; }
        .logo-wrapper:hover .dropdown-menu { display: block; }
        .dropdown-item { display: flex; align-items: center; gap: 10px; color: var(--text-muted); text-decoration: none; padding: 12px; border-radius: 6px; font-size: 0.9em; transition: 0.2s; }
        .dropdown-item:hover { background: rgba(138, 43, 226, 0.1); color: var(--primary); }
        
        .nav-menu { display: flex; gap: 10px; background: rgba(255,255,255,0.03); padding: 5px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); }
        .nav-link { color: var(--text-muted); font-size: 18px; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; border-radius: 8px; text-decoration: none; transition: 0.2s; position: relative; }
        .nav-link:hover { background: rgba(255,255,255,0.1); color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 0 15px rgba(138, 43, 226, 0.4); }
        .nav-link:hover::after { content: attr(data-title); position: absolute; bottom: -35px; left: 50%; transform: translateX(-50%); background: #000; color: white; padding: 4px 8px; border-radius: 4px; font-size: 11px; white-space: nowrap; z-index: 1001; }
        
        .main-container { flex: 1; padding: 30px; overflow-y: auto; background-image: radial-gradient(circle at 10% 10%, rgba(138, 43, 226, 0.08) 0%, transparent 40%); }
        .card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px; padding: 30px; margin-bottom: 30px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border-bottom: 1px solid var(--border); padding-bottom: 15px; }
        .page-title { margin: 0; font-size: 1.5em; font-weight: 700; color: white; }
        
        .search-container { flex: 1; display: flex; justify-content: flex-end; margin-left: 20px;}
        .search-form { display: flex; gap: 8px; width: 100%; max-width: 300px; }
        .search-input { width: 100%; padding: 8px 12px; border-radius: 8px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); color: white; font-family: 'Inter', sans-serif; }
        .search-input:focus { border-color: var(--primary); outline: none; }
        
        .table-container { border-radius: 12px; overflow: hidden; border: 1px solid var(--border); }
        table { width: 100%; border-collapse: collapse; background: #1C1C20; }
        th { background: #27272A; color: var(--text-muted); font-weight: 600; text-transform: uppercase; font-size: 0.75em; letter-spacing: 1px; padding: 15px 20px; text-align: left; }
        td { padding: 15px 20px; border-bottom: 1px solid var(--border); font-size: 0.9em; color: var(--text-main); vertical-align: middle; }
        tr:hover { background: rgba(255,255,255,0.02); }
        
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end; }
        label { display: block; font-size: 0.8em; color: var(--text-muted); margin-bottom: 5px; }
        input, select { width: 100%; background: #18181B; border: 1px solid var(--border); color: white; padding: 12px; border-radius: 8px; font-family: 'Inter', sans-serif; box-sizing: border-box; }
        input:focus, select:focus { outline: none; border-color: var(--primary); }
        
        .btn { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 0.9em; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; justify-content: center; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-success { background: var(--success); color: white; }
        .btn-danger { background: rgba(239, 68, 68, 0.1); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); }
        .btn-danger:hover { background: var(--danger); color: white; }
        .btn-secondary { background: #666; color: white; }
        .btn-warning { background: rgba(245, 158, 11, 0.1); color: var(--warning); border: 1px solid rgba(245, 158, 11, 0.2); }
        
        .toast { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: 500; }
        .toast.success { background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: var(--success); }
        .toast.error { background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: var(--danger); }
        ::-webkit-scrollbar { width: 6px; } ::-webkit-scrollbar-track { background: var(--bg-body); } ::-webkit-scrollbar-thumb { background: #333; border-radius: 10px; }
    </style>
</head>
<body>

    <div class="topbar">
        <div class="logo-wrapper">
            <img src="logo.png" alt="TeamGOH" class="logo-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
            <span class="logo-text-fallback">TeamGOH</span>
            
            <div class="dropdown-menu">
                <span style="display:block; padding:5px 12px; font-size:10px; text-transform:uppercase; color:#666; letter-spacing:1px; margin-bottom: 5px;">Comunidad</span>
                
                <a href="<?php echo getLink('Instagram', $social_links); ?>" target="_blank" class="dropdown-item"><i class="fa-brands fa-instagram"></i> Instagram</a>
                <a href="<?php echo getLink('Discord', $social_links); ?>" target="_blank" class="dropdown-item"><i class="fa-brands fa-discord"></i> Discord</a>
                <a href="<?php echo getLink('Twitter', $social_links); ?>" target="_blank" class="dropdown-item"><i class="fa-brands fa-twitter"></i> Twitter</a>
            </div>
        </div>

        <div class="nav-menu">
            <a href="admin.php?ver=inicio" class="nav-link <?php echo $seccion=='inicio'?'active':''; ?>" data-title="Inicio"><i class="fa-solid fa-house"></i></a>
            
            <a href="https://drive.google.com/drive/folders/1NB64zHGvP_9j735Yk-wxgnNZtbeQNd0Z?usp=sharing" target="_blank" class="nav-link" data-title="Galería"><i class="fa-solid fa-image"></i></a>
            
            <a href="admin.php?ver=usuarios" class="nav-link <?php echo $seccion=='usuarios'?'active':''; ?>" data-title="Usuarios"><i class="fa-solid fa-users"></i></a>
            <a href="admin.php?ver=equipos" class="nav-link <?php echo $seccion=='equipos'?'active':''; ?>" data-title="Equipos"><i class="fa-solid fa-people-group"></i></a>
            <a href="admin.php?ver=juegos" class="nav-link <?php echo $seccion=='juegos'?'active':''; ?>" data-title="Juegos"><i class="fa-solid fa-gamepad"></i></a>
            <a href="admin.php?ver=patrocinadores" class="nav-link <?php echo $seccion=='patrocinadores'?'active':''; ?>" data-title="Patrocinadores"><i class="fa-solid fa-handshake"></i></a>
            <a href="admin.php?ver=torneos" class="nav-link <?php echo $seccion=='torneos'?'active':''; ?>" data-title="Torneos"><i class="fa-solid fa-trophy"></i></a>
            <a href="admin.php?ver=facturas" class="nav-link <?php echo $seccion=='facturas'?'active':''; ?>" data-title="Finanzas"><i class="fa-solid fa-file-invoice-dollar"></i></a>
            <a href="admin.php?ver=inventario" class="nav-link <?php echo $seccion=='inventario'?'active':''; ?>" data-title="Inventario"><i class="fa-solid fa-boxes-stacked"></i></a>
            <a href="admin.php?ver=gastos" class="nav-link <?php echo $seccion=='gastos'?'active':''; ?>" data-title="Gastos"><i class="fa-solid fa-money-bill-transfer"></i></a>
        </div>

        <a href="logout.php" class="btn btn-danger" style="padding: 8px 16px; font-size: 0.85em;"><i class="fa-solid fa-right-from-bracket"></i> Salir</a>
    </div>

    <div class="main-container">
        <?php echo $mensaje; ?>

        <?php if($seccion == 'inicio'): ?>
            <div style="text-align: center; padding: 60px 20px;">
                <h1 style="font-size: 4em; font-weight: 800; background: -webkit-linear-gradient(45deg, #fff, #aaa); -webkit-background-clip: text; -webkit-text-fill-color: transparent; margin-bottom: 10px;">Panel de Control</h1>
                <div style="display: flex; justify-content: center; gap: 30px; flex-wrap: wrap;">
                    <div class="card" style="width: 200px; text-align: center; border-top: 4px solid var(--primary);">
                        <i class="fa-solid fa-users" style="font-size: 2.5em; color: var(--primary); margin-bottom: 15px;"></i>
                        <h2 style="font-size: 3em; color: white; margin: 0; border: none;"><?php echo $res_usuarios->num_rows; ?></h2>
                        <span style="text-transform: uppercase; color: var(--text-muted); font-size: 0.8em;">Usuarios</span>
                    </div>
                    <div class="card" style="width: 200px; text-align: center; border-top: 4px solid #FFD700;">
                        <i class="fa-solid fa-trophy" style="font-size: 2.5em; color: #FFD700; margin-bottom: 15px;"></i>
                        <h2 style="font-size: 3em; color: white; margin: 0; border: none;"><?php echo $res_torneos->num_rows; ?></h2>
                        <span style="text-transform: uppercase; color: var(--text-muted); font-size: 0.8em;">Torneos</span>
                    </div>
                    <div class="card" style="width: 200px; text-align: center; border-top: 4px solid #EF4444;">
                        <i class="fa-solid fa-money-bill-wave" style="font-size: 2.5em; color: #EF4444; margin-bottom: 15px;"></i>
                        <h2 style="font-size: 3em; color: white; margin: 0; border: none;"><?php echo $res_gastos->num_rows; ?></h2>
                        <span style="text-transform: uppercase; color: var(--text-muted); font-size: 0.8em;">Gastos</span>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if($seccion == 'usuarios'): ?>
            <div class="card">
                <div class="page-header"><h2 class="page-title">Usuarios</h2>
                    <div class="search-container"><form method="GET"><input type="hidden" name="ver" value="usuarios"><input type="text" name="q" class="search-input" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>"><button class="btn btn-primary"><i class="fa-solid fa-search"></i></button></form></div>
                </div>
                <form method="POST" action="admin.php?ver=usuarios" class="form-grid" style="margin-bottom:30px;">
                    <input type="hidden" name="crear_usuario" value="1">
                    <div><input type="text" name="nombre_nuevo" placeholder="Usuario" required></div>
                    <div><input type="email" name="email_nuevo" placeholder="Email" required></div>
                    <div><input type="text" name="password_nuevo" placeholder="Clave" required></div>
                    <div><select name="rol_nuevo"><option value="usuario">Usuario</option><option value="admin">Admin</option></select></div>
                    <button class="btn btn-success" style="height:42px;width:100%;justify-content:center;">Crear</button>
                </form>
                <div class="table-container"><table><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Rol</th><th>Acción</th></tr>
                <?php while($u=$res_usuarios->fetch_assoc()): ?><tr><td>#<?php echo $u['usuario_id']; ?></td><td><?php echo $u['usuario_nombre']; ?></td><td><?php echo $u['usuario_email']; ?></td><td><?php echo strtoupper($u['rol']); ?></td><td><a href="admin.php?ver=usuarios&borrar_usuario=<?php echo $u['usuario_id']; ?>" class="btn btn-danger"><i class="fa-solid fa-trash"></i></a></td></tr><?php endwhile; ?></table></div>
            </div>
        <?php endif; ?>

        <?php if($seccion == 'equipos'): ?>
            <div class="card">
                <div class="page-header"><h2 class="page-title">Equipos</h2>
                    <div class="search-container"><form method="GET"><input type="hidden" name="ver" value="equipos"><input type="text" name="q" class="search-input" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>"><button class="btn btn-primary"><i class="fa-solid fa-search"></i></button></form></div>
                </div>
                <div class="table-container"><table><tr><th>Equipo</th><th>Capitán</th><th>Miembros</th><th>Acción</th></tr>
                <?php while($eq=$res_equipos->fetch_assoc()): ?><tr><td style="color:white;"><?php echo $eq['nombre_equipo']; ?></td><td><?php echo $eq['capitan']; ?></td><td><?php echo $eq['total_miembros']; ?></td><td><a href="admin.php?ver=equipos&borrar_equipo=<?php echo $eq['equipo_id']; ?>" class="btn btn-danger"><i class="fa-solid fa-trash"></i></a></td></tr><?php endwhile; ?></table></div>
            </div>
        <?php endif; ?>

        <?php if($seccion == 'patrocinadores'): ?>
            <div class="card">
                <div class="page-header"><h2 class="page-title">Patrocinadores</h2>
                    <div class="search-container"><form method="GET"><input type="hidden" name="ver" value="patrocinadores"><input type="text" name="q" class="search-input" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>"><button class="btn btn-primary"><i class="fa-solid fa-search"></i></button></form></div>
                </div>
                <form method="POST" action="admin.php?ver=patrocinadores" class="form-grid" style="margin-bottom:30px;">
                    <input type="hidden" name="crear_patrocinador" value="1">
                    <div><input type="text" name="nombre_patro" placeholder="Nombre" required></div>
                    <div><input type="text" name="detalle_patro" placeholder="Detalle" required></div>
                    <button class="btn btn-primary" style="height:42px;width:100%;justify-content:center;">Registrar</button>
                </form>
                <div class="table-container"><table><tr><th>Patrocinador</th><th>Detalle</th><th>Acción</th></tr>
                <?php while($p=$res_patrocinadores->fetch_assoc()): ?><tr><td style="color:white;"><?php echo $p['nombre_patrocinador']; ?></td><td><?php echo $p['patrocinio']; ?></td><td><a href="admin.php?ver=patrocinadores&borrar_patrocinador=<?php echo $p['patrocinador_id']; ?>" class="btn btn-danger"><i class="fa-solid fa-trash"></i></a></td></tr><?php endwhile; ?></table></div>
            </div>
        <?php endif; ?>

        <?php if($seccion == 'juegos'): ?>
            <div class="card">
                <div class="page-header"><h2 class="page-title">Juegos</h2>
                    <div class="search-container"><form method="GET"><input type="hidden" name="ver" value="juegos"><input type="text" name="q" class="search-input" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>"><button class="btn btn-primary"><i class="fa-solid fa-search"></i></button></form></div>
                </div>
                <form method="POST" action="admin.php?ver=juegos" class="form-grid" style="margin-bottom:30px;">
                    <input type="hidden" name="crear_juego" value="1">
                    <div><input type="text" name="nombre_juego" placeholder="Juego" required></div>
                    <div><input type="text" name="genero_juego" placeholder="Género" required></div>
                    <button class="btn btn-primary" style="height:42px;width:100%;justify-content:center;">Agregar</button>
                </form>
                <div class="table-container"><table><tr><th>Juego</th><th>Género</th></tr>
                <?php while($j=$res_juegos->fetch_assoc()): ?><tr><td style="color:white;"><?php echo $j['nombre_juego']; ?></td><td><?php echo $j['genero']; ?></td></tr><?php endwhile; ?></table></div>
            </div>
        <?php endif; ?>

        <?php if($seccion == 'torneos'): ?>
            <div class="card">
                <div class="page-header">
                    <h2 class="page-title">Torneos</h2>
                    <div class="search-container"><form method="GET"><input type="hidden" name="ver" value="torneos"><input type="text" name="q" class="search-input" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>"><button class="btn btn-primary"><i class="fa-solid fa-search"></i></button></form></div>
                    <a href="crear_torneo.php" class="btn btn-success">Nuevo</a>
                </div>
                <div class="table-container">
                    <table><tr><th>Torneo</th><th>Juego</th><th>Estado</th><th>Patrocinador</th><th>Gestión</th></tr>
                    <?php while($t=$res_torneos->fetch_assoc()): ?>
                    <tr>
                        <td style="color:white;font-weight:600;"><?php echo $t['torneo_nombre']; ?></td>
                        <td><?php echo $t['nombre_juego']; ?></td>
                        <td>
                            <form method="POST" action="admin.php?ver=torneos"><input type="hidden" name="actualizar_estado_torneo" value="1"><input type="hidden" name="id_torneo" value="<?php echo $t['torneo_id']; ?>">
                            <select name="nuevo_estado" onchange="this.form.submit()" style="padding:4px;font-size:0.85em;background:#222;color:white;border:1px solid #444;"><option value="registro" <?php echo ($t['torneo_estado']=='registro')?'selected':''; ?>>Registro</option><option value="activo" <?php echo ($t['torneo_estado']=='activo')?'selected':''; ?>>Activo</option><option value="finalizado" <?php echo ($t['torneo_estado']=='finalizado')?'selected':''; ?>>Finalizado</option></select></form>
                        </td>
                        <td>
                            <form method="POST" action="admin.php?ver=torneos" style="display:flex;gap:5px;"><input type="hidden" name="actualizar_patrocinador_torneo" value="1"><input type="hidden" name="id_torneo" value="<?php echo $t['torneo_id']; ?>">
                            <select name="patrocinador_id" style="padding:6px;font-size:0.85em;"><option value="0" style="color:#aaa;">-- Ninguno --</option>
                            <?php $res_patrocinadores->data_seek(0); while($pat=$res_patrocinadores->fetch_assoc()): $sel=($t['patrocinador_id']==$pat['patrocinador_id'])?'selected':''; ?>
                            <option value="<?php echo $pat['patrocinador_id']; ?>" <?php echo $sel; ?>><?php echo $pat['nombre_patrocinador']; ?></option><?php endwhile; ?>
                            </select><button class="btn btn-secondary" style="padding:6px 10px;"><i class="fa-solid fa-save"></i></button></form>
                        </td>
                        <td><a href="gestion_brackets.php?id=<?php echo $t['torneo_id']; ?>" class="btn btn-primary">Bracket</a></td>
                    </tr>
                    <?php endwhile; ?></table>
                </div>
            </div>
        <?php endif; ?>

        <?php if($seccion == 'facturas'): ?>
            <div class="card">
                <div class="page-header"><h2 class="page-title">Finanzas</h2>
                    <div class="search-container"><form method="GET"><input type="hidden" name="ver" value="facturas"><input type="text" name="q" class="search-input" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>"><button class="btn btn-primary"><i class="fa-solid fa-search"></i></button></form></div>
                </div>
                <div class="table-container"><table><tr><th>ID</th><th>Usuario</th><th>Torneo</th><th>Monto</th><th>Estado</th></tr>
                <?php while($f=$res_facturas->fetch_assoc()): ?><tr><td><?php echo $f['factura_id']; ?></td><td><?php echo $f['usuario_nombre']; ?></td><td>Inscripción: <?php echo $f['torneo_nombre']; ?></td><td style="color:white;">$<?php echo $f['monto_total']; ?></td><td><?php echo strtoupper($f['estado']); ?></td></tr><?php endwhile; ?></table></div>
            </div>
        <?php endif; ?>

        <?php if($seccion == 'gastos'): ?>
            <div class="card">
                <div class="page-header"><h2 class="page-title">Gastos</h2>
                    <div class="search-container"><form method="GET"><input type="hidden" name="ver" value="gastos"><input type="text" name="q" class="search-input" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>"><button class="btn btn-primary"><i class="fa-solid fa-search"></i></button></form></div>
                </div>
                <form method="POST" action="admin.php?ver=gastos" class="form-grid" style="margin-bottom:30px;">
                    <input type="hidden" name="crear_gasto" value="1">
                    <div style="grid-column: span 2;"><input type="text" name="descripcion" placeholder="Descripción" required></div>
                    <div><input type="number" step="0.01" name="monto" placeholder="Monto" required></div>
                    <button class="btn btn-danger" style="height:42px;width:100%;justify-content:center;">Registrar</button>
                </form>
                <div class="table-container"><table><tr><th>Descripción</th><th>Fecha</th><th>Monto</th><th>Acción</th></tr>
                <?php while($g=$res_gastos->fetch_assoc()): ?><tr><td style="color:white;"><?php echo $g['descripcion_gasto']; ?></td><td><?php echo date("d/m/Y", strtotime($g['fecha_gasto'])); ?></td><td style="color:#EF4444;">-$<?php echo $g['monto_gasto']; ?></td><td><a href="admin.php?ver=gastos&borrar_gasto=<?php echo $g['gasto_id']; ?>" class="btn btn-secondary"><i class="fa-solid fa-trash"></i></a></td></tr><?php endwhile; ?></table></div>
            </div>
        <?php endif; ?>

        <?php if($seccion == 'inventario'): ?>
            <div class="card">
                <div class="page-header"><h2 class="page-title">Inventario</h2>
                    <div class="search-container"><form method="GET"><input type="hidden" name="ver" value="inventario"><input type="text" name="q" class="search-input" placeholder="Buscar..." value="<?php echo htmlspecialchars($busqueda); ?>"><button class="btn btn-primary"><i class="fa-solid fa-search"></i></button></form></div>
                </div>
                <form method="POST" action="admin.php?ver=inventario" class="form-grid" style="margin-bottom:20px;">
                    <input type="hidden" name="crear_item" value="1">
                    <div><input type="text" name="nombre_item" placeholder="Producto" required></div>
                    <div><input type="number" name="stock_inicial" placeholder="Stock" required></div>
                    <button class="btn btn-success" style="height:42px;width:100%;justify-content:center;">Registrar</button>
                </form>
                <div class="table-container"><table><tr><th>Producto</th><th>Stock</th><th>Gestionar</th></tr>
                <?php while($inv=$res_inventario->fetch_assoc()): ?>
                <tr><td style="color:white;"><?php echo $inv['nombre_inventario']; ?></td><td><?php echo $inv['stock_inventario']; ?></td>
                <td><form method="POST" style="display:flex;gap:5px;justify-content:flex-end;"><input type="hidden" name="actualizar_stock" value="1"><input type="hidden" name="id_item" value="<?php echo $inv['inventario_id']; ?>"><input type="number" name="cantidad_cambio" style="width:60px;" placeholder="1"><button name="accion" value="sumar" class="btn btn-primary">+</button><button name="accion" value="restar" class="btn btn-warning">-</button><a href="admin.php?ver=inventario&borrar_item=<?php echo $inv['inventario_id']; ?>" class="btn btn-danger"><i class="fa-solid fa-trash"></i></a></form></td></tr>
                <?php endwhile; ?></table></div>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>