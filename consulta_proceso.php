<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta y Edición de Proceso</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .encabezado { background-color: #1F4E79; color: white; padding: 12px 20px; border-radius: 5px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .encabezado img { max-height: 60px; margin-right: 15px; }
        .card { border: none; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .form-control[readonly] { background-color: #e9ecef; opacity: 1; cursor: default; }
        .result-group { margin-bottom: 1rem; }
        .result-group label { display: block; margin-bottom: 0.25rem; color: #6c757d; font-size: 0.85rem; font-weight: bold; }
        #btnGuardarCambios, #btnCancelarEdicion, #btnActuaciones { display: none; }
        #seccionActuaciones { display: none; margin-top: 30px; }
    </style>
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <div class="encabezado">
        <div class="left-section d-flex align-items-center">
            <img src="img/Logo_Ramajud.png" alt="Logo Rama Judicial">
            <h5 class="mb-0">Consulta y Edición de Proceso</h5>
        </div>
        <a href="index.php" class="btn btn-outline-light">← Volver al Menú Principal</a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <h4 class="card-title text-center mb-4">Buscar Proceso</h4>
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="nro_proceso" class="form-label" style="font-weight:bold;">Número de Proceso</label>
                    <input type="text" class="form-control" id="nro_proceso" value="" placeholder="Ingrese el número de proceso" required autofocus>
                </div>
                <div class="col-md-3 d-grid">
                    <button type="button" class="btn btn-primary" id="btnBuscar"><i class="bi bi-search"></i> Buscar</button>
                </div>
                <div class="col-md-3 d-grid">
                    <button type="button" class="btn btn-outline-secondary" id="btnLimpiar"><i class="bi bi-x-circle"></i> Limpiar</button>
                </div>
            </div>
            <div id="mensaje" class="mt-3 text-center alert alert-info" style="display: none; font-weight:bold;"></div>
        </div>
    </div>

    <div class="card shadow" id="resultadosProceso" style="display: none;">
        <div class="card-body">
            <h4 class="card-title text-center mb-4">Información del Proceso</h4>
            <form id="formEdicionProceso">
                <div class="row">
                    <div class="col-md-6 result-group"><label>Número de Proceso:</label><input type="text" class="form-control" id="input_nro_proceso" name="nro_proceso" readonly></div>
                    <div class="col-md-6 result-group"><label>Fecha Admisión:</label><input type="date" class="form-control" id="input_fecha_admision" name="fecha_admision" readonly></div>
                    <div class="col-md-6 result-group"><label>Demanda:</label><input type="text" class="form-control" id="input_demanda" name="demanda" readonly></div>
                    <div class="col-md-6 result-group"><label>Tipo de Proceso:</label><input type="text" class="form-control" id="input_tipo_proceso" name="tipo_proceso" readonly></div>
                    <div class="col-md-6 result-group"><label>Demandante:</label><input type="text" class="form-control" id="input_demandante" name="demandante" readonly></div>
                    <div class="col-md-6 result-group"><label>Demandado:</label><input type="text" class="form-control" id="input_demandado" name="demandado" readonly></div>
                    <div class="col-md-6 result-group"><label>Sustanciador:</label><input type="text" class="form-control" id="input_sustanciador" name="sustanciador" readonly></div>
                    <div class="col-md-6 result-group"><label>Instancia:</label><input type="text" class="form-control" id="input_instancia" name="instancia" readonly></div>
                    <div class="col-md-6 result-group"><label>Estado:</label><input type="text" class="form-control" id="input_estado" name="estado" readonly></div>
                    <div class="col-md-6 result-group"><label>Contador Proceso:</label><input type="number" class="form-control" id="input_conta_proceso" name="conta_proceso" readonly></div>
                </div>
                <hr class="my-4">
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <button type="button" class="btn btn-warning" id="btnEditarCampos"><i class="bi bi-pencil-square"></i> Editar</button>
                    <button type="button" class="btn btn-info text-white" id="btnActuaciones"><i class="bi bi-list-stars"></i> Ver Actuaciones</button>
                    <button type="submit" class="btn btn-success" id="btnGuardarCambios"><i class="bi bi-check-circle"></i> Guardar</button>
                    <button type="button" class="btn btn-danger" id="btnCancelarEdicion"><i class="bi bi-x-circle"></i> Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="seccionActuaciones" class="card shadow p-4 mt-4" style="display:none;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="mb-0 text-primary"><i class="bi bi-journal-text"></i> Actuaciones</h4>
            <button type="button" class="btn btn-secondary" id="btnImprimir"><i class="bi bi-printer"></i> Imprimir</button>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover border">
                <thead class="table-dark">
                    <tr><th>Fecha Auto</th><th>Actuación</th><th>Elaborado Por</th></tr>
                </thead>
                <tbody id="bodyActuaciones"></tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", () => {
    const nroProcesoInput = document.getElementById("nro_proceso");
    const btnBuscar = document.getElementById("btnBuscar");
    const btnLimpiar = document.getElementById("btnLimpiar");
    const mensajeDiv = document.getElementById("mensaje");
    const resultadosDiv = document.getElementById("resultadosProceso");
    const formEdicion = document.getElementById("formEdicionProceso");
    const seccionActuaciones = document.getElementById("seccionActuaciones");
    const bodyActuaciones = document.getElementById("bodyActuaciones");
    const btnEditar = document.getElementById("btnEditarCampos");
    const btnActuaciones = document.getElementById("btnActuaciones");
    const btnGuardar = document.getElementById("btnGuardarCambios");
    const btnCancelar = document.getElementById("btnCancelarEdicion");
    const btnImprimir = document.getElementById("btnImprimir");

    let datosOriginales = {};

    function mostrarMensaje(texto, tipo = 'info') {
        mensajeDiv.textContent = texto;
        mensajeDiv.className = `mt-3 text-center alert alert-${tipo}`;
        mensajeDiv.style.display = 'block';
        setTimeout(() => { mensajeDiv.style.display = 'none'; }, 4000);
    }

    // NUEVO: Ejecutar búsqueda al presionar ENTER
    nroProcesoInput.addEventListener("keypress", (e) => {
        if (e.key === "Enter") {
            e.preventDefault();
            consultarProceso();
        }
    });

    function deshabilitarEdicion() {
        formEdicion.querySelectorAll('input').forEach(i => { i.setAttribute('readonly', true); i.style.backgroundColor = '#e9ecef'; });
        btnEditar.style.display = 'inline-block';
        btnActuaciones.style.display = 'inline-block';
        btnGuardar.style.display = 'none';
        btnCancelar.style.display = 'none';
    }

    btnLimpiar.addEventListener("click", () => {
        nroProcesoInput.value = "";
        resultadosDiv.style.display = 'none';
        seccionActuaciones.style.display = 'none';
        btnActuaciones.style.display = 'none';
        mensajeDiv.style.display = 'none';
        nroProcesoInput.focus();
    });

    async function consultarProceso() {
        const nro = nroProcesoInput.value.trim();
        if (!nro) { mostrarMensaje("Ingrese un número de proceso", "warning"); return; }
        try {
            const res = await fetch(`buscar_proceso_radicador.php?nro_proceso=${encodeURIComponent(nro)}`);
            const data = await res.json();
            if (data.encontrado) {
                datosOriginales = { ...data.data };
                Object.keys(data.data).forEach(key => { const el = document.getElementById(`input_${key}`); if (el) el.value = data.data[key]; });
                resultadosDiv.style.display = 'block';
                btnActuaciones.style.display = 'inline-block';
                btnEditar.style.display = 'inline-block';
                seccionActuaciones.style.display = 'none';
                deshabilitarEdicion();
            } else { mostrarMensaje("Proceso no encontrado", "danger"); resultadosDiv.style.display = 'none'; }
        } catch (e) { mostrarMensaje("Error al conectar", "danger"); }
    }

    btnBuscar.addEventListener("click", consultarProceso);

    btnActuaciones.addEventListener("click", async () => {
        const nro = document.getElementById("input_nro_proceso").value;
        try {
            const res = await fetch(`obtener_actuaciones.php?nro_proceso=${encodeURIComponent(nro)}`);
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || "Error en el servidor");
            bodyActuaciones.innerHTML = ""; 
            if (data && data.length > 0) {
                data.forEach(a => { 
                    // Se cambió a.elaboro por a.elaborado
                    bodyActuaciones.innerHTML += `<tr><td>${a.fecha_auto}</td><td>${a.actuacion}</td><td>${a.elaborado}</td></tr>`; 
                });
                seccionActuaciones.style.display = "block";
                seccionActuaciones.scrollIntoView({ behavior: 'smooth' });
            } else { alert("No se encontraron actuaciones para este proceso."); }
        } catch (e) { alert("ERROR TÉCNICO:\n" + e.message); }
    });

    btnImprimir.addEventListener("click", () => {
        const nro = document.getElementById("input_nro_proceso").value;
        const contenido = document.getElementById('seccionActuaciones').innerHTML;
        const win = window.open('', '_blank');
        win.document.write(`<html><head><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="p-4"><h3>Proceso: ${nro}</h3>${contenido}<script>window.onload=function(){window.print();window.close();}<\/script></body></html>`);
        win.document.close();
    });

    btnEditar.addEventListener("click", () => {
        formEdicion.querySelectorAll('input').forEach(i => { if (i.id !== 'input_nro_proceso') { i.removeAttribute('readonly'); i.style.backgroundColor = '#fff'; } });
        btnEditar.style.display = 'none'; btnActuaciones.style.display = 'none'; btnGuardar.style.display = 'inline-block'; btnCancelar.style.display = 'inline-block';
    });

    btnCancelar.addEventListener("click", () => {
        Object.keys(datosOriginales).forEach(key => { const el = document.getElementById(`input_${key}`); if (el) el.value = datosOriginales[key]; });
        deshabilitarEdicion();
    });
});
</script>
</body>
</html>