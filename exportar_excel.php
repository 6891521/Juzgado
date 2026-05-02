<?php
require 'vendor/autoload.php';
include("conexion.php");

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';

if (!$desde || !$hasta) {
  die("Debe especificar el número de proceso inicial y final.");
}

$stmt = $conexion->prepare("SELECT * FROM radicador WHERE nro_proceso BETWEEN ? AND ? ORDER BY nro_proceso ASC");
$stmt->bind_param("ss", $desde, $hasta);
$stmt->execute();
$resultado = $stmt->get_result();

$spreadsheet = new Spreadsheet();
$hoja = $spreadsheet->getActiveSheet();
$hoja->setTitle("Radicador");

$columnas = ['N° Proceso', 'Fecha Admisión', 'Demanda', 'Tipo Proceso', 'Demandante', 'Demandado', 'Sustanciador', 'Instancia', 'Estado'];
$hoja->fromArray($columnas, null, 'A1');

$fila = 2;
while ($registro = $resultado->fetch_assoc()) {
  $hoja->fromArray([
    $registro['nro_proceso'],
    $registro['fecha_admision'],
    $registro['demanda'],
    $registro['tipo_proceso'],
    $registro['demandante'],
    $registro['demandado'],
    $registro['sustanciador'],
    $registro['instancia'],
    $registro['estado']
  ], null, 'A' . $fila);
  $fila++;
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="radicador_exportado.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;