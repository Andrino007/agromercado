<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$usuario_id = $_SESSION['user_id'];

// Obtener las últimas 20 operaciones de ESTE usuario
$stmt = $pdo->prepare("SELECT operacion, precio, fecha_hora FROM cuentas WHERE usuario_id = ? ORDER BY fecha_hora DESC LIMIT 20");
$stmt->execute([$usuario_id]);
$historial = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Operaciones - AgroSistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">

<?php include 'includes/navbar.php'; ?>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Historial de Operaciones</h5>
                    <a href="calculadora.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-arrow-left"></i> Volver a la Calculadora
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 text-center align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Operación</th>
                                    <th>Resultado</th>
                                    <th>Fecha y Hora</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($historial) > 0): ?>
                                    <?php foreach ($historial as $h): ?>
                                    <tr>
                                        <td class="fw-bold text-start"><?= htmlspecialchars($h['operacion']) ?></td>
                                        <td class="fw-bold text-success fs-5">$<?= number_format($h['precio'], 2) ?></td>
                                        <td><?= date('d/m/Y H:i:s', strtotime($h['fecha_hora'])) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-muted py-4">No has guardado operaciones aún.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-muted text-center small">
                    Mostrando tus últimas 20 operaciones guardadas.
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>