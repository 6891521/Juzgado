<?php
include("conexion.php");

if (isset($_POST['nro_proceso'])) {
  $nro = $conexion->real_escape_string($_POST['nro_proceso']);
  $consulta = $conexion->query("SELECT * FROM radicador WHERE nro_proceso = '$nro'");

  if ($consulta && $consulta->num_rows > 0) {
    echo json_encode($consulta->fetch_assoc());
  } else {
    echo json_encode(['error' => 'No encontrado']);
  }
}
?>