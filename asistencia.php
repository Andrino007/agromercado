<?php
require 'config.php';

// 1. FORZAR ZONA HORARIA DE EL SALVADOR EN PHP
date_default_timezone_set('America/El_Salvador');

// 2. Evitar la caché del navegador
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

// --- 1. OBTENER REGISTROS DE HOY ---
$stmt_entrada = $pdo->prepare("SELECT fecha_hora, latitud, longitud FROM asistencias WHERE usuario_id = ? AND tipo = 'entrada' AND DATE(fecha_hora) = ? ORDER BY fecha_hora ASC LIMIT 1");
$stmt_entrada->execute([$usuario_id, $fecha_hoy]);
$registro_entrada = $stmt_entrada->fetch(PDO::FETCH_ASSOC);
$ya_marco_entrada = $registro_entrada !== false;

$stmt_salida = $pdo->prepare("SELECT fecha_hora, latitud, longitud FROM asistencias WHERE usuario_id = ? AND tipo = 'salida' AND DATE(fecha_hora) = ? ORDER BY fecha_hora DESC LIMIT 1");
$stmt_salida->execute([$usuario_id, $fecha_hoy]);
$registro_salida = $stmt_salida->fetch(PDO::FETCH_ASSOC);
$ya_marco_salida = $registro_salida !== false;

// Calcular el tiempo transcurrido si hay entrada y salida
$tiempo_transcurrido = '-';
if ($ya_marco_entrada && $ya_marco_salida) {
    $t1 = strtotime($registro_entrada['fecha_hora']);
    $t2 = strtotime($registro_salida['fecha_hora']);
    $diferencia = $t2 - $t1;
    
    if ($diferencia > 0) {
        $horas = floor($diferencia / 3600);
        $minutos = floor(($diferencia % 3600) / 60);
        $tiempo_transcurrido = ($horas > 0 ? $horas . 'h ' : '') . $minutos . 'm';
    } else {
        $tiempo_transcurrido = '0m';
    }
}

// --- 2. PROCESAR EL FORMULARIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_registro = $_POST['tipo'];
    
    if ($tipo_registro === 'entrada') {
        if ($ya_marco_entrada) {
            $mensaje = "Error: Ya registraste tu entrada hoy.";
            $tipo_mensaje = "danger";
        } else {
            $latitud = !empty($_POST['latitud']) ? $_POST['latitud'] : null;
            $longitud = !empty($_POST['longitud']) ? $_POST['longitud'] : null;
            $fecha_hora_actual = date('Y-m-d H:i:s');
            
            $stmt = $pdo->prepare("INSERT INTO asistencias (usuario_id, tipo, latitud, longitud, fecha_hora) VALUES (?, 'entrada', ?, ?, ?)");
            if ($stmt->execute([$usuario_id, $latitud, $longitud, $fecha_hora_actual])) {
                $mensaje = "¡Entrada registrada correctamente!";
                $tipo_mensaje = "success";
                // Recargar para actualizar estado
                header("Location: asistencia.php?ok=entrada");
                exit;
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
            $fecha_hora_actual = date('Y-m-d H:i:s');
            
            $stmt = $pdo->prepare("INSERT INTO asistencias (usuario_id, tipo, latitud, longitud, fecha_hora) VALUES (?, 'salida', ?, ?, ?)");
            if ($stmt->execute([$usuario_id, $latitud, $longitud, $fecha_hora_actual])) {
                $mensaje = "¡Salida registrada correctamente! Jornada finalizada.";
                $tipo_mensaje = "success";
                // Recargar para actualizar estado y ver el resumen
                header("Location: asistencia.php?ok=salida");
                exit;
            }
        }
    }
}

// Mensajes de confirmación tras la redirección
if (isset($_GET['ok'])) {
    if ($_GET['ok'] === 'entrada') {
        $mensaje = "¡Entrada registrada correctamente!";
        $tipo_mensaje = "success";
    } elseif ($_GET['ok'] === 'salida') {
        $mensaje = "¡Salida registrada correctamente! Jornada finalizada.";
        $tipo_mensaje = "success";
    }
}

// --- 3. HISTORIAL (6 REGISTROS) ---
$stmt_historial = $pdo->prepare("SELECT tipo, fecha_hora, latitud, longitud FROM asistencias WHERE usuario_id = ? ORDER BY fecha_hora DESC LIMIT 6");
$stmt_historial->execute([$usuario_id]);
$historial = $stmt_historial->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistencia - AgroSistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        #map { height: 300px; width: 100%; border-radius: 8px; border: 1px solid #dee2e6; }
        .resumen-jornada {
            background-color: #f8f9fa;
            border-radius: 12px;
            padding: 15px 20px;
            border: 1px solid #dee2e6;
        }
        .resumen-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 15px;
        }
        .resumen-item .label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6c757d;
            margin-bottom: 4px;
        }
        .resumen-item .value {
            font-size: 1.4rem;
            font-weight: 700;
        }
        .resumen-divider {
            width: 1px;
            background-color: #dee2e6;
            align-self: stretch;
        }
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

                    <!-- RESUMEN DE JORNADA EN UNA SOLA LÍNEA (cuando ya hay entrada) -->
                    <?php if ($ya_marco_entrada): ?>
                        <div class="resumen-jornada mb-4 d-flex justify-content-center align-items-center flex-wrap gap-3">
                            <div class="resumen-item">
                                <span class="label">Entrada</span>
                                <span class="value text-success">
                                    <?= date('H:i', strtotime($registro_entrada['fecha_hora'])) ?>
                                </span>
                            </div>
                            <div class="resumen-divider"></div>
                            <div class="resumen-item">
                                <span class="label">Salida</span>
                                <span class="value <?= $ya_marco_salida ? 'text-danger' : 'text-muted' ?>">
                                    <?= $ya_marco_salida ? date('H:i', strtotime($registro_salida['fecha_hora'])) : '--:--' ?>
                                </span>
                            </div>
                            <div class="resumen-divider"></div>
                            <div class="resumen-item">
                                <span class="label">Tiempo Total</span>
                                <span class="value text-primary">
                                    <?= $tiempo_transcurrido ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- BOTONES DE ACCIÓN -->
                    <div class="d-flex justify-content-center gap-4">
                        
                        <!-- BOTÓN ENTRADA -->
                        <form method="POST" class="form-asistencia">
                            <input type="hidden" name="tipo" value="entrada">
                            <input type="hidden" name="latitud" class="input-lat" value="">
                            <input type="hidden" name="longitud" class="input-lng" value="">
                            
                            <?php if ($ya_marco_entrada): ?>
                                <button type="button" class="btn btn-secondary btn-lg px-5 py-3 shadow" disabled>
                                    <h5 class="mb-0">Entrada Registrada</h5>
                                </button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-success btn-lg px-5 py-3 shadow" id="btnEntrada" disabled>
                                    <h5 class="mb-0">Registrar Entrada</h5>
                                </button>
                            <?php endif; ?>
                        </form>

                        <!-- BOTÓN SALIDA -->
                        <form method="POST" class="form-asistencia">
                            <input type="hidden" name="tipo" value="salida">
                            <input type="hidden" name="latitud" class="input-lat" value="">
                            <input type="hidden" name="longitud" class="input-lng" value="">
                            
                            <?php if ($ya_marco_salida): ?>
                                <button type="button" class="btn btn-secondary btn-lg px-5 py-3 shadow" disabled>
                                    <h5 class="mb-0">Salida Registrada</h5>
                                </button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-danger btn-lg px-5 py-3 shadow" id="btnSalida" disabled>
                                    <h5 class="mb-0">Registrar Salida</h5>
                                </button>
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
                const precision = position.coords.accuracy;

                map.setView([lat, lng], 16);
                marker.setLatLng([lat, lng]);

                document.querySelectorAll('.input-lat').forEach(input => input.value = lat);
                document.querySelectorAll('.input-lng').forEach(input => input.value = lng);

                if (btnEntrada !== null && entradaRegistrada === false) {
                    btnEntrada.disabled = false;
                }
                
                if (btnSalida !== null && salidaRegistrada === false && entradaRegistrada === true) {
                    btnSalida.disabled = false;
                }

                if (entradaRegistrada && salidaRegistrada) {
                    statusText.innerHTML = '<span class="text-info"><strong>Has completado tu jornada de hoy. Vuelve mañana.</strong></span>';
                } else if (precision > 1000) {
                    statusText.innerHTML = `<span class="text-warning"><strong>Ubicación aproximada (±${Math.round(precision)}m). Para mayor precisión, usa un móvil con GPS o HTTPS.</strong></span>`;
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