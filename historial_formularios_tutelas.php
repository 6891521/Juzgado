<?php
/**
 * historial_formularios_tutelas.php
 * Lista los periodos guardados en reportes_trimestrales_tutelas
 * agrupados por año y trimestre.
 * Permite abrir cualquier trimestre en el formulario.
 */
ini_set('display_errors', 1);
error_reporting(E_ALL);
include 'conexion.php';

// Mapeo trimestre → fechas
function fechasTrimestre($anio, $trim) {
    $meses = [
        1 => ['01-01', '03-31'],
        2 => ['04-01', '06-30'],
        3 => ['07-01', '09-30'],
        4 => ['10-01', '12-31'],
    ];
    return [
        'fi' => "$anio-" . $meses[$trim][0],
        'ff' => "$anio-" . $meses[$trim][1],
    ];
}

function nombreTrimestre($trim) {
    return ['', 'Ene–Mar', 'Abr–Jun', 'Jul–Sep', 'Oct–Dic'][$trim] ?? "T$trim";
}

// Obtener periodos guardados agrupados
$periodos = $conexion->query("
    SELECT
        anio,
        trimestre,
        SUM(reparto + reingreso + competencia_entrada + impedimento_entrada + otras_entradas) AS total_entradas,
        SUM(concede + niega + improcedente + falta_competencia + salida_impedimentos +
            hecho_superado + rechaza + rechaza_conocimiento_previo + retiro_voluntario + otras_salidas) AS total_salidas,
        SUM(concede) AS total_concede,
        SUM(inventario_inicial) AS total_inicial,
        SUM(inventario_final) AS total_final,
        COUNT(categoria) AS categorias_guardadas,
        COUNT(id) AS ultima_actualizacion
    FROM reportes_trimestrales_tutelas
    GROUP BY anio, trimestre
    ORDER BY anio DESC, trimestre DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial – Formularios Tutelas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #eef2f7; font-family: 'Segoe UI', sans-serif; font-size: 13px; }
        .encabezado { background: #003366; color: white; border-radius: 8px; padding: 14px 20px; margin-bottom: 16px; text-align: center; }
        .card-trim { border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border: none; }
        .badge-trim { font-size: 12px; padding: 5px 12px; border-radius: 20px; }
        .stat-num { font-size: 20px; font-weight: 700; color: #003366; }
        .stat-lbl { font-size: 10px; color: #888; }
        .btn-abrir { background: #003366; color: white; border: none; border-radius: 6px; padding: 6px 16px; font-size: 12px; }
        .btn-abrir:hover { background: #1a5276; color: white; }
        .trim-header { background: #f0f4fa; border-radius: 6px; padding: 8px 14px; margin-bottom: 8px; }
    </style>
</head>
<body>
<div class="container mt-4" style="max-width: 960px;">

    <!-- ENCABEZADO -->
    <div class="encabezado shadow-sm">
        <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Historial – Formularios Tutelas SIERJU</h5>
        <small style="opacity:.8;">Sección 11 — Periodos guardados por año y trimestre</small>
    </div>

    <!-- ACCIONES -->
    <div class="d-flex gap-2 mb-3">
        <a href="Formulario_Movimientos_Tutelas.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle"></i> Nuevo periodo
        </a>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-house"></i> Menú
        </a>
    </div>

    <?php if (!$periodos || $periodos->num_rows === 0): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle me-2"></i>
        No hay periodos guardados aún. Usa el formulario para consultar y guardar un trimestre.
    </div>
    <?php else:
        while ($p = $periodos->fetch_assoc()):
            $anio  = (int)$p['anio'];
            $trim  = (int)$p['trimestre'];
            $fechas = fechasTrimestre($anio, $trim);
            $nombre = nombreTrimestre($trim);
            $total_ent = (int)$p['total_entradas'];
            $total_sal = (int)$p['total_salidas'];
            $total_ini = (int)$p['total_inicial'];
            $total_fin = (int)$p['total_final'];
            $concede   = (int)$p['total_concede'];
    ?>
    <div class="card card-trim mb-3">
        <div class="card-body p-3">
            <div class="trim-header d-flex align-items-center justify-content-between">
                <div>
                    <span class="badge badge-trim bg-primary me-2">T<?= $trim ?> – <?= $nombre ?> <?= $anio ?></span>
                    <span class="text-muted" style="font-size:11px;">
                        <?= date('d/m/Y', strtotime($fechas['fi'])) ?> al <?= date('d/m/Y', strtotime($fechas['ff'])) ?>
                    </span>
                </div>
                <div class="d-flex gap-2">
                    <!-- Abrir en formulario -->
                    <a href="Formulario_Movimientos_Tutelas.php?fecha_inicio=<?= $fechas['fi'] ?>&fecha_fin=<?= $fechas['ff'] ?>&cargar=1"
                       class="btn-abrir">
                        <i class="bi bi-folder2-open me-1"></i> Abrir y editar
                    </a>
                    <!-- Exportar Excel -->
                    <a href="exportTutelas_Excel.php?fecha_inicio=<?= $fechas['fi'] ?>&fecha_fin=<?= $fechas['ff'] ?>&modo=formulario"
                       class="btn btn-success btn-sm" title="Exportar Excel">
                        <i class="bi bi-file-earmark-excel"></i> Excel
                    </a>
                </div>
            </div>

            <!-- ESTADÍSTICAS DEL TRIMESTRE -->
            <div class="row g-2 mt-1 text-center">
                <div class="col-6 col-md-2">
                    <div class="stat-num"><?= $total_ini ?></div>
                    <div class="stat-lbl">11.2 Inicial</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="stat-num text-success"><?= $total_ent ?></div>
                    <div class="stat-lbl">11.3 Entradas</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="stat-num text-danger"><?= $total_sal ?></div>
                    <div class="stat-lbl">11.4 Salidas</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="stat-num" style="color:#1e8449;"><?= $concede ?></div>
                    <div class="stat-lbl">Concedidas</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="stat-num" style="color:#5b4000;"><?= $total_fin ?></div>
                    <div class="stat-lbl">11.5 Final</div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="stat-num text-secondary"><?= (int)$p['categorias_guardadas'] ?></div>
                    <div class="stat-lbl">Categorías</div>
                </div>
            </div>

            <!-- DETALLE POR CATEGORÍA -->
            <?php
            $det = $conexion->prepare("
                SELECT categoria, inventario_inicial, reparto, reingreso,
                       competencia_entrada, impedimento_entrada, otras_entradas,
                       concede, niega, improcedente, falta_competencia,
                       salida_impedimentos, hecho_superado, rechaza,
                       rechaza_conocimiento_previo, retiro_voluntario, otras_salidas,
                       inventario_final, derechos_tutelados
                FROM reportes_trimestrales_tutelas
                WHERE anio = ? AND trimestre = ?
                ORDER BY categoria ASC
            ");
            $det->bind_param('ii', $anio, $trim);
            $det->execute();
            $filas = $det->get_result();

            $labels = [
                'salud'=>'SALUD','seguridad_social'=>'SEG. SOCIAL','vida'=>'VIDA',
                'minimo_vital'=>'MÍN. VITAL','igualdad'=>'IGUALDAD','educacion'=>'EDUCACIÓN',
                'debido_proceso'=>'DEBIDO PROCESO','derecho_peticion'=>'DER. PETICIÓN',
                'derecho_a_la_informacion_publica'=>'INFO. PÚBLICA',
                'informacion_publica'=>'INFO. PÚBLICA',
                'contra_providencias_judiciales'=>'PROV. JUDICIALES',
                'providencias_judiciales'=>'PROV. JUDICIALES',
                'medio_ambiente'=>'MEDIO AMBIENTE','otros'=>'OTROS',
            ];

            $tiene_datos = false;
            $html_filas = '';
            while ($fila = $filas->fetch_assoc()) {
                $ent = $fila['reparto']+$fila['reingreso']+$fila['competencia_entrada']+$fila['impedimento_entrada']+$fila['otras_entradas'];
                $sal = $fila['concede']+$fila['niega']+$fila['improcedente']+$fila['falta_competencia']+
                       $fila['salida_impedimentos']+$fila['hecho_superado']+$fila['rechaza']+
                       $fila['rechaza_conocimiento_previo']+$fila['retiro_voluntario']+$fila['otras_salidas'];
                if ($fila['inventario_inicial']+$ent+$sal === 0) continue;
                $tiene_datos = true;
                $lbl = $labels[$fila['categoria']] ?? strtoupper($fila['categoria']);
                $html_filas .= "<tr>
                    <td style='text-align:left;font-weight:600;padding-left:6px;'>{$lbl}</td>
                    <td style='background:#eaf4fb;'>{$fila['inventario_inicial']}</td>
                    <td style='background:#eafaf1;'>{$fila['reparto']}</td>
                    <td style='background:#eafaf1;'>{$fila['reingreso']}</td>
                    <td style='background:#eafaf1;'>{$fila['competencia_entrada']}</td>
                    <td style='background:#eafaf1;'>{$fila['otras_entradas']}</td>
                    <td style='background:#fef9e7;font-weight:bold;color:#1e8449;'>{$fila['concede']}</td>
                    <td style='background:#fef9e7;'>{$fila['niega']}</td>
                    <td style='background:#fef9e7;'>{$fila['improcedente']}</td>
                    <td style='background:#fef9e7;'>{$fila['hecho_superado']}</td>
                    <td style='background:#fef9e7;'>{$fila['rechaza']}</td>
                    <td style='background:#fef9e7;'>{$fila['retiro_voluntario']}</td>
                    <td style='background:#fef9e7;'>{$fila['otras_salidas']}</td>
                    <td style='background:#d6eaf8;font-weight:bold;'>{$fila['inventario_final']}</td>
                    <td style='background:#f4ecf7;'>{$fila['derechos_tutelados']}</td>
                </tr>";
            }
            $det->close();
            ?>

            <?php if ($tiene_datos): ?>
            <div class="mt-2" style="overflow-x:auto;">
                <table class="table table-sm table-bordered mb-0 text-center align-middle" style="font-size:10px;">
                    <thead>
                        <tr>
                            <th style="background:#003366;color:white;text-align:left;padding-left:6px;">Derecho</th>
                            <th style="background:#1a5276;color:white;">INICIAL</th>
                            <th style="background:#1a6b3a;color:white;">REP</th>
                            <th style="background:#1a6b3a;color:white;">REING</th>
                            <th style="background:#1a6b3a;color:white;">COMP</th>
                            <th style="background:#1a6b3a;color:white;">OTR</th>
                            <th style="background:#7b1010;color:white;">CON</th>
                            <th style="background:#7b1010;color:white;">NIE</th>
                            <th style="background:#7b1010;color:white;">IMPRO</th>
                            <th style="background:#7b1010;color:white;">H.S.</th>
                            <th style="background:#7b1010;color:white;">REC</th>
                            <th style="background:#7b1010;color:white;">RET</th>
                            <th style="background:#7b1010;color:white;">O.S.</th>
                            <th style="background:#5b4000;color:white;">FINAL</th>
                            <th style="background:#4a235a;color:white;">TUT</th>
                        </tr>
                    </thead>
                    <tbody><?= $html_filas ?></tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-muted mt-2" style="font-size:11px;">
                <i class="bi bi-info-circle me-1"></i> Sin datos guardados en las categorías para este trimestre.
                <a href="Formulario_Movimientos_Tutelas.php?fecha_inicio=<?= $fechas['fi'] ?>&fecha_fin=<?= $fechas['ff'] ?>&cargar=1">
                    Abrir y consultar BD
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endwhile; endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
