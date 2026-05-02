<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sección 11 – Movimiento de Tutelas · SIERJU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="jz_sierju_style.css">
    <style>
        .modal-detalle .modal-header { background: var(--azul); color: white; }
        .detalle-table th { background: var(--azul); color: white; font-size: 11px; }
        .detalle-table td { font-size: 11px; }
        .badge-tipo { font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 10px; color: white; display:inline-block; }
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

<!-- ══════════════ MODAL DETALLE ══════════════ -->
<div class="modal fade" id="modalDetalle" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--azul-rama);color:white;">
                <h5 class="modal-title" style="font-size:13px;">
                    <i class="bi bi-card-list me-2"></i>
                    Registros: <span id="modal_cat_nombre"></span>
                    <small class="ms-2 opacity-75" id="modal_periodo_lbl"></small>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2">
                <div class="row g-2 mb-2">
                    <div class="col-md-3">
                        <label style="font-size:10px;" class="fw-bold">TIPO</label>
                        <select id="modal_tipo" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            <optgroup label="ENTRADAS">
                                <option value="entrada">Todas las entradas</option>
                                <option value="REPARTO">Reparto (11.3.1)</option>
                                <option value="REINGRESO">Reingreso (11.3.2)</option>
                                <option value="COMPETENCIA">Competencia (11.3.3)</option>
                                <option value="IMPEDIMENTO">Ent. Impedimento (11.3.4)</option>
                                <option value="OTRA ENTRADA">Otras ent. (11.3.5)</option>
                            </optgroup>
                            <optgroup label="SALIDAS (por decisión)">
                                <option value="salida">Todas las salidas</option>
                                <option value="CONCEDE">Concede (11.4.1)</option>
                                <option value="NIEGA">Niega (11.4.2)</option>
                                <option value="IMPROCEDENTE">Improcedente (11.4.3)</option>
                                <option value="FALTA DE COMPETENCIA">Falta comp. (11.4.4)</option>
                                <option value="HECHO SUPERADO">Hecho sup. (11.4.6)</option>
                                <option value="RECHAZA">Rechaza (11.4.7)</option>
                                <option value="RETIRO VOLUNTARIO">Retiro vol. (11.4.9)</option>
                            </optgroup>
                            <optgroup label="INICIAL">
                                <option value="pendiente">Pendientes anterior trimestre (11.2)</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size:10px;" class="fw-bold">BUSCAR</label>
                        <input type="text" id="modal_buscar" class="form-control form-control-sm" placeholder="N° proceso, demandante...">
                    </div>
                    <div class="col-md-2">
                        <label class="d-block" style="font-size:10px;">&nbsp;</label>
                        <button class="btn btn-primary btn-sm w-100" id="btn_modal_filtrar">
                            <i class="bi bi-search"></i> Filtrar
                        </button>
                    </div>
                    <div class="col-md-4 d-flex align-items-end justify-content-end">
                        <span id="modal_count" class="badge bg-secondary" style="font-size:11px;"></span>
                    </div>
                </div>

                <div style="max-height:52vh;overflow-y:auto;">
                    <table class="table table-sm table-bordered table-striped table-hover detalle-table text-center align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>N° Proceso</th>
                                <th>Demanda / Derecho</th>
                                <th>Demandante</th>
                                <th>Demandado</th>
                                <th>F. Admisión</th>
                                <th>F. Decisión</th>
                                <th>Decisión</th>
                                <th>Tipo Entrada</th>
                                <th>Estado</th>
                                <th>Elaboró</th>
                                <th>Acc.</th>
                            </tr>
                        </thead>
                        <tbody id="modal_tbody">
                            <tr><td colspan="12" class="text-muted py-3">Use el botón <b>🔍</b> de una fila para ver sus registros.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div id="modal_resumen_wrap" class="mt-3" style="display:none;">
                    <hr class="my-2">
                    <b style="font-size:11px;">Resumen por tipo:</b>
                    <div id="modal_resumen" class="d-flex flex-wrap gap-2 mt-1"></div>
                </div>
            </div>
            <div class="modal-footer py-1">
                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════ MODAL HISTORIAL ══════════════ -->
<div class="modal fade" id="modalHistorial" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--azul-rama);color:white;">
                <h5 class="modal-title" style="font-size:13px;">
                    <i class="bi bi-clock-history me-2"></i>
                    Historial de Periodos Guardados
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2">
                <div id="historial_contenido">
                    <p class="text-muted text-center py-3">Cargando historial...</p>
                </div>
            </div>
            <div class="modal-footer py-1">
                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════ TOPBAR ══════════════ -->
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
        <div class="jz-ph-title">Sección 11 — Movimiento de Tutelas</div>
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
                <button class="jz-btn jz-btn-danger" id="btn_finalizar"><i class="bi bi-lock"></i> Finalizar</button>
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
        <span><span class="jz-legend-dot" style="background:#eff6ff"></span> 11.2 Inicial</span>
        <span><span class="jz-legend-dot" style="background:#f0fdf4"></span> 11.3 Entradas</span>
        <span><span class="jz-legend-dot" style="background:#fef2f2"></span> 11.4 Salidas</span>
        <span><span class="jz-legend-dot" style="background:#faf5ff"></span> 11.5 Acumulados</span>
        <span><span class="jz-legend-dot" style="background:#eff6ff"></span> 11.5 Final</span>
        <span><span class="jz-legend-dot" style="background:#f5f3ff"></span> 11.6 Tutelados</span>
        <span class="ms-2 text-muted"><i class="bi bi-info-circle"></i> Haz clic en <i class="bi bi-search"></i> de cada fila para ver el detalle</span>
    </div>

    <!-- TABLA -->
    <div class="jz-table-wrap">
        <table id="main_table">
            <thead>
                <tr>
                    <th rowspan="2" style="min-width:160px;">11.1 DERECHOS FUNDAMENTALES</th>
                    <th rowspan="2" class="h-ini" title="11.2 Inventario al iniciar — incluye pendientes del trimestre anterior">11.2<br>INICIAL</th>
                    <th colspan="5" class="h-ent">11.3 ENTRADAS</th>
                    <th colspan="10" class="h-sal">11.4 SALIDAS</th>
                    <th rowspan="2" class="h-acu" title="Procesos acumulados">ACU</th>
                    <th rowspan="2" class="h-fin" title="11.5 Inventario final = Inicial + Entradas - Salidas">11.5<br>FINAL</th>
                    <th rowspan="2" class="h-tut" title="11.6 Derechos fundamentales tutelados — debe = CONCEDE">11.6<br>TUT.</th>
                    <th rowspan="2" style="background:#1a3a5c!important;width:28px;">🔍</th>
                </tr>
                <tr>
                    <th class="h-ent" title="11.3.1 Ingreso por reparto">REPARTO</th>
                    <th class="h-ent" title="11.3.2 Reingreso por nulidad o competencia">REING.</th>
                    <th class="h-ent" title="11.3.3 Ingreso por competencia (Dto. 1834/2015)">COMPET.</th>
                    <th class="h-ent" title="11.3.4 Entrada impedimentos">IMPEDIMETO.</th>
                    <th class="h-ent" title="11.3.5 Otras entradas no efectivas">OTRAS.</th>
                    <th class="h-sal" title="11.4.1 Concede — ampara el derecho">CONCEDE</th>
                    <th class="h-sal" title="11.4.2 Niega">NIEGA</th>
                    <th class="h-sal" title="11.4.3 Declara improcedente">IMPROCEDENTE</th>
                    <th class="h-sal" title="11.4.4 Falta de competencia">FALT.COMP.</th>
                    <th class="h-sal" title="11.4.5 Salida impedimentos">SAL.IMPED.</th>
                    <th class="h-sal" title="11.4.6 Hecho superado">HECHO.SUP.</th>
                    <th class="h-sal" title="11.4.7 Rechaza (no subsanada)">RECHAZA</th>
                    <th class="h-sal" title="11.4.8 Rechaza por conocimiento previo">R.C.P</th>
                    <th class="h-sal" title="11.4.9 Retiro voluntario">RETIRO</th>
                    <th class="h-sal" title="11.4.10 Otras salidas no efectivas">O.S.</th>
                </tr>
            </thead>
            <tbody id="table_body">
                <?php
                $categorias = [
                    'salud'                  => 'SALUD',
                    'seguridad_social'       => 'SEGURIDAD SOCIAL',
                    'vida'                   => 'VIDA',
                    'minimo_vital'           => 'MINIMO VITAL',
                    'igualdad'               => 'IGUALDAD',
                    'educacion'              => 'EDUCACION',
                    'debido_proceso'         => 'DEBIDO PROCESO',
                    'derecho_peticion'       => 'DERECHO DE PETICION',
                    'informacion_publica'    => 'INFO. PUBLICA',
                    'providencias_judiciales'=> 'PROV. JUDICIALES',
                    'medio_ambiente'         => 'MEDIO AMBIENTE',
                    'otros'                  => 'OTROS',
                ];
                $cols = ['ini','rep','rei','ec','ei','eo','sc','sn','si','sf','sm','sh','sr','sp','sv','so','sa','fin','tut'];
                foreach ($categorias as $id => $name): ?>
                <tr data-cat="<?= $id ?>">
                    <td class="cat-name"><?= $name ?></td>
                    <?php foreach ($cols as $col):
                        $readonly = ($col === 'fin') ? 'readonly' : '';
                        $cls = "col-$col";
                    ?>
                    <td class="<?= $cls ?>">
                        <input type="number" min="0"
                               id="<?= $col ?>_<?= $id ?>"
                               value="0" class="val"
                               <?= $readonly ?>
                               <?= $col==='fin' ? 'title="Auto: Inicial + Entradas - Salidas"' : '' ?>
                        >
                    </td>
                    <?php endforeach; ?>
                    <td style="width:28px;text-align:center;padding:0!important;">
                        <button class="btn-detalle" onclick="verDetalle('<?= $id ?>','<?= addslashes($name) ?>')" title="Ver registros">
                            <i class="bi bi-zoom-in"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td style="padding-left:8px!important;font-weight:700;">TOTALES</td>
                    <?php foreach ($cols as $col): ?>
                    <td class="col-<?= $col ?>">
                        <input type="number" id="t_<?= $col ?>" readonly>
                    </td>
                    <?php endforeach; ?>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- NOTAS jz-notes style -->
    <div class="jz-notes">
        <strong>Notas SIERJU:</strong>
        <span class="ms-2">📌 <b>FINAL = Inicial + Entradas – Salidas</b></span>
        <span class="ms-2">📌 <b>OTR. / O.S.</b> = no efectivas (afectan el inventario pero no el ingreso/egreso efectivo)</span>
        <span class="ms-2">📌 <b>11.6 TUT.</b> debe coincidir con el total de tutelas <b>CONCEDIDAS (CON)</b></span>
        <span class="ms-2">📌 El <b>INICIAL</b> incluye los procesos pendientes del trimestre anterior</span>
    </div>
</div>


<!-- ══════════════ MODAL DETALLE ══════════════ -->
<div class="modal fade" id="modalDetalle" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--azul-rama);color:white;">
                <h5 class="modal-title" style="font-size:13px;">
                    <i class="bi bi-card-list me-2"></i>
                    Registros: <span id="modal_cat_nombre"></span>
                    <small class="ms-2 opacity-75" id="modal_periodo_lbl"></small>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2">
                <div class="row g-2 mb-2">
                    <div class="col-md-3">
                        <label style="font-size:10px;" class="fw-bold">TIPO</label>
                        <select id="modal_tipo" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            <optgroup label="ENTRADAS">
                                <option value="entrada">Todas las entradas</option>
                                <option value="REPARTO">Reparto (11.3.1)</option>
                                <option value="REINGRESO">Reingreso (11.3.2)</option>
                                <option value="COMPETENCIA">Competencia (11.3.3)</option>
                                <option value="IMPEDIMENTO">Ent. Impedimento (11.3.4)</option>
                                <option value="OTRA ENTRADA">Otras ent. (11.3.5)</option>
                            </optgroup>
                            <optgroup label="SALIDAS (por decisión)">
                                <option value="salida">Todas las salidas</option>
                                <option value="CONCEDE">Concede (11.4.1)</option>
                                <option value="NIEGA">Niega (11.4.2)</option>
                                <option value="IMPROCEDENTE">Improcedente (11.4.3)</option>
                                <option value="FALTA DE COMPETENCIA">Falta comp. (11.4.4)</option>
                                <option value="HECHO SUPERADO">Hecho sup. (11.4.6)</option>
                                <option value="RECHAZA">Rechaza (11.4.7)</option>
                                <option value="RETIRO VOLUNTARIO">Retiro vol. (11.4.9)</option>
                            </optgroup>
                            <optgroup label="INICIAL">
                                <option value="pendiente">Pendientes anterior trimestre (11.2)</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label style="font-size:10px;" class="fw-bold">BUSCAR</label>
                        <input type="text" id="modal_buscar" class="form-control form-control-sm" placeholder="N° proceso, demandante...">
                    </div>
                    <div class="col-md-2">
                        <label class="d-block" style="font-size:10px;">&nbsp;</label>
                        <button class="btn btn-primary btn-sm w-100" id="btn_modal_filtrar">
                            <i class="bi bi-search"></i> Filtrar
                        </button>
                    </div>
                    <div class="col-md-4 d-flex align-items-end justify-content-end">
                        <span id="modal_count" class="badge bg-secondary" style="font-size:11px;"></span>
                    </div>
                </div>

                <div style="max-height:52vh;overflow-y:auto;">
                    <table class="table table-sm table-bordered table-striped table-hover detalle-table text-center align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>N° Proceso</th>
                                <th>Demanda / Derecho</th>
                                <th>Demandante</th>
                                <th>Demandado</th>
                                <th>F. Admisión</th>
                                <th>F. Decisión</th>
                                <th>Decisión</th>
                                <th>Tipo Entrada</th>
                                <th>Estado</th>
                                <th>Elaboró</th>
                                <th>Acc.</th>
                            </tr>
                        </thead>
                        <tbody id="modal_tbody">
                            <tr><td colspan="12" class="text-muted py-3">Use el botón <b>🔍</b> de una fila para ver sus registros.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div id="modal_resumen_wrap" class="mt-3" style="display:none;">
                    <hr class="my-2">
                    <b style="font-size:11px;">Resumen por tipo:</b>
                    <div id="modal_resumen" class="d-flex flex-wrap gap-2 mt-1"></div>
                </div>
            </div>
            <div class="modal-footer py-1">
                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
// ═══════════════════════════════════════════════════════
//  ESTADO GLOBAL
// ═══════════════════════════════════════════════════════
const estado = { fi:'', ff:'', cargado: false, finalizado: false };
const modalBS = new bootstrap.Modal(document.getElementById('modalDetalle'));
let modalCat = '';

// ═══════════════════════════════════════════════════════
//  CÁLCULO AUTOMÁTICO
// ═══════════════════════════════════════════════════════
function calcular() {
    const cols = ['ini','rep','rei','ec','ei','eo','sc','sn','si','sf','sm','sh','sr','sp','sv','so','sa','fin','tut'];
    const t = Object.fromEntries(cols.map(c => [c, 0]));

    $('#table_body tr').each(function(){
        const c = $(this).data('cat');
        const ini = v(`ini_${c}`);
        const ent = v(`rep_${c}`) + v(`rei_${c}`) + v(`ec_${c}`) + v(`ei_${c}`) + v(`eo_${c}`);
        const sal = v(`sc_${c}`) + v(`sn_${c}`) + v(`si_${c}`) + v(`sf_${c}`) + v(`sm_${c}`)
                  + v(`sh_${c}`) + v(`sr_${c}`) + v(`sp_${c}`) + v(`sv_${c}`) + v(`so_${c}`);
        const fin = Math.max(0, ini + ent - sal);
        $(`#fin_${c}`).val(fin);

        cols.forEach(k => t[k] += (k === 'fin' ? fin : v(`${k}_${c}`)));
    });

    cols.forEach(k => $(`#t_${k}`).val(t[k]));

    // Validar 11.6 = 11.4.1
    $('#alerta_tut').remove();
    if (estado.cargado && t['tut'] !== t['sc']) {
        $('table#main_table').after(`
            <div id="alerta_tut" class="alert alert-warning py-1 mt-1" style="font-size:10px;">
                ⚠️ Los Derechos Tutelados (11.6) suman <b>${t['tut']}</b> pero
                las tutelas Concedidas (11.4.1 CON) suman <b>${t['sc']}</b>.
                Según el instructivo deben coincidir.
            </div>`);
    }
}

function v(id) { return parseInt($(`#${id}`).val()) || 0; }

// ═══════════════════════════════════════════════════════
//  CONSULTAR BD
// ═══════════════════════════════════════════════════════
$('#btn_buscar').click(function(){
    const fi = $('#fecha_inicio').val(), ff = $('#fecha_fin').val();
    if (!fi || !ff) { alert('Ingrese el periodo (Desde – Hasta)'); return; }
    if (fi > ff)    { alert('La fecha de inicio no puede ser mayor que la fecha fin'); return; }

    estado.fi = fi; estado.ff = ff; estado.cargado = false;
    mostrarSpinner('Consultando base de datos...');

    const cargar_param = (new URLSearchParams(window.location.search)).get('cargar') || 0;
    $.getJSON(`get_tutelas_data.php?fecha_inicio=${fi}&fecha_fin=${ff}&cargar=${cargar_param}`)
     .done(function(data){
         if (data.error) { alert('Error BD: ' + data.error); return; }
         aplicarDatos(data);
         estado.cargado = true;
         mostrarBanner('success', `✅ Datos del periodo <b>${formatFecha(fi)}</b> al <b>${formatFecha(ff)}</b> cargados correctamente. El Inventario Inicial incluye los procesos pendientes del trimestre anterior.`);
     })
     .fail(function(xhr){ alert('Error al conectar con la BD:\n' + xhr.status + ' ' + xhr.statusText); })
     .always(ocultarSpinner);
});

function aplicarDatos(data) {
    if (data._meta) {
        const tipo = data._meta.inicial_desde_bd ? 'success' : 'warning';
        mostrarBanner(tipo, data._meta.mensaje_inicial + ' &nbsp;|&nbsp; <b>' + data._meta.trimestre_actual + '</b>');
        delete data._meta;
    }
    Object.keys(data).forEach(cat => {
        const d = data[cat];
        ['ini','rep','rei','ec','ei','eo','sc','sn','si','sf','sm','sh','sr','sp','sv','so','sa','tut']
          .forEach(col => {
              if (d[col] !== undefined) $(`#${col}_${cat}`).val(parseInt(d[col]) || 0);
          });
    });
    calcular();
}

// ═══════════════════════════════════════════════════════
//  GUARDAR
// ═══════════════════════════════════════════════════════
$('#btn_guardar').click(function(){
    const fi = $('#fecha_inicio').val(), ff = $('#fecha_fin').val();
    if (!fi || !ff) { alert('Defina el periodo antes de guardar'); return; }

    const payload = { fecha_inicio: fi, fecha_fin: ff, categorias: {} };
    $('#table_body tr').each(function(){
        const c = $(this).data('cat');
        const cols = ['ini','rep','rei','ec','ei','eo','sc','sn','si','sf','sm','sh','sr','sp','sv','so','sa','fin','tut'];
        payload.categorias[c] = Object.fromEntries(cols.map(col => [col, v(`${col}_${c}`)]));
    });

    mostrarSpinner('Guardando formulario...');
    $.ajax({
        url: 'guardar_tutelas_formulario.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(payload),
        success: function(r){
            if (r.ok) mostrarBanner('success', '💾 Formulario guardado correctamente en el histórico.');
            else alert('Error: ' + r.msg);
        },
        error: function(){ alert('Error al guardar. Verifique que guardar_tutelas_formulario.php exista.'); },
        complete: ocultarSpinner
    });
});

// ═══════════════════════════════════════════════════════
//  FINALIZAR
// ═══════════════════════════════════════════════════════
$('#btn_finalizar').click(function(){
    const fi = $('#fecha_inicio').val(), ff = $('#fecha_fin').val();
    if (!fi || !ff) { alert('Defina el periodo primero'); return; }
    if (!confirm(`¿Finalizar el formulario del periodo ${formatFecha(fi)} al ${formatFecha(ff)}?\n\nEsta acción lo marcará como FINALIZADO y quedará guardado en el historial.`)) return;

    mostrarSpinner('Finalizando periodo...');
    $.post('finalizar_tutelas_formulario.php', { fecha_inicio: fi, fecha_fin: ff })
     .done(function(r){
         mostrarBanner('danger', `🔒 Periodo <b>${formatFecha(fi)} → ${formatFecha(ff)}</b> <b>FINALIZADO</b>. Puede consultar el historial.`);
         estado.finalizado = true;
         $('input.val:not([readonly])').prop('readonly', true);
     })
     .fail(function(){ alert('Error al finalizar.'); })
     .always(ocultarSpinner);
});

// ═══════════════════════════════════════════════════════
//  EXCEL
// ═══════════════════════════════════════════════════════
$('#btn_excel').click(function(){
    const fi = $('#fecha_inicio').val(), ff = $('#fecha_fin').val();
    if (!fi || !ff) { alert('Defina el periodo primero'); return; }
    window.location.href = `exportTutelas_Excel.php?fecha_inicio=${fi}&fecha_fin=${ff}`;
});

// ═══════════════════════════════════════════════════════
//  LIMPIAR
// ═══════════════════════════════════════════════════════
$('#btn_limpiar').click(function(){
    if (!confirm('¿Limpiar todos los valores?')) return;
    $('input.val').val(0);
    estado.cargado = false;
    $('#alerta_tut').remove();
    $('#banner_periodo').hide();
    calcular();
});

// ═══════════════════════════════════════════════════════
//  RECALCULAR AL ESCRIBIR
// ═══════════════════════════════════════════════════════
$(document).on('input', 'input.val:not([readonly])', calcular);

// ═══════════════════════════════════════════════════════
//  MODAL DETALLE — ver registros individuales
// ═══════════════════════════════════════════════════════
function verDetalle(catId, catNombre) {
    modalCat = catId;
    $('#modal_cat_nombre').text(catNombre);
    $('#modal_tipo').val('');
    $('#modal_buscar').val('');
    $('#modal_periodo_lbl').text(estado.fi ? `Periodo: ${formatFecha(estado.fi)} → ${formatFecha(estado.ff)}` : '');
    $('#modal_tbody').html('<tr><td colspan="12" class="text-muted py-2">Cargando...</td></tr>');
    $('#modal_resumen_wrap').hide();
    $('#modal_count').text('');
    modalBS.show();
    cargarDetalle(catId, '', estado.fi || $('#fecha_inicio').val(), estado.ff || $('#fecha_fin').val(), '');
}

function cargarDetalle(catId, tipo, fi, ff, buscar) {
    if (!fi || !ff) {
        $('#modal_tbody').html('<tr><td colspan="12" class="text-warning py-2">Seleccione un periodo primero.</td></tr>');
        return;
    }
    const params = new URLSearchParams({ categoria: catId, tipo, fecha_inicio: fi, fecha_fin: ff, buscar });
    $.getJSON(`get_tutelas_detalle.php?${params}`)
     .done(function(resp){
         renderDetalle(resp.registros || []);
         renderResumen(resp.resumen || {});
         $('#modal_count').text(`${(resp.registros||[]).length} registros`);
     })
     .fail(function(){
         $('#modal_tbody').html('<tr><td colspan="12" class="text-danger py-2">Error al cargar. Verifique <code>get_tutelas_detalle.php</code>.</td></tr>');
     });
}

$('#btn_modal_filtrar').click(function(){
    cargarDetalle(
        modalCat,
        $('#modal_tipo').val(),
        estado.fi || $('#fecha_inicio').val(),
        estado.ff || $('#fecha_fin').val(),
        $('#modal_buscar').val()
    );
});

function renderDetalle(rows) {
    if (!rows.length) {
        $('#modal_tbody').html('<tr><td colspan="12" class="text-muted py-3">Sin registros para este filtro.</td></tr>');
        return;
    }
    const estadoBadge = e => ({TERMINADO:'bg-success',PENDIENTE:'bg-warning text-dark',VIGENTE:'bg-primary',ARCHIVADO:'bg-secondary',RECHAZADO:'bg-danger'}[(e||'').toUpperCase()] || 'bg-info text-dark');
    const html = rows.map((r, i) => `<tr>
        <td>${i+1}</td>
        <td><b>${r.nro_proceso||''}</b></td>
        <td style="text-align:left;padding-left:5px!important;"><small>${r.demanda||''}</small></td>
        <td style="text-align:left;padding-left:5px!important;"><small>${r.demandante||''}</small></td>
        <td style="text-align:left;padding-left:5px!important;"><small>${r.demandado||''}</small></td>
        <td>${r.fecha_admision||''}</td>
        <td>${r.fecha_decision||''}</td>
        <td><b>${r.decision||'—'}</b></td>
        <td><small>${r.entradas||''}</small></td>
        <td><span class="badge ${estadoBadge(r.Estado)}" style="font-size:10px;">${r.Estado||''}</span></td>
        <td><small>${r.elaboro||''}</small></td>
        <td><a href="editar_tutelas.php?id_tutelas=${r.id_tutelas}" class="btn btn-warning btn-sm py-0 px-1"><i class="bi bi-pencil"></i></a></td>
    </tr>`).join('');
    $('#modal_tbody').html(html);
}

function renderResumen(resumen) {
    const keys = Object.keys(resumen);
    if (!keys.length) { $('#modal_resumen_wrap').hide(); return; }
    const colores = { CONCEDE:'#1e8449',NIEGA:'#922b21',IMPROCEDENTE:'#8e44ad',HECHO_SUPERADO:'#117a65',RECHAZA:'#784212',RETIRO:'#5d6d7e' };
    const html = keys.map(k => {
        const color = colores[k] || '#555';
        return `<div class="text-center p-2 border rounded" style="min-width:80px;">
            <span style="background:${color};color:white;border-radius:6px;padding:2px 6px;font-size:10px;">${k}</span><br>
            <b style="font-size:14px;">${resumen[k]}</b>
        </div>`;
    }).join('');
    $('#modal_resumen').html(html);
    $('#modal_resumen_wrap').show();
}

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
        .addClass('alert ' + (clases[tipo]||'alert-info'))
        .html(html)
        .show();
}


// ═══════════════════════════════════════════════════════
//  HISTORIAL
// ═══════════════════════════════════════════════════════
$('#btn_historial').click(function () {
    $('#historial_contenido').html('<p class="text-center py-4"><span class="spinner-border spinner-border-sm"></span> Cargando...</p>');
    new bootstrap.Modal('#modalHistorial').show();

    $.getJSON('get_historial_tutelas.php')
     .done(function (data) {
        if (!data.length) {
            $('#historial_contenido').html('<p class="text-muted text-center py-3">No hay periodos guardados aún.</p>');
            return;
        }

        const periodos = {};
        data.forEach(r => {
            const key = r.periodo_inicio + '|' + r.periodo_fin;
            if (!periodos[key]) periodos[key] = { fi: r.periodo_inicio, ff: r.periodo_fin, fecha_g: r.fecha_guardado, filas: [] };
            periodos[key].filas.push(r);
        });

        let html = '';
        Object.values(periodos).sort((a, b) => b.fi.localeCompare(a.fi)).forEach(p => {
            html += `
            <div class="card mb-2 shadow-sm">
                <div class="card-header py-1 d-flex justify-content-between align-items-center"
                     style="background:var(--azul-rama);color:white;font-size:11px;">
                    <span>
                        <i class="bi bi-calendar3"></i>
                        <strong>Periodo:</strong> ${formatFecha(p.fi)} al ${formatFecha(p.ff)}
                        &nbsp;|&nbsp; <small>Guardado: ${p.fecha_g}</small>
                    </span>
                    <button class="btn btn-warning btn-sm py-0"
                            onclick="cargarPeriodoHistorial('${p.fi}','${p.ff}')"
                            data-bs-dismiss="modal">
                        <i class="bi bi-arrow-up-square"></i> Cargar
                    </button>
                </div>
                <div class="card-body p-1">
                    <table class="table table-sm table-bordered table-hover mb-0" style="font-size:10px;">
                        <thead><tr style="background:#dbeafe;">
                            <th>Derecho Fundamental</th>
                            <th>Inicial</th><th>Reparto</th><th>Reingreso</th>
                            <th>Concede</th><th>Niega</th><th>Final</th>
                        </tr></thead>
                        <tbody>`;
            p.filas.forEach(r => {
                html += `<tr>
                    <td>${r.categoria}</td>
                    <td class="text-center">${r.ini ?? 0}</td>
                    <td class="text-center">${r.rep ?? 0}</td>
                    <td class="text-center">${r.rei ?? 0}</td>
                    <td class="text-center">${r.sc  ?? 0}</td>
                    <td class="text-center">${r.sn  ?? 0}</td>
                    <td class="text-center fw-bold">${r.fin ?? 0}</td>
                </tr>`;
            });
            html += `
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

function cargarPeriodoHistorial(fi, ff) {
    $('#fecha_inicio').val(fi);
    $('#fecha_fin').val(ff);
    setTimeout(() => $('#btn_buscar').click(), 300);
}


$(function(){
    calcular();

    // Leer parámetros de URL (viene de historial con ?cargar=1)
    const params = new URLSearchParams(window.location.search);
    const fi = params.get('fecha_inicio');
    const ff = params.get('fecha_fin');
    const cargar = params.get('cargar');

    if (fi) $('#fecha_inicio').val(fi);
    if (ff) $('#fecha_fin').val(ff);

    if (fi && ff && cargar === '1') {
        // Cargar automáticamente
        setTimeout(() => $('#btn_buscar').click(), 300);
    }
});
</script>
</body>
</html>