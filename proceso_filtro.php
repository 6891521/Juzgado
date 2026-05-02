<?php
include("conexion.php"); // Tu archivo de conexión a la base de datos

// Mostrar errores para depuración (¡RECUERDA QUITAR ESTO EN PRODUCCIÓN!)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$resultados = [];
$mensaje = "";
$parametros_url = ""; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // *** CAMBIO CLAVE AQUÍ: De 'radicador_autos' a 'registro_autos' y 'fecha_admision' a 'fecha_auto' ***
    $tabla_origen = "registro_autos"; 
    $columna_fecha = 'fecha_auto';   

    // 1. Recoger y sanitizar los parámetros del formulario
    $fecha_inicio = $_POST['fecha_inicio'] ?? ''; 
    $fecha_fin = $_POST['fecha_fin'] ?? '';     
    $nro_proceso = trim($_POST['nro_proceso'] ?? '');
    $demanda = trim($_POST['demanda'] ?? '');       // Valor fijo "CIVIL"
    $tipo_proceso = $_POST['tipo_proceso'] ?? [];   // ¡Ahora es un array!
    $demandante = trim($_POST['demandante'] ?? '');
    $demandado = trim($_POST['demandado'] ?? '');
    $actuacion = $_POST['actuacion'] ?? [];         // ¡Ahora es un array!
    $instancia = trim($_POST['instancia'] ?? '');   // Valor fijo "PRIMERA INSTANCIA"

    // Normalizar 'TODAS' para tipo_proceso
    // Si 'TODAS' está seleccionado o no se seleccionó nada, se considera "TODAS"
    if (is_array($tipo_proceso) && (in_array('TODAS', $tipo_proceso) || empty($tipo_proceso))) {
        $tipo_proceso_para_filtro = 'TODAS';
    } else {
        $tipo_proceso_para_filtro = $tipo_proceso; // Seguirá siendo un array de los tipos seleccionados
    }

    // Normalizar 'TODAS' para actuacion
    // Si 'TODAS' está seleccionado o no se seleccionó nada, se considera "TODAS"
    if (is_array($actuacion) && (in_array('TODAS', $actuacion) || empty($actuacion))) {
        $actuacion_para_filtro = 'TODAS';
    } else {
        $actuacion_para_filtro = $actuacion; // Seguirá siendo un array de las actuaciones seleccionadas
    }

    // Construir los parámetros para el URL de exportar
    // Si tipo_proceso_para_filtro o actuacion_para_filtro es 'TODAS', pasa el string 'TODAS'.
    // Si es un array, http_build_query lo manejará correctamente.
    $parametros_url = http_build_query([
        'fecha_inicio' => $fecha_inicio,
        'fecha_fin' => $fecha_fin,
        'nro_proceso' => $nro_proceso,
        'demanda' => $demanda,       
        'tipo_proceso' => $tipo_proceso_para_filtro, 
        'demandante' => $demandante,
        'demandado' => $demandado,
        'actuacion' => $actuacion_para_filtro, 
        'instancia' => $instancia    
    ]);

    // 2. Validaciones básicas
    if (empty($fecha_inicio) || empty($fecha_fin)) {
        $mensaje = "Las fechas de inicio y fin son obligatorias.";
    } else {
        // Lista explícita de las columnas que quieres mostrar
        $columnas_a_seleccionar = "id_autos, fecha_auto, nro_proceso, demanda, tipo_proceso, demandante, demandado, actuacion, elaborado, estado, contautos"; // Columnas de registro_autos

        $query = "SELECT " . $columnas_a_seleccionar . " FROM " . $conexion->real_escape_string($tabla_origen) . " WHERE 1=1";
        $tipos = "";
        $valores = [];

        // Filtro por rango de fechas
        if (!empty($fecha_inicio) && !empty($fecha_fin)) {
            $query .= " AND " . $columna_fecha . " BETWEEN ? AND ?";
            $tipos .= "ss";
            $valores[] = $fecha_inicio;
            $valores[] = $fecha_fin;
        }

        // Filtros opcionales (Nro. Proceso, Demandante, Demandado)
        if (!empty($nro_proceso)) {
            $query .= " AND TRIM(nro_proceso) = ?";
            $tipos .= "s";
            $valores[] = $nro_proceso;
        }
        if (!empty($demandante)) {
            $query .= " AND demandante LIKE ?";
            $tipos .= "s";
            $valores[] = "%" . $demandante . "%"; 
        }
        if (!empty($demandado)) {
            $query .= " AND demandado LIKE ?";
            $tipos .= "s";
            $valores[] = "%" . $demandado . "%"; 
        }
        
        // --- Manejo de filtros (Demanda, Tipo Proceso, Actuacion, Instancia) ---
        if (!empty($demanda)) {
            $query .= " AND LOWER(TRIM(demanda)) = LOWER(?)"; 
            $tipos .= "s";
            $valores[] = $demanda;
        }

        // Manejo de TIPO_PROCESO para selección múltiple
        // Solo aplica el filtro si no es 'TODAS' y si es un array no vacío
        if (is_array($tipo_proceso_para_filtro) && !empty($tipo_proceso_para_filtro) && $tipo_proceso_para_filtro !== 'TODAS') {
            $placeholders = implode(',', array_fill(0, count($tipo_proceso_para_filtro), '?'));
            $query .= " AND LOWER(TRIM(tipo_proceso)) IN (" . $placeholders . ")";
            foreach ($tipo_proceso_para_filtro as $tp) {
                $tipos .= "s";
                $valores[] = trim(strtolower($tp));
            }
        }

        // Manejo de ACTUACION para selección múltiple
        // Solo aplica el filtro si no es 'TODAS' y si es un array no vacío
        if (is_array($actuacion_para_filtro) && !empty($actuacion_para_filtro) && $actuacion_para_filtro !== 'TODAS') {
            $placeholders = implode(',', array_fill(0, count($actuacion_para_filtro), '?'));
            $query .= " AND LOWER(TRIM(actuacion)) IN (" . $placeholders . ")";
            foreach ($actuacion_para_filtro as $act) {
                $tipos .= "s";
                $valores[] = trim(strtolower($act));
            }
        }
        
        if (!empty($instancia)) {
            $query .= " AND LOWER(TRIM(instancia)) = LOWER(?)";
            $tipos .= "s";
            $valores[] = $instancia;
        }
        
        $query .= " ORDER BY " . $columna_fecha . " DESC"; 

        // --- DEBUG: Imprimir la consulta y los valores ---
        error_log("Query construida: " . $query);
        error_log("Tipos de bind: " . $tipos);
        error_log("Valores de bind: " . (empty($valores) ? "N/A" : implode(", ", $valores)));
        // --- FIN DEBUG ---

        // 3. Preparar y ejecutar la consulta
        $stmt = $conexion->prepare($query);

        if ($stmt === false) {
            $mensaje = "Error al preparar la consulta: " . $conexion->error;
            error_log("Error prepare statement en proceso_filtro.php: " . $conexion->error . " Query: " . $query);
        } else {
            if (!empty($tipos) && !empty($valores)) { 
                // Convertir todos los valores a string si no lo son (útil para bind_param)
                $sanitized_valores = array_map(function($v) { return (string)$v; }, $valores);
                $bind_params = array_merge([$tipos], $sanitized_valores);
                call_user_func_array([$stmt, 'bind_param'], ref_values($bind_params));
            }
            
            $stmt->execute();
            $resultado = $stmt->get_result();

            if ($resultado->num_rows > 0) {
                while ($fila = $resultado->fetch_assoc()) {
                    $resultados[] = $fila;
                }
            } else {
                $mensaje = "No se encontraron resultados para los filtros seleccionados.";
            }
            $stmt->close();
        }
    } 
} else {
    // Si se accede directamente a proceso_filtro.php sin POST, redirigir a filtros.php
    header("Location: filtros.php");
    exit();
}

$conexion->close();

// Función auxiliar para bind_param (necesaria para pasar un array de referencias)
function ref_values($arr){
    if (strnatcmp(phpversion(),'5.3') >= 0) 
    {
        $refs = array();
        foreach($arr as $key => $value)
            $refs[$key] = &$arr[$key];
        return $refs;
    }
    return $arr;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resultados de Filtros Judiciales</title>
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-size: 0.9em; 
            word-wrap: break-word; 
        }
        th {
            background-color: #f2f2f2;
        }
        .table-responsive {
            max-height: 500px; 
            overflow-y: auto;
        }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid mt-4">
    <div class="encabezado rounded mb-3">
        <div class="row align-items-center">
            <div class="col-auto">
                <img src="img/Logo_Ramajud.png" alt="Logo" style="max-height: 60px;">
            </div>
            <div class="col text-center">
                <h5>RESULTADOS DE CONSULTAS JUDICIALES</h5>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4>Resultados de `registro_autos`</h4> 
                <div>
                    <a href="filtros.php" class="btn btn-secondary me-2">← Volver a Filtros</a>
                    <?php if (!empty($resultados)): ?>
                        <a href="exportar_filtroExcel.php?<?php echo $parametros_url; ?>" class="btn btn-primary">Generar Excel</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-info" role="alert">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($resultados)): ?>
                <div class="alert alert-success" role="alert">
                    Total de Registros Encontrados: <strong><?php echo count($resultados); ?></strong>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-sm">
                        <thead>
                            <tr>
                                <?php
                                $headers_display = explode(', ', $columnas_a_seleccionar);
                                foreach ($headers_display as $columna_nombre) {
                                    echo "<th>" . htmlspecialchars(str_replace('_', ' ', strtoupper($columna_nombre))) . "</th>";
                                }
                                ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resultados as $fila): ?>
                                <tr>
                                    <?php foreach ($fila as $columna => $valor): ?>
                                        <td><?php echo htmlspecialchars($valor); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>