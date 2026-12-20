<?php
require 'config.php';

// Protección: Si no hay sesión, fuera.
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$es_admin = (isset($_SESSION['user_rol']) && $_SESSION['user_rol'] === 'admin');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Principal - AgroSistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Iconos de Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        body {
            background-color: #f4f6f9;
        }

        /* Estilo de las tarjetas del dashboard */
        .dashboard-card {
            border: none;
            border-radius: 20px;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            text-decoration: none;
            color: #333;
            background: #ffffff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            overflow: hidden;
            position: relative;
        }

        .dashboard-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.12);
            color: #333;
        }

        .card-icon-wrapper {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px auto;
            font-size: 3rem;
            transition: transform 0.3s ease;
        }

        .dashboard-card:hover .card-icon-wrapper {
            transform: scale(1.1);
        }

        /* Colores suaves de fondo para los iconos */
        .bg-icon-primary { background-color: rgba(13, 110, 253, 0.12); color: #0d6efd; }
        .bg-icon-success { background-color: rgba(25, 135, 84, 0.12); color: #198754; }
        .bg-icon-warning { background-color: rgba(255, 193, 7, 0.18); color: #d39e00; }
        .bg-icon-danger  { background-color: rgba(220, 53, 69, 0.12); color: #dc3545; }
        .bg-icon-info    { background-color: rgba(13, 202, 240, 0.15); color: #0dcaf0; }
        .bg-icon-purple  { background-color: rgba(111, 66, 193, 0.12); color: #6f42c1; }
        .bg-icon-dark    { background-color: rgba(33, 37, 41, 0.12); color: #212529; }

        .dashboard-card h5 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .dashboard-card p {
            font-size: 0.9rem;
            color: #6c757d;
            margin-bottom: 0;
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container mt-5 mb-5">
    
    <!-- Encabezado de bienvenida -->
    <div class="p-4 mb-5 bg-white rounded-4 shadow-sm border-0">
        <div class="d-flex align-items-center justify-content-between flex-wrap">
            <div>
                <h2 class="fw-bold mb-1">Bienvenido, <?= htmlspecialchars($_SESSION['user_name']) ?> 👋</h2>
                <p class="text-muted mb-0">¿Qué te gustaría hacer hoy en AgroSistema?</p>
            </div>
            <span class="badge <?= $es_admin ? 'bg-danger' : 'bg-primary' ?> fs-6 px-3 py-2 mt-2 mt-md-0">
                <i class="bi <?= $es_admin ? 'bi-shield-lock-fill' : 'bi-person-fill' ?> me-1"></i>
                <?= $es_admin ? 'Administrador' : 'Usuario' ?>
            </span>
        </div>
    </div>

    <!-- Cuadrícula de tarjetas -->
    <div class="row g-4">
        
        <!-- TARJETA: PERFIL -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="perfil.php" class="card dashboard-card h-100 text-center p-4">
                <div class="card-body">
                    <div class="card-icon-wrapper bg-icon-info">
                        <i class="bi bi-person-gear"></i>
                    </div>
                    <h5>Mi Perfil</h5>
                    <p>Edita tus datos personales y contraseña.</p>
                </div>
            </a>
        </div>

        <!-- TARJETA: ASISTENCIA -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="asistencia.php" class="card dashboard-card h-100 text-center p-4">
                <div class="card-body">
                    <div class="card-icon-wrapper bg-icon-success">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <h5>Asistencia</h5>
                    <p>Registra tu entrada y salida diaria con GPS.</p>
                </div>
            </a>
        </div>

        <!-- TARJETA: CALCULADORA -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="calculadora.php" class="card dashboard-card h-100 text-center p-4">
                <div class="card-body">
                    <div class="card-icon-wrapper bg-icon-dark">
                        <i class="bi bi-calculator"></i>
                    </div>
                    <h5>Calculadora</h5>
                    <p>Realiza cuentas rápidas y guárdalas.</p>
                </div>
            </a>
        </div>

        <!-- ========================================================== -->
        <!-- TARJETAS EXCLUSIVAS PARA ADMINISTRADORES                   -->
        <!-- ========================================================== -->
        <?php if ($es_admin): ?>

        <!-- TARJETA: USUARIOS -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="usuarios.php" class="card dashboard-card h-100 text-center p-4">
                <div class="card-body">
                    <div class="card-icon-wrapper bg-icon-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <h5>Usuarios</h5>
                    <p>Crea usuarios y gestiona los roles del sistema.</p>
                </div>
            </a>
        </div>

        <!-- TARJETA: REPORTE ASISTENCIA -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="reporte_asistencia.php" class="card dashboard-card h-100 text-center p-4">
                <div class="card-body">
                    <div class="card-icon-wrapper bg-icon-warning">
                        <i class="bi bi-clipboard-data"></i>
                    </div>
                    <h5>Asistencia Diaria</h5>
                    <p>Consulta quién asistió hoy y sus ubicaciones.</p>
                </div>
            </a>
        </div>

        <!-- TARJETA: REPORTE CUENTAS -->
        <div class="col-6 col-md-4 col-lg-3">
            <a href="reporte_cuentas.php" class="card dashboard-card h-100 text-center p-4">
                <div class="card-body">
                    <div class="card-icon-wrapper bg-icon-purple">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <h5>Cuentas</h5>
                    <p>Revisa en vivo las últimas 15 cuentas guardadas.</p>
                </div>
            </a>
        </div>

        <?php endif; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>