<?php
session_start();
require 'conexion.php'; 

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input_usuario = $_POST['nombre_usuario'];
    $pass_ingresada = $_POST['password_usuario'];

    // Buscar por nombre o email
    $sql = "SELECT * FROM usuarios WHERE usuario_nombre = ? OR usuario_email = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ss", $input_usuario, $input_usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($fila = $resultado->fetch_assoc()) {
        if (password_verify($pass_ingresada, $fila['usuario_clave'])) {
            $_SESSION['usuario'] = $fila['usuario_nombre'];
            $_SESSION['rol'] = $fila['rol'];
            $_SESSION['id_usuario'] = $fila['usuario_id']; 

            if ($fila['rol'] == 'admin') {
                header("Location: admin.php");
            } else {
                // CAMBIO APLICADO: Redirigir a torneos.php
                header("Location: torneos.php");
            }
            exit();
        } else {
            $mensaje = "<div class='alert error'><i class='fa-solid fa-circle-xmark'></i> Contraseña incorrecta.</div>";
        }
    } else {
        $mensaje = "<div class='alert error'><i class='fa-solid fa-circle-xmark'></i> Usuario no encontrado.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - TeamGOH</title>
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
            --danger: #EF4444;
        }

        body {
            margin: 0; padding: 0; font-family: 'Inter', sans-serif;
            background-color: var(--bg-body); color: var(--text-main);
            height: 100vh; display: flex; align-items: center; justify-content: center;
            background-image: radial-gradient(circle at 50% 10%, rgba(138, 43, 226, 0.15) 0%, transparent 50%);
        }

        .auth-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            width: 100%; max-width: 400px;
            padding: 40px; border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5);
            text-align: center;
        }

        .logo-img { height: 60px; margin-bottom: 20px; }
        .title { margin: 0 0 10px 0; font-size: 1.8em; font-weight: 700; }
        .subtitle { color: var(--text-muted); margin: 0 0 30px 0; font-size: 0.95em; }

        .input-group { text-align: left; margin-bottom: 20px; }
        label { display: block; font-size: 0.85em; color: var(--text-muted); margin-bottom: 8px; font-weight: 500; }
        
        input {
            width: 100%; background: #27272A; border: 1px solid var(--border);
            color: white; padding: 12px 15px; border-radius: 8px;
            font-family: 'Inter', sans-serif; box-sizing: border-box; transition: 0.2s;
        }
        input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.15); background: #2E2E32; }

        .btn {
            width: 100%; padding: 12px; border: none; border-radius: 8px;
            background: var(--primary); color: white; font-weight: 600; font-size: 1em;
            cursor: pointer; transition: 0.2s; margin-top: 10px;
        }
        .btn:hover { background: var(--primary-hover); transform: translateY(-1px); }

        .footer-text { margin-top: 25px; font-size: 0.9em; color: var(--text-muted); }
        .footer-text a { color: var(--primary); text-decoration: none; font-weight: 600; }
        .footer-text a:hover { text-decoration: underline; }

        .alert {
            padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9em;
            display: flex; align-items: center; gap: 10px; justify-content: center;
        }
        .alert.error { background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: var(--danger); }
    </style>
</head>
<body>

    <div class="auth-card">
        <img src="logo.png" alt="TeamGOH" class="logo-img" onerror="this.style.display='none'">
        <h1 class="title">Bienvenido de nuevo</h1>
        <p class="subtitle">Ingresa tus credenciales para continuar</p>

        <?php echo $mensaje; ?>

        <form action="login.php" method="POST">
            <div class="input-group">
                <label>Usuario o Correo</label>
                <input type="text" name="nombre_usuario" placeholder="Ej: Gamer123" required>
            </div>
            
            <div class="input-group">
                <label>Contraseña</label>
                <input type="password" name="password_usuario" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn">Iniciar Sesión</button>
        </form>

        <p class="footer-text">
            ¿No tienes cuenta? <a href="registro.php">Regístrate gratis</a>
        </p>
    </div>

</body>
</html>