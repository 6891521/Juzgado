<?php
include("conexion.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_autos'])) {
  $id = $_POST['id_autos'];

  // Recogemos todos los campos del formulario
  $campos = [
    'fecha_auto', 'nro_proceso', 'demanda', 'tipo_proceso', 'demandante',
    'demandado', 'actuacion', 'instancia', 'elaborado', 'estado', 'contautos'
  ];

  $valores = [];
  foreach ($campos as $campo) {
    $valores[$campo] = $_POST[$campo] ?? '';
  }

  // Armamos la consulta UPDATE con los campos modificables
  $sql = "
    UPDATE registro_autos SET
      fecha_auto = '{$valores['fecha_auto']}',
      nro_proceso = '{$valores['nro_proceso']}',
      demanda = '{$valores['demanda']}',
      tipo_proceso = '{$valores['tipo_proceso']}',
      demandante = '{$valores['demandante']}',
      demandado = '{$valores['demandado']}',
      actuacion = '{$valores['actuacion']}',
      instancia = '{$valores['instancia']}',
      elaborado = '{$valores['elaborado']}',
      estado = '{$valores['estado']}',
      contautos = '{$valores['contautos']}'
    WHERE id_autos = $id
  ";

  if (mysqli_query($conexion, $sql)) {
    header("Location: tabla_autos.php?editado=1");
    exit;
  } else {
    echo "⚠️ Error al actualizar: " . mysqli_error($conexion);
  }
} else {
  echo "⚠️ Solicitud no válida.";
}
?>