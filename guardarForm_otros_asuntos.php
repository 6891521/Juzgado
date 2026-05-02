<?php
// guardarForm_otros_asuntos.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json'); // Para responder en JSON a las peticiones AJAX

include("conexion.php"); // Tu archivo de conexión a la base de datos

// Función para convertir dd/mm/yyyy o ddmmyyyy a yyyy-mm-dd
// La función convertirFecha que tienes es para formatos de fecha ingresados manualmente (como 01/01/2023 o 01012023).
// Sin embargo, si el input type="date" del HTML se envía, el formato ya es YYYY-MM-DD.
// Por seguridad, la mantenemos, pero el input[type="date"] ya envía un formato compatible.
function convertirFecha($fecha) {
    if (empty($fecha)) {
        return null; // Si está vacío, retorna NULL para la base de datos
    }
    // Si ya viene en formato YYYY-MM-DD (de input type="date"), lo devolvemos directamente
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return $fecha;
    }
    // Intentar convertir de DD/MM/YYYY o DD-MM-YYYY
    $partes = preg_split('/[\/\-]/', $fecha);
    if (count($partes) === 3) {
        $dia = $partes[0];
        $mes = $partes[1];
        $anio = $partes[2];
        if (checkdate((int)$mes, (int)$dia, (int)$anio)) {
            return "{$anio}-{$mes}-{$dia}";
        }
    }
    // Intentar convertir de DDMMAAAA
    if (preg_match('/^(\d{2})(\d{2})(\d{4})$/', $fecha, $matches)) {
        $dia = $matches[1];
        $mes = $matches[2];
        $anio = $matches[3];
        if (checkdate((int)$mes, (int)$dia, (int)$anio)) {
            return "{$anio}-{$mes}-{$dia}";
        }
    }
    return null; // Retorna NULL si el formato no es correcto o la fecha no es válida
}


// Recopilar datos del formulario usando $_POST
// ¡IMPORTANTE: Asegúrate que los 'name' de tus inputs HTML coincidan con estas claves!
$id_Otros_Asuntos = $_POST['id_Otros_Asuntos'] ?? null; // ID para actualizaciones
$accion = $_POST['accion'] ?? ''; // 'nuevo_registro' o 'ingreso_decision'
$nro_proceso = trim($_POST['nro_proceso'] ?? '');
$demanda = trim($_POST['demanda'] ?? 'Otros Asuntos'); // Valor por defecto "Otros Asuntos"
$tipo_proceso = trim($_POST['tipo_proceso'] ?? '');
$demandante = trim($_POST['demandante'] ?? '');
$demandado = trim($_POST['demandado'] ?? '');

$fecha_admision_db = convertirFecha($_POST['fecha_admision'] ?? '');
$fecha_decision_db = convertirFecha($_POST['fecha_decision'] ?? ''); // Puede ser null

$cont_admision = (int)($_POST['cont_admision'] ?? 0);
$cont_decision = (int)($_POST['cont_decision'] ?? 0);
$decision = trim($_POST['decision'] ?? '');

// --- Validaciones iniciales básicas ---
if (empty($accion)) {
    echo json_encode(['success' => false, 'message' => 'La acción (nuevo registro / ingreso decisión) no ha sido especificada.']);
    exit();
}
if (empty($nro_proceso)) {
    echo json_encode(['success' => false, 'message' => 'El número de proceso es obligatorio.']);
    exit();
}

try {
    if ($accion === 'nuevo_registro') {
        // --- Lógica para INSERTAR un nuevo registro ---

        // Validar que el número de proceso no exista ya en la tabla 'otros_asuntos'
        $stmt_check = $conexion->prepare("SELECT id_Otros_Asuntos FROM otros_asuntos WHERE nro_proceso = ?");
        if ($stmt_check === false) {
            throw new Exception("Error al preparar la verificación de duplicados: " . $conexion->error);
        }
        $stmt_check->bind_param("s", $nro_proceso);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'El número de proceso ya existe en Otros Asuntos. Si desea agregar una decisión, seleccione "Ingreso Decisión".']);
            $stmt_check->close();
            exit();
        }
        $stmt_check->close();

        // Validar campos obligatorios para un NUEVO REGISTRO
        if (empty($tipo_proceso) || empty($demandante) || empty($demandado) || empty($fecha_admision_db)) {
             echo json_encode(['success' => false, 'message' => 'Para un Nuevo Registro, los campos Tipo de Proceso, Demandante, Demandado y Fecha de Admisión son obligatorios.']);
             exit();
        }

        $query = "INSERT INTO otros_asuntos (
                        nro_proceso, Demanda, Tipo_Proceso, Demandante, Demandado,
                        Fecha_Admision, Fecha_Decision, Cont_Admision, Cont_Decision, Decision
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conexion->prepare($query);
        if ($stmt === false) {
            throw new Exception("Error al preparar la consulta de inserción: " . $conexion->error);
        }

        // 'ssssssiiss' -> tipos de datos para bind_param
        // (s=string, i=integer). Orden: nro, demanda, tipo, demandante, demandado, f_admision, f_decision, cont_admision, cont_decision, decision
        $stmt->bind_param("ssssssiiss",
                          $nro_proceso,
                          $demanda,
                          $tipo_proceso,
                          $demandante,
                          $demandado,
                          $fecha_admision_db,
                          $fecha_decision_db, // Puede ser NULL
                          $cont_admision,
                          $cont_decision,
                          $decision);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Nuevo registro guardado exitosamente.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al guardar el nuevo registro: ' . $stmt->error]);
        }
        $stmt->close();

    } elseif ($accion === 'ingreso_decision') {
        // --- Lógica para ACTUALIZAR un registro existente (ingresar decisión) ---

        // Es CRUCIAL tener el ID del registro para actualizar
        if (empty($id_Otros_Asuntos)) {
            echo json_encode(['success' => false, 'message' => 'No se proporcionó el ID del registro para actualizar la decisión.']);
            exit();
        }

        // Validar campos obligatorios para la decisión
        if (empty($fecha_decision_db) || empty($decision)) {
            echo json_encode(['success' => false, 'message' => 'Para ingresar una Decisión, la Fecha de Decisión y la Decisión son obligatorias.']);
            exit();
        }

        // Preparamos la consulta para actualizar solo los campos de decisión
        $query = "UPDATE otros_asuntos SET
                      Fecha_Decision = ?,
                      Cont_Decision = ?,
                      Decision = ?
                  WHERE id_Otros_Asuntos = ?";

        $stmt = $conexion->prepare($query);
        if ($stmt === false) {
            throw new Exception("Error al preparar la consulta de actualización: " . $conexion->error);
        }

        // 'siis' -> tipos de datos para bind_param (f_decision, cont_decision, decision, id)
        $stmt->bind_param("siis",
                          $fecha_decision_db,
                          $cont_decision,
                          $decision,
                          $id_Otros_Asuntos); // Usar el ID para el WHERE

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Decisión ingresada/actualizada exitosamente.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar la decisión: ' . $stmt->error]);
        }
        $stmt->close();

    } else {
        echo json_encode(['success' => false, 'message' => 'Acción no reconocida.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Excepción en el servidor: ' . $e->getMessage()]);
}

$conexion->close();
?>