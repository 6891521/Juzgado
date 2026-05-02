<?php
/**
 * cargar_reporte_primera_instancia.php
 * SIERJU – PRIMERA Y ÚNICA INSTANCIA CIVIL ORALIDAD
 *
 * LÓGICA CORREGIDA:
 * ─────────────────────────────────────────────────────────────────────────
 *  SALDO INICIAL  → inv_fin del trimestre ANTERIOR en sierju_primera_instancia
 *  ENTRADAS       → tabla RADICADOR  (cuenta nro_proceso por tipo_proceso
 *                   filtrado por fecha_radicacion + demanda='CIVIL')
 *                   Si radicador no tiene fecha, quedan en 0 para digitar manual.
 *  SALIDAS        → tabla REGISTRO_AUTOS  (fecha_auto entre fechas del periodo
 *                   + demanda='CIVIL' + instancia='PRIMERA')
 *                   El campo actuacion se mapea a cada columna de salida.
 *  INV. FINAL     → calculado automáticamente en JS
 * ─────────────────────────────────────────────────────────────────────────
 */

session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
date_default_timezone_set('America/Bogota');

$conn = new mysqli("localhost", "root", "", "juzgado");
if ($conn->connect_error) die("<div class='alert alert-danger'>Error BD: ".$conn->connect_error."</div>");
$conn->set_charset("utf8");

// ── Crear tabla ───────────────────────────────────────────────────────────────
$conn->query("
CREATE TABLE IF NOT EXISTS `sierju_primera_instancia` (
    `id`                       INT AUTO_INCREMENT PRIMARY KEY,
    `anio`                     SMALLINT NOT NULL,
    `trimestre`                TINYINT  NOT NULL,
    `fecha_inicio`             DATE     DEFAULT NULL,
    `fecha_fin`                DATE     DEFAULT NULL,
    `tipo_proceso`             VARCHAR(150) NOT NULL,
    `inv_ini_con_tramite`      INT DEFAULT 0,
    `inv_ini_sin_tramite`      INT DEFAULT 0,
    `e_reparto`                INT DEFAULT 0,
    `e_descongestion`          INT DEFAULT 0,
    `e_reingreso`              INT DEFAULT 0,
    `e_cambio_radicacion`      INT DEFAULT 0,
    `e_perdida_competencia`    INT DEFAULT 0,
    `e_renovar_actuaciones`    INT DEFAULT 0,
    `e_otros_despachos`        INT DEFAULT 0,
    `e_otras_no_efectivas`     INT DEFAULT 0,
    `reactivados`              INT DEFAULT 0,
    `s_descongestion`          INT DEFAULT 0,
    `s_remitidos`              INT DEFAULT 0,
    `s_rechazados`             INT DEFAULT 0,
    `s_autos_pago`             INT DEFAULT 0,
    `s_autos_transaccion`      INT DEFAULT 0,
    `s_conc_judicial`          INT DEFAULT 0,
    `s_desistimiento`          INT DEFAULT 0,
    `s_desistimiento_tacito`   INT DEFAULT 0,
    `s_seguir_ejecucion`       INT DEFAULT 0,
    `s_sentencias`             INT DEFAULT 0,
    `s_salida_cambio_rad`      INT DEFAULT 0,
    `s_salida_perdida_comp`    INT DEFAULT 0,
    `s_conc_extrajud_aprueba`  INT DEFAULT 0,
    `s_conc_extrajud_imprueba` INT DEFAULT 0,
    `s_otras_no_efectivas`     INT DEFAULT 0,
    `s_otras_terminaciones`    INT DEFAULT 0,
    `acumulados`               INT DEFAULT 0,
    `sin_tramite_periodo`      INT DEFAULT 0,
    `inv_fin_con_tramite`      INT DEFAULT 0,
    `inv_fin_sin_tramite`      INT DEFAULT 0,
    `sentencias_escritas_orales` INT DEFAULT 0,
    `procesos_para_fallo`      INT DEFAULT 0,
    `fecha_registro`           DATETIME DEFAULT CURRENT_TIMESTAMP,
    `fecha_actualizacion`      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_periodo_proceso` (`anio`, `trimestre`, `tipo_proceso`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// Agregar columnas faltantes (instalaciones previas)
$existing_cols = [];
$rc = $conn->query("SHOW COLUMNS FROM sierju_primera_instancia");
if ($rc) while ($r = $rc->fetch_assoc()) $existing_cols[] = $r['Field'];
foreach (['e_cambio_radicacion'=>'INT DEFAULT 0','e_perdida_competencia'=>'INT DEFAULT 0',
          's_salida_cambio_rad'=>'INT DEFAULT 0','s_salida_perdida_comp'=>'INT DEFAULT 0',
          'fecha_inicio'=>'DATE DEFAULT NULL','fecha_fin'=>'DATE DEFAULT NULL'] as $col=>$def)
    if (!in_array($col,$existing_cols)) $conn->query("ALTER TABLE sierju_primera_instancia ADD COLUMN `$col` $def");

// ── Helpers ───────────────────────────────────────────────────────────────────
function tri_label($t) {
    return match((int)$t) {
        1=>'Enero – Marzo', 2=>'Abril – Junio',
        3=>'Julio – Septiembre', 4=>'Octubre – Diciembre', default=>"T$t"
    };
}
function tri_anterior($a,$t) { return $t==1 ? [(int)$a-1,4] : [(int)$a,(int)$t-1]; }
function parse_fecha($f) {
    $f = trim($f??'');
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/',$f,$m)) return "{$m[3]}-{$m[2]}-{$m[1]}";
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/',$f)) return $f;
    return null;
}
function fecha_es($d) { return $d ? date('d/m/Y',strtotime($d)) : ''; }

// Mapeo actuacion → columna de salida SIERJU
function mapear_actuacion(string $act): string {
    $a = mb_strtoupper(trim($act));
    if (str_contains($a,'SENTENCIA'))                                               return 's_sentencias';
    if (str_contains($a,'DESISTIMIENTO TACITO')||str_contains($a,'DESISTIMIENTO TÁCITO')) return 's_desistimiento_tacito';
    if (str_contains($a,'DESISTIMIENTO'))                                           return 's_desistimiento';
    if (str_contains($a,'PAGO'))                                                    return 's_autos_pago';
    if (str_contains($a,'TRANSACC'))                                                return 's_autos_transaccion';
    if (str_contains($a,'CONCILIACION JUDICIAL')||str_contains($a,'CONCILIACIÓN JUDICIAL')) return 's_conc_judicial';
    if (str_contains($a,'APRUEBA CONCILIAC'))                                       return 's_conc_extrajud_aprueba';
    if (str_contains($a,'IMPRUEBA CONCILIAC'))                                      return 's_conc_extrajud_imprueba';
    if (str_contains($a,'SEGUIR EJECUCION')||str_contains($a,'SEGUIR EJECUCIÓN'))  return 's_seguir_ejecucion';
    if (str_contains($a,'RECHAZ')||str_contains($a,'RETIR'))                       return 's_rechazados';
    if (str_contains($a,'REMITI')||str_contains($a,'TRASLAD'))                     return 's_remitidos';
    if (str_contains($a,'DESCONGESTION')||str_contains($a,'DESCONGESTIÓN'))        return 's_descongestion';
    if (str_contains($a,'CAMBIO') && str_contains($a,'RADICAC'))                   return 's_salida_cambio_rad';
    if (str_contains($a,'PERDIDA') && str_contains($a,'COMPETENCIA'))              return 's_salida_perdida_comp';
    if (str_contains($a,'NO EFECTIV'))                                              return 's_otras_no_efectivas';
    return 's_otras_terminaciones';
}

// ── Tipos de proceso  ─────────────────────────────────────────────────────────
// CLAVE = valor exacto en radicador.tipo_proceso y registro_autos.tipo_proceso
$tipos_proceso = [
    'DECLARATIVOS VERBAL PERTENENCIA'                                          => 'Declarativos Verbal Pertenencia',
    'DECLARATIVOS VERBAL SERVIDUMBRES'                                         => 'Declarativos Verbal Servidumbres',
    'DECLARATIVOS VERBAL-IMPUGNACION DE ACTAS DE ASAMBLEA JUNTAS DIRECTIVAS O DE SOCIOS' => 'Declarativos Verbal-Impugnación Actas Asamblea/Juntas',
    'DECLARATIVOS VERBAL DECLARACION DE BIENES VACANTES O MOSTRENCOS'         => 'Declarativos Verbal-Bienes Vacantes o Mostrencos',
    'DECLARATIVOS ESPECIALES DIVISORIO'                                        => 'Declarativos Especiales Divisorio',
    'DECLARATIVOS ESPECIALES EXPROPIACION'                                     => 'Declarativos Especiales Expropiación',
    'DECLARATIVOS ESPECIALES DESLINDE Y AMOJONAMIENTO'                         => 'Declarativos Especiales Deslinde y Amojonamiento',
    'EJECUTIVO SINGULAR'                                                       => 'Ejecutivo Singular',
    'EJECUTIVOS CON GARANTIA REAL'                                             => 'Ejecutivos con Garantía Real',
    'RESPONSABILIDAD MEDICA'                                                   => 'Responsabilidad Médica',
    'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL'                                   => 'Responsabilidad Civil Extracontractual',
    'RESPONSABILIDAD CIVIL CONTRACTUAL'                                        => 'Responsabilidad Civil Contractual',
    'RESOLUCION DE CONTRATO'                                                   => 'Resolución de Contrato',
    'INSOLVENCIA DE LA PERSONA NATURAL'                                        => 'Insolvencia de la Persona Natural',
    'INSOLVENCIA DE SOCIEDADES'                                                => 'Insolvencia de Sociedades',
    'PROCESOS DE LIQUIDACION - LIQUIDACION DE SOCIEDADES'                      => 'Liquidación de Sociedades',
    'PROCESOS DE LIQUIDACION - DISOLUCION, NULIDAD Y LIQUIDACION DE SOCIEDADES'=> 'Liquidación – Disolución, Nulidad y Liquidación',
    'PROCESOS DE LIQUIDACION - OTROS'                                          => 'Procesos de Liquidación – Otros',
    'PROCESOS DE JURISDICCION VOLUNTARIA'                                      => 'Procesos de Jurisdicción Voluntaria',
    'COMPETENCIA DESLEAL'                                                      => 'Competencia Desleal',
    'PROCESOS DE PROTECCION DE DERECHO AL CONSUMIDOR'                          => 'Protección Derecho al Consumidor',
    'DECLARATORIA DE AUSENCIA POR DESAPARICION FORZADA'                        => 'Declaratoria de Ausencia por Desaparición Forzada',
    'CONCILIACION EXTRAJUDICIAL'                                               => 'Conciliación Extrajudicial',
    'OTROS PROCESOS'                                                           => 'Otros Procesos',
];

// ── Columnas del formulario ───────────────────────────────────────────────────
$columnas = [
    ['k'=>'inv_ini_con_tramite',       'label'=>'Con Trámite',              'tipo'=>'ini',    'g'=>'INV.INICIAL'],
    ['k'=>'inv_ini_sin_tramite',       'label'=>'Sin Trámite',              'tipo'=>'ini',    'g'=>'INV.INICIAL'],
    ['k'=>'e_reparto',                 'label'=>'Por Reparto',              'tipo'=>'e_ef',   'g'=>'ENTRADAS'],
    ['k'=>'e_descongestion',           'label'=>'Descongestión',            'tipo'=>'e_ef',   'g'=>'ENTRADAS'],
    ['k'=>'e_reingreso',               'label'=>'Reingreso',                'tipo'=>'e_ef',   'g'=>'ENTRADAS'],
    ['k'=>'e_cambio_radicacion',       'label'=>'Cambio Radicación',        'tipo'=>'e_ef',   'g'=>'ENTRADAS'],
    ['k'=>'e_perdida_competencia',     'label'=>'Pérd. Competencia',        'tipo'=>'e_ef',   'g'=>'ENTRADAS'],
    ['k'=>'e_renovar_actuaciones',     'label'=>'Renovar Actuaciones',      'tipo'=>'e_ef',   'g'=>'ENTRADAS'],
    ['k'=>'e_otros_despachos',         'label'=>'Otros Despachos',          'tipo'=>'e_ef',   'g'=>'ENTRADAS'],
    ['k'=>'e_otras_no_efectivas',      'label'=>'Otras No Efectivas',       'tipo'=>'e_ne',   'g'=>'ENTRADAS'],
    ['k'=>'reactivados',               'label'=>'Reactivados',              'tipo'=>'reac',   'g'=>'REACTIVADOS'],
    ['k'=>'s_descongestion',           'label'=>'Para Descongestión',       'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_remitidos',               'label'=>'Remitidos',                'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_rechazados',              'label'=>'Rechazados/Retirados',     'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_autos_pago',              'label'=>'Autos – Pago',             'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_autos_transaccion',       'label'=>'Autos – Transacción',      'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_conc_judicial',           'label'=>'Conc. Judicial',           'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_desistimiento',           'label'=>'Desistimiento',            'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_desistimiento_tacito',    'label'=>'Desist. Tácito',           'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_seguir_ejecucion',        'label'=>'Seguir Ejecución',         'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_sentencias',              'label'=>'Sentencias',               'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_salida_cambio_rad',       'label'=>'Salida Cambio Rad.',       'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_salida_perdida_comp',     'label'=>'Salida Pérd. Comp.',       'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_conc_extrajud_aprueba',   'label'=>'Conc.Extra Aprueba',       'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_conc_extrajud_imprueba',  'label'=>'Conc.Extra Imprueba',      'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_otras_terminaciones',     'label'=>'Otras Terminaciones',      'tipo'=>'s_ef',   'g'=>'SALIDAS'],
    ['k'=>'s_otras_no_efectivas',      'label'=>'Otras No Efectivas',       'tipo'=>'s_ne',   'g'=>'SALIDAS'],
    ['k'=>'acumulados',                'label'=>'Acumulados',               'tipo'=>'acum',   'g'=>'OTROS'],
    ['k'=>'sin_tramite_periodo',       'label'=>'Sin Trámite en Periodo',   'tipo'=>'st',     'g'=>'OTROS'],
    ['k'=>'inv_fin_con_tramite',       'label'=>'Con Trámite',              'tipo'=>'fin',    'g'=>'INV.FINAL'],
    ['k'=>'inv_fin_sin_tramite',       'label'=>'Sin Trámite',              'tipo'=>'fin',    'g'=>'INV.FINAL'],
    ['k'=>'sentencias_escritas_orales','label'=>'Sent. Escritas Orales',    'tipo'=>'info',   'g'=>'INFORMATIVOS'],
    ['k'=>'procesos_para_fallo',       'label'=>'Para Fallo',               'tipo'=>'info',   'g'=>'INFORMATIVOS'],
];
$campos_bd = array_column($columnas, 'k');

// ── PERIODO seleccionado ──────────────────────────────────────────────────────
$anio_actual = (int)date('Y');
$tri_actual  = (int)ceil(date('n') / 3);
$anio_min    = 2025;

// Leer periodo desde GET; default: T4 del año anterior (último trimestre cerrado)
$anio_def = $tri_actual === 1 ? $anio_actual - 1 : $anio_actual;
$tri_def  = $tri_actual === 1 ? 4 : $tri_actual - 1;

$anio_sel = (isset($_GET['anio']) && is_numeric($_GET['anio']))
            ? max($anio_min, (int)$_GET['anio'])
            : $anio_def;
$tri_sel  = (isset($_GET['tri']) && is_numeric($_GET['tri']))
            ? max(1, min(4, (int)$_GET['tri']))
            : $tri_def;

[$anio_ant, $tri_ant] = tri_anterior($anio_sel, $tri_sel);

// ── ACCIÓN: Limpiar periodo ───────────────────────────────────────────────────
if (isset($_GET['limpiar'])) {
    $al = (int)$_GET['limpiar_anio'];
    $tl = (int)$_GET['limpiar_tri'];
    $conn->query("DELETE FROM sierju_primera_instancia WHERE anio=$al AND trimestre=$tl");
    header("Location: cargar_reporte_primera_instancia.php?anio=$al&tri=$tl&limpiado=1");
    exit;
}

// ── ACCIÓN: Guardar ───────────────────────────────────────────────────────────
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_datos'])) {
    $ag = (int)$_POST['anio'];
    $tg = (int)$_POST['tri'];
    $fi = parse_fecha($_POST['fecha_inicio'] ?? '');
    $ff = parse_fecha($_POST['fecha_fin']    ?? '');

    $dup  = implode(',', array_map(fn($c) => "`$c`=VALUES(`$c`)", $campos_bd));
    $dup .= ',`fecha_inicio`=VALUES(`fecha_inicio`),`fecha_fin`=VALUES(`fecha_fin`)';
    $cols_sql = implode(',', array_map(fn($c) => "`$c`", $campos_bd));
    $ph       = implode(',', array_fill(0, count($campos_bd), '?'));

    $stmt = $conn->prepare("INSERT INTO sierju_primera_instancia
        (anio,trimestre,fecha_inicio,fecha_fin,$cols_sql)
        VALUES(?,?,?,?,$ph)
        ON DUPLICATE KEY UPDATE $dup");

    foreach ($_POST['datos'] ?? [] as $tipo => $vals) {
        $row = [$ag, $tg, $fi, $ff];
        foreach ($campos_bd as $c) $row[] = isset($vals[$c]) ? (int)$vals[$c] : 0;
        $stmt->bind_param('iiss' . str_repeat('i', count($campos_bd)), ...$row);
        $stmt->execute();
    }
    $stmt->close();
    header("Location: cargar_reporte_primera_instancia.php?anio=$ag&tri=$tg&ok=1");
    exit;
}

if (isset($_GET['ok']))       $msg = 'success';
if (isset($_GET['limpiado'])) $msg = 'limpiado';

// ── Cargar datos GUARDADOS del periodo ────────────────────────────────────────
$datos_guardados = [];
$res = $conn->query("SELECT * FROM sierju_primera_instancia WHERE anio=$anio_sel AND trimestre=$tri_sel");
if ($res) while ($r = $res->fetch_assoc()) $datos_guardados[$r['tipo_proceso']] = $r;
$tiene_guardado = !empty($datos_guardados);

// Fechas del periodo (desde datos guardados si existen)
$fecha_ini_val = '';
$fecha_fin_val = '';
if ($tiene_guardado) {
    $first = reset($datos_guardados);
    $fecha_ini_val = fecha_es($first['fecha_inicio']);
    $fecha_fin_val = fecha_es($first['fecha_fin']);
}

// ── 1. SALDO INICIAL desde trimestre anterior ─────────────────────────────────
$saldo_anterior = [];
$res_ant = $conn->query("
    SELECT tipo_proceso, inv_fin_con_tramite, inv_fin_sin_tramite
    FROM sierju_primera_instancia
    WHERE anio=$anio_ant AND trimestre=$tri_ant");
if ($res_ant) while ($r = $res_ant->fetch_assoc())
    $saldo_anterior[$r['tipo_proceso']] = [
        'con' => (int)$r['inv_fin_con_tramite'],
        'sin' => (int)$r['inv_fin_sin_tramite'],
    ];
$tiene_saldo_anterior = !empty($saldo_anterior);

// ── 2. ENTRADAS desde RADICADOR ──────────────────────────────────────────────
// Se importa SOLO cuando el usuario pulsa el botón (via AJAX).
// Aquí precargamos si ya hay datos guardados con fechas válidas.
$entradas_radicador = [];   // [tipo_proceso_upper => count]
$total_entradas_imp = 0;

$fi_db = parse_fecha($fecha_ini_val);
$ff_db = parse_fecha($fecha_fin_val);

if ($tiene_guardado && $fi_db && $ff_db) {
    // Campo fecha en radicador: se llama 'fecha_admision'
    $col_fecha_rad = 'fecha_admision';
    // Verificar que existe (por compatibilidad)
    $chk_fa = $conn->query("SHOW COLUMNS FROM radicador LIKE 'fecha_admision'");
    if (!$chk_fa || $chk_fa->num_rows === 0) {
        // Intentar otros nombres comunes
        foreach (['fecha_radicacion','fecha_ingreso','fecha','fecha_registro'] as $cf) {
            $chk2 = $conn->query("SHOW COLUMNS FROM radicador LIKE '$cf'");
            if ($chk2 && $chk2->num_rows > 0) { $col_fecha_rad = $cf; break; }
        }
    }
    if ($col_fecha_rad) {
        // Verificar filtro instancia en radicador
    $col_inst_rad = '';
    $chk_ir = $conn->query("SELECT DISTINCT UPPER(TRIM(instancia)) iv FROM radicador WHERE fecha_admision BETWEEN '$fi_db' AND '$ff_db' LIMIT 10");
    if ($chk_ir) { while($r=$chk_ir->fetch_assoc()) if(str_contains($r['iv'],'PRIMERA')){$col_inst_rad="AND UPPER(TRIM(instancia)) LIKE 'PRIMERA%'";break;} }

    $sql_r = "SELECT UPPER(TRIM(tipo_proceso)) AS tp,
                      UPPER(TRIM(entrada))      AS entrada_tipo,
                      COUNT(*)                  AS total
               FROM radicador
               WHERE $col_fecha_rad BETWEEN ? AND ?
               AND UPPER(TRIM(demanda)) = 'CIVIL'
               $col_inst_rad
               GROUP BY UPPER(TRIM(tipo_proceso)), UPPER(TRIM(entrada))";
    $st = $conn->prepare($sql_r);
    if ($st) {
        $st->bind_param('ss', $fi_db, $ff_db);
        $st->execute();
        $rr = $st->get_result();
        while ($r = $rr->fetch_assoc()) {
            $tp  = $r['tp'];
            $ent = $r['entrada_tipo'];
            $cnt = (int)$r['total'];
            // Mapear tipo de entrada a columna
            $col_e = 'e_reparto';
            if (str_contains($ent,'DESCONGESTI'))     $col_e='e_descongestion';
            elseif (str_contains($ent,'REINGRESO'))   $col_e='e_reingreso';
            elseif (str_contains($ent,'CAMBIO'))      $col_e='e_cambio_radicacion';
            elseif (str_contains($ent,'PERDIDA')||str_contains($ent,'PÉRDIDA')) $col_e='e_perdida_competencia';
            elseif (str_contains($ent,'RENOVAR'))     $col_e='e_renovar_actuaciones';
            elseif (str_contains($ent,'OTRO')&&str_contains($ent,'DESPACHO'))  $col_e='e_otros_despachos';
            elseif (str_contains($ent,'NO EFECTIV'))  $col_e='e_otras_no_efectivas';
            if (!isset($entradas_radicador[$tp])) $entradas_radicador[$tp]=[];
            $entradas_radicador[$tp][$col_e] = ($entradas_radicador[$tp][$col_e]??0)+$cnt;
            $total_entradas_imp += $cnt;
        }
        $st->close();
    }
    }
}

// ── 3. SALIDAS desde REGISTRO_AUTOS ──────────────────────────────────────────
$salidas_autos    = [];   // [tipo_proceso_upper][columna] => count
$total_salidas_imp = 0;

if ($tiene_guardado && $fi_db && $ff_db) {
    $sql_a = "SELECT UPPER(TRIM(tipo_proceso)) as tp, actuacion, COUNT(*) as total
              FROM registro_autos
              WHERE fecha_auto BETWEEN ? AND ?
              AND UPPER(TRIM(demanda)) = 'CIVIL'
              AND UPPER(TRIM(instancia)) LIKE 'PRIMERA%'
              GROUP BY UPPER(TRIM(tipo_proceso)), actuacion";
    $st2 = $conn->prepare($sql_a);
    if ($st2) {
        $st2->bind_param('ss', $fi_db, $ff_db);
        $st2->execute();
        $ra = $st2->get_result();
        while ($r = $ra->fetch_assoc()) {
            $tp  = $r['tp'];
            $col = mapear_actuacion($r['actuacion']);
            if (!isset($salidas_autos[$tp])) $salidas_autos[$tp] = [];
            $salidas_autos[$tp][$col] = ($salidas_autos[$tp][$col] ?? 0) + (int)$r['total'];
            $total_salidas_imp += (int)$r['total'];
        }
        $st2->close();
    }
}

// ── HISTORIAL de todos los periodos guardados ─────────────────────────────────
$historial = [];
$rh = $conn->query("
    SELECT anio, trimestre,
           MIN(fecha_inicio) fi, MIN(fecha_fin) ff,
           SUM(inv_ini_con_tramite+inv_ini_sin_tramite)          ini,
           SUM(e_reparto+e_descongestion+e_reingreso
               +e_cambio_radicacion+e_perdida_competencia
               +e_renovar_actuaciones+e_otros_despachos)         ent,
           SUM(s_sentencias+s_autos_pago+s_autos_transaccion
               +s_conc_judicial+s_desistimiento+s_desistimiento_tacito
               +s_seguir_ejecucion+s_rechazados+s_remitidos
               +s_descongestion+s_salida_cambio_rad+s_salida_perdida_comp
               +s_conc_extrajud_aprueba+s_conc_extrajud_imprueba
               +s_otras_terminaciones)                           sal,
           SUM(inv_fin_con_tramite+inv_fin_sin_tramite)           fin
    FROM sierju_primera_instancia
    GROUP BY anio, trimestre
    ORDER BY anio DESC, trimestre DESC");
if ($rh) while ($r = $rh->fetch_assoc()) $historial[] = $r;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>SIERJU – Primera y Única Instancia Civil Oralidad</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<style>
:root{--azul:#1F4E79;--verde:#1a7a3c;--rojo:#6b1a1a;}
body{background:#f0f4f8;font-size:.82rem;}
.hdr{background:linear-gradient(135deg,var(--azul),#2e6da4);color:#fff;padding:12px 20px;border-radius:8px;}
.card-side{border-left:4px solid var(--azul);}
.hist-row{cursor:pointer;transition:background .12s;}
.hist-row:hover td{background:#dbeeff!important;}
.hist-row.activo td{background:#bbd8ff!important;font-weight:700;}

/* Fechas */
.bloque-fechas{background:#e8f0fe;border:1px solid #b0ccf8;border-radius:6px;padding:8px 14px;}
.inp-fecha{width:128px;font-size:.82rem;border:1px solid #93b8f0;border-radius:4px;
  padding:3px 8px;text-align:center;transition:all .2s;}
.inp-fecha:focus{border-color:var(--azul);box-shadow:0 0 0 2px rgba(31,78,121,.18);outline:none;}
.inp-fecha.ok{background:#d0e8ff;font-weight:600;color:#12315a;border-color:#4a90d9;}
.inp-fecha.err{background:#ffe0e0;border-color:#dc3545;}

/* Tabla */
.tbl-scroll{overflow:auto;max-height:58vh;}
#tblForm{border-collapse:collapse;white-space:nowrap;}
#tblForm th,#tblForm td{border:1px solid #c0d4e8;padding:2px 3px;vertical-align:middle;}
#tblForm thead tr.tr-g th{position:sticky;top:0;z-index:8;color:#fff;
  font-size:.67rem;font-weight:700;text-align:center;padding:4px 2px;letter-spacing:.02em;}
#tblForm thead tr.tr-s th{position:sticky;top:25px;z-index:7;background:#fff;
  font-size:.65rem;font-weight:600;text-align:center;min-width:66px;max-width:76px;
  word-break:break-word;line-height:1.2;padding:2px;border-top:2px solid #888;}
/* col tipo fija */
#tblForm td.ctp,#tblForm th.ctp{
  position:sticky;left:0;z-index:6;min-width:190px;max-width:200px;
  background:#1a3a5c!important;color:#fff;font-size:.72rem;
  font-weight:500;padding:3px 6px;white-space:normal;line-height:1.3;}
#tblForm thead th.ctp{z-index:9;background:#0a2744!important;font-size:.75rem;}
#tblForm tfoot td.ctp{z-index:6;background:#0a2744!important;}
#tblForm tbody tr:hover td{filter:brightness(.94);}

/* Inputs */
.inp{width:60px;text-align:center;font-size:.74rem;padding:1px 2px;
  border:1px solid #ccc;border-radius:3px;transition:border .12s,background .12s;}
.inp:focus{outline:none;border-color:var(--azul);box-shadow:0 0 0 2px rgba(31,78,121,.14);}
.inp-ne{border:1px dashed #b59000!important;background:#fffbe6!important;}
.inp-ini{background:#c5e0ff;}
.inp-fc{background:#b2dfcc!important;font-weight:700;cursor:not-allowed;border-color:#5aac7a;}
.inp-fm{background:#c8f0d8;border-color:#5aac7a;}
.inp-info{background:#ede0ff;}
/* importado automáticamente */
.inp-imp{border-color:#0080ff!important;background:#dbeeff!important;}
/* celdas */
.ci{background:#dbeeff;}.ce{background:#f0fff4;}.cn{background:#fffbe6;}
.cr{background:#fff7ed;}.cs{background:#fff0f0;}.csn{background:#fff9e6;}
.ca{background:#f0ecff;}.cst{background:#f5f5f5;}.cf{background:#d4edda;}.cif{background:#f3e8ff;}

/* tfoot */
#tblForm tfoot td{position:sticky;bottom:0;z-index:5;background:#1a3a5c;
  color:#fff;font-size:.72rem;font-weight:700;text-align:center;padding:2px 3px;}
#tblForm tfoot td.tf-fin{background:#003d1a;}
#tblForm tfoot td.tf-info{background:#4a0072;}

/* Panel importación */
.imp-panel{background:#f0f9ff;border:1px solid #b0d8ff;border-radius:6px;
  padding:7px 14px;margin-bottom:8px;font-size:.75rem;}
/* leyenda */
.leyenda{display:flex;flex-wrap:wrap;gap:5px;padding:5px 10px;background:#fff;
  border:1px solid #e0e8f0;border-radius:6px;margin-bottom:7px;}
.ley{display:flex;align-items:center;gap:3px;font-size:.68rem;color:#444;}
.ley-b{width:13px;height:13px;border-radius:2px;border:1px solid rgba(0,0,0,.15);}
</style>
</head>
<body>
<div class="container-fluid px-3 py-3">

<!-- Encabezado -->
<div class="hdr mb-3 shadow-sm d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div>
    <h5 class="mb-0 fw-bold"><i class="bi bi-journal-text me-2"></i>SIERJU – Primera y Única Instancia Civil Oralidad</h5>
    <small style="opacity:.85">Juzgado Civil del Circuito &nbsp;|&nbsp; Formulario Estadístico Trimestral</small>
  </div>
  <a href="index.php" class="btn btn-light btn-sm"><i class="bi bi-house me-1"></i>Menú</a>
</div>

<!-- Alertas -->
<?php if ($msg==='success'): ?>
<div class="alert alert-success alert-dismissible fade show py-2">
  <i class="bi bi-check-circle-fill me-2"></i>
  <strong>Guardado correctamente.</strong>
  Periodo <strong>T<?=$tri_sel?>/<?=$anio_sel?></strong>
  <?php if ($fecha_ini_val): ?>(<?=htmlspecialchars($fecha_ini_val)?> – <?=htmlspecialchars($fecha_fin_val)?>)<?php endif; ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php elseif ($msg==='limpiado'): ?>
<div class="alert alert-warning alert-dismissible fade show py-2">
  <i class="bi bi-trash me-2"></i>
  Periodo <strong>T<?=$tri_sel?>/<?=$anio_sel?></strong> limpiado. Todos los valores en cero.
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3">
<!-- ══════════ SIDEBAR ══════════ -->
<div class="col-lg-3 col-xl-2">

  <!-- Selector periodo -->
  <div class="card shadow-sm mb-3 card-side">
    <div class="card-header py-2 fw-bold text-white" style="background:var(--azul)">
      <i class="bi bi-calendar3 me-1"></i>Seleccionar Periodo
    </div>
    <div class="card-body p-3">
      <form method="GET" id="frmPeriodo" class="row g-2">
        <div class="col-12">
          <label class="form-label mb-1 small fw-semibold">Año</label>
          <select name="anio" class="form-select form-select-sm">
            <?php for ($a = $anio_actual + 1; $a >= $anio_min; $a--): ?>
              <option value="<?=$a?>" <?=$a===$anio_sel?'selected':''?>><?=$a?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label mb-1 small fw-semibold">Trimestre</label>
          <select name="tri" class="form-select form-select-sm">
            <?php for ($t = 1; $t <= 4; $t++): ?>
              <option value="<?=$t?>" <?=$t===$tri_sel?'selected':''?>>
                T<?=$t?> – <?=tri_label($t)?>
              </option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-primary btn-sm w-100">
            <i class="bi bi-search me-1"></i>Cargar Periodo
          </button>
        </div>
      </form>

      <hr class="my-2">

      <!-- Estado del periodo -->
      <div class="text-center">
        <div class="mb-1">
          <span class="badge text-bg-primary px-3 py-2" style="font-size:.85rem">
            T<?=$tri_sel?> / <?=$anio_sel?>
          </span>
        </div>
        <div class="mb-1">
          <?php if ($tiene_guardado): ?>
            <span class="badge text-bg-info">
              <i class="bi bi-pencil-square me-1"></i>Periodo registrado
            </span>
          <?php else: ?>
            <span class="badge text-bg-warning text-dark">
              <i class="bi bi-plus-circle me-1"></i>Periodo nuevo
            </span>
          <?php endif; ?>
        </div>
        <div class="mb-1">
          <?php if ($tiene_saldo_anterior): ?>
            <span class="badge text-bg-success">
              <i class="bi bi-arrow-down-circle me-1"></i>Saldo desde T<?=$tri_ant?>/<?=$anio_ant?>
            </span>
          <?php else: ?>
            <span class="badge text-bg-secondary">
              <i class="bi bi-exclamation-circle me-1"></i>Sin saldo anterior
            </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Botón LIMPIAR periodo -->
      <?php if ($tiene_guardado): ?>
      <div class="mt-2 text-center">
        <button type="button" class="btn btn-outline-danger btn-sm w-100"
                onclick="confirmarLimpiar(<?=$tri_sel?>,<?=$anio_sel?>)">
          <i class="bi bi-eraser me-1"></i>Limpiar Periodo T<?=$tri_sel?>/<?=$anio_sel?>
        </button>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- HISTORIAL -->
  <div class="card shadow-sm card-side">
    <div class="card-header py-2 fw-bold text-white" style="background:var(--verde)">
      <i class="bi bi-clock-history me-1"></i>Historial de Periodos
    </div>
    <div class="card-body p-0">
      <?php if (empty($historial)): ?>
        <p class="text-muted small p-3 mb-0">Sin registros guardados aún.</p>
      <?php else: ?>
      <div style="max-height:380px;overflow-y:auto">
        <table class="table table-sm table-hover mb-0">
          <thead class="table-dark" style="position:sticky;top:0;z-index:2;font-size:.7rem">
            <tr>
              <th>Periodo</th>
              <th>Fechas</th>
              <th title="Inventario Inicial">Ini</th>
              <th title="Entradas Efectivas">Ent</th>
              <th title="Salidas Efectivas">Sal</th>
              <th title="Inventario Final">Fin</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($historial as $h):
            $activo = ($h['anio']==$anio_sel && $h['trimestre']==$tri_sel);
            $fi_h   = $h['fi'] ? date('d/m/y',strtotime($h['fi'])) : '—';
            $ff_h   = $h['ff'] ? date('d/m/y',strtotime($h['ff'])) : '—';
          ?>
            <tr class="hist-row <?=$activo?'activo':''?>"
                onclick="location='?anio=<?=$h['anio']?>&tri=<?=$h['trimestre']?>'">
              <td class="fw-bold">T<?=$h['trimestre']?>/<?=$h['anio']?></td>
              <td style="font-size:.65rem;line-height:1.4"><?=$fi_h?><br><?=$ff_h?></td>
              <td><?=number_format($h['ini'])?></td>
              <td class="text-success"><?=number_format($h['ent'])?></td>
              <td class="text-danger"><?=number_format($h['sal'])?></td>
              <td class="fw-bold"><?=number_format($h['fin'])?></td>
              <td>
                <button class="btn btn-xs btn-outline-danger p-0 px-1"
                        style="font-size:.65rem"
                        onclick="event.stopPropagation(); confirmarLimpiar(<?=$h['trimestre']?>,<?=$h['anio']?>)"
                        title="Limpiar este periodo">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div><!-- /sidebar -->

<!-- ══════════ PANEL PRINCIPAL ══════════ -->
<div class="col-lg-9 col-xl-10">
<div class="card shadow-sm">
  <div class="card-header py-2 d-flex align-items-center justify-content-between flex-wrap gap-2"
       style="background:var(--azul);color:#fff">
    <span class="fw-bold">
      <i class="bi bi-table me-1"></i>
      Movimiento – T<?=$tri_sel?> (<?=tri_label($tri_sel)?>) <?=$anio_sel?>
    </span>
    <div class="d-flex gap-2 flex-wrap">
      <button form="formMov" name="guardar_datos" type="submit" class="btn btn-success btn-sm">
        <i class="bi bi-floppy me-1"></i>Guardar Periodo
      </button>
      <?php if ($tiene_guardado): ?>
      <a href="exportar_primera_instancia.php?anio=<?=$anio_sel?>&tri=<?=$tri_sel?>"
         class="btn btn-warning btn-sm text-dark">
        <i class="bi bi-file-earmark-excel me-1"></i>Exportar Excel
      </a>
      <?php endif; ?>
      <!-- Limpiar en header también -->
      <?php if ($tiene_guardado): ?>
      <button type="button" class="btn btn-outline-light btn-sm"
              onclick="confirmarLimpiar(<?=$tri_sel?>,<?=$anio_sel?>)">
        <i class="bi bi-eraser me-1"></i>Limpiar
      </button>
      <?php endif; ?>
    </div>
  </div>

  <div class="card-body p-2">

    <!-- Leyenda -->
    <div class="leyenda">
      <div class="ley"><span class="ley-b" style="background:#c5e0ff"></span>Inventario Inicial</div>
      <div class="ley"><span class="ley-b" style="background:#dcfce7"></span>Entradas efectivas</div>
      <div class="ley"><span class="ley-b" style="background:#dbeeff;border:1px solid #0080ff"></span>Importado de BD</div>
      <div class="ley"><span class="ley-b" style="background:#fffbe6;border:1px dashed #b59000"></span>No efectivas (no suman)</div>
      <div class="ley"><span class="ley-b" style="background:#ffd6d6"></span>Salidas efectivas</div>
      <div class="ley"><span class="ley-b" style="background:#b2dfcc"></span>Inv.Final calculado</div>
      <div class="ley"><span class="ley-b" style="background:#c8f0d8"></span>Inv.Fin Sin Trámite (manual)</div>
    </div>

    <form id="formMov" method="POST">
    <input type="hidden" name="anio" value="<?=$anio_sel?>">
    <input type="hidden" name="tri"  value="<?=$tri_sel?>">

    <!-- ── Bloque fechas + importar ── -->
    <div class="bloque-fechas mb-2 d-flex align-items-end gap-3 flex-wrap">
      <div>
        <label class="form-label mb-1 small fw-semibold">
          <i class="bi bi-play-circle text-primary me-1"></i>Fecha Inicio <span class="text-danger">*</span>
        </label>
        <input type="text" name="fecha_inicio" id="inpFI"
               class="inp-fecha <?=!empty($fecha_ini_val)?'ok':''?>"
               placeholder="DD/MM/AAAA" maxlength="10"
               value="<?=htmlspecialchars($fecha_ini_val)?>"
               onkeyup="fmtFecha(this)" onblur="validarFecha(this)" autocomplete="off">
      </div>
      <div class="fw-bold text-muted pb-1">→</div>
      <div>
        <label class="form-label mb-1 small fw-semibold">
          <i class="bi bi-stop-circle text-danger me-1"></i>Fecha Fin <span class="text-danger">*</span>
        </label>
        <input type="text" name="fecha_fin" id="inpFF"
               class="inp-fecha <?=!empty($fecha_fin_val)?'ok':''?>"
               placeholder="DD/MM/AAAA" maxlength="10"
               value="<?=htmlspecialchars($fecha_fin_val)?>"
               onkeyup="fmtFecha(this)" onblur="validarFecha(this)" autocomplete="off">
      </div>
      <div>
        <button type="button" id="btnImp" class="btn btn-info btn-sm text-dark"
                onclick="importarBD()"
                title="Consulta radicador (entradas) y registro_autos (salidas) con las fechas digitadas">
          <i class="bi bi-cloud-download me-1"></i>Importar Entradas &amp; Salidas
        </button>
      </div>
      <div class="small text-muted pb-1">
        <i class="bi bi-info-circle me-1"></i>Digite las fechas y pulse <strong>Importar</strong>
      </div>
    </div>

    <?php
    // Panel resumen si hay datos importados en esta carga
    if ($tiene_guardado && ($total_entradas_imp > 0 || $total_salidas_imp > 0)): ?>
    <div class="imp-panel">
      <i class="bi bi-cloud-check text-primary me-1"></i>
      <strong>Datos de la BD para este periodo:</strong>
      <span class="badge text-bg-success ms-2">
        <i class="bi bi-box-arrow-in-right me-1"></i><?=number_format($total_entradas_imp)?> entradas (Radicador)
      </span>
      <span class="badge text-bg-danger ms-1">
        <i class="bi bi-box-arrow-right me-1"></i><?=number_format($total_salidas_imp)?> salidas (Registro Autos)
      </span>
      <span class="text-muted ms-2">— Verifique y ajuste si es necesario antes de guardar.</span>
    </div>
    <?php endif; ?>

    <!-- ── TABLA PRINCIPAL ── -->
    <div class="tbl-scroll">
    <table id="tblForm">
      <thead>
        <!-- Fila 1: grupos -->
        <tr class="tr-g">
          <th class="ctp" rowspan="2">TIPOS DE PROCESO</th>
          <?php
          $g_ant=''; $span=0; $grps=[];
          foreach ($columnas as $c) {
            if ($c['g']!==$g_ant) { if ($span>0) $grps[]=[$g_ant,$span]; $span=1; $g_ant=$c['g']; } else $span++;
          }
          $grps[]=[$g_ant,$span];
          $gbg=['INV.INICIAL'=>'#14375a','ENTRADAS'=>'#0d4f2e','REACTIVADOS'=>'#5c3a00',
                'SALIDAS'=>'#6b1a1a','OTROS'=>'#3d3d3d','INV.FINAL'=>'#003d1a','INFORMATIVOS'=>'#4a0072'];
          foreach ($grps as [$g,$s]):
          ?>
          <th colspan="<?=$s?>" style="background:<?=$gbg[$g]??'#333'?>"><?=$g?></th>
          <?php endforeach; ?>
          <th style="background:#003d1a;min-width:70px;font-size:.65rem" rowspan="2">
            INV.FINAL<br>TOTAL<br><small style="opacity:.8">Con+Sin</small>
          </th>
        </tr>
        <!-- Fila 2: sub-columnas -->
        <tr class="tr-s">
          <?php
          $sc=['ini'=>'#dbeeff','e_ef'=>'#dcfce7','e_ne'=>'#fffbe6','reac'=>'#fde8c8',
               's_ef'=>'#ffd6d6','s_ne'=>'#fff9e6','acum'=>'#e9e3ff','st'=>'#eaeaea',
               'fin'=>'#b2dfcc','fin'=>'#c8f0d8','info'=>'#ede0ff'];
          foreach ($columnas as $c):
          ?>
          <th style="background:<?=$sc[$c['tipo']]??'#fff'?>;min-width:64px">
            <?=htmlspecialchars($c['label'])?>
          </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
      <?php
      foreach ($tipos_proceso as $tp_key => $tp_label):
        $tp_up = strtoupper(trim($tp_key));
        $row   = $datos_guardados[$tp_key] ?? [];

        // Saldo inicial
        $ini_con = !empty($row) ? (int)$row['inv_ini_con_tramite'] : ($saldo_anterior[$tp_key]['con'] ?? 0);
        $ini_sin = !empty($row) ? (int)$row['inv_ini_sin_tramite'] : ($saldo_anterior[$tp_key]['sin'] ?? 0);

        // Entradas importadas (radicador) — ahora es [col=>count]
        $ent_imp = $entradas_radicador[$tp_up] ?? [];

        // Salidas importadas (registro_autos)
        $sal_imp = $salidas_autos[$tp_up] ?? [];
      ?>
      <tr>
        <td class="ctp"><?=htmlspecialchars($tp_label)?></td>
        <?php foreach ($columnas as $col):
          $k   = $col['k'];
          $tip = $col['tipo'];
          $is_auto = false;

          // Calcular valor y si es auto-importado
          if ($k === 'inv_ini_con_tramite') {
              $val = $ini_con;
          } elseif ($k === 'inv_ini_sin_tramite') {
              $val = $ini_sin;
          } elseif (str_starts_with($k,'e_')) {
              if (!empty($row)) {
                  $val = (int)($row[$k] ?? 0);
              } else {
                  $val     = (int)($ent_imp[$k] ?? 0);
                  $is_auto = isset($ent_imp[$k]) && $ent_imp[$k] > 0;
              }
          } elseif (str_starts_with($k,'s_')) {
              if (!empty($row)) {
                  $val = (int)($row[$k] ?? 0);
              } else {
                  $val     = $sal_imp[$k] ?? 0;
                  $is_auto = isset($sal_imp[$k]) && $sal_imp[$k] > 0;
              }
          } else {
              $val = (int)($row[$k] ?? 0);
          }

          // Clases CSS
          $cm=['ini'=>'ci','e_ef'=>'ce','e_ne'=>'cn','reac'=>'cr',
               's_ef'=>'cs','s_ne'=>'csn','acum'=>'ca','st'=>'cst',
               'fin'=>'cf','fin'=>'cf','info'=>'cif'];
          $cc = $cm[$tip] ?? '';
          $ic = 'inp';
          if ($tip==='ini')               $ic .= ' inp-ini';
          if ($tip==='e_ne'||$tip==='s_ne') $ic .= ' inp-ne';
          if ($tip==='fin')               $ic .= ' inp-fc';
          if ($tip==='info')              $ic .= ' inp-info';
          if ($is_auto)                   $ic .= ' inp-imp';
          $ro = ($tip==='fin') ? 'readonly tabindex="-1"' : '';
        ?>
        <td class="p-0 <?=$cc?>">
          <input type="number" min="0"
                 name="datos[<?=htmlspecialchars($tp_key)?>][<?=$k?>]"
                 data-campo="<?=$k?>"
                 data-tp="<?=htmlspecialchars($tp_key)?>"
                 id="f_<?=$k?>_<?=md5($tp_key)?>"
                 value="<?=$val?>"
                 class="<?=$ic?>" <?=$ro?>>
        </td>
        <?php endforeach; ?>
        <td class="cf text-center fw-bold" id="rt_<?=md5($tp_key)?>" 
            title="Inv.Final = Ini + Entradas - Salidas - Acumulados">0</td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td class="ctp">TOTALES</td>
          <?php foreach ($columnas as $col):
            $cls = ($col['tipo']==='fin'||$col['tipo']==='fin') ? 'tf-fin' : '';
            if ($col['tipo']==='info') $cls = 'tf-info';
          ?>
          <td class="<?=$cls?>" id="ct_<?=$col['k']?>">0</td>
          <?php endforeach; ?>
          <td class="tf-fin" id="gran_total">0</td>
        </tr>
      </tfoot>
    </table>
    </div><!-- /tbl-scroll -->

    <div class="d-flex justify-content-between align-items-center mt-3 px-1">
      <a href="index.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver
      </a>
      <small class="text-muted">
        <i class="bi bi-calculator me-1"></i>
        <strong>Fórmula:</strong> Inv.Final = Inv.Ini + Entradas Efectivas + Reactivados − Salidas Efectivas − Acumulados
        &nbsp;|&nbsp; Sin Trámite = procesos sin tramite durante el periodo
      </small>
      <button name="guardar_datos" type="submit" class="btn btn-success px-4">
        <i class="bi bi-floppy me-1"></i>Guardar T<?=$tri_sel?>/<?=$anio_sel?>
      </button>
    </div>
    </form>
  </div>
</div>
</div><!-- /col principal -->
</div><!-- /row -->
</div><!-- /container -->

<!-- Modal confirmación limpiar -->
<div class="modal fade" id="modalLimpiar" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white py-2">
        <h6 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar limpieza</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body py-3">
        <p class="mb-0">¿Desea borrar <strong id="limpiarLabel"></strong>?<br>
        <small class="text-muted">Todos los valores quedarán en cero. Esta acción no se puede deshacer.</small></p>
      </div>
      <div class="modal-footer py-2">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
        <a id="limpiarLink" class="btn btn-danger btn-sm">
          <i class="bi bi-eraser me-1"></i>Sí, limpiar
        </a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Constantes ────────────────────────────────────────────────────────────────
const E_EF = ['e_reparto','e_descongestion','e_reingreso','e_cambio_radicacion',
              'e_perdida_competencia','e_renovar_actuaciones','e_otros_despachos'];
const S_EF = ['s_descongestion','s_remitidos','s_rechazados','s_autos_pago',
              's_autos_transaccion','s_conc_judicial','s_desistimiento',
              's_desistimiento_tacito','s_seguir_ejecucion','s_sentencias',
              's_salida_cambio_rad','s_salida_perdida_comp',
              's_conc_extrajud_aprueba','s_conc_extrajud_imprueba','s_otras_terminaciones'];
const TIPOS = <?=json_encode(array_keys($tipos_proceso))?>;
const COLS  = <?=json_encode(array_column($columnas,'k'))?>;

function gv(campo, tp) {
  const el = document.querySelector(`input[data-campo="${campo}"][data-tp="${CSS.escape(tp)}"]`);
  return el ? (parseInt(el.value)||0) : 0;
}
function sv(campo, tp, v) {
  const el = document.querySelector(`input[data-campo="${campo}"][data-tp="${CSS.escape(tp)}"]`);
  if (el) el.value = v; // update even readonly (calculated fields)
}
function sp(id, v) {
  const el = document.getElementById(id);
  if (el) el.textContent = v.toLocaleString('es-CO');
}

// ── Recalcular inventario final ───────────────────────────────────────────────
// FÓRMULA (Manual SIERJU §4.7):
// Total Inventario Final = Inv.Ini.Con + Inv.Ini.Sin
//                        + Ingreso Efectivo + Reactivados
//                        - Egreso Efectivo
//                        - Acumulados
// El total se divide en: Con Trámite + Sin Trámite
// Con Trámite = Total Final - sin_tramite_periodo (procesos sin tramite en el periodo)
// Sin Trámite = sin_tramite_periodo
function recalcular() {
  <?php foreach ($tipos_proceso as $tp_key => $_): ?>
  (function(){
    const tp = <?=json_encode($tp_key)?>;
    const ini_con = gv('inv_ini_con_tramite', tp);
    const ini_sin = gv('inv_ini_sin_tramite', tp);
    let ing=0; E_EF.forEach(c=>ing+=gv(c,tp));
    const reac = gv('reactivados', tp);
    let egr=0; S_EF.forEach(c=>egr+=gv(c,tp));
    const acum = gv('acumulados', tp);
    const sin_tram = gv('sin_tramite_periodo', tp);

    // Total inventario final
    const fin_total = Math.max(0, (ini_con + ini_sin) + ing + reac - egr - acum);

    // Distribuir: Sin Tramite = procesos sin trámite durante el periodo
    //             Con Tramite = el resto
    const fin_sin = Math.min(sin_tram, fin_total);
    const fin_con = Math.max(0, fin_total - fin_sin);

    sv('inv_fin_con_tramite', tp, fin_con);
    sv('inv_fin_sin_tramite', tp, fin_sin);

    sp('rt_<?=md5($tp_key)?>', fin_total);
  })();
  <?php endforeach; ?>
  // Totales columna
  COLS.forEach(c=>{
    let s=0; TIPOS.forEach(tp=>s+=gv(c,tp)); sp('ct_'+c,s);
  });
  // Gran total
  let gt=0; TIPOS.forEach(tp=>gt+=gv('inv_fin_con_tramite',tp)+gv('inv_fin_sin_tramite',tp));
  sp('gran_total',gt);
}

// ── Formato fecha DD/MM/AAAA ──────────────────────────────────────────────────
function fmtFecha(inp) {
  let v=inp.value.replace(/\D/g,'').substring(0,8);
  let r='';
  if (v.length>0) r=v.substring(0,2);
  if (v.length>2) r+='/'+v.substring(2,4);
  if (v.length>4) r+='/'+v.substring(4,8);
  inp.value=r;
}
function validarFecha(inp) {
  const v=inp.value;
  if (!v){inp.classList.remove('ok','err');return;}
  const ok=/^\d{2}\/\d{2}\/\d{4}$/.test(v);
  inp.classList.toggle('ok',ok);
  inp.classList.toggle('err',!ok);
}

// ── Importar desde BD vía AJAX ────────────────────────────────────────────────
function importarBD() {
  const fi = document.getElementById('inpFI').value.trim();
  const ff = document.getElementById('inpFF').value.trim();
  if (!/^\d{2}\/\d{2}\/\d{4}$/.test(fi)||!/^\d{2}\/\d{2}\/\d{4}$/.test(ff)) {
    alert('Ingrese las fechas en formato DD/MM/AAAA antes de importar.');
    return;
  }
  const btn = document.getElementById('btnImp');
  btn.disabled=true;
  btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Consultando BD…';

  fetch('ajax_importar_primera_instancia.php?fecha_inicio='+encodeURIComponent(fi)+'&fecha_fin='+encodeURIComponent(ff))
  .then(r=>r.json())
  .then(d=>{
    if (d.error){alert('Error: '+d.error);btn.disabled=false;btn.innerHTML='<i class="bi bi-cloud-download me-1"></i>Importar Entradas &amp; Salidas';return;}
    let cntEnt=0, cntSal=0;
    // Cargar entradas desde radicador (ahora agrupadas por col: {TP:{e_reparto:N,...}})
    if (d.entradas) Object.entries(d.entradas).forEach(([tp, cols])=>{
      if (typeof cols === 'object') {
        Object.entries(cols).forEach(([campo, v])=>{
          const el=document.querySelector(`input[data-campo="${campo}"][data-tp="${CSS.escape(tp)}"]`);
          if(el){el.value=v;el.classList.add('inp-imp');cntEnt+=parseInt(v)||0;}
        });
      } else {
        // fallback si viene como número plano
        const el=document.querySelector(`input[data-campo="e_reparto"][data-tp="${CSS.escape(tp)}"]`);
        if(el){el.value=cols;el.classList.add('inp-imp');cntEnt+=parseInt(cols)||0;}
      }
    });
    // Cargar salidas desde registro_autos
    if (d.salidas) Object.entries(d.salidas).forEach(([tp,cols])=>{
      Object.entries(cols).forEach(([campo,v])=>{
        const el=document.querySelector(`input[data-campo="${campo}"][data-tp="${CSS.escape(tp)}"]`);
        if(el){el.value=v;el.classList.add('inp-imp');cntSal+=parseInt(v)||0;}
      });
    });
    recalcular();
    btn.classList.replace('btn-info','btn-success');
    btn.innerHTML=`<i class="bi bi-check-circle me-1"></i>${cntEnt} ent / ${cntSal} sal importados`;
    setTimeout(()=>{
      btn.classList.replace('btn-success','btn-info');
      btn.innerHTML='<i class="bi bi-cloud-download me-1"></i>Importar Entradas &amp; Salidas';
      btn.disabled=false;
    },3500);
  })
  .catch(e=>{
    alert('Error: '+e.message);
    btn.disabled=false;
    btn.innerHTML='<i class="bi bi-cloud-download me-1"></i>Importar Entradas &amp; Salidas';
  });
}

// ── Confirmar limpiar ─────────────────────────────────────────────────────────
function confirmarLimpiar(tri, anio) {
  document.getElementById('limpiarLabel').textContent='T'+tri+'/'+anio;
  document.getElementById('limpiarLink').href=
    '?limpiar=1&limpiar_tri='+tri+'&limpiar_anio='+anio;
  new bootstrap.Modal(document.getElementById('modalLimpiar')).show();
}

// Inicializar
document.getElementById('tblForm').addEventListener('input', recalcular);
recalcular();

// ── Actualizar título del panel cuando cambian los selectores ─────────────────
const TRI_LABELS = {
  1:'Enero – Marzo', 2:'Abril – Junio',
  3:'Julio – Septiembre', 4:'Octubre – Diciembre'
};
function actualizarTituloPanel() {
  const anio = document.querySelector('select[name="anio"]').value;
  const tri  = document.querySelector('select[name="tri"]').value;
  const lbl  = TRI_LABELS[tri] || 'Trimestre '+tri;
  // Actualizar badge del sidebar
  const badge = document.querySelector('.badge.text-bg-primary');
  if (badge) badge.textContent = 'T'+tri+' / '+anio;
  // Actualizar sugerencia de fechas en placeholder (visual)
  const fechasSug = {
    1: ['01/01','31/03'], 2:['01/04','30/06'],
    3: ['01/07','30/09'], 4:['01/10','31/12']
  };
  const fs = fechasSug[tri];
  if (fs) {
    const fi = document.getElementById('inpFI');
    const ff = document.getElementById('inpFF');
    if (fi && !fi.classList.contains('ok')) fi.placeholder = fs[0]+'/'+anio;
    if (ff && !ff.classList.contains('ok')) ff.placeholder = fs[1]+'/'+anio;
  }
}
document.querySelector('select[name="anio"]')?.addEventListener('change', actualizarTituloPanel);
document.querySelector('select[name="tri"]')?.addEventListener('change', actualizarTituloPanel);
</script>
</body>
</html>
