<?php
/**
 * finalizar_tutelas_formulario.php
 * Marca el periodo como FINALIZADO.
 */
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
include 'conexion.php';

$fi = $_POST['fecha_inicio'] ?? '';
$ff = $_POST['fecha_fin']    ?? '';

if (!$fi || !$ff) {
    echo json_encode(['ok' => false, 'msg' => 'Faltan fechas']);
    exit;
}

// Actualizar en formulario_tutelas_periodos
$stmt = $conexion->prepare("
    UPDATE formulario_tutelas_periodos
    SET estado = 'FINALIZADO', fecha_fin_reg = NOW()
    WHERE fecha_inicio = ? AND fecha_fin = ?
");
$stmt->bind_param('ss', $fi, $ff);
$stmt->execute();
$stmt->close();

// También marcar en formulario_tutelas_trimestral si existe
$conexion->query("
    UPDATE formulario_tutelas_trimestral
    SET estado = 'FINALIZADO'
    WHERE fecha_inicio = '$fi' AND fecha_fin = '$ff'
");

echo json_encode(['ok' => true, 'msg' => 'Periodo finalizado correctamente']);
