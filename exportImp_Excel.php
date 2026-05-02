<?php
include("conexion.php");

// Captura de los mismos filtros aplicados en la tabla principal
$busqueda = $_GET['buscar'] ?? '';
$tipo_demanda = $_GET['tipo_demanda'] ?? '';
$fecha_inicio = $_GET['fecha_inicio'] ?? '';
$fecha_fin = $_GET['fecha_fin'] ?? '';
$accion = $_GET['accion'] ?? '';

// Construir la condición WHERE para que el reporte coincida con lo filtrado en pantalla
$where = " WHERE 1";
$params = [];
$tipos = '';

if ($accion === 'buscar' && !empty($busqueda)) {
    $where .= " AND nro_proceso LIKE ?";
    $params[] = "%$busqueda%";
    $tipos .= "s";
}
if ($accion === 'filtrar') {
    if (!empty($tipo_demanda)) {
        $where .= " AND demanda = ?";
        $params[] = $tipo_demanda;
        $tipos .= "s";
    }
    if (!empty($fecha_inicio) && !empty($fecha_fin)) {
        $where .= " AND fecha_admision BETWEEN ? AND ?";
        $params[] = $fecha_inicio;
        $params[] = $fecha_fin;
        $tipos .= "ss";
    }
}

// Consulta sin LIMIT para exportar la totalidad de los datos filtrados
$consulta = "SELECT * FROM impugnaciones $where ORDER BY fecha_admision ASC";
$stmt = $conexion->prepare($consulta);
if ($params) { $stmt->bind_param($tipos, ...$params); }
$stmt->execute();
$resultado = $stmt->get_result();

// Configuración de cabeceras para descarga de Excel
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=Reporte_Impugnaciones_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Emitir BOM para asegurar que Excel reconozca tildes y eñes correctamente
echo "\xEF\xBB\xBF"; 
?>

<table border="1">
    <tr style="background-color: #1F4E79; color: white; font-weight: bold; text-align: center;">
        <th>NUMERO DE PROCESO</th>
        <th>DEMANDA</th>
        <th>TIPO PROCESO</th> <th>DEMANDANTE</th>
        <th>DEMANDADO</th>
        <th>FECHA ADMISION</th>
        <th>FECHA SENTENCIA</th> <th>CONTADOR</th> <th>REINGRESO</th> <th>DECISION</th>
        <th>ESTADO</th>
    </tr>

    <?php while ($fila = $resultado->fetch_assoc()): ?>
    <tr>
        <td><?php echo $fila['nro_proceso']; ?></td>
        <td><?php echo $fila['demanda']; ?></td>
        
        <td><?php echo $fila['tipo_proceso'] ?? 'SALUD'; ?></td> 
        
        <td><?php echo $fila['demandante']; ?></td>
        <td><?php echo $fila['demandado']; ?></td>
        <td><?php echo $fila['fecha_admision']; ?></td>
        
        <td><?php echo $fila['fecha_decision'] ?? '0000-00-00'; ?></td>
        
        <td><?php echo $fila['cont_decision'] ?? '0'; ?></td>
        
        <td><?php echo $fila['reingreso'] ?? ''; ?></td>
        
        <td><?php echo $fila['decision']; ?></td>
        
        <td>
            <?php 
                $estado = trim($fila['Estado']);
                echo ($estado === '0' || empty($estado)) ? 'PENDIENTE' : $estado; 
            ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>