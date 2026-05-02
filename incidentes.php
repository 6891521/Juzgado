<?php
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = "INSERT INTO incidentes 
        (nro_proceso, demanda, tipo_proceso, demandante, demandado, fecha_admision, fecha_decision, cont_admision, cont_decision, elaboro, decision, Estado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($sql);
    
    // Preparar valores para que sean NULL si están vacíos.
    // Es CRUCIAL que las columnas 'fecha_decision', 'cont_decision', 'decision' en tu BD
    // estén configuradas para ACEPTAR valores NULL. Si no, esto puede causar errores de inserción.
    $fecha_decision_val = !empty($_POST['fecha_decision']) ? $_POST['fecha_decision'] : null;
    // Para 'cont_decision' que es numérico, convertir a null si está vacío, o a entero si tiene valor
    $cont_decision_val = isset($_POST['cont_decision']) && $_POST['cont_decision'] !== '' ? (int)$_POST['cont_decision'] : null;
    $decision_val = !empty($_POST['decision']) ? $_POST['decision'] : null;

    // Ajusta los tipos en bind_param según los tipos de tu base de datos.
    // Asumo que cont_decision es un entero (i) y fecha_decision es un string de fecha (s).
    // Tu bind_param original era "ssssssiisss"
    // He cambiado el 7mo parametro (fecha_decision) de 'i' a 's' para que concuerde con NULL o fecha string.
    // Y el 9no parametro (cont_decision) de 'i' a 's' temporalmente si no es INT, o se mantiene 'i' si es INT.
    // Si 'cont_decision' es VARCHAR en la BD, déjalo como 's'. Si es INT, y permites NULL, está bien como 'i'.
    // Lo más seguro es que para fechas y contadores vacíos, los manejes como string y la BD los convierta o los acepte como NULL.
    // Por simplicidad y seguridad, usaremos 's' para fecha_decision y cont_decision, permitiendo NULLs.
    // Si tus columnas en la BD son realmente INT para cont_decision, y DATE para fecha_decision, y aceptan NULL, entonces el 'i' y 's' son correctos.
    // Para que sea flexible con NULLs, mantenemos 's' para cont_decision también.
    $stmt->bind_param("ssssssssssss", // s (nro_proceso), s (demanda), s (tipo_proceso), s (demandante), s (demandado), s (fecha_admision), s (fecha_decision), s (cont_admision), s (cont_decision), s (instancia), s (decision), s (Estado)
        $_POST['nro_proceso'],
        $_POST['demanda'],
        $_POST['tipo_proceso'],
        $_POST['demandante'],
        $_POST['demandado'],
        $_POST['fecha_admision'],   // SIN COMA AL FINAL
        $fecha_decision_val,
        $_POST['cont_admision'],
        $cont_decision_val,
        $_POST['elaboro'],
        $decision_val,
        $_POST['Estado']
    );

    if ($stmt->execute()) {
        header("Location: index.php");
        exit;
    } else {
        error_log("Error al insertar en incidentes: " . $stmt->error);
        echo "Error al guardar el registro. Por favor, contacta a soporte. Detalles: " . $stmt->error;
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Incidentes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .encabezado {
            background-color: #1F4E79;
            color: white;
            padding: 10px 20px;
        }
        .encabezado img { max-height: 60px; }
        .encabezado h5 { margin: 0; text-align: center; }
    </style>
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="encabezado mb-3 d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="img/Logo_Ramajud.png" alt="Logo Rama Judicial">
            <h5 class="mb-0">REGISTRO DE INCIDENTES</h5>
        </div>
        <a href="index.php" class="btn btn-outline-light">← Volver</a>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <form method="POST" class="row g-3" id="formulario">
                <div class="col-md-4">
                    <label class="form-label">¿Qué deseas hacer?</label>
                    <select id="accion_registro" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option value="nuevo">NUEVO REGISTRO</option>
                        <option value="ingresar_decision">DECISIÓN</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Número de Proceso</label>
                    <input type="text" name="nro_proceso" id="nro_proceso" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Demanda</label>
                    <input type="text" name="demanda" id="demanda" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tipo de Proceso</label>
                    <input type="text" name="tipo_proceso" id="tipo_proceso" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Demandante</label>
                    <input type="text" name="demandante" id="demandante" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Demandado</label>
                    <input type="text" name="demandado" id="demandado" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fecha de Admisión</label>
                    <input type="date" name="fecha_admision" id="fecha_admision" class="form-control" required>
                </div>         
                <div class="col-md-4">
                    <label class="form-label">Fecha de Decisión</label>
                    <input type="date" name="fecha_decision" id="fecha_decision" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Conta Admisión</label>
                    <input type="text" name="cont_admision" id="cont_admision" class="form-control" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Conta Decisión</label>
                    <input type="text" name="cont_decision" id="cont_decision" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Decisión</label>
                    <select name="decision" id="decision" class="form-select">
                        <option value="">Seleccione...</option>
                        <option>SANCIONA</option>
                        <option>ARCHIVA</option>
                        <option>REQUIERE</option> 
                        <option>ADMITE</option>             
                        <option>OTRAS SALIDAS NO EFECTIVAS</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Elaboro</label>
                    <select name="elaboro" id="elaboro" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option>ADRIANA OTERO</option>
                        <option>LIGIA LOPEZ</option>
                        <option>LUZ RUIZ M</option>
                        <option>SILVIA BERTHEL</option>
                        <option>YAMIL MENDOZA</option>
                        <option>SUSTANCIADOR PENDIENTE</option>



                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Estado</label>
                    <select name="Estado" id="Estado" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option>VIGENTE</option>
                        <option>TERMINADO</option>
                        <option>PENDIENTE</option>
                    </select>
                </div>

                <div class="col-12 d-flex justify-content-between">
                    <a href="tabla_impugnaciones.php" class="btn btn-secondary">Consultar Registros</a>
                    <button type="button" id="limpiarFormulario" class="btn btn-outline-secondary">Limpiar</button>
                    <button type="submit" class="btn btn-success">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
// Obtener el elemento del primer campo del formulario (accion_registro)
const tipoRegistro = document.getElementById("accion_registro");

// ¡Colocar el foco inmediatamente al cargar el script!
if (tipoRegistro) {
    tipoRegistro.focus();
}

document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("formulario");
    const nroProceso = document.getElementById("nro_proceso");
    const demandaInput = document.getElementById("demanda"); // Obtener referencia al campo demanda

    // --- INICIO DE MODIFICACIÓN MINIMA PARA CAMPOS DE DECISION (ADAPTADO A INCIDENTES) ---
    const fechaDecision = document.getElementById("fecha_decision");
    const contDecision = document.getElementById("cont_decision");
    const decisionSelect = document.getElementById("decision");

    // Función para ajustar el atributo 'required' y 'disabled'
    function ajustarCamposDecision() {
        const accion = tipoRegistro.value; // Obtiene el valor del select "¿Qué deseas hacer?"
        const esIngresoDecision = (accion === 'ingresar_decision'); // Valor para "INGRESAR DECISIÓN" en Incidentes

        // Habilitar/deshabilitar campos
        fechaDecision.disabled = !esIngresoDecision;
        contDecision.disabled = !esIngresoDecision;
        decisionSelect.disabled = !esIngresoDecision;

        // Establecer/remover el atributo 'required'
        if (esIngresoDecision) {
            fechaDecision.setAttribute('required', 'required');
            contDecision.setAttribute('required', 'required');
            decisionSelect.setAttribute('required', 'required');
        } else {
            fechaDecision.removeAttribute('required');
            contDecision.removeAttribute('required');
            decisionSelect.removeAttribute('required');
            // Opcional: limpiar los valores si pasan a no ser requeridos
            fechaDecision.value = '';
            contDecision.value = '';
            decisionSelect.value = '';
        }
    }

    // Ejecutar la función cuando el DOM esté cargado (para la carga inicial)
    ajustarCamposDecision();

    // Ejecutar la función cada vez que cambia la selección en "¿Qué deseas hacer?"
    tipoRegistro.addEventListener('change', () => {
        ajustarCamposDecision();
        // Opcional: limpiar todos los campos al cambiar el tipo de acción para evitar confusiones
        // form.reset(); 
        // if (tipoRegistro) tipoRegistro.focus();
    });

    // Modificación para el "Botón limpiar" para que también reinicie el estado de los campos de decisión
    document.getElementById("limpiarFormulario").addEventListener("click", () => {
        form.reset();
        ajustarCamposDecision(); // Vuelve a ajustar el estado de los campos de decisión
        if (tipoRegistro) tipoRegistro.focus();
    });

    // Modificación para la función de "Buscar datos al digitar número de proceso"
    // para que no cargue datos de decisión si la opción es "NUEVO REGISTRO"
    nroProceso.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            const nro = this.value.trim();
            const origen = tipoRegistro.value;

            if (!nro || !origen) {
                alert("⚠️ Selecciona qué deseas hacer antes de digitar el número de proceso.");
                if (tipoRegistro) tipoRegistro.focus();
                return;
            }

            fetch("buscar_incidentes.php?nro_proceso=" + encodeURIComponent(nro) + "&origen=" + encodeURIComponent(origen))
                .then(res => {
                    if (!res.ok) {
                        return res.text().then(text => { throw new Error(`HTTP Error: ${res.status} - ${text}`); });
                    }
                    return res.json();
                })
                .then(data => {
                    if (data.encontrado) {
                        // **MODIFICACIÓN AQUÍ: Siempre asignar 'INCIDENTE' al campo Demanda**
                        if (demandaInput) { 
                            demandaInput.value = 'INCIDENTE'; 
                        }
                        
                        // Resto de asignaciones de campos (manteniendo la compatibilidad con IDs de tu HTML)
                        if (document.getElementById("tipo_proceso")) document.getElementById("tipo_proceso").value = data.tipo_proceso || '';
                        if (document.getElementById("demandante")) document.getElementById("demandante").value = data.demandante || '';
                        if (document.getElementById("demandado")) document.getElementById("demandado").value = data.demandado || '';
                        if (document.getElementById("fecha_admision")) document.getElementById("fecha_admision").value = data.fecha_admision || '';                       
                        if (document.getElementById("cont_admision")) document.getElementById("cont_admision").value = data.cont_admision || '0';
                        if (document.getElementById("elaboro")) document.getElementById("elaboro").value = data.instancia || '';
                        if (document.getElementById("Estado")) document.getElementById("Estado").value = data.Estado || '';

                        // **** AQUI LA MODIFICACION ESPECIFICA: SOLO CARGAR DATOS DE DECISIÓN SI ES EL MODO CORRESPONDIENTE ****
                        if (origen === 'ingresar_decision') { // Solo carga datos de decisión si es "INGRESAR DECISIÓN"
                            fechaDecision.value = data.fecha_decision && data.fecha_decision !== '0000-00-00' ? data.fecha_decision : '';
                            contDecision.value = data.cont_decision || '';
                            decisionSelect.value = data.decision || '';
                        } else { // Si es "NUEVO REGISTRO", asegura que estén vacíos
                            fechaDecision.value = '';
                            contDecision.value = '';
                            decisionSelect.value = '';
                        }
                        // ***************************************************************************************************

                        // Enfocar al siguiente campo después de cargar
                        // Asegúrate de que `allFormFields` esté definido antes de usarlo aquí, o usa `document.getElementById`
                        // Si ya definiste `const allFormFields` más abajo, considera moverla arriba o pasarla como arg.
                        // Para evitar problemas, enfocar demandaInput que siempre está presente.
                        if (demandaInput) demandaInput.focus();
                    } else {
                        alert("⚠ Número de proceso no encontrado. Por favor, reintente o inicie un nuevo registro.");
                        // Opcional: limpiar campos si no se encuentra
                        form.reset();
                        ajustarCamposDecision(); // Resetear también los campos de decisión
                        if (tipoRegistro) tipoRegistro.focus();
                    }
                })
                .catch(error => {
                    console.error("Error al buscar el proceso:", error);
                    alert("❌ Error al buscar el proceso. Revisa la consola (F12) para más detalles.");
                });
        }
    });

    // Guardar al presionar Enter en Estado o al hacer click en Guardar
    const submitHandler = function(e) {
        e.preventDefault();

        // **** AQUI LA MODIFICACION ESPECIFICA: VALIDACION CONDICIONAL ****
        const accionActual = tipoRegistro.value;
        if (accionActual === 'ingresar_decision') { // Si es "INGRESAR DECISIÓN", validar campos de decisión
            if (!fechaDecision.value) {
                alert("Por favor, rellena la Fecha de Decisión.");
                fechaDecision.focus();
                return;
            }
            if (!contDecision.value) {
                alert("Por favor, rellena Conta Decisión.");
                contDecision.focus();
                return;
            }
            if (!decisionSelect.value) {
                alert("Por favor, selecciona una Decisión.");
                decisionSelect.focus();
                return;
            }
        } else if (accionActual === 'nuevo') {
            // Validación para "NUEVO REGISTRO" (basada en tus campos 'required' actuales en HTML)
            const requiredNewEntryFields = ["nro_proceso", "demanda", "tipo_proceso", "demandante", "demandado", "fecha_admision", "cont_admision", "elaboro", "Estado"];
            for (let i = 0; i < requiredNewEntryFields.length; i++) {
                const field = document.getElementById(requiredNewEntryFields[i]);
                if (field && !field.value) {
                    alert(`Por favor, rellena el campo: ${field.previousElementSibling.textContent.trim()}`);
                    field.focus();
                    return;
                }
            }
        } else {
             alert("Por favor, selecciona qué deseas hacer (Nuevo Registro o Ingresar Decisión).");
             tipoRegistro.focus();
             return;
        }
        // **************************************************************************************
        
        const datos = new FormData(form);

        fetch("guardarForm_incidentes.php", {
            method: "POST",
            body: datos
        })
        .then(res => {
            if (!res.ok) {
                return res.text().then(text => { throw new Error(`HTTP Error: ${res.status} - ${text}`); });
            }
            return res.text();
        })
        .then(() => {
            alert("✅ Registro exitoso");
            form.reset();
            ajustarCamposDecision(); // Asegurarse de que los campos de decisión se reseteen correctamente
            if (tipoRegistro) tipoRegistro.focus();
        })
        .catch(error => {
            console.error("Error al guardar el registro:", error);
            alert("❌ Error al guardar el registro. Revisa la consola (F12) para más detalles.");
        });
    };


    // Event listener para el botón de guardar
    document.querySelector('button[type="submit"]').addEventListener("click", submitHandler);

    // Event listener para Enter en el campo 'Estado'
    document.getElementById("Estado").addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            submitHandler(e);
        }
    });

    // Mover entre campos con Enter (tu lógica original, pero adaptada para saltar deshabilitados)
    const allFormFields = Array.from(form.querySelectorAll("input, select"));
    allFormFields.forEach((campo, i) => {
        campo.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                let siguienteIndex = i + 1;
                // Saltar campos deshabilitados
                while (siguienteIndex < allFormFields.length && allFormFields[siguienteIndex].disabled) {
                    siguienteIndex++;
                }
                const siguiente = allFormFields[siguienteIndex];
                if (siguiente) siguiente.focus();
            }
        });
    });

    // --- FIN DE MODIFICACIÓN MINIMA PARA CAMPOS DE DECISION ---
});
</script>
</body>
</html>