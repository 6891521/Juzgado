<?php
// buscar_proceso_radicador.php

header('Content-Type: application/json'); // Siempre respondemos con JSON

// Incluir el archivo de conexión a la base de datos
// *** ¡IMPORTANTE! VERIFICA QUE LA RUTA A 'conexion.php' ES CORRECTA. ***
include("conexion.php"); 

// Verificar que la conexión a la base de datos sea exitosa
if ($conexion->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos: ' . $conexion->connect_error]);
    exit();
}

// Determinar el tipo de solicitud (GET para buscar, POST para actualizar)
$request_method = $_SERVER['REQUEST_METHOD'];

if ($request_method === 'GET') {
    // --- Lógica para BUSCAR un proceso (SELECT) ---
    if (isset($_GET['nro_proceso']) && !empty($_GET['nro_proceso'])) {
        $nro_proceso_buscado = $_GET['nro_proceso'];

        // Consulta SELECT: Asegúrate que los nombres de las columnas coincidan con tu tabla 'radicador'.
        $sql = "SELECT 
                    nro_proceso, 
                    fecha_admision, 
                    demanda, 
                    tipo_proceso, 
                    demandante, 
                    demandado, 
                    sustanciador, 
                    instancia, 
                    estado, 
                    conta_proceso 
                FROM radicador 
                WHERE nro_proceso = ?";

        $stmt = $conexion->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("s", $nro_proceso_buscado);
            $stmt->execute();
            $resultado = $stmt->get_result();

            if ($fila = $resultado->fetch_assoc()) {
                echo json_encode(['encontrado' => true, 'data' => $fila]);
            } else {
                echo json_encode(['encontrado' => false, 'message' => 'Número de proceso no encontrado en el radicador.']);
            }
            $stmt->close();
        } else {
            echo json_encode(['encontrado' => false, 'error' => 'Error al preparar la consulta SELECT: ' . $conexion->error]);
        }
    } else {
        echo json_encode(['encontrado' => false, 'error' => 'Número de proceso no proporcionado para la búsqueda.']);
    }

} elseif ($request_method === 'POST') {
    // --- Lógica para ACTUALIZAR un proceso (UPDATE) ---
    $input_json = file_get_contents('php://input');
    $data = json_decode($input_json, true); // Decodificar el JSON a un array asociativo

    // Verificar si los datos necesarios para la actualización están presentes
    if (isset($data['nro_proceso_original']) && !empty($data['nro_proceso_original'])) {
        $nro_proceso_original = $data['nro_proceso_original'];

        // Construir la consulta UPDATE dinámicamente o con todos los campos esperados
        // Asegúrate que los nombres de las columnas aquí coincidan con los de tu tabla y los que envías desde JS
        $sql = "UPDATE radicador SET
                    nro_proceso = ?, 
                    fecha_admision = ?, 
                    demanda = ?, 
                    tipo_proceso = ?, 
                    demandante = ?, 
                    demandado = ?, 
                    sustanciador = ?, 
                    instancia = ?, 
                    estado = ?, 
                    conta_proceso = ? 
                WHERE nro_proceso = ?"; // Cláusula WHERE para identificar el registro a actualizar

        $stmt = $conexion->prepare($sql);

        if ($stmt) {
            // Bindear los parámetros en el mismo orden que aparecen en el SET y luego el WHERE
            // "sssssssssis" => s=string, i=integer (para conta_proceso), s=string (para nro_proceso_original)
            $stmt->bind_param(
                "sssssssssis", // Tipos de los 10 campos a actualizar + el nro_proceso_original al final
                $data['nro_proceso'], // Este es el posible nuevo nro_proceso (si se edita, aunque no lo recomiendo)
                $data['fecha_admision'],
                $data['demanda'],
                $data['tipo_proceso'],
                $data['demandante'],
                $data['demandado'],
                $data['sustanciador'],
                $data['instancia'],
                $data['estado'],
                $data['conta_proceso'],
                $nro_proceso_original // El valor original para la cláusula WHERE
            );

            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo json_encode(['success' => true, 'message' => 'Proceso actualizado exitosamente.']);
                } else {
                    // Si no se afectaron filas, puede ser que el nro_proceso_original no existe
                    // o que los datos enviados son idénticos a los existentes (no hay cambios reales).
                    echo json_encode(['success' => false, 'message' => 'No se encontraron cambios para actualizar o el proceso original no existe.']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al ejecutar la actualización: ' . $stmt->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta UPDATE: ' . $conexion->error]);
        }

    } else {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos para la actualización. Se requiere nro_proceso_original.']);
    }

} else {
    // Método de solicitud no soportado
    http_response_code(405); // Método no permitido
    echo json_encode(['success' => false, 'message' => 'Método de solicitud no permitido.']);
}

$conexion->close();
?>