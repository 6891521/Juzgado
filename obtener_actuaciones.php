<?php
// obtener_actuaciones.php
error_reporting(E_ALL);
ini_set('display_errors', 0); 
header('Content-Type: application/json');

$host = "localhost";
$user = "root";       
$pass = "";           
$db   = "juzgado"; 

try {
    $conn = new mysqli($host, $user, $pass, $db);
    if ($conn->connect_error) throw new Exception("Fallo de conexión: " . $conn->connect_error);

    $nro_proceso = $_GET['nro_proceso'] ?? '';
    if (empty($nro_proceso)) { echo json_encode([]); exit; }

    $sql = "SELECT fecha_auto, actuacion, elaborado FROM registro_autos WHERE nro_proceso = ? ORDER BY fecha_auto DESC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new Exception("Error en la base de datos: " . $conn->error);

    $stmt->bind_param("s", $nro_proceso);
    $stmt->execute();
    $result = $stmt->get_result();

    $actuaciones = [];
    while ($row = $result->fetch_assoc()) { $actuaciones[] = $row; }
    echo json_encode($actuaciones);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>