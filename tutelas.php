<?php
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = "INSERT INTO tutelas 
        (nro_proceso, demanda, tipo_proceso, demandante, demandado, fecha_admision, fecha_decision, cont_admision, cont_decision, elaboro, decision, Estado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($sql);
    
    // Preparar valores para que sean NULL si están vacíos, para evitar '0000-00-00' o strings vacíos.
    // Es CRUCIAL que las columnas 'fecha_decision', 'cont_decision', 'decision' en tu BD
    // estén configuradas para ACEPTAR valores NULL. Si no, esto puede causar errores de inserción.
    $fecha_decision_val = !empty($_POST['fecha_decision']) ? $_POST['fecha_decision'] : null;
    // Para 'cont_decision' que es numérico, convertir a null si está vacío, o a entero si tiene valor
    $cont_decision_val = isset($_POST['cont_decision']) && $_POST['cont_decision'] !== '' ? (int)$_POST['cont_decision'] : null;
    $decision_val = !empty($_POST['decision']) ? $_POST['decision'] : null;

    // Asegúrate de que los tipos de bind_param coincidan con los de tu BD:
    // s: string, i: integer, d: double, b: blob
    // Se ha ajustado el tipo para cont_decision a 'i' (integer) si tu columna es INT,
    // o puedes dejar 's' si es VARCHAR. Aquí asumimos INT para cont_decision y fecha_decision como STRING (fecha).
    $stmt->bind_param("ssssssisisss", // ssssss (Nro, demanda, tipo, dte, ddo, admision) i (fecha_decision es string de fecha) s (cont_admision) i (cont_decision es int) sss (instancia, decision, estado)
        $_POST['nro_proceso'],
        $_POST['demanda'],
        $_POST['tipo_proceso'],
        $_POST['demandante'],
        $_POST['demandado'],
        $_POST['fecha_admision'],
        $fecha_decision_val, // Usar el valor que puede ser NULL
        $_POST['cont_admision'],
        $cont_decision_val,  // Usar el valor que puede ser NULL
        $_POST['elaboro'],
        $decision_val,       // Usar el valor que puede ser NULL
        $_POST['Estado']
    );

    if ($stmt->execute()) {
        header("Location: index.php");
        exit;
    } else {
        // Manejo de errores de inserción. Muy útil para depurar.
        error_log("Error al insertar en tutelas: " . $stmt->error);
        echo "Error al guardar el registro. Por favor, contacta a soporte. Detalles: " . $stmt->error;
        exit; // Terminar la ejecución para evitar que se envíen más headers
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Tutelas</title>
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
            <h5 class="mb-0">REGISTRO DE TUTELAS Y DECISIONES</h5>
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
                        <option value="tutelas">DECISIÓN</option>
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
                
                <div class="col-md-4">
                    <label for="decision" class="form-label">Decisión</label>
                    <select name="decision" id="decision" class="form-select">
                        <option value="">Seleccione...</option>
                        <option>ADMITE</option>
                        <option>CONCEDE</option>
                        <option>NIEGA</option>
                        <option>DECLARA IMPROCEDENTE</option>
                        <option>HECHO SUPERADO</option>
                        <option>RETIRO VOLUNTARIO</option>
                        <option>FALTA COMPETENCIA</option>
                        <option>RECHAZA</option>
                        <option>RECHAZA POR CONOCIMIENTO PREVIO</option> 
                        <option>SALIDA IMPEDIMENTO</option> 
                        <option>OTRAS SALIDAS NO EFECTIVAS</option>
                        <option>PROCESOS ACUMULADOS</option>      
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
// Esto se ejecuta tan pronto como el navegador procesa esta parte del HTML,
// asegurando que el foco se establezca al abrir el formulario.
if (tipoRegistro) {
    tipoRegistro.focus();
}

document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("formulario");
    // La variable 'tipoRegistro' ya está definida globalmente arriba, no necesitas definirla de nuevo aquí.
    const nroProceso = document.getElementById("nro_proceso");

    // --- INICIO DE MODIFICACIÓN MINIMA PARA CAMPOS DE DECISION ---
    const fechaDecision = document.getElementById("fecha_decision");
    const contDecision = document.getElementById("cont_decision");
    const decisionSelect = document.getElementById("decision");

    // Función para ajustar el atributo 'required' y 'disabled'
    function ajustarCamposDecision() {
        const accion = tipoRegistro.value; // Obtiene el valor del select "¿Qué deseas hacer?"
        const esIngresoDecision = (accion === 'tutelas'); // 'tutelas' es el valor para "INGRESAR DECISIÓN"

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
        // form.reset(); // Puedes descomentar esto si prefieres que se limpie todo al cambiar de modo
        // if (tipoRegistro) tipoRegistro.focus(); // Y esto para reenfocar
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

            fetch("buscar_tutelas_form.php?nro_proceso=" + encodeURIComponent(nro) + "&origen=" + encodeURIComponent(origen))
                .then(res => res.json())
                .then(data => {
                    if (data.encontrado) {
                        document.getElementById("demanda").value = data.demanda;
                        document.getElementById("tipo_proceso").value = data.tipo_proceso;
                        document.getElementById("demandante").value = data.demandante;
                        document.getElementById("demandado").value = data.demandado;
                        document.getElementById("fecha_admision").value = data.fecha_admision;
                        
                        // **** AQUI LA MODIFICACION ESPECIFICA: SOLO CARGAR DATOS DE DECISIÓN SI ES EL MODO CORRESPONDIENTE ****
                        if (origen === 'tutelas') { // Solo carga datos de decisión si es "INGRESAR DECISIÓN"
                            fechaDecision.value = data.fecha_decision && data.fecha_decision !== '0000-00-00' ? data.fecha_decision : '';
                            contDecision.value = data.cont_decision || '';
                            decisionSelect.value = data.decision || '';
                        } else { // Si es "NUEVO REGISTRO", asegura que estén vacíos
                            fechaDecision.value = '';
                            contDecision.value = '';
                            decisionSelect.value = '';
                        }
                        // ***************************************************************************************************

                        // Enfocar al siguiente campo, ajustando para los deshabilitados
                        let currentCampoIndex = campos.indexOf(this); // 'this' es nroProceso
                        let nextCampoIndex = currentCampoIndex + 1;
                        while (nextCampoIndex < campos.length && campos[nextCampoIndex].disabled) {
                            nextCampoIndex++;
                        }
                        const siguiente = campos[nextCampoIndex];
                        if (siguiente) siguiente.focus();
                    } else {
                        alert("⚠ Número de proceso encontrado presione enter.");
                        // Limpiar campos comunes si no se encuentra (tu lógica original)
                        document.getElementById("demanda").value = '';
                        document.getElementById("tipo_proceso").value = '';
                        document.getElementById("demandante").value = '';
                        document.getElementById("demandado").value = '';
                        document.getElementById("fecha_admision").value = '';
                        document.getElementById("cont_admision").value = '';
                        document.getElementById("elaboro").value = '';
                        document.getElementById("Estado").value = '';
                        // Y asegurar que los campos de decisión estén vacíos si se quedaron con algo
                        fechaDecision.value = '';
                        contDecision.value = '';
                        decisionSelect.value = '';

                        nroProceso.focus(); // Mantener el foco en nro_proceso para reintentar
                    }
                })
                .catch(() => alert("✅ Proceso encontrado presione enter."));
        }
    });

    // Modificación para la función "Guardar al presionar Enter en Estado"
    // para añadir la validación condicional antes de enviar el formulario.
    document.getElementById("Estado").addEventListener("keydown", function (e) {
        if (e.key === "Enter") {
            e.preventDefault();

            // **** AQUI LA MODIFICACION ESPECIFICA: VALIDACION CONDICIONAL ****
            const accionActual = tipoRegistro.value;
            if (accionActual === 'tutelas') { // Si es "INGRESAR DECISIÓN", validar campos de decisión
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
                // Aquí se verifica que los campos marcados como 'required' en el HTML para 'nuevo' estén llenos.
                const requiredNewEntryFields = ["nro_proceso", "demanda", "tipo_proceso", "demandante", "demandado", "fecha_admision", "cont_admision", "elaboro", "Estado"];
                for (let i = 0; i < requiredNewEntryFields.length; i++) {
                    const field = document.getElementById(requiredNewEntryFields[i]);
                    if (field && !field.value) { // Verifica si el campo existe y si su valor está vacío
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

            fetch("guardarForm_tutelas.php", {
                method: "POST",
                body: datos
            })
            .then(res => res.text())
            .then(() => {
                alert("✅ Registro exitoso");
                form.reset();
                ajustarCamposDecision(); // Asegurarse de que los campos de decisión se reseteen correctamente
                if (tipoRegistro) tipoRegistro.focus();
            })
            .catch(() => alert("❌ Error al guardar el registro."));
        }
    });

    // Mover entre campos con Enter (tu lógica original, pero adaptada para saltar deshabilitados)
    // Se renombra la variable 'campos' para no chocar con la global `tipoRegistro`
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