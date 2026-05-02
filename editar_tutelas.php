<?php
include("conexion.php");
$id_tutelas = $_GET['id_tutelas'] ?? null;

if (!$id_tutelas) {
  echo "⚠️ No se especificó el ID de la tutela.";
  exit;
}

$consulta = $conexion->prepare("SELECT * FROM tutelas WHERE id_tutelas = ?");
$consulta->bind_param("i", $id_tutelas);
$consulta->execute();
$resultado = $consulta->get_result();
$datos = $resultado->fetch_assoc();

if (!$datos) {
  echo "⚠️ Registro no encontrado.";
  exit;
}

// Campos que NO son obligatorios (pueden estar vacíos en procesos pendientes)
$campos_opcionales = ['fecha_decision', 'decision', 'cont_decision'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Tutela</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center bg-success text-white p-3 rounded mb-4">
    <h5 class="m-0">✏️ Editar Proceso Nº <?= htmlspecialchars($datos['nro_proceso']) ?></h5>
    <a href="tabla_tutelas.php" class="btn btn-light btn-sm">
      <i class="bi bi-arrow-left-circle"></i> Volver
    </a>
  </div>

  <form action="actualizar_tutelas.php" method="post" id="formulario" class="card p-4 shadow">
    <input type="hidden" name="id_tutelas" value="<?= htmlspecialchars($datos['id_tutelas']) ?>">

    <div class="row g-3">
      <?php
      $campos = [
        'nro_proceso'    => 'N° Proceso',
        'demanda'        => 'Demanda',
        'tipo_proceso'   => 'Tipo de Proceso',
        'demandante'     => 'Demandante',
        'demandado'      => 'Demandado',
        'fecha_admision' => 'Fecha de Admisión',
        'fecha_decision' => 'Fecha de Decisión',
        'decision'       => 'Decisión',
        'cont_admision'  => 'Cont. Admisión',
        'cont_decision'  => 'Cont. Decisión',
        'elaboro'        => 'Elaboró',
        'Estado'         => 'Estado'
      ];

      $opciones_decision = [
        'CONCEDE',
        'NIEGA',
        'DECLARA IMPROCEDENTE',
        'HECHO SUPERADO',
        'FALTA COMPETENCIA',
        'SALIDA IMPEDIMENTO',
        'RETIRO VOLUNTARIO'
      ];

      $opciones_estado = ['VIGENTE', 'PENDIENTE', 'TERMINADO', 'ARCHIVADO', 'RECHAZADO'];

      foreach ($campos as $campo => $etiqueta):
        $es_opcional = in_array($campo, $campos_opcionales);
        $requerido    = $es_opcional ? '' : 'required';
      ?>
        <div class="col-md-6">
          <label class="form-label">
            <?= $etiqueta ?>:
            <?php if ($es_opcional): ?>
              <small class="text-muted">(opcional)</small>
            <?php endif; ?>
          </label>

          <?php if ($campo === 'decision'): ?>
            <select name="decision" id="decision" class="form-select form-select-sm">
              <option value="">Seleccione...</option>
              <?php foreach ($opciones_decision as $op): ?>
                <option value="<?= $op ?>" <?= $datos['decision'] === $op ? 'selected' : '' ?>><?= $op ?></option>
              <?php endforeach; ?>
            </select>

          <?php elseif ($campo === 'Estado'): ?>
            <select name="Estado" id="Estado" class="form-select form-select-sm" required>
              <?php foreach ($opciones_estado as $op): ?>
                <option value="<?= $op ?>" <?= $datos['Estado'] === $op ? 'selected' : '' ?>><?= $op ?></option>
              <?php endforeach; ?>
            </select>

          <?php else: ?>
            <input
              type="<?= str_contains($campo, 'fecha') ? 'date' : 'text' ?>"
              name="<?= $campo ?>"
              id="<?= $campo ?>"
              class="form-control form-control-sm"
              value="<?= htmlspecialchars($datos[$campo] ?? '') ?>"
              <?= $requerido ?>
            >
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-4 d-flex gap-2">
      <button type="submit" class="btn btn-success">
        <i class="bi bi-save"></i> Guardar Cambios
      </button>
      <a href="tabla_tutelas.php" class="btn btn-outline-secondary">
        <i class="bi bi-x-circle"></i> Cancelar
      </a>
    </div>
  </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
  document.getElementById("Estado").focus();

  const campos = Array.from(document.querySelectorAll("#formulario input, #formulario select"));
  campos.forEach((campo, i) => {
    campo.addEventListener("keydown", (e) => {
      if (e.key === "Enter") {
        e.preventDefault();
        const siguiente = campos[i + 1];
        if (siguiente) siguiente.focus();
      }
    });
  });
});
</script>

</body>
</html>