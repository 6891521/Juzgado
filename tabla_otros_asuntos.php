<?php
// tabla_otros_asuntos.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include("conexion.php"); // Asegúrate de que este archivo maneje la conexión a tu base de datos

// Función para convertir dd/mm/yyyy o ddmmyyyy a yyyy-mm-dd
function convertirFecha($fecha) {
    // Limpiar espacios en blanco
    $fecha = trim($fecha);

    // Intentar formato ddmmyyyy (8 dígitos)
    if (preg_match('/^(\d{2})(\d{2})(\d{4})$/', $fecha, $matches)) {
        $dia = $matches[1];
        $mes = $matches[2];
        $anio = $matches[3];
        // checkdate(month, day, year)
        if (checkdate((int)$mes, (int)$dia, (int)$anio)) {
            return "{$anio}-{$mes}-{$dia}";
        }
    }

    // Intentar formato dd/mm/yyyy o dd-mm-yyyy (con separadores)
    $partes = preg_split('/[\/\-]/', $fecha);

    if (count($partes) === 3) {
        $dia = $partes[0];
        $mes = $partes[1];
        $anio = $partes[2];
        // checkdate(month, day, year)
        if (checkdate((int)$mes, (int)$dia, (int)$anio)) {
            return "{$anio}-{$mes}-{$dia}";
        }
    }
    return ''; // Retorna vacío si ninguno de los formatos es correcto o la fecha no es válida
}

// Capturar filtros
$busqueda = trim($_GET['buscar'] ?? '');
$fecha_inicio_raw = trim($_GET['fecha_inicio'] ?? '');
$fecha_fin_raw = trim($_GET['fecha_fin'] ?? '');
$fecha_inicio = convertirFecha($fecha_inicio_raw);
$fecha_fin = convertirFecha($fecha_fin_raw);

// Construir consulta con ALIAS para que los nombres de las columnas coincidan con el código PHP
// Basado en tu estructura de DB (Demanda, Tipo_Proceso, etc. con mayúscula inicial)
$consulta = "SELECT
                id_Otros_Asuntos,
                nro_proceso,
                Demanda AS demanda,         
                Tipo_Proceso AS tipo_proceso, 
                Demandante AS demandante,   
                Demandado AS demandado,     
                Fecha_Admision AS fecha_admision, 
                Fecha_Decision AS fecha_decision, 
                Cont_Admision AS cont_admision,   
                Cont_Decision AS cont_decision,   
                Decision AS decision          
             FROM otros_asuntos WHERE 1";
$params = [];
$tipos = '';

if (!empty($busqueda)) {
    $consulta .= " AND nro_proceso LIKE ?"; 
    $params[] = "%" . $busqueda . "%"; 
    $tipos .= "s";
}

// Condición para el rango de fechas
if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $consulta .= " AND Fecha_Admision BETWEEN ? AND ?"; // Usar el nombre exacto de la columna en la DB para el WHERE
    $params[] = $fecha_inicio;
    $params[] = $fecha_fin;
    $tipos .= "ss";
} elseif (!empty($fecha_inicio)) { 
    $consulta .= " AND Fecha_Admision >= ?"; // Usar el nombre exacto de la columna en la DB
    $params[] = $fecha_inicio;
    $tipos .= "s";
} elseif (!empty($fecha_fin)) { 
    $consulta .= " AND Fecha_Admision <= ?"; // Usar el nombre exacto de la columna en la DB
    $params[] = $fecha_fin;
    $tipos .= "s";
}

$consulta .= " ORDER BY Fecha_Admision ASC"; // Usar el nombre exacto de la columna en la DB para el ORDER BY

// Ejecutar consulta preparada
$stmt = $conexion->prepare($consulta);

if ($stmt === false) {
    die("Error al preparar la consulta: " . $conexion->error);
}

if ($params) {
    if (version_compare(PHP_VERSION, '8.0.0', '>=')) {
        $stmt->bind_param($tipos, ...$params);
    } else {
        $bind_names = [$tipos];
        for ($i=0; $i<count($params); $i++) {
            $bind_name = 'bind' . $i;
            $$bind_name = $params[$i];
            $bind_names[] = &$$bind_name;
        }
        call_user_func_array([$stmt, 'bind_param'], $bind_names);
    }
}
$stmt->execute();
$registros = $stmt->get_result();

// Obtener último registro usando id_Otros_Asuntos
$ultimo_resultado = $conexion->query("SELECT id_Otros_Asuntos FROM otros_asuntos ORDER BY id_Otros_Asuntos DESC LIMIT 1");
$ultimo = $ultimo_resultado ? $ultimo_resultado->fetch_assoc() : null;
$ultimo_id = $ultimo ? $ultimo['id_Otros_Asuntos'] : null;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tabla Otros Asuntos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            padding-top: 0;
        }
        .sticky-header-container {
            position: sticky;
            top: 0;
            z-index: 1030;
            background-color: #f8f9fa;
            padding-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        .encabezado {
            background-color: #1F4E79;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .encabezado img {
            max-height: 50px;
            margin-right: 12px;
        }
        .titulo {
            display: flex;
            align-items: center;
        }
        .formulario {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            margin-bottom: 15px;
        }
        .formulario input {
            max-width: 180px;
            font-size: 0.9rem;
        }
        .tabla-ajustada {
            margin: 15px;
        }
        .top-buttons {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
            padding: 0 15px;
        }
        .table-responsive {
            max-height: calc(100vh - 300px);
            overflow-y: auto;
        }
        .table-encabezado th {
            background-color: #A3C2E0;
            color: #ffffff;
            position: sticky;
            top: 0;
            z-index: 10;
        }
    </style>
</head>
<body class="bg-light">

<div class="sticky-header-container">
    <div class="tabla-ajustada">
        <div class="encabezado">
            <div class="titulo">
                <img src="img/Logo_Ramajud.png" alt="Rama Judicial">
                <h5 class="mb-0 text-white"> REGISTROS - TABLA OTROS ASUNTOS</h5>
            </div>
            <a href="index.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-arrow-left-circle"></i> Menú Principal
            </a>
        </div>

        <div class="top-buttons">
            <div class="d-flex gap-2">
                <?php if ($ultimo_id && empty($busqueda)): ?>
                    <a href="#fila_<?= urlencode($ultimo_id); ?>" class="btn btn-outline-info">⏭️ Ir al último registro</a>
                <?php endif; ?>
            </div>
        </div>

        <form class="formulario" method="GET">
            <input type="text" name="buscar" class="form-control" placeholder="Buscar N° Proceso" value="<?= htmlspecialchars($busqueda); ?>">
            <input type="text" name="fecha_inicio" class="form-control" placeholder="Fecha inicial ddmmyyyy" value="<?= htmlspecialchars($fecha_inicio_raw); ?>">
            <input type="text" name="fecha_fin" class="form-control" placeholder="Fecha final ddmmyyyy" value="<?= htmlspecialchars($fecha_fin_raw); ?>">
            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Buscar</button>
            <a href="tabla_otros_asuntos.php" class="btn btn-outline-secondary">Limpiar</a>

            <?php if ($registros->num_rows > 0 && !empty($fecha_inicio) && !empty($fecha_fin)): ?>
                <a href="exportOtrosAsuntos_Excel.php?fecha_inicio=<?= urlencode($fecha_inicio_raw) ?>&fecha_fin=<?= urlencode($fecha_fin_raw) ?>" class="btn btn-success">
                    <i class="bi bi-file-earmark-excel-fill"></i> Exportar
                </a>
            <?php endif; ?>
        </form>

        <?php if ($registros->num_rows > 0): ?>
            <div class="text-center text-muted mb-3">
                🔍 Se encontraron <strong><?= $registros->num_rows ?></strong> registros
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="tabla-ajustada">
    <div class="table-responsive">
        <table class="table table-bordered table-hover table-striped text-center align-middle">
            <thead class="table-encabezado">
                <tr>
                    <th>ID</th>
                    <th>N° Proceso</th>
                    <th>Demanda</th>
                    <th>Tipo</th>
                    <th>Demandante</th>
                    <th>Demandado</th>
                    <th>F. Admisión</th>
                    <th>F. Decisión</th>
                    <th>Cont. Admisión</th>
                    <th>Cont. Decisión</th>
                    <th>Decision</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($registros->num_rows > 0): ?>
                    <?php while ($fila = $registros->fetch_assoc()): ?>
                        <tr id="fila_<?= htmlspecialchars($fila['id_Otros_Asuntos']); ?>">
                            <td><?= htmlspecialchars($fila['id_Otros_Asuntos']); ?></td>
                            <td><?= htmlspecialchars($fila['nro_proceso']); ?></td>
                            <td><?= htmlspecialchars($fila['demanda']); ?></td>
                            <td><?= htmlspecialchars($fila['tipo_proceso']); ?></td>
                            <td><?= htmlspecialchars($fila['demandante']); ?></td>
                            <td><?= htmlspecialchars($fila['demandado']); ?></td>
                            <td>
                                <?= htmlspecialchars($fila['fecha_admision'] ? date('d/m/Y', strtotime($fila['fecha_admision'])) : ''); ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($fila['fecha_decision'] ? date('d/m/Y', strtotime($fila['fecha_decision'])) : ''); ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($fila['cont_admision']); ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($fila['cont_decision'] ?? ''); ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($fila['decision'] ?? ''); ?>
                            </td>
                            <td>
                                <a href="editar_otros_asuntos.php?id_otros_asuntos=<?= urlencode($fila['id_Otros_Asuntos']); ?>" class="btn btn-sm btn-warning mb-1" title="Editar">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <a href="eliminar_otros_asuntos.php?id_Otros_Asuntos=<?= urlencode($fila['id_Otros_Asuntos']); ?>" class="btn btn-sm btn-danger mb-1" title="Eliminar" onclick="return confirm('¿Estás segura de eliminar este registro?')">
                                    <i class="bi bi-trash-fill"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="12" class="text-center">⚠️ No se encontraron registros con los filtros aplicados.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>