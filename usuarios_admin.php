<?php
session_start();

// Protección: solo Administrador puede acceder
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php"); exit;
}
if ($_SESSION['rol'] !== 'Administrador') {
    header("Location: index.php"); exit;
}

// --- BD ---
$host = "localhost"; $db_user = "root"; $db_pass = ""; $db_name = "juzgado";
$conn = new mysqli($host, $db_user, $db_pass, $db_name);
$conn->set_charset("utf8");

// ── AUTO-MIGRACIÓN: agregar columnas si no existen ─────────
$cols = [];
$r = $conn->query("SHOW COLUMNS FROM usuarios");
while ($row = $r->fetch_assoc()) $cols[] = $row['Field'];

if (!in_array('rol', $cols)) {
    $conn->query("ALTER TABLE usuarios ADD COLUMN rol ENUM('Administrador','Juez','Secretario','Auxiliar','Sustanciador') NOT NULL DEFAULT 'Auxiliar' AFTER cargo");
    // Intentar poblar desde cargo
    $conn->query("UPDATE usuarios SET rol='Administrador' WHERE cargo='Administrador'");
    $conn->query("UPDATE usuarios SET rol='Juez'          WHERE cargo='JUEZ' OR cargo='Juez'");
    $conn->query("UPDATE usuarios SET rol='Secretario'    WHERE cargo='Secretario'");
    $conn->query("UPDATE usuarios SET rol='Auxiliar'      WHERE cargo='Auxiliar'");
    $conn->query("UPDATE usuarios SET rol='Sustanciador'  WHERE cargo='Sustanciador'");
}
if (!in_array('activo', $cols)) {
    $conn->query("ALTER TABLE usuarios ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER rol");
}
if (!in_array('estado_registro', $cols)) {
    $conn->query("ALTER TABLE usuarios ADD COLUMN estado_registro ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'aprobado' AFTER activo");
    $conn->query("UPDATE usuarios SET estado_registro='aprobado' WHERE activo=1");
}
if (!in_array('fecha_solicitud', $cols)) {
    $conn->query("ALTER TABLE usuarios ADD COLUMN fecha_solicitud DATETIME NULL AFTER estado_registro");
}

// Contar pendientes para badge
$total_pendientes = $conn->query("SELECT COUNT(*) as c FROM usuarios WHERE estado_registro='pendiente'")->fetch_assoc()['c'] ?? 0;

$msg = ''; $msg_tipo = '';

// ── ACCIONES POST ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // CREAR USUARIO
    if ($accion === 'crear') {
        $usuario  = trim($_POST['usuario']);
        $nombre   = trim($_POST['nombre']);
        $apellido = trim($_POST['apellido']);
        $correo   = trim($_POST['correo_electronico']);
        $telefono = trim($_POST['telefono']);
        $ciudad   = trim($_POST['ciudad']);
        $cargo    = trim($_POST['cargo']);
        $rol      = $_POST['rol'];
        $clave    = trim($_POST['clave']);
        $activo   = 1;

        // Validar correo institucional
        if (!str_ends_with($correo, '@cendoj.ramajudicial.gov.co')) {
            $msg = '🚫 El correo debe ser @cendoj.ramajudicial.gov.co'; $msg_tipo = 'error';
        } elseif (strlen($clave) < 6) {
            $msg = '⚠️ La contraseña debe tener al menos 6 caracteres.'; $msg_tipo = 'error';
        } else {
            // Verificar usuario/correo duplicado
            $chk = $conn->prepare("SELECT id FROM usuarios WHERE usuario=? OR correo_electronico=?");
            $chk->bind_param("ss", $usuario, $correo);
            $chk->execute();
            $chk->store_result();
            if ($chk->num_rows > 0) {
                $msg = '⚠️ El usuario o correo ya existe.'; $msg_tipo = 'error';
            } else {
                $hash = password_hash($clave, PASSWORD_BCRYPT);
                $ins = $conn->prepare("INSERT INTO usuarios (usuario, contraseña, nombre, apellido, correo_electronico, telefono, ciudad, cargo, rol, activo) VALUES (?,?,?,?,?,?,?,?,?,?)");
                $ins->bind_param("sssssssssi", $usuario, $hash, $nombre, $apellido, $correo, $telefono, $ciudad, $cargo, $rol, $activo);
                if ($ins->execute()) {
                    $msg = '✅ Usuario creado exitosamente.'; $msg_tipo = 'ok';
                } else {
                    $msg = '❌ Error al crear: ' . $conn->error; $msg_tipo = 'error';
                }
            }
        }
    }

    // EDITAR USUARIO
    if ($accion === 'editar') {
        $id       = (int)$_POST['id'];
        $nombre   = trim($_POST['nombre']);
        $apellido = trim($_POST['apellido']);
        $correo   = trim($_POST['correo_electronico']);
        $telefono = trim($_POST['telefono']);
        $ciudad   = trim($_POST['ciudad']);
        $cargo    = trim($_POST['cargo']);
        $rol      = $_POST['rol'];
        $activo   = (int)$_POST['activo'];
        $clave    = trim($_POST['clave']);

        if (!str_ends_with($correo, '@cendoj.ramajudicial.gov.co')) {
            $msg = '🚫 El correo debe ser @cendoj.ramajudicial.gov.co'; $msg_tipo = 'error';
        } else {
            if (!empty($clave)) {
                $hash = password_hash($clave, PASSWORD_BCRYPT);
                $upd = $conn->prepare("UPDATE usuarios SET nombre=?,apellido=?,correo_electronico=?,telefono=?,ciudad=?,cargo=?,rol=?,activo=?,contraseña=? WHERE id=?");
                $upd->bind_param("sssssssisi", $nombre,$apellido,$correo,$telefono,$ciudad,$cargo,$rol,$activo,$hash,$id);
            } else {
                $upd = $conn->prepare("UPDATE usuarios SET nombre=?,apellido=?,correo_electronico=?,telefono=?,ciudad=?,cargo=?,rol=?,activo=? WHERE id=?");
                $upd->bind_param("ssssssisi", $nombre,$apellido,$correo,$telefono,$ciudad,$cargo,$rol,$activo,$id);
            }
            if ($upd->execute()) {
                $msg = '✅ Usuario actualizado correctamente.'; $msg_tipo = 'ok';
            } else {
                $msg = '❌ Error al actualizar: ' . $conn->error; $msg_tipo = 'error';
            }
        }
    }

    // ELIMINAR
    if ($accion === 'eliminar') {
        $id = (int)$_POST['id'];
        // No se puede eliminar a sí mismo
        $self = $conn->query("SELECT usuario FROM usuarios WHERE id=$id")->fetch_assoc();
        if ($self && $self['usuario'] === $_SESSION['usuario']) {
            $msg = '⚠️ No puedes eliminar tu propia cuenta.'; $msg_tipo = 'error';
        } else {
            $conn->query("DELETE FROM usuarios WHERE id=$id");
            $msg = '✅ Usuario eliminado.'; $msg_tipo = 'ok';
        }
    }

    // TOGGLE ACTIVO
    if ($accion === 'toggle_activo') {
        $id = (int)$_POST['id'];
        $nuevo = (int)$_POST['nuevo_estado'];
        $conn->query("UPDATE usuarios SET activo=$nuevo WHERE id=$id");
        $msg = $nuevo ? '✅ Usuario activado.' : '⚠️ Usuario desactivado.';
        $msg_tipo = $nuevo ? 'ok' : 'warn';
    }

    // APROBAR solicitud pendiente
    if ($accion === 'aprobar') {
        $id = (int)$_POST['id'];
        $conn->query("UPDATE usuarios SET activo=1, estado_registro='aprobado' WHERE id=$id");
        // Notificar al funcionario
        $u = $conn->query("SELECT nombre, correo_electronico FROM usuarios WHERE id=$id")->fetch_assoc();
        if ($u) {
            $asunto = "✅ Acceso aprobado — Sistema Judicial";
            $cuerpo = "<html><body style='font-family:Arial,sans-serif;padding:20px'>
              <div style='max-width:500px;margin:auto;background:#fff;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.08);overflow:hidden'>
                <div style='background:#1F4E79;padding:20px 24px'>
                  <h2 style='color:#fff;margin:0;font-size:17px'>⚖ Sistema Judicial — Juzgado</h2>
                </div>
                <div style='padding:24px'>
                  <p>Hola <strong>{$u['nombre']}</strong>,</p>
                  <p style='margin-top:10px'>Tu solicitud de acceso ha sido <strong style='color:#16a34a'>APROBADA</strong>.</p>
                  <p style='margin-top:8px'>Ya puedes ingresar al sistema con tu usuario y contraseña registrados.</p>
                  <div style='margin-top:20px;text-align:center'>
                    <a href='http://{$_SERVER['HTTP_HOST']}" . dirname($_SERVER['PHP_SELF']) . "/login.php'
                       style='background:#1F4E79;color:#fff;padding:11px 24px;border-radius:8px;text-decoration:none;font-weight:700'>
                      Ir al sistema
                    </a>
                  </div>
                </div>
              </div>
            </body></html>";
            $headers = "MIME-Version: 1.0
Content-type: text/html; charset=UTF-8
From: Sistema Judicial <no-reply@juzgado.gov.co>
";
            @mail($u['correo_electronico'], $asunto, $cuerpo, $headers);
        }
        $msg = '✅ Solicitud aprobada. El funcionario ya puede ingresar al sistema.'; $msg_tipo = 'ok';
    }

    // RECHAZAR solicitud pendiente
    if ($accion === 'rechazar') {
        $id = (int)$_POST['id'];
        $motivo = trim($_POST['motivo'] ?? 'Sin motivo especificado');
        $conn->query("UPDATE usuarios SET activo=0, estado_registro='rechazado' WHERE id=$id");
        $u = $conn->query("SELECT nombre, correo_electronico FROM usuarios WHERE id=$id")->fetch_assoc();
        if ($u) {
            $asunto = "❌ Solicitud de acceso rechazada — Sistema Judicial";
            $cuerpo = "<html><body style='font-family:Arial,sans-serif;padding:20px'>
              <div style='max-width:500px;margin:auto;background:#fff;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.08);overflow:hidden'>
                <div style='background:#1F4E79;padding:20px 24px'>
                  <h2 style='color:#fff;margin:0;font-size:17px'>⚖ Sistema Judicial — Juzgado</h2>
                </div>
                <div style='padding:24px'>
                  <p>Hola <strong>{$u['nombre']}</strong>,</p>
                  <p style='margin-top:10px'>Tu solicitud de acceso ha sido <strong style='color:#dc2626'>RECHAZADA</strong>.</p>
                  <p style='margin-top:8px'><strong>Motivo:</strong> $motivo</p>
                  <p style='margin-top:8px;color:#6b7280'>Para más información contacta al administrador del sistema.</p>
                </div>
              </div>
            </body></html>";
            $headers = "MIME-Version: 1.0
Content-type: text/html; charset=UTF-8
From: Sistema Judicial <no-reply@juzgado.gov.co>
";
            @mail($u['correo_electronico'], $asunto, $cuerpo, $headers);
        }
        $msg = '⚠️ Solicitud rechazada. Se notificó al funcionario.'; $msg_tipo = 'warn';
    }
}

// ── CARGAR USUARIOS ──────────────────────────────────────
$buscar = trim($_GET['q'] ?? '');
$filtro_rol = $_GET['rol'] ?? '';
$sql = "SELECT * FROM usuarios WHERE 1=1";
if ($buscar) $sql .= " AND (nombre LIKE '%$buscar%' OR apellido LIKE '%$buscar%' OR usuario LIKE '%$buscar%' OR correo_electronico LIKE '%$buscar%')";
if ($filtro_rol) $sql .= " AND rol='$filtro_rol'";
$sql .= " ORDER BY fecha_registro DESC";
$usuarios = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$roles = ['Administrador','Juez','Secretario','Auxiliar','Sustanciador'];
$rol_colores = [
    'Administrador' => ['bg'=>'#fef2f2','color'=>'#dc2626','icon'=>'fa-crown'],
    'Juez'          => ['bg'=>'#eff6ff','color'=>'#1F4E79','icon'=>'fa-balance-scale'],
    'Secretario'    => ['bg'=>'#f0fdf4','color'=>'#16a34a','icon'=>'fa-user-tie'],
    'Auxiliar'      => ['bg'=>'#fffbeb','color'=>'#d97706','icon'=>'fa-user'],
    'Sustanciador'  => ['bg'=>'#f3e8ff','color'=>'#7c3aed','icon'=>'fa-file-signature'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestión de Usuarios — Juzgado</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --azul:#1F4E79; --azul2:#2a6099; --azul-lt:#4a90d9;
      --azul-bg:#eff6ff; --oscuro:#0f1e2e; --sidebar-w:265px;
      --verde:#16a34a; --rojo:#dc2626; --gris:#6b7280;
      --borde:#e5e7eb; --bg:#f8fafc; --blanco:#ffffff;
      --radio:10px; --sombra:0 1px 3px rgba(0,0,0,.06),0 4px 16px rgba(0,0,0,.04);
    }
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body { font-family:'Plus Jakarta Sans',sans-serif; background:var(--bg); color:#111827; font-size:14px; }

    /* SIDEBAR igual al index */
    .sidebar {
      position:fixed; top:0; left:0; width:var(--sidebar-w); height:100vh;
      background:var(--oscuro); display:flex; flex-direction:column; z-index:200;
      border-right:1px solid rgba(255,255,255,.04);
    }
    .sidebar-brand { padding:18px 16px 14px; border-bottom:1px solid rgba(255,255,255,.07); }
    .sidebar-logo { display:flex; align-items:center; gap:11px; text-decoration:none; }
    .sidebar-logo-icon {
      width:38px; height:38px; border-radius:9px;
      background:linear-gradient(135deg,var(--azul),var(--azul2));
      display:flex; align-items:center; justify-content:center;
      font-size:.95rem; color:#fff; flex-shrink:0;
    }
    .sidebar-logo-title { font-size:.82rem; font-weight:800; color:#fff; }
    .sidebar-logo-sub { font-size:.6rem; color:var(--azul-lt); letter-spacing:.06em; }
    .sidebar-nav { flex:1; overflow-y:auto; padding:12px 0; }
    .nav-group-label { font-size:.58rem; letter-spacing:.14em; text-transform:uppercase; color:rgba(255,255,255,.22); padding:14px 18px 5px; font-weight:700; }
    .nav-item-link {
      display:flex; align-items:center; gap:10px; padding:8px 14px 8px 16px;
      color:rgba(255,255,255,.5); text-decoration:none; font-size:.8rem; font-weight:500;
      border-left:2px solid transparent; transition:all .15s;
    }
    .nav-item-link .nav-icon { width:28px; height:28px; display:flex; align-items:center; justify-content:center; border-radius:7px; font-size:.78rem; }
    .nav-item-link:hover { color:rgba(255,255,255,.85); background:rgba(255,255,255,.05); border-left-color:rgba(255,255,255,.18); }
    .nav-item-link.active { color:#fff; background:rgba(74,144,217,.12); border-left-color:var(--azul-lt); }
    .nav-item-link.active .nav-icon { background:rgba(74,144,217,.18); color:var(--azul-lt); }
    .sidebar-footer { padding:12px; border-top:1px solid rgba(255,255,255,.06); }
    .btn-logout { display:flex; align-items:center; gap:9px; color:rgba(255,255,255,.38); font-size:.78rem; text-decoration:none; padding:9px 12px; border-radius:8px; transition:all .15s; width:100%; font-weight:500; background:none; border:none; cursor:pointer; }
    .btn-logout:hover { background:rgba(220,38,38,.15); color:#f87171; }

    /* MAIN */
    .main-wrap { margin-left:var(--sidebar-w); min-height:100vh; display:flex; flex-direction:column; }
    .topbar {
      background:var(--blanco); border-bottom:1px solid var(--borde); padding:0 26px;
      height:56px; display:flex; align-items:center; justify-content:space-between;
      position:sticky; top:0; z-index:100;
    }
    .tb-breadcrumb { display:flex; align-items:center; gap:6px; font-size:.78rem; }
    .tb-breadcrumb span { color:var(--gris); }
    .tb-breadcrumb strong { color:#111827; font-weight:700; }
    .tb-badge { display:flex; align-items:center; gap:5px; background:var(--azul-bg); color:var(--azul); font-size:.7rem; font-weight:700; padding:4px 11px; border-radius:50px; border:1px solid rgba(31,78,121,.12); }
    .content-area { padding:24px 28px; flex:1; }
    .page-header { background:var(--blanco); border-bottom:1px solid var(--borde); padding:22px 28px; }
    .ph-title { font-size:1.3rem; font-weight:800; color:#111827; letter-spacing:-.02em; }
    .ph-sub { font-size:.78rem; color:var(--gris); margin-top:4px; }

    /* TOOLBAR */
    .toolbar {
      display:flex; align-items:center; gap:10px; flex-wrap:wrap;
      margin-bottom:18px;
    }
    .search-wrap { position:relative; flex:1; min-width:220px; }
    .search-wrap i { position:absolute; left:11px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:.8rem; }
    .search-input {
      width:100%; padding:8px 12px 8px 34px; border:1.5px solid var(--borde);
      border-radius:8px; font-family:inherit; font-size:.82rem; outline:none;
      transition:border-color .15s;
    }
    .search-input:focus { border-color:var(--azul); }
    .select-filtro {
      padding:8px 12px; border:1.5px solid var(--borde); border-radius:8px;
      font-family:inherit; font-size:.82rem; outline:none; background:#fff; cursor:pointer;
    }
    .btn-primary-custom {
      display:flex; align-items:center; gap:7px;
      padding:8px 16px; background:linear-gradient(135deg,var(--azul),var(--azul2));
      color:#fff; border:none; border-radius:8px; font-family:inherit;
      font-size:.82rem; font-weight:700; cursor:pointer; transition:opacity .15s;
      text-decoration:none; white-space:nowrap;
    }
    .btn-primary-custom:hover { opacity:.9; color:#fff; }

    /* STATS CARDS */
    .stats-row { display:grid; grid-template-columns:repeat(5,1fr); gap:12px; margin-bottom:20px; }
    @media(max-width:900px){ .stats-row { grid-template-columns:repeat(3,1fr); } }
    .stat-card {
      background:var(--blanco); border:1px solid var(--borde); border-radius:var(--radio);
      padding:14px 16px; display:flex; align-items:center; gap:12px;
    }
    .stat-icon { width:38px; height:38px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:.9rem; flex-shrink:0; }
    .stat-num { font-size:1.3rem; font-weight:800; color:#111827; line-height:1; }
    .stat-label { font-size:.68rem; color:var(--gris); margin-top:2px; }

    /* TABLA */
    .table-card { background:var(--blanco); border:1px solid var(--borde); border-radius:var(--radio); overflow:hidden; box-shadow:var(--sombra); }
    .table-head-row { padding:12px 18px; border-bottom:1px solid var(--borde); display:flex; align-items:center; justify-content:space-between; }
    .table-head-row span { font-size:.76rem; font-weight:800; color:#111827; }
    table { width:100%; border-collapse:collapse; }
    thead th { padding:10px 14px; font-size:.68rem; font-weight:700; color:var(--gris); text-transform:uppercase; letter-spacing:.06em; border-bottom:1px solid var(--borde); text-align:left; background:#fafafa; }
    tbody tr { border-bottom:1px solid #f3f4f6; transition:background .1s; }
    tbody tr:hover { background:#fafafa; }
    tbody td { padding:12px 14px; font-size:.8rem; color:#374151; vertical-align:middle; }
    .user-avatar {
      width:34px; height:34px; border-radius:50%; background:linear-gradient(135deg,var(--azul),var(--azul-lt));
      display:flex; align-items:center; justify-content:center; color:#fff; font-size:.78rem; font-weight:800; flex-shrink:0;
    }
    .user-name { font-weight:700; color:#111827; font-size:.82rem; }
    .user-login { font-size:.7rem; color:var(--gris); }
    .correo-tag { font-size:.72rem; color:var(--azul); }

    .rol-badge {
      display:inline-flex; align-items:center; gap:5px;
      padding:3px 10px; border-radius:50px; font-size:.68rem; font-weight:700;
    }
    .badge-activo   { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; }
    .badge-inactivo { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; }

    .btn-action {
      padding:5px 10px; border-radius:7px; font-size:.72rem; font-weight:600;
      border:1px solid var(--borde); background:#fff; cursor:pointer;
      transition:all .12s; display:inline-flex; align-items:center; gap:4px;
      text-decoration:none; color:#374151;
    }
    .btn-action:hover { border-color:var(--azul); color:var(--azul); background:var(--azul-bg); }
    .btn-action.danger:hover { border-color:var(--rojo); color:var(--rojo); background:#fef2f2; }

    /* MODAL */
    .modal-overlay {
      display:none; position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:500;
      align-items:center; justify-content:center;
    }
    .modal-overlay.open { display:flex; }
    .modal-box {
      background:#fff; border-radius:14px; width:100%; max-width:600px; max-height:90vh;
      overflow-y:auto; box-shadow:0 20px 60px rgba(0,0,0,.25);
      animation:modalIn .22s ease;
    }
    @keyframes modalIn { from{opacity:0;transform:scale(.96)} to{opacity:1;transform:scale(1)} }
    .modal-header {
      padding:20px 24px 16px; border-bottom:1px solid var(--borde);
      display:flex; align-items:center; justify-content:space-between;
    }
    .modal-title { font-size:1rem; font-weight:800; color:#111827; }
    .modal-close { background:none; border:none; font-size:1.1rem; color:var(--gris); cursor:pointer; padding:4px; }
    .modal-body { padding:24px; }
    .form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px; }
    .form-group { display:flex; flex-direction:column; gap:5px; }
    .form-group label { font-size:.72rem; font-weight:700; color:#374151; }
    .form-control-custom {
      padding:9px 12px; border:1.5px solid var(--borde); border-radius:8px;
      font-family:inherit; font-size:.82rem; outline:none; transition:border-color .15s;
    }
    .form-control-custom:focus { border-color:var(--azul); box-shadow:0 0 0 3px rgba(31,78,121,.08); }
    .correo-hint { font-size:.65rem; color:var(--gris); margin-top:3px; }
    .correo-hint.ok { color:var(--verde); }
    .correo-hint.bad { color:var(--rojo); }
    .modal-footer { padding:16px 24px; border-top:1px solid var(--borde); display:flex; justify-content:flex-end; gap:10px; }
    .btn-cancel { padding:9px 18px; border:1.5px solid var(--borde); border-radius:8px; font-family:inherit; font-size:.82rem; font-weight:600; background:#fff; cursor:pointer; }
    .btn-save { padding:9px 20px; background:linear-gradient(135deg,var(--azul),var(--azul2)); color:#fff; border:none; border-radius:8px; font-family:inherit; font-size:.82rem; font-weight:700; cursor:pointer; }

    /* Alerta */
    .alert-banner {
      padding:11px 16px; border-radius:9px; margin-bottom:18px;
      font-size:.78rem; font-weight:600; display:flex; align-items:center; gap:8px;
    }
    .alert-ok   { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; }
    .alert-error{ background:#fef2f2; color:#dc2626; border:1px solid #fecaca; }
    .alert-warn { background:#fffbeb; color:#d97706; border:1px solid #fde68a; }

    .empty-state { text-align:center; padding:48px; color:var(--gris); }
    .empty-state i { font-size:2.5rem; opacity:.25; margin-bottom:12px; }
  </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <a href="index.php" class="sidebar-logo">
      <div class="sidebar-logo-icon"><i class="fas fa-balance-scale"></i></div>
      <div>
        <div class="sidebar-logo-title">Juzgado 3° Civil</div>
        <div class="sidebar-logo-sub">Circuito Montería</div>
      </div>
    </a>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-group-label">General</div>
    <a href="index.php" class="nav-item-link">
      <span class="nav-icon"><i class="fas fa-home"></i></span> Inicio
    </a>
    <div class="nav-group-label">Administración</div>
    <a href="usuarios_admin.php" class="nav-item-link active">
      <span class="nav-icon"><i class="fas fa-users-cog"></i></span> Gestión de Usuarios
    </a>
  </nav>
  <div class="sidebar-footer">
    <a href="cerrar_sesion.php" class="btn-logout">
      <span style="width:28px;height:28px;display:flex;align-items:center;justify-content:center;border-radius:7px">
        <i class="fas fa-sign-out-alt"></i>
      </span> Cerrar sesión
    </a>
  </div>
</aside>

<!-- MAIN -->
<div class="main-wrap">
  <header class="topbar">
    <div class="tb-breadcrumb">
      <span>Administración</span>
      <i class="fas fa-chevron-right" style="font-size:.55rem;color:#d1d5db"></i>
      <strong>Gestión de Usuarios</strong>
    </div>
    <div style="display:flex;align-items:center;gap:10px">
      <span class="tb-badge"><i class="fas fa-user-shield" style="font-size:.65rem"></i> <?= htmlspecialchars($_SESSION['rol']) ?></span>
      <span style="font-size:.78rem;color:var(--gris)"><?= htmlspecialchars($_SESSION['nombre'] ?? $_SESSION['usuario']) ?></span>
    </div>
  </header>

  <div class="page-header">
    <div class="ph-title"><i class="fas fa-users-cog" style="color:var(--azul);margin-right:8px"></i>Gestión de Usuarios y Roles</div>
    <div class="ph-sub">Administra los funcionarios del Juzgado Tercero Civil del Circuito — Solo se permiten correos @cendoj.ramajudicial.gov.co</div>
  </div>

  <div class="content-area">

    <?php if ($msg): ?>
      <div class="alert-banner alert-<?= $msg_tipo === 'ok' ? 'ok' : ($msg_tipo === 'warn' ? 'warn' : 'error') ?>">
        <i class="fas <?= $msg_tipo==='ok' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
        <?= htmlspecialchars($msg) ?>
      </div>
    <?php endif; ?>

    <!-- ESTADÍSTICAS -->
    <?php
      $total   = count($usuarios);
      $activos = count(array_filter($usuarios, fn($u) => ($u['activo'] ?? 1)));
      $por_rol = array_count_values(array_column(array_map(fn($u) => ['rol' => $u['rol'] ?? 'Auxiliar'], $usuarios), 'rol'));
    ?>
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-icon" style="background:#eff6ff"><i class="fas fa-users" style="color:#1F4E79"></i></div>
        <div><div class="stat-num"><?= $total ?></div><div class="stat-label">Total usuarios</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#f0fdf4"><i class="fas fa-user-check" style="color:#16a34a"></i></div>
        <div><div class="stat-num"><?= $activos ?></div><div class="stat-label">Activos</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#fef2f2"><i class="fas fa-crown" style="color:#dc2626"></i></div>
        <div><div class="stat-num"><?= $por_rol['Administrador'] ?? 0 ?></div><div class="stat-label">Administradores</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#eff6ff"><i class="fas fa-balance-scale" style="color:#1F4E79"></i></div>
        <div><div class="stat-num"><?= $por_rol['Juez'] ?? 0 ?></div><div class="stat-label">Jueces</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#f3e8ff"><i class="fas fa-user-tie" style="color:#7c3aed"></i></div>
        <div><div class="stat-num"><?= ($por_rol['Secretario']??0)+($por_rol['Auxiliar']??0)+($por_rol['Sustanciador']??0) ?></div><div class="stat-label">Funcionarios</div></div>
      </div>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar">
      <form method="GET" style="display:contents">
        <div class="search-wrap">
          <i class="fas fa-search"></i>
          <input type="text" name="q" class="search-input" placeholder="Buscar por nombre, usuario o correo..." value="<?= htmlspecialchars($buscar) ?>">
        </div>
        <select name="rol" class="select-filtro" onchange="this.form.submit()">
          <option value="">Todos los roles</option>
          <?php foreach($roles as $r): ?>
            <option value="<?= $r ?>" <?= $filtro_rol===$r?'selected':'' ?>><?= $r ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primary-custom" style="background:linear-gradient(135deg,#374151,#4b5563)">
          <i class="fas fa-filter"></i> Filtrar
        </button>
      </form>
      <button class="btn-primary-custom" onclick="abrirModalCrear()">
        <i class="fas fa-user-plus"></i> Nuevo Usuario
      </button>
    </div>

    <!-- TABLA -->
    <div class="table-card">
      <div class="table-head-row">
        <span><i class="fas fa-list" style="color:var(--azul);margin-right:6px"></i>Funcionarios registrados</span>
        <span style="font-size:.72rem;color:var(--gris)"><?= count($usuarios) ?> resultado(s)</span>
      </div>
      <?php if (empty($usuarios)): ?>
        <div class="empty-state">
          <i class="fas fa-users-slash"></i>
          <div style="font-weight:700;color:#374151;margin-bottom:6px">Sin resultados</div>
          <div style="font-size:.78rem">No hay usuarios que coincidan con los filtros aplicados.</div>
        </div>
      <?php else: ?>
      <div style="overflow-x:auto">
        <table>
          <thead>
            <tr>
              <th>Funcionario</th>
              <th>Correo institucional</th>
              <th>Rol</th>
              <th>Cargo</th>
              <th>Estado</th>
              <th>Registrado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($usuarios as $u):
              $u_rol    = $u['rol']    ?? 'Auxiliar';
              $u_activo = $u['activo'] ?? 1;
              $iniciales = strtoupper(substr($u['nombre']??'?',0,1).substr($u['apellido']??'',0,1));
              $rc = $rol_colores[$u_rol] ?? ['bg'=>'#f3f4f6','color'=>'#374151','icon'=>'fa-user'];
            ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px">
                  <div class="user-avatar"><?= $iniciales ?></div>
                  <div>
                    <div class="user-name"><?= htmlspecialchars($u['nombre'].' '.$u['apellido']) ?></div>
                    <div class="user-login">@<?= htmlspecialchars($u['usuario']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="correo-tag"><i class="fas fa-envelope" style="margin-right:4px;opacity:.6"></i><?= htmlspecialchars($u['correo_electronico']) ?></span></td>
              <td>
                <span class="rol-badge" style="background:<?= $rc['bg'] ?>;color:<?= $rc['color'] ?>;border:1px solid <?= $rc['color'] ?>30">
                  <i class="fas <?= $rc['icon'] ?>"></i> <?= $u_rol ?>
                </span>
              </td>
              <td style="font-size:.75rem;color:var(--gris)"><?= htmlspecialchars($u['cargo']??'—') ?></td>
              <td>
                <span class="rol-badge <?= $u_activo ? 'badge-activo' : 'badge-inactivo' ?>">
                  <i class="fas <?= $u_activo ? 'fa-circle' : 'fa-ban' ?>" style="font-size:.5rem"></i>
                  <?= $u_activo ? 'Activo' : 'Inactivo' ?>
                </span>
              </td>
              <td style="font-size:.72rem;color:var(--gris)"><?= date('d/m/Y', strtotime($u['fecha_registro'])) ?></td>
              <td>
                <div style="display:flex;gap:5px;flex-wrap:wrap">
                  <button class="btn-action" onclick='abrirModalEditar(<?= json_encode($u) ?>)'>
                    <i class="fas fa-edit"></i> Editar
                  </button>
                  <!-- Toggle activo -->
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="accion" value="toggle_activo">
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <input type="hidden" name="nuevo_estado" value="<?= $u_activo ? 0 : 1 ?>">
                    <button type="submit" class="btn-action <?= $u_activo ? 'danger' : '' ?>"
                      onclick="return confirm('<?= $u_activo ? 'Desactivar' : 'Activar' ?> este usuario?')">
                      <i class="fas <?= $u_activo ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                      <?= $u_activo ? 'Desactivar' : 'Activar' ?>
                    </button>
                  </form>
                  <?php if ($u['usuario'] !== $_SESSION['usuario']): ?>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <button type="submit" class="btn-action danger"
                      onclick="return confirm('¿Eliminar permanentemente a <?= htmlspecialchars($u['nombre']) ?>?')">
                      <i class="fas fa-trash"></i>
                    </button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

  </div><!-- /content-area -->
</div><!-- /main-wrap -->

<!-- ═══ MODAL CREAR ═══ -->
<div class="modal-overlay" id="modalCrear">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title"><i class="fas fa-user-plus" style="color:var(--azul);margin-right:8px"></i>Nuevo Funcionario</span>
      <button class="modal-close" onclick="cerrarModal('modalCrear')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="accion" value="crear">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label>Nombre *</label>
            <input type="text" name="nombre" class="form-control-custom" placeholder="Nombres" required>
          </div>
          <div class="form-group">
            <label>Apellido *</label>
            <input type="text" name="apellido" class="form-control-custom" placeholder="Apellidos" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Usuario *</label>
            <input type="text" name="usuario" class="form-control-custom" placeholder="ej: jperez" required>
          </div>
          <div class="form-group">
            <label>Contraseña *</label>
            <input type="password" name="clave" class="form-control-custom" placeholder="Mínimo 6 caracteres" required minlength="6">
          </div>
        </div>
        <div class="form-group" style="margin-bottom:14px">
          <label>Correo institucional *</label>
          <input type="email" name="correo_electronico" id="correoCrear" class="form-control-custom"
                 placeholder="usuario@cendoj.ramajudicial.gov.co" required
                 oninput="validarCorreo(this,'hintCrear')">
          <div class="correo-hint" id="hintCrear">Debe terminar en @cendoj.ramajudicial.gov.co</div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Rol *</label>
            <select name="rol" class="form-control-custom" required>
              <?php foreach($roles as $r): ?>
                <option value="<?= $r ?>"><?= $r ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Cargo</label>
            <input type="text" name="cargo" class="form-control-custom" placeholder="Ej: Juez Civil">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Teléfono</label>
            <input type="text" name="telefono" class="form-control-custom" placeholder="3001234567">
          </div>
          <div class="form-group">
            <label>Ciudad</label>
            <input type="text" name="ciudad" class="form-control-custom" placeholder="Montería" value="Montería">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" onclick="cerrarModal('modalCrear')">Cancelar</button>
        <button type="submit" class="btn-save"><i class="fas fa-save" style="margin-right:5px"></i>Crear usuario</button>
      </div>
    </form>
  </div>
</div>

<!-- ═══ MODAL EDITAR ═══ -->
<div class="modal-overlay" id="modalEditar">
  <div class="modal-box">
    <div class="modal-header">
      <span class="modal-title"><i class="fas fa-user-edit" style="color:var(--azul);margin-right:8px"></i>Editar Funcionario</span>
      <button class="modal-close" onclick="cerrarModal('modalEditar')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="accion" value="editar">
      <input type="hidden" name="id" id="editId">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label>Nombre *</label>
            <input type="text" name="nombre" id="editNombre" class="form-control-custom" required>
          </div>
          <div class="form-group">
            <label>Apellido *</label>
            <input type="text" name="apellido" id="editApellido" class="form-control-custom" required>
          </div>
        </div>
        <div class="form-group" style="margin-bottom:14px">
          <label>Usuario</label>
          <input type="text" id="editUsuarioLabel" class="form-control-custom" disabled style="background:#f3f4f6;color:var(--gris)">
        </div>
        <div class="form-group" style="margin-bottom:14px">
          <label>Correo institucional *</label>
          <input type="email" name="correo_electronico" id="editCorreo" class="form-control-custom" required
                 oninput="validarCorreo(this,'hintEditar')">
          <div class="correo-hint" id="hintEditar"></div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Rol *</label>
            <select name="rol" id="editRol" class="form-control-custom" required>
              <?php foreach($roles as $r): ?>
                <option value="<?= $r ?>"><?= $r ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Estado</label>
            <select name="activo" id="editActivo" class="form-control-custom">
              <option value="1">Activo</option>
              <option value="0">Inactivo</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Cargo</label>
            <input type="text" name="cargo" id="editCargo" class="form-control-custom">
          </div>
          <div class="form-group">
            <label>Teléfono</label>
            <input type="text" name="telefono" id="editTelefono" class="form-control-custom">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Ciudad</label>
            <input type="text" name="ciudad" id="editCiudad" class="form-control-custom">
          </div>
          <div class="form-group">
            <label>Nueva contraseña <span style="font-weight:400;color:var(--gris)">(dejar vacío para no cambiar)</span></label>
            <input type="password" name="clave" class="form-control-custom" placeholder="••••••••" minlength="6">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-cancel" onclick="cerrarModal('modalEditar')">Cancelar</button>
        <button type="submit" class="btn-save"><i class="fas fa-save" style="margin-right:5px"></i>Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

<script>
function abrirModalCrear() {
  document.getElementById('modalCrear').classList.add('open');
}
function abrirModalEditar(u) {
  document.getElementById('editId').value       = u.id;
  document.getElementById('editNombre').value   = u.nombre  || '';
  document.getElementById('editApellido').value = u.apellido || '';
  document.getElementById('editCorreo').value   = u.correo_electronico || '';
  document.getElementById('editRol').value      = u.rol    || 'Auxiliar';
  document.getElementById('editActivo').value   = (u.activo !== undefined && u.activo !== null) ? u.activo : 1;
  document.getElementById('editCargo').value    = u.cargo   || '';
  document.getElementById('editTelefono').value = u.telefono || '';
  document.getElementById('editCiudad').value   = u.ciudad  || '';
  document.getElementById('editUsuarioLabel').value = u.usuario || '';
  validarCorreo(document.getElementById('editCorreo'), 'hintEditar');
  document.getElementById('modalEditar').classList.add('open');
}
function cerrarModal(id) {
  document.getElementById(id).classList.remove('open');
}
// Cerrar al hacer clic fuera
document.querySelectorAll('.modal-overlay').forEach(m => {
  m.addEventListener('click', function(e){ if(e.target===this) this.classList.remove('open'); });
});
function validarCorreo(input, hintId) {
  const hint = document.getElementById(hintId);
  if (input.value.endsWith('@cendoj.ramajudicial.gov.co')) {
    hint.textContent = '✓ Correo institucional válido';
    hint.className = 'correo-hint ok';
  } else if (input.value.length > 5) {
    hint.textContent = '✗ Debe terminar en @cendoj.ramajudicial.gov.co';
    hint.className = 'correo-hint bad';
  } else {
    hint.textContent = 'Debe terminar en @cendoj.ramajudicial.gov.co';
    hint.className = 'correo-hint';
  }
}
</script>
<!-- Modal rechazar -->
<div id="modalRechazar" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:9999;align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:14px;padding:28px;width:420px;box-shadow:0 20px 60px rgba(0,0,0,.25)">
    <h3 style="font-size:1rem;font-weight:800;color:#111827;margin-bottom:6px">❌ Rechazar solicitud</h3>
    <p id="rechazarNombre" style="font-size:.82rem;color:#6b7280;margin-bottom:16px"></p>
    <form method="POST">
      <input type="hidden" name="accion" value="rechazar">
      <input type="hidden" name="id" id="rechazarId">
      <label style="font-size:.72rem;font-weight:700;color:#374151;display:block;margin-bottom:5px">Motivo del rechazo</label>
      <textarea name="motivo" rows="3"
        style="width:100%;padding:10px;border:1.5px solid #e5e7eb;border-radius:8px;font-family:inherit;font-size:.83rem;resize:none;outline:none"
        placeholder="Explique brevemente el motivo..."></textarea>
      <div style="display:flex;gap:10px;margin-top:16px;justify-content:flex-end">
        <button type="button" onclick="cerrarRechazar()"
          style="padding:9px 18px;border:1.5px solid #e5e7eb;border-radius:8px;background:#fff;font-size:.83rem;font-weight:600;cursor:pointer">
          Cancelar
        </button>
        <button type="submit"
          style="padding:9px 18px;background:#dc2626;color:#fff;border:none;border-radius:8px;font-size:.83rem;font-weight:700;cursor:pointer">
          Confirmar rechazo
        </button>
      </div>
    </form>
  </div>
</div>
<script>
function rechazar(id, nombre) {
  document.getElementById('rechazarId').value = id;
  document.getElementById('rechazarNombre').textContent = 'Funcionario: ' + nombre;
  const m = document.getElementById('modalRechazar');
  m.style.display = 'flex';
}
function cerrarRechazar() {
  document.getElementById('modalRechazar').style.display = 'none';
}
</script>
</body>
</html>
