<?php
// 🛑 PASO 1: Captura de buffer de salida para evitar que caracteres no deseados (como el BOM o errores)
// se impriman antes de la cabecera JSON. Esto debe ser la primera línea.
ob_start();

// Configuración de cabeceras para permitir JSON y CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 

// Muestra errores de PHP para diagnóstico.
ini_set('display_errors', 1);
error_reporting(E_ALL);     

// Función robusta para salir con un mensaje de error JSON
function exit_with_error($message, $code = 500) {
    // Limpia cualquier salida capturada antes de enviar el error JSON
    if (ob_get_length()) {
        ob_clean(); 
    }
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

// 1. Configuración de la base de datos (💥 VERIFICA ESTOS VALORES)
$host = 'localhost'; 
$db   = 'juzgado';
// 🔴 ¡ESTA ES LA LÍNEA MÁS CRÍTICA!
$user = 'root'; // USUARIO ESTÁNDAR
$pass = ''; // CONTRASEÑA ESTÁNDAR (VACÍA). Si tienes, ponla aquí: $pass = 'TU_PASS';
// -----------------------
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

// Opciones de PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// 2. Obtener las fechas enviadas por JavaScript (POST)
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    exit_with_error('Error al decodificar la entrada JSON del cliente.', 400);
}

$startDate = $input['startDate'] ?? null;
$endDate = $input['endDate'] ?? null;

if (!$startDate || !$endDate) {
    exit_with_error('Fechas no proporcionadas.', 400);
}


// 3. Conexión a la base de datos y Captura de errores de conexión
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Si la conexión falla, se devuelve el error de MySQL de forma limpia
    exit_with_error('Fallo de conexión a MySQL. Verifique XAMPP/WAMP y credenciales: ' . $e->getMessage(), 500);
}


// 4. Consulta SQL principal: Contar autos por elaborador
$sql_elaboradores = "
    SELECT 
        UPPER(elaborado) as elaborador_nombre, 
        COUNT(*) as total_autos 
    FROM 
        `registro_autos` 
    WHERE 
        fecha_auto BETWEEN :start_date AND :end_date
        AND elaborado IS NOT NULL AND TRIM(elaborado) != ''
    GROUP BY 
        elaborador_nombre
    ORDER BY 
        total_autos DESC;
";

try {
    $stmt_elaboradores = $pdo->prepare($sql_elaboradores);
    $stmt_elaboradores->bindParam(':start_date', $startDate);
    $stmt_elaboradores->bindParam(':end_date', $endDate);
    $stmt_elaboradores->execute();
    $elaboradorCounts = $stmt_elaboradores->fetchAll();
} catch (\PDOException $e) {
    exit_with_error('Error en la consulta de Elaboradores: ' . $e->getMessage(), 500);
}


// 5. Consulta SQL secundaria: Contar por tipo de proceso
$sql_procesos = "
    SELECT 
        tipo_proceso, 
        COUNT(*) as total_procesos
    FROM 
        `registro_autos`
    WHERE 
        fecha_auto BETWEEN :start_date AND :end_date
        AND tipo_proceso IS NOT NULL AND TRIM(tipo_proceso) != ''
    GROUP BY 
        tipo_proceso
    ORDER BY 
        total_procesos DESC;
";

try {
    $stmt_procesos = $pdo->prepare($sql_procesos);
    $stmt_procesos->bindParam(':start_date', $startDate);
    $stmt_procesos->bindParam(':end_date', $endDate);
    $stmt_procesos->execute();
    $procesosRaw = $stmt_procesos->fetchAll();
    
    $processTypeCounts = [];
    foreach ($procesosRaw as $row) {
        $processTypeCounts[$row['tipo_proceso']] = (int)$row['total_procesos'];
    }

} catch (\PDOException $e) {
    exit_with_error('Error en la consulta de Tipos de Proceso: ' . $e->getMessage(), 500);
}


// 6. Devolver todos los resultados al JavaScript en formato JSON
if (ob_get_length()) {
    ob_clean(); 
}

echo json_encode([
    'elaboradorCounts' => $elaboradorCounts,
    'processTypeCounts' => $processTypeCounts
]);
?>