<?php
// editar_incidentes.php
include("conexion.php"); // Asegura la conexión a la DB

// Activar reporte de errores
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Obtener el ID del parámetro GET
$id_incidente = $_GET['id_incidentes'] ?? null;

// Validar el ID
if (!$id_incidente || !is_numeric($id_incidente)) {
    echo "⚠️ ID inválido o no proporcionado. Asegúrate de que la URL contenga ?id_incidentes=UN_NUMERO_VALIDO.";
    exit;
}

// Convertir el ID a entero para seguridad
$id_incidente = (int)$id_incidente;

// Obtener registro actual de la tabla 'incidentes'
$consulta = $conexion->prepare("SELECT * FROM incidentes WHERE id_incidentes = ?");
if ($consulta === false) {
    echo "❌ Error al preparar la consulta SELECT: " . $conexion->error;
    exit;
}

$consulta->bind_param("i", $id_incidente); 
$consulta->execute();
$resultado = $consulta->get_result();
$datos = $resultado->fetch_assoc();
$consulta->close(); // Cerrar el statement SELECT

if (!$datos) {
    echo "⚠️ Registro no encontrado para el ID: " . htmlspecialchars($id_incidente);
    exit;
}

// Nota: El formulario AHORA apunta a actualizar_incidentes.php
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Incidentes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center bg-success text-white p-3 rounded mb-4">
        <h5 class="m-0">✏️ Editar Proceso Nº <?= htmlspecialchars($datos['nro_proceso'] ?? '') ?></h5>
        <a href="tabla_incidentes.php" class="btn btn-light btn-sm">
            <i class="bi bi-arrow-left-circle"></i> Volver
        </a>
    </div>

    <!-- 💥 CORRECCIÓN CRÍTICA: La acción del formulario DEBE apuntar a actualizar_incidentes.php -->
    <form action="actualizar_incidentes.php" method="post" id="formulario" class="card p-4 shadow">
        <!-- El ID que se enviará al script de actualización -->
        <input type="hidden" name="id_incidentes" value="<?= htmlspecialchars($datos['id_incidentes'] ?? '') ?>">

        <div class="row g-3">
            <?php
            $campos = [
                'nro_proceso' => 'N° Proceso',
                'demanda' => 'Demanda',
                'tipo_proceso' => 'Tipo de Proceso',
                'demandante' => 'Demandante',
                'demandado' => 'Demandado',
                'fecha_admision' => 'Fecha de Admisión',
                'fecha_decision' => 'Fecha de Decisión',
                'decision' => 'Decisión',
                'cont_admision' => 'Cont. Admisión',
                'cont_decision' => 'Cont. Decisión',
                'elaboro' => 'Elaboro',
                'Estado' => 'Estado'
            ];

            $opciones_decision = ['SANCIONA', 'ARCHIVA', 'OTRAS SALIDAS NO EFECTIVAS'];

            foreach ($campos as $campo => $etiqueta):
            ?>
                <div class="col-md-6">
                    <label class="form-label"><?= $etiqueta ?>:</label>
                    <?php if ($campo === 'decision'): ?>
                        <select name="decision" id="decision" class="form-select form-select-sm"> <option value="">Seleccione...</option>
                            <?php foreach ($opciones_decision as $op): ?>
                                <option value="<?= $op ?>" <?= ($datos['decision'] ?? '') === $op ? 'selected' : '' ?>><?= $op ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <?php
                        $inputValue = htmlspecialchars($datos[$campo] ?? '');
                        // Si es un campo de fecha y el valor es '0000-00-00', se convierte a cadena vacía
                        if ((str_contains($campo, 'fecha')) && $inputValue === '0000-00-00') {
                            $inputValue = '';
                        }
                        ?>
                        <input
                            type="<?= (str_contains($campo, 'fecha') || str_contains($campo, 'cont')) ? (str_contains($campo, 'fecha') ? 'date' : 'number') : 'text' ?>"
                            name="<?= $campo ?>"
                            id="<?= $campo ?>"
                            class="form-control form-control-sm"
                            value="<?= $inputValue ?>" <?= ($campo === 'nro_proceso' || $campo === 'demanda') ? 'required' : '' ?>
                        >
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-save"></i> Guardar Cambios
            </button>
            <a href="tabla_incidentes.php" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle"></i> Cancelar
            </a>
        </div>
    </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    // Si la fecha_decision tiene un valor, enfoca ahí, si no, nro_proceso
    const fechaDecisionInput = document.getElementById("fecha_decision");
    if (fechaDecisionInput && fechaDecisionInput.value) {
        fechaDecisionInput.focus();
    } else {
        const nroProcesoInput = document.getElementById("nro_proceso");
        if (nroProcesoInput) {
            nroProcesoInput.focus();
        }
    }

    const campos = Array.from(document.querySelectorAll("#formulario input, #formulario select"));
    campos.forEach((campo, i) => {
        campo.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                // Encuentra el siguiente campo visible y no deshabilitado
                let siguiente = null;
                for (let j = i + 1; j < campos.length; j++) {
                    if (campos[j].offsetParent !== null && !campos[j].disabled) { // offsetParent !== null checks if element is visible
                        siguiente = campos[j];
                        break;
                    }
                }
                if (siguiente) siguiente.focus();
            }
        });
    });
});
</script>

</body>
</html>
