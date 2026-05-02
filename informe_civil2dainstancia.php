<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include("conexion.php"); // Asegúrate de que tu archivo de conexión esté correcto y en la misma carpeta o ruta accesible
date_default_timezone_set('America/Bogota'); // Ajusta la zona horaria si es necesario

$nro_proceso = $_POST['nro_proceso'] ?? '';
$total = 0;
$resultado = null;
$mostrar = false;
$datos = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($nro_proceso)) {
    $mostrar = true;

    // Conexión a la base de datos (asegúrate de que $conexion esté definida en conexion.php)
    if ($conexion) {
        // Datos del proceso
        $consulta_datos = "SELECT demanda, tipo_proceso, demandante, demandado FROM civil2dainstancia WHERE nro_proceso = ? LIMIT 1";
        $stmt = $conexion->prepare($consulta_datos);
        if ($stmt) {
            $stmt->bind_param("s", $nro_proceso);
            $stmt->execute();
            $datos = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // Actuaciones
            if ($datos) { // Solo si encontramos los datos del proceso
                $consulta_actuaciones = "SELECT fecha_auto, actuacion FROM civil2dainstancia WHERE nro_proceso = ? ORDER BY fecha_auto ASC";
                $stmt2 = $conexion->prepare($consulta_actuaciones);
                if ($stmt2) {
                    $stmt2->bind_param("s", $nro_proceso);
                    $stmt2->execute();
                    $resultado = $stmt2->get_result();
                    $total = $resultado->num_rows;
                    $stmt2->close();
                } else {
                    error_log("Error al preparar la consulta de actuaciones: " . $conexion->error);
                }
            }
        } else {
            error_log("Error al preparar la consulta de datos del proceso: " . $conexion->error);
        }
    } else {
        error_log("Error: La conexión a la base de datos no está establecida.");
        // Podrías redirigir o mostrar un mensaje de error al usuario
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Consulta por N° Proceso - Juzgado Tercero Civil del Circuito de Montería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Estilos generales de la página, fondo claro */
        body {
            background-color: #f0f2f5; /* Fondo general muy claro */
        }

        /* Estilos para el nuevo encabezado similar al informe diario */
        .header-bar {
            background-color: #e0f2f7; /* Color celeste claro */
            padding: 10px 0;
            border-bottom: 2px solid #a7d9ed; /* Línea azul debajo del encabezado */
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-left: 20px;
            padding-right: 20px;
        }
        .header-bar .logo {
            height: 50px; /* Ajustado para que sea similar al de la imagen */
            margin-right: 15px;
        }
        .header-title {
            font-size: 1.5rem;
            color: #333;
            font-weight: bold;
            text-align: center;
            flex-grow: 1; /* Para centrar el título */
        }
        .header-link {
            font-size: 1rem;
            color: #007bff; /* Azul de enlace */
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        .header-link img {
            height: 20px;
            margin-right: 5px;
        }

        /* Estilos para la tarjeta central de consulta */
        .main-content-card {
            background-color: #e0f2f7; /* <-- Fondo AZUL CLARO para el contenedor principal del formulario */
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-top: 50px; /* Separación del encabezado */
            max-width: 500px; /* Ancho fijo para el recuadro central */
            margin-left: auto;
            margin-right: auto;
            text-align: center;
            border: 1px solid #a7d9ed; /* Borde sutil para el contenedor */
        }
        .form-label {
            font-weight: bold;
            margin-bottom: 10px;
            color: #555;
            display: block; /* Para que ocupe toda la línea */
            text-align: left;
        }
        .input-group-text {
            background-color: #e9ecef; /* Fondo para el icono en el input group */
            border-right: none; /* Eliminar borde entre icono y campo */
        }
        .form-control-lg { /* Estilo para hacer el input más grande, como en la imagen */
            padding: 0.5rem 1rem;
            font-size: 1.25rem;
            border-left: none; /* Eliminar borde entre icono y campo */
        }
        /* Botones de acción */
        .btn-primary-custom {
            background-color: #007bff; /* Azul principal */
            border-color: #007bff;
            font-size: 1.1rem;
            padding: 10px 30px; /* Padding ajustado */
            display: inline-flex; /* Para alinear el icono y el texto */
            align-items: center;
            justify-content: center;
            line-height: 1; /* Asegura que el contenido no desborde */
        }
        .btn-primary-custom:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
        .action-buttons {
            display: flex;
            justify-content: center; /* Centra los botones */
            gap: 15px; /* Espacio entre los botones */
            margin-top: 20px; /* Separación del formulario */
        }
        /* Botón Limpiar - Ajustado para que tenga el mismo tamaño y color verde */
        .btn-clear-custom {
            background-color: #28a745; /* Verde Bootstrap 'success' */
            border-color: #28a745;
            color: white;
            padding: 10px 30px; /* Mismo padding que btn-primary-custom */
            font-size: 1.1rem; /* Mismo tamaño de fuente */
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1; /* Consistencia */
        }
        .btn-clear-custom:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }
        /* Botón Volver al Menú Principal - Blanco por defecto, azul al pasar el ratón */
        .btn-secondary-custom {
            background-color: #fff; /* Blanco por defecto */
            border-color: #adb5bd; /* Un gris claro para el borde para que se vea sutilmente */
            color: #333; /* Texto oscuro */
            font-size: 1rem;
            padding: 8px 20px;
            margin-top: 30px;
            display: inline-block;
            text-decoration: none; /* Para quitar el subrayado si se usa como enlace */
            transition: all 0.3s ease; /* Transición suave para el hover */
        }
        .btn-secondary-custom:hover {
            background-color: #007bff; /* Azul al pasar el ratón */
            border-color: #007bff;
            color: white; /* Texto blanco al pasar el ratón */
        }

        /* Estilos existentes del código original que ahora ocultamos o adaptamos */
        .encabezado {
            display: none !important; /* Ocultamos el encabezado original que no quieres */
        }
        .dos-columnas p { margin: 0.25rem 0; }
        @media print { .no-print { display: none !important; } }
        /* Nuevo estilo para la sección de resultados para que se vea más integrada */
        .results-section {
            margin-top: 40px;
            background-color: #e0f2f7; /* <-- Fondo AZUL CLARO para la sección de resultados */
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 30px;
            border: 1px solid #a7d9ed; /* Borde sutil para la sección de resultados */
        }
    </style>
</head>
<body>

<div class="header-bar no-print">
    <img src="img/Logo_Ramajud.png" alt="Logo Rama Judicial" class="logo">
    <div class="header-title">JUZGADO TERCERO CIVIL DEL CIRCUITO DE MONTERÍA</div>
    <a href="informe_constitucionales.php" class="header-link">
        <img src="https://cdn-icons-png.flaticon.com/512/359/359990.png" alt="Icono Informe" style="height: 20px; margin-right: 5px; filter: invert(15%) sepia(80%) saturate(7000%) hue-rotate(200deg) brightness(90%) contrast(90%);"> Informe Constitucionales Diarios
    </a>
</div>

<div class="container mt-4 mb-5">

    <div class="main-content-card no-print">
        <h5 class="mb-4 text-success">Consulta de Actuaciones por N° de Proceso</h5>
        <form method="POST" id="consultaForm">
            <div class="mb-3 text-start">
                <label for="nro_proceso" class="form-label">Digite el N° del Proceso</label>
                <div class="input-group">
                    <span class="input-group-text">
                        <img src="https://cdn-icons-png.flaticon.com/512/54/54481.png" alt="Icono Proceso" style="height: 20px; filter: invert(30%);">
                    </span>
                    <input type="text" name="nro_proceso" id="nro_proceso" class="form-control form-control-lg" placeholder="Número de Proceso" value="<?= htmlspecialchars($nro_proceso); ?>" required autofocus>
                </div>
            </div>
            <div class="action-buttons">
                <button type="submit" class="btn btn-primary-custom">
                    <img src="https://cdn-icons-png.flaticon.com/512/751/751463.png" alt="Icono Consultar" style="height: 20px; margin-right: 8px; filter: invert(1);"> Consultar Proceso
                </button>
                <button type="button" class="btn btn-clear-custom" onclick="limpiarFormulario()">
                    <img src="https://cdn-icons-png.flaticon.com/512/179/179386.png" alt="Icono Limpiar" style="height: 20px; margin-right: 8px; filter: invert(1);"> Limpiar
                </button>
            </div>
        </form>
        <a href="index.php" class="btn btn-secondary-custom">← Volver al Menú Principal</a>
    </div>

    <div class="text-center no-print mt-4">
        <?php if ($mostrar && $datos && $total > 0): ?>
            <button class="btn btn-outline-dark ms-2" onclick="window.print()">🖨️ Imprimir Informe</button>
        <?php endif; ?>
    </div>

    <?php if ($mostrar): ?>
        <div class="results-section">
            <?php if ($datos): ?>
                <h5 class="text-success text-center mb-3">N° Proceso: <?= htmlspecialchars($nro_proceso) ?></h5>

                <div class="row dos-columnas mb-4 bg-white p-3 rounded shadow">
                    <div class="col-md-6">
                        <p><strong>Tipo de Proceso:</strong> <?= htmlspecialchars($datos['tipo_proceso']) ?></p>
                        <p><strong>Demanda:</strong> <?= htmlspecialchars($datos['demanda']) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Demandante:</strong> <?= htmlspecialchars($datos['demandante']) ?></p>
                        <p><strong>Demandado:</strong> <?= htmlspecialchars($datos['demandado']) ?></p>
                    </div>
                </div>

                <?php if ($total > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped text-center align-middle">
                            <thead>
                                <tr>
                                    <th>Fecha del Auto</th>
                                    <th>Actuación</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($fila = $resultado->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($fila['fecha_auto']) ?></td>
                                        <td><?= htmlspecialchars($fila['actuacion']) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-end mt-2 fw-bold">
                        Total de actuaciones: <?= $total ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning text-center mt-4">
                        ⚠️ No se encontraron actuaciones para este número de proceso.
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="alert alert-danger text-center">
                    ❌ El número de proceso ingresado no existe en el sistema.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Función para limpiar el formulario y reposicionar el cursor
    function limpiarFormulario() {
        document.getElementById("nro_proceso").value = ""; // Limpia el campo
        // Recarga la página sin parámetros POST para ocultar los resultados y dejarla como inicio
        window.location.href = window.location.pathname;
    }

    // Se mantiene el script para enviar el formulario con Enter
    document.getElementById("nro_proceso").addEventListener("keydown", function(e) {
        if (e.key === "Enter") {
            e.preventDefault(); // Previene el envío por defecto del Enter
            this.form.submit(); // Envía el formulario manualmente
        }
    });

    // Reposicionar el cursor cuando la página carga
    window.onload = function() {
        document.getElementById("nro_proceso").focus();
    };
</script>
</body>
</html>