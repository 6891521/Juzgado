<?php
// Conexión a la base de datos
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "juzgado"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("La conexión a la base de datos ha fallado: " . $conn->connect_error);
}

// Mapeo de procesos completo y estático, tal como lo solicitaste
$mapeo_procesos = [
    'DECLARATIVOS VERBAL PERTENENCIA' => 'Declarativos Verbal Pertenencia',
    'DECLARATIVOS VERBAL SERVIDUMBRES' => 'Declarativos verbal servidumbres',
    'DECLARATIVOS - VERBAL- IMPUGNACIÓN DE ACTAS DE ASAMBLEA, JUNTAS DIRECTIVAS O DE SOCIOS' => 'Declarativos - Verbal-Impugnación De Actas De Asamblea, Juntas Directivas O De Socios',
    'DECLARATORIOS VERBAL DECLARACIÓN DE BIENES VACANTES O MOSTRENCOS' => 'Declaratorios verbal declaración de bienes vacantes o mostrencos',
    'DECLARATORIOS ESPECIALES DIVISORIO' => 'Declaratorios especiales divisorio',
    'DECLARATORIOS ESPECIALES EXPROPIACIÓN' => 'Declaratorios especiales expropiación',
    'DECLARATORIOS ESPECIALES DESLINDE Y AMOJONAMIENTO' => 'Declaratorios especiales deslinde y amojonamiento',
    'EJECUTIVOS' => 'Ejecutivos',
    'EJECUTIVOS CON GARANTIA REAL' => 'Ejecutivos con garantía real',
    'RESPONSABILIDAD MEDICA' => 'Responsabilidad Medica',
    'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL' => 'Responsabilidad Civil Extracontractual',
    'RESPONSABILIDAD CIVIL CONTRACTUAL' => 'Responsabilidad Civil contractual',
    'RESOLUCIÓN DE CONTRATO' => 'Resolución de Contrato',
    'INSOLVENCIA DE LA PERSONA NATURAL ' => 'Insolvencia De La Persona Natural ',
    'OTROS PROCESOS' => 'Otros Procesos',
];

$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';

// Array para almacenar los datos del reporte
$reporte_data = [];

// Inicializar todos los procesos con 0
foreach ($mapeo_procesos as $key => $display) {
    $reporte_data[$key] = [
        'inventario_con_tramite' => 0,
        'inventario_sin_tramite' => 0,
        'entradas' => 0,
        'salidas' => 0,
        'salidas_sentencia' => 0,
        'saldo_final_con_tramite' => 0,
        'saldo_final_sin_tramite' => 0
    ];
}

// Obtener datos de entradas (desde la tabla radicador)
$sql_entradas = "SELECT tipo_proceso, COUNT(*) as total FROM radicador WHERE fecha_radicado BETWEEN ? AND ? GROUP BY tipo_proceso";
$stmt_entradas = $conn->prepare($sql_entradas);
$stmt_entradas->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt_entradas->execute();
$result_entradas = $stmt_entradas->get_result();
while ($row = $result_entradas->fetch_assoc()) {
    if (isset($reporte_data[$row['tipo_proceso']])) {
        $reporte_data[$row['tipo_proceso']]['entradas'] = $row['total'];
    }
}
$stmt_entradas->close();

// Obtener datos de salidas (desde la tabla registro_autos)
$sql_salidas = "SELECT tipo_proceso, COUNT(*) as total FROM registro_autos WHERE fecha_auto BETWEEN ? AND ? GROUP BY tipo_proceso";
$stmt_salidas = $conn->prepare($sql_salidas);
$stmt_salidas->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt_salidas->execute();
$result_salidas = $stmt_salidas->get_result();
while ($row = $result_salidas->fetch_assoc()) {
    if (isset($reporte_data[$row['tipo_proceso']])) {
        $reporte_data[$row['tipo_proceso']]['salidas'] = $row['total'];
    }
}
$stmt_salidas->close();

// Nota: No se puede calcular el inventario inicial o final sin una lógica de saldos previos.
// Te sugiero que estos datos se sigan cargando manualmente o desde un reporte anterior.
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Generado</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
        thead { background-color: #1e3a8a; color: white; }
    </style>
</head>
<body>

<div class="container-fluid">
    <h2 class="text-center">Reporte de Procesos (Primera Instancia Civil Oral)</h2>
    <h4 class="text-center">Período: <?php echo htmlspecialchars($fecha_inicio); ?> - <?php echo htmlspecialchars($fecha_fin); ?></h4>
    <hr>
    
    <div class="text-center mb-3">
        <button type="button" class="btn btn-success" onclick="exportarExcel()">Exportar a Excel</button>
        <a href="reporte_primera_instancia_oral.php" class="btn btn-primary ml-2">Nuevo Reporte</a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered" id="reporteTabla">
            <thead>
                <tr>
                    <th rowspan="2">Tipos de Procesos</th>
                    <th colspan="2">Inventario de Procesos sin Sentencia o Decisión que ponga fin a la instancia</th>
                    <th rowspan="2">Entradas</th>
                    <th rowspan="2">Salidas</th>
                    <th colspan="2">Saldos Finales</th>
                </tr>
                <tr>
                    <th>Con Trámite</th>
                    <th>Sin Trámite</th>
                    <th>Con Trámite</th>
                    <th>Sin Trámite</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reporte_data as $tipo_proceso_key => $data): ?>
                <tr>
                    <td><?php echo htmlspecialchars($mapeo_procesos[$tipo_proceso_key]); ?></td>
                    <td><?php echo $data['inventario_con_tramite']; ?></td>
                    <td><?php echo $data['inventario_sin_tramite']; ?></td>
                    <td><?php echo $data['entradas']; ?></td>
                    <td><?php echo $data['salidas']; ?></td>
                    <td><?php echo $data['saldo_final_con_tramite']; ?></td>
                    <td><?php echo $data['saldo_final_sin_tramite']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
<script>
function exportarExcel() {
    const tabla = document.getElementById('reporteTabla');
    const ws = XLSX.utils.table_to_sheet(tabla);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Reporte");
    XLSX.writeFile(wb, "Reporte_Civil_Oral.xlsx");
}
</script>

</body>
</html>