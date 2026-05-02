<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Menú Principal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    .navbar-brand img {
      height: 40px;
      margin-right: 10px;
    }
    .bg-juzgado {
      background-color: #1F4E79 !important;
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-success px-3">
  <a class="navbar-brand d-flex align-items-center" href="#">
    <img src="img/Logo_Ramajud.png" alt="Logo" class="logo-header">
    Menú Principal
  </a>
  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#barraMenu">
    <span class="navbar-toggler-icon"></span>
  </button>

  <div class="collapse navbar-collapse" id="barraMenu">
    <ul class="navbar-nav me-auto mb-2 mb-lg-0">

      <!-- FORMULARIOS -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Formularios</a>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="agregar.php">Registro Radicador</a></li>
          <li><a class="dropdown-item" href="registro_auto.php">Registro Autos</a></li>
          <li><a class="dropdown-item" href="tutelas.php">Registro Tutelas</a></li>
          <li><a class="dropdown-item" href="incidentes.php">Registro Incidentes</a></li>
          <li><a class="dropdown-item" href="impugnaciones.php">Registro Impugnaciones</a></li>
          <li><a class="dropdown-item" href="civil2dainstancia.php">Registro Civil 2da Instancia</a></li>
          <li><a class="dropdown-item" href="consulta_incidentes.php">Consulta Incidentes</a></li>
        </ul>
      </li>

      <!-- CONSULTAS -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Consultas</a>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="Tabla_Radicador.php">Tabla Radicador</a></li>
          <li><a class="dropdown-item" href="Tabla_Autos.php">Tabla Autos</a></li>
          <li><a class="dropdown-item" href="Tabla_Tutelas.php">Tabla Tutelas</a></li>
          <li><a class="dropdown-item" href="Tabla_Incidentes.php">Tabla Incidentes</a></li>
          <li><a class="dropdown-item" href="Tabla_Impugnaciones.php">Tabla Impugnaciones</a></li>
          <li><a class="dropdown-item" href="Tabla_civil2dainstancia.php">Tabla Civil 2da Instancia</a></li>
          <li><a class="dropdown-item" href="radicador_filtros.php">Radicador con Filtros</a></li>
        </ul>
      </li>

      <!-- ESTADÍSTICAS -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Estadísticas</a>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="#">Por tipo de proceso</a></li>
          <li><a class="dropdown-item" href="#">Por instancia</a></li>
          <li><a class="dropdown-item" href="#">Comparativas</a></li>
        </ul>
      </li>

      <!-- INFORMES -->
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Informes</a>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="informe_Autos_diarios">Informe Autos Diarios</a></li>
          <li><a class="dropdown-item" href="informe_Actuaciones_proceso">Informe Actuaciones Proceso</a></li>                
          <li><a class="dropdown-item" href="#">Informe por Usuario</a></li>
        </ul>
      </li>

      <!-- FILTROS -->
      <li class="nav-item">
        <a class="nav-link" href="filtros.php">Filtros</a>
      </li>
    </ul>

    <!-- 🔐 Cerrar sesión -->
    <div class="d-flex ms-auto">
      <a href="cerrar_sesion.php" class="btn btn-outline-light btn-sm">
        <i class="bi bi-box-arrow-right"></i> Cerrar sesión
      </a>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <div class="alert alert-success">
    <h4 class="mb-1">¡Bienvenido, JUZGADO TERCERO CIVIL DEL CIRCUITO MONTERÍA!</h4>
    <p>Selecciona una opción del menú para continuar con tu sistema judicial.</p>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>