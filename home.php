<?php
/**
 * home.php — JAC Barrio Buenavista
 * Página principal del sistema PIGC
 * Muestra estadísticas reales y módulos según rol
 */
require_once "include/auth.php";
requiereLogin();

// ── Estadísticas desde BD ──────────────────────────
$stats = [
    'afiliados'        => 0,
    'miembros_jac'     => 0,
    'pqrsd_pendientes' => 0,
    'movimientos_mes'  => 0,
    'ingresos_mes'     => 0,
    'egresos_mes'      => 0,
    'saldo'            => 0,
    'cert_pendientes'  => 0,
];

try {
    $pdo = getDB();

    $stats['afiliados'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM afiliados WHERE estado='ACTIVO'"
    )->fetchColumn();

    $stats['miembros_jac'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM miembros_jac"
    )->fetchColumn();

    try {
        $stats['pqrsd_pendientes'] = (int)$pdo->query(
            "SELECT COUNT(*) FROM pqrsd WHERE estado='pendiente'"
        )->fetchColumn();
    } catch (Exception $e) { }

    if (puedeVerFinanzas()) {
        $stats['ingresos_mes'] = (float)$pdo->query(
            "SELECT COALESCE(SUM(monto),0) FROM detalle_movimientos
             WHERE tipo='ingreso' AND MONTH(fecha)=MONTH(CURDATE()) AND YEAR(fecha)=YEAR(CURDATE())"
        )->fetchColumn();

        $stats['egresos_mes'] = (float)$pdo->query(
            "SELECT COALESCE(SUM(monto),0) FROM detalle_movimientos
             WHERE tipo='egreso' AND MONTH(fecha)=MONTH(CURDATE()) AND YEAR(fecha)=YEAR(CURDATE())"
        )->fetchColumn();

        $stats['saldo'] = (float)$pdo->query(
            "SELECT COALESCE(SUM(CASE WHEN tipo='ingreso' THEN monto ELSE -monto END),0)
             FROM detalle_movimientos"
        )->fetchColumn();

        $stats['movimientos_mes'] = (int)$pdo->query(
            "SELECT COUNT(*) FROM detalle_movimientos
             WHERE MONTH(fecha)=MONTH(CURDATE()) AND YEAR(fecha)=YEAR(CURDATE())"
        )->fetchColumn();
    }

    try {
        $stats['cert_pendientes'] = (int)$pdo->query(
            "SELECT COUNT(*) FROM solicitudes_certificacion WHERE estado='pendiente'"
        )->fetchColumn();
    } catch (Exception $e) { }

} catch (Exception $e) { }

// Actividad reciente
$actividad = [];
try {
    $pdo = getDB();
    $stmt = $pdo->query(
        "SELECT nombre_usuario, rol, 'Ingresó al sistema' AS accion,
                NOW() AS fecha
         FROM usuarios WHERE estado_cuenta='activo'
         ORDER BY id DESC LIMIT 5"
    );
    $actividad = $stmt->fetchAll();
} catch (Exception $e) { }

$hora     = (int)date('H');
$saludo   = $hora < 12 ? 'Buenos días' : ($hora < 18 ? 'Buenas tardes' : 'Buenas noches');
$mesLabel = ['Enero','Febrero','Marzo','Abril','Mayo','Junio',
             'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'][(int)date('m')-1];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inicio — <?php echo nombreJac(); ?> · PIGC</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    /* ── VARIABLES ── */
    :root {
      --verde:     #16653a;
      --verde2:    #1e8049;
      --verde-lt:  #3db870;
      --verde-bg:  #f0faf4;
      --oscuro:    #111827;
      --sidebar-w: 260px;
      --amarillo:  #d97706;
      --rojo:      #dc2626;
      --azul:      #1d4ed8;
      --morado:    #7c3aed;
      --gris:      #6b7280;
      --gris-lt:   #9ca3af;
      --borde:     #e5e7eb;
      --bg:        #f8fafc;
      --blanco:    #ffffff;
      --radio:     12px;
      --sombra:    0 1px 3px rgba(0,0,0,.06), 0 4px 16px rgba(0,0,0,.04);
      --sombra-md: 0 4px 24px rgba(0,0,0,.1);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
      background: var(--bg);
      color: #111827;
      overflow-x: hidden;
      font-size: 14px;
    }

    /* ════════════════════════════════
       SIDEBAR
    ════════════════════════════════ */
    .sidebar {
      position: fixed; top: 0; left: 0;
      width: var(--sidebar-w); height: 100vh;
      background: var(--oscuro);
      display: flex; flex-direction: column;
      z-index: 200;
      transition: transform .3s cubic-bezier(.4,0,.2,1);
      border-right: 1px solid rgba(255,255,255,.04);
    }

    /* Brand */
    .sidebar-brand {
      padding: 20px 18px 16px;
      border-bottom: 1px solid rgba(255,255,255,.06);
      flex-shrink: 0;
    }
    .sidebar-logo {
      display: flex; align-items: center; gap: 11px;
      text-decoration: none;
    }
    .sidebar-logo-icon {
      width: 36px; height: 36px;
      background: linear-gradient(135deg, var(--verde), var(--verde2));
      border-radius: 9px;
      display: flex; align-items: center; justify-content: center;
      font-size: .9rem; color: #fff; flex-shrink: 0;
      box-shadow: 0 4px 12px rgba(22,101,58,.4);
    }
    .sidebar-logo-title {
      font-size: .9rem; font-weight: 800; color: #fff;
      letter-spacing: -.01em; line-height: 1.1;
    }
    .sidebar-logo-sub { font-size: .62rem; color: var(--verde-lt); letter-spacing: .06em; margin-top: 2px; }

    /* User pill */
    .sidebar-user {
      margin: 12px 14px;
      background: rgba(255,255,255,.05);
      border: 1px solid rgba(255,255,255,.08);
      border-radius: 10px;
      padding: 10px 12px;
      display: flex; align-items: center; gap: 10px;
      flex-shrink: 0;
    }
    .user-avatar {
      width: 34px; height: 34px; border-radius: 50%;
      background: linear-gradient(135deg, var(--verde), var(--verde-lt));
      display: flex; align-items: center; justify-content: center;
      font-size: .82rem; font-weight: 800; color: #fff; flex-shrink: 0;
      letter-spacing: -.01em;
    }
    .user-name  { font-size: .8rem; color: #fff; font-weight: 600; line-height: 1.2; }
    .user-rol   {
      font-size: .62rem; color: var(--verde-lt);
      display: block; margin-top: 2px;
    }

    /* Nav */
    .sidebar-nav { flex: 1; overflow-y: auto; padding: 8px 0 12px; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.08) transparent; }
    .sidebar-nav::-webkit-scrollbar { width: 4px; }
    .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.08); border-radius: 4px; }

    .nav-group-label {
      font-size: .59rem; letter-spacing: .14em; text-transform: uppercase;
      color: rgba(255,255,255,.25); padding: 16px 18px 5px;
      font-weight: 700;
    }
    .nav-item-link {
      display: flex; align-items: center; gap: 10px;
      padding: 8px 14px 8px 18px;
      color: rgba(255,255,255,.5);
      text-decoration: none; font-size: .82rem; font-weight: 500;
      border-radius: 0;
      border-left: 2px solid transparent;
      margin: 1px 0;
      transition: all .15s;
      position: relative;
    }
    .nav-item-link .nav-icon {
      width: 30px; height: 30px;
      display: flex; align-items: center; justify-content: center;
      border-radius: 7px;
      font-size: .8rem;
      flex-shrink: 0;
      background: transparent;
      transition: background .15s;
    }
    .nav-item-link:hover {
      color: rgba(255,255,255,.85);
      background: rgba(255,255,255,.05);
      border-left-color: rgba(255,255,255,.2);
    }
    .nav-item-link:hover .nav-icon { background: rgba(255,255,255,.07); }
    .nav-item-link.active {
      color: #fff;
      background: rgba(61,184,112,.1);
      border-left-color: var(--verde-lt);
    }
    .nav-item-link.active .nav-icon { background: rgba(61,184,112,.15); color: var(--verde-lt); }
    .badge-nav {
      margin-left: auto;
      background: var(--rojo);
      color: #fff; border-radius: 50px;
      font-size: .6rem; padding: 1px 6px; font-weight: 700;
      min-width: 18px; text-align: center;
    }
    .badge-nav.verde { background: var(--verde); }
    .badge-nav.amarillo { background: var(--amarillo); }

    /* Logout */
    .sidebar-footer {
      padding: 12px 14px;
      border-top: 1px solid rgba(255,255,255,.06);
      flex-shrink: 0;
    }
    .btn-logout-sidebar {
      display: flex; align-items: center; gap: 10px;
      color: rgba(255,255,255,.4); font-size: .8rem;
      text-decoration: none; padding: 9px 12px; border-radius: 9px;
      transition: all .15s; width: 100%; font-weight: 500;
    }
    .btn-logout-sidebar:hover { background: rgba(220,38,38,.15); color: #f87171; }
    .btn-logout-sidebar .nav-icon { font-size: .8rem; }

    /* ════════════════════════════════
       MAIN LAYOUT
    ════════════════════════════════ */
    .main-wrap {
      margin-left: var(--sidebar-w);
      min-height: 100vh;
      display: flex; flex-direction: column;
    }

    /* ── TOPBAR ── */
    .topbar {
      background: var(--blanco);
      border-bottom: 1px solid var(--borde);
      padding: 0 28px;
      height: 58px;
      display: flex; align-items: center; justify-content: space-between;
      position: sticky; top: 0; z-index: 50;
    }
    .topbar-left { display: flex; align-items: center; gap: 14px; }
    .topbar-breadcrumb { display: flex; align-items: center; gap: 6px; font-size: .8rem; }
    .topbar-breadcrumb span { color: var(--gris); }
    .topbar-breadcrumb strong { color: #111827; font-weight: 700; }
    .topbar-right { display: flex; align-items: center; gap: 10px; }

    .tb-btn {
      display: flex; align-items: center; gap: 6px;
      padding: 6px 13px;
      border-radius: 8px; font-size: .78rem; font-weight: 600;
      border: 1.5px solid var(--borde);
      color: var(--gris); background: var(--blanco);
      text-decoration: none; transition: all .15s; cursor: pointer;
    }
    .tb-btn:hover { border-color: var(--verde); color: var(--verde); background: var(--verde-bg); }
    .tb-btn-primary {
      background: var(--verde); color: #fff; border-color: var(--verde);
    }
    .tb-btn-primary:hover { background: var(--verde2); color: #fff; border-color: var(--verde2); }

    .tb-date { font-size: .75rem; color: var(--gris); display: flex; align-items: center; gap: 5px; }

    /* ════════════════════════════════
       PAGE HEADER (reemplaza hero)
    ════════════════════════════════ */
    .page-header {
      background: var(--blanco);
      border-bottom: 1px solid var(--borde);
      padding: 22px 28px 20px;
      display: flex; align-items: center; justify-content: space-between;
    }
    .page-header-left {}
    .ph-saludo {
      font-size: .7rem; font-weight: 700; letter-spacing: .1em;
      text-transform: uppercase; color: var(--verde); margin-bottom: 4px;
    }
    .ph-title {
      font-size: 1.45rem; font-weight: 800; color: #111827;
      letter-spacing: -.02em; line-height: 1.1;
    }
    .ph-sub { font-size: .8rem; color: var(--gris); margin-top: 4px; }
    .ph-badges { display: flex; gap: 7px; margin-top: 12px; flex-wrap: wrap; }
    .ph-badge {
      display: inline-flex; align-items: center; gap: 5px;
      background: var(--verde-bg);
      border: 1px solid rgba(22,101,58,.15);
      border-radius: 50px; padding: 3px 11px;
      font-size: .7rem; color: var(--verde); font-weight: 600;
    }
    .ph-badge.red { background: #fef2f2; border-color: rgba(220,38,38,.2); color: var(--rojo); }
    .ph-badge.yellow { background: #fffbeb; border-color: rgba(217,119,6,.2); color: var(--amarillo); }

    /* ════════════════════════════════
       STATS GRID
    ════════════════════════════════ */
    .stats-row {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 16px;
      padding: 22px 28px 0;
    }
    @media(max-width:960px) { .stats-row { grid-template-columns: repeat(2,1fr); } }

    .stat-card {
      background: var(--blanco);
      border-radius: var(--radio);
      padding: 18px 18px;
      border: 1px solid var(--borde);
      box-shadow: var(--sombra);
      display: flex; align-items: center; gap: 14px;
      animation: fadeUp .35s ease both;
      transition: box-shadow .2s;
    }
    .stat-card:hover { box-shadow: var(--sombra-md); }
    .stat-card:nth-child(1) { animation-delay:.04s }
    .stat-card:nth-child(2) { animation-delay:.08s }
    .stat-card:nth-child(3) { animation-delay:.12s }
    .stat-card:nth-child(4) { animation-delay:.16s }

    @keyframes fadeUp {
      from { opacity:0; transform:translateY(10px); }
      to   { opacity:1; transform:translateY(0); }
    }

    .stat-icon {
      width: 44px; height: 44px; border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.05rem; flex-shrink: 0;
    }
    .stat-num   { font-size: 1.5rem; font-weight: 800; color: #111827; line-height: 1; letter-spacing: -.02em; }
    .stat-label { font-size: .7rem; color: var(--gris); margin-top: 3px; font-weight: 500; }
    .stat-trend {
      font-size: .65rem; margin-top: 5px;
      display: flex; align-items: center; gap: 4px; font-weight: 600;
    }

    /* ════════════════════════════════
       CONTENT AREA
    ════════════════════════════════ */
    .content-area { padding: 22px 28px; flex: 1; }

    /* Section header */
    .sec-header {
      display: flex; align-items: center; gap: 8px;
      font-size: .68rem; font-weight: 800; letter-spacing: .12em;
      text-transform: uppercase; color: var(--gris);
      margin-bottom: 14px;
    }
    .sec-header::after { content: ''; flex: 1; height: 1px; background: var(--borde); }

    /* ── FINANZAS STRIP ── */
    .fin-strip {
      background: var(--oscuro);
      border-radius: var(--radio);
      padding: 18px 22px;
      display: grid;
      grid-template-columns: repeat(3,1fr);
      gap: 16px;
      margin-bottom: 22px;
      border: 1px solid rgba(255,255,255,.04);
    }
    .fin-item { text-align: center; }
    .fin-label { font-size: .62rem; color: rgba(255,255,255,.4); text-transform: uppercase; letter-spacing: .09em; margin-bottom: 5px; font-weight: 700; }
    .fin-valor { font-size: 1.2rem; font-weight: 800; color: #fff; letter-spacing: -.02em; }
    .fin-divider { width: 1px; background: rgba(255,255,255,.08); }

    /* ── MÓDULOS GRID ── */
    .modulos-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 14px;
      margin-bottom: 22px;
    }
    @media(max-width:960px) { .modulos-grid { grid-template-columns: repeat(2,1fr); } }
    @media(max-width:580px) { .modulos-grid { grid-template-columns: 1fr; } }

    .mod-card {
      background: var(--blanco);
      border-radius: var(--radio);
      border: 1px solid var(--borde);
      box-shadow: var(--sombra);
      overflow: hidden;
      transition: transform .2s, box-shadow .2s, border-color .2s;
      text-decoration: none; color: inherit;
      display: flex; flex-direction: column;
      animation: fadeUp .4s ease both;
    }
    .mod-card:hover {
      transform: translateY(-3px);
      box-shadow: var(--sombra-md);
      border-color: transparent;
      color: inherit;
    }
    .mod-card-accent { height: 3px; }
    .mod-card-body { padding: 16px 16px 12px; flex: 1; }
    .mod-icon {
      width: 40px; height: 40px; border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1rem; margin-bottom: 10px;
    }
    .mod-card h5  { font-size: .85rem; font-weight: 800; color: #111827; margin-bottom: 4px; letter-spacing: -.01em; }
    .mod-card p   { font-size: .75rem; color: var(--gris); line-height: 1.6; margin: 0; }
    .mod-card-foot {
      padding: 9px 16px;
      border-top: 1px solid var(--borde);
      display: flex; align-items: center; justify-content: space-between;
      font-size: .72rem; font-weight: 700; color: var(--verde);
    }

    /* ── BOTTOM PANELS ── */
    .bottom-grid {
      display: grid;
      grid-template-columns: 1fr 320px;
      gap: 16px;
    }
    @media(max-width:900px) { .bottom-grid { grid-template-columns: 1fr; } }

    .panel-card {
      background: var(--blanco);
      border-radius: var(--radio);
      border: 1px solid var(--borde);
      box-shadow: var(--sombra);
      overflow: hidden;
    }
    .panel-head {
      padding: 13px 18px;
      border-bottom: 1px solid var(--borde);
      display: flex; align-items: center; gap: 7px;
      font-size: .78rem; font-weight: 800; color: #111827;
      letter-spacing: -.01em;
    }
    .panel-head i { color: var(--verde); font-size: .8rem; }
    .panel-body { padding: 4px 0; }

    /* Accesos rápidos */
    .acceso-row {
      display: flex; align-items: center; gap: 12px;
      padding: 9px 18px;
      text-decoration: none; color: #374151;
      font-size: .78rem;
      transition: background .12s;
      border-bottom: 1px solid rgba(0,0,0,.03);
    }
    .acceso-row:last-child { border-bottom: none; }
    .acceso-row:hover { background: var(--verde-bg); color: var(--verde); }
    .acceso-row .ar-icon {
      width: 30px; height: 30px; border-radius: 7px;
      display: flex; align-items: center; justify-content: center;
      font-size: .8rem; flex-shrink: 0;
    }
    .acceso-row .ar-txt { flex: 1; }
    .acceso-row .ar-title { font-weight: 600; font-size: .78rem; }
    .acceso-row .ar-sub { font-size: .68rem; color: var(--gris-lt); margin-top: 1px; }
    .acceso-row .ar-arrow { color: #d1d5db; font-size: .68rem; }
    .acceso-row:hover .ar-arrow { color: var(--verde); }

    /* Estado del sistema */
    .act-item {
      display: flex; align-items: flex-start; gap: 10px;
      padding: 9px 18px;
      border-bottom: 1px solid rgba(0,0,0,.03);
      font-size: .75rem;
    }
    .act-item:last-child { border-bottom: none; }
    .act-dot {
      width: 7px; height: 7px; border-radius: 50%;
      flex-shrink: 0; margin-top: 5px;
    }
    .act-user  { font-weight: 700; color: #111827; }
    .act-desc  { color: var(--gris); font-size: .72rem; }
    .act-time  { font-size: .67rem; color: var(--gris-lt); margin-top: 2px; }

    /* ── SIDEBAR TOGGLE MÓVIL ── */
    .sidebar-toggle {
      display: none;
      background: none; border: 1px solid var(--borde);
      font-size: 1rem; color: #1a1a2e; cursor: pointer; padding: 6px 10px;
      border-radius: 8px;
    }
    @media(max-width:768px) {
      .sidebar { transform: translateX(-100%); }
      .sidebar.open { transform: translateX(0); }
      .main-wrap { margin-left: 0; }
      .sidebar-toggle { display: block; }
      .stats-row { padding: 16px; gap: 10px; }
      .content-area { padding: 16px; }
      .page-header { padding: 16px; flex-direction: column; align-items: flex-start; gap: 12px; }
    }

    /* Overlay móvil */
    .sidebar-overlay {
      display: none; position: fixed; inset: 0;
      background: rgba(0,0,0,.55); z-index: 190;
    }
    .sidebar-overlay.open { display: block; }
  </style>
</head>
<body>

<!-- ═══════════════════════════════════
     SIDEBAR
════════════════════════════════════ -->
<aside class="sidebar" id="sidebar">

  <!-- Brand -->
  <div class="sidebar-brand">
    <a href="home.php" class="sidebar-logo">
      <div class="sidebar-logo-icon"><i class="fas fa-leaf"></i></div>
      <div>
        <div class="sidebar-logo-title"><?php echo nombreJac(); ?></div>
        <div class="sidebar-logo-sub">PIGC · Montería</div>
      </div>
    </a>
  </div>

  <!-- Usuario -->
  <div class="sidebar-user">
    <div class="user-avatar"><?php echo strtoupper(substr(usuarioActual(),0,1)); ?></div>
    <div>
      <div class="user-name"><?php echo usuarioActual(); ?></div>
      <span class="user-rol"><?php echo etiquetaRol(); ?></span>
    </div>
  </div>

  <!-- Navegación -->
  <nav class="sidebar-nav">

    <div class="nav-group-label">Principal</div>
    <a href="home.php" class="nav-item-link active">
      <span class="nav-icon"><i class="fas fa-home"></i></span> Inicio
    </a>
    <a href="public/inicio.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-globe"></i></span> Sitio público
    </a>

    <?php if (puedeVerComunidad()): ?>
    <div class="nav-group-label">Comunidad</div>
    <a href="miembros_jac.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-users"></i></span> Miembros JAC
    </a>
    <a href="afiliados.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-user-check"></i></span> Afiliados
      <?php if ($stats['afiliados'] > 0): ?>
        <span class="badge-nav verde"><?php echo $stats['afiliados']; ?></span>
      <?php endif; ?>
    </a>
    <a href="normatividad.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-book-open"></i></span> Normatividad
    </a>
    <?php endif; ?>

    <div class="nav-group-label"><?php echo esAfiliado() ? 'Mis trámites' : 'Trámites'; ?></div>
    <a href="tramites.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-clipboard-check"></i></span> Trámites
    </a>
    <a href="pqrsd.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-comments"></i></span> PQRSD
      <?php if ($stats['pqrsd_pendientes'] > 0 && puedeVerComunidad()): ?>
        <span class="badge-nav"><?php echo $stats['pqrsd_pendientes']; ?></span>
      <?php endif; ?>
    </a>

    <?php if (puedeVerFinanzas()): ?>
    <div class="nav-group-label">Finanzas</div>
    <a href="finanzas.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-wallet"></i></span> Módulo financiero
    </a>
    <a href="registro_movimientos.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-file-invoice-dollar"></i></span> Movimientos
    </a>
    <a href="libro_mayor.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-book"></i></span> Libro Mayor
    </a>
    <a href="informe_menu.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-chart-bar"></i></span> Informes
    </a>
    <?php endif; ?>

    <?php if (puedeGestionar()): ?>
    <div class="nav-group-label">Secretaría</div>
    <a href="actas.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-file-alt"></i></span> Actas
    </a>
    <a href="gestionar_certificaciones.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-award"></i></span> Certificaciones
      <?php if ($stats['cert_pendientes'] > 0): ?>
        <span class="badge-nav amarillo"><?php echo $stats['cert_pendientes']; ?></span>
      <?php endif; ?>
    </a>
    <a href="citacion.php" class="nav-item-link">
      <span class="nav-icon"><i class="fab fa-whatsapp"></i></span> Citaciones
    </a>
    <?php endif; ?>

    <?php if (esAdmin()): ?>
    <div class="nav-group-label">Administración</div>
    <a href="admin/usuarios.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-user-cog"></i></span> Gestión usuarios
    </a>
    <a href="admin/contenido.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-photo-video"></i></span> Contenido web
    </a>
    <?php endif; ?>

  </nav>

  <!-- Logout -->
  <div class="sidebar-footer">
    <a href="logout.php" class="btn-logout-sidebar">
      <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span> Cerrar sesión
    </a>
  </div>

</aside>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- ═══════════════════════════════════
     MAIN
════════════════════════════════════ -->
<div class="main-wrap">

  <!-- TOPBAR -->
  <header class="topbar">
    <div class="topbar-left">
      <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
      </button>
      <div class="topbar-breadcrumb">
        <span>PIGC</span>
        <i class="fas fa-chevron-right" style="font-size:.6rem;color:#d1d5db"></i>
        <strong>Panel principal</strong>
      </div>
    </div>
    <div class="topbar-right">
      <span class="tb-date">
        <i class="fas fa-calendar-alt" style="color:var(--verde)"></i>
        <?php echo date('d') . ' de ' . $mesLabel . ' ' . date('Y'); ?>
      </span>
      <a href="public/inicio.php" class="tb-btn">
        <i class="fas fa-globe"></i> Sitio público
      </a>
    </div>
  </header>

  <!-- PAGE HEADER (reemplaza hero-banner) -->
  <div class="page-header">
    <div class="page-header-left">
      <div class="ph-saludo"><i class="fas fa-sun" style="margin-right:4px"></i><?php echo $saludo; ?></div>
      <div class="ph-title"><?php echo usuarioActual(); ?></div>
      <div class="ph-sub"><?php echo nombreJac(); ?> &mdash; Sistema PIGC Montería</div>
      <div class="ph-badges">
        <span class="ph-badge">
          <i class="fas fa-shield-alt"></i> <?php echo etiquetaRol(); ?>
        </span>
        <span class="ph-badge">
          <i class="fas fa-users"></i> <?php echo $stats['afiliados']; ?> afiliados activos
        </span>
        <?php if ($stats['pqrsd_pendientes'] > 0): ?>
        <span class="ph-badge red">
          <i class="fas fa-exclamation-circle"></i>
          <?php echo $stats['pqrsd_pendientes']; ?> PQRSD pendientes
        </span>
        <?php endif; ?>
        <?php if ($stats['cert_pendientes'] > 0 && puedeGestionar()): ?>
        <span class="ph-badge yellow">
          <i class="fas fa-file-signature"></i>
          <?php echo $stats['cert_pendientes']; ?> cert. pendientes
        </span>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- STATS -->
  <div class="stats-row">
    <div class="stat-card">
      <div class="stat-icon" style="background:#e8f5ee">
        <i class="fas fa-users" style="color:#16653a"></i>
      </div>
      <div>
        <div class="stat-num"><?php echo number_format($stats['afiliados']); ?></div>
        <div class="stat-label">Afiliados activos</div>
        <div class="stat-trend" style="color:#16653a">
          <i class="fas fa-circle" style="font-size:.35rem"></i> Padrón JAC
        </div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:#eff6ff">
        <i class="fas fa-id-badge" style="color:#1d4ed8"></i>
      </div>
      <div>
        <div class="stat-num"><?php echo number_format($stats['miembros_jac']); ?></div>
        <div class="stat-label">Miembros JAC</div>
        <div class="stat-trend" style="color:#1d4ed8">
          <i class="fas fa-circle" style="font-size:.35rem"></i> Junta directiva
        </div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon" style="background:#fef2f2">
        <i class="fas fa-inbox" style="color:#dc2626"></i>
      </div>
      <div>
        <div class="stat-num"><?php echo number_format($stats['pqrsd_pendientes']); ?></div>
        <div class="stat-label">PQRSD pendientes</div>
        <div class="stat-trend" style="color:<?php echo $stats['pqrsd_pendientes'] > 0 ? '#dc2626' : '#16653a'; ?>">
          <i class="fas fa-circle" style="font-size:.35rem"></i>
          <?php echo $stats['pqrsd_pendientes'] > 0 ? 'Requieren atención' : 'Al día'; ?>
        </div>
      </div>
    </div>
    <?php if (puedeVerFinanzas()): ?>
    <div class="stat-card">
      <div class="stat-icon" style="background:#fffbeb">
        <i class="fas fa-wallet" style="color:#d97706"></i>
      </div>
      <div>
        <div class="stat-num" style="color:<?php echo $stats['saldo'] >= 0 ? '#16653a' : '#dc2626'; ?>; font-size:1.2rem">
          $<?php echo number_format(abs($stats['saldo']),0,',','.'); ?>
        </div>
        <div class="stat-label">Saldo acumulado</div>
        <div class="stat-trend" style="color:var(--gris)">
          <i class="fas fa-circle" style="font-size:.35rem"></i> <?php echo $stats['movimientos_mes']; ?> movs. en <?php echo date('M'); ?>
        </div>
      </div>
    </div>
    <?php else: ?>
    <div class="stat-card">
      <div class="stat-icon" style="background:#f3e8ff">
        <i class="fas fa-award" style="color:#7c3aed"></i>
      </div>
      <div>
        <div class="stat-num"><?php echo $stats['cert_pendientes']; ?></div>
        <div class="stat-label">Cert. pendientes</div>
        <div class="stat-trend" style="color:#7c3aed">
          <i class="fas fa-circle" style="font-size:.35rem"></i> Por tramitar
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- CONTENT -->
  <div class="content-area">

    <!-- Strip de finanzas -->
    <?php if (puedeVerFinanzas()): ?>
    <div class="fin-strip">
      <div class="fin-item">
        <div class="fin-label">Ingresos del mes</div>
        <div class="fin-valor" style="color:#4ade80">$<?php echo number_format($stats['ingresos_mes'],0,',','.'); ?></div>
      </div>
      <div class="fin-divider"></div>
      <div class="fin-item">
        <div class="fin-label">Egresos del mes</div>
        <div class="fin-valor" style="color:#f87171">$<?php echo number_format($stats['egresos_mes'],0,',','.'); ?></div>
      </div>
      <div class="fin-divider"></div>
      <div class="fin-item">
        <div class="fin-label">Movimientos</div>
        <div class="fin-valor"><?php echo $stats['movimientos_mes']; ?></div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Módulos -->
    <div class="sec-header">Módulos del sistema</div>
    <div class="modulos-grid">

      <?php if (puedeVerComunidad()): ?>
      <a href="afiliados.php" class="mod-card" style="animation-delay:.05s">
        <div class="mod-card-accent" style="background:#16653a"></div>
        <div class="mod-card-body">
          <div class="mod-icon" style="background:#e8f5ee"><i class="fas fa-user-check" style="color:#16653a"></i></div>
          <h5>Afiliados</h5>
          <p>Gestión del padrón: registro, actualización y consulta de afiliados activos.</p>
        </div>
        <div class="mod-card-foot">Ver módulo <i class="fas fa-arrow-right"></i></div>
      </a>

      <a href="miembros_jac.php" class="mod-card" style="animation-delay:.1s">
        <div class="mod-card-accent" style="background:#1d4ed8"></div>
        <div class="mod-card-body">
          <div class="mod-icon" style="background:#eff6ff"><i class="fas fa-users" style="color:#1d4ed8"></i></div>
          <h5>Miembros JAC</h5>
          <p>Directivos de la Junta de Acción Comunal: cargos, datos y documentos.</p>
        </div>
        <div class="mod-card-foot">Ver módulo <i class="fas fa-arrow-right"></i></div>
      </a>
      <?php endif; ?>

      <a href="pqrsd.php" class="mod-card" style="animation-delay:.15s">
        <div class="mod-card-accent" style="background:#dc2626"></div>
        <div class="mod-card-body">
          <div class="mod-icon" style="background:#fef2f2"><i class="fas fa-comments" style="color:#dc2626"></i></div>
          <h5>PQRSD</h5>
          <p>Peticiones, quejas, reclamos, sugerencias y denuncias de la comunidad.
          <?php if ($stats['pqrsd_pendientes'] > 0): ?>
            <strong style="color:#dc2626"><?php echo $stats['pqrsd_pendientes']; ?> pendientes.</strong>
          <?php endif; ?></p>
        </div>
        <div class="mod-card-foot">Bandeja de entrada <i class="fas fa-arrow-right"></i></div>
      </a>

      <?php if (puedeVerComunidad()): ?>
      <a href="elecciones.php" class="mod-card" style="animation-delay:.2s">
        <div class="mod-card-accent" style="background:#d97706"></div>
        <div class="mod-card-body">
          <div class="mod-icon" style="background:#fffbeb"><i class="fas fa-vote-yea" style="color:#d97706"></i></div>
          <h5>Elecciones</h5>
          <p>Gestión del proceso electoral de la JAC: candidatos, votación y resultados.</p>
        </div>
        <div class="mod-card-foot">Proceso electoral <i class="fas fa-arrow-right"></i></div>
      </a>
      <?php endif; ?>

      <?php if (puedeVerFinanzas()): ?>
      <a href="finanzas.php" class="mod-card" style="animation-delay:.25s">
        <div class="mod-card-accent" style="background:#d97706"></div>
        <div class="mod-card-body">
          <div class="mod-icon" style="background:#fffbeb"><i class="fas fa-wallet" style="color:#d97706"></i></div>
          <h5>Finanzas</h5>
          <p>Movimientos, inventario, estados contables e informes financieros.</p>
        </div>
        <div class="mod-card-foot">Módulo financiero <i class="fas fa-arrow-right"></i></div>
      </a>
      <?php endif; ?>

      <?php if (puedeGestionar()): ?>
      <a href="actas.php" class="mod-card" style="animation-delay:.3s">
        <div class="mod-card-accent" style="background:#1a3a6b"></div>
        <div class="mod-card-body">
          <div class="mod-icon" style="background:#eef2ff"><i class="fas fa-file-alt" style="color:#1a3a6b"></i></div>
          <h5>Actas</h5>
          <p>Genera actas oficiales: asamblea, tribunal de garantías, afiliados.</p>
        </div>
        <div class="mod-card-foot">Módulo de actas <i class="fas fa-arrow-right"></i></div>
      </a>

      <a href="gestionar_certificaciones.php" class="mod-card" style="animation-delay:.35s">
        <div class="mod-card-accent" style="background:#7c3aed"></div>
        <div class="mod-card-body">
          <div class="mod-icon" style="background:#f3e8ff"><i class="fas fa-award" style="color:#7c3aed"></i></div>
          <h5>Certificaciones</h5>
          <p><?php echo $stats['cert_pendientes']; ?> solicitud(es) pendiente(s) de tramitar.</p>
        </div>
        <div class="mod-card-foot">Gestionar <i class="fas fa-arrow-right"></i></div>
      </a>
      <?php endif; ?>

      <?php if (esAdmin()): ?>
      <a href="admin/usuarios.php" class="mod-card" style="animation-delay:.4s">
        <div class="mod-card-accent" style="background:#374151"></div>
        <div class="mod-card-body">
          <div class="mod-icon" style="background:#f3f4f6"><i class="fas fa-user-cog" style="color:#374151"></i></div>
          <h5>Gestión de usuarios</h5>
          <p>Crea, edita y gestiona los usuarios y roles del sistema.</p>
        </div>
        <div class="mod-card-foot">Administrar <i class="fas fa-arrow-right"></i></div>
      </a>
      <?php endif; ?>

    </div><!-- /modulos-grid -->

    <!-- Paneles inferiores -->
    <div class="sec-header">Acceso rápido y estado</div>
    <div class="bottom-grid">

      <!-- Accesos rápidos -->
      <div class="panel-card">
        <div class="panel-head"><i class="fas fa-bolt"></i> Accesos rápidos</div>
        <div class="panel-body">
          <?php if (puedeVerComunidad()): ?>
          <a href="afiliados.php" class="acceso-row">
            <span class="ar-icon" style="background:#e8f5ee"><i class="fas fa-user-plus" style="color:#16653a"></i></span>
            <div class="ar-txt">
              <div class="ar-title">Nuevo afiliado</div>
              <div class="ar-sub">Registrar en el padrón</div>
            </div>
            <i class="fas fa-chevron-right ar-arrow"></i>
          </a>
          <?php endif; ?>
          <?php if (tieneRol('administrador','presidente','secretario')): ?>
          <a href="elecciones.php" class="acceso-row">
            <span class="ar-icon" style="background:#fffbeb"><i class="fas fa-vote-yea" style="color:#d97706"></i></span>
            <div class="ar-txt">
              <div class="ar-title">Elecciones JAC</div>
              <div class="ar-sub">Gestionar proceso electoral</div>
            </div>
            <i class="fas fa-chevron-right ar-arrow"></i>
          </a>
          <?php endif; ?>
          <?php if (puedeGestionar()): ?>
          <a href="solicitar_certificacion.php" class="acceso-row">
            <span class="ar-icon" style="background:#fffbeb"><i class="fas fa-certificate" style="color:#d97706"></i></span>
            <div class="ar-txt">
              <div class="ar-title">Nueva certificación</div>
              <div class="ar-sub">Elaborar y expedir</div>
            </div>
            <i class="fas fa-chevron-right ar-arrow"></i>
          </a>
          <a href="citacion.php" class="acceso-row">
            <span class="ar-icon" style="background:#dcfce7"><i class="fab fa-whatsapp" style="color:#16a34a"></i></span>
            <div class="ar-txt">
              <div class="ar-title">Enviar citación</div>
              <div class="ar-sub">WhatsApp a afiliados</div>
            </div>
            <i class="fas fa-chevron-right ar-arrow"></i>
          </a>
          <?php endif; ?>
          <?php if (puedeVerFinanzas()): ?>
          <a href="registro_movimientos.php" class="acceso-row">
            <span class="ar-icon" style="background:#eff6ff"><i class="fas fa-plus-circle" style="color:#1d4ed8"></i></span>
            <div class="ar-txt">
              <div class="ar-title">Registrar movimiento</div>
              <div class="ar-sub">Ingreso o egreso</div>
            </div>
            <i class="fas fa-chevron-right ar-arrow"></i>
          </a>
          <a href="libro_mayor.php" class="acceso-row">
            <span class="ar-icon" style="background:#e8f5ee"><i class="fas fa-book" style="color:#16653a"></i></span>
            <div class="ar-txt">
              <div class="ar-title">Libro Mayor</div>
              <div class="ar-sub">Resumen contable</div>
            </div>
            <i class="fas fa-chevron-right ar-arrow"></i>
          </a>
          <?php endif; ?>
          <a href="pqrsd.php" class="acceso-row">
            <span class="ar-icon" style="background:#fef2f2"><i class="fas fa-inbox" style="color:#dc2626"></i></span>
            <div class="ar-txt">
              <div class="ar-title">Bandeja PQRSD</div>
              <div class="ar-sub">Ver solicitudes</div>
            </div>
            <i class="fas fa-chevron-right ar-arrow"></i>
          </a>
        </div>
      </div>

      <!-- Estado del sistema -->
      <div class="panel-card">
        <div class="panel-head"><i class="fas fa-circle-check"></i> Estado del sistema</div>
        <div class="panel-body">
          <div class="act-item">
            <div class="act-dot" style="background:#22c55e"></div>
            <div>
              <div class="act-user">Base de datos</div>
              <div class="act-desc">Conexión activa — WAMP</div>
              <div class="act-time">pigc · MySQL</div>
            </div>
          </div>
          <div class="act-item">
            <div class="act-dot" style="background:#22c55e"></div>
            <div>
              <div class="act-user"><?php echo $stats['afiliados']; ?> afiliados activos</div>
              <div class="act-desc">Padrón JAC <?php echo barrioJac(); ?></div>
              <div class="act-time">Última actualización hoy</div>
            </div>
          </div>
          <?php if ($stats['pqrsd_pendientes'] > 0): ?>
          <div class="act-item">
            <div class="act-dot" style="background:#dc2626"></div>
            <div>
              <div class="act-user"><?php echo $stats['pqrsd_pendientes']; ?> PQRSD</div>
              <div class="act-desc">Pendientes de respuesta</div>
              <div class="act-time"><a href="pqrsd.php" style="color:var(--verde)">Atender ahora →</a></div>
            </div>
          </div>
          <?php endif; ?>
          <?php if ($stats['cert_pendientes'] > 0 && puedeGestionar()): ?>
          <div class="act-item">
            <div class="act-dot" style="background:#d97706"></div>
            <div>
              <div class="act-user"><?php echo $stats['cert_pendientes']; ?> certificaciones</div>
              <div class="act-desc">Solicitadas por afiliados</div>
              <div class="act-time"><a href="gestionar_certificaciones.php" style="color:var(--verde)">Procesar →</a></div>
            </div>
          </div>
          <?php endif; ?>
          <div class="act-item">
            <div class="act-dot" style="background:#3b82f6"></div>
            <div>
              <div class="act-user">Sesión activa</div>
              <div class="act-desc"><?php echo usuarioActual(); ?> — <?php echo etiquetaRol(); ?></div>
              <div class="act-time"><?php echo date('d/m/Y H:i'); ?></div>
            </div>
          </div>
        </div>
      </div>

    </div><!-- /bottom-grid -->

  </div><!-- /content-area -->

</div><!-- /main-wrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('open');
  }
</script>
</body>
</html>
