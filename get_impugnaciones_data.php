<?php
/**
 * get_impugnaciones_data.php — versión DEFINITIVA
 * ─────────────────────────────────────────────────────────
 * MODO 1: cargar=1  → carga exactamente lo guardado en reportes_trimestrales_impugnaciones
 * MODO 2: cargar=0  → consulta BD: entradas de radicador + salidas de impugnaciones
 *
 * ENTRADAS → radicador  (demanda = 'IMPUGNACION')
 * SALIDAS  → impugnaciones (campo decision, fecha_decision)
 *
 * Las filas son los mismos 12 derechos fundamentales que tutelas.
 * El mapeo derecho → slug se hace por tipo_proceso del radicador.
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

// ── Trimestre actual y anterior ──────────────────────────
$mes_ini  = (int)date('m', strtotime($fi));
$anio_act = (int)date('Y', strtotime($fi));
$trim_act = (int)ceil($mes_ini / 3);

if ($trim_act === 1) { $anio_ant = $anio_act - 1; $trim_ant = 4; }
else                 { $anio_ant = $anio_act;      $trim_ant = $trim_act - 1; }

// ── Slugs ────────────────────────────────────────────────
$slugs = [
    'salud','seguridad_social','vida','minimo_vital','igualdad',
    'educacion','debido_proceso','derecho_peticion','informacion_publica',
    'providencias_judiciales','medio_ambiente','otros'
];

// Estructura de resultados
// Columnas: ini, rep, ec, ei, eo (entradas), sc/sv/sm/se/sn/ssp/srcp/sd/so (salidas), fin
$resultado = [];
foreach ($slugs as $s) {
    $resultado[$s] = [
        'ini'=>0,                          // inventario inicial
        'rep'=>0, 'ec'=>0, 'ei'=>0, 'eo'=>0, // entradas: reparto, conocimiento previo, impedimentos, otras
        'sc'=>0,  'sv'=>0, 'sm'=>0, 'se'=>0, // salidas: confirma, revoca, modifica, rechaza_ext
        'sn'=>0,  'ssp'=>0,'srcp'=>0,'sd'=>0, // decreta_nulidad, salida_imp, rechaza_cp, desistimiento
        'so'=>0,                             // otras salidas
        'fin'=>0                             // inventario final
    ];
}

// ── Mapeo categoria BD → slug ────────────────────────────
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

// ── Mapeo columna BD → clave formulario ─────────────────
$map_db = [
    'inventario_inicial'     => 'ini',
    'ingreso_reparto'        => 'rep',
    'ingreso_conocimiento'   => 'ec',
    'entrada_impedimentos'   => 'ei',
    'otras_entradas'         => 'eo',
    'confirma'               => 'sc',
    'revoca'                 => 'sv',
    'modifica'               => 'sm',
    'rechaza_extemporanea'   => 'se',
    'decreta_nulidad'        => 'sn',
    'salida_impedimentos'    => 'ssp',
    'rechaza_conocimiento'   => 'srcp',
    'desistimiento'          => 'sd',
    'otras_salidas'          => 'so',
    'inventario_final'       => 'fin',
];

/* ══════════════════════════════════════════════════════════
   MODO 1: CARGAR TRIMESTRE YA GUARDADO
════════════════════════════════════════════════════════════ */
if ($cargar === 1) {
    $stmt = $conexion->prepare(
        "SELECT * FROM reportes_trimestrales_impugnaciones WHERE anio=? AND trimestre=?"
    );
    $stmt->bind_param('ii', $anio_act, $trim_act);
    $stmt->execute();
    $res = $stmt->get_result();

    $encontrado = false;
    while ($f = $res->fetch_assoc()) {
        $encontrado = true;
        $cat_bd = strtolower(trim($f['categoria'] ?? ''));
        $slug   = $map_cat[$cat_bd] ?? 'otros';
        foreach ($map_db as $db_col => $form_col) {
            if (isset($f[$db_col])) $resultado[$slug][$form_col] = (int)$f[$db_col];
        }
    }
    $stmt->close();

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

/* ══════════════════════════════════════════════════════════
   MODO 2: NUEVO TRIMESTRE — CONSULTAR BD
════════════════════════════════════════════════════════════ */

// ── HELPER: slug de derecho desde tipo_proceso ──────────
function slugTipo($t) {
    $t = strtoupper(trim($t ?? ''));
    if (str_contains($t,'SEGURIDAD SOCIAL'))                             return 'seguridad_social';
    if (str_contains($t,'PETICION')||str_contains($t,'PETICIÓN'))        return 'derecho_peticion';
    if (str_contains($t,'DEBIDO PROCESO'))                               return 'debido_proceso';
    if (str_contains($t,'MINIMO')||str_contains($t,'MÍNIMO'))            return 'minimo_vital';
    if (str_contains($t,'MEDIO AMBIENTE'))                               return 'medio_ambiente';
    if (str_contains($t,'INFORMACI'))                                    return 'informacion_publica';
    if (str_contains($t,'PROVIDENCIA')||str_contains($t,'HABEAS'))       return 'providencias_judiciales';
    if (str_contains($t,'EDUCAC'))                                       return 'educacion';
    if (str_contains($t,'IGUALDAD'))                                     return 'igualdad';
    if (str_contains($t,'SALUD'))                                        return 'salud';
    if (str_contains($t,'VIDA'))                                         return 'vida';
    return 'otros';
}

// ── PASO 1: INICIAL desde inventario_final del trimestre anterior ──
$stmt = $conexion->prepare(
    "SELECT categoria, inventario_final FROM reportes_trimestrales_impugnaciones WHERE anio=? AND trimestre=?"
);
$stmt->bind_param('ii', $anio_ant, $trim_ant);
$stmt->execute();
$res = $stmt->get_result();
$hay_anterior = ($res->num_rows > 0);
while ($f = $res->fetch_assoc()) {
    $slug = $map_cat[strtolower(trim($f['categoria']))] ?? 'otros';
    $resultado[$slug]['ini'] = (int)$f['inventario_final'];
}
$stmt->close();

// ── PASO 2: ENTRADAS desde radicador ────────────────────
// demanda = 'IMPUGNACION', fecha_admision dentro del período
// tipo entrada → columna formulario:
//   POR REPARTO        → rep
//   COMPETENCIA/REPARTO SENTENCIAS → ec
//   IMPEDIMENTO        → ei
//   resto              → eo
$stmt = $conexion->prepare("
    SELECT r.tipo_proceso, r.entrada, COUNT(*) AS total
    FROM radicador r
    WHERE r.demanda = 'IMPUGNACION'
      AND r.fecha_admision BETWEEN ? AND ?
    GROUP BY r.tipo_proceso, r.entrada
");
$stmt->bind_param('ss', $fi, $ff);
$stmt->execute();
$res = $stmt->get_result();
while ($f = $res->fetch_assoc()) {
    $slug = slugTipo($f['tipo_proceso']);
    $ent  = strtoupper(trim($f['entrada'] ?? ''));
    $cnt  = (int)$f['total'];

    if ($ent === 'POR REPARTO')                                       $resultado[$slug]['rep'] += $cnt;
    elseif (str_contains($ent,'COMPETENCIA')||$ent==='REPARTO SENTENCIAS') $resultado[$slug]['ec']  += $cnt;
    elseif (str_contains($ent,'IMPEDIMENTO'))                         $resultado[$slug]['ei']  += $cnt;
    else                                                               $resultado[$slug]['eo']  += $cnt;
}
$stmt->close();

// ── PASO 3: SALIDAS desde tabla impugnaciones ────────────
// Clasificación por campo `decision`, fecha_decision dentro del período
// Cruzamos con radicador para obtener tipo_proceso → slug
$stmt = $conexion->prepare("
    SELECT r.tipo_proceso, i.decision, COUNT(*) AS total
    FROM impugnaciones i
    LEFT JOIN radicador r ON r.nro_proceso = i.nro_proceso
    WHERE i.fecha_decision BETWEEN ? AND ?
      AND i.decision IS NOT NULL AND TRIM(i.decision) != ''
    GROUP BY r.tipo_proceso, i.decision
");
$stmt->bind_param('ss', $fi, $ff);
$stmt->execute();
$res = $stmt->get_result();
while ($f = $res->fetch_assoc()) {
    $slug = slugTipo($f['tipo_proceso']);
    $dec  = strtoupper(trim($f['decision'] ?? ''));
    $cnt  = (int)$f['total'];

    if      (str_contains($dec,'CONFIRMA'))          $resultado[$slug]['sc']   += $cnt;
    elseif  (str_contains($dec,'REVOCA'))            $resultado[$slug]['sv']   += $cnt;
    elseif  (str_contains($dec,'MODIFICA'))          $resultado[$slug]['sm']   += $cnt;
    elseif  (str_contains($dec,'EXTEMPORA'))         $resultado[$slug]['se']   += $cnt;
    elseif  (str_contains($dec,'NULIDAD'))           $resultado[$slug]['sn']   += $cnt;
    elseif  (str_contains($dec,'SALIDA IMPEDIMENTO')||
             (str_contains($dec,'IMPEDIMENTO')&&!str_contains($dec,'ENTRADA')))
                                                      $resultado[$slug]['ssp']  += $cnt;
    elseif  (str_contains($dec,'CONOCIMIENTO'))      $resultado[$slug]['srcp'] += $cnt;
    elseif  (str_contains($dec,'DESISTIMIENTO'))     $resultado[$slug]['sd']   += $cnt;
    else                                              $resultado[$slug]['so']   += $cnt;
}
$stmt->close();

// ── PASO 4: inventario final calculado ──────────────────
foreach ($resultado as $slug => &$r) {
    $ent = $r['rep'] + $r['ec'] + $r['ei']; // efectivas (excluye eo)
    $sal = $r['sc'] + $r['sv'] + $r['sm'] + $r['se'] + $r['sn']
         + $r['ssp'] + $r['srcp'] + $r['sd'] + $r['so'];
    $r['fin'] = max(0, $r['ini'] + $ent - $sal);
}
unset($r);

// ── Metadatos ────────────────────────────────────────────
$resultado['_meta'] = [
    'trimestre_actual'   => "T{$trim_act}-{$anio_act}",
    'trimestre_anterior' => "T{$trim_ant}-{$anio_ant}",
    'inicial_desde_bd'   => $hay_anterior,
    'mensaje_inicial'    => $hay_anterior
        ? "✅ Inventario inicial cargado desde T{$trim_ant}-{$anio_ant} (inventario final guardado)"
        : "⚠️ No hay trimestre anterior guardado. El inventario inicial está en 0. Guarde primero el trimestre anterior."
];

echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
