<?php
include("conexion.php");

$nro_proceso = $_GET['nro_proceso'] ?? null;

if ($nro_proceso) {
  $conexion->query("DELETE FROM radicador WHERE nro_proceso = '$nro_proceso'");
}

header("Location: Tabla_Radicador.php");
exit;