<?php
include("conexion.php");

// Tablas disponibles
$tablas = [
  'radicador' => 'radicador',
  'tutelas' => 'registro_tutelas',
  'impugnaciones' => 'registro_impugnaciones',
  'incidentes' => 'registro_incidentes'
];

// Captura tabla seleccionada
$tabla_seleccionada = $_GET['tabla'] ?? '';
$tabla = $tablas[$tabla_seleccionada] ?? '';
$buscar = isset($_GET['buscar']);
$usarFiltros = isset($_GET['filtros']);

// Captura filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? '';
$fecha_fin = $_GET['fecha_fin'] ?? '';
$nro_proceso = $_GET['nro_proceso'] ?? '';
$demanda = $_GET['demanda'] ?? '';
$tipo_proceso = $_GET['tipo_proceso'] ?? '';
$demandante = $_GET['demandante'] ?? '';
$demandado = $_GET['demandado'] ?? '';
$actuacion = $_GET['actuacion'] ?? '';
$instancia = $_GET['instancia'] ?? '';

$resultado = null;
$total = 0;

if ($tabla && $buscar) {
  $filtros = [];

  if ($usarFiltros) {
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
  }

  $where = count($filtros) > 0 ? 'WHERE ' . implode(' AND ', $filtros) : '';
  $sql = "SELECT * FROM $tabla $where ORDER BY fecha_admision DESC";
  $resultado = $conexion->query($sql);
  $total = $resultado->num_rows;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Visor de Tablas Judiciales</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">

<div class="container mt-4 mb-3">
  <form method="GET" class="d-flex justify-content-center align-items-center gap-2">
    <label class="fw-bold">Tabla:</label>
    <select name="tabla" class="form-select w-auto" required>
      <option value="">Seleccione una tabla</option>
      <?php foreach ($tablas as $key => $valor): ?>
        <option value="<?= $key ?>" <?= $tabla_seleccionada === $key ? 'selected' : '' ?>>
          <?= ucfirst($key) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit" name="buscar" class="btn btn-success">
      <i class="bi bi-search"></i> Buscar
    </button>
  </form>
</div>

<?php if ($tabla && $buscar): ?>
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <p class="fw-bold mb-0">Registros encontrados: <?= $total ?></p>
      <form action="exportar_excel.php" method="POST" class="d-inline">
        <input type="hidden" name="tabla" value="<?= $tabla_seleccionada ?>">
        <?php foreach ($_GET as $key => $value): ?>
          <?php if (!in_array($key, ['tabla'])): ?>
            <input type="hidden" name="<?= $key ?>" value="<?= htmlspecialchars($value) ?>">
          <?php endif; ?>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-outline-success btn-sm">
          <i class="bi bi-file-earmark-excel"></i> Exportar a Excel
        </button>
      </form>
    </div>

    <?php if ($total > 0): ?>
      <div class="table-responsive">
        <table id="tabla_resultados" class="table table-bordered table-sm table-hover">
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
                <td><?= $fila['actuacion'] ?></td>
                <td><?= $fila['instancia'] ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-warning mt-3">No se encontraron registros en la tabla seleccionada.</div>
    <?php endif; ?>

        <!-- Filtros de búsqueda -->
    <h5 class="mt-5 text-primary">Filtros</h5>
    <form method="GET" class="row g-3 mb-4">
      <input type="hidden" name="tabla" value="<?= $tabla_seleccionada ?>">
      <input type="hidden" name="buscar" value="1">
      <input type="hidden" name="filtros" value="1">

      <div class="col-md-3">
        <label class="form-label">Fecha inicio</label>
        <input type="date" name="fecha_inicio" class="form-control" value="<?= $fecha_inicio ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Fecha fin</label>
        <input type="date" name="fecha_fin" class="form-control" value="<?= $fecha_fin ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">N° Proceso</label>
        <input type="text" name="nro_proceso" class="form-control" value="<?= $nro_proceso ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Demanda</label>
        <input type="text" name="demanda" class="form-control" value="<?= $demanda ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label">Tipo de proceso</label>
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
        <button type="submit" class="btn btn-success">Aplicar filtros</button>
        <a href="visor_tablas.php?tabla=<?= $tabla_seleccionada ?>&buscar=1" class="btn btn-outline-dark">Limpiar</a>
      </div>
    </form>
  </div>
<?php endif; ?>

<!-- Scripts Bootstrap + DataTables -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script>
  $(document).ready(function () {
    $('#tabla_resultados').DataTable({
      language: {
        url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
      }
    });
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>