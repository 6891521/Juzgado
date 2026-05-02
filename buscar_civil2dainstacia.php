<?php
include("conexion.php");
header('Content-Type: application/json');

// 🧪 Log para depuración
file_put_contents("log.txt", "Petición recibida: " . json_encode($_GET) . "\n", FILE_APPEND);

// 🔧 Leer parámetros GET
$nro_proceso = $_GET['nro_proceso'] ?? '';
$origen = $_GET['origen'] ?? 'radicador';

$nro_proceso = trim($nro_proceso);
$respuesta = ["encontrado" => false];

if (!empty($nro_proceso)) {
    if ($origen === 'civil2dainstancia') {
        // 🔍 Buscar desde la tabla civil2dainstancia
        $consulta = "SELECT demanda, tipo_proceso, demandante, demandado 
                     FROM civil2dainstancia
                     WHERE TRIM(nro_proceso) = ?";
    } else {
        // 🔍 Buscar desde la tabla radicador
        $consulta = "SELECT demanda, tipo_proceso, demandante, demandado 
                     FROM radicador 
                     WHERE TRIM(nro_proceso) = ?";
    }

    // 🛠 Verificar conexión
    if (!$conexion) {
        $respuesta['error'] = "Error de conexión: " . mysqli_connect_error();
        echo json_encode($respuesta);
        exit;
    }

    $stmt = $conexion->prepare($consulta);
    if (!$stmt) {
        $respuesta['error'] = "Error en prepare: " . $conexion->error;
        echo json_encode($respuesta);
        exit;
    }

    $stmt->bind_param("s", $nro_proceso);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($fila = $resultado->fetch_assoc()) {
        $respuesta = [
            "encontrado"     => true,
            "demanda"        => $fila['demanda'] ?? '',
            "tipo_proceso"   => $fila['tipo_proceso'] ?? '',
            "demandante"     => $fila['demandante'] ?? '',
            "demandado"      => $fila['demandado'] ?? ''
        ];
    }

    $stmt->close();
}

echo json_encode($respuesta);
?>