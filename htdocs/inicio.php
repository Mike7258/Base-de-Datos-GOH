<?php
session_start();
require 'conexion.php';

// 1. Verificar sesión
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['usuario'];

// --- CARGAR REDES SOCIALES ---
$social_links = [];
$res_social = $conexion->query("SELECT plataforma, url FROM redes_sociales WHERE entidad_id = 1 AND entidad_tipo = 'usuario'");
while($row = $res_social->fetch_assoc()) { $social_links[$row['plataforma']] = $row['url']; }
function getLink($red, $links) { return isset($links[$red]) ? $links[$red] : '#'; }

// -------------------------------------------------------
// CONSULTA 1: FACTURAS PENDIENTES
// -------------------------------------------------------
$sql_deudas = "SELECT f.factura_id, f.monto_total, t.torneo_nombre 
               FROM facturas f 
               JOIN torneos t ON f.torneo_id = t.torneo_id 
               WHERE f.usuario_id = ? AND f.estado = 'pendiente'";
$stmt = $conexion->prepare($sql_deudas);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$res_deudas = $stmt->get_result();
$stmt->close();

// -------------------------------------------------------
// CONSULTA 2: MIS INSCRIPCIONES (CORREGIDA PARA EQUIPOS)
// -------------------------------------------------------
// Ahora busca si tu ID está en inscripciones O si tu EQUIPO está en inscripciones
$sql_torneos = "SELECT t.torneo_nombre, t.torneo_estado, t.torneo_fecha_inicio 
                FROM inscripciones i 
                JOIN torneos t ON i.torneo_id = t.torneo_id 
                WHERE i.usuario_id = $id_usuario 
                OR i.equipo_id IN (SELECT equipo_id FROM equipo_miembros WHERE usuario_id = $id_usuario)
                ORDER BY t.torneo_fecha_inicio DESC";
$res_inscripciones = $conexion->query($sql_torneos);

// -------------------------------------------------------
// CONSULTA 3: MI EQUIPO
// -------------------------------------------------------
$sql_equipo = "SELECT e.nombre_equipo, u.usuario_nombre as nombre_capitan 
               FROM equipo_miembros em 
               JOIN equipos e ON em.equipo_id = e.equipo_id
               JOIN usuarios u ON e.capitan_id = u.usuario_id
               WHERE em.usuario_id = ?";
$stmt3 = $conexion->prepare($sql_equipo);
$stmt3->bind_param("i", $id_usuario);
$stmt3->execute();
$res_equipo = $stmt3->get_result();
$mi_equipo = $res_equipo->fetch_assoc();
$stmt3->close();

$titulo_pagina = "Mi Panel";
?>

<?php include 'layout_head.php'; ?>

<style>
    .logo-wrapper { display: flex; align-items: center; gap: 15px; position: relative; cursor: pointer; }
    .dropdown-menu { position: absolute; top: 100%; left: 0; background: white; border: 1px solid #ccc; border-radius: 8px; padding: 10px; width: 200px; display: none; box-shadow: 0 4px 15px rgba(0,0,0,0.1); z-index: 1000; }
    .logo-wrapper:hover .dropdown-menu { display: block; }
    .dropdown-item { display: flex; align-items: center; gap: 10px; color: #333; text-decoration: none; padding: 8px; border-radius: 6px; font-size: 0.9em; transition: 0.2s; }
    .dropdown-item:hover { background: #f0f0f0; color: #8A2BE2; }
</style>

<div class="header-panel" style="margin-top: 20px; align-items: center;">
    <div class="logo-wrapper">
        <h1 style="margin:0;">Hola, <?php echo htmlspecialchars($nombre_usuario); ?> 👋</h1>
        <div class="dropdown-menu">
            <span style="display:block; padding:5px 8px; font-size:10px; text-transform:uppercase; color:#999; letter-spacing:1px;">Comunidad</span>
            <a href="<?php echo getLink('Instagram', $social_links); ?>" target="_blank" class="dropdown-item"><i class="fa-brands fa-instagram"></i> Instagram</a>
            <a href="<?php echo getLink('Discord', $social_links); ?>" target="_blank" class="dropdown-item"><i class="fa-brands fa-discord"></i> Discord</a>
            <a href="<?php echo getLink('Twitter', $social_links); ?>" target="_blank" class="dropdown-item"><i class="fa-brands fa-twitter"></i> Twitter</a>
        </div>
    </div>
    
    <div>
        <a href="perfil.php" class="btn btn-secondary">Mi Perfil</a>
        <a href="logout.php" class="btn btn-danger">Cerrar Sesión</a>
    </div>
</div>

<p>Bienvenido a tu panel de jugador. Pasa el mouse sobre "Hola" para ver nuestras redes.</p>

<?php if ($res_deudas->num_rows > 0): ?>
    <div style="background-color: #fff3cd; color: #856404; padding: 15px; border-radius: 8px; border: 1px solid #ffeeba; margin-bottom: 20px;">
        <h3>⚠️ Tienes Pagos Pendientes</h3>
        <p>Para confirmar tu participación, por favor regulariza lo siguiente:</p>
        <ul>
            <?php while($deuda = $res_deudas->fetch_assoc()): ?>
                <li>
                    <strong><?php echo $deuda['torneo_nombre']; ?>:</strong> 
                    $<?php echo $deuda['monto_total']; ?> 
                    <a href="pagar.php?factura=<?php echo $deuda['factura_id']; ?>" style="color: #856404; font-weight: bold; text-decoration: underline;">[Pagar Ahora]</a>
                </li>
            <?php endwhile; ?>
        </ul>
    </div>
<?php endif; ?>

<div style="display: flex; gap: 20px; flex-wrap: wrap;">
    
    <div class="auth-box" style="flex: 2; min-width: 300px; max-width: 100%;">
        <h3>🏆 Mis Inscripciones</h3>
        <?php if ($res_inscripciones->num_rows > 0): ?>
            <table style="margin-top: 10px;">
                <tr>
                    <th>Torneo</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                </tr>
                <?php while($row = $res_inscripciones->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['torneo_nombre']; ?></td>
                        <td><?php echo date("d/m/Y", strtotime($row['torneo_fecha_inicio'])); ?></td>
                        <td>
                            <?php 
                                if($row['torneo_estado'] == 'activo') echo '<span style="color:green; font-weight:bold;">En Curso</span>';
                                elseif($row['torneo_estado'] == 'finalizado') echo '<span style="color:red;">Terminado</span>';
                                else echo '<span style="color:orange;">Registro</span>';
                            ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p>No estás inscrito en ningún torneo.</p>
            <a href="torneos.php" class="btn btn-primary">Buscar Torneos</a>
        <?php endif; ?>
    </div>

    <div style="flex: 1; min-width: 250px;">
        
        <div class="auth-box" style="width: 100%; margin-bottom: 20px;">
            <h3>🛡️ Mi Equipo</h3>
            <?php if ($mi_equipo): ?>
                <p style="font-size: 1.2em; font-weight: bold;"><?php echo $mi_equipo['nombre_equipo']; ?></p>
                <p>Capitán: <?php echo $mi_equipo['nombre_capitan']; ?></p>
                <a href="mi_equipo.php" style="color: blue;">Ver detalles</a>
            <?php else: ?>
                <p>No tienes equipo.</p>
                <a href="crear_equipo.php" class="btn btn-success" style="width: auto;">Crear Equipo</a>
            <?php endif; ?>
        </div>

        <div class="auth-box" style="width: 100%;">
            <h3>🚀 Acciones</h3>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 10px;"><a href="torneos.php">🔍 Ver Torneos Disponibles</a></li>
                <li style="margin-bottom: 10px;"><a href="historial_pagos.php">💰 Historial de Pagos</a></li>
                <li><a href="normas.php">📜 Reglamento</a></li>
            </ul>
        </div>
    </div>

</div>

<?php include 'layout_foot.php'; ?>