<?php
include("conexion.php");
header('Content-Type: application/json');

$nro_proceso = $_GET['nro_proceso'] ?? '';

if (!$nro_proceso) {
  echo json_encode(["encontrado" => false, "error" => "Número de proceso vacío"]);
  exit;
}

// Buscar en la tabla radicador
$stmt = $conexion->prepare("
  SELECT demanda, tipo_proceso, demandante, demandado, fecha_admision
  FROM radicador
  WHERE nro_proceso = ?
  LIMIT 1
");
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
  echo json_encode(["encontrado" => false, "error" => "No existe en radicador"]);
}