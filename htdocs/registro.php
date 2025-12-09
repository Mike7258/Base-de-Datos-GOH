<?php
require 'conexion.php';
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = trim($_POST['nombre_usuario']);
    $email = trim($_POST['email_usuario']);
    $pass_texto = $_POST['password_usuario'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "<div class='alert error'><i class='fa-solid fa-triangle-exclamation'></i> El correo no es válido.</div>";
    } 
    elseif (strlen($pass_texto) < 4) {
        $mensaje = "<div class='alert error'><i class='fa-solid fa-lock'></i> Contraseña muy corta (mín 4).</div>";
    }
    else {
        $pass_hash = password_hash($pass_texto, PASSWORD_DEFAULT);
        $sql = "INSERT INTO usuarios (usuario_nombre, usuario_email, usuario_clave, rol) VALUES (?, ?, ?, 'usuario')";
        $stmt = $conexion->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("sss", $nombre, $email, $pass_hash);
            try {
                if ($stmt->execute()) {
                    $mensaje = "<div class='alert success'><i class='fa-solid fa-check-circle'></i> ¡Cuenta creada! <a href='login.php'>Inicia Sesión</a></div>";
                }
            } catch (Exception $e) {
                if ($conexion->errno == 1062) {
                     $mensaje = "<div class='alert error'><i class='fa-solid fa-user-slash'></i> Usuario o correo ya registrados.</div>";
                } else {
                     $mensaje = "<div class='alert error'>Error del sistema.</div>";
                }
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Cuenta - TeamGOH</title>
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
            --success: #10B981;
        }

        body {
            margin: 0; padding: 0; font-family: 'Inter', sans-serif;
            background-color: var(--bg-body); color: var(--text-main);
            height: 100vh; display: flex; align-items: center; justify-content: center;
            background-image: radial-gradient(circle at 50% 90%, rgba(138, 43, 226, 0.1) 0%, transparent 50%);
        }

        .auth-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            width: 100%; max-width: 400px;
            padding: 40px; border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5);
            text-align: center;
        }

        .logo-img { height: 50px; margin-bottom: 20px; }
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
            background: var(--success); color: white; font-weight: 600; font-size: 1em;
            cursor: pointer; transition: 0.2s; margin-top: 10px;
        }
        .btn:hover { filter: brightness(1.1); transform: translateY(-1px); }

        .footer-text { margin-top: 25px; font-size: 0.9em; color: var(--text-muted); }
        .footer-text a { color: var(--primary); text-decoration: none; font-weight: 600; }
        .footer-text a:hover { text-decoration: underline; }

        .alert {
            padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9em;
            display: flex; align-items: center; gap: 10px; justify-content: center; text-align: left;
        }
        .alert.error { background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: var(--danger); }
        .alert.success { background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: var(--success); }
        .alert a { color: inherit; font-weight: bold; text-decoration: underline; margin-left: 5px;}
    </style>
</head>
<body>

    <div class="auth-card">
        <h1 class="title">Únete a TeamGOH</h1>
        <p class="subtitle">Crea tu cuenta y empieza a competir</p>

        <?php echo $mensaje; ?>

        <form action="registro.php" method="POST">
            <div class="input-group">
                <label>Nombre de Usuario</label>
                <input type="text" name="nombre_usuario" placeholder="Ej: ProPlayer01" required>
            </div>

            <div class="input-group">
                <label>Correo Electrónico</label>
                <input type="email" name="email_usuario" placeholder="correo@ejemplo.com" required>
            </div>
            
            <div class="input-group">
                <label>Contraseña</label>
                <input type="password" name="password_usuario" placeholder="Mínimo 4 caracteres" required>
            </div>

            <button type="submit" class="btn">Registrarse</button>
        </form>

        <p class="footer-text">
            ¿Ya tienes cuenta? <a href="login.php">Inicia Sesión</a>
        </p>
    </div>

</body>
</html>