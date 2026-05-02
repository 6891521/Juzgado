<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Otros Asuntos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f0f2f5;
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        .main-container {
            background-color: #ffffff;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            max-width: 900px;
            margin: 20px auto;
        }
        .header-blue-strip {
            background-color: #2F5496; /* Azul más cercano al de Word */
            color: white;
            padding: 10px 15px;
            font-weight: bold;
            margin: -20px -20px 20px -20px;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-blue-strip .logo {
            height: 60px; /* Ajusta la altura si es necesario para que no se vea tan pequeño */
            margin-right: 15px;
        }
        .header-blue-strip .title {
            flex-grow: 1;
            text-align: left;
            font-size: 1.2rem;
        }
        .form-section {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }
        .form-group {
            flex: 1;
            min-width: 280px;
        }
        .form-group label {
            font-weight: bold;
            margin-bottom: 5px;
        }
        .form-control, .form-select {
            border-radius: 5px;
            padding: 8px 12px;
            font-size: 0.9rem;
            width: 100%;
        }
        .input-group-text {
            border-top-left-radius: 5px !important;
            border-bottom-left-radius: 5px !important;
        }
        .btn-bottom-container {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        .btn-bottom-container .btn {
            border-radius: 5px;
            padding: 8px 20px;
            font-size: 0.95rem;
        }
        .btn-success {
            background-color: #28a745;
            border-color: #28a745;
        }
        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        /* Estilos para los mensajes de validación */
        .is-invalid .form-control, .is-invalid .form-select {
            border-color: #dc3545;
        }
        .invalid-feedback {
            display: none;
            width: 100%;
            margin-top: 0.25rem;
            font-size: 0.875em;
            color: #dc3545;
        }
        .form-control.is-invalid ~ .invalid-feedback,
        .form-select.is-invalid ~ .invalid-feedback {
            display: block;
        }
        /* Estilo para deshabilitar campos */
        .form-control:disabled, .form-select:disabled {
            background-color: #e9ecef;
            cursor: not-allowed;
        }
        /* Estilo para campos válidos */
        .form-control.is-valid, .form-select.is-valid {
            border-color: #28a745;
            padding-right: calc(1.5em + 0.75rem);
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%2328a745' d='M2.3 6.73L.6 4.53c-.4-.4-.4-1.03 0-1.4.4-.4 1.03-.4 1.4 0l1.7 2.1L6.7 1.27c.4-.4 1.03-.4 1.4 0 .4.4.4 1.03 0 1.4L3.7 6.73c-.4.4-1.03.4-1.4 0z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
    </style>
</head>
<body>

<div class="container main-container">
    <div class="header-blue-strip">
        <img src="img/Logo_Ramajudicial.png" alt="Logo Rama Judicial" class="logo">
        <span class="title">REGISTRO DE OTROS ASUNTOS</span>
        <a href="index.php" class="btn btn-secondary btn-sm" id="btnVolver">
            <i class="bi bi-arrow-left me-2"></i>Volver
        </a>
    </div>

    <form method="POST" class="row g-3" id="formulario" novalidate>
        <input type="hidden" name="id_Otros_Asuntos" id="id_Otros_Asuntos" value="">

        <div class="col-md-4 form-group">
            <label for="accion_registro" class="form-label">¿Qué deseas hacer?</label>
            <select id="accion_registro" name="accion" class="form-select" required>
                <option value="">Seleccione...</option>
                <option value="nuevo_registro">Nuevo Registro</option>
                <option value="ingreso_decision">Ingreso Decisión</option>
            </select>
            <div class="invalid-feedback">Por favor, seleccione una opción.</div>
        </div>

        <div class="col-md-4 form-group">
            <label for="nro_proceso" class="form-label">Número de Proceso</label>
            <input type="text" name="nro_proceso" id="nro_proceso" class="form-control" required>
            <div class="invalid-feedback">Por favor, ingrese el número de proceso.</div>
        </div>
        <div class="col-md-4 form-group">
            <label for="demanda" class="form-label">Demanda</label>
            <input type="text" name="demanda" id="demanda" class="form-control" value="Otros Asuntos" required disabled>
            <div class="invalid-feedback">Por favor, ingrese la demanda.</div>
        </div>
        <div class="col-md-6 form-group">
            <label for="tipo_proceso" class="form-label">Tipo de Proceso</label>
            <input type="text" name="tipo_proceso" id="tipo_proceso" class="form-control" required>
            <div class="invalid-feedback">Por favor, ingrese el tipo de proceso.</div>
        </div>
        <div class="col-md-6 form-group">
            <label for="demandante" class="form-label">Demandante</label>
            <input type="text" name="demandante" id="demandante" class="form-control" required>
            <div class="invalid-feedback">Por favor, ingrese el demandante.</div>
        </div>
        <div class="col-md-6 form-group">
            <label for="demandado" class="form-label">Demandado</label>
            <input type="text" name="demandado" id="demandado" class="form-control" required>
            <div class="invalid-feedback">Por favor, ingrese el demandado.</div>
        </div>
        <div class="col-md-4 form-group">
            <label for="fecha_admision" class="form-label">Fecha de Admisión</label>
            <div class="input-group">
                <input type="date" name="fecha_admision" id="fecha_admision" class="form-control" required>
                <span class="input-group-text"><i class="bi bi-calendar"></i></span>
            </div>
            <div class="invalid-feedback">Por favor, ingrese la fecha de admisión.</div>
        </div>
        <div class="col-md-4 form-group">
            <label for="fecha_decision" class="form-label">Fecha de Decisión</label>
            <div class="input-group">
                <input type="date" name="fecha_decision" id="fecha_decision" class="form-control">
                <span class="input-group-text"><i class="bi bi-calendar"></i></span>
            </div>
             <div class="invalid-feedback">Por favor, ingrese la fecha de decisión.</div>
        </div>
        <div class="col-md-2 form-group">
            <label for="cont_admision" class="form-label">Cont. Admisión</label>
            <input type="number" name="cont_admision" id="cont_admision" class="form-control" value="0">
        </div>
        <div class="col-md-2 form-group">
            <label for="cont_decision" class="form-label">Cont. Decisión</label>
            <input type="number" name="cont_decision" id="cont_decision" class="form-control" value="0">
        </div>

        <div class="col-md-4 form-group">
            <label for="decision" class="form-label">Decisión</label>
            <select name="decision" id="decision" class="form-select">
                <option value="">Seleccione...</option>
                <option>RECIBIDO</option>
                <option>EVACUADO</option>
            </select>
             <div class="invalid-feedback">Por favor, seleccione una decisión.</div>
        </div>

        <div class="col-12 d-flex justify-content-between btn-bottom-container">
            <a href="tabla_otros_asuntos.php" class="btn btn-secondary">Consultar Registros</a>
            <button type="button" id="limpiarFormulario" class="btn btn-secondary">Limpiar</button>
            <button type="submit" class="btn btn-success">Guardar</button>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("formulario");
    const accionRegistro = document.getElementById("accion_registro");
    const idOtrosAsuntosInput = document.getElementById("id_Otros_Asuntos");
    const nroProceso = document.getElementById("nro_proceso");
    const demandaInput = document.getElementById("demanda");
    const tipoProcesoInput = document.getElementById("tipo_proceso");
    const demandanteInput = document.getElementById("demandante");
    const demandadoInput = document.getElementById("demandado");
    const fechaAdmisionInput = document.getElementById("fecha_admision");
    const fechaDecisionInput = document.getElementById("fecha_decision");
    const contAdmisionInput = document.getElementById("cont_admision");
    const contDecisionInput = document.getElementById("cont_decision");
    const decisionInput = document.getElementById("decision");
    const btnLimpiar = document.getElementById("limpiarFormulario");
    const btnGuardar = form.querySelector('button[type="submit"]');

    // Array de campos para manejar el focus y la navegación con Enter
    const focusableFields = [
        accionRegistro, nroProceso, tipoProcesoInput, demandanteInput, 
        demandadoInput, fechaAdmisionInput, contAdmisionInput, 
        fechaDecisionInput, contDecisionInput, decisionInput
    ];

    function clearForm() {
        form.reset();
        demandaInput.value = "Otros Asuntos"; // Asegura el valor fijo
        demandaInput.disabled = true; // Asegura que esté deshabilitado
        idOtrosAsuntosInput.value = "";
        form.querySelectorAll('.is-invalid, .is-valid').forEach(el => {
            el.classList.remove('is-invalid', 'is-valid');
        });
        // Re-habilitar todos los campos después de limpiar completamente (excepto demanda)
        focusableFields.forEach(field => {
            if (field.id !== 'demanda') {
                field.disabled = false;
            }
        });
        accionRegistro.focus(); // Enfocar la selección de acción al limpiar
    }

    function fillFormFields(data) {
        idOtrosAsuntosInput.value = data.id_Otros_Asuntos || '';
        nroProceso.value = data.nro_proceso || ''; 
        tipoProcesoInput.value = data.Tipo_Proceso || '';
        demandanteInput.value = data.Demandante || '';
        demandadoInput.value = data.Demandado || '';
        fechaAdmisionInput.value = data.Fecha_Admision || '';
        fechaDecisionInput.value = data.Fecha_Decision || '';
        contAdmisionInput.value = data.Cont_Admision || 0;
        contDecisionInput.value = data.Cont_Decision || 0;
        decisionInput.value = data.Decision || '';
        demandaInput.value = "Otros Asuntos"; // Asegura el valor fijo
    }

    // Esta función limpia campos y maneja el estado disabled, útil antes de una búsqueda o cambio de acción
    function clearFormExceptActionAndNroProceso() {
        const fieldsToClear = [
            idOtrosAsuntosInput, tipoProcesoInput, demandanteInput, demandadoInput,
            fechaAdmisionInput, fechaDecisionInput, contAdmisionInput, contDecisionInput, decisionInput
        ];
        fieldsToClear.forEach(field => {
            if (field.type === 'number') {
                field.value = 0;
            } else if (field.tagName === 'SELECT') {
                field.value = '';
            } else {
                field.value = '';
            }
            field.classList.remove('is-invalid', 'is-valid');
            // Asegurarse de re-habilitar campos para la siguiente lógica de habilitación/deshabilitación
            if (field.id !== 'demanda') { // Demanda siempre disabled
                field.disabled = false;
            }
        });
        demandaInput.value = "Otros Asuntos";
        demandaInput.disabled = true;
    }

    async function fetchAndFillForm() {
        const accion = accionRegistro.value;
        const nro = nroProceso.value.trim();

        if (!accion) {
            alert("⚠️ Por favor, primero seleccione '¿Qué deseas hacer?'.");
            accionRegistro.classList.add('is-invalid');
            accionRegistro.focus();
            return;
        }
        accionRegistro.classList.remove('is-invalid');

        if (!nro) {
            alert("⚠️ Por favor, ingrese un número de proceso.");
            nroProceso.classList.add('is-invalid');
            nroProceso.focus();
            return;
        }
        nroProceso.classList.remove('is-invalid');
        nroProceso.classList.add('is-valid'); // Indica que el campo es válido para la búsqueda

        // Limpiar solo los campos de datos (no la acción ni el nro_proceso) antes de la búsqueda
        clearFormExceptActionAndNroProceso();
        nroProceso.value = nro; // Restaurar nro_proceso después de clearFormExceptActionAndNroProceso()

        try {
            const response = await fetch(`buscar_otros_asuntos.php?accion=${accion}&nro_proceso=${encodeURIComponent(nro)}`);
            const data = await response.json();

            alert(data.message); // Muestra el mensaje del backend

            if (data.success) {
                fillFormFields(data.data);

                if (accion === 'ingreso_decision') {
                    // Deshabilitar campos de proceso, habilitar solo los de decisión
                    tipoProcesoInput.disabled = true;
                    demandanteInput.disabled = true;
                    demandadoInput.disabled = true;
                    fechaAdmisionInput.disabled = true;
                    contAdmisionInput.disabled = true;
                    fechaDecisionInput.focus(); // Enfocar Fecha de Decisión
                } else { // accion === 'nuevo_registro'
                    // Si el mensaje indica que ya existe en Radicador o Otros Asuntos, 
                    // se deshabilitan los campos de proceso para no ser editados.
                    if (data.message.includes('existe en Radicador') || data.message.includes('existe en Otros Asuntos')) {
                        tipoProcesoInput.disabled = true;
                        demandanteInput.disabled = true;
                        demandadoInput.disabled = true;
                        fechaAdmisionInput.disabled = true;
                        contAdmisionInput.disabled = true;
                        fechaDecisionInput.focus(); // Si existe, enfocar en Fecha de Decisión para posible complemento
                    } else {
                        // Si es un nuevo registro que no existe en ningún lado, 
                        // todos los campos deben estar habilitados y se enfoca el siguiente.
                        tipoProcesoInput.disabled = false;
                        demandanteInput.disabled = false;
                        demandadoInput.disabled = false;
                        fechaAdmisionInput.disabled = false;
                        contAdmisionInput.disabled = false;
                        tipoProcesoInput.focus(); // Enfocar Tipo de Proceso para ingreso de nuevo registro
                    }
                }
            } else {
                // Lógica de deshabilitación y enfoque si la búsqueda FALLA
                // Limpiar los campos si la búsqueda no fue exitosa.
                clearFormExceptActionAndNroProceso(); 
                nroProceso.value = nro; // Restaurar nro_proceso después de clear

                if (accion === 'nuevo_registro') {
                    // Si falla en nuevo registro (no encontrado), aún se permite al usuario ingresar manualmente
                    tipoProcesoInput.disabled = false;
                    demandanteInput.disabled = false;
                    demandadoInput.disabled = false;
                    fechaAdmisionInput.disabled = false;
                    contAdmisionInput.disabled = false;
                    tipoProcesoInput.focus(); // Enfocar Tipo de Proceso para ingreso manual
                } else if (accion === 'ingreso_decision') {
                    // Si falla en ingreso de decisión (no encontrado), el foco vuelve a Número de Proceso para reintentar.
                    tipoProcesoInput.disabled = true;
                    demandanteInput.disabled = true;
                    demandadoInput.disabled = true;
                    fechaAdmisionInput.disabled = true;
                    contAdmisionInput.disabled = true;
                    nroProceso.focus();
                }
            }
        } catch (error) {
            console.error("Error al buscar el proceso:", error);
            alert("❌ Error al buscar el proceso. Verifique la consola para más detalles.");
            // Si hay un error de red, el comportamiento es similar a búsqueda fallida
            clearFormExceptActionAndNroProceso();
            nroProceso.value = nro; // Restaurar nro_proceso después de clear
            if (accion === 'nuevo_registro') {
                tipoProcesoInput.disabled = false;
                demandanteInput.disabled = false;
                demandadoInput.disabled = false;
                fechaAdmisionInput.disabled = false;
                contAdmisionInput.disabled = false;
                tipoProcesoInput.focus();
            } else if (accion === 'ingreso_decision') {
                tipoProcesoInput.disabled = true;
                demandanteInput.disabled = true;
                demandadoInput.disabled = true;
                fechaAdmisionInput.disabled = true;
                contAdmisionInput.disabled = true;
                nroProceso.focus();
            }
        }
    }

    function handleSaveAction(e) {
        if (e.type === 'keydown' && e.key !== 'Enter') {
            return;
        }
        e.preventDefault(); // Prevenir el envío normal del formulario

        let isValid = true;
        // Validar solo campos visibles y requeridos que NO estén deshabilitados
        const fieldsToValidate = form.querySelectorAll('input:not([disabled])[required], select:not([disabled])[required]');
        
        fieldsToValidate.forEach(field => {
            if (field.value.trim() === '' || (field.type === 'date' && !field.value)) {
                field.classList.add('is-invalid');
                isValid = false;
            } else {
                field.classList.remove('is-invalid');
                field.classList.add('is-valid');
            }
        });

        if (!isValid) {
            alert('Por favor, complete todos los campos requeridos y válidos antes de guardar.');
            return;
        }
        
        const formData = new FormData(form); 
        formData.set('demanda', 'Otros Asuntos'); // Asegurar valor fijo al enviar

        fetch("guardarForm_otros_asuntos.php", {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert("✅ " + data.message);
                clearForm(); // Limpiar todo el formulario al guardar exitosamente
            } else {
                alert("❌ Error al guardar: " + data.message);
            }
        })
        .catch(error => {
            console.error("Error al guardar el registro:", error);
            alert("❌ Error de red o al procesar la solicitud de guardado.");
        });
    }

    // --- Manejo del FOCUS al presionar Enter ---
    focusableFields.forEach((field, index) => {
        field.addEventListener("keydown", function (e) {
            if (e.key === "Enter") {
                e.preventDefault(); // Prevenir el envío del formulario por defecto

                // Si es el campo de Número de Proceso, ejecutar la búsqueda
                if (field.id === 'nro_proceso') {
                    fetchAndFillForm();
                } else if (field.id === 'decision') {
                    // Si es el último campo (Decisión), intentar guardar
                    handleSaveAction(e);
                } else {
                    // Mover el foco al siguiente campo habilitado
                    let nextIndex = index + 1;
                    while (nextIndex < focusableFields.length && focusableFields[nextIndex].disabled) {
                        nextIndex++;
                    }
                    if (nextIndex < focusableFields.length) {
                        focusableFields[nextIndex].focus();
                    } else {
                        // Si no hay más campos, enfocar el botón de guardar
                        btnGuardar.focus();
                    }
                }
            }
        });
    });

    accionRegistro.addEventListener("change", function() {
        clearFormExceptActionAndNroProceso();
        nroProceso.focus(); // Enfoque en Número de Proceso después de seleccionar Acción
    });
    
    btnGuardar.addEventListener('click', handleSaveAction);

    btnLimpiar.addEventListener("click", () => {
        if (confirm("¿Estás seguro de que quieres limpiar todos los campos?")) {
            clearForm();
        }
    });

    document.getElementById("btnVolver").addEventListener("click", function() {
        window.location.href = "index.php";
    });

    // Inicialización al cargar la página
    demandaInput.value = "Otros Asuntos"; // Asegura el valor inicial correcto
    demandaInput.disabled = true; // Asegura que esté deshabilitado desde el inicio
    accionRegistro.focus(); // Primer enfoque al cargar
});
</script>
</body>
</html>