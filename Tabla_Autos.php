<?php
// Habilita la visualización de errores para depuración
ini_set('display_errors', 1);
error_reporting(E_ALL);

include("conexion.php");

// --- CONFIGURACIÓN DE PAGINACIÓN ---
$limite = 10; // Registros por página
$pagina = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina < 1) $pagina = 1;
$offset = ($pagina - 1) * $limite;

/**
 * Función para convertir fecha dd/mm/yyyy o ddmmyyyy → yyyy-mm-dd.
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

// Recoge parámetros
$busqueda = trim($_GET['buscar'] ?? '');
$tipo_demanda = $_GET['tipo_demanda'] ?? '';
$fecha_inicio_raw = $_GET['fecha_inicio'] ?? '';
$fecha_fin_raw = $_GET['fecha_fin'] ?? '';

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

if (!empty($tipo_demanda)) {
    $where .= " AND demanda = ?";
    $params[] = $tipo_demanda;
    $tipos .= "s";
}

if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $where .= " AND fecha_auto BETWEEN ? AND ?";
    $params[] = $fecha_inicio;
    $params[] = $fecha_fin;
    $tipos .= "ss";
}

// 2. CONTAR TOTAL PARA PAGINACIÓN
$sql_count = "SELECT COUNT(*) as total FROM registro_autos $where";
$stmt_count = $conexion->prepare($sql_count);
if (!empty($params)) {
    $stmt_count->bind_param($tipos, ...$params);
}
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $limite);

// 3. CONSULTA CON LIMIT Y OFFSET
$consulta = "SELECT * FROM registro_autos $where ORDER BY fecha_auto DESC LIMIT $limite OFFSET $offset";
$stmt = $conexion->prepare($consulta);
if (!empty($params)) {
    $stmt->bind_param($tipos, ...$params);
}
$stmt->execute();
$registros = $stmt->get_result();

$opciones_demanda = ['CIVIL', 'TUTELA', 'INCIDENTE', 'IMPUGNACIONES', 'CONSULTA INCIDENTES'];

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
    <title>Tabla Autos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .encabezado-principal { background-color: #1F4E79; color: white; padding: 15px; text-align: center; border-radius: 6px; }
        .table-container-scroll { max-height: 50vh; overflow-y: auto; border: 1px solid #dee2e6; background: white; }
        thead th { position: sticky; top: 0; background-color: #28a745 !important; color: white; z-index: 10; border: 1px solid #dee2e6; }
        .page-link { color: #1F4E79; }
        .active > .page-link { background-color: #1F4E79 !important; border-color: #1F4E79 !important; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid px-4 mt-4">
    <div class="encabezado-principal mb-3 shadow-sm">
        <h5 class="mb-0">📘 REGISTROS - TABLA AUTOS</h5>
        <small>Página <?= $pagina ?> de <?= $total_paginas ?> | Total: <?= $total_registros ?> registros</small>
    </div>

    <div class="row mb-3">
        <div class="col-md-6 d-flex gap-2">
            <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-house"></i> Menú</a>
            <?php if ($total_paginas > 0): ?>
                <a href="<?= mantenerFiltros($total_paginas); ?>#ultimo_fila" class="btn btn-info btn-sm text-white">
                    <i class="bi bi-arrow-down-square"></i> Ir al último registro
                </a>
            <?php endif; ?>
        </div>
        <div class="col-md-6 text-end">
            <?php if ($total_registros > 0): ?>
                <a href="exportAutos_excel.php?<?= http_build_query($_GET) ?>" class="btn btn-success btn-sm">
                    <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" class="row g-2">
                <div class="col-md-2">
                    <input type="text" name="buscar" class="form-control form-control-sm" placeholder="N° Proceso" value="<?= htmlspecialchars($busqueda); ?>">
                </div>
                <div class="col-md-2">
                    <select name="tipo_demanda" class="form-select form-select-sm">
                        <option value="">Tipo Demanda</option>
                        <?php foreach ($opciones_demanda as $opcion): ?>
                            <option value="<?= $opcion ?>" <?= $tipo_demanda === $opcion ? 'selected' : '' ?>><?= $opcion ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="text" name="fecha_inicio" class="form-control form-control-sm" placeholder="Inicio DD/MM/YYYY" onkeyup="formatearFecha(this)" value="<?= htmlspecialchars($fecha_inicio_raw); ?>">
                </div>
                <div class="col-md-2">
                    <input type="text" name="fecha_fin" class="form-control form-control-sm" placeholder="Fin DD/MM/YYYY" onkeyup="formatearFecha(this)" value="<?= htmlspecialchars($fecha_fin_raw); ?>">
                </div>
                <div class="col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Aplicar Filtros</button>
                    <a href="tabla_autos.php" class="btn btn-secondary btn-sm">Limpiar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container-scroll rounded shadow-sm">
        <table class="table table-sm table-bordered table-hover table-striped text-center align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha Auto</th>
                    <th>N° Proceso</th>
                    <th>Demanda</th>
                    <th>Tipo Proceso</th>
                    <th>Demandante</th>
                    <th>Demandado</th>
                    <th>Actuación</th>
                    <th>Instancia</th>
                    <th>Elaborado</th>
                    <th>Estado</th>
                    <th>Cont. Autos</th>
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
                        <td><?= $fila['id_autos']; ?></td>
                        <td><?= $fila['fecha_auto'] ? date('d/m/Y', strtotime($fila['fecha_auto'])) : ''; ?></td>
                        <td><strong><?= $fila['nro_proceso']; ?></strong></td>
                        <td><?= $fila['demanda']; ?></td>
                        <td><small><?= $fila['tipo_proceso']; ?></small></td>
                        <td><small><?= $fila['demandante']; ?></small></td>
                        <td><small><?= $fila['demandado']; ?></small></td>
                        <td><?= $fila['actuacion']; ?></td>
                        <td><?= $fila['instancia']; ?></td>
                        <td><?= $fila['elaborado']; ?></td>
                        <td><span class="badge bg-secondary"><?= $fila['estado']; ?></span></td>
                        <td><?= $fila['contautos']; ?></td>
                        <td>
                            <div class="btn-group">
                                <a href="editar_auto.php?id_auto=<?= $fila['id_autos']; ?>" class="btn btn-xs btn-warning"><i class="bi bi-pencil"></i></a>
                                <a href="eliminar_auto.php?id_auto=<?= $fila['id_autos']; ?>" class="btn btn-xs btn-danger" onclick="return confirm('¿Eliminar?')"><i class="bi bi-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                <?php $contador++; endwhile; else: ?>
                    <tr><td colspan="13" class="py-4">No se encontraron registros.</td></tr>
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