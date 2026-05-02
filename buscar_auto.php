<?php
include("conexion.php");

$nro = $_GET['nro_proceso'] ?? '';
$response = ['encontrado' => false];

if ($nro) {
  $sql = "SELECT demanda, tipo_proceso, demandante, demandado 
          FROM radicador 
          WHERE nro_proceso = ?";
  
  $stmt = $conexion->prepare($sql);
  $stmt->bind_param("s", $nro);
  $stmt->execute();
  $resultado = $stmt->get_result();

  if ($resultado && $resultado->num_rows > 0) {
    $datos = $resultado->fetch_assoc();
    $response = [
      'demanda' => $datos['demanda'] ?? '',
      'tipo_proceso' => $datos['tipo_proceso'] ?? '',
      'demandante' => $datos['demandante'] ?? '',
      'demandado' => $datos['demandado'] ?? '',
      'encontrado' => true
    ];
  }
}

// ✅ Enviar respuesta en formato JSON
header('Content-Type: application/json');
echo json_encode($response);