<?php
require_once 'conexion.php';
header('Content-Type: application/json');

$datos = json_decode(file_get_contents('php://input'), true);

if (!$datos || !isset($datos['inventarios'])) {
    echo json_encode(['success' => false, 'message' => 'No hay datos para guardar']);
    exit;
}

try {
    $conexion->begin_transaction();
    foreach ($datos['inventarios'] as $cat => $valor) {
        $stmt = $conexion->prepare("INSERT INTO inventarios_tutelas (periodo_inicio, periodo_fin, categoria, cantidad) 
            VALUES (?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad)");
        $stmt->bind_param("sssi", $datos['fecha_inicio'], $datos['fecha_fin'], $cat, $valor);
        $stmt->execute();
    }
    $conexion->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conexion->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>