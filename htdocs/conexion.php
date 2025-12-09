<?php
$servidor = "sql207.infinityfree.com";
$usuario  = "if0_40535991";
$password = "BSVhBXG4O1M"; 
$baseDatos = "if0_40535991_teamgoh";

$conexion = new mysqli($servidor, $usuario, $password, $baseDatos);

if ($conexion->connect_error) { 
    die("Error de conexión: " . $conexion->connect_error); 
}
?>