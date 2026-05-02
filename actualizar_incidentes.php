<?php
// actualizar_incidentes.php - Script para procesar la modificación de un incidente
include("conexion.php"); // Asegura la conexión a la DB

// Activar reporte de errores
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// =========================================================
// 1. Recepción y Validación de Datos
// =========================================================

// Obtener el ID del incidente desde el formulario (campo oculto)
$id_incidente = $_POST['id_incidentes'] ?? null;

// Validar el ID. Si falta o no es un número, termina el script.
if (!$id_incidente || !is_numeric($id_incidente)) {
    echo "Error: El ID del incidente a actualizar no es válido o está faltando.";
    exit;
}

// Recibir los demás datos del formulario
$nro_proceso    = $_POST['nro_proceso'] ?? '';
$demanda        = $_POST['demanda'] ?? '';
$tipo_proceso   = $_POST['tipo_proceso'] ?? '';
$demandante     = $_POST['demandante'] ?? '';
$demandado      = $_POST['demandado'] ?? '';
$fecha_admision = $_POST['fecha_admision'] ?? null;
$fecha_decision = $_POST['fecha_decision'] ?? null;
$decision       = $_POST['decision'] ?? '';
// NOTA: Todos los datos del formulario son tratados como STRING (s) excepto el ID.
$cont_admision  = $_POST['cont_admision'] ?? ''; 
$cont_decision  = $_POST['cont_decision'] ?? '';
$elaboro        = $_POST['elaboro'] ?? '';
$estado         = $_POST['Estado'] ?? ''; // El campo se llama 'Estado'

// Convertimos el ID a entero para el WHERE (tipo i)
$id_incidente_int = (int)$id_incidente;


// =========================================================
// 2. Construcción y Ejecución de la Consulta UPDATE
// =========================================================

// Preparamos la consulta SQL de actualización. (13 interrogantes)
$sql = "UPDATE incidentes SET
            nro_proceso = ?,
            demanda = ?,
            tipo_proceso = ?,
            demandante = ?,
            demandado = ?,
            fecha_admision = ?,
            fecha_decision = ?,
            decision = ?,
            cont_admision = ?,
            cont_decision = ?,
            elaboro = ?,
            Estado = ?
        WHERE id_incidentes = ?";

$consulta = $conexion->prepare($sql);

if ($consulta === false) {
    echo "❌ Error al preparar la consulta UPDATE: " . $conexion->error;
    exit;
}

/**
 * CADENA DE TIPOS FINAL Y CORRECTA: sssssssssssssi (13 caracteres = 13 variables)
 * s x 12: Todos los campos SET (incluyendo contadores)
 * i x 1: id_incidentes (para el WHERE)
 */
$consulta->bind_param("ssssssssssssi",
    $nro_proceso,
    $demanda,
    $tipo_proceso,
    $demandante,
    $demandado,
    $fecha_admision,
    $fecha_decision,
    $decision,
    $cont_admision,
    $cont_decision,
    $elaboro,
    $estado,
    $id_incidente_int 
);

$ejecucion = $consulta->execute();
$consulta->close();

// =========================================================
// 3. Respuesta y Redirección
// =========================================================

if ($ejecucion) {
    // Redireccionar a la tabla de incidentes después de la actualización exitosa
    header("Location: tabla_incidentes.php?mensaje=actualizacion_exitosa");
    exit;
} else {
    // Error en la ejecución de la consulta
    echo "❌ Error al ejecutar la consulta de actualización: " . $conexion->error;
    exit;
}
?>
