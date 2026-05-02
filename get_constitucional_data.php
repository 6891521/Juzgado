<?php
// 🛑 ob_start() para asegurar una salida JSON limpia
ob_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 
ini_set('display_errors', 1);
error_reporting(E_ALL);     

function exit_with_error($message, $code = 500) {
    if (ob_get_length()) {
        ob_clean(); 
    }
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

// 1. Configuración de la base de datos (VERIFICA CREDENCIALES)
$host = 'localhost'; 
$db   = 'juzgado';
$user = 'root'; 
$pass = ''; // 🔴 AJUSTA ESTA LÍNEA si tienes contraseña en MySQL!
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// 2. Obtener datos (Fechas)
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input) || !isset($input['startDate']) || !isset($input['endDate'])) {
    exit_with_error('Datos de filtro (Fechas) faltantes o formato incorrecto.', 400);
}

$startDate = $input['startDate'];
$endDate = $input['endDate'];
$tipoDemanda = $input['tipoDemanda'] ?? 'ALL'; 

// 3. Conexión a la base de datos
try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    exit_with_error('Fallo de conexión a MySQL. Verifique XAMPP/WAMP y credenciales: ' . $e->getMessage(), 500);
}


// 4. Lógica de selección de tabla y columnas
$whereClause = "WHERE fecha_admision BETWEEN :start_date AND :end_date";
$param = [];
$param[':start_date'] = $startDate;
$param[':end_date'] = $endDate;

$table = '';
$sustanciador_col = '';
$tipo_proceso_col = '';


if ($tipoDemanda === 'INCIDENTE') {
    // 🛑 Caso INCIDENTES: Usamos la tabla 'incidentes'.
    // ASUMIMOS que la tabla 'incidentes' tiene las mismas columnas de fecha, sustanciador y tipo_proceso
    // Si la tabla 'incidentes' usa 'elaborado' y 'fecha_auto', AJUSTA AQUÍ:
    $table = 'incidentes';
    $sustanciador_col = 'sustanciador'; 
    $tipo_proceso_col = 'tipo_proceso';
    // No necesitamos WHERE adicional si estamos usando la tabla INCIDENTES.
    
} else {
    // 🛑 Caso PREDETERMINADO (TUTELA, CIVIL, TODAS): Usamos la tabla 'radicador'.
    $table = 'radicador';
    $sustanciador_col = 'sustanciador';
    $tipo_proceso_col = 'tipo_proceso';
    
    // Filtro adicional por columna 'demanda' en la tabla 'radicador'
    if ($tipoDemanda !== 'ALL') {
        $whereClause .= " AND demanda = :tipo_demanda";
        $param[':tipo_demanda'] = $tipoDemanda;
    }
}


// 5. Consulta 1: Conteo por Sustanciador/Elaborador
$sql_sustanciador = "
    SELECT 
        UPPER({$sustanciador_col}) as elaborador_nombre, 
        COUNT(*) as total_autos 
    FROM 
        `{$table}`  
    {$whereClause}
    AND {$sustanciador_col} IS NOT NULL AND TRIM({$sustanciador_col}) != ''
    GROUP BY 
        elaborador_nombre 
    ORDER BY 
        total_autos DESC
";

$sustanciadorCounts = [];
try {
    $stmt_sustanciador = $pdo->prepare($sql_sustanciador);
    $stmt_sustanciador->execute($param);
    $sustanciadorCounts = $stmt_sustanciador->fetchAll();
} catch (\PDOException $e) {
    exit_with_error('Error SQL en Sustanciadores (Tabla: ' . $table . ', Columna: ' . $sustanciador_col . '): ' . $e->getMessage(), 500);
}


// 6. Consulta 2: Distribución por Tipo de Proceso
$sql_procesos = "
    SELECT 
        {$tipo_proceso_col}, 
        COUNT(*) as total_procesos 
    FROM 
        `{$table}` 
    {$whereClause}
    AND {$tipo_proceso_col} IS NOT NULL AND TRIM({$tipo_proceso_col}) != ''
    GROUP BY 
        {$tipo_proceso_col} 
    ORDER BY 
        total_procesos DESC
";

$processTypeCounts = [];
try {
    $stmt_procesos = $pdo->prepare($sql_procesos);
    $stmt_procesos->execute($param);
    $procesosRaw = $stmt_procesos->fetchAll();
    
    foreach ($procesosRaw as $row) {
        $processTypeCounts[$row[$tipo_proceso_col]] = (int)$row['total_procesos'];
    }
} catch (\PDOException $e) {
    exit_with_error('Error SQL en Tipos de Proceso (Tabla: ' . $table . ', Columna: ' . $tipo_proceso_col . '): ' . $e->getMessage(), 500);
}

// 7. Consulta 3: Conteo Total
$sql_total = "
    SELECT 
        COUNT(*) as total_general 
    FROM 
        `{$table}` 
    {$whereClause}
";

$totalGeneral = 0;
try {
    $stmt_total = $pdo->prepare($sql_total);
    $stmt_total->execute($param);
    $totalGeneral = (int)$stmt_total->fetchColumn();
} catch (\PDOException $e) {
    exit_with_error('Error SQL en Conteo Total (Tabla: ' . $table . '): ' . $e->getMessage(), 500);
}


// 8. Devolver resultados
if (ob_get_length()) {
    ob_clean(); 
}

echo json_encode([
    'sustanciadorCounts' => $sustanciadorCounts,
    'processTypeCounts' => $processTypeCounts,
    'totalGeneral' => $totalGeneral
]);
// SIN ETIQUETA DE CIERRE DE PHP