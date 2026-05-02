<?php
include("conexion.php");

$nro = $_POST['nro_proceso'] ?? '';
$response = ['error' => true];

if ($nro) {
  $sql = "SELECT demanda, tipo_proceso, demandante, demandado, sustanciador, instancia, estado 
          FROM radicador 
          WHERE nro_proceso = ?";
  $stmt = $conexion->prepare($sql);

  if ($stmt) {
    $stmt->bind_param("s", $nro);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado && $resultado->num_rows > 0) {
      $datos = $resultado->fetch_assoc();
      $response = [
        'demanda'      => $datos['demanda'] ?? '',
        'tipo_proceso' => $datos['tipo_proceso'] ?? '',
        'demandante'   => $datos['demandante'] ?? '',
        'demandado'    => $datos['demandado'] ?? '',
        'sustanciador' => $datos['sustanciador'] ?? '',
        'instancia'    => $datos['instancia'] ?? '',
        'estado'       => $datos['estado'] ?? '',
        'error'        => false
      ];
    }
  } else {
    $response['error'] = "Falló la preparación del query.";
  }
}

header('Content-Type: application/json');
echo json_encode($response);