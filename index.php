<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Juzgado Tercero Civil — Montería</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --azul:       #1F4E79;
            --azul2:      #2a6099;
            --azul-lt:    #4a90d9;
            --azul-bg:    #eff6ff;
            --oscuro:     #0f1e2e;
            --sidebar-w:  265px;
            --verde:      #16a34a;
            --rojo:       #dc2626;
            --gris:       #6b7280;
            --gris-lt:    #9ca3af;
            --borde:      #e5e7eb;
            --bg:         #f8fafc;
            --blanco:     #ffffff;
            --radio:      10px;
            --sombra:     0 1px 3px rgba(0,0,0,.06), 0 4px 16px rgba(0,0,0,.04);
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg);
            color: #111827;
            font-size: 14px;
            overflow-x: hidden;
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
            padding: 18px 16px 14px;
            border-bottom: 1px solid rgba(255,255,255,.07);
            flex-shrink: 0;
        }
        .sidebar-logo {
            display: flex; align-items: center; gap: 11px;
            text-decoration: none;
        }
        .sidebar-logo-img {
            width: 38px; height: 38px; border-radius: 9px;
            object-fit: contain; background: rgba(255,255,255,.06);
            padding: 4px; flex-shrink: 0;
        }
        .sidebar-logo-icon {
            width: 38px; height: 38px; border-radius: 9px;
            background: linear-gradient(135deg, var(--azul), var(--azul2));
            display: flex; align-items: center; justify-content: center;
            font-size: .95rem; color: #fff; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(31,78,121,.45);
        }
        .sidebar-logo-title {
            font-size: .82rem; font-weight: 800; color: #fff;
            letter-spacing: -.01em; line-height: 1.15;
        }
        .sidebar-logo-sub { font-size: .6rem; color: var(--azul-lt); letter-spacing: .06em; margin-top: 2px; }

        /* Nav */
        .sidebar-nav {
            flex: 1; overflow-y: auto; padding: 8px 0 12px;
            scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.07) transparent;
        }
        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.07); border-radius: 4px; }

        .nav-group-label {
            font-size: .58rem; letter-spacing: .14em; text-transform: uppercase;
            color: rgba(255,255,255,.22); padding: 16px 18px 5px;
            font-weight: 700;
        }

        /* Item simple */
        .nav-item-link {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 14px 8px 16px;
            color: rgba(255,255,255,.5);
            text-decoration: none; font-size: .8rem; font-weight: 500;
            border-left: 2px solid transparent;
            transition: all .15s;
        }
        .nav-item-link .nav-icon {
            width: 28px; height: 28px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 7px; font-size: .78rem; flex-shrink: 0;
            background: transparent; transition: background .15s;
        }
        .nav-item-link:hover {
            color: rgba(255,255,255,.85);
            background: rgba(255,255,255,.05);
            border-left-color: rgba(255,255,255,.18);
        }
        .nav-item-link:hover .nav-icon { background: rgba(255,255,255,.07); }
        .nav-item-link.active {
            color: #fff; background: rgba(74,144,217,.12);
            border-left-color: var(--azul-lt);
        }
        .nav-item-link.active .nav-icon { background: rgba(74,144,217,.18); color: var(--azul-lt); }

        /* Grupo colapsable */
        .nav-group { }
        .nav-group-toggle {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 14px 8px 16px;
            color: rgba(255,255,255,.5);
            font-size: .8rem; font-weight: 500;
            border-left: 2px solid transparent;
            cursor: pointer; transition: all .15s;
            user-select: none;
            background: none; border-top: none; border-right: none; border-bottom: none;
            width: 100%; text-align: left;
        }
        .nav-group-toggle .nav-icon {
            width: 28px; height: 28px;
            display: flex; align-items: center; justify-content: center;
            border-radius: 7px; font-size: .78rem; flex-shrink: 0;
            background: transparent; transition: background .15s;
        }
        .nav-group-toggle:hover {
            color: rgba(255,255,255,.85);
            background: rgba(255,255,255,.05);
            border-left-color: rgba(255,255,255,.18);
        }
        .nav-group-toggle:hover .nav-icon { background: rgba(255,255,255,.07); }
        .nav-group-toggle.open {
            color: #fff; background: rgba(74,144,217,.1);
            border-left-color: var(--azul-lt);
        }
        .nav-group-toggle.open .nav-icon { background: rgba(74,144,217,.15); color: var(--azul-lt); }
        .nav-chevron {
            margin-left: auto; font-size: .65rem; color: rgba(255,255,255,.25);
            transition: transform .2s;
        }
        .nav-group-toggle.open .nav-chevron { transform: rotate(90deg); color: var(--azul-lt); }

        /* Sub-items */
        .nav-sub {
            display: none; background: rgba(0,0,0,.15);
            border-left: 2px solid rgba(74,144,217,.2);
            margin-left: 16px;
        }
        .nav-sub.open { display: block; }
        .nav-sub-link {
            display: flex; align-items: center; gap: 8px;
            padding: 7px 14px 7px 14px;
            color: rgba(255,255,255,.4);
            text-decoration: none; font-size: .76rem; font-weight: 400;
            transition: all .12s;
        }
        .nav-sub-link i { font-size: .65rem; color: rgba(255,255,255,.2); flex-shrink: 0; }
        .nav-sub-link:hover { color: rgba(255,255,255,.8); background: rgba(255,255,255,.04); }

        /* Logout */
        .sidebar-footer {
            padding: 12px 12px;
            border-top: 1px solid rgba(255,255,255,.06);
            flex-shrink: 0;
        }
        .btn-logout {
            display: flex; align-items: center; gap: 9px;
            color: rgba(255,255,255,.38); font-size: .78rem;
            text-decoration: none; padding: 9px 12px; border-radius: 8px;
            transition: all .15s; width: 100%; font-weight: 500;
            background: none; border: none; cursor: pointer;
        }
        .btn-logout:hover { background: rgba(220,38,38,.15); color: #f87171; }

        /* ════════════════════════════════
           MAIN
        ════════════════════════════════ */
        .main-wrap {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
            display: flex; flex-direction: column;
        }

        /* TOPBAR */
        .topbar {
            background: var(--blanco);
            border-bottom: 1px solid var(--borde);
            padding: 0 26px;
            height: 56px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 100;
        }
        .topbar-left { display: flex; align-items: center; gap: 12px; }
        .sidebar-toggle {
            display: none; background: none; border: 1px solid var(--borde);
            font-size: .95rem; color: #374151; cursor: pointer;
            padding: 5px 9px; border-radius: 7px;
        }
        .tb-breadcrumb { display: flex; align-items: center; gap: 6px; font-size: .78rem; }
        .tb-breadcrumb span { color: var(--gris); }
        .tb-breadcrumb strong { color: #111827; font-weight: 700; }
        .topbar-right { display: flex; align-items: center; gap: 10px; }
        .tb-badge {
            display: flex; align-items: center; gap: 5px;
            background: var(--azul-bg); color: var(--azul);
            font-size: .7rem; font-weight: 700; padding: 4px 11px;
            border-radius: 50px; border: 1px solid rgba(31,78,121,.12);
        }
        .tb-btn-logout {
            display: flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 7px;
            font-size: .78rem; font-weight: 600;
            border: 1.5px solid var(--borde); color: var(--gris);
            background: var(--blanco); text-decoration: none;
            transition: all .15s;
        }
        .tb-btn-logout:hover { border-color: var(--rojo); color: var(--rojo); background: #fef2f2; }

        /* PAGE HEADER */
        .page-header {
            background: var(--blanco);
            border-bottom: 1px solid var(--borde);
            padding: 24px 28px 20px;
        }
        .ph-eyebrow {
            font-size: .67rem; font-weight: 700; letter-spacing: .12em;
            text-transform: uppercase; color: var(--azul); margin-bottom: 5px;
        }
        .ph-title {
            font-size: 1.4rem; font-weight: 800; color: #111827;
            letter-spacing: -.02em; line-height: 1.1;
        }
        .ph-sub { font-size: .78rem; color: var(--gris); margin-top: 5px; }

        /* CONTENT */
        .content-area { padding: 24px 28px; flex: 1; }

        .sec-header {
            display: flex; align-items: center; gap: 8px;
            font-size: .65rem; font-weight: 800; letter-spacing: .12em;
            text-transform: uppercase; color: var(--gris);
            margin-bottom: 14px;
        }
        .sec-header::after { content: ''; flex: 1; height: 1px; background: var(--borde); }

        /* ── TARJETAS PRINCIPALES ── */
        .modules-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 12px;
            margin-bottom: 0;
        }
        @media(max-width:1100px) { .modules-grid { grid-template-columns: repeat(3,1fr); } }
        @media(max-width:600px)  { .modules-grid { grid-template-columns: repeat(2,1fr); } }

        .mod-card {
            background: var(--blanco);
            border: 2px solid var(--borde);
            border-radius: var(--radio);
            box-shadow: var(--sombra);
            overflow: hidden;
            text-decoration: none; color: inherit;
            display: flex; flex-direction: column;
            transition: transform .18s, box-shadow .18s, border-color .18s;
            animation: fadeUp .35s ease both;
            cursor: pointer;
        }
        .mod-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 28px rgba(0,0,0,.1);
            color: inherit;
        }
        .mod-card.active {
            border-color: var(--accent-color, #1F4E79);
            box-shadow: 0 0 0 3px rgba(31,78,121,.12), 0 8px 28px rgba(0,0,0,.1);
            transform: translateY(-2px);
        }
        @keyframes fadeUp {
            from { opacity:0; transform:translateY(10px); }
            to   { opacity:1; transform:translateY(0); }
        }

        .mod-accent { height: 4px; }
        .mod-body { padding: 16px 14px 12px; flex: 1; text-align: center; }
        .mod-icon {
            width: 44px; height: 44px; border-radius: 11px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.05rem; margin: 0 auto 10px;
        }
        .mod-card h5 { font-size: .78rem; font-weight: 800; color: #111827; margin-bottom: 3px; letter-spacing: -.01em; }
        .mod-card p  { font-size: .68rem; color: var(--gris); line-height: 1.5; margin: 0; }
        .mod-foot {
            padding: 7px 14px;
            border-top: 1px solid var(--borde);
            font-size: .68rem; font-weight: 700; color: var(--azul);
            display: flex; align-items: center; justify-content: center; gap: 5px;
        }
        .mod-foot .chevron { transition: transform .25s; font-size: .6rem; }
        .mod-card.active .mod-foot .chevron { transform: rotate(90deg); }

        /* ── PANEL DE SUB-MÓDULOS ── */
        .submods-panel {
            display: none;
            background: var(--blanco);
            border: 1px solid var(--borde);
            border-radius: var(--radio);
            box-shadow: var(--sombra);
            margin-top: 14px;
            margin-bottom: 20px;
            overflow: hidden;
            animation: fadeUp .25s ease both;
        }
        .submods-panel.open { display: block; }
        .submods-head {
            padding: 11px 18px;
            border-bottom: 1px solid var(--borde);
            font-size: .72rem; font-weight: 800; color: #fff;
            display: flex; align-items: center; gap: 8px;
        }
        .submods-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0;
        }
        @media(max-width:900px) { .submods-grid { grid-template-columns: repeat(3,1fr); } }
        @media(max-width:600px) { .submods-grid { grid-template-columns: repeat(2,1fr); } }

        .submod-link {
            display: flex; align-items: center; gap: 10px;
            padding: 13px 16px;
            text-decoration: none; color: #374151;
            font-size: .76rem; font-weight: 600;
            border-right: 1px solid var(--borde);
            border-bottom: 1px solid var(--borde);
            transition: background .12s, color .12s;
        }
        .submod-link:hover { background: var(--azul-bg); color: var(--azul); }
        .submod-link .sl-icon {
            width: 32px; height: 32px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: .8rem; flex-shrink: 0;
        }
        .submod-link span { line-height: 1.3; }

        .mod-card {
            background: var(--blanco);
            border: 1px solid var(--borde);
            border-radius: var(--radio);
            box-shadow: var(--sombra);
            overflow: hidden;
            text-decoration: none; color: inherit;
            display: flex; flex-direction: column;
            transition: transform .18s, box-shadow .18s, border-color .18s;
            animation: fadeUp .35s ease both;
        }
        .mod-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 28px rgba(0,0,0,.1);
            border-color: transparent;
            color: inherit;
        }
        @keyframes fadeUp {
            from { opacity:0; transform:translateY(10px); }
            to   { opacity:1; transform:translateY(0); }
        }
        .mod-card:nth-child(1){animation-delay:.04s}
        .mod-card:nth-child(2){animation-delay:.08s}
        .mod-card:nth-child(3){animation-delay:.12s}
        .mod-card:nth-child(4){animation-delay:.16s}
        .mod-card:nth-child(5){animation-delay:.20s}

        .mod-accent { height: 3px; }
        .mod-body { padding: 16px 16px 12px; flex: 1; }
        .mod-icon {
            width: 40px; height: 40px; border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: .95rem; margin-bottom: 10px;
        }
        .mod-card h5 { font-size: .82rem; font-weight: 800; color: #111827; margin-bottom: 3px; letter-spacing: -.01em; }
        .mod-card p  { font-size: .72rem; color: var(--gris); line-height: 1.55; margin: 0; }
        .mod-foot {
            padding: 8px 16px;
            border-top: 1px solid var(--borde);
            font-size: .7rem; font-weight: 700; color: var(--azul);
            display: flex; align-items: center; justify-content: space-between;
        }

        /* Quick links list */
        .quick-panel {
            background: var(--blanco);
            border: 1px solid var(--borde);
            border-radius: var(--radio);
            box-shadow: var(--sombra);
            overflow: hidden;
        }
        .quick-panel-head {
            padding: 12px 18px;
            border-bottom: 1px solid var(--borde);
            font-size: .76rem; font-weight: 800; color: #111827;
            display: flex; align-items: center; gap: 7px;
        }
        .quick-panel-head i { color: var(--azul); }
        .quick-list { display: grid; grid-template-columns: repeat(3,1fr); }
        @media(max-width:760px) { .quick-list { grid-template-columns: repeat(2,1fr); } }

        .quick-link {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 16px;
            text-decoration: none; color: #374151;
            font-size: .76rem; font-weight: 500;
            border-right: 1px solid var(--borde);
            border-bottom: 1px solid var(--borde);
            transition: background .12s;
        }
        .quick-link:hover { background: var(--azul-bg); color: var(--azul); }
        .quick-link .ql-icon {
            width: 28px; height: 28px; border-radius: 7px;
            display: flex; align-items: center; justify-content: center;
            font-size: .75rem; flex-shrink: 0;
        }

        /* Info card */
        .info-strip {
            background: var(--oscuro);
            border-radius: var(--radio);
            padding: 18px 24px;
            display: flex; align-items: center; justify-content: space-between;
            gap: 20px; flex-wrap: wrap;
            margin-bottom: 20px;
            border: 1px solid rgba(255,255,255,.04);
        }
        .info-item { display: flex; align-items: center; gap: 10px; }
        .info-item-icon {
            width: 36px; height: 36px; border-radius: 8px;
            background: rgba(255,255,255,.06);
            display: flex; align-items: center; justify-content: center;
            font-size: .85rem; color: var(--azul-lt); flex-shrink: 0;
        }
        .info-item-label { font-size: .62rem; color: rgba(255,255,255,.35); text-transform: uppercase; letter-spacing: .08em; }
        .info-item-val   { font-size: .85rem; font-weight: 700; color: #fff; margin-top: 1px; }

        /* Mobile */
        @media(max-width:768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-wrap { margin-left: 0; }
            .sidebar-toggle { display: flex; }
            .content-area { padding: 16px; }
            .page-header { padding: 16px; }
            .info-strip { flex-direction: column; align-items: flex-start; }
        }
        .sidebar-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,.55); z-index: 190;
        }
        .sidebar-overlay.open { display: block; }
    </style>
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<aside class="sidebar" id="sidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <a href="index.php" class="sidebar-logo">
            <div class="sidebar-logo-icon">
                <i class="fas fa-balance-scale"></i>
            </div>
            <div>
                <div class="sidebar-logo-title">Juzgado 3° Civil</div>
                <div class="sidebar-logo-sub">Circuito Montería</div>
            </div>
        </a>
    </div>

    <!-- Nav -->
    <nav class="sidebar-nav">

        <div class="nav-group-label">General</div>
        <a href="index.php" class="nav-item-link active">
            <span class="nav-icon"><i class="fas fa-home"></i></span> Inicio
        </a>

        <!-- Formularios -->
        <div class="nav-group-label">Formularios</div>

        <button class="nav-group-toggle" onclick="toggleNav(this,'sub-formularios')">
            <span class="nav-icon"><i class="fas fa-file-alt"></i></span>
            Formularios
            <i class="fas fa-chevron-right nav-chevron"></i>
        </button>
        <div class="nav-sub" id="sub-formularios">
            <a href="agregar.php" class="nav-sub-link"><i class="fas fa-circle"></i> Registro Radicador</a>
            <a href="registro_auto.php" class="nav-sub-link"><i class="fas fa-circle"></i> Registro Autos</a>
            <a href="tutelas.php" class="nav-sub-link"><i class="fas fa-circle"></i> Registro Tutelas</a>
            <a href="incidentes.php" class="nav-sub-link"><i class="fas fa-circle"></i> Registro Incidentes</a>
            <a href="impugnaciones.php" class="nav-sub-link"><i class="fas fa-circle"></i> Registro Impugnaciones</a>
            <a href="civil2dainstancia.php" class="nav-sub-link"><i class="fas fa-circle"></i> Civil 2da Instancia</a>
            <a href="Otros_Asuntos.php" class="nav-sub-link"><i class="fas fa-circle"></i> Otros Asuntos</a>
            <a href="consulta_incidentes.php" class="nav-sub-link"><i class="fas fa-circle"></i> Consulta Incidentes</a>
        </div>

        <!-- Consultas -->
        <button class="nav-group-toggle" onclick="toggleNav(this,'sub-consultas')">
            <span class="nav-icon"><i class="fas fa-search"></i></span>
            Consultas
            <i class="fas fa-chevron-right nav-chevron"></i>
        </button>
        <div class="nav-sub" id="sub-consultas">
            <a href="Tabla_Radicador.php" class="nav-sub-link"><i class="fas fa-circle"></i> Tabla Radicador</a>
            <a href="Tabla_Autos.php" class="nav-sub-link"><i class="fas fa-circle"></i> Tabla Autos</a>
            <a href="Tabla_Tutelas.php" class="nav-sub-link"><i class="fas fa-circle"></i> Tabla Tutelas</a>
            <a href="Tabla_Incidentes.php" class="nav-sub-link"><i class="fas fa-circle"></i> Tabla Incidentes</a>
            <a href="Tabla_Impugnaciones.php" class="nav-sub-link"><i class="fas fa-circle"></i> Tabla Impugnaciones</a>
            <a href="Tabla_civil2dainstancia.php" class="nav-sub-link"><i class="fas fa-circle"></i> Civil 2da Instancia</a>
            <a href="Tabla_otros_asuntos.php" class="nav-sub-link"><i class="fas fa-circle"></i> Tabla Otros Asuntos</a>
            <a href="consulta_proceso.php" class="nav-sub-link"><i class="fas fa-circle"></i> Consulta Proceso</a>
        </div>

        <!-- Estadísticas -->
        <button class="nav-group-toggle" onclick="toggleNav(this,'sub-estadisticas')">
            <span class="nav-icon"><i class="fas fa-chart-bar"></i></span>
            Estadísticas
            <i class="fas fa-chevron-right nav-chevron"></i>
        </button>
        <div class="nav-sub" id="sub-estadisticas">
            <a href="Formulario_Movimientos_impugnaciones.php" class="nav-sub-link"><i class="fas fa-circle"></i> Mov. Impugnaciones</a>
            <a href="Formulario_Movimientos_incidentes.php" class="nav-sub-link"><i class="fas fa-circle"></i> Mov. Incidentes</a>
            <a href="Formulario_Movimientos_Tutelas.php" class="nav-sub-link"><i class="fas fa-circle"></i> Mov. Tutelas</a>
            <a href="cargar_reporte_segunda_instancia.php" class="nav-sub-link"><i class="fas fa-circle"></i> Reporte 2da Instancia</a>
            <a href="cargar_reporte_primera_instancia.php" class="nav-sub-link"><i class="fas fa-circle"></i> Primera Instancia</a>
            <a href="dashboard_juzgado.html" class="nav-sub-link"><i class="fas fa-circle"></i> Dashboard Civil</a>
            <a href="dashboard_constitucional.html" class="nav-sub-link"><i class="fas fa-circle"></i> Dashboard Constitucional</a>
        </div>

        <!-- Informes -->
        <button class="nav-group-toggle" onclick="toggleNav(this,'sub-informes')">
            <span class="nav-icon"><i class="fas fa-file-invoice"></i></span>
            Informes
            <i class="fas fa-chevron-right nav-chevron"></i>
        </button>
        <div class="nav-sub" id="sub-informes">
            <a href="informe_Autos_diarios.php" class="nav-sub-link"><i class="fas fa-circle"></i> Autos Diarios</a>
            <a href="informe_constitucionales.php" class="nav-sub-link"><i class="fas fa-circle"></i> Constitucionales Diarios</a>
            <a href="informe_procesos.php" class="nav-sub-link"><i class="fas fa-circle"></i> Actuaciones por Proceso</a>
            <a href="informe_civil2dainstancia.php" class="nav-sub-link"><i class="fas fa-circle"></i> Civil 2da Instancia</a>
            <a href="radicador_filtros.php" class="nav-sub-link"><i class="fas fa-circle"></i> Radicador con Filtros</a>
            <a href="informe_procesos_por_fecha.php" class="nav-sub-link"><i class="fas fa-circle"></i> Procesos por Fecha</a>
        </div>

        <div class="nav-group-label">Herramientas</div>
        <a href="filtros.php" class="nav-item-link">
            <span class="nav-icon"><i class="fas fa-filter"></i></span> Filtros
        </a>

        <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Administrador'): ?>
        <div class="nav-group-label">Administración</div>
        <a href="usuarios_admin.php" class="nav-item-link">
            <span class="nav-icon"><i class="fas fa-users-cog"></i></span> Gestión de Usuarios
        </a>
        <?php endif; ?>

    </nav>

    <!-- Cerrar sesión -->
    <div class="sidebar-footer">
        <a href="cerrar_sesion.php" class="btn-logout">
            <span style="width:28px;height:28px;display:flex;align-items:center;justify-content:center;border-radius:7px;flex-shrink:0">
                <i class="fas fa-sign-out-alt"></i>
            </span>
            Cerrar sesión
        </a>
    </div>

</aside>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- ═══════════════ MAIN ═══════════════ -->
<div class="main-wrap">

    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="tb-breadcrumb">
                <span>Sistema Judicial</span>
                <i class="fas fa-chevron-right" style="font-size:.55rem;color:#d1d5db"></i>
                <strong>Panel principal</strong>
            </div>
        </div>
        <div class="topbar-right">
            <span class="tb-badge">
                <i class="fas fa-circle" style="font-size:.45rem;color:#22c55e"></i>
                Sistema activo
            </span>
            <a href="cerrar_sesion.php" class="tb-btn-logout">
                <i class="fas fa-sign-out-alt"></i> Cerrar sesión
            </a>
        </div>
    </header>

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div class="ph-eyebrow"><i class="fas fa-gavel" style="margin-right:5px"></i>Rama Judicial · República de Colombia</div>
        <div class="ph-title">Juzgado Tercero Civil del Circuito</div>
        <div class="ph-sub">Montería, Córdoba &mdash; Selecciona un módulo del menú lateral para continuar</div>
    </div>

    <!-- CONTENT -->
    <div class="content-area">

        <!-- Info strip -->
        <div class="info-strip">
            <div class="info-item">
                <div class="info-item-icon"><i class="fas fa-map-marker-alt"></i></div>
                <div>
                    <div class="info-item-label">Dirección</div>
                    <div class="info-item-val">Clle 30 Edif. La Cordobesa</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-item-icon"><i class="fas fa-envelope"></i></div>
                <div>
                    <div class="info-item-label">Correo institucional</div>
                    <div class="info-item-val">j03ccmon@cendoj.ramajudicial.gov.co</div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-item-icon"><i class="fas fa-calendar-day"></i></div>
                <div>
                    <div class="info-item-label">Fecha del sistema</div>
                    <div class="info-item-val" id="fechaHoy"></div>
                </div>
            </div>
            <div class="info-item">
                <div class="info-item-icon"><i class="fas fa-clock"></i></div>
                <div>
                    <div class="info-item-label">Hora actual</div>
                    <div class="info-item-val" id="horaActual"></div>
                </div>
            </div>
        </div>

        <!-- ── TARJETAS PRINCIPALES ── -->
        <div class="sec-header">Acceso rápido a módulos</div>
        <div class="modules-grid">

            <!-- FORMULARIOS -->
            <div class="mod-card" onclick="togglePanel('panel-formularios', this)" style="--accent-color:#1F4E79">
                <div class="mod-accent" style="background:#1F4E79"></div>
                <div class="mod-body">
                    <div class="mod-icon" style="background:#eff6ff"><i class="fas fa-file-alt" style="color:#1F4E79"></i></div>
                    <h5>Formularios</h5>
                    <p>Registro de procesos, autos, tutelas y más.</p>
                </div>
                <div class="mod-foot">Ver módulos <i class="fas fa-chevron-right chevron"></i></div>
            </div>

            <!-- CONSULTAS -->
            <div class="mod-card" onclick="togglePanel('panel-consultas', this)" style="--accent-color:#0891b2">
                <div class="mod-accent" style="background:#0891b2"></div>
                <div class="mod-body">
                    <div class="mod-icon" style="background:#ecfeff"><i class="fas fa-search" style="color:#0891b2"></i></div>
                    <h5>Consultas</h5>
                    <p>Tablas y búsqueda de procesos radicados.</p>
                </div>
                <div class="mod-foot">Ver módulos <i class="fas fa-chevron-right chevron"></i></div>
            </div>

            <!-- ESTADÍSTICAS -->
            <div class="mod-card" onclick="togglePanel('panel-estadisticas', this)" style="--accent-color:#7c3aed">
                <div class="mod-accent" style="background:#7c3aed"></div>
                <div class="mod-body">
                    <div class="mod-icon" style="background:#f3e8ff"><i class="fas fa-chart-bar" style="color:#7c3aed"></i></div>
                    <h5>Estadísticas</h5>
                    <p>Movimientos e indicadores de gestión.</p>
                </div>
                <div class="mod-foot">Ver módulos <i class="fas fa-chevron-right chevron"></i></div>
            </div>

            <!-- INFORMES -->
            <div class="mod-card" onclick="togglePanel('panel-informes', this)" style="--accent-color:#16a34a">
                <div class="mod-accent" style="background:#16a34a"></div>
                <div class="mod-body">
                    <div class="mod-icon" style="background:#f0fdf4"><i class="fas fa-file-invoice" style="color:#16a34a"></i></div>
                    <h5>Informes</h5>
                    <p>Reportes diarios y por proceso.</p>
                </div>
                <div class="mod-foot">Ver módulos <i class="fas fa-chevron-right chevron"></i></div>
            </div>

            <!-- DASHBOARDS -->
            <div class="mod-card" onclick="togglePanel('panel-dashboards', this)" style="--accent-color:#0f766e">
                <div class="mod-accent" style="background:#0f766e"></div>
                <div class="mod-body">
                    <div class="mod-icon" style="background:#f0fdfa"><i class="fas fa-chart-pie" style="color:#0f766e"></i></div>
                    <h5>Dashboards</h5>
                    <p>Visualizaciones de actividad civil y constitucional.</p>
                </div>
                <div class="mod-foot">Ver módulos <i class="fas fa-chevron-right chevron"></i></div>
            </div>

            <!-- FILTROS -->
            <div class="mod-card" onclick="togglePanel('panel-filtros', this)" style="--accent-color:#374151">
                <div class="mod-accent" style="background:#374151"></div>
                <div class="mod-body">
                    <div class="mod-icon" style="background:#f3f4f6"><i class="fas fa-sliders-h" style="color:#374151"></i></div>
                    <h5>Filtros</h5>
                    <p>Herramientas de filtrado avanzado.</p>
                </div>
                <div class="mod-foot">Ver módulos <i class="fas fa-chevron-right chevron"></i></div>
            </div>

        </div><!-- /modules-grid -->

        <!-- ── PANEL: FORMULARIOS ── -->
        <div class="submods-panel" id="panel-formularios">
            <div class="submods-head" style="background:linear-gradient(135deg,#1F4E79,#2a6099)">
                <i class="fas fa-file-alt"></i> Formularios — Registro de procesos
            </div>
            <div class="submods-grid">
                <a href="agregar.php" class="submod-link">
                    <span class="sl-icon" style="background:#eff6ff"><i class="fas fa-file-signature" style="color:#1F4E79"></i></span>
                    <span>Registro Radicador</span>
                </a>
                <a href="registro_auto.php" class="submod-link">
                    <span class="sl-icon" style="background:#eff6ff"><i class="fas fa-gavel" style="color:#2a6099"></i></span>
                    <span>Registro Autos</span>
                </a>
                <a href="tutelas.php" class="submod-link">
                    <span class="sl-icon" style="background:#fef2f2"><i class="fas fa-shield-alt" style="color:#dc2626"></i></span>
                    <span>Registro Tutelas</span>
                </a>
                <a href="incidentes.php" class="submod-link">
                    <span class="sl-icon" style="background:#fffbeb"><i class="fas fa-exclamation-triangle" style="color:#d97706"></i></span>
                    <span>Registro Incidentes</span>
                </a>
                <a href="impugnaciones.php" class="submod-link">
                    <span class="sl-icon" style="background:#f3e8ff"><i class="fas fa-hand-paper" style="color:#7c3aed"></i></span>
                    <span>Registro Impugnaciones</span>
                </a>
                <a href="civil2dainstancia.php" class="submod-link">
                    <span class="sl-icon" style="background:#eff6ff"><i class="fas fa-balance-scale" style="color:#1F4E79"></i></span>
                    <span>Civil 2da Instancia</span>
                </a>
                <a href="Otros_Asuntos.php" class="submod-link">
                    <span class="sl-icon" style="background:#f3f4f6"><i class="fas fa-folder" style="color:#6b7280"></i></span>
                    <span>Otros Asuntos</span>
                </a>
                <a href="consulta_incidentes.php" class="submod-link">
                    <span class="sl-icon" style="background:#fffbeb"><i class="fas fa-search" style="color:#d97706"></i></span>
                    <span>Consulta Incidentes</span>
                </a>
            </div>
        </div>

        <!-- ── PANEL: CONSULTAS ── -->
        <div class="submods-panel" id="panel-consultas">
            <div class="submods-head" style="background:linear-gradient(135deg,#0891b2,#0e7490)">
                <i class="fas fa-search"></i> Consultas — Tablas y búsqueda de procesos
            </div>
            <div class="submods-grid">
                <a href="Tabla_Radicador.php" class="submod-link">
                    <span class="sl-icon" style="background:#ecfeff"><i class="fas fa-table" style="color:#0891b2"></i></span>
                    <span>Tabla Radicador</span>
                </a>
                <a href="Tabla_Autos.php" class="submod-link">
                    <span class="sl-icon" style="background:#ecfeff"><i class="fas fa-gavel" style="color:#0891b2"></i></span>
                    <span>Tabla Autos</span>
                </a>
                <a href="Tabla_Tutelas.php" class="submod-link">
                    <span class="sl-icon" style="background:#fef2f2"><i class="fas fa-shield-alt" style="color:#dc2626"></i></span>
                    <span>Tabla Tutelas</span>
                </a>
                <a href="Tabla_Incidentes.php" class="submod-link">
                    <span class="sl-icon" style="background:#fffbeb"><i class="fas fa-exclamation-circle" style="color:#d97706"></i></span>
                    <span>Tabla Incidentes</span>
                </a>
                <a href="Tabla_Impugnaciones.php" class="submod-link">
                    <span class="sl-icon" style="background:#f3e8ff"><i class="fas fa-hand-paper" style="color:#7c3aed"></i></span>
                    <span>Tabla Impugnaciones</span>
                </a>
                <a href="Tabla_civil2dainstancia.php" class="submod-link">
                    <span class="sl-icon" style="background:#eff6ff"><i class="fas fa-balance-scale" style="color:#1F4E79"></i></span>
                    <span>Civil 2da Instancia</span>
                </a>
                <a href="Tabla_otros_asuntos.php" class="submod-link">
                    <span class="sl-icon" style="background:#f3f4f6"><i class="fas fa-folder-open" style="color:#6b7280"></i></span>
                    <span>Tabla Otros Asuntos</span>
                </a>
                <a href="consulta_proceso.php" class="submod-link">
                    <span class="sl-icon" style="background:#ecfeff"><i class="fas fa-search" style="color:#0891b2"></i></span>
                    <span>Consulta Proceso</span>
                </a>
            </div>
        </div>

        <!-- ── PANEL: ESTADÍSTICAS ── -->
        <div class="submods-panel" id="panel-estadisticas">
            <div class="submods-head" style="background:linear-gradient(135deg,#7c3aed,#6d28d9)">
                <i class="fas fa-chart-bar"></i> Estadísticas — Movimientos e indicadores
            </div>
            <div class="submods-grid">
                <a href="Formulario_Movimientos_impugnaciones.php" class="submod-link">
                    <span class="sl-icon" style="background:#f3e8ff"><i class="fas fa-hand-paper" style="color:#7c3aed"></i></span>
                    <span>Mov. Impugnaciones</span>
                </a>
                <a href="Formulario_Movimientos_incidentes.php" class="submod-link">
                    <span class="sl-icon" style="background:#fffbeb"><i class="fas fa-exclamation-triangle" style="color:#d97706"></i></span>
                    <span>Mov. Incidentes</span>
                </a>
                <a href="Formulario_Movimientos_Tutelas.php" class="submod-link">
                    <span class="sl-icon" style="background:#fef2f2"><i class="fas fa-shield-alt" style="color:#dc2626"></i></span>
                    <span>Mov. Tutelas</span>
                </a>
                <a href="cargar_reporte_segunda_instancia.php" class="submod-link">
                    <span class="sl-icon" style="background:#eff6ff"><i class="fas fa-upload" style="color:#1F4E79"></i></span>
                    <span>Reporte 2da Instancia</span>
                </a>
                <a href="cargar_reporte_primera_instancia.php" class="submod-link">
                    <span class="sl-icon" style="background:#eff6ff"><i class="fas fa-upload" style="color:#2a6099"></i></span>
                    <span>Primera Instancia</span>
                </a>
            </div>
        </div>

        <!-- ── PANEL: INFORMES ── -->
        <div class="submods-panel" id="panel-informes">
            <div class="submods-head" style="background:linear-gradient(135deg,#16a34a,#15803d)">
                <i class="fas fa-file-invoice"></i> Informes — Reportes y actuaciones
            </div>
            <div class="submods-grid">
                <a href="informe_Autos_diarios.php" class="submod-link">
                    <span class="sl-icon" style="background:#f0fdf4"><i class="fas fa-file-alt" style="color:#16a34a"></i></span>
                    <span>Autos Diarios</span>
                </a>
                <a href="informe_constitucionales.php" class="submod-link">
                    <span class="sl-icon" style="background:#f0fdfa"><i class="fas fa-file-invoice" style="color:#0f766e"></i></span>
                    <span>Constitucionales Diarios</span>
                </a>
                <a href="informe_procesos.php" class="submod-link">
                    <span class="sl-icon" style="background:#eff6ff"><i class="fas fa-clipboard-list" style="color:#1F4E79"></i></span>
                    <span>Actuaciones por Proceso</span>
                </a>
                <a href="informe_civil2dainstancia.php" class="submod-link">
                    <span class="sl-icon" style="background:#eff6ff"><i class="fas fa-balance-scale" style="color:#1F4E79"></i></span>
                    <span>Civil 2da Instancia</span>
                </a>
                <a href="radicador_filtros.php" class="submod-link">
                    <span class="sl-icon" style="background:#f0fdf4"><i class="fas fa-filter" style="color:#16a34a"></i></span>
                    <span>Radicador con Filtros</span>
                </a>
                <a href="informe_procesos_por_fecha.php" class="submod-link">
                    <span class="sl-icon" style="background:#f0fdfa"><i class="fas fa-calendar-alt" style="color:#0f766e"></i></span>
                    <span>Procesos por Fecha</span>
                </a>
            </div>
        </div>

        <!-- ── PANEL: DASHBOARDS ── -->
        <div class="submods-panel" id="panel-dashboards">
            <div class="submods-head" style="background:linear-gradient(135deg,#0f766e,#0891b2)">
                <i class="fas fa-chart-pie"></i> Dashboards — Visualizaciones
            </div>
            <div class="submods-grid">
                <a href="dashboard_juzgado.html" class="submod-link">
                    <span class="sl-icon" style="background:#f0fdf4"><i class="fas fa-chart-pie" style="color:#16a34a"></i></span>
                    <span>Dashboard Civil</span>
                </a>
                <a href="dashboard_constitucional.html" class="submod-link">
                    <span class="sl-icon" style="background:#f0fdfa"><i class="fas fa-chart-line" style="color:#0f766e"></i></span>
                    <span>Dashboard Constitucional</span>
                </a>
            </div>
        </div>

        <!-- ── PANEL: FILTROS ── -->
        <div class="submods-panel" id="panel-filtros">
            <div class="submods-head" style="background:linear-gradient(135deg,#374151,#1f2937)">
                <i class="fas fa-sliders-h"></i> Filtros — Herramientas de búsqueda avanzada
            </div>
            <div class="submods-grid">
                <a href="filtros.php" class="submod-link">
                    <span class="sl-icon" style="background:#f3f4f6"><i class="fas fa-sliders-h" style="color:#374151"></i></span>
                    <span>Filtros Avanzados</span>
                </a>
            </div>
        </div>

        <!-- Accesos rápidos completos -->
        <div class="sec-header">Todos los accesos</div>
        <div class="quick-panel">
            <div class="quick-panel-head"><i class="fas fa-th"></i> Índice completo del sistema</div>
            <div class="quick-list">
                <a href="agregar.php" class="quick-link">
                    <span class="ql-icon" style="background:#eff6ff"><i class="fas fa-plus" style="color:#1F4E79"></i></span> Registro Radicador
                </a>
                <a href="registro_auto.php" class="quick-link">
                    <span class="ql-icon" style="background:#eff6ff"><i class="fas fa-gavel" style="color:#1F4E79"></i></span> Registro Autos
                </a>
                <a href="tutelas.php" class="quick-link">
                    <span class="ql-icon" style="background:#fef2f2"><i class="fas fa-shield-alt" style="color:#dc2626"></i></span> Tutelas
                </a>
                <a href="incidentes.php" class="quick-link">
                    <span class="ql-icon" style="background:#fffbeb"><i class="fas fa-exclamation-triangle" style="color:#d97706"></i></span> Incidentes
                </a>
                <a href="impugnaciones.php" class="quick-link">
                    <span class="ql-icon" style="background:#f3e8ff"><i class="fas fa-hand-paper" style="color:#7c3aed"></i></span> Impugnaciones
                </a>
                <a href="civil2dainstancia.php" class="quick-link">
                    <span class="ql-icon" style="background:#eff6ff"><i class="fas fa-balance-scale" style="color:#1F4E79"></i></span> Civil 2da Instancia
                </a>
                <a href="Otros_Asuntos.php" class="quick-link">
                    <span class="ql-icon" style="background:#f3f4f6"><i class="fas fa-folder" style="color:#6b7280"></i></span> Otros Asuntos
                </a>
                <a href="consulta_proceso.php" class="quick-link">
                    <span class="ql-icon" style="background:#ecfeff"><i class="fas fa-search" style="color:#0891b2"></i></span> Consulta Proceso
                </a>
                <a href="Tabla_Radicador.php" class="quick-link">
                    <span class="ql-icon" style="background:#eff6ff"><i class="fas fa-table" style="color:#1F4E79"></i></span> Tabla Radicador
                </a>
                <a href="Tabla_Tutelas.php" class="quick-link">
                    <span class="ql-icon" style="background:#fef2f2"><i class="fas fa-table" style="color:#dc2626"></i></span> Tabla Tutelas
                </a>
                <a href="informe_Autos_diarios.php" class="quick-link">
                    <span class="ql-icon" style="background:#f0fdf4"><i class="fas fa-file-alt" style="color:#16a34a"></i></span> Autos Diarios
                </a>
                <a href="radicador_filtros.php" class="quick-link">
                    <span class="ql-icon" style="background:#f0fdf4"><i class="fas fa-filter" style="color:#16a34a"></i></span> Radicador Filtros
                </a>
                <a href="informe_constitucionales.php" class="quick-link">
                    <span class="ql-icon" style="background:#f0fdfa"><i class="fas fa-file-invoice" style="color:#0f766e"></i></span> Constitucionales
                </a>
                <a href="informe_procesos.php" class="quick-link">
                    <span class="ql-icon" style="background:#eff6ff"><i class="fas fa-clipboard-list" style="color:#1F4E79"></i></span> Actuaciones Proceso
                </a>
                <a href="filtros.php" class="quick-link">
                    <span class="ql-icon" style="background:#f3f4f6"><i class="fas fa-sliders-h" style="color:#374151"></i></span> Filtros avanzados
                </a>
            </div>
        </div>

    </div><!-- /content-area -->

</div><!-- /main-wrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Toggle panel de sub-módulos
    function togglePanel(panelId, card) {
        const panel = document.getElementById(panelId);
        const allPanels = document.querySelectorAll('.submods-panel');
        const allCards  = document.querySelectorAll('.modules-grid .mod-card');
        const isOpen = panel.classList.contains('open');

        // Cerrar todos
        allPanels.forEach(p => p.classList.remove('open'));
        allCards.forEach(c => c.classList.remove('active'));

        // Abrir el clickeado si estaba cerrado
        if (!isOpen) {
            panel.classList.add('open');
            card.classList.add('active');
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    // Toggle sidebar (móvil)
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('sidebarOverlay').classList.toggle('open');
    }

    // Toggle submenús sidebar
    function toggleNav(btn, subId) {
        const sub = document.getElementById(subId);
        const isOpen = sub.classList.contains('open');
        // Cerrar todos
        document.querySelectorAll('.nav-sub').forEach(s => s.classList.remove('open'));
        document.querySelectorAll('.nav-group-toggle').forEach(b => b.classList.remove('open'));
        // Abrir el clickeado si estaba cerrado
        if (!isOpen) {
            sub.classList.add('open');
            btn.classList.add('open');
        }
    }

    // Fecha y hora en tiempo real
    function actualizarReloj() {
        const now = new Date();
        const dias = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
        const meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
        const fechaEl = document.getElementById('fechaHoy');
        const horaEl  = document.getElementById('horaActual');
        if (fechaEl) fechaEl.textContent = `${dias[now.getDay()]}, ${now.getDate()} de ${meses[now.getMonth()]} ${now.getFullYear()}`;
        if (horaEl) {
            const h = String(now.getHours()).padStart(2,'0');
            const m = String(now.getMinutes()).padStart(2,'0');
            const s = String(now.getSeconds()).padStart(2,'0');
            horaEl.textContent = `${h}:${m}:${s}`;
        }
    }
    actualizarReloj();
    setInterval(actualizarReloj, 1000);
</script>
</body>
</html>
