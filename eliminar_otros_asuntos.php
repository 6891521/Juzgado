<?php
include("conexion.php");

if (isset($_GET['id_Otros_Asuntos'])) {
    $id = intval($_GET['id_Otros_Asuntos']);

    $stmt = $conexion->prepare("DELETE FROM otros_asuntos WHERE id_Otros_Asuntos = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        // Redireccionar a tabla con mensaje opcional (por ejemplo usando $_SESSION si deseas)
        header("Location: tabla_otros_asuntos.php");
        exit;
    } else {
        echo "❌ Error al intentar eliminar el registro.";
    }

    $stmt->close();
} else {
    echo "⚠️ No se recibió un ID válido para eliminar.";
}

$conexion->close();
?>