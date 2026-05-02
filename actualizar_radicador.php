<?php
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

// Recibimos ambos números
$nro_proceso_NUEVO = $_POST['nro_proceso_NUEVO'] ?? null;
$nro_proceso_VIEJO = $_POST['nro_proceso_VIEJO'] ?? null;

if (!$nro_proceso_VIEJO) {
  echo "⚠️ Error: No se identificó el proceso original.";
  exit;
}

// Recibir los demás datos...
$fecha_admision = $_POST['fecha_admision'] ?? '';
// ... (todas tus otras variables se mantienen igual) ...

// LA CONSULTA CAMBIA: Agregamos nro_proceso al SET
$sql = "UPDATE radicador SET 
  nro_proceso = ?, 
  fecha_admision = ?, 
  Clase_de_Entrada = ?, 
  demanda = ?, 
  tipo_proceso = ?, 
  demandante = ?, 
  demandado = ?, 
  sustanciador = ?, 
  instancia = ?, 
  estado = ?
WHERE nro_proceso = ?"; // Aquí usamos el VIEJO para buscar

$stmt = $conexion->prepare($sql);

// OJO: Ahora hay 11 parámetros (el nuevo al inicio y el viejo al final)
$stmt->bind_param("sssssssssss", 
  $nro_proceso_NUEVO, 
  $fecha_admision, $Clase_de_Entrada, $demanda, $tipo_proceso, 
  $demandante, $demandado, $sustanciador, $instancia, 
  $estado, 
  $nro_proceso_VIEJO);

if ($stmt->execute()) {
  echo "✅ Proceso y Número actualizados correctamente.";
} else {
  echo "❌ Error: " . $stmt->error;
}

$stmt->close();
?>