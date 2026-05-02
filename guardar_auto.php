<?php
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

$exito = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $sql = "INSERT INTO registro_autos (
            fecha_auto, nro_proceso, demanda, tipo_proceso,
            demandante, demandado, actuacion, instancia,
            elaborado, estado, contautos
          ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

  $stmt = $conexion->prepare($sql);
  $stmt->bind_param("sssssssssss",
    $_POST['fecha_auto'],
    $_POST['nro_proceso'],
    $_POST['demanda'],
    $_POST['tipo_proceso'],
    $_POST['demandante'],
    $_POST['demandado'],
    $_POST['actuacion'],
    $_POST['instancia'],
    $_POST['elaborado'],
    $_POST['estado'],
    $_POST['contautos']
  );

  if ($stmt->execute()) {
    $exito = true;
  }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registro Confirmado</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <meta http-equiv="refresh" content="2; URL=guardar_auto.php"> <!-- Redirige tras 2 segundos -->
</head>
<body class="bg-light">

<div class="container mt-5">
  <?php if ($exito): ?>
    <div class="alert alert-success text-center shadow" role="alert">
      ✅ Auto registrado exitosamente. Redirigiendo al formulario...
    </div>
  <?php else: ?>
    <div class="alert alert-danger text-center shadow" role="alert">
      ❌ Hubo un error al guardar el auto. Intenta nuevamente.
    </div>
  <?php endif; ?>
</div>

</body>
</html>