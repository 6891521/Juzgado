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

// =========================================================
// FUNCIÓN PARA NORMALIZAR TEXTOS
// =========================================================
function normalizarTexto($texto) {
    $texto = mb_strtoupper($texto, 'UTF-8');
    $texto = preg_replace('/\s+/', ' ', trim($texto));
    $texto = str_replace(
        ['Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ'],
        ['A', 'E', 'I', 'O', 'U', 'N'],
        $texto
    );
    return $texto;
}

// =========================================================
// MAPEO DE PROCESOS
// =========================================================
$mapeo_procesos = [
    'DECLARATIVOS VERBAL PERTENENCIA' => 'Declarativos Verbal Pertenencia',
    'DECLARATIVOS VERBAL SERVIDUMBRES' => 'Declarativos Verbal Servidumbres',
    'DECLARATIVOS VERBAL-IMPUGNACION DE ACTAS DE ASAMBLEA JUNTAS DIRECTIVAS O DE SOCIOS' => 'Declarativos Verbal-Impugnación De Actas De Asamblea Juntas Directivas O De Socios',
    'DECLARATIVOS VERBAL DECLARACION DE BIENES VACANTES O MOSTRENCOS' => 'Declarativos verbal declaración de bienes vacantes o mostrencos',
    'DECLARATIVOS ESPECIALES DIVISORIO' => 'Declarativos especiales divisorio',
    'DECLARATIVOS ESPECIALES EXPROPIACION' => 'Declarativos especiales expropiación',
    'DECLARATIVOS ESPECIALES DESLINDE Y AMOJONAMIENTO' => 'Declarativos especiales deslinde y amojonamiento',
    'EJECUTIVO SINGULAR' => 'Ejecutivo Singular',
    'EJECUTIVOS CON GARANTIA REAL' => 'Ejecutivos con garantía real',
    'RESPONSABILIDAD MEDICA' => 'Responsabilidad Médica',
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

$mapeo_procesos_normalizado = [];
foreach ($mapeo_procesos as $key => $display) {
    $clave_normalizada = normalizarTexto($key);
    $mapeo_procesos_normalizado[$clave_normalizada] = $key;
}

// =========================================================
// MAPEO DE SALIDAS
// =========================================================
$mapeo_salidas = [
    'RECHAZADO POR COMPETENCIA' => 'salida_remitidos',
    'RECHAZADO POR CADUCIDAD' => 'salida_rechazados',
    'RECHAZADO POR NO SUBSANAR' => 'salida_rechazados',
    'RETIRO DEMANDA' => 'salida_rechazados',
    'DECLARA IMPEDIMENTO' => 'salida_remitidos',
    'TERMINADO POR PAGO SIN SENTENCIA' => 'salida_autos_pago',
    'TRANZADO SIN SENTENCIA' => 'salida_autos_transaccion',
    'CONCILIADO' => 'salida_auto_conciliacion',
    'APRUEBA CONCILIACION' => 'salida_auto_aprueba_conciliacion',
    'APRUEBA CONCILIACION EXTRAJUDICIAL' => 'salida_auto_aprueba_conciliacion',
    'DESESTIMIENTO SIN SENTENCIA' => 'salida_desestimiento',
    'DESESTIMIENTO TACITO SIN SENTENCIA' => 'salida_desestimiento_tacito',
    'SENTENCIA' => 'salida_sentencia',
    'SENTENCIA ANTICIPADA' => 'salida_sentencia',
    'SENTENCIA AUDIENCIA' => 'salida_sentencia',
    'RESUELVE OBJECION - SENTENCIA' => 'salida_sentencia',
    'SEGUIR ADELANTE LA EJECUCION' => 'salida_auto_seguir_adelante_ejecucion',
    'CAMBIO DE RADICADOR' => 'salida_cambio_radicacion',
    'PERDIDA DE COMPETENCIA' => 'salida_perdida_competencia',
    'IMPRUEBA CONCILIACION EXTRAJUDICIAL' => 'salida_otras_no_efectivas',
    'OTRAS SALIDAS NO EFECTIVAS' => 'salida_otras_no_efectivas',
    'NIEGA MANDAMIENTO DE PAGO' => 'salida_otras_terminaciones',
    'RESUELVE CONFLICTO DE COMPETEN*' => 'salida_otras_terminaciones',
    'OTRAS TERMINACIONES EFECTIVAS (NIEGA MANDAMIENTO DE PAGO)' => 'salida_otras_terminaciones',
    'ACUMULADOS' => 'salida_acumulados',
    'PROCESOS ACUMILADOS' => 'salida_acumulados',
    'PROCESOS SIN TRAMITE DURANTE' => 'salida_sin_tramite',
];

// =========================================================
// MAPEO DE ENTRADAS
// =========================================================
$mapeo_entradas_adicionales = [
    'POR REPARTO' => 'por reparto',
    'DESCONGESTION' => 'descongestion',
    'REINGRESO' => 'reingreso',
    'INGRESO CAMBIO DE RADICACION' => 'ingreso_cambio_radicacion',
    'INGRESO PERDIDA DE COMPETENCIA' => 'ingreso_perdida_competencia',
    'INGRESO PARA RENOVAR ACTUACION' => 'ingreso_renovar_actuacion',
    'RECIBIDO DESPACHOS SIMILARES' => 'recibido_despachos_similares',
];

// =========================================================
// VARIABLES DEL FORMULARIO
// =========================================================
$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$reporte_data = [];
$mostrar_reporte_completo = false;
$mensaje_alerta = "Por favor, ingrese los saldos iniciales en el formulario anterior o haga clic en 'Buscar' después de seleccionar las fechas.";

$campos_reporte = [
    'inventario_con_tramite', 'inventario_sin_tramite', 'por_reparto', 'descongestion', 'reingreso',
    'ingreso_cambio_radicacion', 'ingreso_perdida_competencia', 'ingreso_renovar_actuacion', 'recibido_despachos_similares',
    'salida_remitidos', 'salida_rechazados', 'salida_autos_pago', 'salida_autos_transaccion', 'salida_auto_conciliacion',
    'salida_auto_aprueba_conciliacion', 'salida_desestimiento', 'salida_desestimiento_tacito', 'salida_sentencia',
    'salida_auto_seguir_adelante_ejecucion', 'salida_cambio_radicacion', 'salida_perdida_competencia', 'salida_otras_no_efectivas',
    'salida_otras_terminaciones', 'salida_acumulados', 'salida_sin_tramite', 'saldo_final_con_tramite', 'saldo_final_sin_tramite'
];

foreach ($mapeo_procesos as $key => $display) {
    $reporte_data[$key] = array_fill_keys($campos_reporte, 0);
}

// =========================================================
// CARGAR SALDOS INICIALES
// =========================================================
if (isset($_SESSION['saldos_iniciales_primera'])) {
    foreach ($_SESSION['saldos_iniciales_primera'] as $key => $valores) {
        if (isset($reporte_data[$key])) {
            $reporte_data[$key]['inventario_con_tramite'] = (int)($valores['con_tramite'] ?? 0);
            $reporte_data[$key]['inventario_sin_tramite'] = (int)($valores['sin_tramite'] ?? 0);
        }
    }
    $mensaje_alerta = "Datos de inventario inicial cargados correctamente. Ahora puede seleccionar un rango de fechas para generar el reporte.";
    $mostrar_reporte_completo = true;
}

// =========================================================
// BÚSQUEDA DE ENTRADAS Y SALIDAS
// =========================================================
if (isset($_POST['buscar']) && isset($_SESSION['saldos_iniciales_primera'])) {
    $mostrar_reporte_completo = true;
    $mensaje_alerta = "Reporte generado para el período seleccionado.";

    // =========================================================
    // ENTRADAS: solo REPARTO y DEMANDA = CIVIL
    // =========================================================
    $sql_entradas = "SELECT tipo_proceso, tipo_entrada, COUNT(*) as total 
                     FROM radicador 
                     WHERE demanda = 'CIVIL' 
                       AND tipo_entrada = 'POR REPARTO'
                       AND fecha_admision BETWEEN ? AND ? 
                     GROUP BY tipo_proceso, tipo_entrada";
    $stmt_entradas = $conn->prepare($sql_entradas);
    if ($stmt_entradas) {
        $stmt_entradas->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt_entradas->execute();
        $result_entradas = $stmt_entradas->get_result();
        while ($row = $result_entradas->fetch_assoc()) {
            $tipo_proceso_db = normalizarTexto($row['tipo_proceso']);
            if (isset($mapeo_procesos_normalizado[$tipo_proceso_db])) {
                $key_original = $mapeo_procesos_normalizado[$tipo_proceso_db];
                $reporte_data[$key_original]['por_reparto'] += (int)($row['total'] ?? 0);
            }
        }
        $stmt_entradas->close();
    }

    // =========================================================
    // SALIDAS
    // =========================================================
    $sql_salidas = "SELECT tipo_proceso, actuacion, COUNT(*) as total
                 FROM registro_autos
                 WHERE fecha_auto BETWEEN ? AND ?
                 GROUP BY tipo_proceso, actuacion";
    $stmt_salidas = $conn->prepare($sql_salidas);

    if ($stmt_salidas) {
        $stmt_salidas->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt_salidas->execute();
        $result_salidas = $stmt_salidas->get_result();

        while ($row = $result_salidas->fetch_assoc()) {
            $tipo_proceso_db = normalizarTexto($row['tipo_proceso']);
            $actuacion_upper = normalizarTexto($row['actuacion']);
            
            if (isset($mapeo_procesos_normalizado[$tipo_proceso_db])) {
                $key_original = $mapeo_procesos_normalizado[$tipo_proceso_db];
                
                // Usamos el mapeo para encontrar la columna correcta
                if (isset($mapeo_salidas[$actuacion_upper])) {
                    $columna_salida = $mapeo_salidas[$actuacion_upper];
                    $reporte_data[$key_original][$columna_salida] += (int)($row['total'] ?? 0);
                }
            }
        }
        $stmt_salidas->close();
    }

    // =========================================================
    // CÁLCULO DE SALDOS FINALES
    // =========================================================
    foreach ($reporte_data as $key => $data) {
        $total_entradas = ($data['por_reparto'] ?? 0) +
            ($data['descongestion'] ?? 0) +
            ($data['reingreso'] ?? 0) +
            ($data['ingreso_cambio_radicacion'] ?? 0) +
            ($data['ingreso_perdida_competencia'] ?? 0) +
            ($data['ingreso_renovar_actuacion'] ?? 0) +
            ($data['recibido_despachos_similares'] ?? 0);

        $total_salidas = ($data['salida_remitidos'] ?? 0) +
            ($data['salida_rechazados'] ?? 0) +
            ($data['salida_autos_pago'] ?? 0) +
            ($data['salida_autos_transaccion'] ?? 0) +
            ($data['salida_auto_conciliacion'] ?? 0) +
            ($data['salida_auto_aprueba_conciliacion'] ?? 0) +
            ($data['salida_desestimiento'] ?? 0) +
            ($data['salida_desestimiento_tacito'] ?? 0) +
            ($data['salida_sentencia'] ?? 0) +
            ($data['salida_auto_seguir_adelante_ejecucion'] ?? 0) +
            ($data['salida_cambio_radicacion'] ?? 0) +
            ($data['salida_perdida_competencia'] ?? 0) +
            ($data['salida_otras_no_efectivas'] ?? 0) +
            ($data['salida_otras_terminaciones'] ?? 0) +
            ($data['salida_acumulados'] ?? 0) +
            ($data['salida_sin_tramite'] ?? 0);

        $reporte_data[$key]['saldo_final_con_tramite'] = ($data['inventario_con_tramite'] ?? 0) + $total_entradas - $total_salidas;
        $reporte_data[$key]['saldo_final_sin_tramite'] = ($data['inventario_sin_tramite'] ?? 0);
    }
} elseif (isset($_POST['limpiar'])) {
    $fecha_inicio = '';
    $fecha_fin = '';
    unset($_SESSION['saldos_iniciales_primera']);
    $mensaje_alerta = "Saldos iniciales y reporte limpiados. Por favor, ingrese los saldos iniciales en el formulario anterior.";
    $mostrar_reporte_completo = false;
}

// =========================================================
// TOTALES GLOBALES
// =========================================================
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
    <title>Primera Instancia Civil Oral — SIERJU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="jz_sierju_style.css">
    <style>
        /* Adaptación Bootstrap 4 table */
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #dee2e8 !important; padding: 5px 4px; text-align: center; font-size: 11px; }
        .table thead { background: var(--azul); color: white; }
        .table thead th { background: var(--azul) !important; color: white; font-size: 10px; font-weight: 700; }
        .table thead tr:first-child th { background: #1a3a6b !important; }
        .table-bordered .total-row td { background: #fef9c3 !important; font-weight: 800; color: #92400e; }
        td[style*="text-align: left"] { padding-left: 10px !important; font-size: 10.5px; font-weight: 600; color: #1e3a5f; background: #f8fafc; }
        .alert-info { background: var(--azul-bg); border-color: rgba(31,78,121,.2); color: var(--azul); border-radius: 8px; font-size: .8rem; }
    </style>
</head>
<body>

<!-- TOPBAR -->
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
        <div class="jz-ph-title">Reporte de Procesos — Primera Instancia Oral</div>
        <div class="jz-ph-sub">Juzgado 003 Civil del Circuito de Montería</div>
    </div>
</div>

<div class="container-fluid px-3 py-2">

    <!-- PANEL FILTROS -->
    <div class="jz-panel">
        <form action="formulario_primera_instancia.php" method="POST">
            <div class="row align-items-end g-2">
                <div class="col-md-2">
                    <label class="jz-panel-label">Fecha Inicial</label>
                    <input type="date" class="jz-input-sm" id="fecha_inicio" name="fecha_inicio"
                           value="<?php echo htmlspecialchars($fecha_inicio); ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="jz-panel-label">Fecha Final</label>
                    <input type="date" class="jz-input-sm" id="fecha_fin" name="fecha_fin"
                           value="<?php echo htmlspecialchars($fecha_fin); ?>" required>
                </div>
                <div class="col-md-8 d-flex flex-wrap gap-1 justify-content-end align-items-end">
                    <button type="submit" class="jz-btn jz-btn-primary" name="buscar">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="submit" class="jz-btn jz-btn-outline" name="limpiar">
                        <i class="bi bi-arrow-counterclockwise"></i> Limpiar
                    </button>
                    <button type="button" class="jz-btn jz-btn-success" onclick="exportarExcel()">
                        <i class="bi bi-file-earmark-excel"></i> Exportar Excel
                    </button>
                    <a href="index.php" class="jz-btn jz-btn-outline">
                        <i class="bi bi-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="alert alert-info" role="alert"><?php echo $mensaje_alerta; ?></div>

    <?php if (!empty($reporte_data) && $mostrar_reporte_completo): ?>
    <div class="jz-table-wrap">
        <table class="table table-bordered" id="reporteTabla">
            <thead>
                    <tr>
                        <th rowspan="3">Tipos de Procesos</th>
                        <th colspan="2">Inventario de procesos sin sentencia o decisión que ponga fin a la instancia</th>
                        <th colspan="7">Entradas</th>
                        <th colspan="16">Salidas</th>
                        <th colspan="2">Inventario Final</th>
                    </tr>
                    <tr>
                        <th>Con Trámite</th>
                        <th>Sin Trámite</th>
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
                        <th>Salida - Desestimiento </th>
                        <th>Salida - Desestimiento Tacito</th>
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
                        <td style="text-align: left;"><?php echo htmlspecialchars($display); ?></td>
                        <td><?php echo ($reporte_data[$key]['inventario_con_tramite'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['inventario_con_tramite'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['inventario_sin_tramite'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['inventario_sin_tramite'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['por_reparto'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['por_reparto'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['descongestion'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['descongestion'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['reingreso'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['reingreso'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['ingreso_cambio_radicacion'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['ingreso_cambio_radicacion'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['ingreso_perdida_competencia'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['ingreso_perdida_competencia'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['ingreso_renovar_actuacion'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['ingreso_renovar_actuacion'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['recibido_despachos_similares'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['recibido_despachos_similares'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_remitidos'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_remitidos'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_rechazados'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_rechazados'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_autos_pago'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_autos_pago'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_autos_transaccion'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_autos_transaccion'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_auto_conciliacion'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_auto_conciliacion'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_auto_aprueba_conciliacion'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_auto_aprueba_conciliacion'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_desestimiento'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_desistimiento_tacito'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_desestimiento_tacito'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_desistimiento_ordenado'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_sentencia'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_sentencia'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_auto_seguir_adelante_ejecucion'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_auto_seguir_adelante_ejecucion'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_cambio_radicacion'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_cambio_radicacion'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_perdida_competencia'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_perdida_competencia'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_otras_no_efectivas'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_otras_no_efectivas'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_otras_terminaciones'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_otras_terminaciones'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_acumulados'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_acumulados'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['salida_sin_tramite'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['salida_sin_tramite'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['saldo_final_con_tramite'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['saldo_final_con_tramite'] ?? 0); ?></td>
                        <td><?php echo ($reporte_data[$key]['saldo_final_sin_tramite'] ?? 0) == 0 ? '-' : ($reporte_data[$key]['saldo_final_sin_tramite'] ?? 0); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td>TOTALES</td>
                        <td><?php echo ($totales_globales['inventario_con_tramite'] ?? 0) == 0 ? '-' : ($totales_globales['inventario_con_tramite'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['inventario_sin_tramite'] ?? 0) == 0 ? '-' : ($totales_globales['inventario_sin_tramite'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['por_reparto'] ?? 0) == 0 ? '-' : ($totales_globales['por_reparto'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['descongestion'] ?? 0) == 0 ? '-' : ($totales_globales['descongestion'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['reingreso'] ?? 0) == 0 ? '-' : ($totales_globales['reingreso'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['ingreso_cambio_radicacion'] ?? 0) == 0 ? '-' : ($totales_globales['ingreso_cambio_radicacion'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['ingreso_perdida_competencia'] ?? 0) == 0 ? '-' : ($totales_globales['ingreso_perdida_competencia'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['ingreso_renovar_actuacion'] ?? 0) == 0 ? '-' : ($totales_globales['ingreso_renovar_actuacion'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['recibido_despachos_similares'] ?? 0) == 0 ? '-' : ($totales_globales['recibido_despachos_similares'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_remitidos'] ?? 0) == 0 ? '-' : ($totales_globales['salida_remitidos'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_rechazados'] ?? 0) == 0 ? '-' : ($totales_globales['salida_rechazados'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_autos_pago'] ?? 0) == 0 ? '-' : ($totales_globales['salida_autos_pago'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_autos_transaccion'] ?? 0) == 0 ? '-' : ($totales_globales['salida_autos_transaccion'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_auto_conciliacion'] ?? 0) == 0 ? '-' : ($totales_globales['salida_auto_conciliacion'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_auto_aprueba_conciliacion'] ?? 0) == 0 ? '-' : ($totales_globales['salida_auto_aprueba_conciliacion'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_desestimiento'] ?? 0) == 0 ? '-' : ($totales_globales['salida_desistimiento_tacito'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_desestimiento_tacito'] ?? 0) == 0 ? '-' : ($totales_globales['salida_desistimiento_ordenado'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_sentencia'] ?? 0) == 0 ? '-' : ($totales_globales['salida_sentencia'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_auto_seguir_adelante_ejecucion'] ?? 0) == 0 ? '-' : ($totales_globales['salida_auto_seguir_adelante_ejecucion'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_cambio_radicacion'] ?? 0) == 0 ? '-' : ($totales_globales['salida_cambio_radicacion'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_perdida_competencia'] ?? 0) == 0 ? '-' : ($totales_globales['salida_perdida_competencia'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_otras_no_efectivas'] ?? 0) == 0 ? '-' : ($totales_globales['salida_otras_no_efectivas'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_otras_terminaciones'] ?? 0) == 0 ? '-' : ($totales_globales['salida_otras_terminaciones'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_acumulados'] ?? 0) == 0 ? '-' : ($totales_globales['salida_acumulados'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['salida_sin_tramite'] ?? 0) == 0 ? '-' : ($totales_globales['salida_sin_tramite'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['saldo_final_con_tramite'] ?? 0) == 0 ? '-' : ($totales_globales['saldo_final_con_tramite'] ?? 0); ?></td>
                        <td><?php echo ($totales_globales['saldo_final_sin_tramite'] ?? 0) == 0 ? '-' : ($totales_globales['saldo_final_sin_tramite'] ?? 0); ?></td>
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