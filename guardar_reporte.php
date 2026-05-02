<?php
// Conexión a la base de datos
$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "juzgado"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("La conexión ha fallado: " . $conn->connect_error);
}

// Obtener los datos del formulario
$fecha_inicio = $_POST['fecha_inicio'];
$fecha_fin = $_POST['fecha_fin'];
$saldos_iniciales = $_POST['saldos'] ?? [];
$entradas = $_POST['entradas'] ?? [];
$salidas = $_POST['salidas'] ?? [];

foreach ($saldos_iniciales as $tipo_proceso => $saldos) {
    $con_tramite_inicial = $saldos['con_tramite'] ?? 0;
    $sin_tramite_inicial = $saldos['sin_tramite'] ?? 0;
    $entradas_count = $entradas[$tipo_proceso] ?? 0;
    $salidas_count = $salidas[$tipo_proceso] ?? 0;
    
    // Aquí puedes calcular los totales finales nuevamente o pasarlos desde el formulario si ya los calculaste
    $total_final_con_tramite = $con_tramite_inicial + $entradas_count - $salidas_count;
    $total_final_sin_tramite = $sin_tramite_inicial;

    $sql = "INSERT INTO reportes_mensuales (fecha_inicio, fecha_fin, tipo_proceso, inventario_con_tramite, inventario_sin_tramite, entradas, salidas, total_final_con_tramite, total_final_sin_tramite) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssiisiii", $fecha_inicio, $fecha_fin, $tipo_proceso, $con_tramite_inicial, $sin_tramite_inicial, $entradas_count, $salidas_count, $total_final_con_tramite, $total_final_sin_tramite);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
echo "Reporte guardado exitosamente.";
?>