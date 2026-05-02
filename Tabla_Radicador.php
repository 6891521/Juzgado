<?php
include("conexion.php");

// --- CONFIGURACIÓN DE PAGINACIÓN ---
$limite = 10; // Registros por página
$pagina = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;
$offset = ($pagina - 1) * $limite;

// Capturar filtros
$busqueda = trim($_GET['buscar'] ?? '');
$tipo_demanda = trim($_GET['tipo_demanda'] ?? '');
$fecha_inicio = trim($_GET['fecha_inicio'] ?? '');
$fecha_fin = trim($_GET['fecha_fin'] ?? '');

// 1. CONSTRUIR CONDICIONES (WHERE)
$where = " WHERE 1";
$params = [];
$tipos = '';

if ($busqueda !== '') {
    $where .= " AND nro_proceso LIKE ?";
    $params[] = "%$busqueda%";
    $tipos .= "s";
}

if ($tipo_demanda !== '' && strtoupper($tipo_demanda) !== 'TODAS') {
    $where .= " AND demanda = ?";
    $params[] = $tipo_demanda;
    $tipos .= "s";
}

if ($fecha_inicio && $fecha_fin) {
    $where .= " AND fecha_admision BETWEEN ? AND ?";
    $params[] = $fecha_inicio;
    $params[] = $fecha_fin;
    $tipos .= "ss";
}

// 2. CONTAR TOTAL DE REGISTROS PARA PAGINACIÓN
$sql_count = "SELECT COUNT(*) as total FROM radicador $where";
$stmt_count = $conexion->prepare($sql_count);
if ($params) {
    $stmt_count->bind_param($tipos, ...$params);
}
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $limite);

// 3. CONSULTA CON LIMIT Y OFFSET (Usando columna 'entrada')
$consulta = "SELECT * FROM radicador $where ORDER BY nro_proceso ASC LIMIT $limite OFFSET $offset";
$stmt = $conexion->prepare($consulta);
if ($params) {
    $stmt->bind_param($tipos, ...$params);
}
$stmt->execute();
$registros = $stmt->get_result();

// Opciones menú
$opciones_demanda = ['CIVIL', 'CIVIL 2DA INSTANCIA','TUTELA', 'INCIDENTE DESACATO', 'IMPUGNACION', 'OTROS ASUNTOS', 'ACCION CONSTITUCIONAL','CONSULTAS', 'TODAS'];

// Función para mantener filtros en los links
function mantenerFiltros($p) {
    $get = $_GET;
    $get['pagina'] = $p;
    return "?" . http_build_query($get);
}

/**
 * Función de escape segura para PHP 8.1+
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tabla Radicador | Gestión Judicial</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .encabezado { background: linear-gradient(135deg, #1F4E79 0%, #2c3e50 100%); color: white; padding: 20px; text-align: center; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .table-container-scroll { max-height: 60vh; overflow-y: auto; border: 1px solid #dee2e6; background: white; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        thead th { position: sticky; top: 0; background-color: #198754 !important; color: white; z-index: 10; border: none !important; font-weight: 500; font-size: 0.85rem; }
        tbody td { font-size: 0.85rem; vertical-align: middle; }
        .btn-xs { padding: 0.2rem 0.4rem; font-size: 0.75rem; }
        .badge-estado { background-color: #6c757d; font-weight: 500; }
        .pagination .page-link { color: #1F4E79; }
        .pagination .active > .page-link { background-color: #1F4E79 !important; border-color: #1F4E79 !important; }
    </style>
</head>
<body class="p-3">

<div class="container-fluid">
    <div class="encabezado shadow-sm">
        <h4 class="mb-0 text-uppercase tracking-wider">Registros - Tabla Radicador</h4>
        <small class="opacity-75">Página <?= $pagina ?> de <?= $total_paginas ?> | Total: <strong><?= $total_registros ?></strong> expedientes encontrados</small>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-secondary btn-sm shadow-sm"><i class="bi bi-house"></i> Menú</a>
            <?php if ($total_paginas > 0): ?>
                <a href="<?= mantenerFiltros($total_paginas); ?>#ultimo_fila" class="btn btn-info btn-sm text-white shadow-sm">
                    <i class="bi bi-arrow-down-square"></i> Ir al último registro
                </a>
            <?php endif; ?>
        </div>
        <div>
            <a href="agregar.php" class="btn btn-primary btn-sm shadow-sm"><i class="bi bi-plus-circle"></i> Nuevo Registro</a>
            <?php if ($total_registros > 0 && $fecha_inicio && $fecha_fin): ?>
                <a href="exportRad_Excel.php?<?= http_build_query($_GET) ?>" class="btn btn-success btn-sm shadow-sm">
                    <i class="bi bi-file-earmark-excel"></i> Exportar a Excel
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-3 bg-white rounded">
            <div class="row g-3">
                <div class="col-md-3 border-end">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="buscar" class="form-control form-control-sm" placeholder="Buscar N° Proceso..." value="<?= e($busqueda); ?>">
                        <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-search"></i></button>
                    </form>
                </div>
                <div class="col-md-9">
                    <form method="GET" class="row g-2">
                        <div class="col-md-4">
                            <select name="tipo_demanda" class="form-select form-select-sm">
                                <option value="">--- Clase de Demanda ---</option>
                                <?php foreach ($opciones_demanda as $opcion): ?>
                                    <option value="<?= $opcion ?>" <?= $tipo_demanda === $opcion ? 'selected' : '' ?>><?= $opcion ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?= e($fecha_inicio); ?>">
                        </div>
                        <div class="col-md-3">
                            <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?= e($fecha_fin); ?>">
                        </div>
                        <div class="col-md-2 d-flex gap-1">
                            <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-filter"></i> Filtrar</button>
                            <a href="Tabla_Radicador.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i></a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="table-container-scroll">
        <table class="table table-sm table-hover table-striped text-center align-middle mb-0">
            <thead>
                <tr>
                    <th width="120">N° Proceso</th>
                    <th width="100">F. Admisión</th>
                    <th>Entrada</th>
                    <th>Demanda</th>
                    <th>Tipo</th>
                    <th>Demandante</th>
                    <th>Demandado</th>
                    <th>Sustanciador</th>
                    <th>Instancia</th>
                    <th>Estado</th>
                    <th width="90">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($registros->num_rows > 0): 
                    $contador = 1;
                    $total_en_pagina = $registros->num_rows;
                    while ($fila = $registros->fetch_assoc()): 
                        $id_fila = ($contador == $total_en_pagina) ? 'id="ultimo_fila"' : '';
                ?>
                        <tr <?= $id_fila ?>>
                            <td><strong><?= e($fila['nro_proceso']); ?></strong></td>
                            <td><small class="text-muted"><?= e($fila['fecha_admision']); ?></small></td>
                            <td><?= e($fila['entrada'] ?? 'N/A'); ?></td>
                            <td><span class="badge bg-light text-dark border"><?= e($fila['demanda']); ?></span></td>
                            <td><small><?= e($fila['tipo_proceso']); ?></small></td>
                            <td class="text-truncate" style="max-width: 150px;"><small><?= e($fila['demandante']); ?></small></td>
                            <td class="text-truncate" style="max-width: 150px;"><small><?= e($fila['demandado']); ?></small></td>
                            <td><?= e($fila['sustanciador']); ?></td>
                            <td><?= e($fila['instancia']); ?></td>
                            <td><span class="badge badge-estado"><?= e($fila['estado']); ?></span></td>
                            <td>
                                <div class="btn-group">
                                    <a href="editar.php?nro_proceso=<?= urlencode($fila['nro_proceso']); ?>" class="btn btn-xs btn-warning text-white"><i class="bi bi-pencil-square"></i></a>
                                    <a href="eliminar.php?nro_proceso=<?= urlencode($fila['nro_proceso']); ?>" class="btn btn-xs btn-danger" onclick="return confirm('¿Eliminar registro?')"><i class="bi bi-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php 
                    $contador++;
                    endwhile; 
                else: ?>
                    <tr><td colspan="11" class="py-5 text-muted">No se encontraron registros.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_paginas > 1): ?>
    <nav class="mt-4">
        <ul class="pagination pagination-sm justify-content-center">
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
            for ($i = $inicio; $i <= $fin; $i++): 
            ?>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>