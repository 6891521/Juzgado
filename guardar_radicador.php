<?php
session_start();
include("conexion.php");

if ($conexion->connect_error) {
    $_SESSION['mensaje_error'] = "❌ Error de conexión.";
    header("Location: agregar.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_select_db($conexion, 'juzgado');

// Usamos 'tipo_entrada' para recibir del formulario pero 'entrada' para la DB
$campos_obligatorios = ['nro_proceso', 'fecha_admision', 'entrada', 'demanda', 'tipo_proceso', 'demandante', 'demandado', 'sustanciador', 'instancia', 'estado'];

foreach ($campos_obligatorios as $campo) {
    if (!isset($_POST[$campo]) || trim($_POST[$campo]) === '') {
        $_SESSION['mensaje_error'] = "❌ El campo '" . htmlspecialchars($campo) . "' está vacío.";
        $_SESSION['post_data'] = $_POST;
        header("Location: agregar.php");
        exit;
    }
}

// SQL Corregido: La columna se llama 'entrada'
$sql = "INSERT INTO radicador (nro_proceso, fecha_admision, entrada, demanda, tipo_proceso, demandante, demandado, sustanciador, instancia, estado, conta_proceso)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

try {
    $stmt = $conexion->prepare($sql);
    $conta_proceso = 1;
    $stmt->bind_param("ssssssssssi",
        $_POST['nro_proceso'],
        $_POST['fecha_admision'],
        $_POST['entrada'],
        $_POST['demanda'],
        $_POST['tipo_proceso'],
        $_POST['demandante'],
        $_POST['demandado'],
        $_POST['sustanciador'],
        $_POST['instancia'],
        $_POST['estado'],
        $conta_proceso
    );

    $stmt->execute();
    $_SESSION['mensaje_exito'] = "✅ Proceso registrado correctamente.";
    header("Location: agregar.php");
    exit;

} catch (mysqli_sql_exception $e) {
    $_SESSION['mensaje_error'] = "❌ Error en base de datos: " . $e->getMessage();
    $_SESSION['post_data'] = $_POST;
    header("Location: agregar.php");
    exit;
}
?>