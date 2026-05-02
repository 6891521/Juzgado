<?php
include("conexion.php"); // Tu archivo de conexión a la base de datos

// ini_set('display_errors', 1); // Descomentar para depuración
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

if ($_SERVER["REQUEST_METHOD"] == "GET") { 
    // *** CAMBIO CLAVE AQUÍ: De 'radicador_autos' a 'registro_autos' y 'fecha_admision' a 'fecha_auto' ***
    $tabla_origen = "registro_autos"; 
    $columna_fecha = 'fecha_auto'; 

    // 1. Recoger y sanitizar los parámetros del URL (GET para exportación)
    $fecha_inicio = $_GET['fecha_inicio'] ?? '';
    $fecha_fin = $_GET['fecha_fin'] ?? '';
    $nro_proceso = trim($_GET['nro_proceso'] ?? '');
    $demanda = trim($_GET['demanda'] ?? '');
    $tipo_proceso = $_GET['tipo_proceso'] ?? []; // Ahora es un array si se seleccionó más de uno
    $demandante = trim($_GET['demandante'] ?? '');
    $demandado = trim($_GET['demandado'] ?? '');
    $actuacion = $_GET['actuacion'] ?? []; // Ahora es un array si se seleccionó más de uno
    $instancia = trim($_GET['instancia'] ?? '');

    if (empty($fecha_inicio) || empty($fecha_fin)) {
        die("Parámetros de filtro de fecha incompletos para la exportación.");
    }

    // Normalizar 'TODAS' para tipo_proceso
    // IMPORTANTE: Cuando es un solo valor "TODAS" viene como string, si son multiples o ninguna, viene como array.
    if (is_string($tipo_proceso) && $tipo_proceso === 'TODAS') {
        $tipo_proceso_para_filtro = 'TODAS';
    } elseif (is_array($tipo_proceso) && (in_array('TODAS', $tipo_proceso) || empty($tipo_proceso))) {
        $tipo_proceso_para_filtro = 'TODAS';
    } else {
        $tipo_proceso_para_filtro = $tipo_proceso;
    }

    // Normalizar 'TODAS' para actuacion
    if (is_string($actuacion) && $actuacion === 'TODAS') {
        $actuacion_para_filtro = 'TODAS';
    } elseif (is_array($actuacion) && (in_array('TODAS', $actuacion) || empty($actuacion))) {
        $actuacion_para_filtro = 'TODAS';
    } else {
        $actuacion_para_filtro = $actuacion; 
    }

    // Lista explícita de las columnas que quieres mostrar en el Excel
    $columnas_a_seleccionar = "id_autos, fecha_auto, nro_proceso, demanda, tipo_proceso, demandante, demandado, actuacion, elaborado, estado, contautos";

    $query = "SELECT " . $columnas_a_seleccionar . " FROM " . $conexion->real_escape_string($tabla_origen) . " WHERE 1=1";
    $tipos = "";
    $valores = [];

    if (!empty($fecha_inicio) && !empty($fecha_fin)) {
        $query .= " AND " . $columna_fecha . " BETWEEN ? AND ?";
        $tipos .= "ss";
        $valores[] = $fecha_inicio;
        $valores[] = $fecha_fin;
    }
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
    
    // --- Manejo de filtros ---
    if (!empty($demanda)) { 
        $query .= " AND LOWER(TRIM(demanda)) = LOWER(?)"; 
        $tipos .= "s";
        $valores[] = $demanda;
    }

    // Manejo de TIPO_PROCESO para selección múltiple
    if (is_array($tipo_proceso_para_filtro) && !empty($tipo_proceso_para_filtro) && $tipo_proceso_para_filtro !== 'TODAS') {
        $placeholders = implode(',', array_fill(0, count($tipo_proceso_para_filtro), '?'));
        $query .= " AND LOWER(TRIM(tipo_proceso)) IN (" . $placeholders . ")";
        foreach ($tipo_proceso_para_filtro as $tp) {
            $tipos .= "s";
            $valores[] = trim(strtolower($tp));
        }
    }

    // Manejo de ACTUACION para selección múltiple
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

    $stmt = $conexion->prepare($query);

    if ($stmt === false) {
        die("Error al preparar la consulta para exportación: " . $conexion->error);
    }

    if (!empty($tipos) && !empty($valores)) {
        // Convertir todos los valores a string si no lo son
        $sanitized_valores = array_map(function($v) { return (string)$v; }, $valores);
        $bind_params = array_merge([$tipos], $sanitized_valores);
        call_user_func_array([$stmt, 'bind_param'], ref_values($bind_params));
    }
    $stmt->execute();
    $resultado = $stmt->get_result();

    // 3. Generar el archivo CSV
    $filename = "reporte_registro_autos_" . date('Ymd_His') . ".csv"; 

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // Escribir los encabezados de la tabla basados en las columnas seleccionadas
    if ($resultado->num_rows > 0) {
        $headers_display = explode(', ', $columnas_a_seleccionar); 
        fputcsv($output, array_map('strtoupper', $headers_display)); 

        // Escribir los datos
        while ($fila = $resultado->fetch_assoc()) {
            fputcsv($output, $fila);
        }
    } else {
        fputcsv($output, ['No se encontraron datos para los filtros aplicados.']);
    }

    fclose($output);
    $stmt->close();
    $conexion->close();
    exit;
} else {
    die("Acceso inválido al script de exportación.");
}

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