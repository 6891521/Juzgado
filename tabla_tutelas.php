<?php
/**
 * tabla_tutelas.php  – versión mejorada
 * Lista paginada de registros de la tabla tutelas con:
 *  - Filtros por N° proceso, estado, fechas
 *  - Panel lateral que muestra de qué columna del formulario SIERJU
 *    proviene cada registro (según su decisión/tipo_movimiento)
 *  - Exportar a Excel
 *  - Badges de estado con colores
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

include('conexion.php');

// --- CONFIGURACIÓN DE PAGINACIÓN ---
$limite = 15;
$pagina = isset($_GET['pagina']) && is_numeric($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
$offset = ($pagina - 1) * $limite;

/**
 * Convierte fecha dd/mm/yyyy → yyyy-mm-dd para MySQL
 */
function convertirFecha($fecha) {
    $f = preg_replace('/[^0-9]/', '', trim($fecha));
    if (strlen($f) === 8) {
        $d = substr($f,0,2); $m = substr($f,2,2); $a = substr($f,4,4);
        if (checkdate((int)$m,(int)$d,(int)$a)) return "$a-$m-$d";
    }
    return '';
}

/**
 * Mapea la decisión/tipo_movimiento a la columna SIERJU correspondiente
 */
function columnaFormulario($decision, $tipo_movimiento = '') {
    $d  = strtoupper(trim($decision ?? ''));
    $tm = strtoupper(trim($tipo_movimiento ?? ''));
    $buscar = $d ?: $tm;

    $mapa = [
        // Entradas
        'REPARTO'                       => ['col'=>'REPARTO (11.3.1)',     'grupo'=>'entrada', 'icon'=>'↓'],
        'INGRESO POR REPARTO'           => ['col'=>'REPARTO (11.3.1)',     'grupo'=>'entrada', 'icon'=>'↓'],
        'REINGRESO'                     => ['col'=>'REINGRESO (11.3.2)',   'grupo'=>'entrada', 'icon'=>'↓'],
        'REINGRESO NULIDAD'             => ['col'=>'REINGRESO (11.3.2)',   'grupo'=>'entrada', 'icon'=>'↓'],
        'COMPETENCIA'                   => ['col'=>'COMP. (11.3.3)',       'grupo'=>'entrada', 'icon'=>'↓'],
        'ENTRADA IMPEDIMENTO'           => ['col'=>'IMP. ENT. (11.3.4)',   'grupo'=>'entrada', 'icon'=>'↓'],
        'OTRA ENTRADA'                  => ['col'=>'OTR. ENT. (11.3.5)',   'grupo'=>'entrada-ne','icon'=>'↓'],
        // Salidas
        'CONCEDE'                       => ['col'=>'CONCEDE (11.4.1)',     'grupo'=>'salida',  'icon'=>'✓'],
        'CONCEDIDA'                     => ['col'=>'CONCEDE (11.4.1)',     'grupo'=>'salida',  'icon'=>'✓'],
        'NIEGA'                         => ['col'=>'NIEGA (11.4.2)',       'grupo'=>'salida',  'icon'=>'✗'],
        'NEGADA'                        => ['col'=>'NIEGA (11.4.2)',       'grupo'=>'salida',  'icon'=>'✗'],
        'IMPROCEDENTE'                  => ['col'=>'IMPRO. (11.4.3)',      'grupo'=>'salida',  'icon'=>'✗'],
        'DECLARA IMPROCEDENTE'          => ['col'=>'IMPRO. (11.4.3)',      'grupo'=>'salida',  'icon'=>'✗'],
        'FALTA DE COMPETENCIA'          => ['col'=>'F.C. (11.4.4)',        'grupo'=>'salida',  'icon'=>'→'],
        'FALTA COMPETENCIA'             => ['col'=>'F.C. (11.4.4)',        'grupo'=>'salida',  'icon'=>'→'],
        'SALIDA IMPEDIMENTO'            => ['col'=>'S.I. (11.4.5)',        'grupo'=>'salida',  'icon'=>'→'],
        'HECHO SUPERADO'                => ['col'=>'H.S. (11.4.6)',        'grupo'=>'salida',  'icon'=>'✓'],
        'RECHAZA'                       => ['col'=>'REC (11.4.7)',         'grupo'=>'salida',  'icon'=>'✗'],
        'RECHAZADA'                     => ['col'=>'REC (11.4.7)',         'grupo'=>'salida',  'icon'=>'✗'],
        'RECHAZA POR CONOCIMIENTO PREVIO'=> ['col'=>'R.C.P (11.4.8)',     'grupo'=>'salida',  'icon'=>'→'],
        'RECHAZA CP'                    => ['col'=>'R.C.P (11.4.8)',       'grupo'=>'salida',  'icon'=>'→'],
        'RETIRO VOLUNTARIO'             => ['col'=>'RET (11.4.9)',         'grupo'=>'salida',  'icon'=>'←'],
        'RETIRO'                        => ['col'=>'RET (11.4.9)',         'grupo'=>'salida',  'icon'=>'←'],
        'OTRA SALIDA'                   => ['col'=>'O.S. (11.4.10)',       'grupo'=>'salida-ne','icon'=>'→'],
        'OTRAS SALIDAS'                 => ['col'=>'O.S. (11.4.10)',       'grupo'=>'salida-ne','icon'=>'→'],
        'ACUMULADO'                     => ['col'=>'ACU',                  'grupo'=>'acu',     'icon'=>'+'],
    ];

    foreach ($mapa as $k => $v) {
        if (str_contains($buscar, $k)) return $v;
    }
    return ['col'=>'—', 'grupo'=>'desconocido', 'icon'=>'?'];
}

$colores_grupo = [
    'entrada'   => '#1a6b3a',
    'entrada-ne'=> '#6b7a1a',
    'salida'    => '#8b1a1a',
    'salida-ne' => '#6b3a1a',
    'acu'       => '#5b1a6b',
    'desconocido'=> '#555',
];

// --- Capturar filtros ---
$busqueda        = trim($_GET['buscar']       ?? '');
$estado_filtro   = $_GET['estado']            ?? '';
$tipo_filtro     = $_GET['tipo_movimiento']   ?? '';
$fecha_inicio_raw= trim($_GET['fecha_inicio'] ?? '');
$fecha_fin_raw   = trim($_GET['fecha_fin']    ?? '');
$fecha_inicio    = convertirFecha($fecha_inicio_raw);
$fecha_fin       = convertirFecha($fecha_fin_raw);

// --- WHERE ---
$where  = "WHERE 1";
$params = [];
$tipos  = '';

if (!empty($busqueda)) {
    $where   .= " AND (nro_proceso LIKE ? OR demandante LIKE ? OR demandado LIKE ?)";
    $like     = "%$busqueda%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $tipos   .= 'sss';
}
if (!empty($estado_filtro)) {
    $where   .= " AND Estado = ?";
    $params[] = $estado_filtro;
    $tipos   .= 's';
}
if (!empty($tipo_filtro)) {
    $where   .= " AND (decision = ? OR tipo_movimiento = ?)";
    $params[] = $tipo_filtro; $params[] = $tipo_filtro;
    $tipos   .= 'ss';
}
if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $where   .= " AND fecha_admision BETWEEN ? AND ?";
    $params[] = $fecha_inicio; $params[] = $fecha_fin;
    $tipos   .= 'ss';
}

// --- COUNT ---
$stmt_c = $conexion->prepare("SELECT COUNT(*) as total FROM tutelas $where");
if (!empty($params)) $stmt_c->bind_param($tipos, ...$params);
$stmt_c->execute();
$total_registros = $stmt_c->get_result()->fetch_assoc()['total'];
$total_paginas   = max(1, ceil($total_registros / $limite));

// --- QUERY PRINCIPAL ---
$stmt = $conexion->prepare("SELECT * FROM tutelas $where ORDER BY fecha_admision DESC, id_tutelas DESC LIMIT $limite OFFSET $offset");
if (!empty($params)) $stmt->bind_param($tipos, ...$params);
$stmt->execute();
$registros = $stmt->get_result();

function mantenerFiltros($p) {
    $get = $_GET; $get['pagina'] = $p;
    return '?' . http_build_query($get);
}

function getBadgeEstado($estado) {
    $m = [
        'TERMINADO' => 'bg-success',
        'PENDIENTE' => 'bg-warning text-dark',
        'VIGENTE'   => 'bg-primary',
        'ARCHIVADO' => 'bg-secondary',
        'RECHAZADO' => 'bg-danger',
    ];
    return $m[strtoupper(trim($estado ?? ''))] ?? 'bg-info text-dark';
}

$opciones_estado = ['VIGENTE','PENDIENTE','TERMINADO','ARCHIVADO','RECHAZADO'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registros – Tutelas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --azul-rama: #003366; }
        body { background: #eef2f7; font-family: 'Segoe UI', sans-serif; font-size: 12px; }
        .encabezado { background: var(--azul-rama); color: white; border-radius: 8px; padding: 14px 20px; position: relative; margin-bottom: 16px; }
        .logo-rama  { position: absolute; left: 16px; top: 14px; max-height: 48px; filter: brightness(0) invert(1); }
        thead th    { position: sticky; top: 0; background: #1a4e7a !important; color: white; z-index: 10; font-size: 11px; white-space: nowrap; }
        .table-scroll { max-height: 55vh; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 6px; }
        .badge-col  { font-size: 10px; border-radius: 20px; padding: 3px 8px; font-weight: 700; color: white; display: inline-block; }
        .col-sierju { font-size: 10px; font-weight: 700; border-radius: 6px; padding: 2px 6px; color: white; white-space: nowrap; }
        .page-link  { color: var(--azul-rama); font-size: 12px; }
        .active>.page-link { background: var(--azul-rama) !important; border-color: var(--azul-rama) !important; }
        .card-filtros { background: white; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,0.07); padding: 12px 16px; margin-bottom: 12px; }
        .stat-box { background: white; border-radius: 8px; padding: 10px 14px; text-align: center; border: 1px solid #dce3ee; }
        .stat-box .num { font-size: 22px; font-weight: 700; color: var(--azul-rama); }
        .stat-box .lbl { font-size: 10px; color: #888; }
    </style>
</head>
<body>
<div class="container-fluid px-4 mt-3">

    <!-- ENCABEZADO -->
    <div class="encabezado text-center shadow-sm">
        <img src="img/Logo_Ramajud.png" alt="Logo" class="logo-rama" onerror="this.style.display='none'">
        <h5 class="mb-0">REGISTROS – TABLA TUTELAS</h5>
        <small style="opacity:.8">Sección 11 SIERJU | Juzgado Civil del Circuito</small>
        <br><small style="opacity:.6">Página <?= $pagina ?> de <?= $total_paginas ?> | Total: <?= $total_registros ?> registros</small>
    </div>

    <!-- ESTADÍSTICAS RÁPIDAS -->
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-2">
            <div class="stat-box">
                <div class="num"><?= $total_registros ?></div>
                <div class="lbl">Total registros</div>
            </div>
        </div>
        <?php
        // Mini estadísticas por estado
        $stmt_stats = $conexion->prepare("SELECT Estado, COUNT(*) as cnt FROM tutelas $where GROUP BY Estado");
        if (!empty($params)) $stmt_stats->bind_param($tipos, ...$params);
        $stmt_stats->execute();
        $stats = $stmt_stats->get_result();
        while ($s = $stats->fetch_assoc()):
        ?>
        <div class="col-6 col-md-2">
            <div class="stat-box">
                <div class="num"><?= $s['cnt'] ?></div>
                <div class="lbl"><?= htmlspecialchars($s['Estado']) ?></div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <!-- ACCIONES -->
    <div class="d-flex gap-2 mb-2 flex-wrap">
        <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-house"></i> Menú</a>
        <a href="Formulario_Movimientos_Tutelas.php" class="btn btn-primary btn-sm">
            <i class="bi bi-ui-checks-grid"></i> Formulario SIERJU
        </a>
        <?php if ($total_registros > 0): ?>
        <a href="exportTutelas_Excel.php?<?= http_build_query($_GET) ?>" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel"></i> Exportar Excel
        </a>
        <a href="<?= mantenerFiltros($total_paginas) ?>#ultimo_fila" class="btn btn-info btn-sm text-white">
            <i class="bi bi-arrow-down-square"></i> Último registro
        </a>
        <?php endif; ?>
        <a href="nuevo_tutelas.php" class="btn btn-outline-dark btn-sm ms-auto">
            <i class="bi bi-plus-circle"></i> Nuevo registro
        </a>
    </div>

    <!-- FILTROS -->
    <div class="card-filtros">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label mb-1" style="font-size:10px;font-weight:700;">N° PROCESO</label>
                <input type="text" name="buscar" class="form-control form-control-sm"
                       placeholder="Buscar..." value="<?= htmlspecialchars($busqueda) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1" style="font-size:10px;font-weight:700;">ESTADO</label>
                <select name="estado" class="form-select form-select-sm">
                    <option value="">Todos los estados</option>
                    <?php foreach ($opciones_estado as $op): ?>
                    <option value="<?= $op ?>" <?= $estado_filtro === $op ? 'selected' : '' ?>><?= $op ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1" style="font-size:10px;font-weight:700;">TIPO MOVIMIENTO</label>
                <select name="tipo_movimiento" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <optgroup label="ENTRADAS">
                        <option value="REPARTO"        <?= $tipo_filtro==='REPARTO'?'selected':'' ?>>Reparto (11.3.1)</option>
                        <option value="REINGRESO"      <?= $tipo_filtro==='REINGRESO'?'selected':'' ?>>Reingreso (11.3.2)</option>
                        <option value="COMPETENCIA"    <?= $tipo_filtro==='COMPETENCIA'?'selected':'' ?>>Competencia (11.3.3)</option>
                        <option value="ENTRADA IMPEDIMENTO" <?= $tipo_filtro==='ENTRADA IMPEDIMENTO'?'selected':'' ?>>Imp. entrada (11.3.4)</option>
                        <option value="OTRA ENTRADA"   <?= $tipo_filtro==='OTRA ENTRADA'?'selected':'' ?>>Otra entrada (11.3.5)</option>
                    </optgroup>
                    <optgroup label="SALIDAS">
                        <option value="CONCEDE"        <?= $tipo_filtro==='CONCEDE'?'selected':'' ?>>Concede (11.4.1)</option>
                        <option value="NIEGA"          <?= $tipo_filtro==='NIEGA'?'selected':'' ?>>Niega (11.4.2)</option>
                        <option value="IMPROCEDENTE"   <?= $tipo_filtro==='IMPROCEDENTE'?'selected':'' ?>>Improcedente (11.4.3)</option>
                        <option value="FALTA DE COMPETENCIA" <?= $tipo_filtro==='FALTA DE COMPETENCIA'?'selected':'' ?>>Falta comp. (11.4.4)</option>
                        <option value="SALIDA IMPEDIMENTO" <?= $tipo_filtro==='SALIDA IMPEDIMENTO'?'selected':'' ?>>Sal. impedimento (11.4.5)</option>
                        <option value="HECHO SUPERADO" <?= $tipo_filtro==='HECHO SUPERADO'?'selected':'' ?>>Hecho superado (11.4.6)</option>
                        <option value="RECHAZA"        <?= $tipo_filtro==='RECHAZA'?'selected':'' ?>>Rechaza (11.4.7)</option>
                        <option value="RECHAZA POR CONOCIMIENTO PREVIO" <?= $tipo_filtro==='RECHAZA POR CONOCIMIENTO PREVIO'?'selected':'' ?>>Rechaza C.P. (11.4.8)</option>
                        <option value="RETIRO VOLUNTARIO" <?= $tipo_filtro==='RETIRO VOLUNTARIO'?'selected':'' ?>>Retiro vol. (11.4.9)</option>
                        <option value="OTRA SALIDA"    <?= $tipo_filtro==='OTRA SALIDA'?'selected':'' ?>>Otra salida (11.4.10)</option>
                    </optgroup>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1" style="font-size:10px;font-weight:700;">ADMISIÓN DESDE</label>
                <input type="text" name="fecha_inicio" class="form-control form-control-sm"
                       placeholder="DD/MM/YYYY" onkeyup="formatearFecha(this)" maxlength="10"
                       value="<?= htmlspecialchars($fecha_inicio_raw) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label mb-1" style="font-size:10px;font-weight:700;">HASTA</label>
                <input type="text" name="fecha_fin" class="form-control form-control-sm"
                       placeholder="DD/MM/YYYY" onkeyup="formatearFecha(this)" maxlength="10"
                       value="<?= htmlspecialchars($fecha_fin_raw) ?>">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-filter"></i> Filtrar
                </button>
                <a href="tabla_tutelas.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- TABLA -->
    <div class="table-scroll rounded shadow-sm mb-3">
        <table class="table table-sm table-bordered table-hover table-striped text-center align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>ID</th>
                    <th>N° Proceso</th>
                    <th>Derecho / Demanda</th>
                    <th>Tipo</th>
                    <th>Demandante</th>
                    <th>Demandado</th>
                    <th>F. Admisión</th>
                    <th>F. Decisión</th>
                    <th>Decisión / Tipo Mov.</th>
                    <th title="Columna del Formulario SIERJU a la que pertenece este registro">Columna SIERJU</th>
                    <th>Cont. Adm.</th>
                    <th>Cont. Dec.</th>
                    <th>Elaboró</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($registros->num_rows > 0):
                $num = ($pagina - 1) * $limite + 1;
                while ($f = $registros->fetch_assoc()):
                    $es_ultimo = ($num === $total_registros);
                    $col_info  = columnaFormulario($f['decision'] ?? '', $f['tipo_movimiento'] ?? '');
                    $color     = $colores_grupo[$col_info['grupo']] ?? '#555';
            ?>
                <tr <?= $es_ultimo ? 'id="ultimo_fila"' : '' ?>>
                    <td><?= $num ?></td>
                    <td><?= $f['id_tutelas'] ?></td>
                    <td><b><?= htmlspecialchars($f['nro_proceso'] ?? '') ?></b></td>
                    <td style="text-align:left; padding-left:6px!important;">
                        <small><?= htmlspecialchars($f['demanda'] ?? '') ?></small>
                    </td>
                    <td><small><?= htmlspecialchars($f['tipo_proceso'] ?? '') ?></small></td>
                    <td style="text-align:left; padding-left:6px!important;">
                        <small><?= htmlspecialchars($f['demandante'] ?? '') ?></small>
                    </td>
                    <td style="text-align:left; padding-left:6px!important;">
                        <small><?= htmlspecialchars($f['demandado'] ?? '') ?></small>
                    </td>
                    <td><?= $f['fecha_admision'] ? date('d/m/Y', strtotime($f['fecha_admision'])) : '' ?></td>
                    <td><?= $f['fecha_decision']  ? date('d/m/Y', strtotime($f['fecha_decision']))  : '' ?></td>
                    <td>
                        <small><?= htmlspecialchars($f['decision'] ?? '') ?></small>
                        <?php if (!empty($f['tipo_movimiento']) && $f['tipo_movimiento'] !== $f['decision']): ?>
                            <br><span style="color:#888;font-size:9px;"><?= htmlspecialchars($f['tipo_movimiento']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <!-- Columna SIERJU — muestra de dónde viene este registro -->
                        <span class="col-sierju" style="background:<?= $color ?>;"
                              title="Sección del formulario: <?= $col_info['col'] ?>">
                            <?= $col_info['icon'] ?> <?= $col_info['col'] ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($f['cont_admision'] ?? '') ?></td>
                    <td><?= htmlspecialchars($f['cont_decision']  ?? '') ?></td>
                    <td><small><?= htmlspecialchars($f['elaboro'] ?? '') ?></small></td>
                    <td>
                        <span class="badge <?= getBadgeEstado($f['Estado'] ?? '') ?>">
                            <?= htmlspecialchars($f['Estado'] ?? '') ?>
                        </span>
                    </td>
                    <td>
                        <div class="btn-group">
                            <a href="editar_tutelas.php?id_tutelas=<?= $f['id_tutelas'] ?>"
                               class="btn btn-xs btn-warning py-0 px-1" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="eliminar_tutelas.php?id_tutelas=<?= $f['id_tutelas'] ?>"
                               class="btn btn-xs btn-danger py-0 px-1" title="Eliminar"
                               onclick="return confirm('¿Eliminar este registro?')">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php $num++; endwhile; else: ?>
                <tr><td colspan="16" class="py-4 text-muted">No se encontraron registros con los filtros aplicados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- PAGINACIÓN -->
    <?php if ($total_paginas > 1): ?>
    <nav>
        <ul class="pagination pagination-sm justify-content-center flex-wrap">
            <li class="page-item <?= $pagina<=1?'disabled':'' ?>">
                <a class="page-link" href="<?= mantenerFiltros(1) ?>">
                    <i class="bi bi-chevron-double-left"></i> Primera
                </a>
            </li>
            <?php
            $ini = max(1, $pagina-3); $fin = min($total_paginas, $pagina+3);
            for ($i=$ini; $i<=$fin; $i++): ?>
            <li class="page-item <?= $pagina==$i?'active':'' ?>">
                <a class="page-link" href="<?= mantenerFiltros($i) ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
            <li class="page-item <?= $pagina>=$total_paginas?'disabled':'' ?>">
                <a class="page-link" href="<?= mantenerFiltros($total_paginas) ?>">
                    Última <i class="bi bi-chevron-double-right"></i>
                </a>
            </li>
        </ul>
    </nav>
    <?php endif; ?>

    <!-- LEYENDA SIERJU -->
    <div class="bg-white border rounded p-3 mb-4" style="font-size:10.5px;">
        <b>Leyenda – Columnas del Formulario SIERJU Sección 11:</b>
        <div class="d-flex flex-wrap gap-2 mt-2">
            <?php
            $leyenda = [
                ['color'=>'#1a6b3a','label'=>'REPARTO (11.3.1) - Ingreso por reparto'],
                ['color'=>'#1a6b3a','label'=>'REING. (11.3.2) - Reingreso nulidad/comp.'],
                ['color'=>'#1a6b3a','label'=>'COMP. (11.3.3) - Ingreso por competencia'],
                ['color'=>'#6b7a1a','label'=>'OTR.ENT (11.3.5) - Otras entradas (no efectivas)'],
                ['color'=>'#8b1a1a','label'=>'CONCEDE (11.4.1) - Ampara el derecho'],
                ['color'=>'#8b1a1a','label'=>'NIEGA (11.4.2) - No ampara'],
                ['color'=>'#8b1a1a','label'=>'IMPRO (11.4.3) - Declara improcedente'],
                ['color'=>'#8b1a1a','label'=>'F.C. (11.4.4) - Falta de competencia'],
                ['color'=>'#8b1a1a','label'=>'H.S. (11.4.6) - Hecho superado'],
                ['color'=>'#8b1a1a','label'=>'REC (11.4.7) - Rechaza'],
                ['color'=>'#8b1a1a','label'=>'R.C.P (11.4.8) - Rechaza conocimiento previo'],
                ['color'=>'#8b1a1a','label'=>'RET (11.4.9) - Retiro voluntario'],
                ['color'=>'#6b3a1a','label'=>'O.S. (11.4.10) - Otras salidas (no efectivas)'],
            ];
            foreach ($leyenda as $l):
            ?>
            <span style="background:<?= $l['color'] ?>;color:white;border-radius:4px;padding:2px 8px;">
                <?= $l['label'] ?>
            </span>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<script>
function formatearFecha(input) {
    var f = input.value.replace(/\D/g,'');
    var p = [];
    if (f.length > 0) p.push(f.substring(0,2));
    if (f.length > 2) p.push(f.substring(2,4));
    if (f.length > 4) p.push(f.substring(4,8));
    input.value = p.join('/');
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
