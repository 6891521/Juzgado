<?php
/**
 * guardar_incidentes.php
 * Guarda (INSERT/UPDATE) el formulario Sección 16 en la tabla historial_incidentes.
 * Llamado vía POST con JSON body.
 */
require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'JSON inválido.']);
    exit;
}

$fi   = $input['fecha_inicio'] ?? '';
$ff   = $input['fecha_fin']    ?? '';
$rows = $input['filas']        ?? [];
$user = $input['usuario']      ?? 'sistema';

if (!$fi || !$ff || empty($rows)) {
    echo json_encode(['ok' => false, 'msg' => 'Datos incompletos.']);
    exit;
}

$sql = "INSERT INTO historial_incidentes
            (periodo_inicio, periodo_fin, categoria,
             inv_inicial, ingreso, reingreso, otras_entradas,
             sanciona, archiva, otras_salidas, inv_final, guardado_por)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            inv_inicial    = VALUES(inv_inicial),
            ingreso        = VALUES(ingreso),
            reingreso      = VALUES(reingreso),
            otras_entradas = VALUES(otras_entradas),
            sanciona       = VALUES(sanciona),
            archiva        = VALUES(archiva),
            otras_salidas  = VALUES(otras_salidas),
            inv_final      = VALUES(inv_final),
            guardado_por   = VALUES(guardado_por),
            fecha_guardado = CURRENT_TIMESTAMP";

$stmt = $conexion->prepare($sql);
if (!$stmt) {
    echo json_encode(['ok' => false, 'msg' => 'Error preparando consulta: ' . $conexion->error]);
    exit;
}

$conexion->begin_transaction();
try {
    foreach ($rows as $fila) {
        $cat  = $fila['categoria'];
        $ini  = (int)($fila['inv_inicial']    ?? 0);
        $ing  = (int)($fila['ingreso']         ?? 0);
        $rei  = (int)($fila['reingreso']       ?? 0);
        $oent = (int)($fila['otras_entradas']  ?? 0);
        $san  = (int)($fila['sanciona']        ?? 0);
        $arc  = (int)($fila['archiva']         ?? 0);
        $osal = (int)($fila['otras_salidas']   ?? 0);
        $fin  = (int)($fila['inv_final']       ?? 0);

        $stmt->bind_param("sssiiiiiiiis",
            $fi, $ff, $cat,
            $ini, $ing, $rei, $oent,
            $san, $arc, $osal, $fin,
            $user
        );
        $stmt->execute();
    }
    $conexion->commit();
    echo json_encode(['ok' => true, 'msg' => 'Datos guardados correctamente.']);
} catch (Exception $e) {
    $conexion->rollback();
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
}
