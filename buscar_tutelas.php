<?php
include("conexion.php");
header('Content-Type: application/json');

$nro_proceso = $_GET['nro_proceso'] ?? '';

if (!$nro_proceso) {
  echo json_encode(["encontrado" => false, "error" => "Sin número de proceso"]);
  exit;
}

// Consulta en la tabla de tutelas
$stmt = $conexion->prepare("SELECT demanda, tipo_proceso, demandante, demandado, fecha_admision FROM tutelas WHERE nro_proceso = ? LIMIT 1");
$stmt->bind_param("s", $nro_proceso);
$stmt->execute();
$resultado = $stmt->get_result();

if ($fila = $resultado->fetch_assoc()) {
  echo json_encode([
    "encontrado" => true,
    "demanda" => $fila['demanda'],
    "tipo_proceso" => $fila['tipo_proceso'],
    "demandante" => $fila['demandante'],
    "demandado" => $fila['demandado'],
    "fecha_admision" => $fila['fecha_admision']
  ]);
} else {
  echo json_encode(["encontrado" => false]);
}