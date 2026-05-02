<?php
include("conexion.php");

$nro_proceso = $_GET['nro'] ?? '';

if (empty($nro_proceso)) {
  header("Location: informe_actuaciones.php");
  exit;
}

// Datos principales del proceso
$sql_datos = "SELECT nro_proceso, demanda, tipo_proceso, demandante, demandado 
              FROM registro_autos 
              WHERE nro_proceso = ? LIMIT 1";

$stmt_datos = $conexion->prepare($sql_datos);
$stmt_datos->bind_param("s", $nro_proceso);
$stmt_datos->execute();
$datos_proceso = $stmt_datos->get_result()->fetch_assoc();

// Lista de actuaciones
$sql_actuaciones = "SELECT fecha_auto, actuacion 
                    FROM registro_autos 
                    WHERE nro_proceso = ? 
                    ORDER BY fecha_auto ASC";

$stmt_actuaciones = $conexion->prepare($sql_actuaciones);
$stmt_actuaciones->bind_param("s", $nro_proceso);
$stmt_actuaciones->execute();
$actuaciones = $stmt_actuaciones->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Informe de Actuaciones</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .encabezado {
      background-color: #1F4E79;
      color: white;
      padding: 12px 20px;
      text-align: center;
      margin-bottom: 20px;
    }
    .tabla-ajustada {
      margin-top: 10px;
    }
  </style>
</head>
<body class="bg-light">
  <div class="container mt-4">
    <div class="encabezado">
      <h5>📘 INFORME DE ACTUACIONES POR PROCESO</h5>
    </div>

    <div class="mb-4 border rounded p-3 bg-white shadow">
      <h6 class="text-success">Datos del Proceso:</h6>
      <p><strong>N° Proceso:</strong> <?= htmlspecialchars($datos_proceso['nro_proceso'] ?? '') ?></p>
      <p><strong>Tipo de Proceso:</strong> <?= htmlspecialchars($datos_proceso['tipo_proceso'] ?? '') ?></p>
      <p><strong>Demanda:</strong> <?= htmlspecialchars($datos_proceso['demanda'] ?? '') ?></p>
      <p><strong>Demandante:</strong> <?= htmlspecialchars($datos_proceso['demandante'] ?? '') ?></p>
      <p><strong>Demandado:</strong> <?= htmlspecialchars($datos_proceso['demandado'] ?? '') ?></p>
    </div>

    <div class="card shadow mb-4">
      <div class="card-header bg-success text-white">
        Actuaciones Registradas
      </div>
      <div class="card-body tabla-ajustada">
        <?php if ($actuaciones->num_rows > 0): ?>
          <table class="table table-bordered table-hover table-striped text-center align-middle">
            <thead class="table-success">
              <tr>
                <th>Fecha Auto</th>
                <th>Actuación</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($fila = $actuaciones->fetch_assoc()): ?>
                <tr>
                  <td><?= htmlspecialchars($fila['fecha_auto']) ?></td>
                  <td><?= htmlspecialchars($fila['actuacion']) ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="alert alert-warning text-center">
            ⚠️ No se encontraron actuaciones para este proceso.
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="text-center">
      <a href="informe_actuaciones.php" class="btn btn-outline-secondary">← Salir</a>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>