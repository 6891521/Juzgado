<?php
include("conexion.php");

// No es necesario llamar a mysqli_select_db si tu 'conexion.php' ya lo hace
// o si el usuario de la base de datos ya está asociado a esa DB por defecto.
// mysqli_select_db($conexion, 'juzgado'); // Comentado/Eliminado

// IMPORTANTE: Eliminar esta línea. Es la que impide la redirección.
// header("Content-Type: text/plain");

// Habilita la visualización de errores solo para depuración (eliminar en producción)
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// Obtener el ID desde GET
// Ya validaste en el HTML que se pasa 'id', no 'id_civil2dainstancia'
if (isset($_GET['id'])) {
    $id = intval($_GET['id']); // Asegura que sea un entero

    // Validación de ID: Asegura que el ID sea válido (mayor que 0)
    if ($id <= 0) {
        // En lugar de un mensaje, podríamos redirigir o manejar el error de otra forma
        // Pero para mantener la consistencia con tu flujo, simplemente salimos.
        echo "⚠️ ID inválido para eliminar.";
        exit;
    }

    // Preparar la sentencia DELETE
    $sql = "DELETE FROM civil2dainstancia WHERE id_civil2dainstancia = ?";
    $stmt = $conexion->prepare($sql);

    if (!$stmt) {
        // Aquí puedes mostrar un error más útil si estás depurando,
        // o redirigir a una página de error genérica en producción.
        echo "❌ Error al preparar consulta: " . $conexion->error;
        exit;
    }

    $stmt->bind_param("i", $id); // 'i' para entero

    if ($stmt->execute()) {
        // La eliminación fue exitosa, ahora redirigimos.
        // No necesitamos verificar affected_rows aquí si solo queremos redirigir.
        header("Location: tabla_civil2dainstancia.php?eliminado=1"); // Puedes añadir un parámetro si quieres un mensaje FUTURO
        exit; // Es crucial llamar a exit después de un header Location
    } else {
        // Si hay un error en la ejecución (ej. problemas de permisos en DB)
        echo "❌ Error al ejecutar la eliminación: " . $stmt->error;
        // Podrías redirigir a una página de error si no quieres mostrar esto al usuario
        // header("Location: error.php?msg=db_error");
        // exit;
    }

    $stmt->close(); // Cerrar la sentencia preparada
} else {
    // Si no se recibió el ID
    echo "❌ ID no especificado para eliminar.";
    // header("Location: tabla_civil2dainstancia.php?error=no_id"); // Redirigir con error
    exit;
}

$conexion->close(); // Cerrar la conexión a la base de datos
?>