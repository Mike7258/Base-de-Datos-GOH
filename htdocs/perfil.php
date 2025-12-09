<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$id_usuario = $_SESSION['id_usuario'];

// --- CARGAR REDES SOCIALES ---
$social_links = [];
$res_social = $conexion->query("SELECT plataforma, url FROM redes_sociales WHERE entidad_id = 1 AND entidad_tipo = 'usuario'");
while($row = $res_social->fetch_assoc()) { $social_links[$row['plataforma']] = $row['url']; }
function getLink($red, $links) { return isset($links[$red]) ? $links[$red] : '#'; }

// 1. DATOS DEL USUARIO
$sql_u = "SELECT * FROM usuarios WHERE usuario_id = $id_usuario";
$user = $conexion->query($sql_u)->fetch_assoc();

// 2. MI EQUIPO
$sql_e = "SELECT e.nombre_equipo, u.usuario_nombre as capitan 
          FROM equipo_miembros em 
          JOIN equipos e ON em.equipo_id = e.equipo_id 
          JOIN usuarios u ON e.capitan_id = u.usuario_id
          WHERE em.usuario_id = $id_usuario";
$equipo = $conexion->query($sql_e)->fetch_assoc();

// 3. MIS TORNEOS (CORREGIDO PARA EQUIPOS)
// Busca inscripciones directas (Usuario) O indirectas (Equipo)
$sql_t = "SELECT t.torneo_nombre, t.torneo_estado, t.torneo_fecha_inicio 
          FROM inscripciones i 
          JOIN torneos t ON i.torneo_id = t.torneo_id 
          WHERE i.usuario_id = $id_usuario 
          OR i.equipo_id IN (SELECT equipo_id FROM equipo_miembros WHERE usuario_id = $id_usuario)
          ORDER BY t.torneo_fecha_inicio DESC";
$mis_torneos = $conexion->query($sql_t);

// 4. MIS PAGOS
$sql_f = "SELECT f.*, t.torneo_nombre FROM facturas f JOIN torneos t ON f.torneo_id = t.torneo_id WHERE f.usuario_id = $id_usuario ORDER BY f.fecha_emision DESC";
$mis_facturas = $conexion->query($sql_f);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - TeamGOH</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-body: #0F0F12; --bg-card: #18181B; --primary: #8A2BE2; --text-main: #FFFFFF; --text-muted: #A1A1AA; --border: #3F3F46; --success: #10B981; }
        body { margin: 0; padding: 0; font-family: 'Inter', sans-serif; background-color: var(--bg-body); color: var(--text-main); }
        
        .navbar { height: 70px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 30px; background: var(--bg-card); }
        .container { max-width: 1000px; margin: 40px auto; padding: 0 20px; display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        
        .card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px; padding: 30px; margin-bottom: 30px; }
        
        .profile-header { text-align: center; }
        .avatar-circle { width: 100px; height: 100px; background: linear-gradient(45deg, var(--primary), #4F46E5); border-radius: 50%; margin: 0 auto 15px; display: flex; align-items: center; justify-content: center; font-size: 2.5em; font-weight: bold; color: white; }
        h2 { margin: 0; font-size: 1.5em; }
        .email { color: var(--text-muted); font-size: 0.9em; margin-bottom: 20px; display: block; }
        
        .stat-box { background: rgba(255,255,255,0.03); padding: 15px; border-radius: 8px; margin-top: 20px; text-align: left; }
        .stat-box strong { display: block; color: var(--text-muted); font-size: 0.8em; text-transform: uppercase; }
        
        h3 { border-bottom: 1px solid var(--border); padding-bottom: 10px; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 0.9em; }
        th { text-align: left; color: var(--text-muted); padding: 10px; border-bottom: 1px solid var(--border); }
        td { padding: 10px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 0.8em; font-weight: 600; }
        .badge.pendiente { background: rgba(245, 158, 11, 0.2); color: #F59E0B; }
        .badge.pagado { background: rgba(16, 185, 129, 0.2); color: var(--success); }
        
        .btn-back { color: var(--text-muted); text-decoration: none; display: flex; align-items: center; gap: 5px; transition: 0.2s; }
        .btn-back:hover { color: white; }

        /* Estilos Dropdown */
        .logo-wrapper { display: flex; align-items: center; gap: 10px; position: relative; cursor: pointer; height: 100%; }
        .dropdown-menu { position: absolute; top: 100%; left: 0; background: var(--bg-card); border: 1px solid var(--border); border-radius: 0 0 8px 8px; padding: 10px; width: 180px; display: none; box-shadow: 0 10px 20px rgba(0,0,0,0.5); z-index: 1000; }
        .logo-wrapper:hover .dropdown-menu { display: block; }
        .dropdown-item { display: flex; align-items: center; gap: 10px; color: var(--text-muted); text-decoration: none; padding: 10px; border-radius: 6px; font-size: 0.9em; }
        .dropdown-item:hover { background: rgba(138, 43, 226, 0.1); color: var(--primary); }
    </style>
</head>
<body>

    <div class="navbar">
        <div style="display:flex; align-items:center; gap:20px;">
            <a href="torneos.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Volver a Torneos</a>
            
            <div class="logo-wrapper">
                <img src="logo.png" height="40" onerror="this.style.display='none'">
                <div class="dropdown-menu">
                    <span style="display:block; padding:5px 10px; font-size:10px; text-transform:uppercase; color:#666;">Comunidad</span>
                    <a href="<?php echo getLink('Instagram', $social_links); ?>" target="_blank" class="dropdown-item"><i class="fa-brands fa-instagram"></i> Instagram</a>
                    <a href="<?php echo getLink('Discord', $social_links); ?>" target="_blank" class="dropdown-item"><i class="fa-brands fa-discord"></i> Discord</a>
                    <a href="<?php echo getLink('Twitter', $social_links); ?>" target="_blank" class="dropdown-item"><i class="fa-brands fa-twitter"></i> Twitter</a>
                </div>
            </div>
        </div>

        <a href="logout.php" style="color: #EF4444; text-decoration: none; font-weight: 600;">Cerrar Sesión</a>
    </div>

    <div class="container">
        <div>
            <div class="card profile-header">
                <div class="avatar-circle">
                    <?php echo strtoupper(substr($user['usuario_nombre'], 0, 1)); ?>
                </div>
                <h2><?php echo $user['usuario_nombre']; ?></h2>
                <span class="email"><?php echo $user['usuario_email']; ?></span>
                
                <div class="stat-box">
                    <strong><i class="fa-solid fa-shield-halved"></i> Equipo Actual</strong>
                    <div style="font-size: 1.1em; margin-top: 5px;">
                        <?php echo $equipo ? $equipo['nombre_equipo'] : "Sin equipo"; ?>
                    </div>
                    <?php if($equipo): ?>
                        <div style="font-size: 0.8em; color: var(--primary);">Capitán: <?php echo $equipo['capitan']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="stat-box">
                    <strong><i class="fa-solid fa-calendar-check"></i> Fecha Registro</strong>
                    <div style="margin-top: 5px;"><?php echo date("d/m/Y", strtotime($user['fecha_registro'])); ?></div>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <h3><i class="fa-solid fa-trophy"></i> Mis Torneos</h3>
                <?php if($mis_torneos->num_rows > 0): ?>
                    <table>
                        <tr><th>Torneo</th><th>Fecha</th><th>Estado</th></tr>
                        <?php while($row = $mis_torneos->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['torneo_nombre']; ?></td>
                            <td><?php echo date("d M Y", strtotime($row['torneo_fecha_inicio'])); ?></td>
                            <td style="text-transform: capitalize; color: var(--primary);"><?php echo $row['torneo_estado']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </table>
                <?php else: ?>
                    <p style="color: var(--text-muted); padding: 10px;">Aún no te has inscrito en ningún torneo.</p>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3><i class="fa-solid fa-file-invoice-dollar"></i> Historial de Pagos</h3>
                <?php if($mis_facturas->num_rows > 0): ?>
                    <table>
                        <tr><th>Torneo</th><th>Monto</th><th>Estado</th></tr>
                        <?php while($fac = $mis_facturas->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $fac['torneo_nombre']; ?></td>
                            <td>$<?php echo $fac['monto_total']; ?></td>
                            <td><span class="badge <?php echo $fac['estado']; ?>"><?php echo strtoupper($fac['estado']); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </table>
                <?php else: ?>
                    <p style="color: var(--text-muted); padding: 10px;">No hay facturas registradas.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>
</html>