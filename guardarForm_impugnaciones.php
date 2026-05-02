<?php
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nro = $_POST['nro_proceso'] ?? '';
    $existe = false;

    // Verificar si ya existe el registro en impugnaciones
    $stmt = $conexion->prepare("SELECT id_impugnaciones FROM impugnaciones WHERE nro_proceso = ?");
    if (!$stmt) {
        die("❌ Error al preparar la consulta de verificación: " . $conexion->error);
    }
    $stmt->bind_param("s", $nro);
    $stmt->execute();
    $stmt->store_result();
    $existe = $stmt->num_rows > 0;
    $stmt->close();

    // Capturar campos del formulario
    $demanda        = $_POST['demanda']         ?? '';
    $tipo_proceso   = $_POST['tipo_proceso']    ?? '';
    $demandante     = $_POST['demandante']      ?? '';
    $demandado      = $_POST['demandado']       ?? '';
    $fecha_admision = $_POST['fecha_admision']  ?? '';
    $elaboro        = $_POST['elaboro']       ?? '';
    $estado         = $_POST['Estado']          ?? '';

    // Lógica para manejar campos No Nulo en la base de datos
    // Si el campo está vacío, se le asigna un valor por defecto aceptable
    $fecha_decision = !empty($_POST['fecha_decision']) ? $_POST['fecha_decision'] : '';
    $cont_admision  = isset($_POST['cont_admision']) && $_POST['cont_admision'] !== '' ? (int)$_POST['cont_admision'] : 0;
    $cont_decision  = isset($_POST['cont_decision']) && $_POST['cont_decision'] !== '' ? (int)$_POST['cont_decision'] : 0;
    $decision       = !empty($_POST['decision']) ? $_POST['decision'] : '';

    // Sentencia SQL adaptada según existencia
    if ($existe) {
        $sql = "UPDATE impugnaciones SET 
            demanda = ?, tipo_proceso = ?, demandante = ?, demandado = ?, fecha_admision = ?, fecha_decision = ?, 
            cont_admision = ?, cont_decision = ?,  decision = ?, elaboro = ?, Estado = ?
            WHERE nro_proceso = ?";
    } else {
        $sql = "INSERT INTO impugnaciones 
            (demanda, tipo_proceso, demandante, demandado, fecha_admision, fecha_decision, cont_admision, cont_decision, decision, elaboro, Estado, nro_proceso) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    }

    // Preparar y ejecutar la consulta
    $stmt = $conexion->prepare($sql);

    if (!$stmt) {
        die("❌ Error al preparar la consulta: " . $conexion->error);
    }

    // CORRECCIÓN FINAL: La cadena de bind_param tiene 12 caracteres para los 12 parámetros
    $stmt->bind_param("ssssssssssss",
        $demanda,
        $tipo_proceso,
        $demandante,
        $demandado,
        $fecha_admision,
        $fecha_decision,
        $cont_admision,
        $cont_decision,       
        $decision,
        $elaboro,
        $estado,
        $nro
    );

    if (!$stmt->execute()) {
        die("❌ Error al guardar: " . $stmt->error);
    }

    // ✅ Redirigir al index solo si la ejecución fue exitosa
    header("Location: index.php?guardado=1");
    exit;
}
?>