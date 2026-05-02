<?php
/**
 * ajax_importar_primera_instancia.php
 *
 * MAPEO DEFINITIVO corregido según el despacho real:
 *
 * DESISTIMIENTO TÁCITO → s_desistimiento_tacito
 *   SOLO los que dicen "SIN SENTENCIA" (con o sin tilde)
 *   Los que llevan "CON SENTENCIA" NO van aquí (irían a sentencias, pero
 *   en la práctica el despacho no los registra así)
 *
 * DECLARA IMPEDIMENTO   → s_remitidos  (va a Remitidos a otros despachos)
 * NO ACEPTA IMPEDIMENTO → s_remitidos  (va a Remitidos a otros despachos)
 * RECHAZADO POR COMPETENCIA → s_remitidos
 *
 * NIEGA MANDAMIENTO → s_otras_terminaciones
 *
 * RETIRO DEMANDA → s_rechazados (va a Rechazados/Retirados, igual que RECHAZADO POR NO SUBSANAR)
 *
 * TODO LO DEMÁS que no esté en la lista → NULL (ignorado, no es salida)
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

$conn = new mysqli("localhost","root","","juzgado");
if ($conn->connect_error) {
    echo json_encode(['error'=>'Error BD: '.$conn->connect_error]);
    exit;
}
$conn->set_charset("utf8");

function pf($f) {
    $f = trim($f ?? '');
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $f, $m)) return "{$m[3]}-{$m[2]}-{$m[1]}";
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) return $f;
    return null;
}

$fi = pf($_GET['fecha_inicio'] ?? '');
$ff = pf($_GET['fecha_fin']    ?? '');
if (!$fi || !$ff) { echo json_encode(['error'=>'Fechas inválidas. Use DD/MM/AAAA.']); exit; }
if ($fi > $ff)    { echo json_encode(['error'=>'Fecha inicio mayor que fecha fin.']);  exit; }

// ═══════════════════════════════════════════════════════════════════
//  MAPEO DEFINITIVO actuacion → columna SIERJU
//  NULL = NO es salida del proceso (se ignora)
// ═══════════════════════════════════════════════════════════════════
function mapAct(string $act): ?string {
    $a = mb_strtoupper(trim($act));

    // ── REMITIDOS A OTROS DESPACHOS ──────────────────────────────
    // Rechazado por competencia = se remite a otro juzgado competente
    if (str_contains($a,'RECHAZADO POR COMPETENCIA'))              return 's_remitidos';
    // Impedimentos = se remite a otro despacho
    if (str_contains($a,'DECLARA IMPEDIMENTO'))                    return 's_remitidos';
    if (str_contains($a,'NO ACEPTA IMPEDIMENTO'))                  return 's_remitidos';
    if (str_contains($a,'IMPEDIMENTO'))                            return 's_remitidos';
    // Otros casos de remisión explícita
    if (str_contains($a,'REMITIDO') && str_contains($a,'DESPACHO')) return 's_remitidos';

    // ── RECHAZADOS / RETIRADOS ───────────────────────────────────
    // RETIRO DEMANDA va con rechazados (no con remitidos)
    if (str_contains($a,'RETIRO DEMANDA'))                         return 's_rechazados';
    if (str_contains($a,'RETIRA DEMANDA'))                         return 's_rechazados';
    if (str_contains($a,'RECHAZADO POR NO SUBSANAR'))              return 's_rechazados';
    if (str_contains($a,'RECHAZADO') && !str_contains($a,'COMPETENCIA')) return 's_rechazados';
    if (str_contains($a,'RETIRAD') && str_contains($a,'DEMAND'))   return 's_rechazados';

    // ── AUTOS PAGO ───────────────────────────────────────────────
    if (str_contains($a,'TERMINADO POR PAGO'))                     return 's_autos_pago';
    if (str_contains($a,'TERMINA POR PAGO'))                       return 's_autos_pago';
    if (str_contains($a,'PAGO SIN SENTENCIA'))                     return 's_autos_pago';
    if (str_contains($a,'AUTO') && str_contains($a,'PAGO') && !str_contains($a,'SIN')) return 's_autos_pago';

    // ── AUTOS TRANSACCIÓN ────────────────────────────────────────
    // "TRANZADO" = error ortográfico real del sistema del despacho
    if (str_contains($a,'TRANZADO'))                               return 's_autos_transaccion';
    if (str_contains($a,'TRANSADO'))                               return 's_autos_transaccion';
    if (str_contains($a,'TRANSACC'))                               return 's_autos_transaccion';

    // ── DESISTIMIENTO TÁCITO ─────────────────────────────────────
    // SOLO los que dicen "SIN SENTENCIA" — con sentencia NO va aquí
    // El despacho registra: "DESESTIMIENTO TACITO SIN SENTENCIA" (con e)
    //                       "DESISTIMIENTO TACITO SIN SENTENCIA"
    $es_tacito = str_contains($a,'TACITO') || str_contains($a,'TÁCITO');
    $es_desist = str_contains($a,'DESEST') || str_contains($a,'DESIST');
    $sin_sentencia = str_contains($a,'SIN SENTENCIA');
    $con_sentencia = str_contains($a,'CON SENTENCIA');

    if ($es_desist && $es_tacito && !$con_sentencia)               return 's_desistimiento_tacito';

    // ── DESISTIMIENTO (simple, voluntario) ──────────────────────
    if ($es_desist && !$es_tacito)                                 return 's_desistimiento';

    // ── CONCILIACIÓN JUDICIAL ────────────────────────────────────
    if (str_contains($a,'CONCILIACI') && str_contains($a,'JUDICIAL')) return 's_conc_judicial';

    // ── CONCILIACIÓN EXTRAJUDICIAL APRUEBA ───────────────────────
    if (str_contains($a,'APRUEBA') && str_contains($a,'CONCILIACI'))  return 's_conc_extrajud_aprueba';
    if (str_contains($a,'APRUEBA') && str_contains($a,'EXTRAJUDICI')) return 's_conc_extrajud_aprueba';

    // ── CONCILIACIÓN EXTRAJUDICIAL IMPRUEBA ──────────────────────
    if (str_contains($a,'IMPRUEBA') && str_contains($a,'CONCILIACI')) return 's_conc_extrajud_imprueba';
    if (str_contains($a,'IMPRUEBA') && str_contains($a,'EXTRAJUDICI'))return 's_conc_extrajud_imprueba';

    // ── AUTO ORDENA SEGUIR EJECUCIÓN ─────────────────────────────
    if (str_contains($a,'SEGUIR EJECUCI'))                         return 's_seguir_ejecucion';
    if (str_contains($a,'ORDENA SEGUIR'))                          return 's_seguir_ejecucion';

    // ── SENTENCIAS ───────────────────────────────────────────────
    if (str_contains($a,'SENTENCIA'))                              return 's_sentencias';
    if (str_contains($a,'FALLO') && !str_contains($a,'RECURSO'))   return 's_sentencias';

    // ── DESCONGESTIÓN ────────────────────────────────────────────
    if (str_contains($a,'DESCONGESTI'))                            return 's_descongestion';

    // ── SALIDA CAMBIO DE RADICACIÓN ──────────────────────────────
    if (str_contains($a,'CAMBIO') && str_contains($a,'RADICACI'))  return 's_salida_cambio_rad';

    // ── SALIDA PÉRDIDA DE COMPETENCIA ────────────────────────────
    if ((str_contains($a,'PERDIDA')||str_contains($a,'PÉRDIDA')) && str_contains($a,'COMPETENCIA')) return 's_salida_perdida_comp';

    // ── OTRAS TERMINACIONES EFECTIVAS ───────────────────────────
    // NIEGA MANDAMIENTO va aquí (confirma el manual SIERJU)
    if (str_contains($a,'NIEGA MANDAMIENTO'))                      return 's_otras_terminaciones';
    if (str_contains($a,'EXCEPCION PREVIA')||str_contains($a,'EXCEPCIÓN PREVIA')) return 's_otras_terminaciones';
    if (str_contains($a,'CLAUSULA COMPROMISORIA')||str_contains($a,'CLÁUSULA COMPROMISORIA')) return 's_otras_terminaciones';
    if (str_contains($a,'OTRAS TERMINACIONES'))                    return 's_otras_terminaciones';

    // ── OTRAS SALIDAS NO EFECTIVAS ───────────────────────────────
    if (str_contains($a,'NO EFECTIV'))                             return 's_otras_no_efectivas';

    // ── TODO LO DEMÁS → NO es salida del proceso → IGNORAR ──────
    return null;
}

// ── Tipos de proceso válidos ──────────────────────────────────────────────────
$tipos_validos = [
    'DECLARATIVOS VERBAL PERTENENCIA',
    'DECLARATIVOS VERBAL SERVIDUMBRES',
    'DECLARATIVOS VERBAL-IMPUGNACION DE ACTAS DE ASAMBLEA JUNTAS DIRECTIVAS O DE SOCIOS',
    'DECLARATIVOS VERBAL DECLARACION DE BIENES VACANTES O MOSTRENCOS',
    'DECLARATIVOS ESPECIALES DIVISORIO',
    'DECLARATIVOS ESPECIALES EXPROPIACION',
    'DECLARATIVOS ESPECIALES DESLINDE Y AMOJONAMIENTO',
    'EJECUTIVO SINGULAR',
    'EJECUTIVOS CON GARANTIA REAL',
    'RESPONSABILIDAD MEDICA',
    'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL',
    'RESPONSABILIDAD CIVIL CONTRACTUAL',
    'RESOLUCION DE CONTRATO',
    'INSOLVENCIA DE LA PERSONA NATURAL',
    'INSOLVENCIA DE SOCIEDADES',
    'PROCESOS DE LIQUIDACION - LIQUIDACION DE SOCIEDADES',
    'PROCESOS DE LIQUIDACION - DISOLUCION, NULIDAD Y LIQUIDACION DE SOCIEDADES',
    'PROCESOS DE LIQUIDACION - OTROS',
    'PROCESOS DE JURISDICCION VOLUNTARIA',
    'COMPETENCIA DESLEAL',
    'PROCESOS DE PROTECCION DE DERECHO AL CONSUMIDOR',
    'DECLARATORIA DE AUSENCIA POR DESAPARICION FORZADA',
    'CONCILIACION EXTRAJUDICIAL',
    'OTROS PROCESOS',
];

$fi_esc = $conn->real_escape_string($fi);
$ff_esc = $conn->real_escape_string($ff);

// ═══════════════════════════════════════════════════════════════════
//  1. ENTRADAS desde RADICADOR
//     fecha_admision | demanda='CIVIL' | agrupa por tipo_proceso + entrada
// ═══════════════════════════════════════════════════════════════════
$entradas  = [];
$total_ent = 0;
$debug_ent = [];

$fil_inst_rad = '';
$chk_inst = $conn->query("SHOW COLUMNS FROM radicador LIKE 'instancia'");
if ($chk_inst && $chk_inst->num_rows > 0) {
    $rv = $conn->query("SELECT DISTINCT UPPER(TRIM(instancia)) iv
                        FROM radicador
                        WHERE fecha_admision BETWEEN '$fi_esc' AND '$ff_esc'
                        AND UPPER(TRIM(demanda))='CIVIL' LIMIT 10");
    if ($rv) while ($r=$rv->fetch_assoc())
        if (str_contains($r['iv'],'PRIMERA')) {
            $fil_inst_rad = "AND UPPER(TRIM(instancia)) LIKE 'PRIMERA%'";
            break;
        }
}

$sql_ent = "
    SELECT UPPER(TRIM(tipo_proceso)) AS tp,
           UPPER(TRIM(entrada))      AS tipo_entrada,
           COUNT(*) AS total
    FROM radicador
    WHERE fecha_admision BETWEEN ? AND ?
      AND UPPER(TRIM(demanda)) = 'CIVIL'
      $fil_inst_rad
    GROUP BY UPPER(TRIM(tipo_proceso)), UPPER(TRIM(entrada))
    ORDER BY tp, total DESC";

$st = $conn->prepare($sql_ent);
if ($st) {
    $st->bind_param('ss', $fi, $ff);
    $st->execute();
    $rs = $st->get_result();
    while ($r = $rs->fetch_assoc()) {
        $tp  = $r['tp'];
        $ent = $r['tipo_entrada'];
        $cnt = (int)$r['total'];
        if (!in_array($tp, $tipos_validos)) continue;
        // Mapear tipo de entrada → columna SIERJU
        $col_e = 'e_reparto';
        if      (str_contains($ent,'DESCONGESTI'))                              $col_e='e_descongestion';
        elseif  (str_contains($ent,'REINGRESO'))                                $col_e='e_reingreso';
        elseif  (str_contains($ent,'CAMBIO') && str_contains($ent,'RADICACI'))  $col_e='e_cambio_radicacion';
        elseif  (str_contains($ent,'PERDIDA')||str_contains($ent,'PÉRDIDA'))    $col_e='e_perdida_competencia';
        elseif  (str_contains($ent,'RENOVAR'))                                  $col_e='e_renovar_actuaciones';
        elseif  (str_contains($ent,'OTRO') && str_contains($ent,'DESPACHO'))    $col_e='e_otros_despachos';
        elseif  (str_contains($ent,'NO EFECTIV'))                               $col_e='e_otras_no_efectivas';
        if (!isset($entradas[$tp])) $entradas[$tp] = [];
        $entradas[$tp][$col_e] = ($entradas[$tp][$col_e] ?? 0) + $cnt;
        $total_ent += $cnt;
        $debug_ent[] = ['tp'=>$tp,'entrada'=>$ent,'col'=>$col_e,'n'=>$cnt];
    }
    $st->close();
}

// ═══════════════════════════════════════════════════════════════════
//  2. SALIDAS desde REGISTRO_AUTOS
// ═══════════════════════════════════════════════════════════════════
$salidas   = [];
$total_sal = 0;
$debug_sal = [];
$ignoradas = [];

$fil_inst_aut = '';
$rv2 = $conn->query("SELECT DISTINCT UPPER(TRIM(instancia)) iv
                     FROM registro_autos
                     WHERE fecha_auto BETWEEN '$fi_esc' AND '$ff_esc'
                     AND UPPER(TRIM(demanda))='CIVIL' LIMIT 10");
if ($rv2) while ($r=$rv2->fetch_assoc())
    if (str_contains($r['iv'],'PRIMERA')) {
        $fil_inst_aut = "AND UPPER(TRIM(instancia)) LIKE 'PRIMERA%'";
        break;
    }

$sql_sal = "
    SELECT UPPER(TRIM(tipo_proceso)) AS tp,
           actuacion,
           COUNT(*) AS total
    FROM registro_autos
    WHERE fecha_auto BETWEEN ? AND ?
      AND UPPER(TRIM(demanda)) = 'CIVIL'
      $fil_inst_aut
    GROUP BY UPPER(TRIM(tipo_proceso)), actuacion
    ORDER BY tp, total DESC";

$st2 = $conn->prepare($sql_sal);
if ($st2) {
    $st2->bind_param('ss', $fi, $ff);
    $st2->execute();
    $ra = $st2->get_result();
    while ($r = $ra->fetch_assoc()) {
        $tp  = $r['tp'];
        $act = $r['actuacion'];
        $cnt = (int)$r['total'];
        if (!in_array($tp, $tipos_validos)) continue;
        $col = mapAct($act);
        if ($col === null) {
            $ignoradas[] = ['tp'=>$tp,'act'=>$act,'n'=>$cnt];
            continue;
        }
        if (!isset($salidas[$tp])) $salidas[$tp] = [];
        $salidas[$tp][$col] = ($salidas[$tp][$col] ?? 0) + $cnt;
        $total_sal += $cnt;
        $debug_sal[] = ['tp'=>$tp,'act'=>$act,'col'=>$col,'n'=>$cnt];
    }
    $st2->close();
}

echo json_encode([
    'ok'             => true,
    'periodo'        => ['desde'=>$fi,'hasta'=>$ff],
    'entradas'       => $entradas,
    'salidas'        => $salidas,
    'total_entradas' => $total_ent,
    'total_salidas'  => $total_sal,
    'debug' => [
        'filtro_rad'        => $fil_inst_rad,
        'filtro_aut'        => $fil_inst_aut,
        'entradas_detalle'  => $debug_ent,
        'salidas_mapeadas'  => $debug_sal,
        'actuaciones_ignoradas' => $ignoradas,
    ],
], JSON_UNESCAPED_UNICODE);
$conn->close();
