<?php
include("conexion.php");

$nro_proceso = $_GET['nro_proceso'] ?? null;

if (!$nro_proceso) {
  echo "⚠️ No se especificó el número de proceso.";
  exit;
}

$consulta = $conexion->query("SELECT * FROM impugnaciones WHERE nro_proceso = '$nro_proceso'");
$datos = $consulta->fetch_assoc();

if (!$datos) {
  echo "⚠️ Registro no encontrado.";
  exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Impugnación</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    .encabezado {
      background-color: #198754;
      color: white;
      padding: 12px 20px;
      margin-bottom: 20px;
    }
  </style>
</head>
<body class="bg-light">

<div class="container mt-4">
  <div class="encabezado d-flex justify-content-between align-items-center">
    <h5 class="m-0">✏️ Editar Impugnación Nº <?= htmlspecialchars($nro_proceso) ?></h5>
    <a href="tabla_impugnaciones.php" class="btn btn-light btn-sm">
      <i class="bi bi-arrow-left-circle"></i> Volver
    </a>
  </div>

  <div class="card shadow">
    <div class="card-body">
      <form action="guardar_edicion_impugnaciones.php" method="post">
        <input type="hidden" name="id_impugnaciones" value="<?= htmlspecialchars($datos['id_impugnaciones']) ?>">
        <input type="hidden" name="nro_proceso" value="<?= htmlspecialchars($nro_proceso) ?>">

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Demanda</label>
            <input type="text" name="demanda" class="form-control form-control-sm" value="<?= htmlspecialchars($datos['demanda'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Tipo Proceso</label>
            <input type="text" name="tipo_proceso" class="form-control form-control-sm" value="<?= htmlspecialchars($datos['tipo_proceso'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Demandante</label>
            <input type="text" name="demandante" class="form-control form-control-sm" value="<?= htmlspecialchars($datos['demandante'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Demandado</label>
            <input type="text" name="demandado" class="form-control form-control-sm" value="<?= htmlspecialchars($datos['demandado'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Fecha Admisión</label>
            <input type="date" name="fecha_admision" class="form-control form-control-sm" value="<?= htmlspecialchars($datos['fecha_admision'] ?? '') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Fecha Decisión</label>
            <input type="date" name="fecha_decision" class="form-control form-control-sm" value="<?= htmlspecialchars($datos['fecha_decision'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Conta Admisión</label>
            <input type="text" name="cont_admision" class="form-control form-control-sm" value="<?= htmlspecialchars($datos['cont_admision'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">Conta Decisión</label>
            <input type="text" name="cont_decision" class="form-control form-control-sm" value="<?= htmlspecialchars($datos['cont_decision'] ?? '') ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Instancia</label>
            <select name="instancia" class="form-select form-select-sm" required>
              <option <?= $datos['instancia'] === 'PRIMERA INSTANCIA' ? 'selected' : '' ?>>PRIMERA INSTANCIA</option>
              <option <?= $datos['instancia'] === 'SEGUNDA INSTANCIA' ? 'selected' : '' ?>>SEGUNDA INSTANCIA</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Decisión</label>
            <select name="decision" class="form-select form-select-sm" required>
              <?php
              $decisiones = ['CONFIRMA','REVOCA','MODIFICA','RECHAZA POR EXTERPORANEA','DECRETA NULIDAD','SALIDA IMPEDIMENTOS','RECHAZA POR CONOCIMIENTO PREVIO-REMITE A OTRO DESPACHO','DESESTIMIENTO','OTRAS SALIDAS NO EFECTIVAS'];
              foreach ($decisiones as $d) {
                $sel = $datos['decision'] === $d ? 'selected' : '';
                echo "<option $sel>$d</option>";
              }
              ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Estado</label>
            <select name="Estado" class="form-select form-select-sm" required>
              <option <?= $datos['Estado'] === 'TERMINADO' ? 'selected' : '' ?>>TERMINADO</option>
              <option <?= $datos['Estado'] === 'PENDIENTE' ? 'selected' : '' ?>>PENDIENTE</option>
            </select>
          </div>
        </div>

        <div class="mt-4 d-flex justify-content-start gap-2">
          <button type="submit" class="btn btn-success">
            <i class="bi bi-save"></i> Guardar Cambios
          </button>
          <a href="tabla_impugnaciones.php" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle"></i> Cancelar
          </a>
        </div>
      </form>
    </div>
  </div>
</div>

</body>
</html>