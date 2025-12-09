<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'admin' || !isset($_GET['id'])) {
    header("Location: admin.php"); exit();
}

$torneo_id = $_GET['id'];
$mensaje = "";

// LOGICA RANDOMIZAR (Igual que antes)
if (isset($_POST['randomizar'])) {
    $sql_users = "SELECT inscripcion_id FROM inscripciones WHERE torneo_id = ?";
    $stmt = $conexion->prepare($sql_users); $stmt->bind_param("i", $torneo_id); $stmt->execute(); $res = $stmt->get_result();
    $parts = []; while($row = $res->fetch_assoc()) { $parts[] = $row['inscripcion_id']; }
    shuffle($parts);
    $orden = 1;
    foreach ($parts as $id_ins) {
        $conexion->query("UPDATE inscripciones SET inscripcion_seed = $orden WHERE inscripcion_id = $id_ins");
        $orden++;
    }
    $mensaje = "<div class='toast success'>🎲 Seeds aleatorios generados.</div>";
}

// OBTENER DATOS (Ahora soporta Equipos o Usuarios)
$info_torneo = $conexion->query("SELECT * FROM torneos WHERE torneo_id = $torneo_id")->fetch_assoc();

$sql_lista = "SELECT i.inscripcion_seed, 
              COALESCE(u.usuario_nombre, e.nombre_equipo) as participante 
              FROM inscripciones i 
              LEFT JOIN usuarios u ON i.usuario_id = u.usuario_id 
              LEFT JOIN equipos e ON i.equipo_id = e.equipo_id
              WHERE i.torneo_id = $torneo_id 
              ORDER BY i.inscripcion_seed ASC";
$inscritos = $conexion->query($sql_lista);

$bracket_data = [];
while($row = $inscritos->fetch_assoc()){
    $bracket_data[$row['inscripcion_seed']] = $row['participante'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Bracket - <?php echo $info_torneo['torneo_nombre']; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --bg-body: #0F0F12; --bg-card: #18181B; --primary: #8A2BE2; --text: #FFF; --border: #3F3F46; }
        body { background: var(--bg-body); color: var(--text); font-family: 'Inter', sans-serif; padding: 20px; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 1px solid var(--border); padding-bottom: 20px; }
        .btn { padding: 10px 20px; background: var(--primary); color: white; border: none; border-radius: 6px; text-decoration: none; cursor: pointer; font-weight: bold; }
        .btn-sec { background: transparent; border: 1px solid var(--border); color: #aaa; }
        
        .layout { display: flex; gap: 30px; }
        .sidebar { width: 300px; background: var(--bg-card); padding: 20px; border-radius: 12px; border: 1px solid var(--border); height: fit-content; }
        
        .bracket-area { flex: 1; background: var(--bg-card); padding: 30px; border-radius: 12px; border: 1px solid var(--border); position: relative; overflow-x: auto; }
        
        /* Estilo Lista Participantes */
        .player-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #333; font-size: 0.9em; }
        .seed-num { color: var(--primary); font-weight: bold; width: 30px; }
        
        /* Estilo Match */
        .match-box { background: #27272A; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 15px; padding: 10px; position: relative; }
        .match-header { font-size: 0.75em; color: #888; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px; }
        .competitor { display: flex; justify-content: space-between; padding: 5px 0; }
        .vs-badge { position: absolute; right: -10px; top: 35%; background: #000; border: 1px solid var(--border); padding: 2px 6px; font-size: 0.7em; border-radius: 4px; color: #aaa; }
        
        .grid-matches { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
    </style>
</head>
<body>

<div class="header">
    <h1>⚙️ Bracket: <?php echo $info_torneo['torneo_nombre']; ?></h1>
    <a href="admin.php?ver=torneos" class="btn btn-sec">Volver</a>
</div>

<div class="layout">
    <div class="sidebar">
        <h3>Participantes (<?php echo count($bracket_data); ?>/16)</h3>
        <p style="font-size:0.8em; color:#888;">El Seed # se asigna por orden de registro o aleatorio.</p>
        
        <form method="POST" style="margin-bottom: 20px;">
            <input type="submit" name="randomizar" value="🎲 Aleatorizar Seeds" class="btn" style="width:100%; background: #444;" onclick="return confirm('¿Reordenar aleatoriamente?')">
        </form>

        <?php foreach($bracket_data as $seed => $nombre): ?>
            <div class="player-row">
                <span class="seed-num">#<?php echo $seed; ?></span>
                <span><?php echo $nombre; ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="bracket-area">
        <h3 style="text-align: center; margin-bottom: 30px; color: var(--primary);">⚔️ Ronda 1: Octavos de Final</h3>
        
        <div class="grid-matches">
            <?php 
            for ($i = 1; $i <= 8; $i++) {
                $rival_seed = 17 - $i;
                $j1 = isset($bracket_data[$i]) ? $bracket_data[$i] : "---";
                $j2 = isset($bracket_data[$rival_seed]) ? $bracket_data[$rival_seed] : "---";
                
                echo "
                <div class='match-box'>
                    <div class='match-header'>Match #$i</div>
                    <div class='competitor'>
                        <span><b style='color:#8A2BE2'>#$i</b> $j1</span>
                    </div>
                    <div style='border-top:1px solid #444; margin:5px 0;'></div>
                    <div class='competitor'>
                        <span><b style='color:#888'>#$rival_seed</b> $j2</span>
                    </div>
                </div>";
            }
            ?>
        </div>
    </div>
</div>

</body>
</html>