<?php
// exportAutos_excel.php
// Habilita la visualización de errores para depuración si es necesario
ini_set('display_errors', 0);
error_reporting(E_ALL);

include("conexion.php");

/**
 * Función para convertir fecha dd/mm/yyyy o ddmmyyyy → yyyy-mm-dd (Para la consulta SQL)
 */
function convertirFecha($fecha) {
    $fecha_limpia = str_replace(['/', ' ', '.', '-'], '', trim($fecha));
    if (strlen($fecha_limpia) === 8) {
        $dia = substr($fecha_limpia, 0, 2);
        $mes = substr($fecha_limpia, 2, 2);
        $anio = substr($fecha_limpia, 4, 4);
        if (checkdate((int)$mes, (int)$dia, (int)$anio)) {
            return $anio . '-' . $mes . '-' . $dia;
        }
    }
    return ''; 
}

// Recoge parámetros de filtros (igual que en la tabla)
$busqueda = trim($_GET['buscar'] ?? '');
$tipo_demanda = $_GET['tipo_demanda'] ?? '';
$fecha_inicio_raw = $_GET['fecha_inicio'] ?? '';
$fecha_fin_raw = $_GET['fecha_fin'] ?? '';

$fecha_inicio = convertirFecha($fecha_inicio_raw);
$fecha_fin = convertirFecha($fecha_fin_raw);

// 1. CONSTRUIR CONDICIONES (WHERE)
$where = " WHERE 1";
$params = [];
$tipos = ''; 

if (!empty($busqueda)) {
    $where .= " AND nro_proceso LIKE ?";
    $params[] = "%$busqueda%";
    $tipos .= "s";
}

if (!empty($tipo_demanda)) {
    $where .= " AND demanda = ?";
    $params[] = $tipo_demanda;
    $tipos .= "s";
}

if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $where .= " AND fecha_auto BETWEEN ? AND ?";
    $params[] = $fecha_inicio;
    $params[] = $fecha_fin;
    $tipos .= "ss";
}

// 2. CONSULTA CORREGIDA: Organizado de menor a mayor (ASC)
$consulta = "SELECT * FROM registro_autos $where ORDER BY fecha_auto ASC";
$stmt = $conexion->prepare($consulta);
if (!empty($params)) {
    $stmt->bind_param($tipos, ...$params);
}
$stmt->execute();
$registros = $stmt->get_result();

// --- CONFIGURACIÓN DE CABECERAS PARA EXCEL ---
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=Reporte_Autos_" . date('d-m-Y') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Abrir el flujo de salida con UTF-8 BOM para soporte de caracteres especiales
echo "\xEF\xBB\xBF"; 
?>

<table border="1">
    <thead>
        <tr style="background-color: #28a745; color: white;">
            <th>ID</th>
            <th>Fecha Auto</th>
            <th>N° Proceso</th>
            <th>Demanda</th>
            <th>Tipo Proceso</th>
            <th>Demandante</th>
            <th>Demandado</th>
            <th>Actuación</th>
            <th>Instancia</th>
            <th>Elaborado</th>
            <th>Estado</th>
            <th>Cont. Autos</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($fila = $registros->fetch_assoc()): 
            // CORRECCIÓN: Formato de fecha día-mes-año
            $fecha_formateada = ($fila['fecha_auto']) ? date('d-m-Y', strtotime($fila['fecha_auto'])) : '';
        ?>
            <tr>
                <td><?php echo $fila['id_autos']; ?></td>
                <td><?php echo $fecha_formateada; ?></td>
                <td><?php echo $fila['nro_proceso']; ?></td>
                <td><?php echo $fila['demanda']; ?></td>
                <td><?php echo $fila['tipo_proceso']; ?></td>
                <td><?php echo $fila['demandante']; ?></td>
                <td><?php echo $fila['demandado']; ?></td>
                <td><?php echo $fila['actuacion']; ?></td>
                <td><?php echo $fila['instancia']; ?></td>
                <td><?php echo $fila['elaborado']; ?></td>
                <td><?php echo $fila['estado']; ?></td>
                <td><?php echo $fila['contautos']; ?></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>