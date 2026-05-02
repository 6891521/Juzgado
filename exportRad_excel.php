<?php
require 'vendor/autoload.php'; // PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

// 👉 Parámetros recibidos por GET
$tipo_demanda = strtoupper(trim($_GET['tipo_demanda'] ?? 'TODOS'));
$fecha_inicio = $_GET['fecha_inicio'] ?? '';
$fecha_fin = $_GET['fecha_fin'] ?? '';

// 👉 Validar tipo de demanda
$permitidos = ['CIVIL', 'CIVIL 2DA INSTANCIA','TUTELA', 'IMPUGNACION', 'TODOS'];
if (!in_array($tipo_demanda, $permitidos)) {
  echo "⚠️ Tipo de demanda no permitido.";
  exit;
}

// 👉 Validar formato de fecha yyyy-mm-dd
function formatoValido($fecha) {
  return preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha);
}

if (($fecha_inicio && !formatoValido($fecha_inicio)) || ($fecha_fin && !formatoValido($fecha_fin))) {
  echo "⚠️ Las fechas deben estar en formato yyyy-mm-dd. Ej: 2025-07-03";
  exit;
}

// 👉 Construir consulta SQL
$consulta = "
  SELECT 
    nro_proceso, 
    fecha_admision, 
    demanda, 
    tipo_proceso, 
    demandante, 
    demandado, 
    sustanciador, 
    instancia, 
    estado 
  FROM radicador 
  WHERE 1=1
";

if ($tipo_demanda !== 'TODOS') {
  $demanda_sanitizada = mysqli_real_escape_string($conexion, $tipo_demanda);
  $consulta .= " AND demanda = '$demanda_sanitizada'";
}

if ($fecha_inicio && $fecha_fin) {
  $consulta .= " AND fecha_admision BETWEEN '$fecha_inicio' AND '$fecha_fin'";
}

$consulta .= " ORDER BY nro_proceso ASC";

$resultado = mysqli_query($conexion, $consulta);

// 🧾 Crear archivo Excel
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Procesos");

// 📋 Encabezados
$encabezados = [
  'Nro. Proceso',
  'Fecha Admisión',
  'Demanda',
  'Tipo Proceso',
  'Demandante',
  'Demandado',
  'Sustanciador',
  'Instancia',
  'Estado'
];
$sheet->fromArray($encabezados, null, 'A1');

// 🧩 Llenar los datos
$fila = 2;
while ($row = mysqli_fetch_assoc($resultado)) {
  $sheet->fromArray(array_values($row), null, 'A' . $fila++);
}

// 📤 Preparar descarga
$nombre_archivo = "procesos_" . strtolower($tipo_demanda) . ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$nombre_archivo\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;