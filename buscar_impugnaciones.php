<?php
/**
 * BUSCAR_IMPUGNACIONES.php
 * API para buscar información de un proceso por su número (nro_proceso).
 * - Prioriza la búsqueda en 'impugnaciones' (registro completo).
 * - Si no lo encuentra, busca en 'radicador' (registro inicial).
 * Retorna la información completa en formato JSON.
 */

header('Content-Type: application/json');
// Incluye el archivo que establece la conexión a la base de datos ($conexion)
include("conexion.php");

// Estructura de respuesta inicial (incluye todos los campos)
$respuesta = [
    "encontrado" => false,
    "origen" => "",
    "nro_proceso" => "",
    "tipo_proceso" => "",
    "demandante" => "",
    "demandado" => "",
    "fecha_admision" => "",
    "fecha_decision" => "",
    "decision" => "",
    "cont_admision" => "", // Dejamos como string para evitar el 0 si es null
    "cont_decision" => "", // Dejamos como string para evitar el 0 si es null
    "elaboro" => "",
    "Estado" => "",
    "message" => ""
];

$nro_proceso = trim($_GET['nro_proceso'] ?? '');

if (!isset($conexion) || $conexion->connect_error) {
    $respuesta["message"] = "Error de conexión a la base de datos: " . ($conexion->connect_error ?? 'Conexión no definida.');
    echo json_encode($respuesta);
    exit;
}

if (empty($nro_proceso)) {
    $respuesta["message"] = "El número de proceso es obligatorio.";
    $conexion->close();
    echo json_encode($respuesta);
    exit;
}

// 1. INTENTAR BUSCAR EN LA TABLA impugnaciones
$query_impugnaciones = "SELECT nro_proceso, tipo_proceso, demandante, demandado,
                         fecha_admision, fecha_decision, decision,
                         cont_admision, cont_decision, elaboro, Estado
                         FROM impugnaciones
                         WHERE nro_proceso = ? LIMIT 1";

$stmt_impugnaciones = $conexion->prepare($query_impugnaciones);

if ($stmt_impugnaciones === false) {
    $respuesta["message"] = "Error preparando consulta impugnaciones: " . $conexion->error;
    $conexion->close();
    echo json_encode($respuesta);
    exit;
}

if (!$stmt_impugnaciones->bind_param("s", $nro_proceso) || !$stmt_impugnaciones->execute()) {
    $respuesta["message"] = "Error ejecutando consulta impugnaciones: " . $stmt_impugnaciones->error;
    $stmt_impugnaciones->close();
    $conexion->close();
    echo json_encode($respuesta);
    exit;
}

$resultado = $stmt_impugnaciones->get_result();

if ($fila = $resultado->fetch_assoc()) {
    $respuesta = array_merge($respuesta, [
        "encontrado" => true,
        "origen" => "impugnaciones",
        "nro_proceso" => $fila["nro_proceso"] ?? '',
        "tipo_proceso" => $fila["tipo_proceso"] ?? '',
        "demandante" => $fila["demandante"] ?? '',
        "demandado" => $fila["demandado"] ?? '',
        // Formatear fechas y tratar '0000-00-00'
        "fecha_admision" => (isset($fila["fecha_admision"]) && $fila["fecha_admision"] !== '0000-00-00') ? $fila["fecha_admision"] : '',
        "fecha_decision" => (isset($fila["fecha_decision"]) && $fila["fecha_decision"] !== '0000-00-00') ? $fila["fecha_decision"] : '',
        "decision" => $fila["decision"] ?? '',
        // Coercionar a string si es necesario para el JS
        "cont_admision" => $fila["cont_admision"] ?? '', 
        "cont_decision" => $fila["cont_decision"] ?? '',
        "elaboro" => $fila["elaboro"] ?? '',
        "Estado" => $fila["Estado"] ?? ''
    ]);
    $respuesta["message"] = "Registro encontrado en impugnaciones.";
}
$stmt_impugnaciones->close();


// 2. SI NO SE ENCONTRÓ EN impugnaciones, BUSCAR EN LA TABLA radicador
if (!$respuesta["encontrado"]) {
    // Buscar con el número exacto en radicador
    $query_radicador = "SELECT nro_proceso, tipo_proceso, demandante, demandado, fecha_admision
                         FROM radicador
                         WHERE nro_proceso = ? LIMIT 1";

    $stmt_radicador = $conexion->prepare($query_radicador);

    if ($stmt_radicador === false) {
        $respuesta["message"] = "Error preparando consulta radicador: " . $conexion->error;
        $conexion->close();
        echo json_encode($respuesta);
        exit;
    }

    if (!$stmt_radicador->bind_param("s", $nro_proceso) || !$stmt_radicador->execute()) {
        $respuesta["message"] = "Error ejecutando consulta radicador: " . $stmt_radicador->error;
        $stmt_radicador->close();
        $conexion->close();
        echo json_encode($respuesta);
        exit;
    }

    $resultado = $stmt_radicador->get_result();

    if ($fila = $resultado->fetch_assoc()) {
        $respuesta = array_merge($respuesta, [
            "encontrado" => true,
            "origen" => "radicador",
            "nro_proceso" => $fila["nro_proceso"] ?? '',
            "tipo_proceso" => $fila["tipo_proceso"] ?? '',
            "demandante" => $fila["demandante"] ?? '',
            "demandado" => $fila["demandado"] ?? '',
            "fecha_admision" => (isset($fila["fecha_admision"]) && $fila["fecha_admision"] !== '0000-00-00') ? $fila["fecha_admision"] : ''
            // Campos de decisión y otros se dejan vacíos (se inician en la respuesta por defecto)
        ]);
        $respuesta["message"] = "Registro inicial encontrado en radicador.";
    } else {
        $respuesta["message"] = "No se encontró el proceso con el número {$nro_proceso} en ninguna tabla.";
    }
    $stmt_radicador->close();
}


// 3. Cierre de conexión final y envío de respuesta
$conexion->close();
echo json_encode($respuesta);
?>