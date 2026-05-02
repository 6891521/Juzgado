<?php
include("conexion.php");

// 📦 Recibir ID y validarlo
$id = $_GET['id_impugnaciones'] ?? '';

if (!is_numeric($id)) {
  echo "⚠️ ID inválido.";
  exit;
}

// 🔐 Ejecutar eliminación segura
$stmt = $conexion->prepare("DELETE FROM impugnaciones WHERE id_impugnaciones = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
  header("Location: tabla_impugnaciones.php?eliminado=1");
  exit;
} else {
  echo "❌ Error al eliminar el registro.";
}
?>