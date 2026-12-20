<?php
require 'config.php';

// 1. Evitar que el navegador guarde la página en caché
header("Expires: Tue, 01 Jan 2000 00:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// 2. Protección: Solo usuarios logueados
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// 3. Protección: Solo administradores
if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// 4. Usar la fecha de hoy
$fecha_hoy = date('Y-m-d');

// --- CONSULTA SQL PARA AGRUPAR ENTRADAS Y SALIDAS ---
$sql = "
    SELECT 
        u.id AS usuario_id,
        u.nombre,
        u.apellidos,
        u.usuario,
        MAX(CASE WHEN a.tipo = 'entrada' THEN a.fecha_hora END) AS hora_entrada,
        MAX(CASE WHEN a.tipo = 'salida' THEN a.fecha_hora END) AS hora_salida,
        MAX(CASE WHEN a.tipo = 'entrada' THEN a.latitud END) AS lat_entrada,
        MAX(CASE WHEN a.tipo = 'entrada' THEN a.longitud END) AS lng_entrada
    FROM usuarios u
    INNER JOIN asistencias a ON u.id = a.usuario_id
    WHERE DATE(a.fecha_hora) = ?
    GROUP BY u.id, u.nombre, u.apellidos, u.usuario
    ORDER BY hora_entrada DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$fecha_hoy]);
$asistencias_hoy = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Asistencia Diaria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">

<?php include 'includes/navbar.php'; ?>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-12">
            
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Asistencia del día: <strong><?= date('d/m/Y') ?></strong></h5>
                    <span class="badge bg-light text-dark fs-6"><?= count($asistencias_hoy) ?> Personas registradas</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 text-center align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Empleado</th>
                                    <th>Usuario</th>
                                    <th>Hora de Entrada</th>
                                    <th>Hora de Salida</th>
                                    <th>Ubicación de Entrada</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($asistencias_hoy) > 0): ?>
                                    <?php foreach ($asistencias_hoy as $a): ?>
                                    <tr>
                                        <td class="text-start">
                                            <strong><?= htmlspecialchars($a['nombre'] . ' ' . $a['apellidos']) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($a['usuario']) ?></td>
                                        <td>
                                            <?php if ($a['hora_entrada']): ?>
                                                <span class="badge bg-success"><?= date('H:i:s', strtotime($a['hora_entrada'])) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($a['hora_salida']): ?>
                                                <span class="badge bg-danger"><?= date('H:i:s', strtotime($a['hora_salida'])) ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">En turno</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($a['lat_entrada'] && $a['lng_entrada']): ?>
                                                <a href="https://www.google.com/maps?q=<?= $a['lat_entrada'] ?>,<?= $a['lng_entrada'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    Ver Mapa
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">No registrada</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-muted py-4">
                                            <h5 class="mb-0">Nadie ha registrado asistencia el día de hoy.</h5>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>