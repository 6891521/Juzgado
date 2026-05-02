<?php
include("conexion.php");
mysqli_select_db($conexion, 'juzgado');

// Recibimos el ID directamente del enlace de la tabla
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$registro = [];

if ($id > 0) {
    $sql = "SELECT * FROM civil2dainstancia WHERE id_civil2dainstancia = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $registro = $result->fetch_assoc();
    $stmt->close();
}

// Si no hay ID, redirigimos a la tabla para evitar que se quede en blanco
if (!$registro) {
    header("Location: civil2dainstancia.php");
    exit;
}

function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Auto Civil 2ª Instancia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .encabezado { background-color: #1F4E79; color: white; padding: 15px; border-radius: 8px 8px 0 0; }
        .card { border: none; border-radius: 8px; }
        .form-label { font-weight: 600; color: #333; margin-top: 5px; }
    </style>
</head>
<body class="bg-light p-3">

<div class="container mt-2">
    <div class="card shadow-sm">
        <div class="encabezado d-flex justify-content-between align-items-center">
            <h5 class="mb-0">EDITAR AUTO CIVIL 2DA INSTANCIA: <?= e($registro['nro_proceso']) ?></h5>
            <a href="civil2dainstancia.php" class="btn btn-sm btn-light">Volver</a>
        </div>
        
        <div class="card-body p-4">
            <form id="formEditar" class="row g-3">
                <input type="hidden" name="id" value="<?= $id ?>">
                
                <div class="col-md-6">
                    <label class="form-label">Número de Proceso</label>
                    <input type="text" name="nro_proceso" class="form-control" value="<?= e($registro['nro_proceso']) ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Fecha del Auto</label>
                    <input type="date" name="fecha_auto" class="form-control" value="<?= $registro['fecha_auto'] ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Clase de Entrada</label>
                    <select name="tipo_entrada" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <?php
                        $op_ent = ['POR REPARTO','REPARTO AUTO', 'REPARTO SENTENCIAS', 'CONFLITO COMPETENCIA', 'DESCONGESTION', 'REINGRESO', 'INGRESO PARA RENOVAR ACTUACION'];
                        $val_ent = $registro['tipo_entrada'] ?? ''; // Usamos tipo_entrada para esta tabla
                        foreach ($op_ent as $te) {
                            $selected = (trim($val_ent) === $te) ? 'selected' : '';
                            echo "<option value=\"$te\" $selected>$te</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Demanda</label>
                    <input type="text" name="demanda" class="form-control" value="<?= e($registro['demanda']) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Tipo de Proceso</label>
                    <input type="text" name="tipo_proceso" class="form-control" value="<?= e($registro['tipo_proceso']) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Demandante</label>
                    <input type="text" name="demandante" class="form-control" value="<?= e($registro['demandante']) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Demandado</label>
                    <input type="text" name="demandado" class="form-control" value="<?= e($registro['demandado']) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Sustanciador</label>
                    <input type="text" name="sustanciador" class="form-control" value="<?= e($registro['sustanciador']) ?>">
                </div>

                <div class="col-md-12">
                    <label class="form-label">Actuación</label>
                    <textarea name="actuacion" class="form-control" rows="2"><?= e($registro['actuacion']) ?></textarea>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Instancia</label>
                    <input type="text" name="instancia" class="form-control" value="<?= e($registro['instancia']) ?>">
                </div>

                <div class="col-md-8">
                    <label class="form-label">Estado</label>
                    <input type="text" name="estado" class="form-control" id="campoEstado" value="<?= e($registro['estado']) ?>" required>
                </div>

                <div class="col-12 text-center mt-4">
                    <button type="submit" class="btn btn-success px-5 shadow-sm">
                        <i class="bi bi-save"></i> ACTUALIZAR REGISTRO
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("formEditar");
    const campoEstado = document.getElementById("campoEstado");

    const guardar = () => {
        const datos = new FormData(form);
        fetch("actualizar_civil2dainstancia.php", {
            method: "POST",
            body: datos
        })
        .then(res => res.text())
        .then(msg => {
            if (msg.trim() === "OK") {
                alert("✅ Modificación guardada con éxito");
                window.location.href = "civil2dainstancia.php";
            } else {
                alert("❌ Error al guardar: " + msg);
            }
        });
    };

    form.onsubmit = (e) => { e.preventDefault(); guardar(); };
    campoEstado.onkeydown = (e) => { if(e.key === "Enter") { e.preventDefault(); guardar(); } };
});
</script>
</body>
</html>