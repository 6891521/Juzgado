<?php
// civil2dainstancia.php
include("conexion.php"); 
mysqli_select_db($conexion, 'juzgado');

// --- PROCESAMIENTO GUARDAR ---
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['accion']) && $_POST['accion'] === 'guardar') {
    $sql = "INSERT INTO civil2dainstancia (nro_proceso, fecha_auto, tipo_entrada, demanda, tipo_proceso, demandante, demandado, actuacion, instancia, sustanciador, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conexion->prepare($sql);

    $stmt->bind_param("sssssssssss",
        $_POST['nro_proceso'],
        $_POST['fecha_auto'],
        $_POST['tipo_entrada'],
        $_POST['demanda'],
        $_POST['tipo_proceso'],
        $_POST['demandante'],
        $_POST['demandado'],
        $_POST['actuacion'],
        $_POST['instancia'],
        $_POST['sustanciador'],
        $_POST['estado']
    );

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => "✅ Proceso registrado correctamente."]);
    } else {
        echo json_encode(['success' => false, 'message' => "❌ Error: " . $stmt->error]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro Civil 2da Instancia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .encabezado { background-color: #1F4E79; color: white; padding: 15px; border-radius: 8px 8px 0 0; }
        .encabezado img { max-height: 50px; background: white; padding: 2px; border-radius: 3px; }
        .form-label { font-weight: bold; font-size: 0.9rem; }
        .bg-exportado { background-color: #f8f9fa; border: 1px solid #ced4da; }
    </style>
</head>
<body class="bg-light p-3">

<div class="container mt-2">
    <div class="card shadow-sm">
        <div class="encabezado d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <img src="img/Logo_Ramajud.png" alt="Logo">
                <h5 class="mb-0">REGISTRO DE AUTOS CIVIL 2DA INSTANCIA</h5>
            </div>
            <a href="index.php" class="btn btn-sm btn-light">← Volver</a>
        </div>
        
        <div class="card-body p-4">
            <form id="formulario" class="row g-3" autocomplete="off">
                <input type="hidden" name="accion" value="guardar">

                <div class="col-md-6">
                    <label class="form-label">Fecha del Registro</label>
                    <input type="date" name="fecha_auto" id="fecha_auto" class="form-control" required value="<?= date('Y-m-d'); ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Nro. Proceso</label>
                    <input type="text" name="nro_proceso" id="nro_proceso" class="form-control" placeholder="Digite y presione Enter" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Clase de Entrada</label>
                    <select name="tipo_entrada" id="tipo_entrada" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option>POR REPARTO</option>
                        <option>REPARTO AUTO</option>
                        <option>REPARTO SENTENCIAS</option>
                        <option>CONFLITO COMPETENCIA</option>
                        <option>DESCONGESTION</option>
                        <option>REINGRESO</option>
                        <option>INGRESO PARA RENOVAR ACTUACION</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Demanda</label>
                    <input type="text" name="demanda" id="demanda" class="form-control bg-exportado" value="CIVIL 2DA INSTANCIA" readonly>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tipo de Proceso</label>
                    <input type="text" name="tipo_proceso" id="tipo_proceso" class="form-control bg-exportado" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Demandante</label>
                    <input type="text" name="demandante" id="demandante" class="form-control bg-exportado" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Demandado</label>
                    <input type="text" name="demandado" id="demandado" class="form-control bg-exportado" readonly>
                </div>

                <hr class="my-3">

                <div class="col-md-12">
                    <label class="form-label">Actuación</label>
                    <select name="actuacion" id="actuacion" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option>REMITIDO A OTRO DESPACHO</option>
                        <option>AUTO INADMITIDO O DESISTIDO</option>
                        <option>DECISION DE FONDO</option>
                        <option>SENTENCIA</option>
                        <option>AUTO APRUEBA CONCILIACION JUDICIAL</option>
                        <option>DECLARA NULIDAD</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Instancia</label>
                    <select name="instancia" id="instancia" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option>APELACION AUTO</option>
                        <option>APELACION SENTENCIA</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Estado</label>
                    <select name="estado" id="estado" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option>VIGENTE</option>
                        <option>TERMINADO</option>
                        <option>PENDIENTE</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Sustanciador</label>
                    <select name="sustanciador" id="sustanciador" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <option>SILVIA BERTHEL</option>
                        <option>LIGIA LOPEZ</option>
                        <option>LUZ RUIZ</option>
                        <option>YAMIL MENDOZA</option>
                        <option>ADRIANA OTERO</option>
                    </select>
                </div>

                <div class="col-12 d-flex justify-content-between mt-4">
                    <a href="tabla_civil2da.php" class="btn btn-outline-primary px-4">Consultar</a>
                    <div class="gap-2 d-flex">
                        <button type="button" id="btnLimpiar" class="btn btn-outline-secondary px-4">Limpiar</button>
                        <button type="submit" class="btn btn-success px-4">Guardar Registro</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("formulario");
    const nroProceso = document.getElementById("nro_proceso");
    
    // Campos automáticos
    const tProceso = document.getElementById("tipo_proceso");
    const dante = document.getElementById("demandante");
    const dado = document.getElementById("demandado");
    
    // Campo para el primer Focus
    const actuacion = document.getElementById("actuacion");

    // Lógica de búsqueda
    nroProceso.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
            e.preventDefault();
            const nro = nroProceso.value.trim();
            if (nro === "") return;

            fetch(`radicador.php?nro_proceso=${encodeURIComponent(nro)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.encontrado) {
                        tProceso.value = data.tipo_proceso || '';
                        dante.value = data.demandante || '';
                        dado.value = data.demandado || '';
                        
                        // Salta directamente a Actuación
                        actuacion.focus();
                    } else {
                        alert("⚠️ El proceso no existe en el Radicador.");
                        nroProceso.focus();
                    }
                })
                .catch(err => alert("❌ Error al consultar"));
        }
    });

    // Navegación con Enter (excluyendo el campo de búsqueda ya manejado)
    const inputsNavegables = Array.from(form.querySelectorAll('input:not([readonly]), select'));
    form.addEventListener("keydown", (e) => {
        if (e.key === "Enter" && e.target !== nroProceso) {
            const target = e.target;
            if (target.type === 'submit') return;
            e.preventDefault();
            const index = inputsNavegables.indexOf(target);
            if (index > -1 && index < inputsNavegables.length - 1) {
                inputsNavegables[index + 1].focus();
            }
        }
    });

    form.onsubmit = (e) => {
        e.preventDefault();
        const datos = new FormData(form);
        fetch("civil2dainstancia.php", {
            method: "POST",
            body: datos
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                form.reset();
                document.getElementById("demanda").value = "CIVIL 2DA INSTANCIA";
            }
        });
    };

    document.getElementById("btnLimpiar").onclick = () => {
        form.reset();
        document.getElementById("demanda").value = "CIVIL 2DA INSTANCIA";
    };
});
</script>
</body>
</html>