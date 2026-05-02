<?php
// buscar_otros_asuntos.php
include("conexion.php"); // Asegúrate de que este archivo maneje la conexión a tu base de datos
header('Content-Type: application/json');

$nro_proceso = $_GET['nro_proceso'] ?? '';
$accion = $_GET['accion'] ?? ''; // Recibimos la acción desde el frontend

$response = [
    "success" => false,
    "message" => "Ocurrió un error inesperado.",
    "data" => []
];

if (!$nro_proceso) {
    $response["message"] = "⚠️ Por favor, ingrese un número de proceso.";
    echo json_encode($response);
    exit;
}

// 1. Siempre buscamos en la tabla 'radicador' para verificar si el proceso existe allí.
$stmt_radicador = $conexion->prepare("SELECT Nro_Proceso, Tipo_Proceso, Demandante, Demandado, Fecha_Admision FROM radicador WHERE Nro_Proceso = ? LIMIT 1");
if ($stmt_radicador === false) {
    $response["message"] = "Error preparando la consulta de radicador: " . $conexion->error;
    echo json_encode($response);
    exit;
}
$stmt_radicador->bind_param("s", $nro_proceso);
$stmt_radicador->execute();
$resultado_radicador = $stmt_radicador->get_result();
$data_radicador = $resultado_radicador->fetch_assoc();
$stmt_radicador->close();

// 2. Buscamos en la tabla 'Otros_Asuntos' para ver si ya está registrado y obtener datos adicionales.
$stmt_otros_asuntos = $conexion->prepare("SELECT id_Otros_Asuntos, Tipo_Proceso, Demandante, Demandado, Fecha_Admision, Fecha_Decision, Cont_Admision, Cont_Decision, Decision FROM Otros_Asuntos WHERE nro_proceso = ? LIMIT 1");
if ($stmt_otros_asuntos === false) {
    $response["message"] = "Error preparando la consulta de Otros_Asuntos: " . $conexion->error;
    echo json_encode($response);
    exit;
}
$stmt_otros_asuntos->bind_param("s", $nro_proceso);
$stmt_otros_asuntos->execute();
$resultado_otros_asuntos = $stmt_otros_asuntos->get_result();
$data_otros_asuntos = $resultado_otros_asuntos->fetch_assoc();
$stmt_otros_asuntos->close();


if ($accion === 'nuevo_registro') {
    if ($data_otros_asuntos) {
        // Caso: El proceso ya existe en Otros_Asuntos.
        $response["success"] = true;
        $response["message"] = "✅ Proceso " . $nro_proceso . " ya existe en Otros Asuntos. Cargando datos para edición.";
        $response["data"] = array_merge($data_radicador ?: [], $data_otros_asuntos);
        $response["data"]["nro_proceso"] = $nro_proceso;
    } elseif ($data_radicador) {
        // Caso: El proceso existe en radicador pero no en Otros_Asuntos.
        $response["success"] = true;
        $response["message"] = "✅ Proceso " . $nro_proceso . " encontrado en Radicador. Puede registrarlo en Otros Asuntos.";
        $response["data"] = $data_radicador;
        $response["data"]["id_Otros_Asuntos"] = ""; // Para asegurar que se inserte como nuevo en 'Otros_Asuntos'
        $response["data"]["nro_proceso"] = $nro_proceso;
    } else {
        // Caso: No encontrado en ninguna tabla. Es un nuevo registro completamente manual.
        $response["success"] = true; // Sigue siendo un éxito porque permite un nuevo registro
        $response["message"] = "✅ Número de proceso " . $nro_proceso . " no encontrado. Puede registrar un nuevo proceso.";
        $response["data"] = [
            "nro_proceso" => $nro_proceso,
            "id_Otros_Asuntos" => "", // ID vacío para nuevo registro
            "demanda" => "Otros Asuntos", // Default value
            "Tipo_Proceso" => "",
            "Demandante" => "",
            "Demandado" => "",
            "Fecha_Admision" => "",
            "Fecha_Decision" => "",
            "Cont_Admision" => 0,
            "Cont_Decision" => 0,
            "Decision" => ""
        ];
    }
} elseif ($accion === 'ingreso_decision') {
    if ($data_otros_asuntos) {
        // Caso: El proceso existe en Otros_Asuntos, cargamos sus datos para la decisión.
        $response["success"] = true;
        $response["message"] = "✅ Proceso " . $nro_proceso . " encontrado en Otros Asuntos. Ingrese la decisión.";
        $response["data"] = array_merge($data_radicador ?: [], $data_otros_asuntos);
        $response["data"]["nro_proceso"] = $nro_proceso;
    } else {
        // Caso: No se encuentra en Otros_Asuntos, no se puede ingresar una decisión.
        $response["success"] = false; // Aquí sí es un fallo
        $response["message"] = "❌ Proceso " . $nro_proceso . " no encontrado en Otros Asuntos. No se puede ingresar decisión.";
    }
} else {
    $response["message"] = "⚠️ Acción no válida.";
    $response["success"] = false;
}

echo json_encode($response);
?>