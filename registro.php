<?php
session_start();
if (isset($_SESSION['usuario'])) { header("Location: index.php"); exit; }

// ── BD ────────────────────────────────────────────────────────
$host = "localhost"; $db_user = "root"; $db_pass = ""; $db_name = "juzgado";
$conn = new mysqli($host, $db_user, $db_pass, $db_name);
$conn->set_charset("utf8");

// ── AUTO-MIGRACIÓN: agregar columnas si no existen ─────────────
$cols = [];
$r = $conn->query("SHOW COLUMNS FROM usuarios");
while ($row = $r->fetch_assoc()) $cols[] = $row['Field'];
if (!in_array('estado_registro', $cols)) {
    $conn->query("ALTER TABLE usuarios ADD COLUMN estado_registro ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'aprobado' AFTER activo");
}
if (!in_array('fecha_solicitud', $cols)) {
    $conn->query("ALTER TABLE usuarios ADD COLUMN fecha_solicitud DATETIME NULL AFTER estado_registro");
}

$msg = ''; $msg_tipo = ''; $enviado = false;

// ── PROCESAR FORMULARIO ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre   = trim($_POST['nombre']   ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $usuario  = trim($_POST['usuario']  ?? '');
    $correo   = trim($_POST['correo']   ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $ciudad   = trim($_POST['ciudad']   ?? '');
    $cargo    = trim($_POST['cargo']    ?? '');
    $rol      = $_POST['rol']           ?? 'Auxiliar';
    $clave    = trim($_POST['clave']    ?? '');
    $clave2   = trim($_POST['clave2']   ?? '');

    // Validaciones
    if (empty($nombre) || empty($apellido) || empty($usuario) || empty($correo) || empty($clave)) {
        $msg = '⚠️ Todos los campos marcados con * son obligatorios.';
        $msg_tipo = 'error';
    } elseif ($clave !== $clave2) {
        $msg = '⚠️ Las contraseñas no coinciden.';
        $msg_tipo = 'error';
    } elseif (strlen($clave) < 6) {
        $msg = '⚠️ La contraseña debe tener al menos 6 caracteres.';
        $msg_tipo = 'error';
    } else {
        // Verificar duplicados
        $chk = $conn->prepare("SELECT id FROM usuarios WHERE usuario=? OR correo_electronico=?");
        $chk->bind_param("ss", $usuario, $correo);
        $chk->execute();
        $chk->store_result();

        if ($chk->num_rows > 0) {
            $msg = '⚠️ El usuario o correo ya está registrado en el sistema.';
            $msg_tipo = 'error';
        } else {
            $hash    = password_hash($clave, PASSWORD_BCRYPT);
            $activo  = 0;  // inactivo hasta ser aprobado
            $estado  = 'pendiente';
            $fecha   = date('Y-m-d H:i:s');

            $ins = $conn->prepare("INSERT INTO usuarios
                (usuario, contraseña, nombre, apellido, correo_electronico,
                 telefono, ciudad, cargo, rol, activo, estado_registro, fecha_solicitud)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            $ins->bind_param("sssssssssis s",
                $usuario, $hash, $nombre, $apellido, $correo,
                $telefono, $ciudad, $cargo, $rol, $activo, $estado, $fecha);

            // Corrección del bind
            $ins = $conn->prepare("INSERT INTO usuarios
                (usuario, contraseña, nombre, apellido, correo_electronico,
                 telefono, ciudad, cargo, rol, activo, estado_registro, fecha_solicitud)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            $ins->bind_param("sssssssssiss",
                $usuario, $hash, $nombre, $apellido, $correo,
                $telefono, $ciudad, $cargo, $rol, $activo, $estado, $fecha);

            if ($ins->execute()) {
                $nuevo_id = $conn->insert_id;

                // ── Notificar al Administrador por correo ──────────────
                $admins = $conn->query("SELECT correo_electronico, nombre FROM usuarios WHERE rol='Administrador' AND activo=1");
                $url_aprobar = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/usuarios_admin.php";

                while ($admin = $admins->fetch_assoc()) {
                    $para     = $admin['correo_electronico'];
                    $asunto   = "🔔 Nueva solicitud de acceso — $nombre $apellido";
                    $cuerpo   = "
                    <html><body style='font-family:Arial,sans-serif;background:#f8fafc;padding:20px'>
                    <div style='max-width:560px;margin:auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.08)'>
                      <div style='background:#1F4E79;padding:24px 28px'>
                        <h2 style='color:#fff;margin:0;font-size:18px'>⚖ Sistema Judicial — Juzgado</h2>
                        <p style='color:rgba(255,255,255,.7);margin:4px 0 0;font-size:13px'>Nueva solicitud de acceso pendiente</p>
                      </div>
                      <div style='padding:28px'>
                        <p style='color:#374151;font-size:14px'>Hola <strong>{$admin['nombre']}</strong>,</p>
                        <p style='color:#374151;font-size:14px;margin-top:8px'>Un funcionario ha solicitado acceso al sistema:</p>
                        <table style='width:100%;margin-top:16px;border-collapse:collapse'>
                          <tr><td style='padding:8px 12px;background:#f3f4f6;border-radius:6px;font-size:13px;color:#6b7280;width:40%'>Nombre</td>
                              <td style='padding:8px 12px;font-size:13px;font-weight:600;color:#111827'>$nombre $apellido</td></tr>
                          <tr><td style='padding:8px 12px;font-size:13px;color:#6b7280'>Usuario</td>
                              <td style='padding:8px 12px;font-size:13px;font-weight:600;color:#111827'>$usuario</td></tr>
                          <tr><td style='padding:8px 12px;background:#f3f4f6;border-radius:6px;font-size:13px;color:#6b7280'>Correo</td>
                              <td style='padding:8px 12px;font-size:13px;font-weight:600;color:#111827'>$correo</td></tr>
                          <tr><td style='padding:8px 12px;font-size:13px;color:#6b7280'>Cargo</td>
                              <td style='padding:8px 12px;font-size:13px;font-weight:600;color:#111827'>$cargo</td></tr>
                          <tr><td style='padding:8px 12px;background:#f3f4f6;border-radius:6px;font-size:13px;color:#6b7280'>Rol solicitado</td>
                              <td style='padding:8px 12px;font-size:13px;font-weight:600;color:#111827'>$rol</td></tr>
                          <tr><td style='padding:8px 12px;font-size:13px;color:#6b7280'>Fecha</td>
                              <td style='padding:8px 12px;font-size:13px;font-weight:600;color:#111827'>" . date('d/m/Y H:i') . "</td></tr>
                        </table>
                        <div style='margin-top:24px;text-align:center'>
                          <a href='$url_aprobar' style='display:inline-block;background:#1F4E79;color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-size:14px;font-weight:700'>
                            👤 Ir al panel de usuarios para aprobar o rechazar
                          </a>
                        </div>
                        <p style='color:#9ca3af;font-size:12px;margin-top:20px;text-align:center'>
                          HAWASLYSOFTWARE · Sistema Judicial · Rama Judicial de Colombia
                        </p>
                      </div>
                    </div>
                    </body></html>";

                    $headers  = "MIME-Version: 1.0\r\n";
                    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                    $headers .= "From: Sistema Judicial <no-reply@juzgado.gov.co>\r\n";
                    @mail($para, $asunto, $cuerpo, $headers);
                }

                $enviado  = true;
                $msg      = '✅ Solicitud enviada correctamente. El administrador revisará tu solicitud y recibirás una notificación.';
                $msg_tipo = 'ok';
            } else {
                $msg = '❌ Error al registrar: ' . $conn->error;
                $msg_tipo = 'error';
            }
        }
    }
}

$roles = ['Auxiliar','Sustanciador','Secretario','Juez'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Solicitar Acceso — Sistema Judicial</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --azul:#1F4E79; --azul2:#2a6099; --azul-lt:#4a90d9; --oscuro:#0f1e2e;
    }
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body {
      font-family:'Plus Jakarta Sans',sans-serif;
      min-height:100vh; background:var(--oscuro);
      display:flex; align-items:center; justify-content:center;
      padding:24px 16px;
    }

    .card-registro {
      width:100%; max-width:680px;
      background:#f8fafc; border-radius:18px;
      box-shadow:0 24px 60px rgba(0,0,0,.35);
      overflow:hidden;
    }

    /* Header */
    .reg-header {
      background:linear-gradient(135deg, var(--oscuro) 0%, #1a3a5c 60%, var(--azul) 100%);
      padding:28px 32px;
      display:flex; align-items:center; gap:16px;
      position:relative; overflow:hidden;
    }
    .reg-header::before {
      content:''; position:absolute; inset:0;
      background:radial-gradient(circle at 80% 50%, rgba(74,144,217,.15) 0%, transparent 60%);
    }
    .reg-header-icon {
      width:52px; height:52px; border-radius:13px;
      background:rgba(255,255,255,.1);
      border:1px solid rgba(255,255,255,.15);
      display:flex; align-items:center; justify-content:center;
      font-size:1.4rem; color:#fff; flex-shrink:0; position:relative; z-index:1;
    }
    .reg-header-text { position:relative; z-index:1; }
    .reg-header-text h1 { font-size:1.2rem; font-weight:800; color:#fff; margin:0; }
    .reg-header-text p  { font-size:.75rem; color:rgba(255,255,255,.55); margin:3px 0 0; }

    /* Body */
    .reg-body { padding:28px 32px 32px; }

    .form-eyebrow {
      font-size:.62rem; font-weight:700; letter-spacing:.14em;
      text-transform:uppercase; color:var(--azul); margin-bottom:6px;
    }
    .form-title  { font-size:1.3rem; font-weight:800; color:#111827; margin-bottom:4px; }
    .form-sub    { font-size:.77rem; color:#6b7280; margin-bottom:22px; line-height:1.5; }

    .form-grid {
      display:grid; grid-template-columns:1fr 1fr; gap:14px;
    }
    .form-grid .full { grid-column:1/-1; }

    .flabel {
      font-size:.7rem; font-weight:700; color:#374151;
      display:block; margin-bottom:5px; letter-spacing:.03em;
    }
    .finput {
      width:100%; padding:10px 14px 10px 36px;
      border:1.5px solid #e5e7eb; border-radius:8px;
      font-family:inherit; font-size:.83rem; color:#111827;
      background:#fff; outline:none;
      transition:border-color .15s, box-shadow .15s;
    }
    .finput:focus {
      border-color:var(--azul);
      box-shadow:0 0 0 3px rgba(31,78,121,.1);
    }
    .finput.no-icon { padding-left:14px; }
    .input-wrap { position:relative; }
    .input-wrap .ico {
      position:absolute; left:12px; top:50%; transform:translateY(-50%);
      color:#9ca3af; font-size:.78rem;
    }

    .pass-wrap { position:relative; }
    .pass-wrap .ico { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:.78rem; }
    .pass-wrap .eye {
      position:absolute; right:12px; top:50%; transform:translateY(-50%);
      color:#9ca3af; cursor:pointer; font-size:.82rem; transition:color .15s;
    }
    .pass-wrap .eye:hover { color:var(--azul); }

    .info-box {
      background:#eff6ff; border:1px solid rgba(31,78,121,.15);
      border-radius:8px; padding:11px 14px;
      font-size:.72rem; color:var(--azul); line-height:1.5;
      display:flex; gap:8px; align-items:flex-start;
      margin-bottom:18px;
    }
    .info-box i { margin-top:1px; flex-shrink:0; }

    .alert-box {
      border-radius:8px; padding:11px 14px;
      font-size:.78rem; font-weight:500; margin-bottom:18px;
      display:flex; align-items:flex-start; gap:8px;
    }
    .alert-ok    { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; }
    .alert-error { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; }

    .btn-registrar {
      width:100%; padding:12px; margin-top:6px;
      background:linear-gradient(135deg, var(--azul), var(--azul2));
      color:#fff; border:none; border-radius:9px;
      font-family:inherit; font-size:.88rem; font-weight:700;
      cursor:pointer; transition:opacity .15s, transform .15s;
    }
    .btn-registrar:hover:not(:disabled) { opacity:.9; transform:translateY(-1px); }
    .btn-registrar:disabled { opacity:.6; cursor:not-allowed; }

    .login-link {
      text-align:center; margin-top:16px;
      font-size:.75rem; color:#6b7280;
    }
    .login-link a { color:var(--azul); font-weight:700; text-decoration:none; }
    .login-link a:hover { text-decoration:underline; }

    /* Estado pendiente pantalla de éxito */
    .success-screen {
      text-align:center; padding:40px 20px;
    }
    .success-icon {
      width:72px; height:72px; border-radius:50%;
      background:#f0fdf4; border:2px solid #bbf7d0;
      display:flex; align-items:center; justify-content:center;
      font-size:2rem; margin:0 auto 20px;
    }
    .success-screen h2 { font-size:1.3rem; font-weight:800; color:#111827; margin-bottom:8px; }
    .success-screen p  { font-size:.82rem; color:#6b7280; line-height:1.6; max-width:400px; margin:0 auto; }
    .steps-box {
      margin:20px auto; max-width:380px; text-align:left;
      background:#f8fafc; border-radius:10px; padding:16px 20px;
      border:1px solid #e5e7eb;
    }
    .step { display:flex; gap:12px; align-items:flex-start; margin-bottom:12px; }
    .step:last-child { margin-bottom:0; }
    .step-num {
      width:24px; height:24px; border-radius:50%;
      background:var(--azul); color:#fff; font-size:.7rem; font-weight:700;
      display:flex; align-items:center; justify-content:center; flex-shrink:0;
    }
    .step-text { font-size:.76rem; color:#374151; line-height:1.5; }

    @media(max-width:560px) {
      .form-grid { grid-template-columns:1fr; }
      .reg-body  { padding:20px; }
    }
  </style>
</head>
<body>

<div class="card-registro">

  <!-- Header -->
  <div class="reg-header">
    <div class="reg-header-icon"><i class="fas fa-user-plus"></i></div>
    <div class="reg-header-text">
      <h1>Solicitar Acceso al Sistema</h1>
      <p>Juzgado — Rama Judicial · República de Colombia</p>
    </div>
  </div>

  <div class="reg-body">

    <?php if ($enviado): ?>
    <!-- ── PANTALLA DE ÉXITO ── -->
    <div class="success-screen">
      <div class="success-icon">✅</div>
      <h2>Solicitud enviada correctamente</h2>
      <p>Tu solicitud de acceso ha sido registrada. El administrador del sistema recibirá una notificación y revisará tu solicitud.</p>

      <div class="steps-box">
        <div class="step">
          <div class="step-num">1</div>
          <div class="step-text"><strong>Solicitud recibida</strong> — Tu información fue registrada con estado <em>Pendiente</em>.</div>
        </div>
        <div class="step">
          <div class="step-num">2</div>
          <div class="step-text"><strong>Revisión del administrador</strong> — El administrador o Juez aprobará o rechazará tu solicitud.</div>
        </div>
        <div class="step">
          <div class="step-num">3</div>
          <div class="step-text"><strong>Notificación</strong> — Una vez aprobado, podrás ingresar con tu usuario y contraseña.</div>
        </div>
      </div>

      <a href="login.php" style="display:inline-block;margin-top:16px;background:var(--azul);color:#fff;padding:10px 24px;border-radius:8px;text-decoration:none;font-size:.85rem;font-weight:700">
        <i class="fas fa-arrow-left" style="margin-right:6px"></i>Volver al inicio de sesión
      </a>
    </div>

    <?php else: ?>
    <!-- ── FORMULARIO ── -->
    <div class="form-eyebrow"><i class="fas fa-gavel" style="margin-right:5px"></i>Nuevo funcionario</div>
    <div class="form-title">Solicitud de acceso</div>
    <div class="form-sub">Complete el formulario. Su solicitud quedará <strong>pendiente de aprobación</strong> por el administrador o el Juez.</div>

    <?php if ($msg): ?>
      <div class="alert-box <?= $msg_tipo==='ok'?'alert-ok':'alert-error' ?>">
        <i class="fas fa-<?= $msg_tipo==='ok'?'check-circle':'exclamation-circle' ?>" style="margin-top:1px;flex-shrink:0"></i>
        <?= htmlspecialchars($msg) ?>
      </div>
    <?php endif; ?>

    <div class="info-box">
      <i class="fas fa-info-circle"></i>
      <span>Su solicitud será revisada por el administrador. Recibirá acceso solo cuando sea <strong>aprobada</strong>. Use su correo institucional <strong>@cendoj.ramajudicial.gov.co</strong> si lo tiene.</span>
    </div>

    <form method="POST" id="frmRegistro" autocomplete="off">

      <div class="form-grid">

        <!-- Nombre -->
        <div>
          <label class="flabel">Nombre *</label>
          <div class="input-wrap">
            <i class="ico fas fa-user"></i>
            <input type="text" name="nombre" class="finput"
                   placeholder="Ej: Carlos" required
                   value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">
          </div>
        </div>

        <!-- Apellido -->
        <div>
          <label class="flabel">Apellido *</label>
          <div class="input-wrap">
            <i class="ico fas fa-user"></i>
            <input type="text" name="apellido" class="finput"
                   placeholder="Ej: Martínez" required
                   value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>">
          </div>
        </div>

        <!-- Usuario -->
        <div>
          <label class="flabel">Usuario *</label>
          <div class="input-wrap">
            <i class="ico fas fa-at"></i>
            <input type="text" name="usuario" class="finput"
                   placeholder="Ej: cmartinez" required
                   value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>">
          </div>
        </div>

        <!-- Correo -->
        <div>
          <label class="flabel">Correo electrónico *</label>
          <div class="input-wrap">
            <i class="ico fas fa-envelope"></i>
            <input type="email" name="correo" class="finput"
                   placeholder="usuario@cendoj.ramajudicial.gov.co" required
                   value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>">
          </div>
        </div>

        <!-- Teléfono -->
        <div>
          <label class="flabel">Teléfono</label>
          <div class="input-wrap">
            <i class="ico fas fa-phone"></i>
            <input type="text" name="telefono" class="finput"
                   placeholder="3001234567"
                   value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>">
          </div>
        </div>

        <!-- Ciudad -->
        <div>
          <label class="flabel">Ciudad</label>
          <div class="input-wrap">
            <i class="ico fas fa-map-marker-alt"></i>
            <input type="text" name="ciudad" class="finput"
                   placeholder="Montería"
                   value="<?= htmlspecialchars($_POST['ciudad'] ?? 'Montería') ?>">
          </div>
        </div>

        <!-- Cargo -->
        <div>
          <label class="flabel">Cargo</label>
          <div class="input-wrap">
            <i class="ico fas fa-briefcase"></i>
            <input type="text" name="cargo" class="finput"
                   placeholder="Ej: Sustanciador"
                   value="<?= htmlspecialchars($_POST['cargo'] ?? '') ?>">
          </div>
        </div>

        <!-- Rol -->
        <div>
          <label class="flabel">Rol solicitado *</label>
          <div class="input-wrap">
            <i class="ico fas fa-id-badge"></i>
            <select name="rol" class="finput" required>
              <?php foreach($roles as $r): ?>
                <option value="<?= $r ?>" <?= ($_POST['rol']??'Auxiliar')===$r?'selected':'' ?>><?= $r ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Contraseña -->
        <div>
          <label class="flabel">Contraseña * <span style="font-weight:400;color:#9ca3af">(mín. 6 caracteres)</span></label>
          <div class="pass-wrap">
            <i class="ico fas fa-lock"></i>
            <input type="password" name="clave" id="clave" class="finput"
                   placeholder="••••••••" required minlength="6">
            <i class="eye fas fa-eye" onclick="togglePass('clave','eyeClave')" id="eyeClave"></i>
          </div>
        </div>

        <!-- Confirmar contraseña -->
        <div>
          <label class="flabel">Confirmar contraseña *</label>
          <div class="pass-wrap">
            <i class="ico fas fa-lock"></i>
            <input type="password" name="clave2" id="clave2" class="finput"
                   placeholder="••••••••" required minlength="6">
            <i class="eye fas fa-eye" onclick="togglePass('clave2','eyeClave2')" id="eyeClave2"></i>
          </div>
        </div>

      </div><!-- /form-grid -->

      <button type="submit" class="btn-registrar" id="btnEnviar">
        <i class="fas fa-paper-plane" style="margin-right:7px"></i>Enviar solicitud de acceso
      </button>

    </form>

    <div class="login-link">
      ¿Ya tienes acceso? <a href="login.php">Iniciar sesión</a>
    </div>

    <?php endif; ?>

  </div>
</div>

<script>
function togglePass(inputId, iconId) {
  const inp = document.getElementById(inputId);
  const ico = document.getElementById(iconId);
  if (inp.type === 'password') {
    inp.type = 'text';
    ico.classList.replace('fa-eye','fa-eye-slash');
  } else {
    inp.type = 'password';
    ico.classList.replace('fa-eye-slash','fa-eye');
  }
}

// Validar que las contraseñas coincidan antes de enviar
document.getElementById('frmRegistro')?.addEventListener('submit', function(e) {
  const c1 = document.getElementById('clave').value;
  const c2 = document.getElementById('clave2').value;
  if (c1 !== c2) {
    e.preventDefault();
    alert('⚠️ Las contraseñas no coinciden. Por favor verifique.');
    document.getElementById('clave2').focus();
  }
});
</script>
</body>
</html>
