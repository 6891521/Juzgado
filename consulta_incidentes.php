<?php
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $sql = "INSERT INTO consulta_incidentes 
    (nro_proceso, demanda, tipo_proceso, demandante, demandado, fecha_admision, fecha_decision, decision, cont_admision, cont_decision, instancia)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($sql);

    // Asignar contadores
    $cont_admision = 1;
    $cont_decision = 1;

    $stmt->bind_param("sssssssssss",
        $_POST['nro_proceso'],
        $_POST['demanda'],
        $_POST['tipo_proceso'],
        $_POST['demandante'],
        $_POST['demandado'],
        $_POST['fecha_admision'],
        $_POST['fecha_decision'],
        $_POST['decision'],
        $cont_admision,
        $cont_decision,
        $_POST['instancia']
    );

    $stmt->execute();
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Consulta de Incidentes Segunda Instancia</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .encabezado {
      background-color: #198754;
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
        <h5>CONSULTA INCIDENTES</h5>
      </div>
    </div>
  </div>

  <div class="card shadow">
    <div class="card-body">
      <form method="POST" class="row g-3" id="formulario">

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

        <div class="col-md-6">
          <label class="form-label">Fecha de Admisión</label>
          <input type="date" name="fecha_admision" id="fecha_admision" class="form-control" required>
        </div>

        <div class="col-md-6">
          <label class="form-label">Fecha de Decisión</label>
          <input type="date" name="fecha_decision" class="form-control" required>
        </div>

        <div class="col-md-6">
          <label class="form-label">Decisión</label>
          <select name="decision" class="form-select" required>
            <option value="">Seleccione...</option>
            <option>CONFIRMA</option>
            <option>REVOCA</option>
            <option>MODIFICA</option>
            <option>REMITIDA A OTRO DESPASCHO</option>
            <option>RECHAZA</option>
            <option>DECRETA NULIDAD</option>
            <option>OTRAS SALIDAS NO EFECTIVAS</option>
          </select>
        </div>

        <div class="col-md-6">
          <label class="form-label">Instancia</label>
          <select name="instancia" class="form-select" required>
            <option value="">Seleccione...</option>
            <option>PRIMERA INSTANCIA</option>
            <option>SEGUNDA INSTANCIA</option>
          </select>
        </div>

        <div class="col-12 d-flex justify-content-between">
          <a href="index.php" class="btn btn-secondary">Volver</a>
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
  const campos = Array.from(form.querySelectorAll("input, select"));

  // Enfocar automáticamente el primer campo
  document.getElementById("nro_proceso").focus();

  // Navegación con Enter
  campos.forEach((campo, i) => {
    campo.addEventListener("keydown", (e) => {
      if (e.key === "Enter") {
        e.preventDefault();
        const siguiente = campos[i + 1];
        if (siguiente) siguiente.focus();
      }
    });
  });

  // Limpiar formulario
  document.getElementById("limpiarFormulario").addEventListener("click", () => {
    form.reset();
    document.getElementById("nro_proceso").focus();
  });

  // Autocompletado desde radicador
  document.getElementById("nro_proceso").addEventListener("keydown", function (e) {
    if (e.key === "Enter") {
      e.preventDefault();
      const nro = this.value.trim();
      if (!nro) return;

      fetch("buscar_proceso.php?nro_proceso=" + encodeURIComponent(nro))
        .then(res => res.json())
        .then(data => {
          if (data.encontrado) {
            document.getElementById("demanda").value = data.demanda;
            document.getElementById("tipo_proceso").value = data.tipo_proceso;
            document.getElementById("demandante").value = data.demandante;
            document.getElementById("demandado").value = data.demandado;
            document.getElementById("fecha_admision").value = data.fecha_admision;
            document.querySelector("[name='fecha_decision']").focus();
          } else {
            alert("⚠ Número de proceso no encontrado en el radicador.");
          }
        })
        .catch(() => alert("❌ Error al buscar el proceso."));
    }
  });
});
</script>

</body>
</html>