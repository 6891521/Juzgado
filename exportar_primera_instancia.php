<?php
/**
 * exportar_primera_instancia.php
 * Exporta los datos de Primera y Única Instancia Civil Oralidad a Excel (.xlsx)
 * usando PhpSpreadsheet (instalado via composer o disponible en el servidor).
 * Si no está disponible, genera un CSV descargable como alternativa.
 */

// ── Conexión ──────────────────────────────────────────────────────────────────
$conn = new mysqli("localhost", "root", "", "juzgado");
if ($conn->connect_error) die("Error BD: ".$conn->connect_error);
$conn->set_charset("utf8");

$anio = isset($_GET['anio']) && is_numeric($_GET['anio']) ? (int)$_GET['anio'] : (int)date('Y');
$tri  = isset($_GET['tri'])  && is_numeric($_GET['tri'])  ? max(1,min(4,(int)$_GET['tri'])) : (int)ceil(date('n')/3);

// Tipos de proceso
$tipos_proceso = [
    'DECLARATIVOS VERBAL PERTENENCIA'            => 'Declarativos-Verbal-Pertenencia',
    'DECLARATIVOS VERBAL SERVIDUMBRES'           => 'Declarativos-Verbal-Servidumbres',
    'DECLARATIVOS VERBAL IMPUGNACION ACTAS'      => 'Declarativos-Verbal-Impugnación de Actas Asambleas/Juntas',
    'DECLARATIVOS VERBAL BIENES VACANTES'        => 'Declarativo-Verbal-Declaración de Bienes Vacantes o Mostrencos',
    'DECLARATIVOS ESPECIALES DIVISORIO'          => 'Declarativos-Especiales-Divisorio',
    'DECLARATIVOS ESPECIALES EXPROPIACION'       => 'Declarativos-Especiales-Expropiación',
    'DECLARATIVOS ESPECIALES DESLINDE'           => 'Declarativos-Especiales-Deslinde y Amojonamiento',
    'EJECUTIVOS'                                 => 'Ejecutivos',
    'EJECUTIVOS CON GARANTIA REAL'               => 'Ejecutivos con Garantía Real',
    'RESPONSABILIDAD MEDICA'                     => 'Responsabilidad Médica',
    'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL'     => 'Responsabilidad Civil Extracontractual',
    'RESPONSABILIDAD CIVIL CONTRACTUAL'          => 'Responsabilidad Civil Contractual',
    'INSOLVENCIA PERSONA NATURAL'                => 'Insolvencia de la Persona Natural',
    'INSOLVENCIA SOCIEDADES'                     => 'Insolvencia de Sociedades',
    'LIQUIDACION SOCIEDADES REORGANIZACION'      => 'Liquidación Sociedades – Incumplimiento Acuerdo Reorganización',
    'LIQUIDACION DISOLUCION NULIDAD'             => 'Liquidación – Disolución, Nulidad y Liquidación Sociedades',
    'LIQUIDACION OTROS'                          => 'Procesos de Liquidación – Otros',
    'JURISDICCION VOLUNTARIA'                    => 'Procesos de Jurisdicción Voluntaria',
    'COMPETENCIA DESLEAL'                        => 'Competencia Desleal',
    'PROTECCION DERECHO CONSUMIDOR'              => 'Procesos de Protección de Derecho al Consumidor',
    'CONCILIACION EXTRAJUDICIAL'                 => 'Conciliación Extrajudicial',
    'OTROS PROCESOS'                             => 'Otros Procesos',
];

// Columnas del formulario en orden exacto
$columnas = [
    ['k'=>'inv_ini_con_tramite',      'label'=>'Inv.Ini Con Trámite',         'g'=>'INVENTARIO INICIAL'],
    ['k'=>'inv_ini_sin_tramite',      'label'=>'Inv.Ini Sin Trámite',         'g'=>'INVENTARIO INICIAL'],
    ['k'=>'e_reparto',                'label'=>'Por Reparto',                 'g'=>'ENTRADAS'],
    ['k'=>'e_descongestion',          'label'=>'Descongestión',               'g'=>'ENTRADAS'],
    ['k'=>'e_reingreso',              'label'=>'Reingreso',                   'g'=>'ENTRADAS'],
    ['k'=>'e_cambio_radicacion',      'label'=>'Ingreso Cambio Radicación',   'g'=>'ENTRADAS'],
    ['k'=>'e_perdida_competencia',    'label'=>'Ingreso Pérdida Competencia', 'g'=>'ENTRADAS'],
    ['k'=>'e_renovar_actuaciones',    'label'=>'Renovar Actuaciones',         'g'=>'ENTRADAS'],
    ['k'=>'e_otros_despachos',        'label'=>'Otros Despachos',             'g'=>'ENTRADAS'],
    ['k'=>'e_otras_no_efectivas',     'label'=>'Otras No Efectivas',          'g'=>'ENTRADAS'],
    ['k'=>'reactivados',              'label'=>'Proc. Reactivados',           'g'=>'REACTIVADOS'],
    ['k'=>'s_descongestion',          'label'=>'Para Descongestión',          'g'=>'SALIDAS'],
    ['k'=>'s_remitidos',              'label'=>'Remitidos Despachos',         'g'=>'SALIDAS'],
    ['k'=>'s_rechazados',             'label'=>'Rechazados/Retirados',        'g'=>'SALIDAS'],
    ['k'=>'s_autos_pago',             'label'=>'Autos - Pago',                'g'=>'SALIDAS'],
    ['k'=>'s_autos_transaccion',      'label'=>'Autos - Transacción',         'g'=>'SALIDAS'],
    ['k'=>'s_conc_judicial',          'label'=>'Conc. Judicial',              'g'=>'SALIDAS'],
    ['k'=>'s_desistimiento',          'label'=>'Desistimiento',               'g'=>'SALIDAS'],
    ['k'=>'s_desistimiento_tacito',   'label'=>'Desist. Tácito',              'g'=>'SALIDAS'],
    ['k'=>'s_seguir_ejecucion',       'label'=>'Seguir Ejecución',            'g'=>'SALIDAS'],
    ['k'=>'s_sentencias',             'label'=>'Sentencias',                  'g'=>'SALIDAS'],
    ['k'=>'s_salida_cambio_rad',      'label'=>'Salida Cambio Radicación',    'g'=>'SALIDAS'],
    ['k'=>'s_salida_perdida_comp',    'label'=>'Salida Pérd. Competencia',    'g'=>'SALIDAS'],
    ['k'=>'s_conc_extrajud_aprueba',  'label'=>'Conc. Extra Aprueba',         'g'=>'SALIDAS'],
    ['k'=>'s_conc_extrajud_imprueba', 'label'=>'Conc. Extra Imprueba',        'g'=>'SALIDAS'],
    ['k'=>'s_otras_terminaciones',    'label'=>'Otras Terminaciones',         'g'=>'SALIDAS'],
    ['k'=>'s_otras_no_efectivas',     'label'=>'Otras No Efectivas',          'g'=>'SALIDAS'],
    ['k'=>'acumulados',               'label'=>'Proc. Acumulados',            'g'=>'OTROS'],
    ['k'=>'sin_tramite_periodo',      'label'=>'Sin Trámite en Periodo',      'g'=>'OTROS'],
    ['k'=>'inv_fin_con_tramite',      'label'=>'Inv.Fin Con Trámite',         'g'=>'INV.FINAL'],
    ['k'=>'inv_fin_sin_tramite',      'label'=>'Inv.Fin Sin Trámite',         'g'=>'INV.FINAL'],
    ['k'=>'sentencias_escritas_orales','label'=>'Sent. Escritas en Orales',   'g'=>'INFORMATIVOS'],
    ['k'=>'procesos_para_fallo',      'label'=>'Procesos para Fallo',         'g'=>'INFORMATIVOS'],
];

// Cargar datos de BD
$datos = [];
$res = $conn->query("SELECT * FROM sierju_primera_instancia WHERE anio=$anio AND trimestre=$tri");
$fecha_ini=''; $fecha_fin='';
if ($res) {
    while ($r=$res->fetch_assoc()) {
        $datos[$r['tipo_proceso']] = $r;
        if (!$fecha_ini && $r['fecha_inicio']) $fecha_ini = date('d/m/Y', strtotime($r['fecha_inicio']));
        if (!$fecha_fin && $r['fecha_fin'])    $fecha_fin = date('d/m/Y', strtotime($r['fecha_fin']));
    }
}

// ── Intentar PhpSpreadsheet (si está instalado) ───────────────────────────────
$autoload_paths = [
    __DIR__.'/vendor/autoload.php',
    dirname(__DIR__).'/vendor/autoload.php',
    '/var/www/html/vendor/autoload.php',
];
$has_spreadsheet = false;
foreach ($autoload_paths as $ap) {
    if (file_exists($ap)) { require_once $ap; $has_spreadsheet = true; break; }
}

if ($has_spreadsheet && class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
    exportXLSX($anio, $tri, $fecha_ini, $fecha_fin, $tipos_proceso, $columnas, $datos);
} else {
    exportCSV($anio, $tri, $fecha_ini, $fecha_fin, $tipos_proceso, $columnas, $datos);
}
$conn->close();

// ── Exportar XLSX ─────────────────────────────────────────────────────────────
function exportXLSX($anio,$tri,$fi,$ff,$tipos,$cols,$datos) {
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
    use PhpOffice\PhpSpreadsheet\Style\Fill;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;

    $tri_labels=[1=>'Enero-Marzo',2=>'Abril-Junio',3=>'Julio-Septiembre',4=>'Octubre-Diciembre'];
    $ss = new Spreadsheet();
    $ws = $ss->getActiveSheet();
    $ws->setTitle("Civil Oral T{$tri}-{$anio}");

    // Encabezado
    $ws->setCellValue('A1','SIERJU – Primera y Única Instancia Civil Oralidad');
    $ws->mergeCells('A1:'.chr(65+count($cols)).'1');
    $ws->getStyle('A1')->getFont()->setBold(true)->setSize(13);
    $ws->setCellValue('A2',"Periodo: T{$tri} ({$tri_labels[$tri]}) {$anio}   |   Desde: {$fi}   Hasta: {$ff}");
    $ws->mergeCells('A2:'.chr(65+count($cols)).'2');

    // Fila grupo
    $row=3; $col=2;
    $grupo_ant=''; $span=0; $grupos=[];
    foreach ($cols as $c) {
        if ($c['g']!==$grupo_ant) { if ($span>0) $grupos[]=[$grupo_ant,$span]; $span=1; $grupo_ant=$c['g']; }
        else $span++;
    }
    $grupos[]=[$grupo_ant,$span];

    $gcol=2;
    foreach ($grupos as [$g,$s]) {
        $from=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($gcol);
        $to=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($gcol+$s-1);
        $ws->mergeCells("{$from}3:{$to}3");
        $ws->setCellValue("{$from}3",$g);
        $gcol+=$s;
    }

    // Sub-columnas
    $ws->setCellValue('A3','TIPOS DE PROCESO');
    $ws->mergeCells('A3:A4');
    $col=2;
    foreach ($cols as $c) {
        $addr=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col).'4';
        $ws->setCellValue($addr,$c['label']);
        $col++;
    }

    // Datos
    $row=5; $totals=array_fill_keys(array_column($cols,'k'),0);
    foreach ($tipos as $tp_key=>$tp_label) {
        $rd=$datos[$tp_key]??[];
        $ws->setCellValue('A'.$row,$tp_label);
        $col=2;
        foreach ($cols as $c) {
            $v=(int)($rd[$c['k']]??0);
            $addr=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col).$row;
            $ws->setCellValue($addr,$v);
            $totals[$c['k']]+=$v;
            $col++;
        }
        $row++;
    }

    // Fila totales
    $ws->setCellValue('A'.$row,'TOTAL');
    $col=2;
    foreach ($cols as $c) {
        $addr=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col).$row;
        $ws->setCellValue($addr,$totals[$c['k']]);
        $col++;
    }

    // Estilos básicos
    $ws->getStyle('A3:'.chr(65+count($cols)).'4')->getFont()->setBold(true);
    $ws->getStyle('A'.$row.':'.chr(65+count($cols)).$row)->getFont()->setBold(true);
    $ws->getStyle('A'.$row.':'.chr(65+count($cols)).$row)
       ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF1A3A5C');
    $ws->getStyle('A'.$row.':'.chr(65+count($cols)).$row)->getFont()->getColor()->setARGB('FFFFFFFF');
    $ws->getColumnDimension('A')->setWidth(35);

    // Descargar
    $filename="SIERJU_CivilOral_T{$tri}_{$anio}.xlsx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment;filename=\"$filename\"");
    header('Cache-Control: max-age=0');
    $writer = new Xlsx($ss);
    $writer->save('php://output');
    exit;
}

// ── Exportar CSV (fallback) ───────────────────────────────────────────────────
function exportCSV($anio,$tri,$fi,$ff,$tipos,$cols,$datos) {
    $tri_labels=[1=>'Enero-Marzo',2=>'Abril-Junio',3=>'Julio-Septiembre',4=>'Octubre-Diciembre'];
    $filename="SIERJU_CivilOral_T{$tri}_{$anio}.csv";
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment;filename=\"$filename\"");
    $out=fopen('php://output','w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8

    // Info general
    fputcsv($out,["SIERJU – Primera y Única Instancia Civil Oralidad"]);
    fputcsv($out,["Periodo: T{$tri} ({$tri_labels[$tri]}) {$anio}","Desde: {$fi}","Hasta: {$ff}"]);
    fputcsv($out,[]);

    // Encabezados
    $header=["TIPOS DE PROCESO"];
    foreach ($cols as $c) $header[]=$c['label'];
    fputcsv($out,$header);

    // Datos
    $totals=array_fill_keys(array_column($cols,'k'),0);
    foreach ($tipos as $tp_key=>$tp_label) {
        $rd=$datos[$tp_key]??[];
        $fila=[$tp_label];
        foreach ($cols as $c) {
            $v=(int)($rd[$c['k']]??0);
            $fila[]=$v;
            $totals[$c['k']]+=$v;
        }
        fputcsv($out,$fila);
    }

    // Totales
    $tfila=['TOTAL'];
    foreach ($cols as $c) $tfila[]=$totals[$c['k']];
    fputcsv($out,$tfila);
    fclose($out);
    exit;
}
