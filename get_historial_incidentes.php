<?php
/**
 * get_historial_incidentes.php
 * Devuelve todos los periodos guardados en historial_incidentes (JSON).
 * Si se pasan ?fecha_inicio=&fecha_fin= devuelve sólo ese periodo.
 */
require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

$fi = $_GET['fecha_inicio'] ?? '';
$ff = $_GET['fecha_fin']    ?? '';

if ($fi && $ff) {
    // Periodo específico (para cargar en formulario)
    $stmt = $conexion->prepare(
        "SELECT * FROM historial_incidentes
         WHERE periodo_inicio = ? AND periodo_fin = ?
         ORDER BY categoria"
    );
    $stmt->bind_param("ss", $fi, $ff);
} else {
    // Todos los periodos (para el modal de historial)
    $stmt = $conexion->prepare(
        "SELECT * FROM historial_incidentes
         ORDER BY periodo_inicio DESC, categoria"
    );
}

$stmt->execute();
$result = $stmt->get_result();
$rows = [];
while ($r = $result->fetch_assoc()) $rows[] = $r;

echo json_encode($rows, JSON_UNESCAPED_UNICODE);
