<?php
include("conexion.php");

$nro_proceso = $_GET['nro_proceso'] ?? '';

$response = ['encontrado' => false];

if ($nro_proceso) {
  $stmt = $conexion->prepare("SELECT demanda, tipo_proceso, demandante, demandado, fecha_admision FROM incidentes WHERE nro_proceso = ?");
  $stmt->bind_param("s", $nro_proceso);
  $stmt->execute();
  $resultado = $stmt->get_result();

  if ($fila = $resultado->fetch_assoc()) {
    $response = [
      'encontrado' => true,
      'demanda' => $fila['demanda'],
      'tipo_proceso' => $fila['tipo_proceso'],
      'demandante' => $fila['demandante'],
      'demandado' => $fila['demandado'],
      'fecha_admision' => $fila['fecha_admision']
    ];
  }
}

header('Content-Type: application/json');
echo json_encode($response);
?>