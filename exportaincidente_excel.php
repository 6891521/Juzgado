<?php
require 'vendor/autoload.php';
include("conexion.php");

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Función idéntica a la de la tabla para asegurar consistencia
 */
function convertirFecha($fecha) {
    $fecha_limpia = str_replace(['/', ' ', '.', '-'], '', trim($fecha));
    if (strlen($fecha_limpia) === 8) {
        $dia = substr($fecha_limpia, 0, 2);
        $mes = substr($fecha_limpia, 2, 2);
        $anio = substr($fecha_limpia, 4, 4);
        if (checkdate((int)$mes, (int)$dia, (int)$anio)) {
            return $anio . '-' . $mes . '-' . $dia;
        }
    }
    return ''; 
}

// 1. CAPTURA DE FILTROS (Igual que en la tabla)
$busqueda = trim($_GET['buscar'] ?? '');
$tipo_demanda = $_GET['tipo_demanda'] ?? '';
$estado_filtro = $_GET['estado'] ?? '';
$fecha_inicio_raw = trim($_GET['fecha_inicio'] ?? '');
$fecha_fin_raw = trim($_GET['fecha_fin'] ?? '');
$accion = $_GET['accion'] ?? '';

$fecha_inicio = convertirFecha($fecha_inicio_raw);
$fecha_fin = convertirFecha($fecha_fin_raw);

// 2. CONSTRUIR CONSULTA DINÁMICA
$where = " WHERE 1";
$params = [];
$tipos = '';

if (!empty($busqueda)) {
    $where .= " AND nro_proceso LIKE ?";
    $params[] = "%$busqueda%";
    $tipos .= "s";
}

if ($accion === 'filtrar') {
    if (!empty($tipo_demanda)) {
        $where .= " AND demanda = ?";
        $params[] = $tipo_demanda;
        $tipos .= "s";
    }
    if (!empty($estado_filtro)) {
        $where .= " AND Estado = ?";
        $params[] = $estado_filtro;
        $tipos .= "s";
    }
    if (!empty($fecha_inicio) && !empty($fecha_fin)) {
        $where .= " AND fecha_admision BETWEEN ? AND ?";
        $params[] = $fecha_inicio;
        $params[] = $fecha_fin;
        $tipos .= "ss";
    }
}

$consulta = "SELECT * FROM incidentes $where ORDER BY fecha_admision ASC";
$stmt = $conexion->prepare($consulta);

if (!empty($params)) {
    $stmt->bind_param($tipos, ...$params);
}
$stmt->execute();
$resultado = $stmt->get_result();

// 3. GENERACIÓN DEL EXCEL
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Encabezados
$encabezados = [
    'ID', 'N° Proceso', 'Demanda', 'Tipo Proceso', 'Demandante', 'Demandado',
    'F. Admisión', 'F. Decisión', 'Decisión', 'Cont. Admisión',
    'Cont. Decisión', 'Elaboró', 'Estado'
];
$sheet->fromArray($encabezados, NULL, 'A1');

// Estilo para encabezados (Opcional pero recomendado)
$sheet->getStyle('A1:M1')->getFont()->setBold(true);

$filaExcel = 2;
while ($fila = $resultado->fetch_assoc()) {
    $sheet->setCellValue("A{$filaExcel}", $fila['id_incidentes']);
    $sheet->setCellValue("B{$filaExcel}", $fila['nro_proceso']);
    $sheet->setCellValue("C{$filaExcel}", $fila['demanda']);
    $sheet->setCellValue("D{$filaExcel}", $fila['tipo_proceso']);
    $sheet->setCellValue("E{$filaExcel}", $fila['demandante']);
    $sheet->setCellValue("F{$filaExcel}", $fila['demandado']);
    $sheet->setCellValue("G{$filaExcel}", $fila['fecha_admision']);
    $sheet->setCellValue("H{$filaExcel}", $fila['fecha_decision']);
    $sheet->setCellValue("I{$filaExcel}", $fila['decision']);
    $sheet->setCellValue("J{$filaExcel}", $fila['cont_admision']);
    $sheet->setCellValue("K{$filaExcel}", $fila['cont_decision']);
    $sheet->setCellValue("L{$filaExcel}", $fila['elaboro']);
    $sheet->setCellValue("M{$filaExcel}", $fila['Estado']);
    $filaExcel++;
}

// Auto-ajustar ancho de columnas
foreach (range('A', 'M') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// 4. DESCARGA
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="Reporte_Incidentes_' . date('Ymd_His') . '.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;