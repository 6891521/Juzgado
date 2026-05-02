<?php
// Configuración de la base de datos
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "juzgado"; 

// Conexión a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("La conexión a la base de datos ha fallado: " . $conn->connect_error);
}

// Mapeo de procesos y salidas (usando la lista correcta)
$mapeo_procesos = [
    'DECLARATIVOS VERBAL PERTENENCIA' => 'DECLARATIVOS VERBAL PERTENENCIA',
    'DECLARATIVOS VERBAL SERVIDUMBRES' => 'DECLARATIVOS VERBAL SERVIDUMBRES',
    'DECLARATIVOS - VERBAL- IMPUGNACIÓN DE ACTAS DE ASAMBLEA, JUNTAS DIRECTIVAS O DE SOCIOS' => 'DECLARATIVOS - VERBAL- IMPUGNACIÓN DE ACTAS DE ASAMBLEA, JUNTAS DIRECTIVAS O DE SOCIOS',
    'DECLARATORIOS VERBAL DECLARACIÓN DE BIENES VACANTES O MOSTRENCOS' => 'DECLARATORIOS VERBAL DECLARACIÓN DE BIENES VACANTES O MOSTRENCOS',
    'DECLARATORIOS ESPECIALES DIVISORIO' => 'DECLARATORIOS ESPECIALES DIVISORIO',
    'DECLARATORIOS ESPECIALES EXPROPIACIÓN' => 'DECLARATORIOS ESPECIALES EXPROPIACIÓN',
    'DECLARATORIOS ESPECIALES DESLINDE Y AMOJONAMIENTO' => 'DECLARATORIOS ESPECIALES DESLINDE Y AMOJONAMIENTO',
    'EJECUTIVOS' => 'EJECUTIVOS',
    'EJECUTIVOS CON GARANTIA REAL' => 'EJECUTIVOS CON GARANTIA REAL',
    'RESPONSABILIDAD MEDICA' => 'RESPONSABILIDAD MEDICA',
    'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL' => 'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL',
    'RESPONSABILIDAD CIVIL CONTRACTUAL' => 'RESPONSABILIDAD CIVIL CONTRACTUAL',
    'RESOLUCIÓN DE CONTRATO' => 'RESOLUCIÓN DE CONTRATO',
    'INSOLVENCIA DE LA PERSONA NATURAL NO COMERCIANTE' => 'INSOLVENCIA DE LA PERSONA NATURAL NO COMERCIANTE',
    'INSOLVENCIA DE SOCIEDADES' => 'INSOLVENCIA DE SOCIEDADES',
    'PROCESOS DE LIQUIDACIÓN - LIQUIDACIÓN DE SOCIEDADES' => 'PROCESOS DE LIQUIDACIÓN - LIQUIDACIÓN DE SOCIEDADES',
    'PROCESOS DE LIQUIDACIÓN - DISOLUCIÓN, NULIDAD Y LIQUIDACIÓN DE SOCIEDADES' => 'PROCESOS DE LIQUIDACIÓN - DISOLUCIÓN, NULIDAD Y LIQUIDACIÓN DE SOCIEDADES',
    'PROCESOS DE LIQUIDACIÓN - OTROS' => 'PROCESOS DE LIQUIDACIÓN - OTROS',
    'PROCESOS DE JURISDICCIÓN VOLUNTARIA' => 'PROCESOS DE JURISDICCIÓN VOLUNTARIA',
    'COMPETENCIA DESLEAL' => 'COMPETENCIA DESLEAL',
    'PROPIEDAD INTELECTUAL' => 'PROPIEDAD INTELECTUAL',
    'PROCESOS DE PROTECCIÓN DE DERECHO AL CONSUMIDOR' => 'PROCESOS DE PROTECCIÓN DE DERECHO AL CONSUMIDOR',
    'DECLARATORIA DE AUSENCIA POR DESAPARICIÓN FORZADA' => 'DECLARATORIA DE AUSENCIA POR DESAPARICIÓN FORZADA',
    'CONCILIACIÓN EXTRAJUDICIAL' => 'CONCILIACIÓN EXTRAJUDICIAL',
    'OTROS PROCESOS' => 'OTROS PROCESOS'
];
$mapeo_salidas = [
    'RECHAZADO POR COMPETENCIA' => 'salida_remitidos',
    'RECHAZADO POR CADUCIDAD' => 'salida_rechazados',
    'RECHAZADO POR NO SUBSANAR' => 'salida_rechazados',
    'RETIRO DEMANDA' => 'salida_rechazados',
    'TERMINADO POR PAGO' => 'salida_autos_pago',
    'AUTOS - TRANSACCIÓN' => 'salida_autos_transaccion',
    'AUTO - CONCILIACIÓN' => 'salida_auto_conciliacion',
    'AUTO APRUEBA CONCILIACIÓN' => 'salida_auto_aprueba_conciliacion',
    'AUTO DESISTIMIENTO TÁCITO' => 'salida_desistimiento_tacito',
    'DESISTIMIENTO ORDENADO' => 'salida_desistimiento_ordenado',
    'SENTENCIA' => 'salida_sentencia',
    'SEGUIR ADELANTE LA EJECUCION' => 'salida_auto_seguir_adelante_ejecucion',
    'SALIDA - CAMBIO DE RADICACIÓN' => 'salida_cambio_radicacion',
    'SALIDA - PÉRDIDA DE COMPETENCIA' => 'salida_perdida_competencia',
    'OTRAS SALIDAS NO EFECTIVAS' => 'salida_otras_no_efectivas',
    'OTRAS SALIDAS TERMINACIONES' => 'salida_otras_terminaciones',
    'ACUMULADOS' => 'salida_acumulados',
    'PROCESOS SIN TRÁMITE DURANTE' => 'salida_sin_tramite',
];

// Lógica para guardar los datos
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'guardar') {
    $fecha_inicio = $_POST['fecha_inicio'] ?? '';
    $fecha_fin = $_POST['fecha_fin'] ?? '';
    $saldos = $_POST['saldos'] ?? [];
    $resultados_totales = [];

    // Paso 1: Obtener los movimientos (entradas y salidas) en el rango de fechas
    $sql_reporte = "SELECT tipo_proceso, actuacion, COUNT(*) as total FROM registro_autos WHERE demanda = 'CIVIL' AND tipo_proceso IS NOT NULL AND (fecha_auto BETWEEN ? AND ?) GROUP BY tipo_proceso, actuacion";
    $stmt_reporte = $conn->prepare($sql_reporte);
    if ($stmt_reporte) {
        $stmt_reporte->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt_reporte->execute();
        $result_reporte = $stmt_reporte->get_result();
        while ($row = $result_reporte->fetch_assoc()) {
            $proceso_db = $row['tipo_proceso'];
            $actuacion_db = $row['actuacion'];
            $total_count = $row['total'];
            $actuacion_upper = strtoupper($actuacion_db);

            // Inicializar el arreglo si no existe
            if (!isset($resultados_totales[$proceso_db])) {
                $resultados_totales[$proceso_db] = [
                    'por_reparto' => 0, 'descongestion' => 0, 'reingreso' => 0, 'ingreso_cambio_radicacion' => 0, 'ingreso_perdida_competencia' => 0, 'ingreso_renovar_actuacion' => 0, 'recibido_despachos_similares' => 0, 'salida_remitidos' => 0, 'salida_rechazados' => 0, 'salida_autos_pago' => 0, 'salida_autos_transaccion' => 0, 'salida_auto_conciliacion' => 0, 'salida_auto_aprueba_conciliacion' => 0, 'salida_desistimiento_tacito' => 0, 'salida_desistimiento_ordenado' => 0, 'salida_sentencia' => 0, 'salida_auto_seguir_adelante_ejecucion' => 0, 'salida_cambio_radicacion' => 0, 'salida_perdida_competencia' => 0, 'salida_otras_no_efectivas' => 0, 'salida_otras_terminaciones' => 0, 'salida_acumulados' => 0, 'salida_sin_tramite' => 0
                ];
            }

            // Lógica de ENTRADAS
            if (strpos($actuacion_upper, 'REPARTO') !== false) {
                $resultados_totales[$proceso_db]['por_reparto'] += $total_count;
            }
            // Lógica de SALIDAS
            $columna_salida = $mapeo_salidas[$actuacion_upper] ?? null;
            if ($columna_salida) {
                $resultados_totales[$proceso_db][$columna_salida] += $total_count;
            }
        }
    }

    if (!empty($saldos)) {
        // SQL para insertar o actualizar en la tabla `reportes_mensuales`
        $sql = "INSERT INTO reportes_mensuales (fecha_inicio, fecha_fin, tipo_proceso, inventario_con_sentencia, inventario_sin_tramite, por_reparto, descongestion, reingreso, ingreso_cambio_radicacion, ingreso_perdida_competencia, ingreso_renovar_actuacion, recibido_despachos_similares, salida_remitidos, salida_rechazados, salida_autos_pago, salida_autos_transaccion, salida_auto_conciliacion, salida_auto_aprueba_conciliacion, salida_desistimiento_tacito, salida_desistimiento_ordenado, salida_sentencia, salida_auto_seguir_adelante_ejecucion, salida_cambio_radicacion, salida_perdida_competencia, salida_otras_no_efectivas, salida_otras_terminaciones, salida_acumulados, salida_sin_tramite, inventario_final) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE inventario_con_sentencia = VALUES(inventario_con_sentencia), inventario_sin_tramite = VALUES(inventario_sin_tramite), por_reparto = VALUES(por_reparto), descongestion = VALUES(descongestion), reingreso = VALUES(reingreso), ingreso_cambio_radicacion = VALUES(ingreso_cambio_radicacion), ingreso_perdida_competencia = VALUES(ingreso_perdida_competencia), ingreso_renovar_actuacion = VALUES(ingreso_renovar_actuacion), recibido_despachos_similares = VALUES(recibido_despachos_similares), salida_remitidos = VALUES(salida_remitidos), salida_rechazados = VALUES(salida_rechazados), salida_autos_pago = VALUES(salida_autos_pago), salida_autos_transaccion = VALUES(salida_autos_transaccion), salida_auto_conciliacion = VALUES(salida_auto_conciliacion), salida_auto_aprueba_conciliacion = VALUES(salida_auto_aprueba_conciliacion), salida_desistimiento_tacito = VALUES(salida_desistimiento_tacito), salida_desistimiento_ordenado = VALUES(salida_desistimiento_ordenado), salida_sentencia = VALUES(salida_sentencia), salida_auto_seguir_adelante_ejecucion = VALUES(salida_auto_seguir_adelante_ejecucion), salida_cambio_radicacion = VALUES(salida_cambio_radicacion), salida_perdida_competencia = VALUES(salida_perdida_competencia), salida_otras_no_efectivas = VALUES(salida_otras_no_efectivas), salida_otras_terminaciones = VALUES(salida_otras_terminaciones), salida_acumulados = VALUES(salida_acumulados), salida_sin_tramite = VALUES(salida_sin_tramite), inventario_final = VALUES(inventario_final)";

        $stmt = $conn->prepare($sql);
        $conn->begin_transaction();
        $guardado_exitoso = true;
        
        foreach ($saldos as $tipo_proceso => $valores) {
            $con_sentencia = $valores['con_sentencia'] ?? 0;
            $sin_tramite = $valores['sin_tramite'] ?? 0;
            $movimientos = $resultados_totales[$tipo_proceso] ?? [];
            
            // Calculo del inventario final
            $total_entradas = ($movimientos['por_reparto'] ?? 0) + ($movimientos['descongestion'] ?? 0) + ($movimientos['reingreso'] ?? 0) + ($movimientos['ingreso_cambio_radicacion'] ?? 0) + ($movimientos['ingreso_perdida_competencia'] ?? 0) + ($movimientos['ingreso_renovar_actuacion'] ?? 0) + ($movimientos['recibido_despachos_similares'] ?? 0);
            $total_salidas = ($movimientos['salida_remitidos'] ?? 0) + ($movimientos['salida_rechazados'] ?? 0) + ($movimientos['salida_autos_pago'] ?? 0) + ($movimientos['salida_autos_transaccion'] ?? 0) + ($movimientos['salida_auto_conciliacion'] ?? 0) + ($movimientos['salida_auto_aprueba_conciliacion'] ?? 0) + ($movimientos['salida_desistimiento_tacito'] ?? 0) + ($movimientos['salida_desistimiento_ordenado'] ?? 0) + ($movimientos['salida_sentencia'] ?? 0) + ($movimientos['salida_auto_seguir_adelante_ejecucion'] ?? 0) + ($movimientos['salida_cambio_radicacion'] ?? 0) + ($movimientos['salida_perdida_competencia'] ?? 0) + ($movimientos['salida_otras_no_efectivas'] ?? 0) + ($movimientos['salida_otras_terminaciones'] ?? 0) + ($movimientos['salida_acumulados'] ?? 0) + ($movimientos['salida_sin_tramite'] ?? 0);
            $inventario_final = ($con_sentencia + $sin_tramite) + $total_entradas - $total_salidas;
            
            // Vincular los parámetros con los valores correctos
            $stmt->bind_param("ssiiiiiiiiiiiiiiiiiiiiiiiii",
                $fecha_inicio,
                $fecha_fin,
                $tipo_proceso,
                $con_sentencia,
                $sin_tramite,
                $movimientos['por_reparto'] ?? 0,
                $movimientos['descongestion'] ?? 0,
                $movimientos['reingreso'] ?? 0,
                $movimientos['ingreso_cambio_radicacion'] ?? 0,
                $movimientos['ingreso_perdida_competencia'] ?? 0,
                $movimientos['ingreso_renovar_actuacion'] ?? 0,
                $movimientos['recibido_despachos_similares'] ?? 0,
                $movimientos['salida_remitidos'] ?? 0,
                $movimientos['salida_rechazados'] ?? 0,
                $movimientos['salida_autos_pago'] ?? 0,
                $movimientos['salida_autos_transaccion'] ?? 0,
                $movimientos['salida_auto_conciliacion'] ?? 0,
                $movimientos['salida_auto_aprueba_conciliacion'] ?? 0,
                $movimientos['salida_desistimiento_tacito'] ?? 0,
                $movimientos['salida_desistimiento_ordenado'] ?? 0,
                $movimientos['salida_sentencia'] ?? 0,
                $movimientos['salida_auto_seguir_adelante_ejecucion'] ?? 0,
                $movimientos['salida_cambio_radicacion'] ?? 0,
                $movimientos['salida_perdida_competencia'] ?? 0,
                $movimientos['salida_otras_no_efectivas'] ?? 0,
                $movimientos['salida_otras_terminaciones'] ?? 0,
                $movimientos['salida_acumulados'] ?? 0,
                $movimientos['salida_sin_tramite'] ?? 0,
                $inventario_final
            );
            
            if (!$stmt->execute()) {
                $guardado_exitoso = false;
                break;
            }
        }
        
        $stmt->close();
        
        if ($guardado_exitoso) {
            $conn->commit();
            echo "<script>alert('Saldos iniciales y reporte guardados con éxito.'); window.location.href='reporte_primera_instancia_oral.php?fecha_inicio=$fecha_inicio&fecha_fin=$fecha_fin';</script>";
        } else {
            $conn->rollback();
            echo "<script>alert('Error al guardar los saldos.'); window.location.href='cargar_reporte_mensual.php';</script>";
        }
    } else {
        echo "<script>alert('No se recibieron saldos para guardar.'); window.location.href='cargar_reporte_mensual.php';</script>";
    }
}
$conn->close();
?>