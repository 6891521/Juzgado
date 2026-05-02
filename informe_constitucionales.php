<?php
// Habilita la visualización de errores para depuración (desactivar en producción)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Incluye el archivo de conexión a la base de datos
include("conexion.php"); 

// Verifica si la conexión a la base de datos fue exitosa
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Establece la zona horaria a Bogotá, Colombia
date_default_timezone_set('America/Bogota'); 

// Inicializa variables
$fecha_cruda = $_POST['fecha_informe'] ?? ''; // Fecha ingresada por el usuario
$total_tutelas = 0;
$total_incidentes = 0;
$total_impugnaciones = 0;
$total_general = 0;

$resultados_tutelas = [];       // Almacenará los registros de tutelas
$resultados_incidentes = [];    // Almacenará los registros de incidentes
$resultados_impugnaciones = []; // Almacenará los registros de impugnaciones

$mostrar = false; // Controla si se muestran las tablas de resultados

// Si la solicitud es POST y se ha enviado una fecha
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($fecha_cruda)) {
    $mostrar = true; // Indica que se deben mostrar los resultados

    // --- Consulta para la tabla 'tutelas' ---
    // Incluye fecha_decision en la selección y en el filtro WHERE
    $consulta_tutelas = "
        SELECT nro_proceso, tipo_proceso, demandante, demandado, decision as actuacion, fecha_admision, fecha_decision
        FROM tutelas
        WHERE DATE(fecha_admision) = ? OR DATE(fecha_decision) = ?
        ORDER BY fecha_admision ASC, fecha_decision ASC
    ";
    
    $stmt_tutelas = $conexion->prepare($consulta_tutelas);
    if ($stmt_tutelas) { 
        // ¡Importante! Ahora son dos parámetros para el bind_param
        $stmt_tutelas->bind_param("ss", $fecha_cruda, $fecha_cruda); 
        $stmt_tutelas->execute();
        $resultado_tutelas_sql = $stmt_tutelas->get_result();
        while ($fila = $resultado_tutelas_sql->fetch_assoc()) {
            $resultados_tutelas[] = $fila; 
        }
        $total_tutelas = count($resultados_tutelas); 
        $stmt_tutelas->close(); 
    } else {
        echo "<div class='alert alert-danger'>Error al preparar la consulta para tutelas: " . $conexion->error . "</div>";
    }

    // --- Consulta para la tabla 'incidentes' ---
    // Incluye fecha_decision en la selección y en el filtro WHERE
    $consulta_incidentes = "
        SELECT nro_proceso, tipo_proceso, demandante, demandado, decision as actuacion, fecha_admision, fecha_decision
        FROM incidentes  
        WHERE DATE(fecha_admision) = ? OR DATE(fecha_decision) = ?
        ORDER BY fecha_admision ASC, fecha_decision ASC
    ";
    
    $stmt_incidentes = $conexion->prepare($consulta_incidentes);
    if ($stmt_incidentes) {
        // ¡Importante! Ahora son dos parámetros para el bind_param
        $stmt_incidentes->bind_param("ss", $fecha_cruda, $fecha_cruda);
        $stmt_incidentes->execute();
        $resultado_incidentes_sql = $stmt_incidentes->get_result();
        while ($fila = $resultado_incidentes_sql->fetch_assoc()) {
            $resultados_incidentes[] = $fila; 
        }
        $total_incidentes = count($resultados_incidentes);
        $stmt_incidentes->close();
    } else {
        echo "<div class='alert alert-danger'>Error al preparar la consulta para incidentes: " . $conexion->error . "</div>";
    }

    // --- Consulta para la tabla 'impugnaciones' ---
    // Incluye fecha_decision en la selección y en el filtro WHERE
    $consulta_impugnaciones = "
        SELECT nro_proceso, tipo_proceso, demandante, demandado, decision as actuacion, fecha_admision, fecha_decision
        FROM impugnaciones
        WHERE DATE(fecha_admision) = ? OR DATE(fecha_decision) = ?
        ORDER BY fecha_admision ASC, fecha_decision ASC
    ";
    
    $stmt_impugnaciones = $conexion->prepare($consulta_impugnaciones);
    if ($stmt_impugnaciones) {
        // ¡Importante! Ahora son dos parámetros para el bind_param
        $stmt_impugnaciones->bind_param("ss", $fecha_cruda, $fecha_cruda);
        $stmt_impugnaciones->execute();
        $resultado_impugnaciones_sql = $stmt_impugnaciones->get_result();
        while ($fila = $resultado_impugnaciones_sql->fetch_assoc()) {
            $resultados_impugnaciones[] = $fila; 
        }
        $total_impugnaciones = count($resultados_impugnaciones);
        $stmt_impugnaciones->close();
    } else {
        echo "<div class='alert alert-danger'>Error al preparar la consulta para impugnaciones: " . $conexion->error . "</div>";
    }

    // Calcula el total general de registros encontrados
    $total_general = $total_tutelas + $total_incidentes + $total_impugnaciones;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe Diario Constitucionales</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Estilos CSS personalizados */
        .logo {
            height: 60px; /* Tamaño del logo */
        }
        .encabezado {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            border-bottom: 3px solid #007bff; /* Borde inferior azul para el encabezado */
            padding: 10px 0;
            /* Si quieres que el encabezado principal de la página también sea fijo, añade esto: */
            /* position: sticky; */
            /* top: 0; */
            /* z-index: 1020; */ /* Asegura que esté por encima de las tablas */
            /* background-color: white; */ /* Para evitar transparencia */
        }
        .nombre-juzgado {
            font-weight: bold;
            text-align: center;
            flex: 1;
            color: #007bff; /* Color de texto azul */
            font-size: 1.1rem;
        }
        .titulo-informe {
            text-align: right;
            color: #007bff; /* Color de texto azul */
            font-size: 1rem;
            min-width: 200px;
        }
        .formulario-busqueda {
            max-width: 400px;
            margin: auto;
        }
        .table th {
            background-color: #007bff; /* Fondo azul para los encabezados de tabla */
            color: white; /* Texto blanco */
            position: sticky; /* Hace que el encabezado sea fijo */
            top: 0; /* Lo fija en la parte superior del contenedor de desplazamiento */
            z-index: 10; /* Asegura que los encabezados estén por encima del contenido de la tabla al desplazarse */
        }
        /* Para que los encabezados sticky funcionen correctamente,
           el contenedor de la tabla (o un elemento padre) debe tener overflow-y: auto o scroll
           y una altura definida. Si no hay un contenedor con scroll, el sticky no tendrá efecto.
           Si quieres que toda la tabla se desplace y solo el thead sea fijo,
           envuelve la tabla en un div con estas propiedades. */
        .table-responsive {
            max-height: 400px; /* Ejemplo: Define una altura máxima para que la tabla tenga scroll */
            overflow-y: auto; /* Permite el desplazamiento vertical */
        }

        .total-footer {
            text-align: right;
            margin-top: 20px;
            font-weight: bold;
        }
        /* Estilos para las secciones de tabla individuales */
        .tabla-section {
            margin-bottom: 40px; 
        }
        .tabla-section h6 {
            color: #28a745; /* Color verde para los títulos de sección */
            margin-bottom: 15px;
            text-align: center;
            font-weight: bold;
        }
        .total-parcial {
            font-weight: bold;
            text-align: right;
            margin-top: 10px;
            margin-bottom: 20px;
            color: #6c757d; /* Color gris */
        }
        /* Estilos para impresión */
        @media print {
            .no-print { display: none !important; } /* Oculta elementos al imprimir */
            body { font-size: 12pt; margin: 0; }
            table { font-size: 11pt; }
            /* Desactiva el sticky para impresión, ya que no tiene sentido */
            .table th {
                position: static;
            }
        }
    </style>
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">

    <div class="encabezado">
        <img src="img/Logo_Ramajud.png" alt="Logo Rama Judicial" class="logo ms-2">
        <div class="nombre-juzgado">JUZGADO TERCERO CIVIL DEL CIRCUITO DE MONTERÍA</div>
        <div class="titulo-informe">⚖️ Informe Diario Constitucionales</div>
    </div>

    <form method="POST" class="formulario-busqueda mt-4 mb-3 p-3 border rounded bg-white shadow-sm no-print">
        <div class="mb-3">
            <label for="fecha_informe" class="form-label">🗓️ Selecciona la fecha del informe</label>
            <input type="date" name="fecha_informe" id="fecha_informe" class="form-control" value="<?= htmlspecialchars($fecha_cruda); ?>" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">📆 Consultar informe</button>
    </form>

    <div class="text-center no-print mb-4">
        <a href="/juzgado/index.php" class="btn btn-outline-secondary">← Volver al Menú Principal</a>
        <?php if ($mostrar && ($total_tutelas > 0 || $total_incidentes > 0 || $total_impugnaciones > 0)): ?>
            <button class="btn btn-outline-dark ms-2" onclick="window.print()">🖨️ Imprimir Informe</button>
        <?php endif; ?>
    </div>

    <?php if ($mostrar): // Solo muestra esta sección si se ha realizado una consulta ?>
        <h5 class="text-primary text-center mb-3">Informe de Procesos Constitucionales Registrados al: <?= date('d/m/Y', strtotime($fecha_cruda)) ?></h5>

        <?php if ($total_tutelas > 0 || $total_incidentes > 0 || $total_impugnaciones > 0): ?>
            
            <div class="tabla-section">
                <h6 class="text-success">Registros de Tutelas (Tabla: `tutelas`)</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-center align-middle">
                        <thead>
                            <tr>
                                <th>No. Proceso</th>
                                <th>Tipo Proceso</th>
                                <th>Demandante</th>
                                <th>Demandado</th>
                                <th>Fecha Admisión</th>
                                <th>Fecha Decisión</th>
                                <th>Decisión</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total_tutelas > 0): ?>
                                <?php foreach($resultados_tutelas as $fila): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($fila['nro_proceso']) ?></td>
                                        <td><?= htmlspecialchars($fila['tipo_proceso']) ?></td>
                                        <td><?= htmlspecialchars($fila['demandante']) ?></td>
                                        <td><?= htmlspecialchars($fila['demandado']) ?></td>
                                        <td><?= htmlspecialchars($fila['fecha_admision'] ? date('d/m/Y', strtotime($fila['fecha_admision'])) : '') ?></td>
                                        <td>
                                            <?php
                                            if (!empty($fila['fecha_decision']) && $fila['fecha_decision'] !== '0000-00-00') {
                                                echo htmlspecialchars(date('d/m/Y', strtotime($fila['fecha_decision'])));
                                            } else {
                                                echo ''; // Deja el campo en blanco
                                            }
                                            ?>
                                        </td>
                                        <td><?= htmlspecialchars($fila['actuacion']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">No se encontraron registros de Tutelas para la fecha seleccionada.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="total-parcial">
                    Total de registros en `tutelas`: <?= $total_tutelas ?>
                </div>
            </div>

            <div class="tabla-section">
                <h6 class="text-success">Registros de Incidentes (Tabla: `incidentes`)</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-center align-middle">
                        <thead>
                            <tr>
                                <th>No. Proceso</th>
                                <th>Tipo Proceso</th>
                                <th>Demandante</th>
                                <th>Demandado</th>
                                <th>Fecha Admisión</th>
                                <th>Fecha Decisión</th>
                                <th>Decisión</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total_incidentes > 0): ?>
                                <?php foreach($resultados_incidentes as $fila): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($fila['nro_proceso']) ?></td>
                                        <td><?= htmlspecialchars($fila['tipo_proceso']) ?></td>
                                        <td><?= htmlspecialchars($fila['demandante']) ?></td>
                                        <td><?= htmlspecialchars($fila['demandado']) ?></td>
                                        <td><?= htmlspecialchars($fila['fecha_admision'] ? date('d/m/Y', strtotime($fila['fecha_admision'])) : '') ?></td>
                                        <td>
                                            <?php
                                            if (!empty($fila['fecha_decision']) && $fila['fecha_decision'] !== '0000-00-00') {
                                                echo htmlspecialchars(date('d/m/Y', strtotime($fila['fecha_decision'])));
                                            } else {
                                                echo ''; // Deja el campo en blanco
                                            }
                                            ?>
                                        </td>
                                        <td><?= htmlspecialchars($fila['actuacion']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">No se encontraron registros de Incidentes para la fecha seleccionada.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="total-parcial">
                    Total de registros en `incidentes`: <?= $total_incidentes ?>
                </div>
            </div>

            <div class="tabla-section">
                <h6 class="text-success">Registros de Impugnaciones (Tabla: `impugnaciones`)</h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-center align-middle">
                        <thead>
                            <tr>
                                <th>No. Proceso</th>
                                <th>Tipo Proceso</th>
                                <th>Demandante</th>
                                <th>Demandado</th>
                                <th>Fecha Admisión</th>
                                <th>Fecha Decisión</th>
                                <th>Decisión</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total_impugnaciones > 0): ?>
                                <?php foreach($resultados_impugnaciones as $fila): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($fila['nro_proceso']) ?></td>
                                        <td><?= htmlspecialchars($fila['tipo_proceso']) ?></td>
                                        <td><?= htmlspecialchars($fila['demandante']) ?></td>
                                        <td><?= htmlspecialchars($fila['demandado']) ?></td>
                                        <td><?= htmlspecialchars($fila['fecha_admision'] ? date('d/m/Y', strtotime($fila['fecha_admision'])) : '') ?></td>
                                        <td>
                                            <?php
                                            if (!empty($fila['fecha_decision']) && $fila['fecha_decision'] !== '0000-00-00') {
                                                echo htmlspecialchars(date('d/m/Y', strtotime($fila['fecha_decision'])));
                                            } else {
                                                echo ''; // Deja el campo en blanco
                                            }
                                            ?>
                                        </td>
                                        <td><?= htmlspecialchars($fila['actuacion']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7">No se encontraron registros de Impugnaciones para la fecha seleccionada.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="total-parcial">
                    Total de registros en `impugnaciones`: <?= $total_impugnaciones ?>
                </div>
            </div>

            <div class="total-footer">
                TOTAL GENERAL DE PROCESOS CONSTITUCIONALES: <span class="text-danger fs-4"><?= $total_general ?></span>
            </div>

        <?php else: ?>
            <div class="alert alert-warning text-center mt-4">
                ⚠️ No se encontraron procesos constitucionales registrados en ninguna tabla para la fecha seleccionada.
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