<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$id_usuario = $_SESSION['id_usuario'];
$mensaje = "";

// --- FUNCIÓN PARA VERIFICAR SI UN USUARIO YA JUEGA ESTE TORNEO ---
function verificarDisponibilidad($conn, $uid, $tid) {
    // 1. Revisar inscripción individual
    $sql1 = "SELECT inscripcion_id FROM inscripciones WHERE usuario_id = $uid AND torneo_id = $tid";
    if ($conn->query($sql1)->num_rows > 0) return false;

    // 2. Revisar si está en algún equipo que YA esté inscrito en este torneo
    $sql2 = "SELECT i.inscripcion_id 
             FROM inscripciones i 
             JOIN equipo_miembros em ON i.equipo_id = em.equipo_id 
             WHERE i.torneo_id = $tid AND em.usuario_id = $uid";
    if ($conn->query($sql2)->num_rows > 0) return false;

    return true; // Está libre
}

// ---------------------------------------------------------------------
// 1. INSCRIPCIÓN INDIVIDUAL
// ---------------------------------------------------------------------
if (isset($_POST['inscribir_individual'])) {
    $id_torneo = $_POST['torneo_id'];
    $costo = 10.00;

    if (!verificarDisponibilidad($conexion, $id_usuario, $id_torneo)) {
        $mensaje = "<div class='toast error'>⚠️ Ya estás inscrito en este torneo (Solo o en Equipo).</div>";
    } else {
        // Seed Auto-incremental
        $q = $conexion->query("SELECT COALESCE(MAX(inscripcion_seed), 0) + 1 as sig FROM inscripciones WHERE torneo_id = $id_torneo");
        $seed = $q->fetch_assoc()['sig'];

        $conexion->query("INSERT INTO inscripciones (usuario_id, torneo_id, inscripcion_seed) VALUES ($id_usuario, $id_torneo, $seed)");
        $conexion->query("INSERT INTO facturas (usuario_id, torneo_id, monto_total, estado) VALUES ($id_usuario, $id_torneo, $costo, 'pendiente')");
        $mensaje = "<div class='toast success'>✅ Inscripción exitosa. Seed #$seed.</div>";
    }
}

// ---------------------------------------------------------------------
// 2. INSCRIPCIÓN EQUIPO (CON VALIDACIÓN RIGUROSA)
// ---------------------------------------------------------------------
if (isset($_POST['inscribir_equipo'])) {
    $id_torneo = $_POST['torneo_id'];
    $nombre_equipo = trim($_POST['nombre_equipo']);
    $miembros_form = isset($_POST['miembros']) ? $_POST['miembros'] : [];
    $costo_equipo = 20.00;
    
    // VALIDACIÓN 1: ¿El Capitán ya juega?
    if (!verificarDisponibilidad($conexion, $id_usuario, $id_torneo)) {
        $mensaje = "<div class='toast error'>❌ Error: Tú ya estás inscrito en este torneo.</div>";
    } 
    // VALIDACIÓN 2: Nombre de equipo duplicado
    elseif ($conexion->query("SELECT * FROM equipos WHERE nombre_equipo = '$nombre_equipo'")->num_rows > 0) {
        $mensaje = "<div class='toast error'>❌ Error: El nombre de equipo '$nombre_equipo' ya existe.</div>";
    }
    else {
        // VALIDACIÓN 3: Verificar Miembros
        $ids_miembros = [];
        $errores = [];

        foreach ($miembros_form as $nombre_amigo) {
            $nombre_amigo = $conexion->real_escape_string($nombre_amigo);
            if (!empty($nombre_amigo)) {
                $res = $conexion->query("SELECT usuario_id FROM usuarios WHERE usuario_nombre = '$nombre_amigo'");
                if ($row = $res->fetch_assoc()) {
                    $uid_amigo = $row['usuario_id'];
                    // ¿El amigo ya juega?
                    if (!verificarDisponibilidad($conexion, $uid_amigo, $id_torneo)) {
                        $errores[] = "<b>$nombre_amigo</b> ya está inscrito en este torneo";
                    } else {
                        $ids_miembros[] = $uid_amigo; // Guardamos ID válido para insertar luego
                    }
                } else {
                    $errores[] = "Usuario <b>$nombre_amigo</b> no existe";
                }
            }
        }

        if (count($errores) > 0) {
            $mensaje = "<div class='toast error'>⛔ No se pudo crear: " . implode(", ", $errores) . ".</div>";
        } else {
            // --- TODO VÁLIDO: PROCEDEMOS A INSERTAR ---
            $conexion->begin_transaction(); // Iniciar transacción por seguridad
            try {
                // 1. Crear Equipo
                $stmt = $conexion->prepare("INSERT INTO equipos (nombre_equipo, capitan_id) VALUES (?, ?)");
                $stmt->bind_param("si", $nombre_equipo, $id_usuario);
                $stmt->execute();
                $id_equipo = $conexion->insert_id;

                // 2. Insertar Capitán en el equipo
                $conexion->query("INSERT INTO equipo_miembros (equipo_id, usuario_id) VALUES ($id_equipo, $id_usuario)");

                // 3. Insertar Miembros en el equipo
                foreach ($ids_miembros as $uid) {
                    $conexion->query("INSERT INTO equipo_miembros (equipo_id, usuario_id) VALUES ($id_equipo, $uid)");
                }

                // 4. Inscribir Equipo al Torneo
                $q = $conexion->query("SELECT COALESCE(MAX(inscripcion_seed), 0) + 1 as sig FROM inscripciones WHERE torneo_id = $id_torneo");
                $seed = $q->fetch_assoc()['sig'];
                
                $stmt_ins = $conexion->prepare("INSERT INTO inscripciones (torneo_id, equipo_id, inscripcion_seed) VALUES (?, ?, ?)");
                $stmt_ins->bind_param("iii", $id_torneo, $id_equipo, $seed);
                $stmt_ins->execute();

                // 5. Factura
                $conexion->query("INSERT INTO facturas (usuario_id, torneo_id, monto_total, estado) VALUES ($id_usuario, $id_torneo, $costo_equipo, 'pendiente')");

                $conexion->commit(); // Confirmar cambios
                $mensaje = "<div class='toast success'>✅ Equipo '$nombre_equipo' inscrito con éxito (Seed #$seed).</div>";

            } catch (Exception $e) {
                $conexion->rollback(); // Deshacer cambios si algo falla
                $mensaje = "<div class='toast error'>Error del sistema: " . $e->getMessage() . "</div>";
            }
        }
    }
}

// BUSCADOR
$busqueda = isset($_GET['q']) ? $conexion->real_escape_string($_GET['q']) : '';
$sql = "SELECT t.*, j.nombre_juego, p.nombre_patrocinador 
        FROM torneos t 
        JOIN juegos j ON t.juego_id = j.juego_id 
        LEFT JOIN patrocinadores p ON t.patrocinador_id = p.patrocinador_id
        WHERE (t.torneo_nombre LIKE '%$busqueda%' OR j.nombre_juego LIKE '%$busqueda%')
        ORDER BY t.torneo_fecha_inicio ASC";
$res_torneos = $conexion->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Torneos - TeamGOH</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-body: #0F0F12; --bg-card: #18181B; --primary: #8A2BE2; --text-main: #FFFFFF; --text-muted: #A1A1AA; --border: #3F3F46; --success: #10B981; --danger: #EF4444; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg-body); color: var(--text-main); }
        .container { max-width: 1100px; margin: 0 auto; padding: 20px; }
        .top-nav { display: flex; justify-content: space-between; align-items: center; padding: 20px 0; border-bottom: 1px solid var(--border); margin-bottom: 30px; flex-wrap: wrap; gap: 15px; }
        .search-box { display: flex; gap: 10px; }
        .search-input { background: var(--bg-card); border: 1px solid var(--border); color: white; padding: 10px; border-radius: 6px; width: 250px; }
        .grid-torneos { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .card-torneo { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; transition: 0.3s; display: flex; flex-direction: column; }
        .card-torneo:hover { transform: translateY(-5px); border-color: var(--primary); }
        .card-img { height: 140px; background: linear-gradient(45deg, #222, #444); display: flex; align-items: center; justify-content: center; font-size: 3em; color: #666; }
        .card-body { padding: 20px; flex: 1; display: flex; flex-direction: column; }
        .tag { padding: 4px 8px; border-radius: 4px; font-size: 0.75em; font-weight: bold; margin-bottom: 10px; display: inline-block; }
        .tag.game { background: rgba(138, 43, 226, 0.2); color: var(--primary); }
        .tag.mode { background: #333; color: white; margin-left: 5px; }
        .btn { padding: 10px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; text-align: center; margin-top: auto; display: block; width: 100%; text-decoration: none;}
        .btn-primary { background: var(--primary); color: white; }
        .btn-disabled { background: #333; color: #666; cursor: not-allowed; }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: white; display: inline-block; width: auto; padding: 8px 15px;}
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); align-items: center; justify-content: center; z-index: 1000; }
        .modal-content { background: var(--bg-card); padding: 30px; border-radius: 12px; width: 100%; max-width: 400px; border: 1px solid var(--border); position: relative; max-height: 90vh; overflow-y: auto; }
        .close-modal { position: absolute; top: 15px; right: 15px; cursor: pointer; font-size: 1.2em; }
        input { width: 100%; padding: 10px; background: #27272A; border: 1px solid var(--border); color: white; border-radius: 6px; margin-bottom: 15px; box-sizing: border-box; }
        .toast { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; background: rgba(16, 185, 129, 0.2); color: var(--success); }
        .toast.error { background: rgba(239, 68, 68, 0.2); color: var(--danger); }
        .toast.warning { background: rgba(245, 158, 11, 0.2); color: #F59E0B; }
        
        /* Dropdown Redes Social (Copiado de inicio.php) */
        .social-nav { position: relative; display: inline-block; margin-right: 15px; }
        .social-icon { color: var(--text-muted); font-size: 1.2em; cursor: pointer; transition: 0.2s; }
        .social-icon:hover { color: white; }
        .social-menu { position: absolute; top: 100%; right: 0; background: var(--bg-card); border: 1px solid var(--border); border-radius: 8px; width: 150px; display: none; z-index: 999; box-shadow: 0 5px 15px rgba(0,0,0,0.3); padding: 5px; }
        .social-nav:hover .social-menu { display: block; }
        .social-link { display: flex; align-items: center; gap: 8px; padding: 8px; color: #ccc; text-decoration: none; font-size: 0.9em; border-radius: 4px; }
        .social-link:hover { background: rgba(138, 43, 226, 0.1); color: var(--primary); }
    </style>
</head>
<body>

<div class="container">
    <div class="top-nav">
        <div>
            <h1 style="margin:0;">Torneos Activos</h1>
            <span style="color: var(--text-muted);">Inscríbete y compite</span>
        </div>
        
        <div style="display: flex; align-items: center; gap: 15px;">
            <div class="social-nav">
                <i class="fa-solid fa-share-nodes social-icon"></i>
                <div class="social-menu">
                    <?php 
                    $res_social = $conexion->query("SELECT plataforma, url FROM redes_sociales WHERE entidad_id = 1 AND entidad_tipo = 'usuario'");
                    while($row = $res_social->fetch_assoc()): ?>
                        <a href="<?php echo $row['url']; ?>" target="_blank" class="social-link">
                            <i class="fa-brands fa-<?php echo strtolower($row['plataforma']); ?>"></i> <?php echo $row['plataforma']; ?>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>

            <form method="GET" class="search-box">
                <input type="text" name="q" class="search-input" placeholder="Buscar torneo..." value="<?php echo htmlspecialchars($busqueda); ?>">
                <button type="submit" class="btn-outline"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>
            <a href="perfil.php" class="btn-outline">Mi Perfil</a>
            <a href="logout.php" class="btn-outline" style="border-color: var(--danger); color: var(--danger);">Salir</a>
        </div>
    </div>

    <?php echo $mensaje; ?>

    <div class="grid-torneos">
        <?php while($t = $res_torneos->fetch_assoc()): 
            $fecha_torneo = strtotime($t['torneo_fecha_inicio']);
            $ahora = time();
            $ya_paso = $fecha_torneo < $ahora;
            $esta_finalizado = $t['torneo_estado'] == 'finalizado';
            $max_miembros = isset($t['equipo_max_miembros']) ? $t['equipo_max_miembros'] : 1; 
        ?>
            <div class="card-torneo" style="<?php echo ($ya_paso || $esta_finalizado) ? 'opacity: 0.6;' : ''; ?>">
                <div class="card-img"><i class="fa-solid fa-gamepad"></i></div>
                <div class="card-body">
                    <div>
                        <span class="tag game"><?php echo $t['nombre_juego']; ?></span>
                        <span class="tag mode"><?php echo strtoupper($t['torneo_modalidad']); ?></span>
                    </div>
                    
                    <h3><?php echo $t['torneo_nombre']; ?></h3>
                    <?php if($t['nombre_patrocinador']): ?>
                        <p><i class="fa-solid fa-handshake"></i> <strong style="color: #FFD700;"><?php echo $t['nombre_patrocinador']; ?></strong></p>
                    <?php endif; ?>
                    
                    <p><i class="fa-regular fa-calendar"></i> <?php echo date("d M, H:i", $fecha_torneo); ?></p>
                    <p><i class="fa-solid fa-users"></i> Formato: 
                        <?php echo ($t['torneo_modalidad'] == 'equipos') ? "$max_miembros vs $max_miembros" : "1 vs 1"; ?>
                    </p>
                    
                    <hr style="border: 0; border-top: 1px solid var(--border); margin: 15px 0;">

                    <?php if($esta_finalizado): ?>
                        <button class="btn btn-disabled" disabled>🏆 Torneo Finalizado</button>
                    <?php elseif($ya_paso): ?>
                        <button class="btn btn-disabled" disabled>⛔ Inscripciones Cerradas</button>
                    <?php else: ?>
                        
                        <?php if($t['torneo_modalidad'] == 'individual'): ?>
                            <form method="POST">
                                <input type="hidden" name="torneo_id" value="<?php echo $t['torneo_id']; ?>">
                                <button type="submit" name="inscribir_individual" class="btn btn-primary" onclick="return confirm('¿Inscribirse?')">Inscribirse (Solo)</button>
                            </form>
                        <?php else: ?>
                            <button onclick="abrirModal(<?php echo $t['torneo_id']; ?>, '<?php echo $t['torneo_nombre']; ?>', <?php echo $max_miembros; ?>)" class="btn btn-primary" style="background: #4F46E5;">Inscribir Equipo</button>
                        <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<div id="modalEquipo" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="cerrarModal()">&times;</span>
        <h2 id="modalTitulo">Registro de Equipo</h2>
        <p id="modalInfo" style="color:gray; font-size:0.9em; margin-bottom:15px;"></p>
        
        <form method="POST">
            <input type="hidden" name="torneo_id" id="modalTorneoID">
            <input type="hidden" name="inscribir_equipo" value="1">
            <label>Nombre del Equipo</label>
            <input type="text" name="nombre_equipo" placeholder="Ej: Los Guerreros" required>
            <hr style="border:0; border-top:1px solid #444; margin: 10px 0;">
            <p style="font-size:0.9em; margin-bottom:10px;">Integrantes (Usuario):</p>
            <div id="contenedorMiembros"></div>
            <button type="submit" class="btn btn-primary" style="margin-top:15px;">Inscribir Equipo</button>
        </form>
    </div>
</div>

<script>
    function abrirModal(id, nombre, maxMiembros) {
        document.getElementById('modalEquipo').style.display = 'flex';
        document.getElementById('modalTorneoID').value = id;
        document.getElementById('modalTitulo').innerText = 'Inscribir en: ' + nombre;
        let slots = maxMiembros - 1;
        document.getElementById('modalInfo').innerText = 'Este torneo es de ' + maxMiembros + ' jugadores. Tú eres el capitán, añade a ' + slots + ' compañero(s).';
        let contenedor = document.getElementById('contenedorMiembros');
        contenedor.innerHTML = ''; 
        for (let i = 1; i <= slots; i++) {
            let input = document.createElement('input');
            input.type = 'text'; input.name = 'miembros[]'; input.placeholder = 'Nombre de usuario del Compañero #' + i; input.required = true;
            contenedor.appendChild(input);
        }
    }
    function cerrarModal() { document.getElementById('modalEquipo').style.display = 'none'; }
    window.onclick = function(e) { if(e.target == document.getElementById('modalEquipo')) cerrarModal(); }
</script>

</body>
</html>