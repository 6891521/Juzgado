<?php
/**
 * get_tutelas_detalle.php — versión FINAL
 * Modal de detalle: registros individuales por categoría y tipo.
 * ENTRADAS → radicador | SALIDAS → tutelas | INICIAL → radicador sin decisión
 */
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
include 'conexion.php';

$categoria = trim($_GET['categoria']    ?? '');
$tipo      = trim($_GET['tipo']         ?? '');
$fi        = trim($_GET['fecha_inicio'] ?? '');
$ff        = trim($_GET['fecha_fin']    ?? '');
$buscar    = trim($_GET['buscar']       ?? '');

if (!$fi || !$ff) {
    echo json_encode(['registros'=>[],'resumen'=>[]]);
    exit;
}

// ── Condición tipo_proceso por categoría ─────────────────
function condTipo($categoria, &$params, &$tipos) {
    $mapa = [
        'salud'                   => ['SALUD'],
        'seguridad_social'        => ['SEGURIDAD SOCIAL'],
        'vida'                    => ['VIDA'],
        'minimo_vital'            => ['MINIMO VITAL','MÍNIMO VITAL'],
        'igualdad'                => ['IGUALDAD'],
        'educacion'               => ['EDUCACION','EDUCACIÓN'],
        'debido_proceso'          => ['DEBIDO PROCESO'],
        'derecho_peticion'        => ['DERECHO PETICION','DERECHO PETICIÓN'],
        'informacion_publica'     => ['INFORMACI'],
        'providencias_judiciales' => ['PROVIDENCIA','HABEAS CORPUS'],
        'medio_ambiente'          => ['MEDIO AMBIENTE'],
    ];
    if (empty($categoria) || $categoria === 'otros') {
        // otros = no coincide con ninguna categoría conocida
        $excluir = ['SEGURIDAD SOCIAL','DERECHO PETICION','DERECHO PETICIÓN',
                    'DEBIDO PROCESO','MINIMO VITAL','MÍNIMO VITAL','IGUALDAD',
                    'EDUCACION','EDUCACIÓN','INFORMACI','PROVIDENCIA',
                    'HABEAS CORPUS','MEDIO AMBIENTE','SALUD','VIDA'];
        $cond = '';
        foreach ($excluir as $ex) {
            $cond   .= " AND tipo_proceso NOT LIKE ?";
            $params[] = "%$ex%";
            $tipos  .= 's';
        }
        return $cond;
    }
    if (!isset($mapa[$categoria])) return '';
    $frags = $mapa[$categoria];
    $parts = array_map(fn($f) => "tipo_proceso LIKE ?", $frags);
    $cond  = " AND (" . implode(' OR ', $parts) . ")";
    foreach ($frags as $f) { $params[] = "%$f%"; $tipos .= 's'; }
    return $cond;
}

$registros = [];
$resumen   = [];

// ── MODO: pendientes del trimestre anterior ───────────────
if ($tipo === 'pendiente') {
    $params = [$fi, $ff]; $tipos = 'ss';
    $cond_tipo = condTipo($categoria, $params, $tipos);
    $cond_bus  = '';
    if (!empty($buscar)) {
        $like = "%$buscar%";
        $cond_bus = " AND (r.nro_proceso LIKE ? OR r.demandante LIKE ? OR r.demandado LIKE ?)";
        $params[] = $like; $params[] = $like; $params[] = $like; $tipos .= 'sss';
    }
    $sql = "
        SELECT r.nro_proceso, r.fecha_admision, r.demanda, r.tipo_proceso,
               r.demandante, r.demandado, r.entrada, r.instancia, r.estado AS Estado,
               r.sustanciador AS elaboro,
               t.fecha_decision, t.decision
        FROM radicador r
        LEFT JOIN tutelas t ON t.nro_proceso = r.nro_proceso
        WHERE r.demanda IN ('TUTELA','TUTELA REINGRESO')
          AND r.fecha_admision < ?
          AND NOT EXISTS (
              SELECT 1 FROM tutelas t2
              WHERE t2.nro_proceso = r.nro_proceso
                AND t2.fecha_decision BETWEEN '1900-01-01' AND ?
                AND t2.decision IS NOT NULL AND t2.decision != ''
          )
          $cond_tipo $cond_bus
        ORDER BY r.fecha_admision ASC
        LIMIT 500
    ";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($tipos, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($f = $res->fetch_assoc()) {
        $f['tipo_movimiento'] = 'PENDIENTE ANTERIOR';
        $registros[] = $f;
    }
    $stmt->close();
    $resumen = ['PENDIENTE ANTERIOR' => count($registros)];
}

// ── MODO: entradas (desde radicador) ─────────────────────
elseif ($tipo === 'entrada' || in_array($tipo, ['POR REPARTO','REPARTO AUTO','REPARTO SENTENCIAS','REINGRESO','INGRESO POR COMPETENCIA','QUEJA','rep','rei','ec','ei','eo'])) {
    $params = [$fi, $ff]; $tipos = 'ss';
    $cond_tipo = condTipo($categoria, $params, $tipos);

    // Filtro por tipo de entrada específico
    $cond_ent = '';
    if (!empty($tipo) && $tipo !== 'entrada') {
        // Mapear slugs cortos a valores BD
        $map_entrada = [
            'rep' => ['POR REPARTO','REPARTO AUTO','REPARTO SENTENCIAS'],
            'rei' => ['REINGRESO'],
            'ec'  => ['INGRESO POR COMPETENCIA'],
            'eo'  => ['QUEJA'],
        ];
        if (isset($map_entrada[$tipo])) {
            $vals = $map_entrada[$tipo];
            $placeholders = implode(',', array_fill(0, count($vals), '?'));
            $cond_ent = " AND r.entrada IN ($placeholders)";
            foreach ($vals as $v) { $params[] = $v; $tipos .= 's'; }
        } else {
            $cond_ent = " AND r.entrada LIKE ?";
            $params[] = "%$tipo%"; $tipos .= 's';
        }
    }

    $cond_bus = '';
    if (!empty($buscar)) {
        $like = "%$buscar%";
        $cond_bus = " AND (r.nro_proceso LIKE ? OR r.demandante LIKE ? OR r.demandado LIKE ?)";
        $params[] = $like; $params[] = $like; $params[] = $like; $tipos .= 'sss';
    }

    $sql = "
        SELECT r.nro_proceso, r.fecha_admision, r.demanda, r.tipo_proceso,
               r.demandante, r.demandado, r.entrada, r.instancia, r.estado AS Estado,
               r.sustanciador AS elaboro,
               t.fecha_decision, t.decision
        FROM radicador r
        LEFT JOIN tutelas t ON t.nro_proceso = r.nro_proceso
        WHERE r.demanda IN ('TUTELA','TUTELA REINGRESO')
          AND r.fecha_admision BETWEEN ? AND ?
          $cond_tipo $cond_ent $cond_bus
        ORDER BY r.fecha_admision ASC
        LIMIT 500
    ";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($tipos, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($f = $res->fetch_assoc()) {
        $f['tipo_movimiento'] = 'ENTRADA: ' . ($f['entrada'] ?? 'REPARTO');
        $registros[] = $f;
    }
    $stmt->close();

    // Resumen por tipo de entrada
    $sql_res = "SELECT r.entrada AS tipo, COUNT(*) AS cnt
                FROM radicador r
                WHERE r.demanda IN ('TUTELA','TUTELA REINGRESO')
                  AND r.fecha_admision BETWEEN ? AND ?
                  $cond_tipo $cond_ent $cond_bus
                GROUP BY r.entrada ORDER BY cnt DESC";
    // Reutilizar mismos params
    $stmt2 = $conexion->prepare($sql_res);
    $stmt2->bind_param($tipos, ...$params);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    while ($r = $res2->fetch_assoc()) $resumen[$r['tipo']] = (int)$r['cnt'];
    $stmt2->close();
}

// ── MODO: salidas (desde tutelas) ─────────────────────────
else {
    $params = [$fi, $ff]; $tipos = 'ss';
    $cond_tipo = condTipo($categoria, $params, $tipos);

    // Filtro decisión específica
    $cond_dec = '';
    if (!empty($tipo) && $tipo !== 'salida') {
        $cond_dec = " AND t.decision LIKE ?";
        $params[] = "%$tipo%"; $tipos .= 's';
    }

    $cond_bus = '';
    if (!empty($buscar)) {
        $like = "%$buscar%";
        $cond_bus = " AND (t.nro_proceso LIKE ? OR t.demandante LIKE ? OR t.demandado LIKE ?)";
        $params[] = $like; $params[] = $like; $params[] = $like; $tipos .= 'sss';
    }

    // Reemplazar alias de tabla en cond_tipo
    $cond_tipo_t = str_replace('tipo_proceso', 't.tipo_proceso', $cond_tipo);

    $sql = "
        SELECT t.id_tutelas, t.nro_proceso, t.demanda, t.tipo_proceso,
               t.demandante, t.demandado, t.fecha_admision,
               t.fecha_decision, t.decision, t.elaboro,
               t.Estado, t.entradas AS entrada,
               r.entrada AS entrada_radicador
        FROM tutelas t
        LEFT JOIN radicador r ON r.nro_proceso = t.nro_proceso
        WHERE t.fecha_decision BETWEEN ? AND ?
          AND t.decision IS NOT NULL AND t.decision != ''
          $cond_tipo_t $cond_dec $cond_bus
        ORDER BY t.fecha_decision ASC
        LIMIT 500
    ";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($tipos, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($f = $res->fetch_assoc()) {
        $f['tipo_movimiento'] = 'SALIDA: ' . ($f['decision'] ?? '');
        $registros[] = $f;
    }
    $stmt->close();

    // Resumen por decisión
    $sql_res = "SELECT t.decision AS tipo, COUNT(*) AS cnt
                FROM tutelas t
                WHERE t.fecha_decision BETWEEN ? AND ?
                  AND t.decision IS NOT NULL AND t.decision != ''
                  $cond_tipo_t $cond_dec $cond_bus
                GROUP BY t.decision ORDER BY cnt DESC";
    $stmt2 = $conexion->prepare($sql_res);
    $stmt2->bind_param($tipos, ...$params);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    while ($r = $res2->fetch_assoc()) $resumen[$r['tipo']] = (int)$r['cnt'];
    $stmt2->close();
}

echo json_encode([
    'registros' => $registros,
    'resumen'   => $resumen,
    'total'     => count($registros)
], JSON_UNESCAPED_UNICODE);
