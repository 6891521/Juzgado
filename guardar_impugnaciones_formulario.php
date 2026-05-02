<?php
/**
 * guardar_impugnaciones_formulario.php
 * Guarda/actualiza el formulario trimestral de impugnaciones
 * en la tabla reportes_trimestrales_impugnaciones
 */
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');
include 'conexion.php';

// Crear tabla si no existe
$conexion->query("CREATE TABLE IF NOT EXISTS reportes_trimestrales_impugnaciones (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    anio                  INT          NOT NULL,
    trimestre             INT          NOT NULL,
    fecha_inicio          DATE         NOT NULL,
    fecha_fin             DATE         NOT NULL,
    categoria             VARCHAR(80)  NOT NULL,
    inventario_inicial    INT DEFAULT 0,
    ingreso_reparto       INT DEFAULT 0,
    ingreso_conocimiento  INT DEFAULT 0,
    entrada_impedimentos  INT DEFAULT 0,
    otras_entradas        INT DEFAULT 0,
    confirma              INT DEFAULT 0,
    revoca                INT DEFAULT 0,
    modifica              INT DEFAULT 0,
    rechaza_extemporanea  INT DEFAULT 0,
    decreta_nulidad       INT DEFAULT 0,
    salida_impedimentos   INT DEFAULT 0,
    rechaza_conocimiento  INT DEFAULT 0,
    desistimiento         INT DEFAULT 0,
    otras_salidas         INT DEFAULT 0,
    inventario_final      INT DEFAULT 0,
    estado                VARCHAR(20) DEFAULT 'BORRADOR',
    guardado_en           TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_imp_trim (anio, trimestre, categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$body = json_decode(file_get_contents('php://input'), true);
if (!$body) { echo json_encode(['ok'=>false,'msg'=>'Payload vacío']); exit; }

$fi   = $body['fecha_inicio'] ?? '';
$ff   = $body['fecha_fin']    ?? '';
$cats = $body['categorias']   ?? [];

if (!$fi || !$ff || !$cats) {
    echo json_encode(['ok'=>false,'msg'=>'Faltan datos']); exit;
}

$anio     = (int)date('Y', strtotime($fi));
$trimestre= (int)ceil((int)date('m', strtotime($fi)) / 3);

$sql = "INSERT INTO reportes_trimestrales_impugnaciones
        (anio, trimestre, fecha_inicio, fecha_fin, categoria,
         inventario_inicial, ingreso_reparto, ingreso_conocimiento, entrada_impedimentos, otras_entradas,
         confirma, revoca, modifica, rechaza_extemporanea, decreta_nulidad,
         salida_impedimentos, rechaza_conocimiento, desistimiento, otras_salidas,
         inventario_final, estado)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'BORRADOR')
        ON DUPLICATE KEY UPDATE
         fecha_inicio=VALUES(fecha_inicio), fecha_fin=VALUES(fecha_fin),
         inventario_inicial=VALUES(inventario_inicial),
         ingreso_reparto=VALUES(ingreso_reparto),
         ingreso_conocimiento=VALUES(ingreso_conocimiento),
         entrada_impedimentos=VALUES(entrada_impedimentos),
         otras_entradas=VALUES(otras_entradas),
         confirma=VALUES(confirma), revoca=VALUES(revoca),
         modifica=VALUES(modifica), rechaza_extemporanea=VALUES(rechaza_extemporanea),
         decreta_nulidad=VALUES(decreta_nulidad),
         salida_impedimentos=VALUES(salida_impedimentos),
         rechaza_conocimiento=VALUES(rechaza_conocimiento),
         desistimiento=VALUES(desistimiento), otras_salidas=VALUES(otras_salidas),
         inventario_final=VALUES(inventario_final),
         guardado_en=CURRENT_TIMESTAMP";

$stmt = $conexion->prepare($sql);
$ok = 0;
foreach ($cats as $slug => $d) {
    $stmt->bind_param('iiissiiiiiiiiiiiiii',
        $anio, $trimestre, $fi, $ff, $slug,
        $d['ini'], $d['rep'], $d['ec'],  $d['ei'],  $d['eo'],
        $d['sc'],  $d['sv'], $d['sm'],   $d['se'],  $d['sn'],
        $d['ssp'], $d['srcp'],$d['sd'],  $d['so'],  $d['fin']
    );
    if ($stmt->execute()) $ok++;
}
$stmt->close();

echo json_encode([
    'ok'  => $ok > 0,
    'msg' => $ok > 0
        ? "Formulario T{$trimestre}-{$anio} guardado ($ok categorías)."
        : 'No se guardó ningún registro. Revise la conexión.'
]);
