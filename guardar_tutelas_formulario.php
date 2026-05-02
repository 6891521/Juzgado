<?php
/**
 * guardar_tutelas_formulario.php
 * Guarda el formulario en la tabla reportes_trimestrales_tutelas
 * usando anio + trimestre como identificador del periodo.
 *
 * Estructura de la tabla:
 *   anio, trimestre, categoria,
 *   inventario_inicial, reparto, reingreso, competencia_entrada,
 *   impedimento_entrada, otras_entradas,
 *   concede, niega, improcedente, falta_competencia,
 *   salida_impedimentos, hecho_superado, rechaza,
 *   rechaza_conocimiento_previo, retiro_voluntario, otras_salidas,
 *   inventario_final, derechos_tutelados
 */
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
include 'conexion.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['fecha_inicio']) || empty($input['fecha_fin']) || empty($input['categorias'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
    exit;
}

$fi         = $input['fecha_inicio']; // yyyy-mm-dd
$ff         = $input['fecha_fin'];
$categorias = $input['categorias'];

// Calcular año y trimestre a partir de fecha_inicio
$mes   = (int)date('m', strtotime($fi));
$anio  = (int)date('Y', strtotime($fi));
$trimestre = ceil($mes / 3); // 1=Ene-Mar, 2=Abr-Jun, 3=Jul-Sep, 4=Oct-Dic

// Mapeo columnas formulario → campos tabla
// slug formulario → campo en reportes_trimestrales_tutelas
$map_cols = [
    'ini' => 'inventario_inicial',
    'rep' => 'reparto',
    'rei' => 'reingreso',
    'ec'  => 'competencia_entrada',
    'ei'  => 'impedimento_entrada',
    'eo'  => 'otras_entradas',
    'sc'  => 'concede',
    'sn'  => 'niega',
    'si'  => 'improcedente',
    'sf'  => 'falta_competencia',
    'sm'  => 'salida_impedimentos',
    'sh'  => 'hecho_superado',
    'sr'  => 'rechaza',
    'sp'  => 'rechaza_conocimiento_previo',
    'sv'  => 'retiro_voluntario',
    'so'  => 'otras_salidas',
    'sa'  => 'procesos_acumulados',  // por si existe el campo
    'fin' => 'inventario_final',
    'tut' => 'derechos_tutelados',
];

// Verificar qué columnas existen realmente en la tabla
$cols_existentes = [];
$res_cols = $conexion->query("DESCRIBE reportes_trimestrales_tutelas");
while ($col = $res_cols->fetch_assoc()) {
    $cols_existentes[] = $col['Field'];
}

$conexion->begin_transaction();
try {
    foreach ($categorias as $slug => $vals) {
        // Construir SET dinámico solo con columnas que existen
        $set_parts = [];
        $params    = [];
        $tipos     = '';

        foreach ($map_cols as $form_col => $db_col) {
            if (in_array($db_col, $cols_existentes)) {
                $set_parts[] = "$db_col = ?";
                $params[]    = (int)($vals[$form_col] ?? 0);
                $tipos      .= 'i';
            }
        }

        if (empty($set_parts)) continue;

        // INSERT ... ON DUPLICATE KEY UPDATE
        $sql = "INSERT INTO reportes_trimestrales_tutelas
                    (anio, trimestre, categoria, " . implode(', ', array_map(fn($p) => explode(' =', $p)[0], $set_parts)) . ")
                VALUES
                    (?, ?, ?, " . str_repeat('?,', count($set_parts) - 1) . "?)
                ON DUPLICATE KEY UPDATE
                    " . implode(', ', $set_parts);

        // Params: primero INSERT (anio, trimestre, categoria, vals...) luego UPDATE (vals...)
        $all_params = array_merge([$anio, $trimestre, $slug], $params, $params);
        $all_tipos  = 'iis' . $tipos . $tipos;

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param($all_tipos, ...$all_params);
        $stmt->execute();
        $stmt->close();
    }

    // Actualizar periodo en formulario_tutelas_periodos si existe
    if (in_array('formulario_tutelas_periodos', array_column(
        $conexion->query("SHOW TABLES LIKE 'formulario_tutelas_periodos'")->fetch_all(), 0))) {
        $stmt = $conexion->prepare("INSERT INTO formulario_tutelas_periodos
            (fecha_inicio, fecha_fin) VALUES (?,?)
            ON DUPLICATE KEY UPDATE fecha_inicio=fecha_inicio");
        $stmt->bind_param('ss', $fi, $ff);
        $stmt->execute();
        $stmt->close();
    }

    $conexion->commit();
    echo json_encode([
        'ok'        => true,
        'msg'       => "Guardado correctamente — Año $anio Trimestre $trimestre",
        'anio'      => $anio,
        'trimestre' => $trimestre
    ]);

} catch (Exception $e) {
    $conexion->rollback();
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
}
