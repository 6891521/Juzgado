<?php
include("conexion.php");

// Líneas para depuración: Descomentar para ver errores en el navegador
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// Obtener el ID desde GET o POST
// *** AQUÍ ESTÁ LA CORRECCIÓN: Se cambió 'id_autos' por 'id_auto' para que coincida con el enlace. ***
$id = $_GET['id_auto'] ?? $_POST['id_auto'] ?? '';

// Validación de ID
if (!is_numeric($id) || $id <= 0) {
    echo "⚠️ ID inválido para eliminar.";
    exit;
}

// Preparar consulta
$sql = "DELETE FROM registro_autos WHERE id_autos = ?";
$stmt = $conexion->prepare($sql);

if (!$stmt) {
    // Si la preparación falla, muestra el error de MySQL
    echo "⚠️ Error al preparar la consulta: " . $conexion->error;
    exit;
}

// Vincular el parámetro (el ID) a la consulta
// "i" indica que el parámetro es un entero
$stmt->bind_param("i", $id);

// Ejecutar la consulta y redirigir
if ($stmt->execute()) {
    // Redirige de vuelta a la tabla principal con un mensaje de éxito
    header("Location: Tabla_Autos.php?eliminado=1");
    exit; // Importante para detener la ejecución del script después de la redirección
} else {
    // Si la ejecución falla, muestra el error de MySQL
    echo "⚠️ Error al ejecutar eliminación: " . $stmt->error;
}

// Cerrar la sentencia preparada
$stmt->close();
// Opcional: Cerrar la conexión a la base de datos si no se hace en 'conexion.php' o al final del script
// $conexion->close();

?>