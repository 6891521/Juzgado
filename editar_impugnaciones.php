<?php
include("conexion.php");

$id = $_GET['id_impugnaciones'] ?? null;

if (!$id || !is_numeric($id)) {
    die("⚠️ ID inválido.");
}

$error_msg = '';
$ok_msg    = '';

// ══════════════════════════════════════════════════════════════════
// POST: GUARDAR CAMBIOS
// ══════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nro_proceso    = trim($_POST['nro_proceso']    ?? '');
    $demanda        = trim($_POST['demanda']         ?? '');
    $demandante     = trim($_POST['demandante']      ?? '');
    $demandado      = trim($_POST['demandado']       ?? '');
    $fecha_admision = trim($_POST['fecha_admision']  ?? '');
    $fecha_decision = trim($_POST['fecha_decision']  ?? '');
    $decision       = trim($_POST['decision']        ?? '');
    $elaboro        = trim($_POST['elaboro']         ?? '');
    $cont_admision  = (int)($_POST['cont_admision']  ?? 0);
    $cont_decision  = (int)($_POST['cont_decision']  ?? 0);
    $estado_post    = trim($_POST['estado']          ?? 'PENDIENTE');

    // ── VALIDACIÓN: si elige TERMINADO debe tener fecha decisión y decisión ──
    $alerta_terminado = '';
    if ($estado_post === 'TERMINADO') {
        if ($fecha_decision === '' && $decision === '') {
            $alerta_terminado = '⚠️ Para marcar como TERMINADO debe ingresar la Fecha de Decisión y la Decisión.';
            $estado_post = 'PENDIENTE'; // revertir para no guardar mal
        } elseif ($fecha_decision === '') {
            $alerta_terminado = '⚠️ Para marcar como TERMINADO debe ingresar la Fecha de Decisión.';
            $estado_post = 'PENDIENTE';
        } elseif ($decision === '') {
            $alerta_terminado = '⚠️ Para marcar como TERMINADO debe ingresar la Decisión.';
            $estado_post = 'PENDIENTE';
        }
    }

    // Si hay alerta, NO guardamos, mostramos el error
    if ($alerta_terminado !== '') {
        $error_msg = $alerta_terminado;
    } else {
        // ── Fechas vacías → NULL en SQL ──────────────────────────────────────
        $fa_sql = ($fecha_admision !== '')
                  ? "'" . $conexion->real_escape_string($fecha_admision) . "'"
                  : "NULL";
        $fd_sql = ($fecha_decision !== '')
                  ? "'" . $conexion->real_escape_string($fecha_decision) . "'"
                  : "NULL";

        // ── Si tiene fecha + decisión, cont_decision = 1 automáticamente ────
        if ($fecha_decision !== '' && $decision !== '') {
            $cont_decision = 1;
        }

        $sql = "UPDATE impugnaciones SET
                    nro_proceso    = '" . $conexion->real_escape_string($nro_proceso)  . "',
                    demanda        = '" . $conexion->real_escape_string($demanda)       . "',
                    demandante     = '" . $conexion->real_escape_string($demandante)    . "',
                    demandado      = '" . $conexion->real_escape_string($demandado)     . "',
                    fecha_admision = $fa_sql,
                    fecha_decision = $fd_sql,
                    cont_admision  = $cont_admision,
                    cont_decision  = $cont_decision,
                    decision       = '" . $conexion->real_escape_string($decision)      . "',
                    elaboro        = '" . $conexion->real_escape_string($elaboro)       . "',
                    Estado         = '" . $conexion->real_escape_string($estado_post)   . "'
                WHERE id_impugnaciones = " . (int)$id;

        if ($conexion->query($sql)) {
            header("Location: tabla_impugnaciones.php?actualizado=1");
            exit;
        } else {
            $error_msg = "❌ Error SQL: " . $conexion->error;
        }
    }
}

// ══════════════════════════════════════════════════════════════════
// GET / POST con error: cargar registro actual desde BD
// ══════════════════════════════════════════════════════════════════
$stmt = $conexion->prepare("SELECT * FROM impugnaciones WHERE id_impugnaciones = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$registro = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$registro) {
    die("⚠️ Registro no encontrado.");
}

// Si hubo POST con error, repoblar campos con lo que el usuario escribió
// para que no pierda sus cambios
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error_msg) {
    $registro['nro_proceso']    = $_POST['nro_proceso']    ?? $registro['nro_proceso'];
    $registro['demanda']        = $_POST['demanda']         ?? $registro['demanda'];
    $registro['demandante']     = $_POST['demandante']      ?? $registro['demandante'];
    $registro['demandado']      = $_POST['demandado']       ?? $registro['demandado'];
    $registro['fecha_admision'] = $_POST['fecha_admision']  ?? $registro['fecha_admision'];
    $registro['fecha_decision'] = $_POST['fecha_decision']  ?? $registro['fecha_decision'];
    $registro['decision']       = $_POST['decision']        ?? $registro['decision'];
    $registro['elaboro']        = $_POST['elaboro']         ?? $registro['elaboro'];
    $registro['cont_admision']  = $_POST['cont_admision']   ?? $registro['cont_admision'];
    $registro['cont_decision']  = $_POST['cont_decision']   ?? $registro['cont_decision'];
    $registro['Estado']         = $_POST['estado']          ?? $registro['Estado'];
}

$fd_mostrar = (!empty($registro['fecha_decision']) && $registro['fecha_decision'] !== '0000-00-00')
              ? $registro['fecha_decision'] : '';

$est_db = strtoupper(trim($registro['Estado'] ?? ''));
if ($est_db === '0' || $est_db === '') $est_db = 'PENDIENTE';

// Tiene decisión real (no vacía y no "0")
$tiene_decision_real    = ($registro['decision'] !== '' && $registro['decision'] !== '0');
$tiene_fecha_dec_real   = ($fd_mostrar !== '');

function v($val) {
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Impugnación #<?= v($id) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #eef1f5; }
        .card-custom {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 6px 24px rgba(0,0,0,0.10);
            padding: 36px 40px;
        }
        .form-label { font-weight: 600; color: #333; font-size: 0.85rem; margin-bottom: 4px; }
        .seccion-titulo {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #999;
            letter-spacing: 1px;
            border-bottom: 1px solid #eee;
            padding-bottom: 4px;
            margin-bottom: 2px;
        }
        /* Resalta los campos requeridos para TERMINADO */
        .campo-requerido-terminado {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220,53,69,.15) !important;
        }
        #preview_estado {
            padding: 12px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1rem;
            letter-spacing: 1px;
            text-align: center;
            transition: background 0.3s;
        }
    </style>
</head>
<body class="p-4">
<div class="container" style="max-width:980px;">
    <div class="card-custom">

        <!-- Cabecera -->
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div>
                <h4 class="text-primary fw-bold mb-0">
                    ✏️ Editar Impugnación
                    <span class="text-muted fw-normal fs-6 ms-2">ID #<?= v($id) ?></span>
                </h4>
                <small class="text-muted">Todos los campos son editables. Guarda al terminar.</small>
            </div>
            <a href="tabla_impugnaciones.php" class="btn btn-outline-secondary btn-sm">← Volver a la tabla</a>
        </div>

        <!-- Alertas -->
        <?php if ($error_msg): ?>
            <div class="alert alert-warning fw-bold">
                <?= $error_msg ?>
            </div>
        <?php endif; ?>

        <!-- Aviso informativo sobre TERMINADO -->
        <div class="alert alert-info py-2 mb-3" style="font-size:0.85rem;">
            <strong>ℹ️ Regla de estado TERMINADO:</strong>
            Para guardar como <strong>TERMINADO</strong> es obligatorio tener
            <strong>Fecha Decisión</strong> y <strong>Decisión</strong>.
            Si no los tiene, el proceso debe quedar en <strong>PENDIENTE</strong> o <strong>VIGENTE</strong>.
        </div>

        <form method="POST" autocomplete="off" class="row g-3" id="formEditar">

            <!-- IDENTIFICACIÓN -->
            <div class="col-12"><div class="seccion-titulo">📋 Identificación del proceso</div></div>

            <div class="col-md-4">
                <label class="form-label">N° Proceso</label>
                <input type="text" name="nro_proceso" class="form-control"
                       value="<?= v($registro['nro_proceso']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Demanda</label>
                <input type="text" name="demanda" class="form-control"
                       value="<?= v($registro['demanda']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Elaboró</label>
                <input type="text" name="elaboro" class="form-control"
                       value="<?= v($registro['elaboro']) ?>">
            </div>

            <!-- PARTES -->
            <div class="col-12"><div class="seccion-titulo">👥 Partes del proceso</div></div>

            <div class="col-md-6">
                <label class="form-label">Demandante</label>
                <input type="text" name="demandante" class="form-control"
                       value="<?= v($registro['demandante']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Demandado</label>
                <input type="text" name="demandado" class="form-control"
                       value="<?= v($registro['demandado']) ?>">
            </div>

            <!-- FECHAS -->
            <div class="col-12"><div class="seccion-titulo">📅 Fechas y conteos</div></div>

            <div class="col-md-3">
                <label class="form-label">Fecha Admisión</label>
                <input type="date" name="fecha_admision" class="form-control"
                       value="<?= v($registro['fecha_admision']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Cont. Admisión</label>
                <input type="number" name="cont_admision" class="form-control" min="0"
                       value="<?= (int)($registro['cont_admision'] ?? 0) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">
                    Fecha Decisión
                    <span id="lbl_fd_req" class="text-danger" style="display:none;">*</span>
                </label>
                <input type="date" name="fecha_decision" id="fecha_decision"
                       class="form-control"
                       value="<?= v($fd_mostrar) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Cont. Decisión</label>
                <input type="number" name="cont_decision" id="cont_decision"
                       class="form-control" min="0"
                       value="<?= (int)($registro['cont_decision'] ?? 0) ?>">
            </div>

            <!-- DECISIÓN Y ESTADO -->
            <div class="col-12"><div class="seccion-titulo">⚖️ Decisión y estado</div></div>

            <div class="col-md-5">
                <label class="form-label">
                    Decisión
                    <span id="lbl_dec_req" class="text-danger" style="display:none;">*</span>
                </label>
                <input type="text"
                       name="decision"
                       id="campo_decision"
                       class="form-control form-control-lg fw-bold"
                       value="<?= v($registro['decision']) ?>">
                <div class="form-text">
                    Ej: CONFIRMA, REVOCA, MODIFICA, RECHAZA, etc.
                    <?php if (!$tiene_decision_real): ?>
                        <span class="text-danger fw-bold"> — Este campo está vacío o tiene valor "0", corríjalo si el proceso está terminado.</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label fw-bold" style="color:#c0392b;">Estado</label>
                <select name="estado" id="selector_estado"
                        class="form-select form-select-lg border-danger fw-bold">
                    <option value="PENDIENTE" <?= $est_db === 'PENDIENTE' ? 'selected' : '' ?>>⏳ PENDIENTE</option>
                    <option value="VIGENTE"   <?= $est_db === 'VIGENTE'   ? 'selected' : '' ?>>🔵 VIGENTE</option>
                    <option value="TERMINADO" <?= $est_db === 'TERMINADO' ? 'selected' : '' ?>>✅ TERMINADO</option>
                </select>
                <div class="form-text" id="hint_estado">
                    <?php if ($est_db === 'TERMINADO'): ?>
                        Requiere Fecha Decisión + Decisión.
                    <?php else: ?>
                        Seleccione el estado manualmente.
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-3 d-flex align-items-center">
                <div id="preview_estado" class="w-100 mt-3"></div>
            </div>

            <!-- BOTONES -->
            <div class="col-12">
                <hr class="my-3">
                <div class="d-flex justify-content-between align-items-center">
                    <a href="tabla_impugnaciones.php" class="btn btn-secondary px-4">← Cancelar</a>
                    <button type="submit" class="btn btn-primary btn-lg px-5 fw-bold shadow-sm">
                        💾 Guardar Cambios
                    </button>
                </div>
            </div>

        </form>
    </div>
</div>

<script>
const selector  = document.getElementById('selector_estado');
const preview   = document.getElementById('preview_estado');
const fechaDec  = document.getElementById('fecha_decision');
const campoDec  = document.getElementById('campo_decision');
const contDec   = document.getElementById('cont_decision');
const hintEst   = document.getElementById('hint_estado');
const lblFdReq  = document.getElementById('lbl_fd_req');
const lblDecReq = document.getElementById('lbl_dec_req');

const estilos = {
    'PENDIENTE': { bg: '#ffc107', color: '#212529' },
    'VIGENTE':   { bg: '#0d6efd', color: '#ffffff' },
    'TERMINADO': { bg: '#198754', color: '#ffffff' }
};

function actualizarPreview() {
    const val = selector.value;
    const e   = estilos[val] || { bg: '#6c757d', color: '#fff' };
    preview.style.background = e.bg;
    preview.style.color      = e.color;
    preview.textContent      = val;

    // Mostrar indicadores de campos requeridos cuando seleccionan TERMINADO
    const esTerminado = (val === 'TERMINADO');
    lblFdReq.style.display  = esTerminado ? 'inline' : 'none';
    lblDecReq.style.display = esTerminado ? 'inline' : 'none';

    if (esTerminado) {
        fechaDec.classList.add('campo-requerido-terminado');
        campoDec.classList.add('campo-requerido-terminado');
        hintEst.innerHTML = '<span class="text-danger fw-bold">Requiere Fecha Decisión + Decisión para guardar.</span>';
        // Si tiene fecha y decisión, ajustar cont_decision automáticamente
        if (fechaDec.value !== '' && campoDec.value.trim() !== '') {
            contDec.value = 1;
        }
    } else {
        fechaDec.classList.remove('campo-requerido-terminado');
        campoDec.classList.remove('campo-requerido-terminado');
        hintEst.textContent = 'Seleccione el estado manualmente.';
    }
}

// Si el usuario llena fecha+decisión, sugerir automáticamente TERMINADO
function sugerirTerminado() {
    if (fechaDec.value !== '' && campoDec.value.trim() !== '') {
        selector.value = 'TERMINADO';
        contDec.value  = 1;
        actualizarPreview();
    }
}

selector.addEventListener('change', actualizarPreview);
fechaDec.addEventListener('change', sugerirTerminado);
campoDec.addEventListener('blur',   sugerirTerminado);  // al salir del campo

actualizarPreview(); // inicializar
</script>
</body>
</html>
