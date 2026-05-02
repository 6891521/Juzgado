<?php
session_start();

$mensaje = '';
$tipo_msg = 'danger';

// --- CONFIGURACIÓN BD ---
$host    = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "juzgado";

$conexion = new mysqli($host, $db_user, $db_pass, $db_name);
$conexion->set_charset("utf8");
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario']);
    $clave   = trim($_POST['contrasena']);

    // Caso especial root (desarrollo)
    if ($usuario === 'root' && $clave === '') {
        $_SESSION['usuario'] = $usuario;
        $_SESSION['rol']     = 'Administrador';
        $_SESSION['nombre']  = 'Administrador Root';
        header("Location: index.php");
        exit;
    }

    // Consulta incluyendo correo, rol y estado activo
    $stmt = $conexion->prepare("
        SELECT contraseña, correo_electronico, rol, activo, nombre, apellido
        FROM usuarios
        WHERE usuario = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($fila = $res->fetch_assoc()) {

        // Roles exentos de restricción de correo institucional (ej: Administrador)
        $roles_sin_restriccion = ['Administrador'];
        $es_admin = in_array($fila['rol'], $roles_sin_restriccion);

        // Verificar cuenta activa
        if (!$fila['activo']) {
            $mensaje = "⚠️ Tu cuenta está desactivada. Contacta al administrador.";

        // Verificar correo institucional — exento si es Administrador
        } elseif (
            !$es_admin &&
            !str_ends_with($fila['correo_electronico'], '@cendoj.ramajudicial.gov.co')
        ) {
            $mensaje = "🚫 Solo se permite acceso con correo institucional (@cendoj.ramajudicial.gov.co).";

        // Verificar contraseña
        } elseif (password_verify($clave, $fila['contraseña'])) {
            $_SESSION['usuario'] = $usuario;
            $_SESSION['rol']     = $fila['rol'];
            $_SESSION['nombre']  = $fila['nombre'] . ' ' . $fila['apellido'];
            $_SESSION['correo']  = $fila['correo_electronico'];
            header("Location: index.php");
            exit;

        } else {
            $mensaje = "❌ Usuario o contraseña incorrectos.";
        }
    } else {
        $mensaje = "❌ Usuario o contraseña incorrectos.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Acceso — Sistema Judicial</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --azul:    #1F4E79;
      --azul2:   #2a6099;
      --azul-lt: #4a90d9;
      --oscuro:  #0f1e2e;
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      min-height: 100vh;
      display: flex;
      background: var(--oscuro);
      overflow: hidden;
    }

    /* Panel izquierdo decorativo */
    .login-left {
      flex: 1;
      background: linear-gradient(145deg, #0f1e2e 0%, #1a3a5c 60%, #1F4E79 100%);
      display: flex; flex-direction: column;
      align-items: center; justify-content: center;
      padding: 48px;
      position: relative;
      overflow: hidden;
    }
    .login-left::before {
      content: '';
      position: absolute; inset: 0;
      background: radial-gradient(circle at 30% 70%, rgba(74,144,217,.15) 0%, transparent 60%);
    }
    .deco-circle {
      position: absolute;
      border-radius: 50%;
      border: 1px solid rgba(74,144,217,.12);
    }
    .deco-circle:nth-child(1) { width: 420px; height: 420px; top: -80px; right: -100px; }
    .deco-circle:nth-child(2) { width: 280px; height: 280px; bottom: 40px; left: -60px; }
    .brand-icon {
      width: 72px; height: 72px; border-radius: 18px;
      background: linear-gradient(135deg, var(--azul), var(--azul2));
      display: flex; align-items: center; justify-content: center;
      font-size: 1.8rem; color: #fff; margin-bottom: 28px;
      box-shadow: 0 12px 40px rgba(31,78,121,.5);
      position: relative; z-index: 1;
    }
    .brand-title {
      font-size: 1.5rem; font-weight: 800; color: #fff;
      letter-spacing: -.02em; text-align: center;
      position: relative; z-index: 1; line-height: 1.2;
    }
    .brand-sub {
      font-size: .8rem; color: rgba(255,255,255,.45);
      margin-top: 10px; text-align: center;
      position: relative; z-index: 1; line-height: 1.5;
    }
    .brand-badge {
      margin-top: 32px; position: relative; z-index: 1;
      display: flex; align-items: center; gap: 8px;
      background: rgba(255,255,255,.06);
      border: 1px solid rgba(255,255,255,.1);
      border-radius: 50px; padding: 8px 16px;
      font-size: .72rem; color: rgba(255,255,255,.5);
    }
    .brand-badge i { color: var(--azul-lt); }

    /* Panel derecho — formulario */
    .login-right {
      width: 460px; flex-shrink: 0;
      background: #f8fafc;
      display: flex; align-items: center; justify-content: center;
      padding: 48px 40px;
    }
    .login-form-wrap { width: 100%; }
    .form-eyebrow {
      font-size: .65rem; font-weight: 700; letter-spacing: .14em;
      text-transform: uppercase; color: var(--azul); margin-bottom: 8px;
    }
    .form-title {
      font-size: 1.6rem; font-weight: 800; color: #111827;
      letter-spacing: -.03em; margin-bottom: 6px;
    }
    .form-sub { font-size: .78rem; color: #6b7280; margin-bottom: 32px; line-height: 1.5; }

    .form-label-custom {
      font-size: .72rem; font-weight: 700; color: #374151;
      margin-bottom: 6px; display: block; letter-spacing: .03em;
    }
    .input-wrap { position: relative; margin-bottom: 18px; }
    .input-icon {
      position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
      color: #9ca3af; font-size: .82rem;
    }
    .input-custom {
      width: 100%; padding: 11px 14px 11px 38px;
      border: 1.5px solid #e5e7eb; border-radius: 9px;
      font-family: inherit; font-size: .85rem; color: #111827;
      background: #fff; outline: none;
      transition: border-color .15s, box-shadow .15s;
    }
    .input-custom:focus {
      border-color: var(--azul); 
      box-shadow: 0 0 0 3px rgba(31,78,121,.1);
    }
    .btn-ingresar {
      width: 100%; padding: 12px;
      background: linear-gradient(135deg, var(--azul), var(--azul2));
      color: #fff; border: none; border-radius: 9px;
      font-family: inherit; font-size: .88rem; font-weight: 700;
      cursor: pointer; transition: opacity .15s, transform .15s;
      margin-top: 4px;
    }
    .btn-ingresar:hover { opacity: .9; transform: translateY(-1px); }
    .btn-ingresar:active { transform: translateY(0); }

    .alert-custom {
      border-radius: 9px; padding: 11px 14px;
      font-size: .78rem; font-weight: 500;
      margin-bottom: 20px; border: none;
      display: flex; align-items: flex-start; gap: 8px;
    }
    .alert-danger-custom { background: #fef2f2; color: #dc2626; }
    .institutional-note {
      margin-top: 20px; padding: 12px 14px;
      background: #eff6ff; border-radius: 9px;
      border: 1px solid rgba(31,78,121,.12);
      font-size: .72rem; color: #1F4E79; line-height: 1.5;
      display: flex; gap: 8px; align-items: flex-start;
    }
    .institutional-note i { margin-top: 1px; flex-shrink: 0; }
    .btn-solicitar {
      display:inline-block; width:100%; padding:10px;
      background:#fff; color:var(--azul);
      border:1.5px solid var(--azul); border-radius:9px;
      font-family:inherit; font-size:.84rem; font-weight:700;
      text-decoration:none; text-align:center;
      transition:all .15s;
    }
    .btn-solicitar:hover {
      background:var(--azul); color:#fff;
      transform:translateY(-1px);
      box-shadow:0 4px 14px rgba(31,78,121,.2);
    }
    .footer-note {
      margin-top: 28px; font-size: .65rem; color: #9ca3af;
      text-align: center; line-height: 1.6;
    }

    @media(max-width: 768px) {
      .login-left { display: none; }
      .login-right { width: 100%; padding: 32px 24px; }
    }
  </style>
</head>
<body>

  <!-- Panel izquierdo -->
  <div class="login-left">
    <div class="deco-circle"></div>
    <div class="deco-circle"></div>
    <div class="brand-icon"><i class="fas fa-balance-scale"></i></div>
    <div class="brand-title">Juzgado Tercero Civil<br>del Circuito</div>
    <div class="brand-sub">Montería, Córdoba<br>Rama Judicial — República de Colombia</div>
    <div class="brand-badge">
      <i class="fas fa-shield-alt"></i>
      Acceso restringido a funcionarios autorizados
    </div>
  </div>

  <!-- Panel derecho -->
  <div class="login-right">
    <div class="login-form-wrap">
      <div class="form-eyebrow"><i class="fas fa-gavel" style="margin-right:5px"></i>Sistema Judicial</div>
      <div class="form-title">Iniciar sesión</div>
      <div class="form-sub">Ingresa tus credenciales institucionales para acceder al sistema.</div>

      <?php if ($mensaje): ?>
        <div class="alert-custom alert-danger-custom">
          <i class="fas fa-exclamation-circle" style="margin-top:1px;flex-shrink:0"></i>
          <?= htmlspecialchars($mensaje) ?>
        </div>
      <?php endif; ?>

      <form method="POST" id="loginForm" autocomplete="off">
        <label class="form-label-custom">Usuario</label>
        <div class="input-wrap">
          <i class="fas fa-user input-icon"></i>
          <input type="text" name="usuario" id="inputUsuario"
                 class="input-custom" placeholder="Nombre de usuario" required autofocus>
        </div>

        <label class="form-label-custom">Contraseña</label>
        <div class="input-wrap">
          <i class="fas fa-lock input-icon"></i>
          <input type="password" name="contrasena" id="inputPassword"
                 class="input-custom" placeholder="••••••••">
        </div>

        <button type="submit" class="btn-ingresar">
          <i class="fas fa-sign-in-alt" style="margin-right:7px"></i>Ingresar al sistema
        </button>
      </form>

      <div style="text-align:center;margin-top:14px">
        <a href="registro.php" class="btn-solicitar">
          <i class="fas fa-user-plus" style="margin-right:7px"></i>Solicitar acceso al sistema
        </a>
      </div>

      <div class="institutional-note">
        <i class="fas fa-info-circle"></i>
        <span>Solo se permite acceso con correo institucional <strong>@cendoj.ramajudicial.gov.co</strong>. Si tienes problemas para ingresar, contacta al administrador del sistema.</span>
      </div>

      <div class="footer-note">
        HAWASLYSOFTWARE &copy; 2025 — Todos los derechos reservados<br>
        Rama Judicial · República de Colombia
      </div>
    </div>
  </div>

<script>
  document.getElementById('inputUsuario').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      document.getElementById('inputPassword').focus();
    }
  });
</script>
</body>
</html>
