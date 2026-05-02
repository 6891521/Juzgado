<?php
include("conexion.php");

if (isset($_GET['id_tutelas'])) {
    $id = intval($_GET['id_tutelas']);

    $stmt = $conexion->prepare("DELETE FROM tutelas WHERE id_tutelas = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        // Redireccionar a tabla con mensaje opcional (por ejemplo usando $_SESSION si deseas)
        header("Location: tabla_tutelas.php");
        exit;
    } else {
        echo "❌ Error al intentar eliminar la tutela.";
    }

    $stmt->close();
} else {
    echo "⚠️ No se recibió un ID válido para eliminar.";
}

$conexion->close();
?>