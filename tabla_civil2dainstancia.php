<?php
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

// --- CONFIGURACIÓN DE PAGINACIÓN ---
$limite = 10; 
$pagina = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina - 1) * $limite;

// --- CAPTURA DE FILTROS ---
$busqueda = trim($_GET['buscar'] ?? '');
$fecha_inicio = trim($_GET['fecha_inicio'] ?? '');
$fecha_fin = trim($_GET['fecha_fin'] ?? '');

// --- CONSTRUCCIÓN DE LA CONSULTA ---
$where = " WHERE 1";
$params = [];
$tipos = '';

if ($busqueda !== '') {
    $where .= " AND nro_proceso LIKE ?";
    $params[] = "%$busqueda%";
    $tipos .= "s";
}
if ($fecha_inicio && $fecha_fin) {
    $where .= " AND fecha_auto BETWEEN ? AND ?";
    $params[] = $fecha_inicio;
    $params[] = $fecha_fin;
    $tipos .= "ss";
}

// Contar total para paginación
$sql_count = "SELECT COUNT(*) as total FROM civil2dainstancia $where";
$stmt_count = $conexion->prepare($sql_count);
if ($params) $stmt_count->bind_param($tipos, ...$params);
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $limite);

// Consulta principal con el nuevo orden
$sql = "SELECT * FROM civil2dainstancia $where ORDER BY fecha_auto DESC LIMIT $limite OFFSET $offset";
$stmt = $conexion->prepare($sql);
if ($params) $stmt->bind_param($tipos, ...$params);
$stmt->execute();
$registros = $stmt->get_result();

function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tabla Civil 2da Instancia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .encabezado-azul { background-color: #1F4E79; color: white; padding: 10px; text-align: center; }
        thead th { background-color: #198754 !important; color: white; border: 1px solid #dee2e6; font-size: 0.78rem; text-transform: uppercase; }
        tbody td { font-size: 0.80rem; vertical-align: middle; border: 1px solid #dee2e6; }
        .badge-terminado { background-color: #dc3545; color: white; }
        .badge-pendiente { background-color: #ffc107; color: black; }
        .badge-vigente { background-color: #198754; color: white; }
        .btn-xs { padding: 0.1rem 0.3rem; font-size: 0.75rem; }
    </style>
</head>
<body class="p-3 bg-light">

<div class="container-fluid">
    <div class="encabezado-azul mb-3 shadow-sm rounded">
        <h4 class="mb-0 text-uppercase">Registros - Civil 2da Instancia</h4>
        <small>Página <?= $pagina ?> de <?= $total_paginas ?> | Total: <?= $total_registros ?></small>
    </div>

    <div class="d-flex justify-content-between mb-3">
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-sm btn-secondary"><i class="bi bi-house"></i> Menú</a>
            <a href="?pagina=1" class="btn btn-sm btn-dark"><i class="bi bi-chevron-double-left"></i> Primero</a>
            <a href="?pagina=<?= $total_paginas ?>" class="btn btn-sm btn-info text-white">Último <i class="bi bi-chevron-double-right"></i></a>
        </div>
        <div class="d-flex gap-2">
            <a href="civil2dainstancia.php" class="btn btn-sm btn-warning fw-bold">NUEVO / CORREGIR</a>
            <a href="exportar_civil2da_excel.php?<?= http_build_query($_GET) ?>" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-excel"></i> Exportar Excel</a>
        </div>
    </div>

    <div class="card mb-3 shadow-sm">
        <div class="card-body p-2">
            <form method="GET" class="row g-2">
                <div class="col-md-3">
                    <input type="text" name="buscar" class="form-control form-control-sm" placeholder="N° Proceso..." value="<?= e($busqueda) ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?= e($fecha_inicio) ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" name="fecha_fin" class="form-control form-control-sm" value="<?= e($fecha_fin) ?>">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-sm px-3">Aplicar Filtros</button>
                    <a href="Tabla_civil2dainstancia.php" class="btn btn-outline-secondary btn-sm">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-sm table-hover text-center mb-0">
            <thead>
                <tr>
                    <th>Fecha Auto</th>
                    <th>N° Proceso</th>
                    <th>Tipo de Proceso</th> <th>Partes</th>
                    <th>Entrada</th>
                    <th>Actuación</th>
                    <th>Instancia</th>
                    <th>Sustanciador</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($f = $registros->fetch_assoc()): ?>
                <tr>
                    <td><?= e($f['fecha_auto']) ?></td>
                    <td class="fw-bold text-primary"><?= e($f['nro_proceso']) ?></td>
                    <td><small><?= e($f['tipo_proceso']) ?></small></td> <td class="text-start">
                        <div style="font-size: 0.72rem;"><strong>DTE:</strong> <?= e($f['demandante']) ?></div>
                        <div style="font-size: 0.72rem;"><strong>DDO:</strong> <?= e($f['demandado']) ?></div>
                    </td>
                    <td><small><?= e($f['tipo_entrada']) ?></small></td>
                    <td><small><?= e($f['actuacion']) ?></small></td>
                    <td class="fw-bold"><?= e($f['instancia']) ?></td>
                    <td><?= e($f['sustanciador']) ?></td>
                    <td>
                        <?php 
                        $badge = 'badge-vigente';
                        if($f['estado'] == 'TERMINADO') $badge = 'badge-terminado';
                        if($f['estado'] == 'PENDIENTE') $badge = 'badge-pendiente';
                        ?>
                        <span class="badge <?= $badge ?>" style="font-size: 0.68rem;"><?= e($f['estado']) ?></span>
                    </td>
                    <td>
                        <div class="btn-group">
                            <a href="editar_civil2dainstancia.php?id=<?= $f['id_civil2dainstancia'] ?>" class="btn btn-xs btn-outline-primary"><i class="bi bi-pencil-square"></i></a>
                            <a href="eliminar.php?id=<?= $f['id_civil2dainstancia'] ?>" class="btn btn-xs btn-outline-danger" onclick="return confirm('¿Eliminar?')"><i class="bi bi-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <nav class="mt-3">
        <ul class="pagination pagination-sm justify-content-center">
            <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="?pagina=1&buscar=<?= urlencode($busqueda) ?>">«</a>
            </li>
            <?php for($i = max(1, $pagina-2); $i <= min($total_paginas, $pagina+2); $i++): ?>
                <li class="page-item <?= $pagina == $i ? 'active' : '' ?>">
                    <a class="page-link" href="?pagina=<?= $i ?>&buscar=<?= urlencode($busqueda) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $pagina >= $total_paginas ? 'disabled' : '' ?>">
                <a class="page-link" href="?pagina=<?= $total_paginas ?>&buscar=<?= urlencode($busqueda) ?>">»</a>
            </li>
        </ul>
    </nav>
</div>
</body>
</html>