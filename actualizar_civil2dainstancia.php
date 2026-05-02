<?php
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = intval($_POST['id']);
    
    // El orden de los campos debe coincidir con el bind_param
    $sql = "UPDATE civil2dainstancia SET 
            fecha_auto = ?, 
            nro_proceso = ?, 
            demanda = ?, 
            tipo_proceso = ?, 
            demandante = ?, 
            demandado = ?, 
            actuacion = ?, 
            instancia = ?, 
            sustanciador = ?, 
            estado = ?, 
            tipo_entrada = ? 
            WHERE id_civil2dainstancia = ?";

    $stmt = $conexion->prepare($sql);
    
    // "sssssssssssi" significa 11 strings y 1 entero (el ID)
    $stmt->bind_param("sssssssssssi", 
        $_POST['fecha_auto'],
        $_POST['nro_proceso'],
        $_POST['demanda'],
        $_POST['tipo_proceso'],
        $_POST['demandante'],
        $_POST['demandado'],
        $_POST['actuacion'],
        $_POST['instancia'],
        $_POST['sustanciador'],
        $_POST['estado'],
        $_POST['tipo_entrada'],
        $id
    );

    if ($stmt->execute()) {
        echo "OK";
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>