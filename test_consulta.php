<?php
$nro_proceso = "2025-00613-01-01"; // Aquí tu número de proceso real
$origen = "impugnaciones";

$url = "http://localhost/juzgado/buscar_impugnaciones.php?nro_proceso=$nro_proceso&origen=$origen";
echo file_get_contents($url);
?>