<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Prueba Insertar Civil2daInstancia</title>
</head>
<body>
  <h2>🧪 Formulario de Prueba</h2>

  <form id="formulario">
    <label>Nro Proceso:</label>
    <input type="text" name="nro_proceso" required><br><br>

    <label>Fecha Auto:</label>
    <input type="date" name="fecha_auto" required><br><br>

    <label>Estado:</label>
    <select name="estado" required>
      <option value="">Seleccione...</option>
      <option>VIGENTE</option>
      <option>PENDIENTE</option>
      <option>TERMINADO</option>
    </select><br><br>

    <button type="submit">Probar</button>
  </form>

  <script>
    document.getElementById("formulario").addEventListener("submit", e => {
      e.preventDefault();
      const datos = new FormData(e.target);

      fetch("guardarForm_civil2dainstancia.php", {
        method: "POST",
        body: datos
      })
      .then(res => res.text())
      .then(r => alert("Servidor respondió: " + r))
      .catch(() => alert("❌ Error de red"));
    });
  </script>
</body>
</html>