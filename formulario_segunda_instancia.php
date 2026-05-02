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

function normalizarTexto($texto) {
    if ($texto === null) return '';
    $texto = mb_strtoupper($texto, 'UTF-8');
    $texto = preg_replace('/\s+/', ' ', trim($texto));
    $texto = str_replace(
        ['Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ'],
        ['A', 'E', 'I', 'O', 'U', 'N'],
        $texto
    );
    return $texto;
}

// Mapeos de Procesos
$mapeo_procesos = [
    'DECLARATIVOS VERBAL PERTENENCIA' => 'Declarativos Verbal Pertenencia',
    'DECLARATIVOS VERBAL SERVIDUMBRES' => 'Declarativos Verbal Servidumbres',
    'DECLARATIVOS VERBAL-IMPUGNACION DE ACTAS DE ASAMBLEA JUNTAS DIRECTIVAS O DE SOCIOS' => 'Declarativos Verbal-Impugnación De Actas De Asamblea Juntas Directivas O De Socios',
    'DECLARATORIOS VERBAL DECLARACION DE BIENES VACANTES O MOSTRENCOS' => 'Declaratorios verbal declaración de bienes vacantes o mostrencos',
    'DECLARATORIOS ESPECIALES DIVISORIO' => 'Declaratorios especiales divisorio',
    'DECLARATORIOS ESPECIALES EXPROPIACION' => 'Declaratorios especiales expropiación',
    'DECLARATORIOS ESPECIALES DESLINDE Y AMOJONAMIENTO' => 'Declaratorios especiales deslinde y amojonamiento',
    'EJECUTIVO SINGULAR' => 'EJECUTIVO SINGULAR',
    'EJECUTIVOS CON GARANTIA REAL' => 'EJECUTIVOS CON GARANTIA REAL',
    'RESPONSABILIDAD MEDICA' => 'RESPONSABILIDAD MEDICA',
    'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL' => 'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL',
    'RESPONSABILIDAD CIVIL CONTRACTUAL' => 'RESPONSABILIDAD CIVIL CONTRACTUAL',
    'RESOLUCION DE CONTRATO' => 'Resolución de Contrato',
    'INSOLVENCIA DE LA PERSONA NATURAL' => 'INSOLVENCIA DE LA PERSONA NATURAL',
    'INSOLVENCIA DE SOCIEDADES' => 'Insolvencia De Sociedades',
    'PROCESOS DE LIQUIDACION - LIQUIDACION DE SOCIEDADES' => 'Procesos De Liquidación - Liq... Sociedades',
    'PROCESOS DE LIQUIDACION - DISOLUCION, NULIDAD Y LIQUIDACION DE SOCIEDADES' => 'Procesos De Liquidación - Disolu... Liq... Sociedades',
    'PROCESOS DE LIQUIDACION - OTROS' => 'Procesos De Liquidación - Otros',
    'PROCESOS DE JURISDICCION VOLUNTARIA' => 'Procesos De Jurisdicción Voluntaria',
    'COMPETENCIA DESLEAL' => 'Competencia Desleal',
    'PROCESOS DE PROTECCION DE DERECHO AL CONSUMIDOR' => 'Procesos De Protección De Derecho Al Consumidor',
    'DECLARATORIA DE AUSENCIA POR DESAPARICION FORZADA' => 'Declaratoria De Ausencia Por Desaparición Forzada',
    'CONCILIACION EXTRAJUDICIAL' => 'Conciliación Extrajudicial',
    'OTROS PROCESOS' => 'OTROS PROCESOS'
];

$mapeo_procesos_normalizado = [];
foreach ($mapeo_procesos as $key => $display) {
    $clave_normalizada = normalizarTexto($key);
    $mapeo_procesos_normalizado[$clave_normalizada] = $key;
}

$mapeo_entradas_radicador = [
    'REPARTO AUTO' => 'por_reparto_auto', 
    'REPARTO SENTENCIA' => 'por_reparto_sentencia', 
    'DESCONGESTION' => 'descongestion',
    'REINGRESO' => 'reingreso',
    'INGRESO CAMBIO DE RADICACION' => 'ingreso_cambio_radicacion',
    'INGRESO PERDIDA DE COMPETENCIA' => 'ingreso_perdida_de_competencia',
    'INGRESO PARA RENOVAR ACTUACION' => 'ingreso_renovar_actuacion',
    'RECIBIDO DESPACHOS SIMILARES' => 'recibido_despachos_similares',
];

$mapeo_salidas_civil2d = [
    'PARA DESCONGESTION' => 'salida_para_descongestion',
    'REMITIDOS A OTROS DESPACHOS' => 'salida_remitidos_a_otros_despachos',
    'INADMITIDOS DESIERTOS' => 'salida_autos_inadmitidos_desiertos',
    'DECISION DE FONDO' => 'salida_decision_de_fondo',
    'SENTENCIA' => 'salida_sentencia',
    'APRUEBA CONCILIACION' => 'salida_autos_aprueba_conciliacion',
    'DECRETA NULIDAD' => 'salida_autos_decreta_nulidad',
    'CAMBIO DE RADICACION' => 'salida_cambio_de_radicado',
    'PERDIDA DE COMPETENCIA' => 'salida_perdida_de_competencia',
    'OTRAS SALIDAS NO EFECTIVAS' => 'salida_otras_salidas_no_efectivas',
];

$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$reporte_data = [];
$mostrar_reporte_completo = false;
$mensaje_alerta = "Por favor, ingrese los saldos iniciales en el formulario anterior.";

$campos_reporte = [
    'inventario_con_tramite', 'inventario_sin_tramite',
    'por_reparto_auto', 'por_reparto_sentencia', 'descongestion', 'reingreso',
    'ingreso_cambio_radicacion', 'ingreso_perdida_de_competencia', 'ingreso_renovar_actuacion',
    'recibido_despachos_similares', 'salida_para_descongestion', 'salida_remitidos_a_otros_despachos',
    'salida_autos_inadmitidos_desiertos', 'salida_decision_de_fondo', 'salida_sentencia',
    'salida_autos_aprueba_conciliacion', 'salida_autos_decreta_nulidad', 'salida_cambio_de_radicado',
    'salida_perdida_de_competencia', 'salida_otras_salidas_no_efectivas',
    'saldo_final_con_tramite', 'saldo_final_sin_tramite'
];

foreach ($mapeo_procesos as $key => $display) {
    $reporte_data[$key] = array_fill_keys($campos_reporte, 0);
}

// CARGA DE SALDOS DESDE LA SESIÓN
if (isset($_SESSION['saldos_iniciales_2da'])) {
    foreach ($_SESSION['saldos_iniciales_2da'] as $key => $valores) {
        if (isset($reporte_data[$key])) {
            $reporte_data[$key]['inventario_con_tramite'] = (int)($valores['con_tramite'] ?? 0);
            $reporte_data[$key]['inventario_sin_tramite'] = (int)($valores['sin_tramite'] ?? 0);
        }
    }
    $mensaje_alerta = "Saldos iniciales cargados. Seleccione fechas y presione 'Buscar'.";
    $mostrar_reporte_completo = true; 
}

if (isset($_POST['buscar']) && isset($_SESSION['saldos_iniciales_2da'])) {
    $mostrar_reporte_completo = true;
    
    // CORRECCIÓN DE LA CONSULTA DE ENTRADAS (Verifique el nombre de 'tipo_entrada' en su DB)
    $sql_entradas = "SELECT tipo_proceso, tipo_entrada, COUNT(*) as total 
                     FROM radicador 
                     WHERE demanda = 'CIVIL 2DA INSTANCIA'
                       AND fecha_admision BETWEEN ? AND ? 
                     GROUP BY tipo_proceso, tipo_entrada";
    
    $stmt_entradas = $conn->prepare($sql_entradas);
    if ($stmt_entradas) {
        $stmt_entradas->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt_entradas->execute();
        $result_entradas = $stmt_entradas->get_result();
        
        while ($row = $result_entradas->fetch_assoc()) {
            $tp_db = normalizarTexto($row['tipo_proceso']);
            $te_db = normalizarTexto($row['tipo_entrada']);
            if (isset($mapeo_procesos_normalizado[$tp_db]) && isset($mapeo_entradas_radicador[$te_db])) {
                $key_orig = $mapeo_procesos_normalizado[$tp_db];
                $col_ent = $mapeo_entradas_radicador[$te_db];
                $reporte_data[$key_orig][$col_ent] += (int)$row['total'];
            }
        }
        $stmt_entradas->close();
    }

    // CONSULTA DE SALIDAS
    $sql_salidas = "SELECT tipo_proceso, actuacion, COUNT(*) as total 
                    FROM civil2dainstancia 
                    WHERE fecha_auto BETWEEN ? AND ? 
                    GROUP BY tipo_proceso, actuacion";

    $stmt_salidas = $conn->prepare($sql_salidas);
    if ($stmt_salidas) {
        $stmt_salidas->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt_salidas->execute();
        $result_salidas = $stmt_salidas->get_result();

        while ($row = $result_salidas->fetch_assoc()) {
            $tp_db = normalizarTexto($row['tipo_proceso']);
            $act_db = normalizarTexto($row['actuacion']);
            if (isset($mapeo_procesos_normalizado[$tp_db]) && isset($mapeo_salidas_civil2d[$act_db])) {
                $key_orig = $mapeo_procesos_normalizado[$tp_db];
                $col_sal = $mapeo_salidas_civil2d[$act_db];
                $reporte_data[$key_orig][$col_sal] += (int)$row['total'];
            }
        }
        $stmt_salidas->close();
    }
    
    // Cálculo de Saldos Finales
    foreach ($reporte_data as $key => $data) {
        $ent = $data['por_reparto_auto'] + $data['por_reparto_sentencia'] + $data['descongestion'] + $data['reingreso'] + $data['ingreso_cambio_radicacion'] + $data['ingreso_perdida_de_competencia'] + $data['ingreso_renovar_actuacion'] + $data['recibido_despachos_similares'];
        
        $sal = $data['salida_para_descongestion'] + $data['salida_remitidos_a_otros_despachos'] + $data['salida_autos_inadmitidos_desiertos'] + $data['salida_decision_de_fondo'] + $data['salida_sentencia'] + $data['salida_autos_aprueba_conciliacion'] + $data['salida_autos_decreta_nulidad'] + $data['salida_cambio_de_radicado'] + $data['salida_perdida_de_competencia'] + $data['salida_otras_salidas_no_efectivas'];

        $reporte_data[$key]['saldo_final_con_tramite'] = $data['inventario_con_tramite'] + $ent - $sal;
        $reporte_data[$key]['saldo_final_sin_tramite'] = $data['inventario_sin_tramite'];
    }
}

// Cálculo de Totales Globales
$totales_globales = array_fill_keys($campos_reporte, 0);
if ($mostrar_reporte_completo) {
    foreach ($reporte_data as $data) {
        foreach ($data as $col => $val) {
            $totales_globales[$col] += $val;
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
    <title>Segunda Instancia Civil — SIERJU</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="jz_sierju_style.css">
    <style>
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #dee2e8 !important; padding: 5px 4px; text-align: center; font-size: 11px; }
        .table thead { background: var(--azul); color: white; }
        .table thead th { background: var(--azul) !important; color: white; font-size: 10px; font-weight: 700; }
        .table-info { background: #eff6ff !important; font-weight: 800; color: var(--azul); }
        .total-row td { background: #fef9c3 !important; font-weight: 800; color: #92400e; }
        td.text-left { padding-left: 10px !important; font-size: 10.5px; font-weight: 600; color: #1e3a5f; background: #f8fafc; }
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
        <div class="jz-ph-title">Reporte de Procesos — Segunda Instancia Oral</div>
        <div class="jz-ph-sub">Juzgado 003 Civil del Circuito de Montería</div>
    </div>
</div>

<div class="container-fluid px-3 py-2">

    <!-- PANEL FILTROS -->
    <div class="jz-panel">
        <form method="POST">
            <div class="row align-items-end g-2">
                <div class="col-md-2">
                    <label class="jz-panel-label">Fecha Inicial</label>
                    <input type="date" class="jz-input-sm" name="fecha_inicio" value="<?= $fecha_inicio ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="jz-panel-label">Fecha Final</label>
                    <input type="date" class="jz-input-sm" name="fecha_fin" value="<?= $fecha_fin ?>" required>
                </div>
                <div class="col-md-8 d-flex flex-wrap gap-1 justify-content-end align-items-end">
                    <button type="submit" class="jz-btn jz-btn-primary" name="buscar">
                        <i class="bi bi-search"></i> Generar Reporte
                    </button>
                    <button type="submit" class="jz-btn jz-btn-outline" name="limpiar">
                        <i class="bi bi-arrow-counterclockwise"></i> Limpiar
                    </button>
                    <button type="button" class="jz-btn jz-btn-success" onclick="exportarExcel()">
                        <i class="bi bi-file-earmark-excel"></i> Excel
                    </button>
                    <a href="index.php" class="jz-btn jz-btn-outline">
                        <i class="bi bi-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="alert alert-info text-center"><?= $mensaje_alerta ?></div>

    <?php if ($mostrar_reporte_completo): ?>
    <div class="jz-table-wrap">
        <table id="reporteTabla">
            <thead>
                    <tr>
                        <th rowspan="2">Procesos</th>
                        <th colspan="2">Inventario Inicial</th>
                        <th colspan="8">Entradas</th>
                        <th colspan="10">Salidas</th>
                        <th colspan="2">Inventario Final</th>
                    </tr>
                    <tr>
                        <th>Con Trámite</th><th>Sin Trámite</th>
                        <th>Rep. Auto</th><th>Rep. Sent.</th><th>Descong.</th><th>Reing.</th><th>Camb. Rad.</th><th>Pérd. Comp.</th><th>Renov. Act.</th><th>Rec. Sim.</th>
                        <th>Descong.</th><th>Remit.</th><th>Inadm.</th><th>Fondo</th><th>Sent.</th><th>Concil.</th><th>Nulid.</th><th>Camb. Rad.</th><th>Pérd. Comp.</th><th>No Efec.</th>
                        <th>Con Trámite</th><th>Sin Trámite</th>
                    </tr>
                </thead>
            <tbody>
                    <?php foreach ($mapeo_procesos as $key => $display): ?>
                    <tr>
                        <td class="text-left"><?= $display ?></td>
                        <td><?= $reporte_data[$key]['inventario_con_tramite'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['inventario_sin_tramite'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['por_reparto_auto'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['por_reparto_sentencia'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['descongestion'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['reingreso'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['ingreso_cambio_radicacion'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['ingreso_perdida_de_competencia'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['ingreso_renovar_actuacion'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['recibido_despachos_similares'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_para_descongestion'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_remitidos_a_otros_despachos'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_autos_inadmitidos_desiertos'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_decision_de_fondo'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_sentencia'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_autos_aprueba_conciliacion'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_autos_decreta_nulidad'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_cambio_de_radicado'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_perdida_de_competencia'] ?: '-' ?></td>
                        <td><?= $reporte_data[$key]['salida_otras_salidas_no_efectivas'] ?: '-' ?></td>
                        <td class="table-info"><?= $reporte_data[$key]['saldo_final_con_tramite'] ?: '-' ?></td>
                        <td class="table-info"><?= $reporte_data[$key]['saldo_final_sin_tramite'] ?: '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td>TOTALES</td>
                        <?php foreach($campos_reporte as $c): ?>
                            <td><?= $totales_globales[$c] ?: '-' ?></td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
    <script>
    function exportarExcel() {
        const wb = XLSX.utils.book_new();
        const ws = XLSX.utils.table_to_sheet(document.getElementById('reporteTabla'));
        XLSX.utils.book_append_sheet(wb, ws, "Reporte");
        XLSX.writeFile(wb, "Reporte_Segunda_Instancia.xlsx");
    }
    </script>
</body>
</html>