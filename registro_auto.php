<?php
// registro_autos.php (Parte PHP)

// Asegúrate de que la ruta a tu archivo de conexión es correcta
include("conexion.php"); 

// Si tu 'conexion.php' ya selecciona la base de datos, esta línea no es estrictamente necesaria.
// Si no, asegúrate de que la conexión esté apuntando a 'juzgado'.
// mysqli_select_db($conexion, 'juzgado'); 

// Variable para indicar si el registro fue exitoso o hubo un error, para que JS lo maneje.
$registro_exitoso = false;
$registro_fallido = false;
$error_detalle = '';

// Establecer la zona horaria para la fecha_auto si se genera en PHP
date_default_timezone_set('America/Bogota'); // Ajusta a tu zona horaria si es diferente

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Definimos la consulta SQL para insertar un nuevo registro de auto
    $sql = "INSERT INTO registro_autos (
        fecha_auto, nro_proceso, demanda, tipo_proceso,
        demandante, demandado, actuacion, instancia,
        elaborado, estado, contautos
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";

    // Preparamos la consulta para mayor seguridad y eficiencia
    $stmt = $conexion->prepare($sql);

    // Verificamos si la preparación de la consulta fue exitosa
    if ($stmt) {
        // Vinculamos los parámetros a la consulta preparada
        // 'ssssssssss' indica que todos los 10 parámetros son de tipo string.
        // Asegúrate de que el orden y los tipos de datos coinciden con tu tabla 'registro_autos'.
        $stmt->bind_param("ssssssssss",
            $_POST['fecha_auto'],
            $_POST['nro_proceso'],
            $_POST['demanda'],
            $_POST['tipo_proceso'],
            $_POST['demandante'],
            $_POST['demandado'],
            $_POST['actuacion'],
            $_POST['instancia'],
            $_POST['elaborado'],
            $_POST['estado']
        );

        // Ejecutamos la consulta
        if ($stmt->execute()) {
            $registro_exitoso = true;
        } else {
            $registro_fallido = true;
            $error_detalle = $stmt->error;
        }
        $stmt->close(); // Cerramos el statement preparado
    } else {
        $registro_fallido = true;
        $error_detalle = $conexion->error;
    }
    // Cerramos la conexión a la base de datos al finalizar las operaciones
    $conexion->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro Autos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Estilos generales del encabezado */
        .encabezado {
            background-color: #1F4E79; /* Color verde de Bootstrap */
            color: white;
            padding: 10px 20px;
        }
        .encabezado .row {
            align-items: center;
        }
        .encabezado img {
            max-height: 60px;
        }
        .encabezado h5 {
            margin: 0;
            text-align: center;
        }
       
    </style>
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="encabezado mb-3">
        <div class="row">
            <div class="col-auto">
                <img src="img/Logo_Ramajud.png" alt="Logo Rama Judicial">
            </div>
            <div class="col text-center">
                <h5>REGISTRO AUTOS DIARIOS</h5>
            </div>
            <div class="col-auto">
                <a href="index.php" class="btn btn-light mt-2" title="Volver">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <form method="POST" class="row g-3" id="formulario" autocomplete="off">

                <div class="col-md-4">
                    <label for="fecha_auto" class="form-label">Fecha</label>
                    <input type="date" name="fecha_auto" id="fecha_auto" class="form-control" required autofocus>
                </div>

                <div class="col-md-4">
                    <label for="nro_proceso" class="form-label">Número de Proceso</label>
                    <input type="text" name="nro_proceso" id="nro_proceso" class="form-control" required>
                    <div id="demandaError" class="error-message"></div> 
                </div>

                <div class="col-md-4">
                    <label for="demanda" class="form-label">Demanda</label>
                    <input type="text" name="demanda" id="demanda" class="form-control" required readonly> </div>

                <div class="col-md-4">
                    <label for="tipo_proceso" class="form-label">Tipo de Proceso</label>
                    <input type="text" name="tipo_proceso" id="tipo_proceso" class="form-control" required readonly> </div>

                <div class="col-md-4">
                    <label for="demandante" class="form-label">Demandante</label>
                    <input type="text" name="demandante" id="demandante" class="form-control" required readonly> </div>

                <div class="col-md-4">
                    <label for="demandado" class="form-label">Demandado</label>
                    <input type="text" name="demandado" id="demandado" class="form-control" required readonly> </div>

                <div class="col-md-12">
                    <label for="actuacion" class="form-label">Actuación</label>
                    <input type="text" name="actuacion" id="actuacion" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label for="instancia" class="form-label">Instancia</label>
                    <select name="instancia" id="instancia" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option value="Primera Instancia">PRIMERA INSTANCIA</option>
                        <option value="Segunda Instancia">SEGUNDA INSTANCIA</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="elaborado" class="form-label">Elaborado por</label>
                    <select name="elaborado" id="elaborado" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option>SILVIA BERTHEL</option>
                        <option>LIGIA LOPEZ</option>
                        <option>LUZ RUIZ</option>
                        <option>YAMIL MENDOZA</option>
                        <option>ADRIANA OTERO</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="estado" class="form-label">Estado</label>
                    <select name="estado" id="estado" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option>VIGENTE</option>
                        <option>TERMINADO</option>
                        <option>ADMITIDO</option>
                        <option>RECHAZADO</option>
                        <option>INADMITIDO</option>
                        <option>SUSPENDIDO</option>
                         <option>RETIRADO</option>
                    </select>
                </div>

                <div class="col-12 d-flex justify-content-between flex-wrap gap-2">
                    <button type="button" id="btnBuscar" class="btn btn-outline-success">
                        <i class="bi bi-search"></i> Buscar
                    </button>
                    <button type="reset" class="btn btn-outline-secondary">Limpiar</button>
                    <button type="submit" class="btn btn-success">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    // Obtenemos referencias a los elementos del DOM
    const form = document.getElementById("formulario");
    const nroProcesoInput = document.getElementById("nro_proceso");
    const demandaInput = document.getElementById("demanda");
    const tipoProcesoInput = document.getElementById("tipo_proceso");
    const demandanteInput = document.getElementById("demandante");
    const demandadoInput = document.getElementById("demandado");
    const actuacionInput = document.getElementById("actuacion");
    const instanciaSelect = document.getElementById("instancia");
    const elaboradoSelect = document.getElementById("elaborado");
    const estadoSelect = document.getElementById("estado");
    const botonBuscar = document.getElementById("btnBuscar");
    const demandaErrorDiv = document.getElementById("demandaError");
    const campoFecha = document.getElementById("fecha_auto");

    // NOTA: Eliminamos todas las referencias al modal de Bootstrap aquí,
    // ya que usaremos alert() nativo.
    // const mensajeModalElement = document.getElementById('mensajeModal');
    // const mensajeModal = new bootstrap.Modal(mensajeModalElement);
    // const mensajeModalBody = document.getElementById('mensajeModalBody');
    // const mensajeModalLabel = document.getElementById('mensajeModalLabel');
    // const btnModalAceptar = document.getElementById('btnModalAceptar');

    // Variable para almacenar el elemento que debe recibir el foco después del alert
    let elementToFocusAfterAlert = null;

    // Función para mostrar el mensaje usando alert() nativo
    // y luego enfocar el elemento deseado
    function mostrarMensajeAlert(titulo, mensaje, focusAfterClose = null) {
        alert(`${titulo}\n\n${mensaje}`); // Usamos alert()
        
        // El foco se aplica directamente después de que el alert() se cierra
        // porque alert() es bloqueante.
        if (focusAfterClose) {
            focusAfterClose.focus();
            // Opcional: limpiar el valor del campo si es un input de texto o fecha
            if (focusAfterClose.tagName === 'INPUT' && (focusAfterClose.type === 'text' || focusAfterClose.type === 'date')) {
                focusAfterClose.value = '';
            }
        }
    }

    // Verificar si hay un resultado de POST del PHP y mostrar alerta
    const registroExitoso = <?php echo json_encode($registro_exitoso ?? false); ?>;
    const registroFallido = <?php echo json_encode($registro_fallido ?? false); ?>;
    const errorDetalle = <?php echo json_encode($error_detalle ?? ''); ?>;

    if (registroExitoso) {
        // Al éxito, enfocar en campoFecha (que es la primera casilla) y limpiarla
        mostrarMensajeAlert("Éxito", "Auto registrado exitosamente.", campoFecha); 
    } else if (registroFallido) {
        // Al fallo, enfocar en campoFecha (para reintentar o corregir)
        mostrarMensajeAlert("Error", "Error al registrar el auto: " + errorDetalle, campoFecha);
    }

    // Definimos el orden de los campos para la navegación con la tecla Enter
    const camposNavegacion = [
        campoFecha,
        nroProcesoInput,
        actuacionInput,
        instanciaSelect,
        elaboradoSelect,
        estadoSelect
    ];

    // Establecemos el foco inicial en el campo de fecha al cargar la página
    campoFecha.focus();

    // Función para limpiar los campos de datos del proceso (los que se llenan automáticamente)
    function limpiarCamposProceso() {
        demandaInput.value = '';
        tipoProcesoInput.value = '';
        demandanteInput.value = '';
        demandadoInput.value = '';
    }

    // Manejador de eventos para la navegación con la tecla Enter entre los campos definidos
    camposNavegacion.forEach((campo, i) => {
        campo.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault(); 
                const siguienteCampo = camposNavegacion[i + 1];
                if (siguienteCampo) {
                    siguienteCampo.focus(); 
                } else if (campo === estadoSelect) { 
                    form.submit(); // Enviar el formulario si es el último campo
                }
            }
        });
    });

    // Manejador de eventos para el campo "Número de Proceso"
    nroProcesoInput.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            const nro = this.value.trim();
            if (nro) {
                consultarProceso(nro);
            } else {
                // Usamos alert() para esta advertencia y enfocamos de nuevo nroProcesoInput
                mostrarMensajeAlert("Advertencia", "Ingrese un número de proceso.", nroProcesoInput);
                limpiarCamposProceso(); 
                demandaErrorDiv.textContent = '';
            }
        }
    });

    // Manejador de evento 'blur' para nroProcesoInput
    nroProcesoInput.addEventListener("blur", function() {
        const nro = this.value.trim();
        if (nro) {
            consultarProceso(nro);
        } else {
            limpiarCamposProceso();
            demandaErrorDiv.textContent = '';
        }
    });

    // Manejador de eventos para el botón "Buscar"
    if (botonBuscar) { 
        botonBuscar.addEventListener("click", () => {
            const nro = nroProcesoInput.value.trim();
            if (!nro) {
                // Usamos alert() para esta advertencia y enfocamos nroProcesoInput
                mostrarMensajeAlert("Advertencia", "Ingrese un número de proceso primero.", nroProcesoInput);
                return;
            }
            consultarProceso(nro);
        });
    }

    // Función asíncrona para consultar el número de proceso vía AJAX
    async function consultarProceso(nro) {
        demandaErrorDiv.textContent = ''; 
        limpiarCamposProceso(); 

        try {
            const res = await fetch("buscar_auto.php?nro_proceso=" + encodeURIComponent(nro));
            
            if (!res.ok) {
                throw new Error(`Error HTTP! Estado: ${res.status} ${res.statusText}`);
            }

            const data = await res.json();

            if (data.encontrado) {
                if (data.demanda && data.demanda.toUpperCase() === 'CIVIL') {
                    demandaInput.value = data.demanda;
                    tipoProcesoInput.value = data.tipo_proceso || '';
                    demandanteInput.value = data.demandante || '';
                    demandadoInput.value = data.demandado || '';
                    actuacionInput.focus(); // Mover el foco al siguiente campo relevante
                } else {
                    // Si demanda no es 'CIVIL', usar alert() y enfocar nroProcesoInput
                    mostrarMensajeAlert("Demanda Incompatible", "¡Demanda diferente! Solo se permite 'CIVIL'.", nroProcesoInput);
                }
            } else {
                // Si no encontrado, usar alert() y enfocar nroProcesoInput
                mostrarMensajeAlert("Proceso No Encontrado", "⚠ Número de proceso no encontrado en el radicador.", nroProcesoInput);
            }
        } catch (error) {
            console.error('Error al buscar el proceso:', error);
            // En caso de error de conexión, usar alert() y enfocar nroProcesoInput
            mostrarMensajeAlert("Error de Conexión", `❌ Error al buscar el proceso: ${error.message}. Verifique la conexión o consulte la consola (F12) para más detalles.`, nroProcesoInput);
        }
    }

    // Manejador de eventos para el botón "Limpiar" del formulario
    const resetButton = form.querySelector('button[type="reset"]');
    if (resetButton) { 
        resetButton.addEventListener('click', () => {
            setTimeout(() => {
                limpiarCamposProceso();
                demandaErrorDiv.textContent = ''; 
                campoFecha.focus(); // Devolver el foco al primer campo después de limpiar
            }, 50); 
        });
    }
});
</script>
