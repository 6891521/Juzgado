<?php
$conexion = new mysqli("localhost", "root", "", "juzgado");
if ($conexion->connect_error) {
    error_log("❌ Fallo en la conexión: " . $conexion->connect_error);
}
?>