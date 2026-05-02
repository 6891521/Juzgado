<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sección 15 – Movimiento de Impugnaciones · SIERJU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="jz_sierju_style.css">
</head>
<body>

<!-- SPINNER -->
<div class="spinner-overlay" id="spinner">
    <div class="jz-spinner-box">
        <div class="spinner-border text-primary" style="width:2.5rem;height:2.5rem;"></div>
        <p id="spinner_msg">Consultando datos...</p>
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
        <div class="jz-ph-title">Sección 15 — Movimiento de Impugnaciones</div>
        <div class="jz-ph-sub">Juzgado 003 Civil del Circuito de Montería</div>
    </div>
    <div class="d-flex gap-2">
        <a href="tabla_impugnaciones.php" class="jz-btn jz-btn-outline"><i class="bi bi-table"></i> Registros</a>
        <a href="historial_formularios_impugnaciones.php" class="jz-btn jz-btn-warning"><i class="bi bi-clock-history"></i> Historial</a>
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
            <div class="col-md-3">
                <label class="jz-panel-label">Trimestre rápido</label>
                <div class="d-flex flex-wrap gap-1" id="trim_btns">
                    <?php
                    $y = date('Y');
                    $trims = [
                        "T1-$y" => ["$y-01-01","$y-03-31"],
                        "T2-$y" => ["$y-04-01","$y-06-30"],
                        "T3-$y" => ["$y-07-01","$y-09-30"],
                        "T4-$y" => ["$y-10-01","$y-12-31"],
                        "T4-".($y-1) => [($y-1)."-10-01",($y-1)."-12-31"],
                        "T3-".($y-1) => [($y-1)."-07-01",($y-1)."-09-30"],
                    ];
                    foreach ($trims as $lbl => [$d,$h]):
                    ?>
                    <button type="button" class="btn btn-outline-secondary btn-trim"
                            onclick="setTrim('<?=$d?>','<?=$h?>')">
                        <?=$lbl?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-md-5 d-flex flex-wrap gap-1 justify-content-end align-items-end">
                <button class="jz-btn jz-btn-primary" id="btn_buscar"><i class="bi bi-database-check"></i> Consultar BD</button>
                <button class="jz-btn jz-btn-success" id="btn_excel"><i class="bi bi-file-earmark-excel"></i> Excel</button>
                <button class="jz-btn jz-btn-info" id="btn_guardar"><i class="bi bi-floppy"></i> Guardar</button>
                <button class="jz-btn jz-btn-danger" id="btn_finalizar"><i class="bi bi-lock"></i> Finalizar</button>
                <button class="jz-btn jz-btn-outline" id="btn_limpiar"><i class="bi bi-trash"></i> Limpiar</button>
                <button class="jz-btn jz-btn-outline" onclick="window.history.back()"><i class="bi bi-arrow-left"></i> Volver</button>
            </div>
        </div>
    </div>

    <!-- LEYENDA -->
    <div class="jz-legend">
        <span><span class="jz-legend-dot" style="background:#eff6ff"></span> 15.2 Inicial</span>
        <span><span class="jz-legend-dot" style="background:#f0fdf4"></span> 15.3 Entradas</span>
        <span><span class="jz-legend-dot" style="background:#fef2f2"></span> 15.4 Salidas</span>
        <span><span class="jz-legend-dot" style="background:#eff6ff"></span> 15.5 Final</span>
        <span class="ms-2 text-muted"><i class="bi bi-info-circle"></i> Inicial = Inventario final del trimestre anterior</span>
    </div>

    <!-- TABLA -->
    <div class="jz-table-wrap">
        <table id="main_table">
            <thead>
                <tr>
                    <th rowspan="2" style="min-width:170px;">15.1 DERECHOS FUNDAMENTALES</th>
                    <th rowspan="2" class="h-ini" title="15.2 Inventario al iniciar el período">15.2<br>INICIAL</th>
                    <th colspan="4" class="h-ent">15.3 ENTRADAS IMPUGNACIONES</th>
                    <th colspan="9" class="h-sal">15.4 SALIDAS IMPUGNACIONES</th>
                    <th rowspan="2" class="h-fin" title="15.5 Inventario final">15.5<br>FINAL</th>
                </tr>
                <tr>
                    <th class="h-ent" title="15.3.1 Reparto">REPARTO</th>
                    <th class="h-ent" title="15.3.2 Conocimiento previo">CONOC.<br>PREVIO</th>
                    <th class="h-ent" title="15.3.3 Impedimentos">IMPED.</th>
                    <th class="h-ent" title="15.3.4 Otras entradas">OTRAS<br>ENT.</th>
                    <th class="h-sal" title="15.4.1 Confirma">CONF.</th>
                    <th class="h-sal" title="15.4.2 Revoca">REV.</th>
                    <th class="h-sal" title="15.4.3 Modifica">MOD.</th>
                    <th class="h-sal" title="15.4.4 Rechaza extemporánea">R.EXT.</th>
                    <th class="h-sal" title="15.4.5 Nulidad">NUL.</th>
                    <th class="h-sal" title="15.4.6 Salida impedimentos">S.IMP.</th>
                    <th class="h-sal" title="15.4.7 Rechaza conocimiento previo">R.C.P.</th>
                    <th class="h-sal" title="15.4.8 Desistimiento">DESIS.</th>
                    <th class="h-sal" title="15.4.9 Otras salidas">OTRAS<br>SAL.</th>
                </tr>
            </thead>
            <tbody id="table_body">
                <?php
                $categorias = [
                    'salud'                   => 'SALUD',
                    'seguridad_social'        => 'SEGURIDAD SOCIAL',
                    'vida'                    => 'VIDA',
                    'minimo_vital'            => 'MÍNIMO VITAL',
                    'igualdad'                => 'IGUALDAD',
                    'educacion'               => 'EDUCACIÓN',
                    'debido_proceso'          => 'DEBIDO PROCESO',
                    'derecho_peticion'        => 'DERECHO DE PETICIÓN',
                    'informacion_publica'     => 'INFO. PÚBLICA',
                    'providencias_judiciales' => 'PROV. JUDICIALES',
                    'medio_ambiente'          => 'MEDIO AMBIENTE',
                    'otros'                   => 'OTROS',
                ];
                // Columnas: ini, rep, ec, ei, eo (entradas) | sc, sv, sm, se, sn, ssp, srcp, sd, so (salidas) | fin
                $cols = ['ini','rep','ec','ei','eo','sc','sv','sm','se','sn','ssp','srcp','sd','so','fin'];

                foreach ($categorias as $slug => $nombre):
                ?>
                <tr data-cat="<?= $slug ?>">
                    <td class="cat-name"><?= $nombre ?></td>
                    <!-- Inicial -->
                    <td class="col-ini"><input type="number" min="0" class="val" id="ini_<?=$slug?>" value="0"></td>
                    <!-- Entradas -->
                    <td class="col-rep"><input type="number" min="0" class="val" id="rep_<?=$slug?>" value="0"></td>
                    <td class="col-ec" ><input type="number" min="0" class="val" id="ec_<?=$slug?>"  value="0"></td>
                    <td class="col-ei" ><input type="number" min="0" class="val" id="ei_<?=$slug?>"  value="0"></td>
                    <td class="col-eo" ><input type="number" min="0" class="val" id="eo_<?=$slug?>"  value="0"></td>
                    <!-- Salidas -->
                    <td class="col-sc"  ><input type="number" min="0" class="val" id="sc_<?=$slug?>"   value="0"></td>
                    <td class="col-sv"  ><input type="number" min="0" class="val" id="sv_<?=$slug?>"   value="0"></td>
                    <td class="col-sm"  ><input type="number" min="0" class="val" id="sm_<?=$slug?>"   value="0"></td>
                    <td class="col-se"  ><input type="number" min="0" class="val" id="se_<?=$slug?>"   value="0"></td>
                    <td class="col-sn"  ><input type="number" min="0" class="val" id="sn_<?=$slug?>"   value="0"></td>
                    <td class="col-ssp" ><input type="number" min="0" class="val" id="ssp_<?=$slug?>"  value="0"></td>
                    <td class="col-srcp"><input type="number" min="0" class="val" id="srcp_<?=$slug?>" value="0"></td>
                    <td class="col-sd"  ><input type="number" min="0" class="val" id="sd_<?=$slug?>"   value="0"></td>
                    <td class="col-so"  ><input type="number" min="0" class="val" id="so_<?=$slug?>"   value="0"></td>
                    <!-- Final -->
                    <td class="col-fin"><input type="number" class="val" id="fin_<?=$slug?>" value="0" readonly></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td class="cat-name" style="font-weight:700;color:#7b3800;">TOTAL</td>
                    <?php foreach ($cols as $c): ?>
                    <td><input type="number" class="val" id="t_<?=$c?>" value="0" readonly></td>
                    <?php endforeach; ?>
                </tr>
            </tfoot>
        </table>
    </div>

</div><!-- /container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
// ═══════════════════════════════════════════════════════
//  ESTADO GLOBAL
// ═══════════════════════════════════════════════════════
const estado = { fi:'', ff:'', cargado: false, finalizado: false };

// Todas las columnas de datos
const cols = ['ini','rep','ec','ei','eo','sc','sv','sm','se','sn','ssp','srcp','sd','so','fin'];

// ═══════════════════════════════════════════════════════
//  CÁLCULO AUTOMÁTICO
//  Inventario Final = Inicial + Entradas efectivas - Salidas
//  Entradas efectivas = reparto + conocimiento_previo + impedimentos (NO "otras_entradas")
// ═══════════════════════════════════════════════════════
function calcular() {
    const t = Object.fromEntries(cols.map(c => [c, 0]));

    $('#table_body tr').each(function(){
        const c = $(this).data('cat');
        const ini = v(`ini_${c}`);
        // Entradas efectivas: rep + ec (conocimiento previo) + ei (impedimentos)
        const ent = v(`rep_${c}`) + v(`ec_${c}`) + v(`ei_${c}`);
        // Salidas
        const sal = v(`sc_${c}`) + v(`sv_${c}`) + v(`sm_${c}`) + v(`se_${c}`) + v(`sn_${c}`)
                  + v(`ssp_${c}`) + v(`srcp_${c}`) + v(`sd_${c}`) + v(`so_${c}`);
        const fin = Math.max(0, ini + ent - sal);
        $(`#fin_${c}`).val(fin);

        cols.forEach(k => {
            t[k] += (k === 'fin' ? fin : v(`${k}_${c}`));
        });
    });

    cols.forEach(k => $(`#t_${k}`).val(t[k]));
}

function v(id) { return parseInt($(`#${id}`).val()) || 0; }

// ═══════════════════════════════════════════════════════
//  TRIMESTRE RÁPIDO
// ═══════════════════════════════════════════════════════
function setTrim(d, h) {
    $('#fecha_inicio').val(d);
    $('#fecha_fin').val(h);
    // Marcar activo
    $('.btn-trim').removeClass('activo btn-primary').addClass('btn-outline-secondary');
    $(`.btn-trim[onclick*="${d}"]`).addClass('activo btn-primary').removeClass('btn-outline-secondary');
}

// ═══════════════════════════════════════════════════════
//  CONSULTAR BD — cargar entradas (radicador) + salidas (impugnaciones)
// ═══════════════════════════════════════════════════════
$('#btn_buscar').click(function(){
    const fi = $('#fecha_inicio').val(), ff = $('#fecha_fin').val();
    if (!fi || !ff) { alert('Ingrese el período (Desde – Hasta)'); return; }
    if (fi > ff)    { alert('La fecha inicio no puede ser mayor que la fecha fin'); return; }

    estado.fi = fi; estado.ff = ff; estado.cargado = false;
    mostrarSpinner('Consultando radicador e impugnaciones...');

    const cargar_param = (new URLSearchParams(window.location.search)).get('cargar') || 0;

    $.getJSON(`get_impugnaciones_data.php?fecha_inicio=${fi}&fecha_fin=${ff}&cargar=${cargar_param}`)
     .done(function(data){
         if (data.error && !data.datos) {
             alert('Error BD: ' + data.error);
             return;
         }
         // Si hay error pero también datos (modo cargar sin guardado previo)
         if (data.error) {
             mostrarBanner('warning', '⚠️ ' + data.error);
             return;
         }
         aplicarDatos(data);
         estado.cargado = true;
         mostrarBanner('success',
             `✅ Datos del período <b>${formatFecha(fi)}</b> al <b>${formatFecha(ff)}</b> cargados.
              <br><small class="text-muted">Verifique los valores y presione <b>GUARDAR</b> para registrar en el histórico trimestral.</small>`
         );
     })
     .fail(function(xhr){
         alert('Error al conectar con la BD:\n' + xhr.status + ' ' + xhr.statusText);
     })
     .always(ocultarSpinner);
});

function aplicarDatos(data) {
    // Leer metadatos
    if (data._meta) {
        const tipo = data._meta.inicial_desde_bd ? 'success' : 'warning';
        mostrarBanner(tipo,
            data._meta.mensaje_inicial + ' &nbsp;|&nbsp; <b>' + data._meta.trimestre_actual + '</b>'
        );
        delete data._meta;
    }
    // Llenar tabla
    Object.keys(data).forEach(cat => {
        const d = data[cat];
        ['ini','rep','ec','ei','eo','sc','sv','sm','se','sn','ssp','srcp','sd','so']
          .forEach(col => {
              if (d[col] !== undefined) $(`#${col}_${cat}`).val(parseInt(d[col]) || 0);
          });
    });
    calcular();
}

// ═══════════════════════════════════════════════════════
//  GUARDAR — envía a guardar_impugnaciones_formulario.php
// ═══════════════════════════════════════════════════════
$('#btn_guardar').click(function(){
    const fi = $('#fecha_inicio').val(), ff = $('#fecha_fin').val();
    if (!fi || !ff) { alert('Defina el período antes de guardar'); return; }
    if (!confirm(`¿Guardar el formulario de impugnaciones del período\n${formatFecha(fi)} → ${formatFecha(ff)}?`)) return;

    const payload = { fecha_inicio: fi, fecha_fin: ff, categorias: {} };
    $('#table_body tr').each(function(){
        const c = $(this).data('cat');
        payload.categorias[c] = Object.fromEntries(
            cols.map(col => [col, v(`${col}_${c}`)])
        );
    });

    mostrarSpinner('Guardando formulario...');
    $.ajax({
        url: 'guardar_impugnaciones_formulario.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(payload),
        success: function(r){
            if (r.ok) mostrarBanner('success', '💾 ' + r.msg + ' — puede seguir editando o ir al <a href="historial_formularios_impugnaciones.php">HISTORIAL</a>.');
            else alert('Error: ' + r.msg);
        },
        error: function(){ alert('Error al guardar. Verifique que guardar_impugnaciones_formulario.php exista.'); },
        complete: ocultarSpinner
    });
});

// ═══════════════════════════════════════════════════════
//  FINALIZAR — marca el trimestre como cerrado
// ═══════════════════════════════════════════════════════
$('#btn_finalizar').click(function(){
    const fi = $('#fecha_inicio').val(), ff = $('#fecha_fin').val();
    if (!fi || !ff) { alert('Defina el período primero'); return; }
    if (!confirm(`¿FINALIZAR el período ${formatFecha(fi)} → ${formatFecha(ff)}?\n\nEsta acción lo marcará como FINALIZADO en el histórico.`)) return;

    mostrarSpinner('Finalizando período...');

    // Primero guardar, luego marcar como FINALIZADO
    const payload = { fecha_inicio: fi, fecha_fin: ff, categorias: {}, finalizar: true };
    $('#table_body tr').each(function(){
        const c = $(this).data('cat');
        payload.categorias[c] = Object.fromEntries(cols.map(col => [col, v(`${col}_${c}`)]));
    });

    $.ajax({
        url: 'guardar_impugnaciones_formulario.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(payload),
        success: function(r){
            mostrarBanner('danger',
                `🔒 Período <b>${formatFecha(fi)} → ${formatFecha(ff)}</b> <b>FINALIZADO</b>. ` +
                `Vea el <a href="historial_formularios_impugnaciones.php" class="alert-link">HISTORIAL</a>.`
            );
            estado.finalizado = true;
            $('input.val:not([readonly])').prop('readonly', true);
        },
        error: function(){ alert('Error al finalizar.'); },
        complete: ocultarSpinner
    });
});

// ═══════════════════════════════════════════════════════
//  EXCEL
// ═══════════════════════════════════════════════════════
$('#btn_excel').click(function(){
    const fi = $('#fecha_inicio').val(), ff = $('#fecha_fin').val();
    if (!fi || !ff) { alert('Defina el período primero'); return; }

    // Clonar tabla y reemplazar inputs por sus valores
    const tbl = document.getElementById('main_table').cloneNode(true);
    tbl.querySelectorAll('input').forEach(inp => {
        const td = inp.closest('td');
        if (td) td.textContent = inp.value;
    });

    const wb = XLSX.utils.table_to_book(tbl, { sheet: 'Impugnaciones' });
    XLSX.writeFile(wb, `Impugnaciones_${fi}_${ff}.xlsx`);
});

// ═══════════════════════════════════════════════════════
//  LIMPIAR
// ═══════════════════════════════════════════════════════
$('#btn_limpiar').click(function(){
    if (!confirm('¿Limpiar todos los valores?')) return;
    $('input.val').val(0);
    estado.cargado = false;
    $('#banner_periodo').hide();
    calcular();
});

// ═══════════════════════════════════════════════════════
//  RECALCULAR AL ESCRIBIR
// ═══════════════════════════════════════════════════════
$(document).on('input', 'input.val:not([readonly])', calcular);

// ═══════════════════════════════════════════════════════
//  UTILIDADES
// ═══════════════════════════════════════════════════════
function mostrarSpinner(msg) { $('#spinner_msg').text(msg); $('#spinner').addClass('active'); }
function ocultarSpinner()    { $('#spinner').removeClass('active'); }
function formatFecha(f) {
    if (!f) return '';
    const [y,m,d] = f.split('-');
    return `${d}/${m}/${y}`;
}
function mostrarBanner(tipo, html) {
    const clases = { success:'alert-success', danger:'alert-danger', warning:'alert-warning', info:'alert-info' };
    $('#banner_periodo')
        .removeClass('alert-success alert-danger alert-warning alert-info')
        .addClass('alert ' + (clases[tipo] || 'alert-info'))
        .html(html).show();
}

// ═══════════════════════════════════════════════════════
//  INICIALIZACIÓN
// ═══════════════════════════════════════════════════════
$(function(){
    calcular();

    // Leer parámetros URL (viene de historial con ?cargar=1)
    const params = new URLSearchParams(window.location.search);
    const fi     = params.get('fecha_inicio');
    const ff     = params.get('fecha_fin');
    const cargar = params.get('cargar');

    if (fi) $('#fecha_inicio').val(fi);
    if (ff) $('#fecha_fin').val(ff);

    // Marcar trimestre activo si coincide
    if (fi) {
        $(`.btn-trim`).each(function(){
            const onclick = $(this).attr('onclick') || '';
            if (onclick.includes(fi)) {
                $(this).addClass('activo btn-primary').removeClass('btn-outline-secondary');
            }
        });
    }

    if (fi && ff && cargar === '1') {
        // Auto-cargar desde historial
        setTimeout(() => $('#btn_buscar').click(), 300);
    }
});
</script>
</body>
</html>