<?php
require_once 'conexion.php';
header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);

$anio = $input['anio'];
$tri = $input['tri'];
$estado = $input['estado']; // 'ABIERTO' o 'FINALIZADO'
$datos = $input['datos'];

// Verificación de seguridad: No guardar si ya está finalizado en la BD
$check = $conexion->query("SELECT estado FROM reportes_trimestrales_tutelas WHERE anio=$anio AND trimestre=$tri LIMIT 1");
if($check && $check->fetch_assoc()['estado'] == 'FINALIZADO'){
    echo json_encode(['mensaje' => 'Error: El reporte ya está finalizado y no permite cambios.']);
    exit;
}

$conexion->begin_transaction();
try {
    foreach($datos as $cat => $v){
        $sql = "INSERT INTO reportes_trimestrales_tutelas (anio, trimestre, categoria, inventario_inicial, reparto, reingreso, concede, inventario_final, derechos_tutelados, estado) 
                VALUES (?,?,?,?,?,?,?,?,?,?) 
                ON DUPLICATE KEY UPDATE 
                inventario_inicial=VALUES(inventario_inicial), reparto=VALUES(reparto), reingreso=VALUES(reingreso), concede=VALUES(concede), inventario_final=VALUES(inventario_final), derechos_tutelados=VALUES(derechos_tutelados), estado=VALUES(estado)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("iissiiiiss", $anio, $tri, $cat, $v['ini'], $v['rep'], $v['rei'], $v['sc'], $v['fin'], $v['tut'], $estado);
        $stmt->execute();
    }
    $conexion->commit();
    $msg = ($estado == 'FINALIZADO') ? "REPORTE ARCHIVADO Y BLOQUEADO." : "Cambios guardados temporalmente.";
    echo json_encode(['mensaje' => $msg]);
} catch (Exception $e) {
    $conexion->rollback();
    echo json_encode(['mensaje' => "Error: " . $e->getMessage()]);
}