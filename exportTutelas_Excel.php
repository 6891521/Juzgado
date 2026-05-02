<?php
/**
 * exportTutelas_Excel.php — versión FINAL
 * ENTRADAS → radicador | SALIDAS → tutelas
 */
ini_set('display_errors', 0);
include 'conexion.php';

$fi_raw = trim($_GET['fecha_inicio'] ?? '');
$ff_raw = trim($_GET['fecha_fin']    ?? '');
$modo   = $_GET['modo'] ?? 'auto';

function toMysql($f) {
    $f = preg_replace('/[^0-9]/','',$f);
    if (strlen($f)===8) {
        $d=substr($f,0,2);$m=substr($f,2,2);$a=substr($f,4,4);
        if (checkdate((int)$m,(int)$d,(int)$a)) return "$a-$m-$d";
    }
    return '';
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fi_raw)) {
    $fi=$fi_raw; $ff=$ff_raw;
    $fi_d=date('d/m/Y',strtotime($fi)); $ff_d=date('d/m/Y',strtotime($ff));
    if ($modo==='auto') $modo='formulario';
} else {
    $fi=toMysql($fi_raw); $ff=toMysql($ff_raw);
    $fi_d=$fi_raw; $ff_d=$ff_raw;
    if ($modo==='auto') $modo='lista';
}

if (!$fi || !$ff) {
    echo '<div style="font-family:Arial;padding:20px;color:#c0392b;">
    ⚠️ Debe proporcionar un rango de fechas válido.<br>
    <a href="javascript:history.back()">← Volver</a></div>';
    exit;
}

// ── Funciones de mapeo ────────────────────────────────────
function slugTipo($t) {
    $t = strtoupper(trim($t ?? ''));
    if (str_contains($t,'SEGURIDAD SOCIAL'))                               return 'seguridad_social';
    if (str_contains($t,'DERECHO PETICION')||str_contains($t,'PETICIÓN'))  return 'derecho_peticion';
    if (str_contains($t,'DEBIDO PROCESO'))                                 return 'debido_proceso';
    if (str_contains($t,'MINIMO VITAL')||str_contains($t,'MÍNIMO'))        return 'minimo_vital';
    if (str_contains($t,'MEDIO AMBIENTE'))                                 return 'medio_ambiente';
    if (str_contains($t,'INFORMACI'))                                      return 'informacion_publica';
    if (str_contains($t,'PROVIDENCIA')||str_contains($t,'HABEAS CORPUS'))  return 'providencias_judiciales';
    if (str_contains($t,'EDUCACION')||str_contains($t,'EDUCACIÓN'))        return 'educacion';
    if (str_contains($t,'IGUALDAD'))                                       return 'igualdad';
    if (str_contains($t,'SALUD'))                                          return 'salud';
    if (str_contains($t,'VIDA'))                                           return 'vida';
    return 'otros';
}
function slugEnt($e) {
    $e=strtoupper(trim($e??''));
    if (str_contains($e,'REINGRESO'))   return 'rei';
    if (str_contains($e,'COMPETENCIA')) return 'ec';
    if (str_contains($e,'IMPEDIMENTO')) return 'ei';
    if (str_contains($e,'REPARTO'))     return 'rep';
    return 'eo';
}
function slugDec($d) {
    $d=strtoupper(trim($d??''));
    if (empty($d)) return null;
    if (str_contains($d,'CONCEDE'))                                          return 'sc';
    if (str_contains($d,'NIEGA'))                                            return 'sn';
    if (str_contains($d,'IMPROCEDENTE'))                                     return 'si';
    if (str_contains($d,'FALTA COMPETENCIA')||str_contains($d,'FALTA DE C')) return 'sf';
    if (str_contains($d,'SALIDA IMPEDIMENTO')||
        ($d!=='HECHO SUPERADO' && str_contains($d,'IMPEDIMENTO')))           return 'sm';
    if (str_contains($d,'HECHO SUPERADO'))                                   return 'sh';
    if (str_contains($d,'CONOCIMIENTO'))                                     return 'sp';
    if (str_contains($d,'RECHAZA'))                                          return 'sr';
    if (str_contains($d,'RETIRO'))                                           return 'sv';
    if (str_contains($d,'ACUMUL'))                                           return 'sa';
    return 'so';
}

// ═══════════════════════════════════════════════════════════
//  MODO FORMULARIO
// ═══════════════════════════════════════════════════════════
if ($modo === 'formulario') {

    $cats=['salud'=>'SALUD','seguridad_social'=>'SEGURIDAD SOCIAL','vida'=>'VIDA',
           'minimo_vital'=>'MÍNIMO VITAL','igualdad'=>'IGUALDAD','educacion'=>'EDUCACIÓN',
           'debido_proceso'=>'DEBIDO PROCESO','derecho_peticion'=>'DERECHO DE PETICIÓN',
           'informacion_publica'=>'INFO. PÚBLICA','providencias_judiciales'=>'PROV. JUDICIALES',
           'medio_ambiente'=>'MEDIO AMBIENTE','otros'=>'OTROS'];

    $datos=[];
    foreach(array_keys($cats) as $s)
        $datos[$s]=['ini'=>0,'rep'=>0,'rei'=>0,'ec'=>0,'ei'=>0,'eo'=>0,
                    'sc'=>0,'sn'=>0,'si'=>0,'sf'=>0,'sm'=>0,'sh'=>0,
                    'sr'=>0,'sp'=>0,'sv'=>0,'so'=>0,'sa'=>0,'fin'=>0,'tut'=>0];

    // 11.2 Inicial — radicador admitidos antes del periodo sin decisión
    $stmt=$conexion->prepare("
        SELECT r.tipo_proceso, COUNT(*) AS t
        FROM radicador r
        WHERE r.demanda IN ('TUTELA','TUTELA REINGRESO')
          AND r.fecha_admision < ?
          AND NOT EXISTS (
              SELECT 1 FROM tutelas t2
              WHERE t2.nro_proceso = r.nro_proceso
                AND t2.fecha_decision BETWEEN '1900-01-01' AND ?
                AND t2.decision IS NOT NULL AND t2.decision != ''
          )
        GROUP BY r.tipo_proceso");
    $stmt->bind_param('ss',$fi,$ff); $stmt->execute();
    $res=$stmt->get_result();
    while($f=$res->fetch_assoc()) $datos[slugTipo($f['tipo_proceso'])]['ini']+=(int)$f['t'];
    $stmt->close();

    // 11.3 Entradas — radicador dentro del periodo
    $stmt=$conexion->prepare("
        SELECT r.tipo_proceso, r.entrada, COUNT(*) AS t
        FROM radicador r
        WHERE r.demanda IN ('TUTELA','TUTELA REINGRESO')
          AND r.fecha_admision BETWEEN ? AND ?
        GROUP BY r.tipo_proceso, r.entrada");
    $stmt->bind_param('ss',$fi,$ff); $stmt->execute();
    $res=$stmt->get_result();
    while($f=$res->fetch_assoc()) {
        $s=slugTipo($f['tipo_proceso']); $c=slugEnt($f['entrada']);
        $datos[$s][$c]+=(int)$f['t'];
    }
    $stmt->close();

    // 11.4 Salidas — tutelas con fecha_decision dentro del periodo
    $stmt=$conexion->prepare("
        SELECT t.tipo_proceso, t.decision, COUNT(*) AS t
        FROM tutelas t
        WHERE t.fecha_decision BETWEEN ? AND ?
          AND t.decision IS NOT NULL AND t.decision != ''
        GROUP BY t.tipo_proceso, t.decision");
    $stmt->bind_param('ss',$fi,$ff); $stmt->execute();
    $res=$stmt->get_result();
    while($f=$res->fetch_assoc()) {
        $s=slugTipo($f['tipo_proceso']); $c=slugDec($f['decision']);
        if($c) { $datos[$s][$c]+=(int)$f['t']; if($c==='sc') $datos[$s]['tut']+=(int)$f['t']; }
    }
    $stmt->close();

    // 11.5 Final
    foreach($datos as $s=>&$d) {
        $ent=$d['rep']+$d['rei']+$d['ec']+$d['ei']+$d['eo'];
        $sal=$d['sc']+$d['sn']+$d['si']+$d['sf']+$d['sm']+$d['sh']+$d['sr']+$d['sp']+$d['sv']+$d['so'];
        $d['fin']=max(0,$d['ini']+$ent-$sal);
    }

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="Formulario_Tutelas_SIERJU_'.str_replace('-','',substr($fi,0,7)).'.xls"');
    header('Cache-Control: max-age=0');
    echo "\xEF\xBB\xBF";
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head><meta charset="UTF-8"><style>
body{font-family:Arial;font-size:9pt;}
.tit{font-size:12pt;font-weight:bold;color:#003366;text-align:center;}
.sub{font-size:9pt;color:#555;text-align:center;}
.h0{background:#003366;color:white;font-weight:bold;text-align:center;border:1px solid #000;padding:4px;white-space:nowrap;}
.h1{background:#1a5276;color:white;font-weight:bold;text-align:center;border:1px solid #000;padding:4px;}
.h2{background:#1a6b3a;color:white;font-weight:bold;text-align:center;border:1px solid #000;padding:4px;white-space:nowrap;}
.h3{background:#7b1010;color:white;font-weight:bold;text-align:center;border:1px solid #000;padding:4px;white-space:nowrap;}
.h4{background:#6b1010;color:white;font-weight:bold;text-align:center;border:1px solid #000;padding:4px;}
.h5{background:#5b4000;color:white;font-weight:bold;text-align:center;border:1px solid #000;padding:4px;}
.h6{background:#4a235a;color:white;font-weight:bold;text-align:center;border:1px solid #000;padding:4px;}
.cat{background:#f0f4fa;font-weight:bold;text-align:left;border:1px solid #999;padding:3px 6px;white-space:nowrap;}
.ni{text-align:center;border:1px solid #ccc;background:#eaf4fb;}
.ne{text-align:center;border:1px solid #ccc;background:#eafaf1;}
.ns{text-align:center;border:1px solid #ccc;background:#fef9e7;}
.na{text-align:center;border:1px solid #ccc;background:#f9ecf9;}
.nf{text-align:center;border:1px solid #ccc;background:#d6eaf8;font-weight:bold;color:#1a3a5c;}
.nt{text-align:center;border:1px solid #ccc;background:#f4ecf7;}
.tot{background:#FFF2CC;font-weight:bold;text-align:center;border:1px solid #999;}
.nota{font-size:8pt;color:#555;}
</style></head><body>
<table border="0" cellpadding="3" cellspacing="0" style="width:100%;">
<tr><td colspan="21" class="tit">CONSEJO SUPERIOR DE LA JUDICATURA</td></tr>
<tr><td colspan="21" class="tit" style="font-size:10pt;">SECCIÓN 11: MOVIMIENTO DE TUTELAS — SIERJU</td></tr>
<tr><td colspan="21" class="sub">Período: <b><?=$fi_d?></b> al <b><?=$ff_d?></b> &nbsp;|&nbsp; Generado: <b><?=date('d/m/Y H:i')?></b></td></tr>
<tr><td colspan="21" class="sub" style="color:#1a6b3a;">Entradas: tabla radicador &nbsp;|&nbsp; Salidas: tabla tutelas</td></tr>
<tr><td colspan="21"></td></tr>
<tr>
    <td class="h0" rowspan="2" style="min-width:150px;">11.1 DERECHOS<br>FUNDAMENTALES</td>
    <td class="h1" rowspan="2">11.2<br>INICIAL</td>
    <td class="h2" colspan="5">11.3 ENTRADAS (radicador)</td>
    <td class="h3" colspan="10">11.4 SALIDAS (tutelas)</td>
    <td class="h4" rowspan="2">ACU</td>
    <td class="h5" rowspan="2">11.5<br>FINAL</td>
    <td class="h6" rowspan="2">11.6<br>TUT.</td>
</tr>
<tr>
    <td class="h2">REPARTO<br>(11.3.1)</td><td class="h2">REING.<br>(11.3.2)</td>
    <td class="h2">COMP.<br>(11.3.3)</td><td class="h2">IMP.<br>(11.3.4)</td>
    <td class="h2">OTR.<br>(11.3.5)</td>
    <td class="h3">CON<br>(11.4.1)</td><td class="h3">NIE<br>(11.4.2)</td>
    <td class="h3">IMPRO<br>(11.4.3)</td><td class="h3">F.C.<br>(11.4.4)</td>
    <td class="h3">S.I.<br>(11.4.5)</td><td class="h3">H.S.<br>(11.4.6)</td>
    <td class="h3">REC<br>(11.4.7)</td><td class="h3">R.C.P<br>(11.4.8)</td>
    <td class="h3">RET<br>(11.4.9)</td><td class="h3">O.S.<br>(11.4.10)</td>
</tr>
<?php
$tot=array_fill_keys(['ini','rep','rei','ec','ei','eo','sc','sn','si','sf','sm','sh','sr','sp','sv','so','sa','fin','tut'],0);
$n=fn($v)=>$v?$v:'';
foreach($cats as $slug=>$label):
    $d=$datos[$slug];
    foreach(array_keys($tot) as $k) $tot[$k]+=$d[$k];
?>
<tr>
    <td class="cat"><?=htmlspecialchars($label)?></td>
    <td class="ni"><?=$n($d['ini'])?></td>
    <td class="ne"><?=$n($d['rep'])?></td><td class="ne"><?=$n($d['rei'])?></td>
    <td class="ne"><?=$n($d['ec'])?></td><td class="ne"><?=$n($d['ei'])?></td>
    <td class="ne"><?=$n($d['eo'])?></td>
    <td class="ns"><?=$n($d['sc'])?></td><td class="ns"><?=$n($d['sn'])?></td>
    <td class="ns"><?=$n($d['si'])?></td><td class="ns"><?=$n($d['sf'])?></td>
    <td class="ns"><?=$n($d['sm'])?></td><td class="ns"><?=$n($d['sh'])?></td>
    <td class="ns"><?=$n($d['sr'])?></td><td class="ns"><?=$n($d['sp'])?></td>
    <td class="ns"><?=$n($d['sv'])?></td><td class="ns"><?=$n($d['so'])?></td>
    <td class="na"><?=$n($d['sa'])?></td>
    <td class="nf"><?=$n($d['fin'])?></td>
    <td class="nt"><?=$n($d['tut'])?></td>
</tr>
<?php endforeach;?>
<tr>
    <td class="tot">TOTALES</td>
    <?php foreach(['ini','rep','rei','ec','ei','eo','sc','sn','si','sf','sm','sh','sr','sp','sv','so','sa','fin','tut'] as $k):?>
    <td class="tot"><?=$tot[$k]?></td>
    <?php endforeach;?>
</tr>
<tr><td colspan="21"></td></tr>
<tr><td colspan="21" class="nota">
    📌 FINAL = Inicial + Entradas − Salidas &nbsp;|&nbsp;
    📌 INICIAL = pendientes del trimestre anterior (radicador sin decisión) &nbsp;|&nbsp;
    📌 OTR.(11.3.5) y O.S.(11.4.10) son no efectivas &nbsp;|&nbsp;
    📌 11.6 TUT. debe coincidir con CONCEDE
</td></tr>
</table></body></html>
<?php
    exit;
}

// ═══════════════════════════════════════════════════════════
//  MODO LISTA — registros individuales (radicador + tutelas)
// ═══════════════════════════════════════════════════════════
$busqueda = trim($_GET['buscar']     ?? '');
$estado_f = $_GET['estado']          ?? '';
$tipo_f   = $_GET['tipo_movimiento'] ?? '';

$where='WHERE r.demanda IN (\'TUTELA\',\'TUTELA REINGRESO\') AND r.fecha_admision BETWEEN ? AND ?';
$params=[$fi,$ff]; $tipos='ss';

if (!empty($busqueda)) {
    $like="%$busqueda%";
    $where.=" AND (r.nro_proceso LIKE ? OR r.demandante LIKE ? OR r.demandado LIKE ?)";
    $params[]=$like;$params[]=$like;$params[]=$like;$tipos.='sss';
}
if (!empty($estado_f)) { $where.=" AND r.estado=?"; $params[]=$estado_f; $tipos.='s'; }
if (!empty($tipo_f))   { $where.=" AND r.entrada LIKE ?"; $params[]="%$tipo_f%"; $tipos.='s'; }

$sql="SELECT r.nro_proceso, r.fecha_admision, r.demanda, r.tipo_proceso,
             r.demandante, r.demandado, r.entrada, r.instancia, r.estado,
             r.sustanciador,
             t.fecha_decision, t.decision, t.elaboro, t.Estado AS estado_tutela
      FROM radicador r
      LEFT JOIN tutelas t ON t.nro_proceso = r.nro_proceso
      $where
      ORDER BY r.fecha_admision ASC, r.nro_proceso ASC";

$stmt=$conexion->prepare($sql);
if (!empty($params)) $stmt->bind_param($tipos,...$params);
$stmt->execute();
$registros=$stmt->get_result();

// Columna SIERJU
function colSierju($dec,$ent) {
    $d=strtoupper(trim($dec??'')); $e=strtoupper(trim($ent??''));
    if (str_contains($d,'CONCEDE'))       return ['CON (11.4.1)',   '#d5f5e3'];
    if (str_contains($d,'NIEGA'))         return ['NIE (11.4.2)',   '#fadbd8'];
    if (str_contains($d,'IMPROCEDENTE'))  return ['IMPRO (11.4.3)', '#f9ebf9'];
    if (str_contains($d,'FALTA'))         return ['F.C. (11.4.4)',  '#d6eaf8'];
    if (str_contains($d,'HECHO'))         return ['H.S. (11.4.6)',  '#d5f5e3'];
    if (str_contains($d,'IMPEDIMENTO'))   return ['S.I. (11.4.5)',  '#fdebd0'];
    if (str_contains($d,'RECHAZA'))       return ['REC (11.4.7)',   '#fdebd0'];
    if (str_contains($d,'RETIRO'))        return ['RET (11.4.9)',   '#eaecee'];
    if (str_contains($e,'REINGRESO'))     return ['REING. (11.3.2)','#eafaf1'];
    if (str_contains($e,'COMPETENCIA'))   return ['COMP. (11.3.3)', '#eafaf1'];
    if (str_contains($e,'REPARTO'))       return ['REPARTO (11.3.1)','#eafaf1'];
    return ['OTR. (11.3.5)', '#f9f9e0'];
}

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="Tutelas_Lista_'.date('Ymd').'.xls"');
header('Cache-Control: max-age=0');
echo "\xEF\xBB\xBF";
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head><meta charset="UTF-8"><style>
body{font-family:Arial;font-size:9pt;}
.tit{font-size:12pt;font-weight:bold;color:#003366;text-align:center;}
th{background:#1a4e7a;color:white;font-weight:bold;text-align:center;border:1px solid #000;padding:4px;white-space:nowrap;}
td{border:1px solid #ccc;font-size:9pt;padding:3px 5px;vertical-align:top;}
</style></head><body>
<table border="0" cellpadding="3" cellspacing="0">
<tr><td colspan="14" class="tit">REGISTROS DE TUTELAS — JUZGADO CIVIL DEL CIRCUITO</td></tr>
<tr><td colspan="14" style="text-align:center;color:#555;font-size:9pt;">
    Período admisión: <b><?=$fi_d?></b> al <b><?=$ff_d?></b>
    &nbsp;|&nbsp; Generado: <b><?=date('d/m/Y H:i')?></b>
    &nbsp;|&nbsp; Total: <b><?=$registros->num_rows?></b>
</td></tr>
<tr><td colspan="14"></td></tr>
<tr>
    <th>#</th><th>N° Proceso</th><th>Derecho (Tipo Proceso)</th>
    <th>Demandante</th><th>Demandado</th>
    <th>F. Admisión</th><th>Tipo Entrada</th>
    <th>F. Decisión</th><th>Decisión</th>
    <th>Columna SIERJU</th>
    <th>Instancia</th><th>Estado</th><th>Sustanciador</th><th>Elaboró</th>
</tr>
<?php
$n=1;
while($f=$registros->fetch_assoc()):
    [$col_txt,$col_bg]=colSierju($f['decision']??'',$f['entrada']??'');
    $alt=($n%2===0)?'background:#f5f5f5;':'';
?>
<tr style="<?=$alt?>">
    <td style="text-align:center;"><?=$n?></td>
    <td><b><?=htmlspecialchars($f['nro_proceso']??'')?></b></td>
    <td><?=htmlspecialchars($f['tipo_proceso']??'')?></td>
    <td><?=htmlspecialchars($f['demandante']??'')?></td>
    <td><?=htmlspecialchars($f['demandado']??'')?></td>
    <td style="text-align:center;"><?=$f['fecha_admision']?date('d/m/Y',strtotime($f['fecha_admision'])):''?></td>
    <td><?=htmlspecialchars($f['entrada']??'')?></td>
    <td style="text-align:center;"><?=$f['fecha_decision']?date('d/m/Y',strtotime($f['fecha_decision'])):''?></td>
    <td><b><?=htmlspecialchars($f['decision']??'')?></b></td>
    <td style="background:<?=$col_bg?>;font-weight:bold;text-align:center;"><?=$col_txt?></td>
    <td><?=htmlspecialchars($f['instancia']??'')?></td>
    <td style="text-align:center;"><?=htmlspecialchars($f['estado']??'')?></td>
    <td><?=htmlspecialchars($f['sustanciador']??'')?></td>
    <td><?=htmlspecialchars($f['elaboro']??'')?></td>
</tr>
<?php $n++; endwhile; $stmt->close();?>
</table></body></html>
<?php
