<?php
include("conexion.php");

// --- CONFIGURACIÓN DE PAGINACIÓN ---
$limite = 10;
$pagina = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;
$offset = ($pagina - 1) * $limite;

// Captura de filtros
$busqueda    = $_GET['buscar']       ?? '';
$tipo_demanda= $_GET['tipo_demanda'] ?? '';
$fecha_inicio= $_GET['fecha_inicio'] ?? '';
$fecha_fin   = $_GET['fecha_fin']    ?? '';
$filtro_estado = $_GET['filtro_estado'] ?? '';   // ← NUEVO filtro de estado
$accion      = $_GET['accion']       ?? '';

// 1. CONSTRUIR CONDICIONES
$where  = " WHERE 1";
$params = [];
$tipos  = '';

if ($accion === 'buscar' && !empty($busqueda)) {
    $where   .= " AND nro_proceso LIKE ?";
    $params[] = "%$busqueda%";
    $tipos   .= "s";
}

if ($accion === 'filtrar') {
    if (!empty($tipo_demanda)) {
        $where   .= " AND demanda = ?";
        $params[] = $tipo_demanda;
        $tipos   .= "s";
    }
    if (!empty($fecha_inicio) && !empty($fecha_fin)) {
        $where   .= " AND fecha_admision BETWEEN ? AND ?";
        $params[] = $fecha_inicio;
        $params[] = $fecha_fin;
        $tipos   .= "ss";
    }
    // FILTRO POR ESTADO ← NUEVO
    if (!empty($filtro_estado)) {
        $where   .= " AND Estado = ?";
        $params[] = $filtro_estado;
        $tipos   .= "s";
    }
}

// 2. CONTAR TOTAL
$sql_count  = "SELECT COUNT(*) as total FROM impugnaciones $where";
$stmt_count = $conexion->prepare($sql_count);
if ($params) { $stmt_count->bind_param($tipos, ...$params); }
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas   = ceil($total_registros / $limite);

// 3. CONSULTA PRINCIPAL
$consulta = "SELECT * FROM impugnaciones $where ORDER BY fecha_admision ASC LIMIT $limite OFFSET $offset";
$stmt     = $conexion->prepare($consulta);
if ($params) { $stmt->bind_param($tipos, ...$params); }
$stmt->execute();
$registros = $stmt->get_result();

$opciones_demanda = ['IMPUGNACION', 'CONSULTA IMPUGNACIONES'];

// Conteo rápido de cada estado para mostrar badges en los botones
$counts = ['PENDIENTE' => 0, 'VIGENTE' => 0, 'TERMINADO' => 0];
$res_counts = $conexion->query("SELECT Estado, COUNT(*) as c FROM impugnaciones GROUP BY Estado");
if ($res_counts) {
    while ($row = $res_counts->fetch_assoc()) {
        $key = strtoupper(trim($row['Estado']));
        if (isset($counts[$key])) $counts[$key] = (int)$row['c'];
    }
}

function mantenerFiltros($p) {
    $get = $_GET;
    $get['pagina'] = $p;
    return "?" . http_build_query($get);
}
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Colores de badge por estado
function badgeEstado($estado) {
    switch (strtoupper(trim($estado))) {
        case 'TERMINADO': return 'bg-success';
        case 'VIGENTE':   return 'bg-primary';
        case 'PENDIENTE': return 'bg-warning text-dark';
        default:          return 'bg-secondary';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Tabla Impugnaciones</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    .encabezado {
        background: linear-gradient(135deg, #1F4E79 0%, #0e64bb 100%);
        color: white; padding: 15px; border-radius: 8px;
    }
    .encabezado img { max-height: 50px; background: white; padding: 2px; border-radius: 3px; }
    thead th { background-color: #b7b6c4 !important; color: white; font-size: 0.85rem; }
    tbody td { font-size: 0.8rem; }

    /* Botones rápidos de estado */
    .btn-estado { border-radius: 20px; font-size: 0.78rem; font-weight: 600; }
    .btn-estado.activo-PENDIENTE  { background:#ffc107; border-color:#ffc107; color:#212529; }
    .btn-estado.activo-VIGENTE    { background:#0d6efd; border-color:#0d6efd; color:#fff; }
    .btn-estado.activo-TERMINADO  { background:#198754; border-color:#198754; color:#fff; }
  </style>
</head>
<body class="bg-light p-3">

<div class="container-fluid">

  <!-- ENCABEZADO -->
  <div class="encabezado mb-3 d-flex justify-content-between align-items-center shadow-sm">
    <div class="d-flex align-items-center gap-3">
        <img src="img/Logo_Ramajud.png" alt="Logo">
        <h5 class="mb-0">REGISTROS - TABLA IMPUGNACIONES</h5>
    </div>
    <div class="d-flex gap-2">
        <?php if (isset($_GET['actualizado'])): ?>
            <span class="badge bg-success fs-6 align-self-center">✔ Guardado correctamente</span>
        <?php endif; ?>
        <?php if ($total_registros > 0): ?>
            <a href="exportImp_Excel.php?<?= http_build_query($_GET) ?>" class="btn btn-success btn-sm">
                <i class="bi bi-file-earmark-excel"></i> Exportar Excel
            </a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-light btn-sm">← Volver</a>
    </div>
  </div>

  <!-- BOTONES RÁPIDOS DE FILTRO POR ESTADO -->
  <div class="mb-3 d-flex flex-wrap gap-2 align-items-center">
    <span class="fw-bold text-secondary me-1"><i class="bi bi-funnel"></i> Filtrar por Estado:</span>

    <!-- Todos -->
    <a href="tabla_impugnaciones.php"
       class="btn btn-sm btn-outline-secondary btn-estado <?= empty($filtro_estado) && $accion !== 'buscar' && $accion !== 'filtrar' ? 'active' : '' ?>">
        📋 Todos <span class="badge bg-secondary ms-1"><?= array_sum($counts) ?></span>
    </a>

    <!-- PENDIENTE -->
    <?php
        $url_pendiente = "tabla_impugnaciones.php?" . http_build_query(array_merge($_GET, ['accion' => 'filtrar', 'filtro_estado' => 'PENDIENTE', 'pagina' => 1]));
        $activo_pend   = ($filtro_estado === 'PENDIENTE') ? 'activo-PENDIENTE' : 'btn-outline-warning';
    ?>
    <a href="<?= $url_pendiente ?>"
       class="btn btn-sm btn-estado <?= $activo_pend ?>">
        ⏳ Pendiente <span class="badge bg-secondary ms-1"><?= $counts['PENDIENTE'] ?></span>
    </a>

    <!-- VIGENTE -->
    <?php
        $url_vigente = "tabla_impugnaciones.php?" . http_build_query(array_merge($_GET, ['accion' => 'filtrar', 'filtro_estado' => 'VIGENTE', 'pagina' => 1]));
        $activo_vig  = ($filtro_estado === 'VIGENTE') ? 'activo-VIGENTE' : 'btn-outline-primary';
    ?>
    <a href="<?= $url_vigente ?>"
       class="btn btn-sm btn-estado <?= $activo_vig ?>">
        🔵 Vigente <span class="badge bg-secondary ms-1"><?= $counts['VIGENTE'] ?></span>
    </a>

    <!-- TERMINADO -->
    <?php
        $url_terminado = "tabla_impugnaciones.php?" . http_build_query(array_merge($_GET, ['accion' => 'filtrar', 'filtro_estado' => 'TERMINADO', 'pagina' => 1]));
        $activo_term   = ($filtro_estado === 'TERMINADO') ? 'activo-TERMINADO' : 'btn-outline-success';
    ?>
    <a href="<?= $url_terminado ?>"
       class="btn btn-sm btn-estado <?= $activo_term ?>">
        ✅ Terminado <span class="badge bg-secondary ms-1"><?= $counts['TERMINADO'] ?></span>
    </a>
  </div>

  <!-- FORMULARIO DE BÚSQUEDA/FILTRO -->
  <form method="GET" class="bg-white p-3 border rounded shadow-sm mb-4">
    <!-- Preservar filtro de estado si ya está activo -->
    <?php if (!empty($filtro_estado)): ?>
        <input type="hidden" name="filtro_estado" value="<?= e($filtro_estado) ?>">
    <?php endif; ?>

    <div class="row align-items-end g-2">
      <div class="col-md-3">
        <label class="form-label small fw-bold">N° de Proceso</label>
        <input type="text" name="buscar" class="form-control form-control-sm"
               value="<?= e($busqueda) ?>" placeholder="Ej: 2023-00001">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-bold">Tipo Demanda</label>
        <select name="tipo_demanda" class="form-select form-select-sm">
          <option value="">Todas</option>
          <?php foreach ($opciones_demanda as $opcion): ?>
            <option value="<?= $opcion ?>" <?= $tipo_demanda === $opcion ? 'selected' : '' ?>><?= $opcion ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-bold">Estado</label>
        <select name="filtro_estado" class="form-select form-select-sm">
          <option value="">Todos</option>
          <option value="PENDIENTE"  <?= $filtro_estado === 'PENDIENTE'  ? 'selected' : '' ?>>⏳ Pendiente</option>
          <option value="VIGENTE"    <?= $filtro_estado === 'VIGENTE'    ? 'selected' : '' ?>>🔵 Vigente</option>
          <option value="TERMINADO"  <?= $filtro_estado === 'TERMINADO'  ? 'selected' : '' ?>>✅ Terminado</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-bold">Desde</label>
        <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?= e($fecha_inicio) ?>">
      </div>
      <div class="col-md-1">
        <label class="form-label small fw-bold">Hasta</label>
        <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?= e($fecha_fin) ?>">
      </div>
      <div class="col-md-2 d-flex gap-1">
        <button type="submit" name="accion" value="buscar" class="btn btn-primary btn-sm flex-fill">Buscar</button>
        <button type="submit" name="accion" value="filtrar" class="btn btn-success btn-sm flex-fill">Filtrar</button>
        <a href="tabla_impugnaciones.php" class="btn btn-secondary btn-sm">✖</a>
      </div>
    </div>

    <!-- Indicador del filtro activo -->
    <?php if (!empty($filtro_estado)): ?>
    <div class="mt-2">
        <span class="badge <?= badgeEstado($filtro_estado) ?> me-1">
            Filtrando por: <?= e($filtro_estado) ?>
        </span>
        <span class="text-muted small"><?= $total_registros ?> registro(s) encontrado(s)</span>
    </div>
    <?php endif; ?>
  </form>

  <!-- TABLA -->
  <div class="table-responsive shadow-sm bg-white rounded">
    <table class="table table-bordered table-hover table-striped text-center align-middle mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>N° Proceso</th>
          <th>Demanda</th>
          <th>Demandante</th>
          <th>Demandado</th>
          <th>F. Admisión</th>
          <th>F. Decisión</th>
          <th>Decisión</th>
          <th>Elaboró</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($registros->num_rows > 0): ?>
          <?php while ($fila = $registros->fetch_assoc()): ?>
            <tr>
              <td><?= e($fila['id_impugnaciones']) ?></td>
              <td><strong><?= e($fila['nro_proceso']) ?></strong></td>
              <td><?= e($fila['demanda']) ?></td>
              <td class="text-truncate" style="max-width:150px;"><?= e($fila['demandante']) ?></td>
              <td class="text-truncate" style="max-width:150px;"><?= e($fila['demandado']) ?></td>
              <td><?= e($fila['fecha_admision']) ?></td>
              <td><?= ($fila['fecha_decision'] && $fila['fecha_decision'] !== '0000-00-00') ? e($fila['fecha_decision']) : '—' ?></td>
              <td style="max-width:200px;"><small><?= e($fila['decision']) ?></small></td>
              <td><?= e($fila['elaboro']) ?></td>
              <td>
                <span class="badge <?= badgeEstado($fila['Estado']) ?>">
                    <?= e($fila['Estado']) ?>
                </span>
              </td>
              <td>
                <div class="btn-group">
                  <a href="editar_impugnaciones.php?id_impugnaciones=<?= $fila['id_impugnaciones'] ?>"
                     class="btn btn-warning btn-sm" title="Editar">
                     <i class="bi bi-pencil"></i>
                  </a>
                  <a href="eliminar_impugnaciones.php?id_impugnaciones=<?= $fila['id_impugnaciones'] ?>"
                     class="btn btn-danger btn-sm" title="Eliminar"
                     onclick="return confirm('¿Seguro que desea eliminar este registro?')">
                     <i class="bi bi-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="11" class="py-4 text-muted">No se encontraron resultados.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- PAGINACIÓN -->
  <?php if ($total_paginas > 1): ?>
  <nav class="mt-3">
    <ul class="pagination pagination-sm justify-content-center">
      <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= mantenerFiltros($pagina - 1) ?>">Anterior</a>
      </li>
      <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
        <li class="page-item <?= $pagina == $i ? 'active' : '' ?>">
          <a class="page-link" href="<?= mantenerFiltros($i) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
      <li class="page-item <?= $pagina >= $total_paginas ? 'disabled' : '' ?>">
        <a class="page-link" href="<?= mantenerFiltros($pagina + 1) ?>">Siguiente</a>
      </li>
    </ul>
  </nav>
  <?php endif; ?>

</div>
</body>
</html>
