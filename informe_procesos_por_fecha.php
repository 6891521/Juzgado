<?php
include("conexion.php");

// Variables para manejar los resultados
$procesos_con_actuaciones = [];
$total = 0;
$mensaje_info = "Utilice los filtros y haga clic en 'Generar Informe' para ver los resultados.";
$clase_alerta = "alert-info";

// Verificar si se solicitó un informe por rango de fechas
if (!empty($_GET['fecha_inicio']) && !empty($_GET['fecha_fin'])) {
    $fecha_inicio = $_GET['fecha_inicio'];
    $fecha_fin = $_GET['fecha_fin'];
    $demanda = $_GET['demanda'] ?? '';
    
    $tipos = 'ss';
    $valores = [$fecha_inicio, $fecha_fin];
    $filtros_sql = ["r.fecha_admision BETWEEN ? AND ?"];

    if (!empty($demanda) && $demanda !== 'Todas') {
        $filtros_sql[] = "r.demanda = ?";
        $tipos .= 's';
        $valores[] = $demanda;
    }

    $where = 'WHERE ' . implode(' AND ', $filtros_sql);
    $sql = "
        SELECT 
            r.nro_proceso,
            r.fecha_admision,
            r.demanda,
            r.tipo_proceso,
            r.demandante,
            r.demandado,
            a.fecha_auto,
            a.actuacion
        FROM radicador r
        LEFT JOIN registro_autos a ON r.nro_proceso = a.nro_proceso
        {$where}
        ORDER BY r.fecha_admision DESC, a.fecha_auto ASC
    ";

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($tipos, ...$valores);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $nro_proceso = $fila['nro_proceso'];
                if (!isset($procesos_con_actuaciones[$nro_proceso])) {
                    $procesos_con_actuaciones[$nro_proceso] = [
                        'datos_proceso' => $fila,
                        'actuaciones' => []
                    ];
                }
                if ($fila['fecha_auto'] !== null) {
                    $procesos_con_actuaciones[$nro_proceso]['actuaciones'][] = [
                        'fecha_auto' => $fila['fecha_auto'],
                        'actuacion' => $fila['actuacion']
                    ];
                }
            }
            $total = count($procesos_con_actuaciones);
            if ($total > 0) {
                $mensaje_info = "Total de registros encontrados: **{$total}**";
                $clase_alerta = "alert-success";
            } else {
                $mensaje_info = "No se encontraron registros con los filtros seleccionados.";
                $clase_alerta = "alert-warning";
            }
        }
    }
}
// Verificar si se solicitó la búsqueda de un solo proceso
else if (!empty($_GET['nro_proceso_buscar'])) {
    $nro_proceso_buscar = $_GET['nro_proceso_buscar'];
    
    $sql = "
        SELECT 
            r.nro_proceso,
            r.fecha_admision,
            r.demanda,
            r.tipo_proceso,
            r.demandante,
            r.demandado,
            a.fecha_auto,
            a.actuacion
        FROM radicador r
        LEFT JOIN registro_autos a ON r.nro_proceso = a.nro_proceso
        WHERE r.nro_proceso = ?
        ORDER BY a.fecha_auto ASC
    ";

    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $nro_proceso_buscar);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado && $resultado->num_rows > 0) {
            while ($fila = $resultado->fetch_assoc()) {
                $nro_proceso = $fila['nro_proceso'];
                if (!isset($procesos_con_actuaciones[$nro_proceso])) {
                    $procesos_con_actuaciones[$nro_proceso] = [
                        'datos_proceso' => $fila,
                        'actuaciones' => []
                    ];
                }
                if ($fila['fecha_auto'] !== null) {
                    $procesos_con_actuaciones[$nro_proceso]['actuaciones'][] = [
                        'fecha_auto' => $fila['fecha_auto'],
                        'actuacion' => $fila['actuacion']
                    ];
                }
            }
            $total = count($procesos_con_actuaciones);
            $mensaje_info = "Se encontró 1 registro.";
            $clase_alerta = "alert-success";
        } else {
            $mensaje_info = "No se encontró el proceso con el número **{$nro_proceso_buscar}**.";
            $clase_alerta = "alert-warning";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe de Procesos y Actuaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .encabezado {
            background-color: #1F4E79;
            color: white;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .encabezado .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .encabezado img { max-height: 40px; }
        .encabezado h5 { margin: 0; text-align: center; }
        .table-responsive { max-height: 500px; overflow-y: auto; }
        .form-busqueda-proceso { display: flex; align-items: center; gap: 10px; }
    </style>
</head>
<body>
    <div class="encabezado mb-3">
        <div class="logo-container">
            <img src="img/Logo_Ramajud.png" alt="Logo Rama Judicial">
            <h5>JUZGADO TERCERO CIVIL DEL CIRCUITO DE MONTERÍA</h5>
        </div>
        <a href="index.php" class="btn btn-outline-light">← Volver</a>
    </div>

    <div class="container-fluid mt-4">
        <div class="card shadow mb-4">
            <div class="card-body">
                <h6 class="card-title">Filtros de Búsqueda</h6>
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control" id="fecha_inicio" value="<?= htmlspecialchars($_GET['fecha_inicio'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="fecha_fin" class="form-label">Fecha Fin</label>
                        <input type="date" name="fecha_fin" class="form-control" id="fecha_fin" value="<?= htmlspecialchars($_GET['fecha_fin'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="demanda" class="form-label">Demanda</label>
                        <select name="demanda" class="form-select" id="demanda">
                            <option value="">Todas</option>
                            <option value="CIVIL" <?= ($_GET['demanda'] ?? '') == 'CIVIL' ? 'selected' : '' ?>>CIVIL</option>
                            <option value="CIVIL 2DA INSTANCIA" <?= ($_GET['demanda'] ?? '') == 'CIVIL 2DA INSTANCIA' ? 'selected' : '' ?>>CIVIL 2DA INSTANCIA</option>
                            <option value="TUTELA" <?= ($_GET['demanda'] ?? '') == 'TUTELA' ? 'selected' : '' ?>>TUTELA</option>
                            <option value="IMPUGNACION" <?= ($_GET['demanda'] ?? '') == 'IMPUGNACION' ? 'selected' : '' ?>>IMPUGNACION</option>
                            <option value="INCIDENTE DESACATO" <?= ($_GET['demanda'] ?? '') == 'INCIDENTE DESACATO' ? 'selected' : '' ?>>INCIDENTE DESACATO</option>
                            <option value="OTROS ASUNTOS" <?= ($_GET['demanda'] ?? '') == 'OTROS ASUNTOS' ? 'selected' : '' ?>>OTROS ASUNTOS</option>
                            <option value="CONSULTAS" <?= ($_GET['demanda'] ?? '') == 'CONSULTAS' ? 'selected' : '' ?>>CONSULTAS</option>
                            <option value="ACCION CONSTITUCIONAL" <?= ($_GET['demanda'] ?? '') == 'ACCION CONSTITUCIONAL' ? 'selected' : '' ?>>ACCION CONSTITUCIONAL</option>
                        </select>
                    </div>
                    <div class="col-12 d-flex justify-content-end gap-2">
                        <button type="submit" class="btn btn-primary" id="btn_generar_informe">Generar Informe</button>
                        <button type="button" class="btn btn-success" id="btn_exportar_excel">Exportar a Excel</button>
                    </div>
                </form>
                <hr>
                <h6 class="card-title">Consulta de Proceso Específico</h6>
                <form method="GET" class="form-busqueda-proceso">
                    <input type="text" name="nro_proceso_buscar" class="form-control" placeholder="Buscar N° Proceso" value="<?= htmlspecialchars($_GET['nro_proceso_buscar'] ?? '') ?>">
                    <button type="submit" class="btn btn-outline-primary">Buscar</button>
                </form>
            </div>
        </div>
        
        <div class="card shadow">
            <div class="card-body">
                <h6 class="card-title">Resultados del Informe</h6>
                <div class="alert <?= $clase_alerta ?> mt-3" role="alert" id="mensaje_info">
                    <?= $mensaje_info ?>
                </div>
                <?php if ($total > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover" id="tabla_informe">
                            <thead class="bg-light sticky-top">
                                <tr>
                                    <th>N° PROCESO</th>
                                    <th>FECHA RADICACION</th>
                                    <th>DEMANDA</th>
                                    <th>TIPO PROCESO</th>
                                    <th>DEMANDANTE</th>
                                    <th>DEMANDADO</th>
                                    <th>FECHA 1</th>
                                    <th>ACTUACION 1</th>
                                    <th>FECHA 2</th>
                                    <th>ACTUACION 2</th>
                                    <th>FECHA 3</th>
                                    <th>ACTUACION 3</th>
                                    <th>FECHA 4</th>
                                    <th>ACTUACION 4</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($procesos_con_actuaciones as $proceso): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($proceso['datos_proceso']['nro_proceso']) ?></td>
                                        <td><?= htmlspecialchars($proceso['datos_proceso']['fecha_admision']) ?></td>
                                        <td><?= htmlspecialchars($proceso['datos_proceso']['demanda']) ?></td>
                                        <td><?= htmlspecialchars($proceso['datos_proceso']['tipo_proceso']) ?></td>
                                        <td><?= htmlspecialchars($proceso['datos_proceso']['demandante']) ?></td>
                                        <td><?= htmlspecialchars($proceso['datos_proceso']['demandado']) ?></td>
                                        <td><?= htmlspecialchars($proceso['actuaciones'][0]['fecha_auto'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($proceso['actuaciones'][0]['actuacion'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($proceso['actuaciones'][1]['fecha_auto'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($proceso['actuaciones'][1]['actuacion'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($proceso['actuaciones'][2]['fecha_auto'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($proceso['actuaciones'][2]['actuacion'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($proceso['actuaciones'][3]['fecha_auto'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($proceso['actuaciones'][3]['actuacion'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
    <script>
        document.getElementById('btn_exportar_excel').addEventListener('click', function() {
            const tabla = document.getElementById('tabla_informe');
            if (tabla) {
                const wb = XLSX.utils.table_to_book(tabla, { sheet: "Informe" });
                XLSX.writeFile(wb, "informe_procesos.xlsx");
            }
        });
    </script>
</body>
</html>