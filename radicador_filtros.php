<?php
include("conexion.php");

// Capturar filtros por GET
$fecha_inicio = $_GET['fecha_inicio'] ?? '';
$fecha_fin = $_GET['fecha_fin'] ?? '';
$nro_proceso = $_GET['nro_proceso'] ?? '';
$demanda = $_GET['demanda'] ?? '';
$tipo_proceso = $_GET['tipo_proceso'] ?? '';
$demandante = $_GET['demandante'] ?? '';
$demandado = $_GET['demandado'] ?? '';
$actuacion = $_GET['actuacion'] ?? '';
$instancia = $_GET['instancia'] ?? '';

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

$where = count($filtros) > 0 ? 'WHERE ' . implode(' AND ', $filtros) : '';
$sql = "SELECT * FROM radicador $where ORDER BY fecha_admision DESC";
$resultado = $conexion->query($sql);
$total = $resultado->num_rows;
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Radicador con Filtros</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">

  <div class="d-flex justify-content-between mb-3 align-items-center">
    <h4 class="text-success">Radicador — Filtros de Consulta</h4>
    <a href="index.php" class="btn btn-outline-secondary">← Menú Principal</a>
  </div>

  <!-- Formulario de filtros -->
  <form method="GET" class="row g-3 mb-4">

    <div class="col-md-3">
      <label class="form-label">Fecha Inicio</label>
      <input type="date" name="fecha_inicio" class="form-control" value="<?= $fecha_inicio ?>">
    </div>

    <div class="col-md-3">
      <label class="form-label">Fecha Fin</label>
      <input type="date" name="fecha_fin" class="form-control" value="<?= $fecha_fin ?>">
    </div>

    <div class="col-md-3">
      <label class="form-label">Nro. Proceso</label>
      <input type="text" name="nro_proceso" class="form-control" value="<?= $nro_proceso ?>">
    </div>

    <div class="col-md-3">
      <label class="form-label">Demanda</label>
      <select name="demanda" class="form-select">
        <option value="">Todas</option>
        <option value="TUTELAS" <?= $demanda == 'TUTELAS' ? 'selected' : '' ?>>TUTELAS</option>
        <option value="INCIDENTES" <?= $demanda == 'INCIDENTES' ? 'selected' : '' ?>>INCIDENTES</option>
        <option value="IMPUGNACIONES" <?= $demanda == 'IMPUGNACIONES' ? 'selected' : '' ?>>IMPUGNACIONES</option>
        <option value="ACCION CONSTITUCIONAL" <?= $demanda == 'ACCION CONSTITUCIONAL' ? 'selected' : '' ?>>ACCIÓN CONSTITUCIONAL</option>
        <option value="CIVIL" <?= $demanda == 'CIVIL' ? 'selected' : '' ?>>CIVIL</option>
      </select>
    </div>

    <div class="col-md-3">
      <label class="form-label">Tipo de Proceso</label>
      <input type="text" name="tipo_proceso" class="form-control" value="<?= $tipo_proceso ?>">
    </div>

    <div class="col-md-3">
      <label class="form-label">Demandante</label>
      <input type="text" name="demandante" class="form-control" value="<?= $demandante ?>">
    </div>

    <div class="col-md-3">
      <label class="form-label">Demandado</label>
      <input type="text" name="demandado" class="form-control" value="<?= $demandado ?>">
    </div>

    <div class="col-md-3">
      <label class="form-label">Actuación</label>
      <input type="text" name="actuacion" class="form-control" value="<?= $actuacion ?>">
    </div>

    <div class="col-md-3">
      <label class="form-label">Instancia</label>
      <select name="instancia" class="form-select">
        <option value="">Todas</option>
        <option value="Primera Instancia" <?= $instancia == 'Primera Instancia' ? 'selected' : '' ?>>Primera Instancia</option>
        <option value="Segunda Instancia" <?= $instancia == 'Segunda Instancia' ? 'selected' : '' ?>>Segunda Instancia</option>
      </select>
    </div>

    <div class="col-12 d-flex justify-content-between">
      <button type="submit" class="btn btn-success">Buscar</button>
      <a href="radicador_filtros.php" class="btn btn-outline-dark">Limpiar</a>
    </div>
  </form>

  <!-- Tabla de resultados -->
  <?php if ($total > 0): ?>
    <div class="table-responsive shadow-sm">
      <table class="table table-bordered table-striped table-sm">
        <thead class="table-success text-center">
          <tr>
            <th>Fecha Admisión</th>
            <th>N° Proceso</th>
            <th>Demanda</th>
            <th>Tipo Proceso</th>
            <th>Demandante</th>
            <th>Demandado</th>
   <!--         <th>Actuación</th> -->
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
  <!--            <td><?= $fila['actuacion'] ?></td> -->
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
    <div class="alert alert-warning text-center mt-4">No se encontraron registros con los filtros seleccionados.</div>
  <?php endif; ?>
</div>

</body>
</html>