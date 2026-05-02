<?php
include("conexion.php");
header('Content-Type: application/json');

$nro = $_GET['nro_proceso'] ?? '';
$respuesta = ["encontrado" => false];

if (!empty($nro)) {
    $sql = "SELECT demanda, tipo_proceso, demandante, demandado
            FROM radicador WHERE TRIM(nro_proceso) = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $nro);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($fila = $res->fetch_assoc()) {
        $respuesta = [
            "encontrado"    => true,
            "demanda"       => $fila['demanda'],
            "tipo_proceso"  => $fila['tipo_proceso'],
            "demandante"    => $fila['demandante'],
            "demandado"     => $fila['demandado']
        ];
    }
}

echo json_encode($respuesta);
?>