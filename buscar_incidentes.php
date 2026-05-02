<?php
// Establecer el encabezado JSON
header('Content-Type: application/json');
include("conexion.php"); // Incluye la conexión a la base de datos

// Configuración de errores para depuración (solo en desarrollo)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Estructura de respuesta predeterminada
$respuesta = [
    "encontrado" => false,
    "origen" => "",
    "nro_proceso" => "",
    "demanda" => "",
    "tipo_proceso" => "",
    "demandante" => "",
    "demandado" => "",
    "fecha_admision" => "",
    "fecha_decision" => "",
    "decision" => "",
    "cont_admision" => 0,
    "cont_decision" => 0,
    "elaboro" => "",
    "Estado" => "",
    "message" => ""
];

// --- 1. CAPTURA Y VALIDACIÓN DE PARÁMETROS ---
$nro_proceso = trim($_GET['nro_proceso'] ?? '');
$origen = trim($_GET['origen'] ?? ''); // Captura la acción seleccionada: 'nuevo' o 'ingresar_decision'

if (!$conexion || $conexion->connect_error) {
    $respuesta["message"] = "Error de conexión: " . $conexion->connect_error;
    echo json_encode($respuesta);
    exit;
}

if (empty($nro_proceso) || empty($origen)) {
    // Si falta el número de proceso o la acción, devuelve error
    $respuesta["message"] = "El número de proceso y la acción son obligatorios.";
    echo json_encode($respuesta);
    exit;
}

// --- 2. LÓGICA DE BÚSQUEDA CONDICIONAL BASADA EN 'origen' ---

if ($origen === 'ingresar_decision') {
    // Modo: INGRESAR DECISIÓN -> Buscar en la tabla 'incidentes' (debe existir)
    $query_incidentes = "SELECT nro_proceso, demanda, tipo_proceso, demandante, demandado,
                         fecha_admision, fecha_decision, decision,
                         cont_admision, cont_decision, elaboro, Estado
                         FROM incidentes
                         WHERE nro_proceso = ?";

    $stmt = $conexion->prepare($query_incidentes);
    if ($stmt === false) {
        $respuesta["message"] = "Error preparando consulta incidentes: " . $conexion->error;
        $conexion->close();
        echo json_encode($respuesta);
        exit;
    }
    $stmt->bind_param("s", $nro_proceso);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($fila = $resultado->fetch_assoc()) {
        $respuesta = array_merge($respuesta, [
            "encontrado" => true,
            "origen" => "incidentes",
            "nro_proceso" => $fila["nro_proceso"] ?? '',
            "demanda" => $fila["demanda"] ?? '',
            "tipo_proceso" => $fila["tipo_proceso"] ?? '',
            "demandante" => $fila["demandante"] ?? '',
            "demandado" => $fila["demandado"] ?? '',
            // Formatear fechas
            "fecha_admision" => !empty($fila["fecha_admision"]) ? date('Y-m-d', strtotime($fila["fecha_admision"])) : '',
            "fecha_decision" => !empty($fila["fecha_decision"]) ? date('Y-m-d', strtotime($fila["fecha_decision"])) : '',
            "decision" => $fila["decision"] ?? '',
            "cont_admision" => $fila["cont_admision"] ?? 0,
            "cont_decision" => $fila["cont_decision"] ?? 0,
            "elaboro" => $fila["elaboro"] ?? '',
            "Estado" => $fila["Estado"] ?? ''
        ]);
        $respuesta["message"] = "Registro de incidente encontrado y listo para ingresar decisión.";
    } else {
        $respuesta["message"] = "Error: El proceso NO se encontró en la tabla de Incidentes (debe existir para Ingresar Decisión).";
    }
    $stmt->close();

} elseif ($origen === 'nuevo') {
    // Modo: NUEVO REGISTRO -> Buscar en la tabla 'radicador' (debe existir en el origen)
    $query_radicador = "SELECT nro_proceso, tipo_proceso, demandante, demandado, fecha_admision
                         FROM radicador
                         WHERE nro_proceso = ?";

    $stmt = $conexion->prepare($query_radicador);
    if ($stmt === false) {
        $respuesta["message"] = "Error preparando consulta radicador: " . $conexion->error;
        $conexion->close();
        echo json_encode($respuesta);
        exit;
    }
    $stmt->bind_param("s", $nro_proceso);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($fila = $resultado->fetch_assoc()) {
        $respuesta = array_merge($respuesta, [
            "encontrado" => true,
            "origen" => "radicador",
            "nro_proceso" => $fila["nro_proceso"] ?? '',
            // Campos llenados automáticamente desde radicador o por defecto
            "demanda" => "INCIDENTE", 
            "tipo_proceso" => $fila["tipo_proceso"] ?? '',
            "demandante" => $fila["demandante"] ?? '',
            "demandado" => $fila["demandado"] ?? '',
            "fecha_admision" => !empty($fila["fecha_admision"]) ? date('Y-m-d', strtotime($fila["fecha_admision"])) : '',
            "cont_admision" => 1, // Contador inicial sugerido para nuevo registro
            "Estado" => 'VIGENTE', 
            // Campos de decisión se dejan vacíos por defecto
            "fecha_decision" => '',
            "decision" => '',
            "cont_decision" => 0,
            "elaboro" => '' 
        ]);
        $respuesta["message"] = "Proceso encontrado en Radicador. Listo para nuevo registro de incidente.";
    } else {
        $respuesta["message"] = "Error: Proceso NO se encontró en la tabla de Radicador.";
    }
    $stmt->close();
}


$conexion->close();
echo json_encode($respuesta);
?>
