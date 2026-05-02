<?php
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

header("Content-Type: text/plain");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $sql = "INSERT INTO civil2dainstancia (
            fecha_auto, nro_proceso, demanda, tipo_proceso,
            demandante, demandado, actuacion, instancia,
            sustanciador, estado
          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

  $stmt = $conexion->prepare($sql);

  if (!$stmt) {
    echo "❌ Error al preparar la consulta: " . $conexion->error;
    exit;
  }

  $stmt->bind_param("ssssssssss",
    $_POST['fecha_auto'],
    $_POST['nro_proceso'],
    $_POST['demanda'],
    $_POST['tipo_proceso'],
    $_POST['demandante'],
    $_POST['demandado'],
    $_POST['actuacion'],
    $_POST['instancia'],
    $_POST['sustanciador'],
    $_POST['estado']
  );

  if ($stmt->execute()) {
    echo "OK";
  } else {
    echo "❌ Error al ejecutar: " . $stmt->error;
  }

  $stmt->close();
  $conexion->close();
} else {
  echo "❌ Método no permitido";
}
?>