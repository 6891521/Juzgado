<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include("conexion.php");
date_default_timezone_set('America/Bogota'); // Asegura la zona horaria correcta

$fecha_raw = $_POST['fecha_informe'] ?? '';
$total_registro_autos = 0;
$total_civil_2da_instancia = 0;
$total_general = 0;
$resultados_registro_autos = []; // Array para almacenar los resultados de registro_autos
$resultados_civil_2da_instancia = []; // Array para almacenar los resultados de civil2dainstancia
$mostrar = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($fecha_raw)) {
    $mostrar = true;

    // --- Consulta para la tabla 'registro_autos' ---
    $consulta_registro_autos = "
        SELECT nro_proceso, tipo_proceso, demandante, demandado, actuacion
        FROM registro_autos
        WHERE DATE(fecha_auto) = ?
        ORDER BY fecha_auto ASC
    ";
    
    $stmt_registro_autos = $conexion->prepare($consulta_registro_autos);
    if ($stmt_registro_autos) {
        $stmt_registro_autos->bind_param("s", $fecha_raw);
        $stmt_registro_autos->execute();
        $resultado_registro_autos_sql = $stmt_registro_autos->get_result();
        while ($fila = $resultado_registro_autos_sql->fetch_assoc()) {
            $resultados_registro_autos[] = $fila;
        }
        $total_registro_autos = count($resultados_registro_autos);
        $stmt_registro_autos->close();
    } else {
        echo "<div class='alert alert-danger'>Error al preparar la consulta para registro_autos: " . $conexion->error . "</div>";
    }

    // --- Consulta para la tabla 'civil2dainstancia' con 'fecha_auto' como columna de fecha ---
    // ¡¡¡CORREGIDO: Usando 'fecha_auto' y 'actuacion' directamente de la tabla civil2dainstancia!!!
    $consulta_civil_2da_instancia = "
        SELECT 
            nro_proceso, 
            tipo_proceso, 
            demandante, 
            demandado, 
            actuacion -- Asumo que esta columna existe y se llama 'actuacion' en civil2dainstancia
        FROM civil2dainstancia
        WHERE DATE(fecha_auto) = ? -- Confirmado: 'fecha_auto' es la columna de fecha en esta tabla
        ORDER BY fecha_auto ASC
    ";
    
    $stmt_civil_2da_instancia = $conexion->prepare($consulta_civil_2da_instancia);
    if ($stmt_civil_2da_instancia) {
        $stmt_civil_2da_instancia->bind_param("s", $fecha_raw);
        $stmt_civil_2da_instancia->execute();
        $resultado_civil_2da_instancia_sql = $stmt_civil_2da_instancia->get_result();
        while ($fila = $resultado_civil_2da_instancia_sql->fetch_assoc()) {
            // No es necesario mapear si los nombres del SELECT son los mismos que las cabeceras.
            $resultados_civil_2da_instancia[] = $fila; 
        }
        $total_civil_2da_instancia = count($resultados_civil_2da_instancia);
        $stmt_civil_2da_instancia->close();
    } else {
        echo "<div class='alert alert-danger'>Error al preparar la consulta para civil2dainstancia: " . $conexion->error . "</div>";
    }

    $total_general = $total_registro_autos + $total_civil_2da_instancia;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe Diario Autos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .logo {
            height: 60px;
        }
        .encabezado {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            border-bottom: 3px solid #198754;
            padding: 10px 0;
        }
        .nombre-juzgado {
            font-weight: bold;
            text-align: center;
            flex: 1;
            color: #198754;
            font-size: 1.1rem;
        }
        .titulo-informe {
            text-align: right;
            color: #198754;
            font-size: 1rem;
            min-width: 200px;
        }
        .formulario-busqueda {
            max-width: 400px;
            margin: auto;
        }
        .table th {
            background-color: #198754;
            color: white;
        }
        .total-footer {
            text-align: right;
            margin-top: 20px;
            font-weight: bold;
        }
        /* Estilos para las tablas individuales y sus títulos */
        .tabla-section {
            margin-bottom: 40px; 
        }
        .tabla-section h6 {
            color: #0d6efd; 
            margin-bottom: 15px;
            text-align: center;
            font-weight: bold;
        }
        .total-parcial {
            font-weight: bold;
            text-align: right;
            margin-top: 10px;
            margin-bottom: 20px;
            color: #6c757d; 
        }
        @media print {
            .no-print { display: none !important; }
            body { font-size: 12pt; margin: 0; }
            table { font-size: 11pt; }
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="encabezado">
        <img src="img/Logo_Ramajud.png" alt="Logo Rama Judicial" class="logo ms-2">
        <div class="nombre-juzgado">JUZGADO TERCERO CIVIL DEL CIRCUITO DE MONTERÍA</div>
        <div class="titulo-informe">📘 Informe Diario de Autos Sentados</div>
    </div>

    <form method="POST" class="formulario-busqueda mt-4 mb-3 p-3 border rounded bg-white shadow-sm no-print">
        <div class="mb-3">
            <label for="fecha_informe" class="form-label">🗓️ Selecciona la fecha del informe</label>
            <input type="date" name="fecha_informe" id="fecha_informe" class="form-control" value="<?= htmlspecialchars($fecha_raw); ?>" required>
        </div>
        <button type="submit" class="btn btn-success w-100">📆 Consultar informe</button>
    </form>

    <div class="text-center no-print mb-4">
        <a href="/juzgado/index.php" class="btn btn-outline-secondary">← Volver al Menú Principal</a>
        <?php if ($mostrar && ($total_registro_autos > 0 || $total_civil_2da_instancia > 0)): ?>
            <button class="btn btn-outline-dark ms-2" onclick="window.print()">🖨️ Imprimir Informe</button>
        <?php endif; ?>
    </div>

    <?php if ($mostrar): ?>
        <h5 class="text-success text-center mb-3">Informe de Autos Registrados al: <?= date('d/m/Y', strtotime($fecha_raw)) ?></h5>

        <?php if ($total_registro_autos > 0 || $total_civil_2da_instancia > 0): ?>
            
            <div class="tabla-section">
                <h6 class="text-primary">Registros de Autos Diarios (Tabla: `registro_autos`)</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-center align-middle">
                        <thead>
                            <tr>
                                <th>No. Proceso</th>
                                <th>Tipo Proceso</th>
                                <th>Demandante</th>
                                <th>Demandado</th>
                                <th>Actuación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($resultados_registro_autos as $fila): ?>
                                <tr>
                                    <td><?= htmlspecialchars($fila['nro_proceso']) ?></td>
                                    <td><?= htmlspecialchars($fila['tipo_proceso']) ?></td>
                                    <td><?= htmlspecialchars($fila['demandante']) ?></td>
                                    <td><?= htmlspecialchars($fila['demandado']) ?></td>
                                    <td><?= htmlspecialchars($fila['actuacion']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="total-parcial">
                    Total de autos en `registro_autos`: <?= $total_registro_autos ?>
                </div>
            </div>

            <div class="tabla-section">
                <h6 class="text-primary">Registros de Civil 2da Instancia (Tabla: `civil2dainstancia`)</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-center align-middle">
                        <thead>
                            <tr>
                                <th>No. Proceso</th>
                                <th>Tipo Proceso</th>
                                <th>Demandante</th>
                                <th>Demandado</th>
                                <th>Actuación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($resultados_civil_2da_instancia as $fila): ?>
                                <tr>
                                    <td><?= htmlspecialchars($fila['nro_proceso']) ?></td>
                                    <td><?= htmlspecialchars($fila['tipo_proceso']) ?></td>
                                    <td><?= htmlspecialchars($fila['demandante']) ?></td>
                                    <td><?= htmlspecialchars($fila['demandado']) ?></td>
                                    <td><?= htmlspecialchars($fila['actuacion']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="total-parcial">
                    Total de autos en `civil2dainstancia`: <?= $total_civil_2da_instancia ?>
                </div>
            </div>

            <div class="total-footer">
                TOTAL GENERAL DE AUTOS REGISTRADOS EN AMBAS TABLAS: <span class="text-danger fs-4"><?= $total_general ?></span>
            </div>

        <?php else: ?>
            <div class="alert alert-warning text-center mt-4">
                ⚠️ No se encontraron autos registrados en ninguna tabla para la fecha seleccionada.
            </div>
        <?php endif; ?>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    window.onload = () => {
        const campoFecha = document.getElementById("fecha_informe");
        if (campoFecha) {
            campoFecha.focus();
        }
    };
</script>
</body>
</html>