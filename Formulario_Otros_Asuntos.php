<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulario Otros Asuntos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f0f2f5;
            font-family: Arial, sans-serif;
            padding: 20px;
        }
        .main-container {
            background-color: #ffffff;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        .header-blue-strip {
            background-color: #5B9BD5;
            color: white;
            padding: 10px 15px;
            font-weight: bold;
            margin: -20px -20px 20px -20px;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
            text-align: left;
        }
        .top-buttons {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        .top-buttons .btn {
            border-radius: 5px;
            padding: 6px 15px;
            font-size: 0.9rem;
        }
        .top-buttons .btn-success-excel {
            background-color: #00b050;
            border-color: #009d47;
            color: white;
            padding: 6px 10px;
        }
        .form-check {
            white-space: nowrap;
        }

        /* Contenedor para el scroll real */
        .table-scroll-container {
            overflow: auto; /* Permite el scroll horizontal y vertical */
            max-height: 600px; /* Altura máxima para que el scroll vertical funcione */
            margin-bottom: 20px;
            border: 1px solid #ccc; 
        }

        .table-custom-layout {
            border-collapse: collapse;
            margin-bottom: 0;
            width: 100%; 
        }
        .table-custom-layout th,
        .table-custom-layout td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
            vertical-align: middle;
            font-size: 0.85rem;
            background-color: #ffffff;
            box-sizing: border-box; 
        }
        .table-custom-layout thead th {
            background-color: #f2f2f2;
            font-weight: bold;
            color: #333;
            font-size: 0.8rem; /* Ajustado para los encabezados */
            line-height: 1.2; 
            word-wrap: break-word; 
        }
        .table-custom-layout .column-title-green {
            background-color: #00b050 !important;
            color: white !important;
        }
        
        /* Ajuste de anchos para las columnas de "Otros Asuntos" */
        .table-custom-layout th:first-child,
        .table-custom-layout td:first-child {
            background-color: #f9f9f9; 
            text-align: left !important;
            width: 200px; /* Ancho ajustado para "Tipos de procesos" en Otros Asuntos */
        }

        .table-custom-layout th:nth-child(2),
        .table-custom-layout td:nth-child(2) {
            width: 120px; /* Ancho para "Inventario al iniciar el periodo" */
        }
        .table-custom-layout th:nth-child(3),
        .table-custom-layout td:nth-child(3) {
            width: 100px; /* Ancho para "Recibidos" */
        }
        .table-custom-layout th:nth-child(4),
        .table-custom-layout td:nth-child(4) {
            width: 100px; /* Ancho para "Evacuados" */
        }
        .table-custom-layout th:last-child,
        .table-custom-layout td:last-child {
            width: 120px; /* Ancho para "Inventario al Finalizar el Periodo" */
        }
        
        /* Ajuste para el color de fondo de las celdas de datos */
        .table-custom-layout tbody td {
            background-color: #ffffff;
            font-weight: normal;
        }
        .table-custom-layout tbody tr:nth-child(even) td {
            background-color: #f9f9f9;
        }
        .table-custom-layout tbody tr.total-row td {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
            border-top: 2px solid #ccc;
        }
        .table-custom-layout tbody tr.total-row td:first-child {
            text-align: left;
            padding-left: 15px;
        }
        .input-value {
            width: 100%; 
            padding: 3px 5px;
            border: 1px solid #aaa;
            border-radius: 4px;
            text-align: center;
            -moz-appearance: textfield;
            box-sizing: border-box; 
        }
        .input-value::-webkit-outer-spin-button,
        .input-value::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .text-start-col {
            text-align: left !important;
            padding-left: 15px;
        }
    </style>
</head>
<body>

    <div class="container main-container">
        <div class="header-blue-strip">
            Diligenciamiento Sección Otros asuntos
        </div>

        <div class="top-buttons">
            <button type="button" class="btn btn-primary" id="btnGuardar">
                <i class="bi bi-save me-2"></i>Guardar
            </button>
            <button type="button" class="btn btn-warning text-dark" id="btnLimpiar">
                <i class="bi bi-eraser me-2"></i>Limpiar
            </button>
            <button type="button" class="btn btn-info text-dark" id="btnVolver">
                <i class="bi bi-arrow-left-circle me-2"></i>Volver
            </button>
            <button type="button" class="btn btn-success-excel" id="btnExportarExcel">
                <i class="bi bi-file-earmark-excel me-2"></i>Exportar Excel
            </button>
        </div>

        <div class="table-scroll-container">
            <table class="table-custom-layout" id="otrosAsuntosTable">
                <thead>
                    <tr>
                        <th class="text-start-col">Tipos de procesos</th>
                        <th>Inventario al iniciar el periodo</th>
                        <th>Recibidos</th>
                        <th>Evacuados</th>
                        <th class="column-title-green">Inventario al Finalizar el Periodo</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-start-col">Despachos Comisorios</td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td class="final-inventory-col"><input type="number" class="input-value" value="0" readonly></td>
                    </tr>
                    <tr>
                        <td class="text-start-col">Pruebas anticipadas</td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="1"></td>
                        <td><input type="number" class="input-value" value="1"></td>
                        <td class="final-inventory-col"><input type="number" class="input-value" value="0" readonly></td>
                    </tr>
                    <tr>
                        <td class="text-start-col">Inspecciones Judiciales</td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td class="final-inventory-col"><input type="number" class="input-value" value="0" readonly></td>
                    </tr>
                    <tr>
                        <td class="text-start-col">Proceso Disciplinarios contra funcionarios o empleados</td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td class="final-inventory-col"><input type="number" class="input-value" value="0" readonly></td>
                    </tr>
                    <tr>
                        <td class="text-start-col">Pagos Por Consignación</td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td class="final-inventory-col"><input type="number" class="input-value" value="0" readonly></td>
                    </tr>
                     <tr>
                        <td class="text-start-col">Conflicto de competencia</td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="4"></td>
                        <td><input type="number" class="input-value" value="2"></td>
                        <td class="final-inventory-col"><input type="number" class="input-value" value="2" readonly></td>
                    </tr>
                    <tr>
                        <td class="text-start-col">Otros asuntos</td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td><input type="number" class="input-value" value="0"></td>
                        <td class="final-inventory-col"><input type="number" class="input-value" value="0" readonly></td>
                    </tr>
                    <tr class="total-row">
                        <td class="text-start-col">TOTAL</td>
                        <td id="total_otros_inventario_inicio"></td>
                        <td id="total_otros_recibidos"></td>
                        <td id="total_otros_evacuados"></td>
                        <td id="total_otros_inventario_final"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/xlsx/dist/xlsx.full.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function calculateTotals() {
                const tableBody = document.querySelector('#otrosAsuntosTable tbody');
                const rows = tableBody.querySelectorAll('tr:not(.total-row)');
                const totalCells = {
                    inventario_inicio: 0,
                    recibidos: 0,
                    evacuados: 0,
                    inventario_final: 0
                };

                rows.forEach(row => {
                    const inputs = row.querySelectorAll('.input-value');
                    
                    const inventarioInicio = parseInt(inputs[0].value) || 0;
                    const recibidos = parseInt(inputs[1].value) || 0;
                    const evacuados = parseInt(inputs[2].value) || 0;
                    
                    const inventarioFinal = inventarioInicio + recibidos - evacuados;
                    inputs[3].value = inventarioFinal; // Asignar al campo de "Inventario al Finalizar el Periodo"

                    totalCells.inventario_inicio += inventarioInicio;
                    totalCells.recibidos += recibidos;
                    totalCells.evacuados += evacuados;
                    totalCells.inventario_final += inventarioFinal; 
                });

                document.getElementById('total_otros_inventario_inicio').textContent = totalCells.inventario_inicio;
                document.getElementById('total_otros_recibidos').textContent = totalCells.recibidos;
                document.getElementById('total_otros_evacuados').textContent = totalCells.evacuados;
                document.getElementById('total_otros_inventario_final').textContent = totalCells.inventario_final;
            }

            document.querySelectorAll('.input-value').forEach(input => {
                input.addEventListener('input', calculateTotals);
            });

            calculateTotals();

            document.getElementById('btnGuardar').addEventListener('click', function() {
                alert('Funcionalidad de Guardar para Otros Asuntos (no implementada en este demo).');
            });

            document.getElementById('btnLimpiar').addEventListener('click', function() {
                if (confirm('¿Estás seguro de que quieres limpiar todos los campos?')) {
                    document.querySelectorAll('#otrosAsuntosTable .input-value').forEach(input => {
                        input.value = "0";
                    });
                    calculateTotals();
                }
            });

            document.getElementById('btnVolver').addEventListener('click', function() {
                // Asume que 'index.php' es la página principal o a la que deseas volver
                window.location.href = 'index.php'; 
            });

            document.getElementById('btnExportarExcel').addEventListener('click', function() {
                exportTableToExcel('otrosAsuntosTable', 'Otros_Asuntos');
            });

            function exportTableToExcel(tableID, filename = ''){
                var downloadLink;
                var dataType = 'application/vnd.ms-excel';
                var tableSelect = document.getElementById(tableID);
                var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');

                filename = filename?filename+'.xls':'excel_data.xls';

                downloadLink = document.createElement("a");

                document.body.appendChild(downloadLink);

                if(navigator.msSaveOrOpenBlob){
                    var blob = new Blob(['\ufeff', tableHTML], {
                        type: dataType
                    });
                    navigator.msSaveOrOpenBlob( blob, filename);
                }else{
                    downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
                    downloadLink.download = filename;
                    downloadLink.click();
                }
            }
        });
    </script>
</body>
</html>