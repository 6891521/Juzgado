<?php
include("conexion.php");

// Función para convertir fecha dd/mm/yyyy → yyyy-mm-dd
function convertirFecha($fecha) {
  $partes = explode('/', $fecha);
  if (count($partes) === 3) {
    return $partes[2] . '-' . $partes[1] . '-' . $partes[0];
  }
  return $fecha;
}

$busqueda = $_GET['buscar'] ?? '';
$tipo_demanda = $_GET['tipo_demanda'] ?? '';
$fecha_inicio_raw = $_GET['fecha_inicio'] ?? '';
$fecha_fin_raw = $_GET['fecha_fin'] ?? '';

$fecha_inicio = convertirFecha($fecha_inicio_raw);
$fecha_fin = convertirFecha($fecha_fin_raw);

// Consulta dinámica
$consulta = "SELECT id_civil2dainstancia, nro_proceso, fecha_auto, demanda, tipo_proceso, demandante, demandado, actuacion, instancia, sustanciador, estado FROM civil2daInstancia WHERE 1";
$params = [];
$tipos = '';

if (!empty($busqueda)) {
  $consulta .= " AND nro_proceso = ?";
  $params[] = $busqueda;
  $tipos .= "s";
}

if (!empty($tipo_demanda)) {
  $consulta .= " AND demanda = ?";
  $params[] = $tipo_demanda;
  $tipos .= "s";
}

if (!empty($fecha_inicio) && !empty($fecha_fin)) {
  $consulta .= " AND fecha_auto BETWEEN ? AND ?";
  $params[] = $fecha_inicio;
  $params[] = $fecha_fin;
  $tipos .= "ss";
}

$consulta .= " ORDER BY fecha_auto ASC";

$stmt = $conexion->prepare($consulta);
if ($params) {
  $stmt->bind_param($tipos, ...$params);
}
$stmt->execute();
$registros = $stmt->get_result();

$ultimo = $conexion->query("SELECT id_civil2dainstancia FROM civil2daInstancia ORDER BY id_civil2dainstancia DESC LIMIT 1")->fetch_assoc();
$ultimo_auto = $ultimo ? $ultimo['id_civil2dainstancia'] : null;

$opciones_demanda = ['CIVIL 2DA INSTANCIA'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Tabla Civil 2da Instancia</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    .encabezado {
      background-color: #198754;
      color: white;
      padding: 12px 20px;
      margin-bottom: 20px;
      text-align: center;
    }
    .formulario {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      justify-content: center;
      margin-bottom: 15px;
    }
    .formulario input,
    .formulario select {
      max-width: 180px;
      font-size: 0.9rem;
    }
    .tabla-ajustada {
      margin: 15px;
    }
    .top-buttons {
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 15px;
    }
  </style>
</head>
<body class="bg-light">

<div class="tabla-ajustada mt-4">
  <div class="encabezado">
    <h5>📘 REGISTROS - TABLA CIVIL SEGUNDA INSTANCIA</h5>
  </div>

  <div class="top-buttons">
    <a href="index.php" class="btn btn-outline-secondary">← Menú Principal</a>
    <?php if ($ultimo_auto && empty($busqueda)): ?>
      <a href="#fila_<?= urlencode($ultimo_auto); ?>" class="btn btn-outline-success">Último registro ⤵️</a>
    <?php endif; ?>
  </div>

  <form class="formulario" method="GET">
    <input type="text" name="buscar" class="form-control" placeholder="Buscar N° Proceso" value="<?= htmlspecialchars($busqueda); ?>">
    <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i> Buscar</button>
    <a href="tabla_civil2dainstancia.php" class="btn btn-outline-secondary">Limpiar</a>
  </form>

  <form class="formulario" method="GET">
    <select name="tipo_demanda" class="form-select">
      <option value="">Tipo de Demanda</option>
      <?php foreach ($opciones_demanda as $opcion): ?>
        <option value="<?= $opcion ?>" <?= $tipo_demanda === $opcion ? 'selected' : '' ?>><?= $opcion ?></option>
      <?php endforeach; ?>
    </select>
    <input type="text" name="fecha_inicio" class="form-control" placeholder="Fecha inicial dd/mm/yyyy" value="<?= htmlspecialchars($fecha_inicio_raw); ?>">
    <input type="text" name="fecha_fin" class="form-control" placeholder="Fecha final dd/mm/yyyy" value="<?= htmlspecialchars($fecha_fin_raw); ?>">
    <button type="submit" class="btn btn-outline-success"><i class="bi bi-funnel"></i> Filtrar</button>

    <?php if ($registros->num_rows > 0 && $fecha_inicio && $fecha_fin && $tipo_demanda): ?>
      <a href="exportAutos_excel.php?fecha_inicio=<?= urlencode($fecha_inicio_raw) ?>&fecha_fin=<?= urlencode($fecha_fin_raw) ?>&tipo_demanda=<?= urlencode($tipo_demanda) ?>" class="btn btn-success">
        <i class="bi bi-file-earmark-excel"></i> Excel
      </a>
    <?php endif; ?>
  </form>

  <?php if ($registros->num_rows > 0): ?>
    <div class="text-center text-muted mb-3">
      🔍 Se encontraron <strong><?= $registros->num_rows ?></strong> registros
    </div>
  <?php endif; ?>

  <table class="table table-bordered table-hover table-striped text-center align-middle">
    <thead class="table-success">
      <tr>
        <th>ID Auto</th>
        <th>Fecha Auto</th>
        <th>N° Proceso</th>
        <th>Demanda</th>
        <th>Tipo Proceso</th>
        <th>Demandante</th>
        <th>Demandado</th>
        <th>Actuación</th>
        <th>Instancia</th>
        <th>Sustanciador</th>
        <th>Estado</th>
        <th>Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($registros->num_rows > 0): ?>
  <?php while ($fila = $registros->fetch_assoc()): ?>
    <tr id="fila_<?= htmlspecialchars($fila['id_civil2dainstancia']); ?>">
      <td><?= htmlspecialchars($fila['id_civil2dainstancia']); ?></td>
      <td><?= htmlspecialchars($fila['fecha_auto']); ?></td>
      <td><?= htmlspecialchars($fila['nro_proceso']); ?></td>
      <td><?= htmlspecialchars($fila['demanda']); ?></td>
      <td><?= htmlspecialchars($fila['tipo_proceso']); ?></td>
      <td><?= htmlspecialchars($fila['demandante']); ?></td>
      <td><?= htmlspecialchars($fila['demandado']); ?></td>
      <td><?= htmlspecialchars($fila['actuacion']); ?></td>
      <td><?= htmlspecialchars($fila['instancia']); ?></td>
      <td><?= htmlspecialchars($fila['sustanciador']); ?></td>
      <td><?= htmlspecialchars($fila['estado']); ?></td>
      <td>
        <!-- Botón Editar -->
        <a href="editar_auto.php?id_auto=<?= urlencode($fila['id_civil2dainstancia']); ?>" class="btn btn-sm btn-warning mb-1" title="Editar">
          <i class="bi bi-pencil-square"></i>
        </a>

        <!-- Botón Eliminar corregido -->
        <a href="eliminar_civil2dainstancia.php?id=<?= urlencode($fila['id_civil2dainstancia']); ?>"
           class="btn btn-sm btn-danger mb-1" title="Eliminar"
           onclick="return confirm('¿Estás segura de eliminar este registro?')">
          <i class="bi bi-trash-fill"></i>
        </a>
      </td>
    </tr>
  <?php endwhile; ?>
<?php else: ?>
  <tr>
    <td colspan="12" class="text-center">
      ⚠️ No se encontraron registros con los filtros aplicados.
    </td>
  </tr>
<?php endif; ?>
</tbody>
</table>
</div>

<?php if (isset($_GET['mensaje']) && $_GET['mensaje'] === 'eliminado'): ?>
  <div class="alert alert-success text-center mt-3">
    ✅ Registro eliminado correctamente.
  </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>