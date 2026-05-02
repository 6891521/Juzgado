<?php
include("conexion.php");
$id_auto = $_GET['id_auto'] ?? null;

if (!$id_auto) {
  echo "⚠️ No se especificó el ID del auto.";
  exit;
}

$consulta = $conexion->prepare("SELECT * FROM registro_autos WHERE id_autos = ?");
$consulta->bind_param("i", $id_auto);
$consulta->execute();
$resultado = $consulta->get_result();
$datos = $resultado->fetch_assoc();

if (!$datos) {
  echo "⚠️ Registro no encontrado.";
  exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Auto</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center bg-success text-white p-3 rounded mb-4">
    <h5 class="m-0">✏️ Editar Auto Nº <?= htmlspecialchars($datos['id_autos']) ?></h5>
    <a href="tabla_autos.php" class="btn btn-light btn-sm">
      <i class="bi bi-arrow-left-circle"></i> Volver
    </a>
  </div>

  <form action="actualizar_auto.php" method="post" class="card p-4 shadow">
    <input type="hidden" name="id_autos" value="<?= htmlspecialchars($datos['id_autos']) ?>">

    <?php
    $campos = [
      'fecha_auto' => 'Fecha del Auto',
      'nro_proceso' => 'N° Proceso',
      'demanda' => 'Demanda',
      'tipo_proceso' => 'Tipo Proceso',
      'demandante' => 'Demandante',
      'demandado' => 'Demandado',
      'actuacion' => 'Actuación',
      'instancia' => 'Instancia',
      'elaborado' => 'Elaborado',
      'estado' => 'Estado',
      'contautos' => 'Contador Autos'
    ];
    ?>

    <div class="row g-3">
      <?php foreach ($campos as $campo => $etiqueta): ?>
        <div class="col-md-6">
          <label class="form-label"><?= $etiqueta ?>:</label>
          <input type="text" name="<?= $campo ?>" class="form-control form-control-sm"
            value="<?= htmlspecialchars($datos[$campo] ?? '') ?>">
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-4 d-flex gap-2">
      <button type="submit" class="btn btn-success">
        <i class="bi bi-save"></i> Guardar Cambios
      </button>
      <a href="tabla_autos.php" class="btn btn-outline-secondary">
        <i class="bi bi-x-circle"></i> Cancelar
      </a>
    </div>
  </form>
</div>

</body>
</html>