<?php
require 'config.php';

// 1. Evitar la caché del navegador
header("Expires: Tue, 01 Jan 2000 00:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$mensaje = '';
$tipo_mensaje = '';
$usuario_id = $_SESSION['user_id'];
$fecha_hoy = date('Y-m-d');

// --- 1. LÓGICA DE ESTADO ---
// Verificamos si hay registros en la BD para hoy
$stmt_entrada = $pdo->prepare("SELECT COUNT(*) FROM asistencias WHERE usuario_id = ? AND tipo = 'entrada' AND DATE(fecha_hora) = ?");
$stmt_entrada->execute([$usuario_id, $fecha_hoy]);
$tiene_entrada_bd = $stmt_entrada->fetchColumn() > 0;

$stmt_salida = $pdo->prepare("SELECT COUNT(*) FROM asistencias WHERE usuario_id = ? AND tipo = 'salida' AND DATE(fecha_hora) = ?");
$stmt_salida->execute([$usuario_id, $fecha_hoy]);
$tiene_salida_bd = $stmt_salida->fetchColumn() > 0;

$ya_marco_entrada = $tiene_entrada_bd;
$ya_marco_salida = $tiene_salida_bd;

// --- 2. PROCESAR EL FORMULARIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_registro = $_POST['tipo'];
    
    if ($tipo_registro === 'entrada') {
        if ($ya_marco_entrada) {
            $mensaje = "Error: Ya registraste tu entrada hoy. No puedes volver a marcar.";
            $tipo_mensaje = "danger";
        } else {
            $latitud = !empty($_POST['latitud']) ? $_POST['latitud'] : null;
            $longitud = !empty($_POST['longitud']) ? $_POST['longitud'] : null;
            $stmt = $pdo->prepare("INSERT INTO asistencias (usuario_id, tipo, latitud, longitud) VALUES (?, 'entrada', ?, ?)");
            if ($stmt->execute([$usuario_id, $latitud, $longitud])) {
                $mensaje = "¡Entrada registrada correctamente!";
                $tipo_mensaje = "success";
                $ya_marco_entrada = true; 
            }
        }
    } 
    elseif ($tipo_registro === 'salida') {
        if ($ya_marco_salida) {
            $mensaje = "Error: Tu jornada ya ha finalizado hoy.";
            $tipo_mensaje = "danger";
        } elseif (!$ya_marco_entrada) {
            $mensaje = "Error: Debes registrar tu entrada antes de registrar una salida.";
            $tipo_mensaje = "warning";
        } else {
            $latitud = !empty($_POST['latitud']) ? $_POST['latitud'] : null;
            $longitud = !empty($_POST['longitud']) ? $_POST['longitud'] : null;
            $stmt = $pdo->prepare("INSERT INTO asistencias (usuario_id, tipo, latitud, longitud) VALUES (?, 'salida', ?, ?)");
            if ($stmt->execute([$usuario_id, $latitud, $longitud])) {
                $mensaje = "¡Salida registrada correctamente! Jornada finalizada.";
                $tipo_mensaje = "success";
                $ya_marco_entrada = true; 
                $ya_marco_salida = true;  
            }
        }
    }
}

// --- 3. HISTORIAL ---
$stmt_historial = $pdo->prepare("SELECT tipo, fecha_hora, latitud, longitud FROM asistencias WHERE usuario_id = ? ORDER BY fecha_hora DESC LIMIT 6");
$stmt_historial->execute([$usuario_id]);
$historial = $stmt_historial->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistencia - Mi Sitio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        #map { height: 300px; width: 100%; border-radius: 8px; border: 1px solid #dee2e6; }
    </style>
</head>
<body class="bg-light">

<?php include 'includes/navbar.php'; ?>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            
            <?php if ($mensaje): ?>
                <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show text-center fs-5" role="alert">
                    <?= htmlspecialchars($mensaje) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white py-3 text-center">
                    <h4 class="mb-0">Control de Asistencia</h4>
                </div>
                <div class="card-body text-center p-4">
                    <h5 class="mb-3">Hola, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>.</h5>
                    
                    <p class="text-muted mb-3" id="geo-status">Obteniendo tu ubicación...</p>
                    
                    <div id="map" class="mb-4"></div>

                    <div class="d-flex justify-content-center gap-4">
                        
                        <!-- BOTÓN ENTRADA -->
                        <form method="POST" class="form-asistencia">
                            <input type="hidden" name="tipo" value="entrada">
                            <input type="hidden" name="latitud" class="input-lat" value="">
                            <input type="hidden" name="longitud" class="input-lng" value="">
                            
                            <button type="submit" class="btn btn-success btn-lg px-5 py-3 shadow" 
                                <?= $ya_marco_entrada ? 'disabled' : 'disabled' ?> id="btnEntrada">
                                <h5 class="mb-0">Registrar Entrada</h5>
                            </button>
                            
                            <?php if ($ya_marco_entrada): ?>
                                <small class="text-danger fw-bold d-block mt-2">Entrada registrada hoy.</small>
                            <?php endif; ?>
                        </form>

                        <!-- BOTÓN SALIDA -->
                        <form method="POST" class="form-asistencia">
                            <input type="hidden" name="tipo" value="salida">
                            <input type="hidden" name="latitud" class="input-lat" value="">
                            <input type="hidden" name="longitud" class="input-lng" value="">
                            
                            <button type="submit" class="btn btn-danger btn-lg px-5 py-3 shadow" 
                                <?= $ya_marco_salida ? 'disabled' : 'disabled' ?> id="btnSalida">
                                <h5 class="mb-0">Registrar Salida</h5>
                            </button>
                            
                            <?php if ($ya_marco_salida): ?>
                                <small class="text-danger fw-bold d-block mt-2">Jornada finalizada hoy.</small>
                            <?php endif; ?>
                        </form>
                        
                    </div>
                </div>
            </div>

            <!-- Historial -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-secondary text-white py-3">
                    <h5 class="mb-0">Tus últimos 6 registros</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0 text-center">
                        <thead class="table-light">
                            <tr>
                                <th>Tipo</th>
                                <th>Fecha y Hora</th>
                                <th>Ubicación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($historial) > 0): ?>
                                <?php foreach ($historial as $h): ?>
                                <tr>
                                    <td>
                                        <span class="badge <?= $h['tipo'] == 'entrada' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= strtoupper($h['tipo']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y H:i:s', strtotime($h['fecha_hora'])) ?></td>
                                    <td>
                                        <?php if ($h['latitud'] && $h['longitud']): ?>
                                            <a href="https://www.google.com/maps?q=<?= $h['latitud'] ?>,<?= $h['longitud'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">Ver Mapa</a>
                                        <?php else: ?>
                                            <span class="text-muted small">No registrada</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-muted py-3">No tienes registros de asistencia aún.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    var map = L.map('map').setView([0, 0], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    var marker = L.marker([0, 0]).addTo(map).bindPopup("Tu ubicación");

    const statusText = document.getElementById('geo-status');
    const btnEntrada = document.getElementById('btnEntrada');
    const btnSalida = document.getElementById('btnSalida');

    const entradaRegistrada = <?= $ya_marco_entrada ? 'true' : 'false' ?>;
    const salidaRegistrada = <?= $ya_marco_salida ? 'true' : 'false' ?>;

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const precision = position.coords.accuracy; // Margen de error en metros

                map.setView([lat, lng], 16);
                marker.setLatLng([lat, lng]);

                document.querySelectorAll('.input-lat').forEach(input => input.value = lat);
                document.querySelectorAll('.input-lng').forEach(input => input.value = lng);

                // Desbloqueo condicional de botones
                if (!entradaRegistrada && btnEntrada) {
                    btnEntrada.disabled = false;
                }
                
                if (!salidaRegistrada && entradaRegistrada && btnSalida) {
                    btnSalida.disabled = false;
                }

                // Lógica para el mensaje de estado según la precisión
                if (entradaRegistrada && salidaRegistrada) {
                    statusText.innerHTML = '<span class="text-info"><strong>Has completado tu jornada de hoy. Vuelve mañana.</strong></span>';
                } else if (precision > 1000) {
                    statusText.innerHTML = `<span class="text-warning"><strong>Ubicación aproximada (±${Math.round(precision)}m). Para mayor precisión, usa un móvil con GPS o una conexión HTTPS.</strong></span>`;
                } else {
                    statusText.innerHTML = '<span class="text-success"><strong>Ubicación obtenida correctamente.</strong></span>';
                }
            },
            function(error) {
                statusText.innerHTML = '<span class="text-danger">No se pudo obtener la ubicación. Permite el acceso en tu navegador.</span>';
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    } else {
        statusText.innerHTML = '<span class="text-danger">Tu navegador no soporta geolocalización.</span>';
    }
</script>
</body>
</html>