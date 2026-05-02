<?php
include("conexion.php");

// Captura los filtros del formulario
$tabla = $_POST['tabla_origen'] ?? '';
$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$nro_proceso = $_POST['nro_proceso'] ?? '';
$demanda = $_POST['demanda'] ?? '';
$tipo_proceso = $_POST['tipo_proceso'] ?? '';
$demandante = $_POST['demandante'] ?? '';
$demandado = $_POST['demandado'] ?? '';
$actuacion = $_POST['actuacion'] ?? '';
$instancia = $_POST['instancia'] ?? '';

$resultado = null;
$total = 0;

if ($tabla === 'radicador') {
  $filtros = [];

  if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $filtros[] = "fecha_admision BETWEEN '$fecha_inicio' AND '$fecha_fin'";
  }

  if (!empty($nro_proceso)) {
    $filtros[] = "nro_proceso LIKE '%$nro_proceso%'";
  }

  if (!empty($demanda)) {
    $filtros[] = "demanda = '$demanda'";
  }

  if (!empty($tipo_proceso)) {
    $filtros[] = "tipo_proceso LIKE '%$tipo_proceso%'";
  }

  if (!empty($demandante)) {
    $filtros[] = "demandante LIKE '%$demandante%'";
  }

  if (!empty($demandado)) {
    $filtros[] = "demandado LIKE '%$demandado%'";
  }

  if (!empty($actuacion)) {
    $filtros[] = "actuacion LIKE '%$actuacion%'";
  }

  if (!empty($instancia)) {
    $filtros[] = "instancia = '$instancia'";
  }

  $condicion = count($filtros) > 0 ? 'WHERE ' . implode(' AND ', $filtros) : '';
  $sql = "SELECT * FROM radicador $condicion ORDER BY fecha_admision DESC";
  
  $resultado = $conexion->query($sql);
  $total = $resultado->num_rows;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Resultado de Filtros</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="text-success">Resultados — Tabla: <strong><?= strtoupper($tabla) ?></strong></h5>
    <div>
      <a href="filtros.php" class="btn btn-outline-secondary">← Volver a filtros</a>
      <?php if ($total > 0): ?>
        <form action="exportar_excel.php" method="POST" class="d-inline">
          <?php foreach ($_POST as $clave => $valor): ?>
            <input type="hidden" name="<?= $clave ?>" value="<?= htmlspecialchars($valor) ?>">
          <?php endforeach; ?>
          <button type="submit" class="btn btn-success">Exportar a Excel</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($total > 0): ?>
    <div class="table-responsive shadow-sm rounded">
      <?php print_r($condicion);?>
      <table class="table table-bordered table-striped table-sm">
        <thead class="table-success text-center">
          <tr>
            <th>Fecha Admisión</th>
            <th>N° Proceso</th>
            <th>Demanda</th>
            <th>Tipo Proceso</th>
            <th>Demandante</th>
            <th>Demandado</th>
            <th>Actuación</th>
            <th>Instancia</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($fila = $resultado->fetch_assoc()): ?>
            <tr>
              <td><?= $fila['fecha_admision'] ?></td>
              <td><?= $fila['nro_proceso'] ?></td>
              <td><?= $fila['demanda'] ?></td>
              <td><?= $fila['tipo_proceso'] ?></td>
              <td><?= $fila['demandante'] ?></td>
              <td><?= $fila['demandado'] ?></td>
             
              <td><?= $fila['instancia'] ?></td>
            </tr>
          <?php endwhile; ?>
          <tr class="table-warning fw-bold text-center">
            <td colspan="8">Total registros encontrados: <?= $total ?></td>
          </tr>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="alert alert-warning text-center">⚠️ No se encontraron registros con los filtros aplicados.</div>
  <?php endif; ?>
</div>

</body>
</html>