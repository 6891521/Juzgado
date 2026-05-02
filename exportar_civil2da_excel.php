<?php
// exportar_civil2da_excel.php
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

// Capturar filtros para que el Excel coincida con la vista de la tabla
$busqueda = isset($_GET['buscar']) ? mysqli_real_escape_string($conexion, $_GET['buscar']) : '';
$fecha_inicio = isset($_GET['fecha_inicio']) ? mysqli_real_escape_string($conexion, $_GET['fecha_inicio']) : '';
$fecha_fin = isset($_GET['fecha_fin']) ? mysqli_real_escape_string($conexion, $_GET['fecha_fin']) : '';

$filename = "Reporte_Civil2da_" . date('Ymd_His') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=$filename");
header("Pragma: no-cache");
header("Expires: 0");

$where = " WHERE 1";
if ($busqueda !== '') $where .= " AND nro_proceso LIKE '%$busqueda%'";
if ($fecha_inicio !== '' && $fecha_fin !== '') $where .= " AND fecha_auto BETWEEN '$fecha_inicio' AND '$fecha_fin'";

$sql = "SELECT * FROM civil2dainstancia $where ORDER BY fecha_auto DESC";
$resultado = mysqli_query($conexion, $sql);
?>
<meta charset="utf-8">
<table border="1">
    <thead>
        <tr style="background-color: #1F4E79; color: white; font-weight: bold;">
            <th>Fecha Auto</th>
            <th>Nro Proceso</th>
            <th>Tipo de Proceso</th> <th>Demandante</th>
            <th>Demandado</th>
            <th>Entrada</th>
            <th>Actuación</th>
            <th>Instancia</th>
            <th>Sustanciador</th>
            <th>Estado</th>
        </tr>
    </thead>
    <tbody>
        <?php while($f = mysqli_fetch_assoc($resultado)): ?>
        <tr>
            <td><?= $f['fecha_auto'] ?></td>
            <td style="vnd.ms-excel.numberformat:@"><?= $f['nro_proceso'] ?></td>
            <td><?= mb_strtoupper($f['tipo_proceso']) ?></td>
            <td><?= mb_strtoupper($f['demandante']) ?></td>
            <td><?= mb_strtoupper($f['demandado']) ?></td>
            <td><?= $f['tipo_entrada'] ?></td>
            <td><?= $f['actuacion'] ?></td>
            <td><?= $f['instancia'] ?></td>
            <td><?= $f['sustanciador'] ?></td>
            <td><?= $f['estado'] ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>