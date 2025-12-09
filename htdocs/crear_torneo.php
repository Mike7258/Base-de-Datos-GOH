<?php
session_start();
require 'conexion.php';

// Solo Admin
if (!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'admin') {
    header("Location: login.php");
    exit();
}

$mensaje = "";

// LÓGICA DE CREACIÓN
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre_torneo'];
    $juego_id = $_POST['juego_id'];
    $fecha = $_POST['fecha_inicio'];
    $modalidad = $_POST['modalidad'];
    
    // Si es individual, el tamaño de equipo es 1. Si es equipo, tomamos el valor del input.
    $miembros = ($modalidad == 'individual') ? 1 : intval($_POST['miembros_equipo']);
    
    // Insertamos torneo con la nueva columna 'equipo_max_miembros'
    $sql = "INSERT INTO torneos (torneo_nombre, juego_id, torneo_fecha_inicio, torneo_limite_participantes, torneo_estado, torneo_modalidad, equipo_max_miembros) 
            VALUES (?, ?, ?, 16, 'registro', ?, ?)";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("sissi", $nombre, $juego_id, $fecha, $modalidad, $miembros);
    
    if ($stmt->execute()) {
        $mensaje = "<div class='toast success'>✅ Torneo creado exitosamente.</div>";
    } else {
        $mensaje = "<div class='toast error'>Error: El nombre del torneo ya existe.</div>";
    }
}

$juegos = $conexion->query("SELECT * FROM juegos");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Torneo - TeamGOH</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-body: #0F0F12;
            --bg-card: #18181B;
            --primary: #8A2BE2;
            --primary-hover: #9D4EDD;
            --text-main: #FFFFFF;
            --text-muted: #A1A1AA;
            --border: #3F3F46;
            --success: #10B981;
            --danger: #EF4444;
        }

        body {
            margin: 0; padding: 0; font-family: 'Inter', sans-serif;
            background-color: var(--bg-body); color: var(--text-main);
            height: 100vh; display: flex; flex-direction: column;
            background-image: radial-gradient(circle at 50% 10%, rgba(138, 43, 226, 0.05) 0%, transparent 50%);
        }

        .topbar {
            height: 70px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; padding: 0 30px; background: var(--bg-card);
        }

        .container {
            flex: 1; display: flex; align-items: center; justify-content: center; padding: 20px;
        }

        .form-card {
            background: var(--bg-card); border: 1px solid var(--border);
            width: 100%; max-width: 500px; padding: 30px; border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5);
        }

        h1 { margin: 0 0 20px 0; font-size: 1.8em; text-align: center; }

        label { display: block; font-size: 0.85em; color: var(--text-muted); margin-bottom: 8px; margin-top: 15px;}
        
        input, select {
            width: 100%; background: #27272A; border: 1px solid var(--border);
            color: white; padding: 12px; border-radius: 8px;
            font-family: 'Inter', sans-serif; box-sizing: border-box; transition: 0.2s;
        }
        input:focus, select:focus { outline: none; border-color: var(--primary); }

        .btn {
            padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.2s;
        }
        .btn-success { background: var(--success); color: white; width: 100%; justify-content: center; margin-top: 25px; padding: 14px; font-size: 1em;}
        .btn-secondary { background: transparent; border: 1px solid var(--border); color: var(--text-muted); }
        .btn-secondary:hover { color: white; border-color: white; }

        .toast { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: 500; }
        .toast.success { background: rgba(16, 185, 129, 0.2); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.3); }
        .toast.error { background: rgba(239, 68, 68, 0.2); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.3); }
    </style>
</head>
<body>

    <div class="topbar">
        <div style="display:flex; align-items:center; gap:10px;">
            <img src="logo.png" height="40" onerror="this.style.display='none'">
            <span style="font-weight:bold; font-size:1.2em;">Panel Admin</span>
        </div>
        <a href="admin.php" class="btn btn-secondary">Volver al Panel</a>
    </div>

    <div class="container">
        <div class="form-card">
            <h1>🏆 Crear Nuevo Torneo</h1>
            <?php echo $mensaje; ?>

            <form method="POST" action="crear_torneo.php">
                <label>Nombre del Torneo:</label>
                <input type="text" name="nombre_torneo" required placeholder="Ej: Copa Verano 2025">

                <label>Juego:</label>
                <select name="juego_id" required>
                    <?php while($row = $juegos->fetch_assoc()): ?>
                        <option value="<?php echo $row['juego_id']; ?>">
                            <?php echo $row['nombre_juego']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label>Modalidad:</label>
                        <select name="modalidad" id="modalidadSelect" onchange="toggleEquipos()" required>
                            <option value="individual">Individual (1v1)</option>
                            <option value="equipos">Por Equipos</option>
                        </select>
                    </div>
                    <div id="divMiembros" style="display: none;">
                        <label>Miembros por Equipo:</label>
                        <input type="number" name="miembros_equipo" min="2" value="2" placeholder="Ej: 5">
                    </div>
                </div>

                <label>Fecha de Inicio:</label>
                <input type="datetime-local" name="fecha_inicio" required>

                <button type="submit" class="btn btn-success">Crear Torneo</button>
            </form>
        </div>
    </div>

    <script>
        function toggleEquipos() {
            var modalidad = document.getElementById("modalidadSelect").value;
            var divMiembros = document.getElementById("divMiembros");
            
            if (modalidad === "equipos") {
                divMiembros.style.display = "block";
            } else {
                divMiembros.style.display = "none";
            }
        }
    </script>

</body>
</html>