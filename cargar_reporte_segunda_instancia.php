<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "juzgado";

// 1. Conexión a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("La conexión a la base de datos ha fallado: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// 2. Definición del mapeo de procesos
$mapeo_procesos = [
    'DECLARATIVOS VERBAL PERTENENCIA' => 'Declarativos Verbal Pertenencia',
    'DECLARATIVOS VERBAL SERVIDUMBRES' => 'Declarativos Verbal Servidumbres',
    'DECLARATIVOS VERBAL-IMPUGNACION DE ACTAS DE ASAMBLEA JUNTAS DIRECTIVAS O DE SOCIOS' => 'Declarativos Verbal-Impugnación De Actas De Asamblea Juntas Directivas O De Socios',
    'DECLARATIVOS VERBAL DECLARACION DE BIENES VACANTES O MOSTRENCOS' => 'Declarativos verbal declaración de bienes vacantes o mostrencos',
    'DECLARATIVOS ESPECIALES DIVISORIO' => 'Declarativos especiales divisorio',
    'DECLARATIVOS ESPECIALES EXPROPIACION' => 'Declarativos especiales expropiación',
    'DECLARATIVOS ESPECIALES DESLINDE Y AMOJONAMIENTO' => 'Declarativos especiales deslinde y amojonamiento',
    'EJECUTIVO SINGULAR' => 'Ejecutivo Singular',
    'EJECUTIVOS CON GARANTIA REAL' => 'Ejecutivos con garantía real',
    'RESPONSABILIDAD MEDICA' => 'Responsabilidad Medica',
    'RESPONSABILIDAD CIVIL EXTRACONTRACTUAL' => 'Responsabilidad Civil Extracontractual',
    'RESPONSABILIDAD CIVIL CONTRACTUAL' => 'Responsabilidad Civil contractual',
    'RESOLUCION DE CONTRATO' => 'Resolución de Contrato',
    'INSOLVENCIA DE LA PERSONA NATURAL' => 'Insolvencia De La Persona Natural',
    'INSOLVENCIA DE SOCIEDADES' => 'Insolvencia De Sociedades',
    'PROCESOS DE LIQUIDACION - LIQUIDACION DE SOCIEDADES' => 'Procesos De Liquidación - Liquidación De Sociedades',
    'PROCESOS DE LIQUIDACION - DISOLUCION, NULIDAD Y LIQUIDACION DE SOCIEDADES' => 'Procesos De Liquidación - Disolución, Nulidad Y Liquidación De Sociedades',
    'PROCESOS DE LIQUIDACION - OTROS' => 'Procesos De Liquidación - Otros',
    'PROCESOS DE JURISDICCION VOLUNTARIA' => 'Procesos De Jurisdicción Voluntaria',
    'COMPETENCIA DESLEAL' => 'Competencia Desleal',
    'PROCESOS DE PROTECCION DE DERECHO AL CONSUMIDOR' => 'Procesos De Protección De Derecho Al Consumidor',
    'DECLARATORIA DE AUSENCIA POR DESAPARICION FORZADA' => 'Declaratoria De Ausencia Por Desaparición Forzada',
    'CONCILIACION EXTRAJUDICIAL' => 'Conciliación Extrajudicial',
    'OTROS PROCESOS' => 'Otros Procesos'
];

// 3. Lógica para reiniciar los saldos si se accede con el parámetro 'reiniciar'
if (isset($_GET['reiniciar']) && $_GET['reiniciar'] === 'true') {
    unset($_SESSION['saldos_iniciales_2da']);
    header('Location: cargar_reporte_segunda_instancia.php');
    exit;
}

// 4. Inicializar los saldos si no existen en la sesión
if (!isset($_SESSION['saldos_iniciales_2da'])) {
    $_SESSION['saldos_iniciales_2da'] = [];
    foreach ($mapeo_procesos as $key => $display) {
        $_SESSION['saldos_iniciales_2da'][$key] = ['con_tramite' => 0, 'sin_tramite' => 0];
    }
}

// 5. Lógica para guardar los saldos
if (isset($_POST['guardar_saldos'])) {
    foreach ($_POST['saldos'] as $key => $valores) {
        if (isset($_SESSION['saldos_iniciales_2da'][$key])) {
            $_SESSION['saldos_iniciales_2da'][$key]['con_tramite'] = (int)($valores['con_tramite'] ?? 0);
            $_SESSION['saldos_iniciales_2da'][$key]['sin_tramite'] = (int)($valores['sin_tramite'] ?? 0);
        }
    }
    header('Location: formulario_segunda_instancia.php?saldos_cargados=true');
    exit;
}

// Cerrar la conexión
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cargar Inventario Inicial - 2da Instancia</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
        .form-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            margin: 0 auto;
        }
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: center; font-size: 12px; }
        thead { background-color: #1e3a8a; color: white; }
        .input-small {
            width: 80px;
            padding: 5px;
            font-size: 12px;
            text-align: center;
        }
        .checkbox-container {
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            padding: 10px;
            max-height: 200px;
            overflow-y: auto;
            margin-bottom: 15px;
            background-color: #fff;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2 class="text-center">Cargar Inventario Inicial - 2da Instancia</h2>
        <hr>
        
        <form action="cargar_reporte_segunda_instancia.php" method="POST">
            <div class="form-group mb-3">
                <label for="proceso_select">Seleccionar Tipo de Proceso:</label>
                <div class="checkbox-container">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="select_all_procces">
                        <label class="form-check-label font-weight-bold" for="select_all_procces">-- Seleccionar Todos --</label>
                    </div>
                    <hr>
                    <?php foreach ($mapeo_procesos as $key => $display): ?>
                        <div class="form-check">
                            <input class="form-check-input process-checkbox" type="checkbox" id="proceso_<?= htmlspecialchars(str_replace(' ', '_', $key)); ?>" data-proceso="<?= htmlspecialchars($key); ?>">
                            <label class="form-check-label" for="proceso_<?= htmlspecialchars(str_replace(' ', '_', $key)); ?>">
                                <?= htmlspecialchars($display); ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th rowspan="2">Tipos de Procesos</th>
                            <th colspan="2">Inventario de procesos sin sentencia</th>
                        </tr>
                        <tr>
                            <th>Con Trámite</th>
                            <th>Sin Trámite</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mapeo_procesos as $key => $display): ?>
                            <tr class="proceso-fila" data-proceso="<?= htmlspecialchars($key); ?>">
                                <td><?= htmlspecialchars($display); ?></td>
                                <td>
                                    <input type="number" name="saldos[<?= htmlspecialchars($key); ?>][con_tramite]" class="form-control input-small" value="<?= $_SESSION['saldos_iniciales_2da'][$key]['con_tramite'] ?? 0; ?>" min="0">
                                </td>
                                <td>
                                    <input type="number" name="saldos[<?= htmlspecialchars($key); ?>][sin_tramite]" class="form-control input-small" value="<?= $_SESSION['saldos_iniciales_2da'][$key]['sin_tramite'] ?? 0; ?>" min="0">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn btn-success" name="guardar_saldos">Cargar Inventario</button>
                <a href="index.php" class="btn btn-warning">Volver</a>
                <a href="?reiniciar=true" class="btn btn-danger">Reiniciar Saldos</a>
            </div>
        </form>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectAllCheckbox = document.getElementById('select_all_procces');
            const processCheckboxes = document.querySelectorAll('.process-checkbox');
            const filas = document.querySelectorAll('.proceso-fila');

            // Ocultar todas las filas al inicio
            filas.forEach(fila => fila.style.display = 'none');

            // Lógica para el checkbox "Seleccionar Todos"
            selectAllCheckbox.addEventListener('change', function() {
                const isChecked = this.checked;
                processCheckboxes.forEach(checkbox => {
                    checkbox.checked = isChecked;
                });
                filas.forEach(fila => {
                    fila.style.display = isChecked ? 'table-row' : 'none';
                });
            });

            // Lógica para los checkboxes individuales
            processCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    const selectedCount = document.querySelectorAll('.process-checkbox:checked').length;
                    selectAllCheckbox.checked = selectedCount === processCheckboxes.length;
                    
                    const proceso = this.dataset.proceso;
                    const fila = document.querySelector(`.proceso-fila[data-proceso="${proceso}"]`);
                    if (fila) {
                        fila.style.display = this.checked ? 'table-row' : 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>