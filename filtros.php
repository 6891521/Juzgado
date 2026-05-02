<?php
include("conexion.php"); // Tu archivo de conexión a la base de datos

// Habilitar la visualización de errores solo para depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$actuaciones_disponibles = [];
$tipos_proceso_disponibles = [];

// *** CAMBIO CLAVE AQUÍ: De 'radicador_autos' a 'registro_autos' ***
// Obtener actuaciones únicas de la tabla registro_autos
$query_actuaciones = "SELECT DISTINCT actuacion FROM registro_autos WHERE actuacion IS NOT NULL AND actuacion != '' ORDER BY actuacion ASC";
$resultado_actuaciones = $conexion->query($query_actuaciones);
$actuaciones_para_mostrar = [];
if ($resultado_actuaciones) {
    while ($fila = $resultado_actuaciones->fetch_assoc()) {
        $actuacion_normalizada = trim($fila['actuacion']); 
        $actuaciones_para_mostrar[] = $actuacion_normalizada;
    }
    $actuaciones_disponibles = array_unique($actuaciones_para_mostrar);
    sort($actuaciones_disponibles);
} else {
    error_log("Error al obtener actuaciones de registro_autos: " . $conexion->error);
}

// *** CAMBIO CLAVE AQUÍ: De 'radicador_autos' a 'registro_autos' ***
// Obtener tipos_proceso únicos de la tabla registro_autos
$query_tipos_proceso = "SELECT DISTINCT tipo_proceso FROM registro_autos WHERE tipo_proceso IS NOT NULL AND tipo_proceso != '' ORDER BY tipo_proceso ASC";
$resultado_tipos_proceso = $conexion->query($query_tipos_proceso);
$tipos_proceso_para_mostrar = [];
if ($resultado_tipos_proceso) {
    while ($fila = $resultado_tipos_proceso->fetch_assoc()) {
        $tipo_normalizado = trim($fila['tipo_proceso']);
        $tipos_proceso_para_mostrar[] = $tipo_normalizado;
    }
    $tipos_proceso_disponibles = array_unique($tipos_proceso_para_mostrar);
    sort($tipos_proceso_disponibles);
} else {
    error_log("Error al obtener tipos de proceso de registro_autos: " . $conexion->error);
}

$conexion->close(); // Cierra la conexión después de obtener los datos para los selects
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Filtros Judiciales</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .encabezado {
            background-color: #198754;
            color: white;
            padding: 10px 20px;
        }
        .encabezado h5 {
            margin: 0;
            text-align: center;
        }
        label {
            font-weight: 500;
        }
        /* Estilo para el select multiple */
        select[multiple] {
            min-height: 100px; /* Ajusta la altura según sea necesario para mostrar varias opciones */
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="encabezado rounded mb-3">
        <div class="row align-items-center">
            <div class="col-auto">
                <img src="img/Logo_Ramajud.png" alt="Logo" style="max-height: 60px;">
            </div>
            <div class="col text-center">
                <h5>FILTRO DE CONSULTAS JUDICIALES</h5>
            </div>
        </div>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <form method="POST" action="proceso_filtro.php" class="row g-3" id="form_filtros">
                
                <div class="col-md-3">
                    <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control" value="<?php echo date('Y-m-01'); ?>" required>
                </div>

                <div class="col-md-3">
                    <label for="fecha_fin" class="form-label">Fecha Fin</label>
                    <input type="date" name="fecha_fin" id="fecha_fin" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="col-md-3">
                    <label for="nro_proceso" class="form-label">Nro. Proceso</label>
                    <input type="text" name="nro_proceso" id="nro_proceso" class="form-control">
                </div>

                <div class="col-md-3">
                    <label for="demanda" class="form-label">Demanda</label>
                    <input type="text" name="demanda" id="demanda" class="form-control" value="CIVIL" readonly>
                </div>

                <div class="col-md-3">
                    <label for="tipo_proceso" class="form-label">Tipo de Proceso</label>
                    <select name="tipo_proceso[]" id="tipo_proceso" class="form-select" multiple>
                        <option value="TODAS">TODAS</option>
                        <?php foreach ($tipos_proceso_disponibles as $tipo): ?>
                            <option value="<?php echo htmlspecialchars($tipo); ?>"><?php echo htmlspecialchars($tipo); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Para seleccionar múltiples, mantenga Ctrl (Windows/Linux) o Command (Mac) presionado.</small>
                </div>    
              

                <div class="col-md-8">
                    <label for="actuacion" class="form-label">Actuación</label>
                    <select name="actuacion[]" id="actuacion" class="form-select" multiple>
                        <option value="TODAS">TODAS</option>
                        <?php foreach ($actuaciones_disponibles as $actuacion_val): ?>
                            <option value="<?php echo htmlspecialchars($actuacion_val); ?>"><?php echo htmlspecialchars($actuacion_val); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Para seleccionar múltiples, mantenga Ctrl (Windows/Linux) o Command (Mac) presionado.</small>
                </div>

               
                <div class="col-12 d-flex justify-content-between mt-3">
                    <a href="index.php" class="btn btn-outline-dark">Volver al Menú Principal</a>
                    <div>
                        <button type="reset" class="btn btn-outline-secondary me-2">Limpiar</button>
                        <button type="submit" class="btn btn-success">Buscar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    // Foco inicial en Fecha Inicio
    const fechaInicioInput = document.getElementById("fecha_inicio");
    if (fechaInicioInput) {
        fechaInicioInput.focus();
    }

    // Navegación con Enter
    const form = document.getElementById("form_filtros");
    const campos = Array.from(form.querySelectorAll("input, select"));
    
    campos.forEach((campo, i) => {
        campo.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                let siguienteIndex = i + 1;
                // Busca el siguiente campo interactivo para el foco
                while (siguienteIndex < campos.length) {
                    const siguienteCampo = campos[siguienteIndex];
                    if (siguienteCampo && !siguienteCampo.readOnly && !siguienteCampo.disabled && siguienteCampo.type !== 'hidden') {
                        siguienteCampo.focus();
                        // Si el siguiente campo es un select multiple, intentamos seleccionar la primera opción si no hay nada seleccionado
                        if (siguienteCampo.tagName === 'SELECT' && siguienteCampo.multiple && siguienteCampo.selectedOptions.length === 0) {
                             if (siguienteCampo.options.length > 0) {
                                // Deseleccionar todas las opciones primero
                                for (let opt of siguienteCampo.options) {
                                    opt.selected = false;
                                }
                                // Seleccionar "TODAS" si existe, de lo contrario la primera opción
                                const todasOption = Array.from(siguienteCampo.options).find(opt => opt.value === 'TODAS');
                                if (todasOption) {
                                    todasOption.selected = true;
                                } else {
                                    siguienteCampo.options[0].selected = true;
                                }
                            }
                        }
                        return; // Termina la función después de encontrar y enfocar el siguiente campo
                    }
                    siguienteIndex++;
                }
                // Si no hay más campos para enfocar, se puede enviar el formulario automáticamente o no.
                // form.submit(); // Descomentar si quieres que se envíe al llegar al final
            }
        });
    });
});
</script>

</body>
</html>