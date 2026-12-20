<?php
// includes/navbar.php
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
  <div class="container"> 
    <a class="navbar-brand fw-bold" href="dashboard.php">
      <i class="bi bi-flower1 me-1 text-success"></i> AgroSistema
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        
        <li class="nav-item">
          <a class="nav-link d-flex align-items-center gap-1 <?= ($pagina_actual == 'dashboard.php') ? 'active fw-bold' : '' ?>" href="dashboard.php" title="Inicio">
            <i class="bi bi-house-door-fill"></i> <span class="d-none d-lg-inline">Inicio</span>
          </a>
        </li>
        
        <li class="nav-item">
          <a class="nav-link d-flex align-items-center gap-1 <?= ($pagina_actual == 'perfil.php') ? 'active fw-bold' : '' ?>" href="perfil.php" title="Mi Perfil">
            <i class="bi bi-person-circle"></i> <span class="d-none d-lg-inline">Perfil</span>
          </a>
        </li>
        
        <li class="nav-item">
          <a class="nav-link d-flex align-items-center gap-1 <?= ($pagina_actual == 'asistencia.php') ? 'active fw-bold' : '' ?>" href="asistencia.php" title="Asistencia">
            <i class="bi bi-clock-history"></i> <span class="d-none d-lg-inline">Asistencia</span>
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link d-flex align-items-center gap-1 <?= ($pagina_actual == 'calculadora.php') ? 'active fw-bold' : '' ?>" href="calculadora.php" title="Calculadora">
            <i class="bi bi-calculator"></i> <span class="d-none d-lg-inline">Calculadora</span>
          </a>
        </li>

        <!-- OPCIONES EXCLUSIVAS PARA ADMINISTRADORES -->
        <?php if (isset($_SESSION['user_rol']) && $_SESSION['user_rol'] === 'admin'): ?>
        
        <li class="nav-item">
          <a class="nav-link d-flex align-items-center gap-1 <?= ($pagina_actual == 'usuarios.php') ? 'active fw-bold' : '' ?>" href="usuarios.php" title="Usuarios">
            <i class="bi bi-people-fill"></i> <span class="d-none d-lg-inline">Usuarios</span>
          </a>
        </li>
        
        <li class="nav-item">
          <a class="nav-link d-flex align-items-center gap-1 <?= ($pagina_actual == 'reporte_asistencia.php') ? 'active fw-bold' : '' ?>" href="reporte_asistencia.php" title="Reporte Asistencia">
            <i class="bi bi-clipboard-data"></i> <span class="d-none d-lg-inline">Asistencia Diaria</span>
          </a>
        </li>

        <li class="nav-item">
          <a class="nav-link d-flex align-items-center gap-1 <?= ($pagina_actual == 'reporte_cuentas.php') ? 'active fw-bold' : '' ?>" href="reporte_cuentas.php" title="Reporte Cuentas">
            <i class="bi bi-cash-coin"></i> <span class="d-none d-lg-inline">Cuentas</span>
          </a>
        </li>
        
        <?php endif; ?>
        
      </ul>
      
      <div class="d-flex align-items-center mt-3 mt-lg-0">
        <span class="navbar-text me-3 text-white">
          <i class="bi bi-person-badge me-1"></i> <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>
        </span>
        <a href="logout.php" class="btn btn-outline-light btn-sm d-flex align-items-center gap-1">
          <i class="bi bi-box-arrow-right"></i> Salir
        </a>
      </div>
    </div>
  </div>
</nav>