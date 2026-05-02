<?php
session_start();
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

$proceso_encontrado = null;
$mensaje = null;
$tipo_alerta = 'alert-info';

if (isset($_GET['nro_proceso'])) {
    $nro = $_GET['nro_proceso'];
    $stmt = $conexion->prepare("SELECT * FROM radicador WHERE nro_proceso = ?");
    $stmt->bind_param("s", $nro);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $proceso_encontrado = $resultado->fetch_assoc();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'modificar') {
    $sql = "UPDATE radicador SET 
            nro_proceso = ?, 
            fecha_admision = ?, 
            entrada = ?, 
            demanda = ?, 
            tipo_proceso = ?, 
            demandante = ?, 
            demandado = ?, 
            sustanciador = ?, 
            instancia = ?, 
            estado = ? 
            WHERE nro_proceso = ?";
            
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("sssssssssss", 
        $_POST['nro_proceso'], 
        $_POST['fecha_admision'], 
        $_POST['entrada'], 
        $_POST['demanda'], 
        $_POST['tipo_proceso'], 
        $_POST['demandante'], 
        $_POST['demandado'], 
        $_POST['sustanciador'], 
        $_POST['instancia'], 
        $_POST['estado'], 
        $_POST['nro_proceso_original']
    );
    
    if ($stmt->execute()) {
        $_SESSION['mensaje_exito'] = "✅ Registro actualizado correctamente.";
        header("Location: Tabla_Radicador.php"); 
        exit;
    } else {
        $mensaje = "❌ Error al actualizar: " . $stmt->error;
        $tipo_alerta = 'alert-danger';
    }
}

function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Registro | Juzgado</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .encabezado { background-color: #1F4E79; color: white; padding: 15px; border-radius: 8px 8px 0 0; }
        /* Resaltado cuando el campo tiene el foco */
        .form-control:focus, .form-select:focus {
            border-color: #1F4E79;
            box-shadow: 0 0 0 0.25 mil rem rgba(31, 78, 121, 0.25);
            background-color: #fff9e6;
        }
    </style>
</head>
<body class="bg-light p-4">
<div class="container">
    <div class="card shadow">
        <div class="encabezado d-flex justify-content-between align-items-center">
            <h5 class="mb-0">EDITAR PROCESO: <?= e($proceso_encontrado['nro_proceso'] ?? '') ?></h5>
            <a href="Tabla_Radicador.php" class="btn btn-sm btn-light">Cancelar</a>
        </div>
        <div class="card-body">
            <?php if ($mensaje): ?><div class="alert <?= $tipo_alerta ?>"><?= $mensaje ?></div><?php endif; ?>

            <form id="formEditar" method="POST" class="row g-3">
                <input type="hidden" name="nro_proceso_original" value="<?= e($proceso_encontrado['nro_proceso'] ?? '') ?>">

                <div class="col-md-6">
                    <label class="form-label fw-bold">Nro. Proceso</label>
                    <input type="text" name="nro_proceso" id="primerCampo" class="form-control" value="<?= e($proceso_encontrado['nro_proceso'] ?? '') ?>" required autofocus>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Fecha Radicado</label>
                    <input type="date" name="fecha_admision" class="form-control" value="<?= e($proceso_encontrado['fecha_admision'] ?? '') ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Clase de Entrada</label>
                    <select name="entrada" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <?php
                        $op_ent = ['POR REPARTO','REPARTO AUTO', 'REPARTO SENTENCIAS', 'CONFLITO COMPETENCIA', 'DESCONGESTION', 'REINGRESO', 'INGRESO PARA RENOVAR ACTUACION', 'QUEJA'];
                        $val_ent = $proceso_encontrado['entrada'] ?? '';
                        foreach ($op_ent as $te) {
                            $sel = (trim($val_ent) === $te) ? 'selected' : '';
                            echo "<option value=\"$te\" $sel>$te</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Demanda</label>
                    <select name="demanda" class="form-select" required>
                        <?php
                        $op_dem = ['CIVIL','CIVIL 2DA INSTANCIA','TUTELA', 'INCIDENTE DESACATO', 'IMPUGNACION', 'OTROS ASUNTOS', 'CONSULTAS'];
                        $val_dem = $proceso_encontrado['demanda'] ?? '';
                        foreach ($op_dem as $od) {
                            $sel = (trim($val_dem) === $od) ? 'selected' : '';
                            echo "<option value=\"$od\" $sel>$od</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Tipo de Proceso</label>
                    <input type="text" name="tipo_proceso" class="form-control" value="<?= e($proceso_encontrado['tipo_proceso'] ?? '') ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Demandante</label>
                    <input type="text" name="demandante" class="form-control" value="<?= e($proceso_encontrado['demandante'] ?? '') ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Demandado</label>
                    <input type="text" name="demandado" class="form-control" value="<?= e($proceso_encontrado['demandado'] ?? '') ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Sustanciador</label>
                    <select name="sustanciador" class="form-select">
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

                <div class="col-md-6">
                    <label class="form-label fw-bold">Instancia</label>
                    <select name="instancia" class="form-select">
                        <?php $v_ins = $proceso_encontrado['instancia'] ?? ''; ?>
                        <option value="Primera Instancia" <?= $v_ins==='Primera Instancia'?'selected':'' ?>>PRIMERA INSTANCIA</option>
                        <option value="Segunda Instancia" <?= $v_ins==='Segunda Instancia'?'selected':'' ?>>SEGUNDA INSTANCIA</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Estado</label>
                    <select name="estado" class="form-select">
                        <?php $v_est = $proceso_encontrado['estado'] ?? ''; ?>
                        <option value="Vigente" <?= $v_est==='Vigente'?'selected':'' ?>>VIGENTE</option>
                        <option value="Terminado" <?= $v_est==='Terminado'?'selected':'' ?>>TERMINADO</option>
                    </select>
                </div>

                <div class="col-12 mt-4 text-center">
                    <button type="submit" id="btnGuardar" name="accion" value="modificar" class="btn btn-success px-5">
                        <i class="bi bi-save"></i> GUARDAR CAMBIOS
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// 1. Poner el foco en el Número de Proceso al cargar la página
window.onload = function() {
    document.getElementById('primerCampo').focus();
};

// 2. Navegación con ENTER
const formulario = document.getElementById('formEditar');
// Obtenemos todos los elementos que pueden recibir foco (inputs y selects)
const elementos = Array.from(formulario.querySelectorAll('input:not([type="hidden"]), select, button[type="submit"]'));

formulario.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        // Si el elemento actual es un botón de submit, dejamos que envíe el formulario
        if (e.target.type === 'submit') return;

        // Evitamos que el Enter envíe el formulario antes de tiempo
        e.preventDefault();
        
        const indiceActual = elementos.indexOf(e.target);
        if (indiceActual > -1 && indiceActual < elementos.length - 1) {
            // Saltamos al siguiente elemento
            elementos[indiceActual + 1].focus();
        }
    }
});
</script>

</body>
</html>