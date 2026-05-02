<?php
// Incluir la conexión a la base de datos (asumiendo que está en el mismo nivel)
include("conexion.php");

// --------------------------------------------------------------------------------
// 1. Recibir datos del formulario (POST)
// --------------------------------------------------------------------------------

$id_tutelas = $_POST['id_tutelas'] ?? null;

// Campos obligatorios
$nro_proceso = $_POST['nro_proceso'] ?? '';
$demanda = $_POST['demanda'] ?? '';
$tipo_proceso = $_POST['tipo_proceso'] ?? '';
$demandante = $_POST['demandante'] ?? '';
$demandado = $_POST['demandado'] ?? '';
$fecha_admision = $_POST['fecha_admision'] ?? '';
$decision = $_POST['decision'] ?? '';
$cont_admision = $_POST['cont_admision'] ?? '';

// Campos modificados para ser opcionales o con cambio de nombre:
$elaboro = $_POST['elaboro'] ?? null; 
$fecha_decision = $_POST['fecha_decision'] ?? null; 
$cont_decision = $_POST['cont_decision'] ?? null; 

$estado = $_POST['Estado'] ?? ''; // El campo se llama 'Estado' en el formulario

if (!$id_tutelas) {
    // Si no hay ID, salir del script y registrar el error.
    error_log("Error: Intento de actualizar tutela sin ID.");
    die("Error: No se ha especificado el ID de la tutela a actualizar.");
}

try {
    // --------------------------------------------------------------------------------
    // 2. Pre-procesamiento de datos para la Base de Datos
    // CRÍTICO: Convierte las cadenas vacías de los campos opcionales a NULL. 
    // Esto asegura que MySQL las trate como NULL y no como cadenas vacías,
    // especialmente importante para columnas de tipo DATE.
    // --------------------------------------------------------------------------------
    $fecha_decision = ($fecha_decision === '') ? null : $fecha_decision;
    $cont_decision = ($cont_decision === '') ? null : $cont_decision;
    $elaboro = ($elaboro === '') ? null : $elaboro;
    
    // --------------------------------------------------------------------------------
    // 3. Preparar la consulta SQL de actualización
    // --------------------------------------------------------------------------------
    $sql = "UPDATE tutelas SET 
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
            WHERE id_tutelas = ?";

    $stmt = $conexion->prepare($sql);
    
    // 's' = string, 'i' = integer
    // La cadena de tipos debe reflejar las variables que se pasan.
    // Usaremos 's' para casi todo, ya que los campos NULL se manejan mejor como strings en bind_param.
    $stmt->bind_param(
        "ssssssssssssi", 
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
        $id_tutelas
    );

    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        // Redirigir al usuario de vuelta a la tabla con un mensaje de éxito
        header("Location: tabla_tutelas.php?status=success&message=" . urlencode("Tutela actualizada exitosamente."));
        exit();
    } else {
        // Si affected_rows es 0, puede ser que no se cambió nada.
        header("Location: tabla_tutelas.php?status=info&message=" . urlencode("No se detectaron cambios en la tutela o los datos eran idénticos."));
        exit();
    }

} catch (Exception $e) {
    // Manejo de errores
    error_log("Error al actualizar tutela: " . $e->getMessage());
    header("Location: tabla_tutelas.php?status=error&message=" . urlencode("Error al actualizar la tutela: " . $e->getMessage()));
    exit();
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conexion)) {
        $conexion->close();
    }
}
?>
