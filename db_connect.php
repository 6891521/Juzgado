<?php
// db_connect.php

$servername = "localhost"; // O la IP de tu servidor de base de datos
$username = "root"; // Tu usuario de MySQL
$password = ""; // Tu contraseña de MySQL
$dbname = "juzgado"; // El nombre de tu base de datos, confirmado como 'juzgado'

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
// Opcional: Establecer el conjunto de caracteres a UTF-8
$conn->set_charset("utf8");
?>