<?php
include("conexion.php");

$nro = $_POST['nro_proceso'] ?? '';
if (empty($nro)) { die("Error: Número de proceso vacío."); }

// 1. Verificar si ya existe el registro
$stmt = $conexion->prepare("SELECT id_tutelas FROM tutelas WHERE nro_proceso = ?");
$stmt->bind_param("s", $nro);
$stmt->execute();
$stmt->store_result();
$existe = $stmt->num_rows > 0;
$stmt->close();

// 2. Capturar campos del formulario
$demanda        = $_POST['demanda']       ?? '';
$tipo_proceso   = $_POST['tipo_proceso']  ?? '';
$demandante     = $_POST['demandante']    ?? '';
$demandado      = $_POST['demandado']     ?? '';
$fecha_admision = $_POST['fecha_admision']?? '';
$cont_admision  = $_POST['cont_admision'] ?? 0;
$cont_decision  = $_POST['cont_decision'] ?? 0;
$elaboro        = $_POST['elaboro']       ?? '';
$decision       = $_POST['decision']      ?? '';
$estado         = $_POST['Estado']        ?? '';
$entradas       = $_POST['entradas']      ?? 'REPARTO'; // Captura Reparto o Reingreso

$fecha_decision = !empty($_POST['fecha_decision']) ? $_POST['fecha_decision'] : null;

// 3. Preparar sentencia SQL (incluyendo la columna 'entradas')
if ($existe) {
    $sql = "UPDATE tutelas SET 
        demanda = ?, tipo_proceso = ?, demandante = ?, demandado = ?, 
        fecha_admision = ?, fecha_decision = ?, cont_admision = ?, cont_decision = ?, 
        elaboro = ?, decision = ?, Estado = ?, entradas = ?
        WHERE nro_proceso = ?";
} else {
    $sql = "INSERT INTO tutelas 
        (demanda, tipo_proceso, demandante, demandado, fecha_admision, fecha_decision, 
        cont_admision, cont_decision, elaboro, decision, Estado, entradas, nro_proceso) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
}

$stmt = $conexion->prepare($sql);
if (!$stmt) { die("Error en consulta: " . $conexion->error); }

// 4. Asignar los 13 parámetros correctamente
$stmt->bind_param("sssssssssssss",
    $demanda, $tipo_proceso, $demandante, $demandado,
    $fecha_admision, $fecha_decision, $cont_admision, $cont_decision,
    $elaboro, $decision, $estado, $entradas, $nro
);

if ($stmt->execute()) {
    header("Location: index.php?guardado=1");
} else {
    die("Error al guardar: " . $stmt->error);
}
exit;
?>