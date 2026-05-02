<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sección 16 – Incidentes de Desacato · SIERJU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="jz_sierju_style.css">
    <style>
        .detalle-table th { background: var(--azul); color: white; font-size: 11px; }
        .detalle-table td { font-size: 11px; }
        .btn-detalle { background: transparent; border: none; color: var(--azul-lt); cursor: pointer; font-size: 13px; padding: 0 4px; }
        .btn-detalle:hover { color: var(--azul); }
    </style>
</head>
<body>

<!-- SPINNER -->
<div class="spinner-overlay" id="spinner">
    <div class="jz-spinner-box">
        <div class="spinner-border text-primary" style="width:2.5rem;height:2.5rem;"></div>
        <p id="spinner_msg">Consultando datos...</p>
    </div>
</div>

<!-- ═══════════════════════ MODAL HISTORIAL ═══════════════════════ -->
<div class="modal fade" id="modalHistorial" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--azul-rama);color:white;">
                <h5 class="modal-title" style="font-size:13px;"><i class="bi bi-clock-history me-2"></i> Historial de Periodos Guardados</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2">
                <div id="historial_contenido">
                    <p class="text-muted text-center py-3">Cargando historial...</p>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- TOPBAR -->
<header class="jz-top">
    <a href="index.php" class="jz-top-brand">
        <div class="jz-top-icon"><i class="bi bi-balance-scale"></i></div>
        <span class="jz-top-title">Juzgado 3° Civil</span>
        <span class="jz-top-sub">Circuito Montería</span>
    </a>
    <div class="jz-top-right">
        <a href="index.php" class="jz-btn jz-btn-ghost"><i class="bi bi-house"></i> Menú</a>
    </div>
</header>

<!-- PAGE HEADER -->
<div class="jz-ph">
    <div>
        <div class="jz-ph-eyebrow"><i class="bi bi-journal-text me-1"></i>SIERJU · Estadísticas</div>
        <div class="jz-ph-title">Sección 16 — Incidentes de Desacato · Acciones de Tutela</div>
        <div class="jz-ph-sub">Formulario SIERJU – Juzgado Civil del Circuito de Montería</div>
    </div>
</div>

<div class="container-fluid px-3 py-2">

    <!-- BANNER -->
    <div id="banner_periodo" class="jz-banner"></div>

    <!-- PANEL FILTROS -->
    <div class="jz-panel">
        <div class="row align-items-end g-2">
            <div class="col-md-2">
                <label class="jz-panel-label">Período desde</label>
                <input type="date" id="fecha_inicio" class="jz-input-sm">
            </div>
            <div class="col-md-2">
                <label class="jz-panel-label">Hasta</label>
                <input type="date" id="fecha_fin" class="jz-input-sm">
            </div>
            <div class="col-md-8 d-flex flex-wrap gap-1 justify-content-end align-items-end">
                <button class="jz-btn jz-btn-outline" id="btn_historial"><i class="bi bi-clock-history"></i> Historial</button>
                <button class="jz-btn jz-btn-primary" id="btn_buscar"><i class="bi bi-database-check"></i> Consultar BD</button>
                <button class="jz-btn jz-btn-info" id="btn_guardar"><i class="bi bi-floppy"></i> Guardar</button>
                <button class="jz-btn jz-btn-success" id="btn_excel"><i class="bi bi-file-earmark-excel"></i> Excel</button>
                <button class="jz-btn jz-btn-outline" id="btn_limpiar"><i class="bi bi-trash"></i> Limpiar</button>
                <button class="jz-btn jz-btn-outline" onclick="window.history.back()"><i class="bi bi-arrow-left"></i> Volver</button>
            </div>
        </div>
        <div class="row mt-2">
            <div class="col-12"><div id="alerta_zona"></div></div>
        </div>
    </div>

    <!-- LEYENDA -->
    <div class="jz-legend">
        <span><span class="jz-legend-dot" style="background:#eff6ff"></span> Inventario inicial</span>
        <span><span class="jz-legend-dot" style="background:#f0fdf4"></span> Entradas</span>
        <span><span class="jz-legend-dot" style="background:#fef2f2"></span> Salidas</span>
        <span><span class="jz-legend-dot" style="background:#eff6ff"></span> Inventario final</span>
    </div>

    <!-- TABLA -->
    <div class="jz-table-wrap">
        <table id="main_table">
            <thead>
                <tr>
                    <th rowspan="2" style="min-width:160px;">
                        16.1<br>DERECHOS FUNDAMENTALES
                    </th>
                    <th rowspan="2" class="grupo-inv" style="min-width:65px;">
                        16.2<br>INV. INICIAL
                    </th>
                    <th colspan="3" class="grupo-entrada">
                        16.3 ENTRADAS – INCIDENTES DE DESACATO
                    </th>
                    <th colspan="3" class="grupo-salida">
                        16.4 SALIDAS – INCIDENTES DE DESACATO
                    </th>
                    <th rowspan="2" class="grupo-inv" style="min-width:65px;">
                        16.5<br>INV. FINAL
                    </th>
                </tr>
                <tr>
                    <th class="grupo-entrada">16.3.1<br>INGRESO</th>
                    <th class="grupo-entrada">16.3.2<br>REINGRESO<br>(Nulidad)</th>
                    <th class="grupo-entrada">16.3.3<br>OTRAS<br>ENTRADAS</th>
                    <th class="grupo-salida">16.4.1<br>SANCIONA</th>
                    <th class="grupo-salida">16.4.2<br>NO SANCIONA<br>ARCHIVA</th>
                    <th class="grupo-salida">16.4.3<br>OTRAS<br>SALIDAS</th>
                </tr>
            </thead>
            <tbody id="table_body">
                <?php
                $categorias = [
                    'salud'               => 'SALUD',
                    'seguridad_social'    => 'SEGURIDAD SOCIAL',
                    'vida'                => 'VIDA',
                    'minimo_vital'        => 'MÍNIMO VITAL',
                    'igualdad'            => 'IGUALDAD',
                    'educacion'           => 'EDUCACIÓN',
                    'debido_proceso'      => 'DEBIDO PROCESO',
                    'derecho_peticion'    => 'DERECHO DE PETICIÓN',
                    'info_publica'        => 'DERECHO A LA INFORMACIÓN PÚBLICA',
                    'contra_providencias' => 'CONTRA PROVIDENCIAS JUDICIALES',
                    'otros'               => 'OTROS',
                ];
                foreach ($categorias as $id => $nombre): ?>
                <tr data-cat="<?= $id ?>">
                    <td class="cat-name"><?= htmlspecialchars($nombre) ?></td>
                    <!-- 16.2 Inventario inicial (editable para ajustes manuales) -->
                    <td><input type="number" id="ini_<?= $id ?>" class="val ini" value="0" min="0" title="Inventario al iniciar el periodo (16.2)"></td>
                    <!-- 16.3 Entradas -->
                    <td><input type="number" id="ing_<?= $id ?>" class="val ent" value="0" min="0" title="Ingreso de incidentes durante el periodo (16.3.1)"></td>
                    <td><input type="number" id="rei_<?= $id ?>" class="val ent" value="0" min="0" title="Reingreso por nulidad (16.3.2)"></td>
                    <td><input type="number" id="oent_<?= $id ?>" class="val ent" value="0" min="0" title="Otras entradas no efectivas (16.3.3)"></td>
                    <!-- 16.4 Salidas -->
                    <td><input type="number" id="san_<?= $id ?>" class="val sal" value="0" min="0" title="Sanciona (16.4.1)"></td>
                    <td><input type="number" id="arc_<?= $id ?>" class="val sal" value="0" min="0" title="No sanciona - Archiva (16.4.2)"></td>
                    <td><input type="number" id="osal_<?= $id ?>" class="val sal" value="0" min="0" title="Otras salidas no efectivas (16.4.3)"></td>
                    <!-- 16.5 Inventario final (calculado automáticamente) -->
                    <td><input type="number" id="fin_<?= $id ?>" readonly value="0" title="Inventario final = Inicial + Entradas efectivas − Salidas efectivas (16.5)"></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td style="padding-left:8px!important;font-weight:700;">TOTALES</td>
                    <?php foreach (['ini','ing','rei','oent','san','arc','osal','fin'] as $c): ?>
                    <td><input type="number" id="t_<?= $c ?>" readonly></td>
                    <?php endforeach; ?>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- NOTAS -->
    <div class="jz-notes">
        <strong>Notas SIERJU:</strong>
        <span class="ms-2">📌 <b>FINAL = Inicial + Ingreso (16.3.1) + Reingreso (16.3.2) − Sanciona (16.4.1) − Archiva (16.4.2)</b></span>
        <span class="ms-2">📌 <b>Otras Entradas (16.3.3)</b> y <b>Otras Salidas (16.4.3)</b> son <em>no efectivas</em> y no afectan el inventario (art. 16.3.3 y 16.4.3 del Manual SIERJU)</span>
    </div>
</div><!-- /container -->

<!-- ═══════════════════════ SCRIPTS ═══════════════════════ -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- SheetJS para exportación Excel -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
/* ===== Constantes ===== */
const CATS = [
    'salud','seguridad_social','vida','minimo_vital','igualdad',
    'educacion','debido_proceso','derecho_peticion','info_publica',
    'contra_providencias','otros'
];
const COLS = ['ini','ing','rei','oent','san','arc','osal','fin'];

/* ===== Utilidades ===== */
function mostrarSpinner(msg) { $('#spinner_msg').text(msg || 'Consultando datos...'); $('#spinner').addClass('active'); }
function ocultarSpinner()    { $('#spinner').removeClass('active'); }

function formatFecha(f) {
    if (!f) return '';
    const [y, m, d] = f.split('-');
    return `${d}/${m}/${y}`;
}

function mostrarBanner(tipo, html) {
    const clases = { success:'alert-success', danger:'alert-danger', warning:'alert-warning', info:'alert-info' };
    $('#banner_periodo')
        .removeClass('alert-success alert-danger alert-warning alert-info')
        .addClass('alert ' + (clases[tipo] || 'alert-info'))
        .html(html)
        .show();
}

function alerta(tipo, msg) {
    $('#alerta_zona').html(
        `<div class="alert alert-${tipo} alert-dismissible fade show py-1 px-2 mb-0" role="alert" style="font-size:11px;">
            ${msg}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
         </div>`
    );
}

/* ===== Cálculo del inventario final (16.5) =====
   Inventario final = Inicial + Ingreso (ef.) + Reingreso (ef.) − Sanciona (ef.) − Archiva (ef.)
   OTRAS ENTRADAS (16.3.3) y OTRAS SALIDAS (16.4.3) son NO EFECTIVAS → no entran en la fórmula
*/
function calcular() {
    let totales = {};
    COLS.forEach(c => totales[c] = 0);

    CATS.forEach(cat => {
        const v = id => Math.max(0, parseInt($(`#${id}_${cat}`).val()) || 0);
        const ini  = v('ini');
        const ing  = v('ing');    // efectivo
        const rei  = v('rei');    // efectivo
        const oent = v('oent');   // NO efectivo
        const san  = v('san');    // efectivo
        const arc  = v('arc');    // efectivo
        const osal = v('osal');   // NO efectivo

        // Fórmula SIERJU 16.5
        const fin = Math.max(0, ini + ing + rei - san - arc);
        $(`#fin_${cat}`).val(fin);

        totales.ini  += ini;
        totales.ing  += ing;
        totales.rei  += rei;
        totales.oent += oent;
        totales.san  += san;
        totales.arc  += arc;
        totales.osal += osal;
        totales.fin  += fin;
    });

    COLS.forEach(c => $(`#t_${c}`).val(totales[c]));
}

/* ===== Recalcular al editar cualquier celda ===== */
$(document).on('input', '.val', calcular);

/* ===== INICIALIZACIÓN ===== */
$(function () {
    calcular();

    const params = new URLSearchParams(window.location.search);
    const fi = params.get('fecha_inicio');
    const ff = params.get('fecha_fin');

    if (fi) $('#fecha_inicio').val(fi);
    if (ff) $('#fecha_fin').val(ff);

    if (fi && ff && params.get('cargar') === '1') {
        setTimeout(() => $('#btn_buscar').click(), 300);
    }
});

/* ===== CONSULTAR BD ===== */
$('#btn_buscar').click(function () {
    const fi = $('#fecha_inicio').val();
    const ff = $('#fecha_fin').val();
    if (!fi || !ff) { alerta('warning', 'Debe seleccionar las fechas de inicio y fin del periodo.'); return; }
    if (fi > ff)    { alerta('warning', 'La fecha de inicio no puede ser mayor a la fecha fin.'); return; }

    mostrarSpinner('Consultando base de datos...');

    $.getJSON(`get_incidentes_data.php?fecha_inicio=${fi}&fecha_fin=${ff}`)
     .done(function (data) {
        if (data.error) { alerta('danger', 'Error del servidor: ' + data.error); return; }

        CATS.forEach(cat => {
            $(`#ini_${cat}`).val(data.inv_inicial?.[cat]       ?? 0);
            $(`#ing_${cat}`).val(data.ingreso_periodo?.[cat]   ?? 0);
            $(`#rei_${cat}`).val(data.reingreso?.[cat]         ?? 0);
            $(`#oent_${cat}`).val(data.otras_entradas?.[cat]   ?? 0);
            $(`#san_${cat}`).val(data.salidas?.[cat]?.SANCIONA ?? 0);
            $(`#arc_${cat}`).val(data.salidas?.[cat]?.ARCHIVA  ?? 0);
            $(`#osal_${cat}`).val(data.salidas?.[cat]?.OTRAS   ?? 0);
        });
        calcular();
        mostrarBanner('success', `✅ Datos del periodo <b>${formatFecha(fi)}</b> al <b>${formatFecha(ff)}</b> cargados correctamente.`);
     })
     .fail(function () { alerta('danger', 'No se pudo conectar con el servidor. Verifique la conexión.'); })
     .always(ocultarSpinner);
});

/* ===== GUARDAR PERIODO ===== */
$('#btn_guardar').click(function () {
    const fi = $('#fecha_inicio').val();
    const ff = $('#fecha_fin').val();
    if (!fi || !ff) { alerta('warning', 'Seleccione las fechas antes de guardar.'); return; }

    if (!confirm(`¿Guardar los datos del periodo ${formatFecha(fi)} al ${formatFecha(ff)}?\n\nSi ya existían datos de este periodo serán actualizados.`)) return;

    // Nombres de categorías para guardar en la BD
    const nombres = {
        salud:'SALUD', seguridad_social:'SEGURIDAD SOCIAL', vida:'VIDA',
        minimo_vital:'MÍNIMO VITAL', igualdad:'IGUALDAD', educacion:'EDUCACIÓN',
        debido_proceso:'DEBIDO PROCESO', derecho_peticion:'DERECHO DE PETICIÓN',
        info_publica:'DERECHO A LA INFORMACIÓN PÚBLICA',
        contra_providencias:'CONTRA PROVIDENCIAS JUDICIALES', otros:'OTROS'
    };

    const filas = CATS.map(cat => ({
        categoria:      nombres[cat],
        inv_inicial:    parseInt($(`#ini_${cat}`).val()) || 0,
        ingreso:        parseInt($(`#ing_${cat}`).val()) || 0,
        reingreso:      parseInt($(`#rei_${cat}`).val()) || 0,
        otras_entradas: parseInt($(`#oent_${cat}`).val()) || 0,
        sanciona:       parseInt($(`#san_${cat}`).val()) || 0,
        archiva:        parseInt($(`#arc_${cat}`).val()) || 0,
        otras_salidas:  parseInt($(`#osal_${cat}`).val()) || 0,
        inv_final:      parseInt($(`#fin_${cat}`).val()) || 0,
    }));

    mostrarSpinner('Guardando periodo en el historial...');

    $.ajax({
        url: 'guardar_incidentes.php',
        type: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ fecha_inicio: fi, fecha_fin: ff, filas, usuario: 'SIERJU' }),
        dataType: 'json'
    }).done(function (r) {
        if (r.ok) mostrarBanner('success', '💾 ' + r.msg);
        else      alerta('danger', '✖ ' + r.msg);
    }).fail(function () {
        alerta('danger', 'Error de comunicación con el servidor al guardar.');
    }).always(ocultarSpinner);
});

/* ===== EXPORTAR EXCEL ===== */
$('#btn_excel').click(function () {
    const fi = $('#fecha_inicio').val() || '---';
    const ff = $('#fecha_fin').val()    || '---';

    const nombresLabel = {
        salud:'SALUD', seguridad_social:'SEGURIDAD SOCIAL', vida:'VIDA',
        minimo_vital:'MÍNIMO VITAL', igualdad:'IGUALDAD', educacion:'EDUCACIÓN',
        debido_proceso:'DEBIDO PROCESO', derecho_peticion:'DERECHO DE PETICIÓN',
        info_publica:'DER. INFORMACIÓN PÚBLICA',
        contra_providencias:'CONTRA PROVIDENCIAS JUD.', otros:'OTROS'
    };

    const ws_data = [];
    ws_data.push(['SIERJU – SECCIÓN 16: INCIDENTES DE DESACATO ACCIONES DE TUTELA']);
    ws_data.push([`Período: ${fi}  al  ${ff}`]);
    ws_data.push([]);
    ws_data.push([
        '16.1 DERECHOS FUNDAMENTALES',
        '16.2 INV. INICIAL',
        '16.3.1 INGRESO',
        '16.3.2 REINGRESO (Nulidad)',
        '16.3.3 OTRAS ENTRADAS',
        '16.4.1 SANCIONA',
        '16.4.2 NO SANCIONA - ARCHIVA',
        '16.4.3 OTRAS SALIDAS',
        '16.5 INV. FINAL'
    ]);

    CATS.forEach(cat => {
        ws_data.push([
            nombresLabel[cat],
            parseInt($(`#ini_${cat}`).val()) || 0,
            parseInt($(`#ing_${cat}`).val()) || 0,
            parseInt($(`#rei_${cat}`).val()) || 0,
            parseInt($(`#oent_${cat}`).val()) || 0,
            parseInt($(`#san_${cat}`).val()) || 0,
            parseInt($(`#arc_${cat}`).val()) || 0,
            parseInt($(`#osal_${cat}`).val()) || 0,
            parseInt($(`#fin_${cat}`).val()) || 0,
        ]);
    });

    // Fila totales
    ws_data.push([
        'TOTALES',
        parseInt($('#t_ini').val()) || 0,
        parseInt($('#t_ing').val()) || 0,
        parseInt($('#t_rei').val()) || 0,
        parseInt($('#t_oent').val()) || 0,
        parseInt($('#t_san').val()) || 0,
        parseInt($('#t_arc').val()) || 0,
        parseInt($('#t_osal').val()) || 0,
        parseInt($('#t_fin').val()) || 0,
    ]);

    const ws = XLSX.utils.aoa_to_sheet(ws_data);
    ws['!cols'] = [{wch:35},{wch:12},{wch:12},{wch:18},{wch:15},{wch:12},{wch:18},{wch:13},{wch:12}];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Sec16-Incidentes');
    XLSX.writeFile(wb, `SIERJU_Sec16_Incidentes_${fi}_${ff}.xlsx`);
});

/* ===== LIMPIAR ===== */
$('#btn_limpiar').click(function () {
    if (!confirm('¿Limpiar todos los valores?')) return;
    $('input.val').val(0);
    $('#banner_periodo').hide().removeClass('alert alert-success alert-danger alert-warning alert-info');
    $('#alerta_zona').empty();
    calcular();
});

/* ===== VER HISTORIAL ===== */
$('#btn_historial').click(function () {
    $('#historial_contenido').html('<p class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Cargando...</p>');
    new bootstrap.Modal('#modalHistorial').show();

    $.getJSON('get_historial_incidentes.php')
     .done(function (data) {
        if (!data.length) {
            $('#historial_contenido').html('<p class="text-muted text-center py-3">No hay periodos guardados aún.</p>');
            return;
        }

        // Agrupar por periodo
        const periodos = {};
        data.forEach(r => {
            const key = r.periodo_inicio + '|' + r.periodo_fin;
            if (!periodos[key]) periodos[key] = { fi: r.periodo_inicio, ff: r.periodo_fin, fecha_g: r.fecha_guardado, filas: [] };
            periodos[key].filas.push(r);
        });

        let html = '';
        Object.values(periodos).sort((a,b) => b.fi.localeCompare(a.fi)).forEach(p => {
            const totIni  = p.filas.reduce((s,r) => s + (+r.inv_inicial),    0);
            const totIng  = p.filas.reduce((s,r) => s + (+r.ingreso),        0);
            const totRei  = p.filas.reduce((s,r) => s + (+r.reingreso),      0);
            const totSan  = p.filas.reduce((s,r) => s + (+r.sanciona),       0);
            const totArc  = p.filas.reduce((s,r) => s + (+r.archiva),        0);
            const totFin  = p.filas.reduce((s,r) => s + (+r.inv_final),      0);

            html += `
            <div class="card mb-2 shadow-sm">
                <div class="card-header py-1 d-flex justify-content-between align-items-center"
                     style="background:var(--azul-rama);color:white;font-size:11px;">
                    <span><i class="bi bi-calendar3"></i>
                        <strong>Periodo:</strong> ${p.fi} al ${p.ff}
                        &nbsp;|&nbsp; <small>Guardado: ${p.fecha_g}</small>
                    </span>
                    <button class="btn btn-warning btn-sm py-0"
                            onclick="cargarPeriodo('${p.fi}','${p.ff}')"
                            data-bs-dismiss="modal">
                        <i class="bi bi-arrow-up-square"></i> Cargar
                    </button>
                </div>
                <div class="card-body p-1">
                <table class="table table-sm table-bordered table-hover mb-0" style="font-size:10px;">
                    <thead><tr style="background:#dbeafe;">
                        <th>Derecho Fundamental</th>
                        <th>Inv. Inicial</th><th>Ingreso</th><th>Reingreso</th>
                        <th>Sanciona</th><th>Archiva</th><th>Inv. Final</th>
                    </tr></thead>
                    <tbody>`;
            p.filas.forEach(r => {
                html += `<tr>
                    <td>${r.categoria}</td>
                    <td class="text-center">${r.inv_inicial}</td>
                    <td class="text-center">${r.ingreso}</td>
                    <td class="text-center">${r.reingreso}</td>
                    <td class="text-center">${r.sanciona}</td>
                    <td class="text-center">${r.archiva}</td>
                    <td class="text-center fw-bold">${r.inv_final}</td>
                </tr>`;
            });
            html += `
                        <tr style="background:#dbeafe;font-weight:bold;">
                            <td>TOTALES</td>
                            <td class="text-center">${totIni}</td>
                            <td class="text-center">${totIng}</td>
                            <td class="text-center">${totRei}</td>
                            <td class="text-center">${totSan}</td>
                            <td class="text-center">${totArc}</td>
                            <td class="text-center">${totFin}</td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>`;
        });

        $('#historial_contenido').html(html);
     })
     .fail(function () {
        $('#historial_contenido').html('<p class="text-danger text-center">Error al cargar el historial.</p>');
     });
});

/* ===== Cargar un periodo histórico en el formulario ===== */
function cargarPeriodo(fi, ff) {
    $('#fecha_inicio').val(fi);
    $('#fecha_fin').val(ff);
    mostrarSpinner('Cargando periodo histórico...');

    $.getJSON(`get_historial_incidentes.php?fecha_inicio=${fi}&fecha_fin=${ff}`)
     .done(function (data) {
        if (!data.length) { alerta('warning', 'No se encontraron datos para ese periodo.'); return; }

        const nombresInv = {
            'SALUD':'salud','SEGURIDAD SOCIAL':'seguridad_social','VIDA':'vida',
            'MÍNIMO VITAL':'minimo_vital','IGUALDAD':'igualdad','EDUCACIÓN':'educacion',
            'DEBIDO PROCESO':'debido_proceso','DERECHO DE PETICIÓN':'derecho_peticion',
            'DERECHO A LA INFORMACIÓN PÚBLICA':'info_publica',
            'CONTRA PROVIDENCIAS JUDICIALES':'contra_providencias','OTROS':'otros'
        };

        data.forEach(r => {
            const cat = nombresInv[r.categoria] || 'otros';
            $(`#ini_${cat}`).val(r.inv_inicial);
            $(`#ing_${cat}`).val(r.ingreso);
            $(`#rei_${cat}`).val(r.reingreso);
            $(`#oent_${cat}`).val(r.otras_entradas);
            $(`#san_${cat}`).val(r.sanciona);
            $(`#arc_${cat}`).val(r.archiva);
            $(`#osal_${cat}`).val(r.otras_salidas);
        });
        calcular();
        mostrarBanner('info', `ℹ Datos del periodo <strong>${formatFecha(fi)}</strong> al <strong>${formatFecha(ff)}</strong> cargados desde el historial.`);
     })
     .fail(function () { alerta('danger', 'Error al cargar el periodo histórico.'); })
     .always(ocultarSpinner);
}
</script>
</body>
</html>