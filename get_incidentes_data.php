<?php
/**
 * get_incidentes_data.php
 * API JSON para la Sección 16 SIERJU – Incidentes de Desacato
 *
 * LÓGICA:
 *  - Todo lo que está en la tabla "incidentes" ES un incidente de desacato.
 *  - 16.3.1 Ingreso del periodo  → COUNT por fecha_admision en el rango
 *  - 16.3.2 Reingreso (Nulidad)  → siempre 0 (se ajusta manualmente en el formulario)
 *  - 16.3.3 Otras entradas       → siempre 0 (se ajusta manualmente en el formulario)
 *  - 16.4.1 Sanciona             → decision LIKE '%SANCIONA%' (y no contiene 'NO')
 *  - 16.4.2 No sanciona - Archiva→ decision LIKE '%ARCHIVA%' o 'NO SANCIONA'
 *  - 16.4.3 Otras salidas        → cualquier otra decision con fecha_decision en rango
 *  - 16.2  Inv. inicial          → inventario_final del periodo anterior (de historial)
 */
require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

$fi = $_GET['fecha_inicio'] ?? '';
$ff = $_GET['fecha_fin']    ?? '';

if (!$fi || !$ff) {
    echo json_encode(['error' => 'Parámetros fecha_inicio y fecha_fin son obligatorios.']);
    exit;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fi) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ff)) {
    echo json_encode(['error' => 'Formato de fecha inválido. Use YYYY-MM-DD.']);
    exit;
}

$categorias = [
    'salud'               => 'SALUD',
    'seguridad_social'    => 'SEGURIDAD SOCIAL',
    'vida'                => 'VIDA',
    'minimo_vital'        => 'MÍNIMO VITAL',
    'igualdad'            => 'IGUALDAD',
    'educacion'           => 'EDUCACIÓN',
    'debido_proceso'      => 'DEBIDO PROCESO',
    'derecho_peticion'    => 'DERECHO PETICIÓN',
    'info_publica'        => 'DERECHO A LA INFORMACIÓN PÚBLICA',
    'contra_providencias' => 'CONTRA PROVIDENCIAS JUDICIALES',
    'otros'               => 'OTROS',
];

$cero = array_fill_keys(array_keys($categorias), 0);
$res  = [
    'inv_inicial'     => $cero,
    'ingreso_periodo' => $cero,
    'reingreso'       => $cero,
    'otras_entradas'  => $cero,
    'salidas'         => [],
];
foreach (array_keys($categorias) as $k) {
    $res['salidas'][$k] = ['SANCIONA' => 0, 'ARCHIVA' => 0, 'OTRAS' => 0];
}

function resolverCat(string $tipo): string {
    $t = strtolower(trim($tipo));
    $mapa = [
        'salud'               => ['salud'],
        'seguridad_social'    => ['seguridad social','seguridad_social'],
        'vida'                => ['vida'],
        'minimo_vital'        => ['mínimo vital','minimo vital'],
        'igualdad'            => ['igualdad'],
        'educacion'           => ['educación','educacion'],
        'debido_proceso'      => ['debido proceso'],
        'derecho_peticion'    => ['derecho petición','derecho peticion','petición','peticion'],
        'info_publica'        => ['información pública','informacion publica'],
        'contra_providencias' => ['contra providencias','providencias judiciales'],
    ];
    foreach ($mapa as $clave => $palabras) {
        foreach ($palabras as $p) {
            if (strpos($t, $p) !== false) return $clave;
        }
    }
    return 'otros';
}

try {
    // 1. INVENTARIO INICIAL desde historial del periodo anterior
    $q_hist = $conexion->prepare(
        "SELECT categoria, inv_final FROM historial_incidentes
         WHERE periodo_fin = (
             SELECT MAX(periodo_fin) FROM historial_incidentes WHERE periodo_fin < ?
         )"
    );
    if ($q_hist) {
        $q_hist->bind_param("s", $fi);
        $q_hist->execute();
        $r_hist = $q_hist->get_result();
        $nombres_a_clave = array_flip($categorias);
        while ($row = $r_hist->fetch_assoc()) {
            $nombre = strtoupper(trim($row['categoria']));
            $clave  = $nombres_a_clave[$nombre] ?? resolverCat($row['categoria']);
            if (isset($res['inv_inicial'][$clave])) {
                $res['inv_inicial'][$clave] = (int)$row['inv_final'];
            }
        }
    }

    // 2. ENTRADAS 16.3.1 – COUNT por fecha_admision
    $q_ent = $conexion->prepare(
        "SELECT tipo_proceso, COUNT(*) AS cant
         FROM incidentes
         WHERE demanda = 'INCIDENTE'
           AND fecha_admision BETWEEN ? AND ?
         GROUP BY tipo_proceso"
    );
    $q_ent->bind_param("ss", $fi, $ff);
    $q_ent->execute();
    $r_ent = $q_ent->get_result();
    while ($row = $r_ent->fetch_assoc()) {
        $cat = resolverCat($row['tipo_proceso']);
        $res['ingreso_periodo'][$cat] += (int)$row['cant'];
    }

    // 3. SALIDAS 16.4 – por decision y fecha_decision
    $q_sal = $conexion->prepare(
        "SELECT tipo_proceso,
                UPPER(TRIM(IFNULL(decision,''))) AS dec_up,
                SUM(cont_decision) AS cant
         FROM incidentes
         WHERE demanda = 'INCIDENTE'
           AND fecha_decision IS NOT NULL
           AND fecha_decision != '0000-00-00'
           AND fecha_decision BETWEEN ? AND ?
         GROUP BY tipo_proceso, dec_up"
    );
    $q_sal->bind_param("ss", $fi, $ff);
    $q_sal->execute();
    $r_sal = $q_sal->get_result();
    while ($row = $r_sal->fetch_assoc()) {
        $cat  = resolverCat($row['tipo_proceso']);
        $dec  = $row['dec_up'];
        $cant = (int)$row['cant'];
        if (strpos($dec, 'SANCIONA') !== false && strpos($dec, 'NO') === false) {
            $res['salidas'][$cat]['SANCIONA'] += $cant;
        } elseif (strpos($dec, 'ARCHIVA') !== false || strpos($dec, 'NO SANCIONA') !== false) {
            $res['salidas'][$cat]['ARCHIVA']  += $cant;
        } else {
            $res['salidas'][$cat]['OTRAS']    += $cant;
        }
    }

    echo json_encode($res, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
