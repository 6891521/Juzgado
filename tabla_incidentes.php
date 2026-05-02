<?php
include("conexion.php");

// --- CONFIGURACIÓN DE PAGINACIÓN ---
$limite = 10; 
$pagina = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;
$offset = ($pagina - 1) * $limite;

/**
 * Función para convertir fecha dd/mm/yyyy → yyyy-mm-dd para MySQL
 */
function convertirFecha($fecha) {
    $fecha_limpia = str_replace(['/', ' ', '.', '-'], '', trim($fecha));
    if (strlen($fecha_limpia) === 8) {
        $dia = substr($fecha_limpia, 0, 2);
        $mes = substr($fecha_limpia, 2, 2);
        $anio = substr($fecha_limpia, 4, 4);
        if (checkdate((int)$mes, (int)$dia, (int)$anio)) {
            return $anio . '-' . $mes . '-' . $dia;
        }
    }
    return ''; 
}

/**
 * Función para obtener la clase del badge según el estado
 */
function getBadgeEstado($estado) {
    switch (strtoupper(trim($estado))) {
        case 'TERMINADO':
            return 'bg-success';            // Verde
        case 'ACTIVO':
            return 'bg-primary';            // Azul
        case 'PENDIENTE':
            return 'bg-secondary';          // Gris
        default:
            return 'bg-info text-dark';     // Celeste (fallback)
    }
}

// Captura de filtros
$busqueda = trim($_GET['buscar'] ?? '');
$tipo_demanda = $_GET['tipo_demanda'] ?? '';
$estado_filtro = $_GET['estado'] ?? '';
$fecha_inicio_raw = trim($_GET['fecha_inicio'] ?? '');
$fecha_fin_raw = trim($_GET['fecha_fin'] ?? '');
$accion = $_GET['accion'] ?? '';

$fecha_inicio = convertirFecha($fecha_inicio_raw);
$fecha_fin = convertirFecha($fecha_fin_raw);

// 1. CONSTRUIR CONDICIONES (WHERE)
$where = " WHERE 1";
$params = [];
$tipos = '';

if (!empty($busqueda)) {
    $where .= " AND nro_proceso LIKE ?";
    $params[] = "%$busqueda%";
    $tipos .= "s";
}

if ($accion === 'filtrar') {
    if (!empty($tipo_demanda)) {
        $where .= " AND demanda = ?";
        $params[] = $tipo_demanda;
        $tipos .= "s";
    }
    if (!empty($estado_filtro)) {
        $where .= " AND Estado = ?";
        $params[] = $estado_filtro;
        $tipos .= "s";
    }
    if (!empty($fecha_inicio) && !empty($fecha_fin)) {
        $where .= " AND fecha_admision BETWEEN ? AND ?";
        $params[] = $fecha_inicio;
        $params[] = $fecha_fin;
        $tipos .= "ss";
    }
}

// 2. CONTAR TOTAL PARA PAGINACIÓN
$sql_count = "SELECT COUNT(*) as total FROM incidentes $where";
$stmt_count = $conexion->prepare($sql_count);
if (!empty($params)) {
    $stmt_count->bind_param($tipos, ...$params);
}
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $limite);

// 3. CONSULTA CON LIMIT Y OFFSET
$consulta = "SELECT * FROM incidentes $where ORDER BY fecha_admision ASC LIMIT $limite OFFSET $offset";
$stmt = $conexion->prepare($consulta);
if (!empty($params)) {
    $stmt->bind_param($tipos, ...$params);
}
$stmt->execute();
$registros = $stmt->get_result();

$opciones_demanda = ['INCIDENTE DESACATO', 'CONSULTA INCIDENTES'];
$opciones_estado = ['ACTIVO', 'TERMINADO', 'PENDIENTE'];

function mantenerFiltros($p) {
    $get = $_GET;
    $get['pagina'] = $p;
    return "?" . http_build_query($get);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tabla Incidentes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .encabezado-principal { background-color: #1F4E79; color: white; padding: 15px; text-align: center; border-radius: 6px; position: relative; }
        .logo-rama { position: absolute; left: 20px; top: 15px; max-height: 50px; }
        .table-container-scroll { max-height: 50vh; overflow-y: auto; border: 1px solid #dee2e6; background: white; }
        thead th { position: sticky; top: 0; background-color: #28a745 !important; color: white; z-index: 10; border: 1px solid #dee2e6; }
        .page-link { color: #1F4E79; }
        .active > .page-link { background-color: #1F4E79 !important; border-color: #1F4E79 !important; }
        .btn-xs { padding: 0.25rem 0.4rem; font-size: 0.75rem; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid px-4 mt-4">
    <div class="encabezado-principal mb-3 shadow-sm">
        <img src="img/Logo_Ramajud.png" alt="Logo" class="logo-rama">
        <h5 class="mb-0">REGISTROS - TABLA INCIDENTES</h5>
        <small>Página <?= $pagina ?> de <?= max(1, $total_paginas) ?> | Total: <?= $total_registros ?> registros</small>
    </div>

    <div class="row mb-3 align-items-center">
        <div class="col-md-6 d-flex gap-2">
            <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-house"></i> Menú</a>
            <?php if ($total_paginas > 0): ?>
                <a href="<?= mantenerFiltros($total_paginas); ?>#ultimo_fila" class="btn btn-info btn-sm text-white">
                    <i class="bi bi-arrow-down-square"></i> Ir al último registro
                </a>
            <?php endif; ?>
        </div>
        <div class="col-md-6 text-end">
            <?php if (!empty($accion) && $total_registros > 0): 
                $query_excel = http_build_query([
                    'fecha_inicio' => $fecha_inicio_raw,
                    'fecha_fin'    => $fecha_fin_raw,
                    'tipo_demanda' => $tipo_demanda,
                    'estado'       => $estado_filtro,
                    'buscar'       => $busqueda,
                    'accion'       => $accion
                ]);
            ?>
                <a href="exportaincidente_excel.php?<?= $query_excel ?>" class="btn btn-success btn-sm shadow-sm">
                    <i class="bi bi-file-earmark-excel"></i> Exportar Resultados a Excel
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1 fw-bold">N° de Proceso</label>
                    <div class="input-group input-group-sm">
                        <input type="text" name="buscar" class="form-control" placeholder="Buscar..." value="<?= htmlspecialchars($busqueda); ?>">
                        <button type="submit" name="accion" value="buscar" class="btn btn-primary"><i class="bi bi-search"></i></button>
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1 fw-bold">Tipo Demanda</label>
                    <select name="tipo_demanda" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        <?php foreach ($opciones_demanda as $opcion): ?>
                            <option value="<?= $opcion ?>" <?= $tipo_demanda === $opcion ? 'selected' : '' ?>><?= $opcion ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1 fw-bold">Estado</label>
                    <select name="estado" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <?php foreach ($opciones_estado as $op): ?>
                            <option value="<?= $op ?>" <?= $estado_filtro === $op ? 'selected' : '' ?>><?= $op ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1 fw-bold">Desde (DD/MM/YYYY)</label>
                    <input type="text" name="fecha_inicio" class="form-control form-control-sm" onkeyup="formatearFecha(this)" maxlength="10" placeholder="01/01/2025" value="<?= htmlspecialchars($fecha_inicio_raw); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1 fw-bold">Hasta (DD/MM/YYYY)</label>
                    <input type="text" name="fecha_fin" class="form-control form-control-sm" onkeyup="formatearFecha(this)" maxlength="10" placeholder="31/12/2025" value="<?= htmlspecialchars($fecha_fin_raw); ?>">
                </div>
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" name="accion" value="filtrar" class="btn btn-success btn-sm w-100" title="Filtrar"><i class="bi bi-funnel"></i></button>
                    <a href="tabla_incidentes.php" class="btn btn-secondary btn-sm" title="Limpiar"><i class="bi bi-arrow-clockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive table-container-scroll rounded shadow-sm">
        <table class="table table-sm table-bordered table-hover table-striped text-center align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>N° Proceso</th>
                    <th>Demanda</th>
                    <th>Tipo Proceso</th>
                    <th>Demandante</th>
                    <th>Demandado</th>
                    <th>F. Admisión</th>        
                    <th>F. Decisión</th>
                    <th>Decisión</th>
                    <th>Cont. Admisión</th>
                    <th>Cont. Decisión</th>
                    <th>Elaboró</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($registros->num_rows > 0): 
                    $contador = 1;
                    while ($fila = $registros->fetch_assoc()): 
                        $id_fila = ($contador == $registros->num_rows) ? 'id="ultimo_fila"' : '';
                ?>
                    <tr <?= $id_fila ?>>
                        <td><?= htmlspecialchars($fila['id_incidentes']); ?></td>
                        <td><small><strong><?= htmlspecialchars($fila['nro_proceso']); ?></strong></small></td>
                        <td><?= htmlspecialchars($fila['demanda']); ?></td>
                        <td><small><?= htmlspecialchars($fila['tipo_proceso']); ?></small></td>
                        <td><small><?= htmlspecialchars($fila['demandante']); ?></small></td>
                        <td><small><?= htmlspecialchars($fila['demandado']); ?></small></td>
                        <td><?= htmlspecialchars($fila['fecha_admision']); ?></td>           
                        <td><?= htmlspecialchars($fila['fecha_decision']); ?></td>
                        <td><small><?= htmlspecialchars($fila['decision']); ?></small></td>
                        <td><?= htmlspecialchars($fila['cont_admision']); ?></td>
                        <td><?= htmlspecialchars($fila['cont_decision']); ?></td>
                        <td><?= htmlspecialchars($fila['elaboro']); ?></td>
                        <td>
                            <span class="badge <?= getBadgeEstado($fila['Estado']); ?>">
                                <?= htmlspecialchars($fila['Estado']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="editar_incidentes.php?id_incidentes=<?= urlencode($fila['id_incidentes']) ?>" class="btn btn-xs btn-warning"><i class="bi bi-pencil"></i></a>
                                <a href="eliminar_incidentes.php?id_incidente=<?= urlencode($fila['id_incidentes']) ?>" class="btn btn-xs btn-danger" onclick="return confirm('¿Eliminar?')"><i class="bi bi-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                <?php $contador++; endwhile; else: ?>
                    <tr><td colspan="14" class="py-4">No se encontraron registros.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_paginas > 1): ?>
    <nav class="my-4">
        <ul class="pagination pagination-sm justify-content-center shadow-sm">
            <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= mantenerFiltros(1) ?>"><i class="bi bi-chevron-double-left"></i> Primero</a>
            </li>
            <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= mantenerFiltros($pagina - 1) ?>">Anterior</a>
            </li>
            <?php 
            $rango = 2;
            $inicio = max(1, $pagina - $rango);
            $fin = min($total_paginas, $pagina + $rango);
            for ($i = $inicio; $i <= $fin; $i++): ?>
                <li class="page-item <?= $pagina == $i ? 'active' : '' ?>">
                    <a class="page-link" href="<?= mantenerFiltros($i) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $pagina >= $total_paginas ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= mantenerFiltros($pagina + 1) ?>">Siguiente</a>
            </li>
            <li class="page-item <?= $pagina >= $total_paginas ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= mantenerFiltros($total_paginas) ?>">Último <i class="bi bi-chevron-double-right"></i></a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>
</div>

<script>
function formatearFecha(input) {
    var fecha = input.value.replace(/\D/g, ''); 
    var partes = [];
    if (fecha.length > 0) partes.push(fecha.substring(0, 2)); 
    if (fecha.length > 2) partes.push(fecha.substring(2, 4)); 
    if (fecha.length > 4) partes.push(fecha.substring(4, 8)); 
    input.value = partes.join('/');
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>