<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['usuario']) || !isset($_GET['factura'])) {
    header("Location: inicio.php");
    exit();
}

$id_factura = $_GET['factura'];
$id_usuario = $_SESSION['id_usuario'];

// Obtener datos de la factura
$sql = "SELECT f.*, t.torneo_nombre FROM facturas f JOIN torneos t ON f.torneo_id = t.torneo_id WHERE f.factura_id = ? AND f.usuario_id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("ii", $id_factura, $id_usuario);
$stmt->execute();
$factura = $stmt->get_result()->fetch_assoc();

if (!$factura) { echo "Factura no encontrada."; exit(); }

$mensaje = "";

// PROCESAR PAGO
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $metodo = $_POST['metodo_pago']; // ID del metodo (1,2,3...)
    $referencia = $_POST['referencia'];
    $monto = $factura['monto_total'];

    // Insertar en tabla pagos
    $stmt_pago = $conexion->prepare("INSERT INTO pagos (factura_id, monto, metodo_id, referencia_pago, estado) VALUES (?, ?, ?, ?, 'verificando')");
    // Asumimos que metodo_id es INT. Si no tienes la tabla metodos_pago llena, usa un valor fijo o ajusta.
    $stmt_pago->bind_param("idss", $id_factura, $monto, $metodo, $referencia);
    
    if ($stmt_pago->execute()) {
        // Actualizar factura a "Pagado" (Simulado, idealmente espera verificación del admin)
        $conexion->query("UPDATE facturas SET estado = 'pagado' WHERE factura_id = $id_factura");
        header("Location: perfil.php"); // Redirigir al perfil
        exit();
    } else {
        $mensaje = "<div class='toast error'>Error al registrar el pago.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Realizar Pago - TeamGOH</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg-body: #0F0F12; --bg-card: #18181B; --primary: #8A2BE2; --text-main: #FFFFFF; --border: #3F3F46; }
        body { background: var(--bg-body); color: var(--text-main); font-family: 'Inter', sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: var(--bg-card); padding: 40px; border-radius: 16px; border: 1px solid var(--border); width: 100%; max-width: 400px; }
        h1 { margin-top: 0; }
        label { display: block; margin-top: 15px; color: #aaa; font-size: 0.9em; }
        input, select { width: 100%; padding: 12px; background: #27272A; border: 1px solid var(--border); color: white; border-radius: 8px; margin-top: 5px; box-sizing: border-box; }
        .btn { background: var(--primary); color: white; width: 100%; padding: 12px; border: none; border-radius: 8px; margin-top: 20px; font-weight: bold; cursor: pointer; }
        .monto { font-size: 2em; font-weight: bold; color: #10B981; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Confirmar Pago</h1>
        <p>Torneo: <strong><?php echo $factura['torneo_nombre']; ?></strong></p>
        <div class="monto">$<?php echo $factura['monto_total']; ?></div>
        
        <form method="POST">
            <label>Método de Pago:</label>
            <select name="metodo_pago" required>
                <option value="1">Pago Móvil</option>
                <option value="2">Zelle</option>
                <option value="3">PayPal</option>
                <option value="4">Binance</option>
            </select>

            <label>Número de Referencia / Comprobante:</label>
            <input type="text" name="referencia" placeholder="Ej: 12345678" required>

            <button type="submit" class="btn">Registrar Pago</button>
        </form>
        <br>
        <a href="perfil.php" style="color: #aaa; text-decoration: none;">Cancelar</a>
    </div>
</body>
</html>