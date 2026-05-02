<?php
// IMPUGNACIONES.php (Solo contiene el HTML y JS)

// NOTA IMPORTANTE: El bloque PHP de guardado que estaba al inicio
// de tu código original ha sido ELIMINADO.
// La lógica de guardado/actualización se realiza mediante fetch a 'guardarForm_impugnaciones.php'.
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Impugnaciones</title>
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
            <h5 class="mb-0">REGISTRO DE IMPUGNACIONES</h5>
        </div>
        <a href="index.php" class="btn btn-outline-light">← Volver</a>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <form class="row g-3" id="formulario">
                <div class="col-md-4">
                    <label class="form-label">¿Qué deseas hacer?</label>
                    <select id="accion_registro" name="accion_registro" class="form-select" required>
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
                    <input type="text" name="demanda" id="demanda" class="form-control" value="IMPUGNACION" required readonly>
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
                        <option>CONFIRMA</option>
                        <option>REVOCA</option>
                        <option>MODIFICA</option>
                        <option>RECHAZA POR EXTERPORANEA</option>
                        <option>DECRETA NULIDAD</option>
                        <option>SALIDA IMPEDIMENTOS</option>
                        <option>RECHAZA POR CONOCIMIENTO PREVIO-REMITE A OTRO DESPACHO</option>
                        <option>DESESTIMIENTO</option>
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
                        <option>SUSTENCIADOR PENDIENTE</option>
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
document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("formulario");
    const tipoRegistro = document.getElementById("accion_registro");
    const nroProceso = document.getElementById("nro_proceso");
    const demandaInput = document.getElementById("demanda");
    
    // Elementos de Decisión
    const fechaDecision = document.getElementById("fecha_decision");
    const contDecision = document.getElementById("cont_decision");
    const decisionSelect = document.getElementById("decision");
    
    // Enfocar al inicio
    if (tipoRegistro) tipoRegistro.focus();

    // Función para habilitar/deshabilitar y requerir campos de decisión
    function ajustarCamposDecision() {
        const accion = tipoRegistro.value;
        const esIngresoDecision = (accion === 'ingresar_decision');
        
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
            // Limpiar valores si pasan a no ser requeridos
            fechaDecision.value = '';
            contDecision.value = '';
            decisionSelect.value = '';
        }
    }

    // Inicializar y escuchar cambios
    ajustarCamposDecision();
    tipoRegistro.addEventListener('change', () => {
        ajustarCamposDecision();
        // Limpiar solo los campos que dependen de la búsqueda para evitar confusión
        nroProceso.value = '';
        document.getElementById("tipo_proceso").value = '';
        document.getElementById("demandante").value = '';
        document.getElementById("demandado").value = '';
        document.getElementById("fecha_admision").value = '';
        document.getElementById("cont_admision").value = '';
        document.getElementById("elaboro").value = '';
        document.getElementById("Estado").value = '';

        if (nroProceso) nroProceso.focus(); // Mover foco al número de proceso
    });
    
    // Limpiar formulario
    document.getElementById("limpiarFormulario").addEventListener("click", () => {
        form.reset();
        demandaInput.value = 'IMPUGNACION'; // Asegurar que Demanda se mantenga
        ajustarCamposDecision();
        if (tipoRegistro) tipoRegistro.focus();
    });

    // -------------------------------------------------------------------------
    // BÚSQUEDA DE DATOS AL PRESIONAR ENTER EN "Número de Proceso"
    // -------------------------------------------------------------------------
    nroProceso.addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();
            const nro = this.value.trim();
            const accionActual = tipoRegistro.value; // Necesario para la validación

            if (!nro || !accionActual) {
                alert("⚠️ Selecciona qué deseas hacer y digita el número de proceso.");
                if (!accionActual) tipoRegistro.focus();
                return;
            }

            // Llamada al script de búsqueda
            fetch("buscar_impugnaciones.php?nro_proceso=" + encodeURIComponent(nro))
                .then(res => {
                    if (!res.ok) {
                        return res.text().then(text => { throw new Error(`HTTP Error: ${res.status} - ${text}`); });
                    }
                    return res.json();
                })
                .then(data => {
                    if (data.encontrado) {
                        const origen = data.origen; // Origen: 'radicador' o 'impugnaciones'

                        // Llenar campos comunes
                        demandaInput.value = 'IMPUGNACION';
                        document.getElementById("tipo_proceso").value = data.tipo_proceso || '';
                        document.getElementById("demandante").value = data.demandante || '';
                        document.getElementById("demandado").value = data.demandado || '';
                        document.getElementById("fecha_admision").value = data.fecha_admision || '';

                        // Lógica de carga y enfoque según la acción y el origen
                        if (accionActual === 'nuevo') {
                            // MODO NUEVO REGISTRO: Solo debe cargar de 'radicador'.
                            if (origen !== 'radicador') {
                                alert("⚠ El proceso ya existe con decisión en Impugnaciones. Usa 'Ingresar Decisión' para actualizar.");
                                form.reset();
                                ajustarCamposDecision();
                                tipoRegistro.focus();
                                return;
                            }
                            // Campos que se llenan o quedan vacíos para el nuevo registro
                            document.getElementById("cont_admision").value = data.cont_admision || '';
                            document.getElementById("elaboro").value = data.elaboro || '';
                            document.getElementById("Estado").value = data.Estado || 'VIGENTE';
                            
                            fechaDecision.value = ''; // Asegurar que los campos de decisión estén vacíos
                            contDecision.value = '';
                            decisionSelect.value = '';
                            
                            // Enfocar al siguiente campo relevante
                            document.getElementById("cont_admision").focus();

                        } else if (accionActual === 'ingresar_decision') {
                            // MODO INGRESAR DECISIÓN: Debe cargar de 'impugnaciones'
                            if (origen !== 'impugnaciones') {
                                alert("⚠ El proceso no tiene un registro base en la tabla de impugnaciones. Debe ser un 'Nuevo Registro' primero.");
                                form.reset();
                                ajustarCamposDecision();
                                tipoRegistro.focus();
                                return;
                            }
                            
                            // Cargar todos los campos base
                            document.getElementById("cont_admision").value = data.cont_admision || '';
                            document.getElementById("elaboro").value = data.elaboro || '';
                            document.getElementById("Estado").value = data.Estado || 'VIGENTE';
                            
                            // Cargar datos de decisión existentes
                            fechaDecision.value = data.fecha_decision || '';
                            contDecision.value = data.cont_decision || '';
                            decisionSelect.value = data.decision || '';

                            // Enfocar al primer campo de decisión
                            fechaDecision.focus();
                        }
                    } else {
                        alert("⚠ Número de proceso no encontrado. " + data.message);
                        form.reset();
                        ajustarCamposDecision();
                        if (tipoRegistro) tipoRegistro.focus();
                    }
                })
                .catch(error => {
                    console.error("Error al buscar el proceso:", error);
                    alert("❌ Error al buscar el proceso. Revisa la consola (F12) para más detalles.");
                });
        }
    });

    // -------------------------------------------------------------------------
    // LÓGICA DE GUARDADO (Envío de datos por Fetch)
    // -------------------------------------------------------------------------
    const submitHandler = function(e) {
        e.preventDefault();

        // Validación inicial de acción
        const accionActual = tipoRegistro.value;
        if (!accionActual) {
            alert("Por favor, selecciona qué deseas hacer (Nuevo Registro o Ingresar Decisión).");
            tipoRegistro.focus();
            return;
        }

        // Validación de campos requeridos (el atributo required en HTML es el primer filtro)
        if (!form.checkValidity()) {
            // Muestra el mensaje de error del navegador
            form.reportValidity();
            return;
        }
        
        const datos = new FormData(form);

        // Envío al script de guardado
        fetch("guardarForm_impugnaciones.php", {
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
            demandaInput.value = 'IMPUGNACION'; // Restablecer valor
            ajustarCamposDecision(); 
            if (tipoRegistro) tipoRegistro.focus();
        })
        .catch(error => {
            console.error("Error al guardar el registro:", error);
            alert("❌ Error al guardar/actualizar el registro. Revisa la consola (F12) para más detalles.");
        });
    };

    // Event listeners para Guardar y Enter en el último campo
    document.querySelector('button[type="submit"]').addEventListener("click", submitHandler);

    document.getElementById("Estado").addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            submitHandler(e);
        }
    });

    // -------------------------------------------------------------------------
    // NAVEGACIÓN CON ENTER (Focus)
    // -------------------------------------------------------------------------
    const allFormFields = Array.from(form.querySelectorAll("input, select"));
    allFormFields.forEach((campo, i) => {
        campo.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                let siguienteIndex = i + 1;
                // Saltar campos deshabilitados (campos de decisión)
                while (siguienteIndex < allFormFields.length && allFormFields[siguienteIndex].disabled) {
                    siguienteIndex++;
                }
                const siguiente = allFormFields[siguienteIndex];
                if (siguiente) siguiente.focus();
            }
        });
    });
});
</script>
</body>
</html>