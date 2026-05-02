<?php
// Conexión a la base de datos (asegúrate de que esta configuración coincida con tu entorno)
$servername = "localhost";
$db_username = "root"; 
$db_password = "";
$dbname = "juzgado"; // Cambia esto por el nombre de tu base de datos

$conn = new mysqli($servername, $db_username, $db_password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recibir y limpiar los datos del formulario
    $usuario = trim($_POST['usuario']);
    $contrasena = trim($_POST['contrasena']);
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $correo = trim($_POST['correo_electronico']);
    $cargo = trim($_POST['cargo']);

    // Validar que los campos obligatorios no estén vacíos
    if (empty($usuario) || empty($contrasena) || empty($nombre) || empty($apellido) || empty($correo) || empty($cargo)) {
        $mensaje = "❌ Todos los campos marcados con * son obligatorios.";
    } else {
        // Encriptar la contraseña de forma segura
        $hashed_password = password_hash($contrasena, PASSWORD_DEFAULT);

        // Prevenir duplicados de usuario o correo
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM Usuarios WHERE usuario = ? OR correo_electronico = ?");
        $stmt_check->bind_param("ss", $usuario, $correo);
        $stmt_check->execute();
        $stmt_check->bind_result($count);
        $stmt_check->fetch();
        $stmt_check->close();

        if ($count > 0) {
            $mensaje = "❌ El nombre de usuario o correo electrónico ya existen.";
        } else {
            // Insertar el nuevo usuario en la base de datos
            $stmt_insert = $conn->prepare("INSERT INTO Usuarios (usuario, contraseña, nombre, apellido, correo_electronico, cargo) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_insert->bind_param("ssssss", $usuario, $hashed_password, $nombre, $apellido, $correo, $cargo);

            if ($stmt_insert->execute()) {
                $mensaje = "✅ Usuario registrado exitosamente. Ahora puedes iniciar sesión.";
            } else {
                $mensaje = "❌ Error al registrar el usuario: " . $stmt_insert->error;
            }
            $stmt_insert->close();
        }
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro de Usuario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .register-box {
            max-width: 600px;
            margin: 3rem auto;
            padding: 2rem;
            border-radius: 10px;
            background: #ffffff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .logo {
            max-height: 70px;
        }
    </style>
</head>
<body>

<div class="register-box text-center">
    <img src="img/Logo_Ramajud.png" alt="Logo Rama Judicial" class="logo mb-3">
    <h4 class="text-success mb-3">Registro de Nuevo Usuario</h4>

    <?php if ($mensaje): ?>
        <div class="alert <?= strpos($mensaje, '✅') !== false ? 'alert-success' : 'alert-danger' ?>"><?= $mensaje ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="row g-3">
            <div class="col-md-6">
                <input type="text" name="usuario" class="form-control" placeholder="* Nombre de Usuario" required>
            </div>
            <div class="col-md-6">
                <input type="password" name="contrasena" class="form-control" placeholder="* Contraseña" required>
            </div>
            <div class="col-md-6">
                <input type="text" name="nombre" class="form-control" placeholder="* Nombre" required>
            </div>
            <div class="col-md-6">
                <input type="text" name="apellido" class="form-control" placeholder="* Apellido" required>
            </div>
            <div class="col-md-6">
                <input type="email" name="correo_electronico" class="form-control" placeholder="* Correo Electrónico" required>
            </div>
            <div class="col-md-6">
                <input type="text" name="cargo" class="form-control" placeholder="* Cargo" required>
            </div>
        </div>
        <button type="submit" class="btn btn-success w-100 mt-4">Registrarse</button>
    </form>
    <br>
    <p>¿Ya tienes una cuenta? <a href="login.php">Inicia sesión aquí</a>.</p>
    <p>HAWASLY &copy; derechos reservados 2025 - </p>
</div>

</body>
</html>