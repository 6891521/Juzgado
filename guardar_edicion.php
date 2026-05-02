<?php
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $sql = "UPDATE radicador SET 
              fecha_admision = ?, 
              demanda = ?, 
              tipo_proceso = ?, 
              demandante = ?, 
              demandado = ?, 
              sustanciador = ?, 
              instancia = ?, 
              estado = ?
            WHERE nro_proceso = ?";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("sssssssss",
        $_POST['fecha_admision'],
        $_POST['demanda'],
        $_POST['tipo_proceso'],
        $_POST['demandante'],
        $_POST['demandado'],
        $_POST['sustanciador'],
        $_POST['instancia'],
        $_POST['estado'],
        $_POST['nro_proceso']
    );
    
    $stmt->execute();
    header("Location: Tabla_Radicador.php");
    exit;
} else {
    echo "⚠️ Acceso no válido.";
}
?>