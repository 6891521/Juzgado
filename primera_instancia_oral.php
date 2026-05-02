<?php
session_start();

$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "juzgado"; 

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("La conexión a la base de datos ha fallado: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// Mapeo de procesos
$mapeo_procesos = [
    'DECLARATIVOS VERBAL PERTENENCIA' => 'Declarativos Verbal Pertenencia',
    'DECLARATIVOS VERBAL SERVIDUMBRES' => 'Declarativos Verbal Servidumbres',
    'DECLARATIVOS - VERBAL-IMPUGNACION DE ACTAS DE ASAMBLEA, JUNTAS DIRECTIVAS O DE SOCIOS' => 'Declaratorios - Verbal-Impugnación De Actas De Asamblea, Juntas Directivas O De Socios',
    'DECLARATIVOS VERBAL DECLARACION DE BIENES VACANTES O MOSTRENCOS' => 'Declarativos verbal declaración de bienes vacantes o mostrencos',
    'DECLARATIVOS ESPECIALES DIVISORIO' => 'Declaratorios especiales divisorio',
    'DECLARATIVOS ESPECIALES EXPROPIACION' => 'Declaratorios especiales expropiación',
    'DECLARATIVOS ESPECIALES DESLINDE Y AMOJONAMIENTO' => 'Declaratorios especiales deslinde y amojonamiento',
    'EJECUTIVO SINGULAR' => 'Ejecutivo Singular',
    'EJECUTIVOS CON GARANTIA REAL' => 'Ejecutivos con garantía real',
    'RESPONSABILIDAD MEDICA' => 'Responsabilidad Medica',
    'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL' => 'Responsabilidad Civil Extracontractual',
    'RESPONSABILIDAD CIVIL CONTRACTUAL' => 'Responsabilidad Civil contractual',
    'RESOLUCION DE CONTRATO' => 'Resolución de Contrato',
    'INSOLVENCIA DE LA PERSONA NATURAL' => 'Insolvencia De La Persona Natural',
    'INSOLVENCIA DE SOCIEDADES' => 'Insolvencia De Sociedades',
    'PROCESOS DE LIQUIDACION - LIQUIDACION DE SOCIEDADES' => 'Procesos De Liquidación - Liquidación De Sociedades',
    'PROCESOS DE LIQUIDACION - DISOLUCION, NULIDAD Y LIQUIDACION DE SOCIEDADES' => 'Procesos De Liquidación - Disolución, Nulidad Y Liquidación De Sociedades',
    'PROCESOS DE LIQUIDACION - OTROS' => 'Procesos De Liquidación - Otros',
    'PROCESOS DE JURISDICCION VOLUNTARIA' => 'Procesos De Jurisdicción Voluntaria',
    'COMPETENCIA DESLEAL' => 'Competencia Desleal',
    'PROCESOS DE PROTECCION DE DERECHO AL CONSUMIDOR' => 'Procesos De Protección De Derecho Al Consumidor',
    'DECLARATORIA DE AUSENCIA POR DESAPARICION FORZADA' => 'Declaratoria De Ausencia Por Desaparición Forzada',
    'CONCILIACION EXTRAJUDICIAL' => 'Conciliación Extrajudicial',
    'OTROS PROCESOS' => 'Otros Procesos'
];

// Mapeo de actuaciones de salida a las columnas del reporte
$mapeo_salidas = [
    'RECHAZADO POR COMPETENCIA' => 'salida_remitidos',
    'RECHAZADO POR CADUCIDAD' => 'salida_rechazados',
    'RECHAZADO POR NO SUBSANAR' => 'salida_rechazados',
    'RETIRO DEMANDA' => 'salida_rechazados',
    'TERMINADO POR PAGO SIN SENTENCIA' => 'salida_autos_pago',
    'TRANZADO' => 'salida_autos_transaccion',
    'CONCILIADO' => 'salida_auto_conciliacion',
    'APRUEBA CONCILIACION' => 'salida_auto_aprueba_conciliacion',
    'APRUEBA CONCILIACION EXTRAJUDICIAL' => 'salida_auto_aprueba_conciliacion',
    'DESISTIMIENTO SIN SENTENCIA' => 'salida_desistimiento_ordenado',
    'DESISTIMIENTO TACITO SIN SENTENCIA' => 'salida_desistimiento_tacito',
    'SENTENCIA' => 'salida_sentencia',
    'RESUELVE OBJECION - SENTENCIA' => 'salida_sentencia',
    'SEGUIR ADELANTE LA EJECUCION' => 'salida_auto_seguir_adelante_ejecucion',
    'CAMBIO DE RADICADOR' => 'salida_cambio_radicacion',
    'PERDIDA DE COMPETENCIA' => 'salida_perdida_competencia',
    'IMPRUEBA CONCILIACION EXTRAJUDICIAL' => 'salida_otras_no_efectivas',
    'OTRAS SALIDAS NO EFECTIVAS' => 'salida_otras_no_efectivas',
    'NIEGA MANDAMIENTO DE PAGO' => 'salida_otras_terminaciones',
    'OTRAS TERMINACIONES EFECTIVAS (NIEGA MANDAMIENTO DE PAGO)' => 'salida_otras_terminaciones',
    'ACUMULADOS' => 'salida_acumulados',
    'PROCESOS ACUMILADOS' => 'salida_acumulados',
    'PROCESOS SIN TRAMITE DURANTE' => 'salida_sin_tramite',
];

// Mapeo de actuaciones de entrada a las columnas del reporte
$mapeo_entradas_adicionales = [
    'DESCONGESTION' => 'descongestion',
    'REINGRESO' => 'reingreso',
    'INGRESO CAMBIO DE RADICACION' => 'ingreso_cambio_radicacion',
    'INGRESO PERDIDA DE COMPETENCIA' => 'ingreso_perdida_competencia',
    'INGRESO PARA RENOVAR ACTUACION' => 'ingreso_renovar_actuacion',
    'RECIBIDO DESPACHOS SIMILARES' => 'recibido_despachos_similares',
];

$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$reporte_data = [];
$mostrar_reporte_completo = false;
$mensaje_alerta = "Por favor, ingrese los saldos iniciales en el formulario anterior o haga clic en 'Buscar' después de seleccionar las fechas.";

// Inicializar la estructura del reporte con valores por defecto
$campos_reporte = [
    'inventario_con_tramite', 'inventario_sin_tramite', 'por_reparto', 'descongestion', 'reingreso',
    'ingreso_cambio_radicacion', 'ingreso_perdida_competencia', 'ingreso_renovar_actuacion', 'recibido_despachos_similares',
    'salida_remitidos', 'salida_rechazados', 'salida_autos_pago', 'salida_autos_transaccion', 'salida_auto_conciliacion',
    'salida_auto_aprueba_conciliacion', 'salida_desistimiento_tacito', 'salida_desistimiento_ordenado', 'salida_sentencia',
    'salida_auto_seguir_adelante_ejecucion', 'salida_cambio_radicacion', 'salida_perdida_competencia', 'salida_otras_no_efectivas',
    'salida_otras_terminaciones', 'salida_acumulados', 'salida_sin_tramite', 'saldo_final_con_tramite', 'saldo_final_sin_tramite'
];

foreach ($mapeo_procesos as $key => $display) {
    $reporte_data[$key] = array_fill_keys($campos_reporte, 0);
}

// Cargar saldos iniciales desde la sesión
if (isset($_SESSION['saldos_iniciales'])) {
    foreach ($_SESSION['saldos_iniciales'] as $key => $valores) {
        if (isset($reporte_data[$key])) {
            $reporte_data[$key]['inventario_con_tramite'] = (int)($valores['con_tramite'] ?? 0);
            $reporte_data[$key]['inventario_sin_tramite'] = (int)($valores['sin_tramite'] ?? 0);
        }
    }
    $mensaje_alerta = "Datos de inventario inicial cargados correctamente. Ahora puede seleccionar un rango de fechas para generar el reporte.";
    $mostrar_reporte_completo = true;
}

if (isset($_POST['buscar']) && isset($_SESSION['saldos_iniciales'])) {
    $mostrar_reporte_completo = true;
    $mensaje_alerta = "Reporte generado para el período seleccionado.";

    // Consulta de entradas desde la tabla radicador
    $sql_entradas = "SELECT tipo_proceso, COUNT(*) as total FROM radicador WHERE demanda = 'CIVIL' AND tipo_proceso IS NOT NULL AND (fecha_admision BETWEEN ? AND ?) GROUP BY tipo_proceso";
    
    $stmt_entradas = $conn->prepare($sql_entradas);
    if ($stmt_entradas) {
        $stmt_entradas->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt_entradas->execute();
        $result_entradas = $stmt_entradas->get_result();
        while ($row = $result_entradas->fetch_assoc()) {
            $tipo_proceso_db = strtoupper($row['tipo_proceso']);
            if (isset($reporte_data[$tipo_proceso_db])) {
                $reporte_data[$tipo_proceso_db]['por_reparto'] += (int)($row['total'] ?? 0);
            }
        }
        $stmt_entradas->close();
    }

    // Consulta para obtener salidas agrupadas por tipo de proceso y actuacion
    $sql_salidas = "SELECT tipo_proceso, actuacion, COUNT(*) as total FROM registro_autos WHERE demanda = 'CIVIL' AND tipo_proceso IS NOT NULL AND (fecha_auto BETWEEN ? AND ?) GROUP BY tipo_proceso, actuacion";
    $stmt_salidas = $conn->prepare($sql_salidas);
    if ($stmt_salidas) {
        $stmt_salidas->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt_salidas->execute();
        $result_salidas = $stmt_salidas->get_result();
        while ($row = $result_salidas->fetch_assoc()) {
            $tipo_proceso_db = strtoupper($row['tipo_proceso']);
            if (isset($reporte_data[$tipo_proceso_db])) {
                $actuacion_upper = strtoupper($row['actuacion']);
                if (isset($mapeo_salidas[$actuacion_upper])) {
                    $columna_salida = $mapeo_salidas[$actuacion_upper];
                    $reporte_data[$tipo_proceso_db][$columna_salida] += (int)($row['total'] ?? 0);
                }
            }
        }
        $stmt_salidas->close();
    }
    
    // Calcular saldos finales después de la búsqueda
    foreach ($reporte_data as $key => $data) {
        $total_entradas = ($data['por_reparto'] ?? 0) + ($data['descongestion'] ?? 0) + ($data['reingreso'] ?? 0) + ($data['ingreso_cambio_radicacion'] ?? 0) + ($data['ingreso_perdida_competencia'] ?? 0) + ($data['ingreso_renovar_actuacion'] ?? 0) + ($data['recibido_despachos_similares'] ?? 0);
        $total_salidas = ($data['salida_remitidos'] ?? 0) + ($data['salida_rechazados'] ?? 0) + ($data['salida_autos_pago'] ?? 0) + ($data['salida_autos_transaccion'] ?? 0) + ($data['salida_auto_conciliacion'] ?? 0) + ($data['salida_auto_aprueba_conciliacion'] ?? 0) + ($data['salida_desistimiento_tacito'] ?? 0) + ($data['salida_desistimiento_ordenado'] ?? 0) + ($data['salida_sentencia'] ?? 0) + ($data['salida_auto_seguir_adelante_ejecucion'] ?? 0) + ($data['salida_cambio_radicacion'] ?? 0) + ($data['salida_perdida_competencia'] ?? 0) + ($data['salida_otras_no_efectivas'] ?? 0) + ($data['salida_otras_terminaciones'] ?? 0) + ($data['salida_acumulados'] ?? 0) + ($data['salida_sin_tramite'] ?? 0);

        $reporte_data[$key]['saldo_final_con_tramite'] = ($data['inventario_con_tramite'] ?? 0) + $total_entradas - $total_salidas;
        $reporte_data[$key]['saldo_final_sin_tramite'] = ($data['inventario_sin_tramite'] ?? 0);
    }
} else if (isset($_POST['limpiar'])) {
    $fecha_inicio = '';
    $fecha_fin = '';
    session_unset();
    session_destroy();
    $mensaje_alerta = "Saldos iniciales y reporte limpiados. Por favor, ingrese los saldos iniciales en el formulario anterior.";
    $mostrar_reporte_completo = false;
}

// Calcular totales globales, asegurando que el array esté inicializado
$totales_globales = array_fill_keys($campos_reporte, 0);
if ($mostrar_reporte_completo) {
    foreach ($reporte_data as $data) {
        foreach ($data as $columna => $valor) {
            if (isset($totales_globales[$columna]) && is_numeric($valor)) {
                $totales_globales[$columna] += $valor;
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Primera Instancia Civil Oral</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
        .container-fluid { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: center; font-size: 12px; }
        thead { background-color: #1e3a8a; color: white; }
        th {
            max-width: 120px;
            word-wrap: break-word;
        }
        .total-row {
            font-weight: bold; 
            background-color: #f0f0f0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <h2 class="text-center">Reporte de Procesos (Primera Instancia Oral)</h2>
        <hr>
        
        <form action="reporte_primera_instancia_oral.php" method="POST">
            <div class="form-row align-items-center mb-3">
                <div class="col-md-3">
                    <label for="fecha_inicio" class="col-form-label">Fecha Inicial:</label>
                    <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" value="<?php echo htmlspecialchars($fecha_inicio); ?>" required>
                </div>
                <div class="col-md-3">
                    <label for="fecha_fin" class="col-form-label">Fecha Final:</label>
                    <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" value="<?php echo htmlspecialchars($fecha_fin); ?>" required>
                </div>
                <div class="col-md-6 text-right mt-4">
                    <button type="submit" class="btn btn-primary" name="buscar">Buscar</button>
                    <button type="submit" class="btn btn-info" name="limpiar">Limpiar</button>
                    <button type="button" class="btn btn-success" onclick="exportarExcel()">Exportar a Excel</button>
                    <a href="index.php" class="btn btn-warning">Volver</a>
                </div>
            </div>
        </form>

        <div class="alert alert-info text-center" role="alert">
            <?php echo $mensaje_alerta; ?>
        </div>

        <?php if (!empty($reporte_data) && $mostrar_reporte_completo): ?>
        <hr>
        <div class="table-responsive">
            <table class="table table-bordered" id="reporteTabla">
                <thead>
                    <tr>
                        <th rowspan="2">Tipos de Procesos</th>
                        <th colspan="2">Inventario de procesos sin sentencia o decisión que ponga fin a la instancia</th>
                        <th colspan="7">Entradas</th>
                        <th colspan="14">Salidas</th>
                        <th colspan="2">Inventario Final</th>
                    </tr>
                    <tr>
                        <th>Inventario al iniciar el período - Con trámite</th>
                        <th>Inventario al iniciar el período - Sin trámite</th>
                        <th>Por Reparto</th>
                        <th>Descongestion</th>
                        <th>Reingreso</th>
                        <th>Ingreso Cambio de Radicación</th>
                        <th>Ingreso Pérdida de Competencia</th>
                        <th>Ingreso para renovar actuación</th>
                        <th>Recibido Despachos Similares</th>
                        <th>Salida - Remitidos</th>
                        <th>Salida - Rechazados</th>
                        <th>Salida - Autos de Pago</th>
                        <th>Salida - Autos de Transacción</th>
                        <th>Salida - Auto de Conciliación</th>
                        <th>Salida - Auto Aprueba Conciliación</th>
                        <th>Salida - Desistimiento Tácito</th>
                        <th>Salida - Desistimiento Ordenado</th>
                        <th>Salida - Sentencia</th>
                        <th>Salida - Auto Seguir Adelante la Ejecución</th>
                        <th>Salida - Cambio de Radicación</th>
                        <th>Salida - Pérdida de Competencia</th>
                        <th>Salida - Otras No Efectivas</th>
                        <th>Salida - Otras Terminaciones</th>
                        <th>Salida - Acumulados</th>
                        <th>Salida - Sin Trámite</th>
                        <th>Con Trámite</th>
                        <th>Sin Trámite</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mapeo_procesos as $key => $display): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($display); ?></td>
                        <td><?php echo $reporte_data[$key]['inventario_con_tramite'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['inventario_sin_tramite'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['por_reparto'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['descongestion'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['reingreso'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['ingreso_cambio_radicacion'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['ingreso_perdida_competencia'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['ingreso_renovar_actuacion'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['recibido_despachos_similares'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_remitidos'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_rechazados'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_autos_pago'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_autos_transaccion'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_auto_conciliacion'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_auto_aprueba_conciliacion'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_desistimiento_tacito'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_desistimiento_ordenado'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_sentencia'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_auto_seguir_adelante_ejecucion'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_cambio_radicacion'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_perdida_competencia'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_otras_no_efectivas'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_otras_terminaciones'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_acumulados'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['salida_sin_tramite'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['saldo_final_con_tramite'] ?? 0; ?></td>
                        <td><?php echo $reporte_data[$key]['saldo_final_sin_tramite'] ?? 0; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td>TOTALES</td>
                        <td><?php echo $totales_globales['inventario_con_tramite'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['inventario_sin_tramite'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['por_reparto'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['descongestion'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['reingreso'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['ingreso_cambio_radicacion'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['ingreso_perdida_competencia'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['ingreso_renovar_actuacion'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['recibido_despachos_similares'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_remitidos'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_rechazados'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_autos_pago'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_autos_transaccion'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_auto_conciliacion'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_auto_aprueba_conciliacion'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_desistimiento_tacito'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_desistimiento_ordenado'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_sentencia'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_auto_seguir_adelante_ejecucion'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_cambio_radicacion'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_perdida_competencia'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_otras_no_efectivas'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_otras_terminaciones'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_acumulados'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['salida_sin_tramite'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['saldo_final_con_tramite'] ?? 0; ?></td>
                        <td><?php echo $totales_globales['saldo_final_sin_tramite'] ?? 0; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
    <script>
    function exportarExcel() {
        const tabla = document.getElementById('reporteTabla');
        const ws = XLSX.utils.table_to_sheet(tabla);
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Reporte");
        XLSX.writeFile(wb, "Reporte_Primera_Instancia_Oral.xlsx");
    }
    </script>
</body>
</html>