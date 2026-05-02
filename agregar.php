<?php
session_start();
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

$proceso_encontrado = null;
$mensaje = null;
$tipo_alerta = 'alert-info';

if (isset($_SESSION['mensaje_exito'])) {
    $mensaje = $_SESSION['mensaje_exito'];
    unset($_SESSION['mensaje_exito']);
    $tipo_alerta = 'success';
} elseif (isset($_SESSION['mensaje_error'])) {
    $mensaje = $_SESSION['mensaje_error'];
    unset($_SESSION['mensaje_error']);
    $tipo_alerta = 'danger';
}

function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'consultar') {
    $nro = $_POST['nro_proceso'] ?? '';
    if (empty($nro)) {
        $mensaje = "Debe digitar un número de proceso para consultar.";
        $tipo_alerta = 'danger';
    } else {
        $stmt = $conexion->prepare("SELECT * FROM radicador WHERE nro_proceso = ?");
        $stmt->bind_param("s", $nro);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $proceso_encontrado = $resultado->fetch_assoc();
        if (!$proceso_encontrado) {
            $mensaje = "Proceso <strong>$nro</strong> no encontrado en el sistema.";
            $tipo_alerta = 'warning';
            $proceso_encontrado = ['nro_proceso' => $nro];
        } else {
            $mensaje = "Proceso <strong>$nro</strong> encontrado correctamente.";
            $tipo_alerta = 'success';
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'modificar') {
    $sql = "UPDATE radicador SET fecha_admision = ?, entrada = ?, demanda = ?, tipo_proceso = ?, demandante = ?, demandado = ?, sustanciador = ?, instancia = ?, estado = ? WHERE nro_proceso = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ssssssssss",
        $_POST['fecha_admision'], $_POST['entrada'], $_POST['demanda'],
        $_POST['tipo_proceso'], $_POST['demandante'], $_POST['demandado'],
        $_POST['sustanciador'], $_POST['instancia'], $_POST['estado'], $_POST['nro_proceso']
    );
    if ($stmt->execute()) {
        $_SESSION['mensaje_exito'] = "Proceso modificado correctamente.";
    } else {
        $_SESSION['mensaje_error'] = "Error al modificar: " . $stmt->error;
    }
    header("Location: agregar.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Procesos — Juzgado 3° Civil</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --azul:    #1F4E79;
            --azul2:   #2a6099;
            --azul-lt: #4a90d9;
            --azul-bg: #eff6ff;
            --oscuro:  #0f1e2e;
            --gris:    #6b7280;
            --borde:   #e5e7eb;
            --bg:      #f8fafc;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg); font-size: 14px; color: #111827;
        }

        /* TOPBAR */
        .jz-topbar {
            background: var(--oscuro);
            padding: 0 24px; height: 52px;
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1px solid rgba(255,255,255,.06);
            position: sticky; top: 0; z-index: 100;
        }
        .jz-topbar-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        .jz-topbar-icon {
            width: 30px; height: 30px; border-radius: 7px;
            background: linear-gradient(135deg, var(--azul), var(--azul2));
            display: flex; align-items: center; justify-content: center;
            font-size: .75rem; color: #fff;
        }
        .jz-topbar-title { font-size: .82rem; font-weight: 800; color: #fff; }
        .jz-topbar-sub   { font-size: .6rem; color: rgba(255,255,255,.4); margin-left: 4px; }
        .jz-topbar-right { display: flex; align-items: center; gap: 8px; }
        .jz-btn-back {
            display: flex; align-items: center; gap: 5px;
            padding: 5px 12px; border-radius: 7px;
            font-size: .75rem; font-weight: 600;
            border: 1px solid rgba(255,255,255,.15); color: rgba(255,255,255,.6);
            background: none; text-decoration: none; transition: all .15s;
        }
        .jz-btn-back:hover { border-color: rgba(255,255,255,.35); color: #fff; }

        /* PAGE HEADER */
        .jz-page-header {
            background: #fff; border-bottom: 1px solid var(--borde);
            padding: 20px 28px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .jz-page-eyebrow { font-size: .62rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--azul); margin-bottom: 4px; }
        .jz-page-title   { font-size: 1.2rem; font-weight: 800; color: #111827; letter-spacing: -.02em; }

        /* CONTENT */
        .jz-content { padding: 24px 28px; max-width: 1100px; margin: 0 auto; }

        /* ALERT */
        .jz-alert {
            border-radius: 10px; padding: 12px 16px;
            display: flex; align-items: center; gap: 10px;
            font-size: .82rem; font-weight: 600; margin-bottom: 20px;
            border: 1px solid transparent;
        }
        .jz-alert.success { background: #f0fdf4; border-color: rgba(22,163,74,.2); color: #15803d; }
        .jz-alert.danger  { background: #fef2f2; border-color: rgba(220,38,38,.2); color: #dc2626; }
        .jz-alert.warning { background: #fffbeb; border-color: rgba(217,119,6,.2); color: #d97706; }

        /* CARD */
        .jz-card {
            background: #fff; border: 1px solid var(--borde);
            border-radius: 12px; overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 16px rgba(0,0,0,.04);
        }
        .jz-card-head {
            background: var(--azul); padding: 14px 20px;
            display: flex; align-items: center; gap: 10px;
        }
        .jz-card-head-icon {
            width: 32px; height: 32px; border-radius: 8px;
            background: rgba(255,255,255,.12);
            display: flex; align-items: center; justify-content: center;
            font-size: .85rem; color: #fff;
        }
        .jz-card-head-title { font-size: .88rem; font-weight: 800; color: #fff; letter-spacing: -.01em; }
        .jz-card-head-sub   { font-size: .68rem; color: rgba(255,255,255,.6); margin-top: 1px; }
        .jz-card-body { padding: 24px; }

        /* FORM FIELDS */
        .jz-label {
            display: block; font-size: .7rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .07em;
            color: var(--gris); margin-bottom: 5px;
        }
        .jz-input, .jz-select {
            width: 100%; padding: .6rem .85rem;
            border: 1.5px solid var(--borde); border-radius: 8px;
            font-size: .84rem; font-family: inherit; color: #111827;
            background: #fff; transition: border-color .15s, box-shadow .15s;
            outline: none;
        }
        .jz-input:focus, .jz-select:focus {
            border-color: var(--azul-lt);
            box-shadow: 0 0 0 3px rgba(74,144,217,.12);
        }
        .jz-field { margin-bottom: 0; }

        /* DIVIDER label */
        .jz-sec-label {
            font-size: .62rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .1em; color: var(--gris);
            display: flex; align-items: center; gap: 8px; margin-bottom: 16px;
        }
        .jz-sec-label::after { content: ''; flex: 1; height: 1px; background: var(--borde); }

        /* BOTONES */
        .jz-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: .6rem 1.1rem; border-radius: 8px;
            font-size: .8rem; font-weight: 700; font-family: inherit;
            border: 1.5px solid transparent; cursor: pointer;
            transition: all .15s; text-decoration: none;
        }
        .jz-btn-primary   { background: var(--azul); color: #fff; border-color: var(--azul); }
        .jz-btn-primary:hover { background: var(--azul2); border-color: var(--azul2); }
        .jz-btn-success   { background: #16a34a; color: #fff; border-color: #16a34a; }
        .jz-btn-success:hover { background: #15803d; border-color: #15803d; }
        .jz-btn-outline   { background: #fff; color: var(--gris); border-color: var(--borde); }
        .jz-btn-outline:hover { border-color: #9ca3af; color: #374151; }
        .jz-btn-ghost     { background: rgba(255,255,255,.08); color: rgba(255,255,255,.7); border-color: rgba(255,255,255,.15); }
        .jz-btn-ghost:hover { background: rgba(255,255,255,.14); color: #fff; }
        .jz-btn-dark      { background: var(--oscuro); color: #fff; border-color: var(--oscuro); }
        .jz-btn-dark:hover{ background: #1a2f45; }

        /* ACTION BAR */
        .jz-action-bar {
            margin-top: 24px; padding-top: 20px;
            border-top: 1px solid var(--borde);
            display: flex; align-items: center; flex-wrap: wrap; gap: 8px;
            justify-content: space-between;
        }
        .jz-action-left, .jz-action-right { display: flex; gap: 8px; flex-wrap: wrap; }
    </style>
</head>
<body>

<!-- TOPBAR -->
<header class="jz-topbar">
    <a href="index.php" class="jz-topbar-brand">
        <div class="jz-topbar-icon"><i class="bi bi-balance-scale"></i></div>
        <span class="jz-topbar-title">Juzgado 3° Civil</span>
        <span class="jz-topbar-sub">Circuito Montería</span>
    </a>
    <div class="jz-topbar-right">
        <a href="index.php" class="jz-btn-back"><i class="bi bi-arrow-left"></i> Volver al menú</a>
    </div>
</header>

<!-- PAGE HEADER -->
<div class="jz-page-header">
    <div>
        <div class="jz-page-eyebrow"><i class="bi bi-folder2-open me-1"></i>Formularios · SIERJU</div>
        <div class="jz-page-title">Registro de Procesos Judiciales</div>
    </div>
</div>

<!-- CONTENT -->
<div class="jz-content">

    <?php if ($mensaje): ?>
    <div class="jz-alert <?= $tipo_alerta ?>" id="jz-alert">
        <i class="bi bi-<?= $tipo_alerta === 'success' ? 'check-circle' : ($tipo_alerta === 'danger' ? 'x-circle' : 'exclamation-triangle') ?>"></i>
        <span><?= $mensaje ?></span>
    </div>
    <?php endif; ?>

    <div class="jz-card">
        <div class="jz-card-head">
            <div class="jz-card-head-icon"><i class="bi bi-file-earmark-text"></i></div>
            <div>
                <div class="jz-card-head-title">Gestión de Proceso</div>
                <div class="jz-card-head-sub">Consultar, registrar o modificar un proceso judicial</div>
            </div>
        </div>
        <div class="jz-card-body">
            <form method="POST" id="formulario" autocomplete="off" action="agregar.php">

                <div class="jz-sec-label">Identificación del proceso</div>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="jz-label">Nro. Proceso</label>
                        <input type="text" name="nro_proceso" id="nro_proceso" class="jz-input" required
                               value="<?= e($proceso_encontrado['nro_proceso'] ?? '') ?>"
                               placeholder="Ej: 2024-00123">
                    </div>
                    <div class="col-md-6">
                        <label class="jz-label">Fecha Radicado</label>
                        <input type="date" name="fecha_admision" class="jz-input" required
                               value="<?= e($proceso_encontrado['fecha_admision'] ?? '') ?>">
                    </div>
                </div>

                <div class="jz-sec-label">Clasificación</div>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="jz-label">Clase de Entrada</label>
                        <select name="entrada" class="jz-select" required>
                            <option value="">Seleccione...</option>
                            <?php
                            $op_ent = ['POR REPARTO','INGRESO POR COMPETENCIA','REPARTO SENTENCIAS','CONFLITO COMPETENCIA','DESCONGESTION','REINGRESO','INGRESO PARA RENOVAR ACTUACION'];
                            $val_ent = $proceso_encontrado['entrada'] ?? '';
                            foreach ($op_ent as $te) {
                                $sel = (trim($val_ent) === $te) ? 'selected' : '';
                                echo "<option value=\"$te\" $sel>$te</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="jz-label">Demanda</label>
                        <select name="demanda" class="jz-select" required>
                            <option value="">Seleccione...</option>
                            <?php
                            $op_dem = ['CIVIL','CIVIL 2DA INSTANCIA','ACCION CONSTITUCIONAL','TUTELA','TUTELA REINGRESO','IMPUGNACION','INCIDENTE DESACATO','OTROS ASUNTOS','CONSULTAS'];
                            $val_dem = $proceso_encontrado['demanda'] ?? '';
                            foreach ($op_dem as $od) {
                                $sel = (trim($val_dem) === $od) ? 'selected' : '';
                                echo "<option value=\"$od\" $sel>$od</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="jz-label">Tipo de Proceso</label>
                        <select name="tipo_proceso" class="jz-select" required>
                            <option value="">Seleccione...</option>
                            <?php
                            $query_tipos = mysqli_query($conexion, "SELECT tipo_proceso, demanda FROM tipo_proceso ORDER BY demanda DESC, tipo_proceso ASC");
                            $val_tp = $proceso_encontrado['tipo_proceso'] ?? '';
                            while ($row = mysqli_fetch_assoc($query_tipos)) {
                                $nombre = $row['tipo_proceso']; $cat = $row['demanda'];
                                $sel = (trim($val_tp) === $nombre) ? 'selected' : '';
                                echo "<option value=\"$nombre\" $sel>$nombre ($cat)</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="jz-label">Sustanciador</label>
                        <select name="sustanciador" class="jz-select" required>
                            <option value="">Seleccione...</option>
                            <?php
                            $susts = ['SILVIA BERTHEL','LIGIA LOPEZ','LUZ RUIZ M','YAMIL MENDOZA','ADRIANA OTERO','SUSTANCIADOR PENDIENTE'];
                            $val_sus = $proceso_encontrado['sustanciador'] ?? '';
                            foreach ($susts as $s) {
                                $sel = (trim($val_sus) === $s) ? 'selected' : '';
                                echo "<option value=\"$s\" $sel>$s</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="jz-sec-label">Partes del proceso</div>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="jz-label">Demandante</label>
                        <input type="text" name="demandante" class="jz-input" required
                               value="<?= e($proceso_encontrado['demandante'] ?? '') ?>" placeholder="Nombre del demandante">
                    </div>
                    <div class="col-md-6">
                        <label class="jz-label">Demandado</label>
                        <input type="text" name="demandado" class="jz-input" required
                               value="<?= e($proceso_encontrado['demandado'] ?? '') ?>" placeholder="Nombre del demandado">
                    </div>
                </div>

                <div class="jz-sec-label">Estado procesal</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="jz-label">Instancia</label>
                        <select name="instancia" class="jz-select" required>
                            <option value="">Seleccione...</option>
                            <?php $v_ins = $proceso_encontrado['instancia'] ?? ''; ?>
                            <option value="Primera Instancia" <?= $v_ins==='Primera Instancia'?'selected':'' ?>>PRIMERA INSTANCIA</option>
                            <option value="Segunda Instancia" <?= $v_ins==='Segunda Instancia'?'selected':'' ?>>SEGUNDA INSTANCIA</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="jz-label">Estado</label>
                        <select name="estado" class="jz-select" required id="campoEstado">
                            <option value="">Seleccione...</option>
                            <?php $v_est = $proceso_encontrado['estado'] ?? ''; ?>
                            <option value="Vigente"   <?= $v_est==='Vigente'?'selected':'' ?>>VIGENTE</option>
                            <option value="Terminado" <?= $v_est==='Terminado'?'selected':'' ?>>TERMINADO</option>
                        </select>
                    </div>
                </div>

                <!-- ACTIONS -->
                <div class="jz-action-bar">
                    <div class="jz-action-left">
                        <button type="submit" name="accion" value="consultar" id="btnConsultar" class="jz-btn jz-btn-outline">
                            <i class="bi bi-search"></i> Consultar
                        </button>
                        <button type="submit" name="accion" value="modificar" id="btnModificar" class="jz-btn jz-btn-dark">
                            <i class="bi bi-pencil-square"></i> Modificar
                        </button>
                        <a href="agregar.php" class="jz-btn jz-btn-outline">
                            <i class="bi bi-arrow-counterclockwise"></i> Limpiar
                        </a>
                    </div>
                    <div class="jz-action-right">
                        <button type="submit" name="accion" value="guardar" id="btnGuardar" class="jz-btn jz-btn-primary">
                            <i class="bi bi-floppy"></i> Guardar Nuevo
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>

</div><!-- /content -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    document.getElementById('nro_proceso').focus();

    const alerta = document.getElementById('jz-alert');
    if (alerta) {
        setTimeout(() => {
            alerta.style.transition = "opacity .5s";
            alerta.style.opacity = "0";
            setTimeout(() => alerta.remove(), 500);
        }, 2500);
    }

    const form = document.getElementById("formulario");
    const inputs = Array.from(form.querySelectorAll('input, select'));
    const campoEstado = document.getElementById("campoEstado");

    form.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
            const target = e.target;
            if (target.tagName === 'BUTTON' || target.tagName === 'A') return;
            e.preventDefault();
            if (target === campoEstado) {
                inputs.forEach(i => i.setAttribute('required', 'required'));
                form.action = 'guardar_radicador.php';
                form.submit();
                return;
            }
            const index = inputs.indexOf(target);
            if (index > -1 && index < inputs.length - 1) inputs[index + 1].focus();
        }
    });

    document.getElementById("btnConsultar").onclick = () => {
        inputs.forEach(i => i.id !== 'nro_proceso' && i.removeAttribute('required'));
        form.action = 'agregar.php';
    };
    document.getElementById("btnModificar").onclick = () => {
        inputs.forEach(i => i.setAttribute('required','required'));
        form.action = 'agregar.php';
    };
    document.getElementById("btnGuardar").onclick = () => {
        inputs.forEach(i => i.setAttribute('required','required'));
        form.action = 'guardar_radicador.php';
    };
});
</script>
</body>
</html>
