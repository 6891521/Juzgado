<?php
/**
 * get_tutelas_data.php — versión DEFINITIVA
 * ─────────────────────────────────────────────────────────
 * MODO 1: cargar=1 (abrir trimestre YA GUARDADO desde historial)
 *   → Carga exactamente lo guardado en reportes_trimestrales_tutelas
 *   → No recalcula nada, muestra los datos tal cual fueron guardados
 *
 * MODO 2: cargar=0 (consultar nuevo trimestre)
 *   → INICIAL = inventario_final del trimestre anterior guardado
 *     Si no hay trimestre anterior guardado → INICIAL = 0
 *   → ENTRADAS = radicador (demanda IN 'TUTELA','TUTELA REINGRESO')
 *                fecha_admision BETWEEN fi AND ff
 *   → SALIDAS  = tutelas (fecha_decision BETWEEN fi AND ff)
 * ─────────────────────────────────────────────────────────
 */
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
include 'conexion.php';

$fi     = trim($_GET['fecha_inicio'] ?? '');
$ff     = trim($_GET['fecha_fin']    ?? '');
$cargar = (int)($_GET['cargar']      ?? 0);

if (empty($fi) || empty($ff)) {
    echo json_encode(['error' => 'Faltan fechas']);
    exit;
}

// ── Calcular año y trimestre del periodo solicitado ───────
$mes_ini   = (int)date('m', strtotime($fi));
$anio_act  = (int)date('Y', strtotime($fi));
$trim_act  = (int)ceil($mes_ini / 3);

// ── Calcular trimestre ANTERIOR ───────────────────────────
if ($trim_act === 1) {
    $anio_ant = $anio_act - 1;
    $trim_ant = 4;
} else {
    $anio_ant = $anio_act;
    $trim_ant = $trim_act - 1;
}

// ── Slugs y estructura base ───────────────────────────────
$slugs = [
    'salud','seguridad_social','vida','minimo_vital','igualdad',
    'educacion','debido_proceso','derecho_peticion','informacion_publica',
    'providencias_judiciales','medio_ambiente','otros'
];

$resultado = [];
foreach ($slugs as $s) {
    $resultado[$s] = [
        'ini'=>0,'rep'=>0,'rei'=>0,'ec'=>0,'ei'=>0,'eo'=>0,
        'sc'=>0,'sn'=>0,'si'=>0,'sf'=>0,'sm'=>0,'sh'=>0,
        'sr'=>0,'sp'=>0,'sv'=>0,'so'=>0,'sa'=>0,'tut'=>0
    ];
}

// ── Mapeo categoria BD → slug ─────────────────────────────
$map_cat = [
    'salud'                            => 'salud',
    'seguridad_social'                 => 'seguridad_social',
    'vida'                             => 'vida',
    'minimo_vital'                     => 'minimo_vital',
    'igualdad'                         => 'igualdad',
    'educacion'                        => 'educacion',
    'debido_proceso'                   => 'debido_proceso',
    'derecho_peticion'                 => 'derecho_peticion',
    'derecho_a_la_informacion_publica' => 'informacion_publica',
    'informacion_publica'              => 'informacion_publica',
    'contra_providencias_judiciales'   => 'providencias_judiciales',
    'providencias_judiciales'          => 'providencias_judiciales',
    'medio_ambiente'                   => 'medio_ambiente',
    'otros'                            => 'otros',
];

// ── Mapeo campo BD → slug formulario ─────────────────────
$map_db = [
    'inventario_inicial'          => 'ini',
    'reparto'                     => 'rep',
    'reingreso'                   => 'rei',
    'competencia_entrada'         => 'ec',
    'impedimento_entrada'         => 'ei',
    'otras_entradas'              => 'eo',
    'concede'                     => 'sc',
    'niega'                       => 'sn',
    'improcedente'                => 'si',
    'falta_competencia'           => 'sf',
    'salida_impedimentos'         => 'sm',
    'hecho_superado'              => 'sh',
    'rechaza'                     => 'sr',
    'rechaza_conocimiento_previo' => 'sp',
    'retiro_voluntario'           => 'sv',
    'otras_salidas'               => 'so',
    'derechos_tutelados'          => 'tut',
];

// ══════════════════════════════════════════════════════════
//  MODO 1: CARGAR TRIMESTRE YA GUARDADO
//  Carga exactamente lo que está en reportes_trimestrales_tutelas
//  sin recalcular nada — tal cual fue guardado
// ══════════════════════════════════════════════════════════
if ($cargar === 1) {

    $stmt = $conexion->prepare("
        SELECT * FROM reportes_trimestrales_tutelas
        WHERE anio = ? AND trimestre = ?
    ");
    $stmt->bind_param('ii', $anio_act, $trim_act);
    $stmt->execute();
    $res = $stmt->get_result();

    $encontrado = false;
    while ($f = $res->fetch_assoc()) {
        $encontrado = true;
        $cat_bd = strtolower(trim($f['categoria'] ?? ''));
        $slug   = $map_cat[$cat_bd] ?? 'otros';

        foreach ($map_db as $db_col => $form_col) {
            if (isset($f[$db_col])) {
                $resultado[$slug][$form_col] = (int)$f[$db_col];
            }
        }
    }
    $stmt->close();

    // Si no hay datos guardados para este trimestre, avisar
    if (!$encontrado) {
        echo json_encode([
            'error' => "No hay datos guardados para el trimestre $trim_act de $anio_act. Use CONSULTAR BD para calcularlo.",
            'datos' => $resultado
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
    exit;
}

// ══════════════════════════════════════════════════════════
//  MODO 2: NUEVO TRIMESTRE — CONSULTAR BD
//
//  INICIAL = inventario_final del trimestre anterior GUARDADO
//  Si no hay trimestre anterior → INICIAL = 0
//
//  ENTRADAS = radicador dentro del periodo
//  SALIDAS  = tutelas dentro del periodo
// ══════════════════════════════════════════════════════════

// ── PASO 1: INICIAL desde inventario_final del trimestre anterior ──
$stmt = $conexion->prepare("
    SELECT categoria, inventario_final
    FROM reportes_trimestrales_tutelas
    WHERE anio = ? AND trimestre = ?
");
$stmt->bind_param('ii', $anio_ant, $trim_ant);
$stmt->execute();
$res = $stmt->get_result();

$hay_anterior = ($res->num_rows > 0);

while ($f = $res->fetch_assoc()) {
    $cat_bd = strtolower(trim($f['categoria'] ?? ''));
    $slug   = $map_cat[$cat_bd] ?? 'otros';
    $resultado[$slug]['ini'] = (int)$f['inventario_final'];
}
$stmt->close();

// ── PASO 2: ENTRADAS desde radicador ─────────────────────
function slugEntrada($e) {
    $e = strtoupper(trim($e ?? ''));
    if (str_contains($e,'REINGRESO'))   return 'rei';
    if (str_contains($e,'COMPETENCIA')) return 'ec';
    if (str_contains($e,'IMPEDIMENTO')) return 'ei';
    if (str_contains($e,'REPARTO'))     return 'rep';
    return 'eo';
}

function slugTipo($t) {
    $t = strtoupper(trim($t ?? ''));
    if (str_contains($t,'SEGURIDAD SOCIAL'))                               return 'seguridad_social';
    if (str_contains($t,'DERECHO PETICION')||str_contains($t,'PETICIÓN'))  return 'derecho_peticion';
    if (str_contains($t,'DEBIDO PROCESO'))                                 return 'debido_proceso';
    if (str_contains($t,'MINIMO VITAL')||str_contains($t,'MÍNIMO'))        return 'minimo_vital';
    if (str_contains($t,'MEDIO AMBIENTE'))                                 return 'medio_ambiente';
    if (str_contains($t,'INFORMACI'))                                      return 'informacion_publica';
    if (str_contains($t,'PROVIDENCIA')||str_contains($t,'HABEAS CORPUS'))  return 'providencias_judiciales';
    if (str_contains($t,'EDUCACION')||str_contains($t,'EDUCACIÓN'))        return 'educacion';
    if (str_contains($t,'IGUALDAD'))                                       return 'igualdad';
    if (str_contains($t,'SALUD'))                                          return 'salud';
    if (str_contains($t,'VIDA'))                                           return 'vida';
    return 'otros';
}

function slugDecision($d) {
    $d = strtoupper(trim($d ?? ''));
    if (empty($d))                                                           return null;
    if (str_contains($d,'CONCEDE'))                                          return 'sc';
    if (str_contains($d,'NIEGA'))                                            return 'sn';
    if (str_contains($d,'IMPROCEDENTE'))                                     return 'si';
    if (str_contains($d,'FALTA COMPETENCIA')||str_contains($d,'FALTA DE C')) return 'sf';
    if (str_contains($d,'SALIDA IMPEDIMENTO')||
        ($d !== 'HECHO SUPERADO' && str_contains($d,'IMPEDIMENTO')))         return 'sm';
    if (str_contains($d,'HECHO SUPERADO'))                                   return 'sh';
    if (str_contains($d,'CONOCIMIENTO PREVIO'))                              return 'sp';
    if (str_contains($d,'RECHAZA'))                                          return 'sr';
    if (str_contains($d,'RETIRO'))                                           return 'sv';
    if (str_contains($d,'ACUMUL'))                                           return 'sa';
    return 'so';
}

$stmt = $conexion->prepare("
    SELECT r.tipo_proceso, r.entrada, COUNT(*) AS total
    FROM radicador r
    WHERE r.demanda IN ('TUTELA','TUTELA REINGRESO')
      AND r.fecha_admision BETWEEN ? AND ?
    GROUP BY r.tipo_proceso, r.entrada
");
$stmt->bind_param('ss', $fi, $ff);
$stmt->execute();
$res = $stmt->get_result();
while ($f = $res->fetch_assoc()) {
    $slug = slugTipo($f['tipo_proceso']);
    $col  = slugEntrada($f['entrada']);
    $resultado[$slug][$col] += (int)$f['total'];
}
$stmt->close();

// ── PASO 3: SALIDAS desde tutelas ────────────────────────
$stmt = $conexion->prepare("
    SELECT t.tipo_proceso, t.decision, COUNT(*) AS total
    FROM tutelas t
    WHERE t.fecha_decision BETWEEN ? AND ?
      AND t.decision IS NOT NULL AND t.decision != ''
    GROUP BY t.tipo_proceso, t.decision
");
$stmt->bind_param('ss', $fi, $ff);
$stmt->execute();
$res = $stmt->get_result();
while ($f = $res->fetch_assoc()) {
    $slug = slugTipo($f['tipo_proceso']);
    $col  = slugDecision($f['decision']);
    if ($col) {
        $resultado[$slug][$col] += (int)$f['total'];
        if ($col === 'sc') $resultado[$slug]['tut'] += (int)$f['total'];
    }
}
$stmt->close();

// ── Incluir info del trimestre anterior en la respuesta ──
$resultado['_meta'] = [
    'trimestre_actual'  => "T{$trim_act}-{$anio_act}",
    'trimestre_anterior'=> "T{$trim_ant}-{$anio_ant}",
    'inicial_desde_bd'  => $hay_anterior,
    'mensaje_inicial'   => $hay_anterior
        ? "✅ Inventario inicial cargado desde T{$trim_ant}-{$anio_ant} (inventario final guardado)"
        : "⚠️ No hay trimestre anterior guardado. El inventario inicial está en 0. Guarde primero el trimestre anterior."
];

echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
