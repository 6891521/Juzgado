<?php
include("conexion.php");

if (isset($_GET['id_incidente']) && is_numeric($_GET['id_incidente'])) {
  $id = $_GET['id_incidente'];

  $sql = "DELETE FROM incidentes WHERE id_incidentes = $id";
  $resultado = mysqli_query($conexion, $sql);

  if ($resultado) {
    header("Location: tabla_incidentes.php?eliminado=1");
    exit;
  } else {
    echo "⚠️ Error al eliminar: " . mysqli_error($conexion);
  }
} else {
  echo "⚠️ ID inválido para eliminar.";
}
?>