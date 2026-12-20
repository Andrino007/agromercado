<?php
require 'config.php';

// 1. Protección: Solo usuarios logueados
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// 2. Protección: SOLO administradores pueden ver este reporte
if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Función para obtener las cuentas del día de HOY, opcionalmente filtradas por nombre de usuario
function obtenerCuentasHoy($pdo, $filtro = '') {
    $fecha_hoy = date('Y-m-d');

    $sql = "
        SELECT 
            c.id,
            u.nombre,
            u.apellidos,
            c.precio,
            c.fecha_hora
        FROM cuentas c
        INNER JOIN usuarios u ON c.usuario_id = u.id
        WHERE DATE(c.fecha_hora) = ?
    ";
    $params = [$fecha_hoy];

    if ($filtro !== '') {
        $sql .= " AND (CONCAT(u.nombre, ' ', u.apellidos) LIKE ?)";
        $params[] = '%' . $filtro . '%';
    }

    $sql .= " ORDER BY c.fecha_hora DESC LIMIT 15";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Si la petición es AJAX (fetch), devolvemos JSON
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    $filtro = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
    echo json_encode(obtenerCuentasHoy($pdo, $filtro));
    exit;
}

// Carga inicial (sin filtro)
$cuentas = obtenerCuentasHoy($pdo);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Cuentas - AgroSistema</title>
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
                <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">
                        <i class="bi bi-cash-coin me-1"></i> 
                        Cuentas de Hoy (<?= date('d/m/Y') ?>)
                    </h5>
                    <span class="badge bg-light text-dark fs-6" id="contadorRegistros"><?= count($cuentas) ?> registros</span>
                </div>

                <!-- Barra de filtro por nombre -->
                <div class="card-body border-bottom bg-white py-3">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" id="filtroUsuario" class="form-control" 
                                       placeholder="Filtrar por nombre de usuario..." 
                                       autocomplete="off">
                                <button class="btn btn-outline-secondary" type="button" onclick="limpiarFiltro()">
                                    Limpiar
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6 text-md-end mt-2 mt-md-0">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Solo se muestran las cuentas registradas hoy.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 text-center align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Usuario</th>
                                    <th>Precio</th>
                                    <th>Fecha y Hora</th>
                                </tr>
                            </thead>
                            <tbody id="tablaCuentas">
                                <?php if (count($cuentas) > 0): ?>
                                    <?php foreach ($cuentas as $c): ?>
                                    <tr>
                                        <td class="fw-bold">
                                            <?= htmlspecialchars($c['nombre'] . ' ' . $c['apellidos']) ?>
                                        </td>
                                        <td class="fw-bold text-success fs-5">$<?= number_format($c['precio'], 2) ?></td>
                                        <td><?= date('d/m/Y H:i:s', strtotime($c['fecha_hora'])) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-muted py-4">No hay cuentas registradas hoy.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-muted text-center small">
                    Actualizando en vivo cada 3 segundos...
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const filtroInput = document.getElementById('filtroUsuario');

    // Función para actualizar la tabla en vivo (con filtro)
    function actualizarTabla() {
        const filtro = filtroInput.value.trim();
        fetch(`?ajax=1&buscar=${encodeURIComponent(filtro)}`)
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('tablaCuentas');
                const contador = document.getElementById('contadorRegistros');
                
                contador.textContent = `${data.length} registros`;
                
                if (data.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="3" class="text-muted py-4">No se encontraron cuentas hoy con ese filtro.</td></tr>`;
                    return;
                }
                
                let html = '';
                data.forEach(c => {
                    const fecha = new Date(c.fecha_hora.replace(' ', 'T'));
                    const fechaFormateada = fecha.toLocaleDateString('es-ES') + ' ' + fecha.toLocaleTimeString('es-ES');
                    
                    html += `
                        <tr>
                            <td class="fw-bold">${c.nombre} ${c.apellidos ?? ''}</td>
                            <td class="fw-bold text-success fs-5">$${parseFloat(c.precio).toFixed(2)}</td>
                            <td>${fechaFormateada}</td>
                        </tr>
                    `;
                });
                
                tbody.innerHTML = html;
            })
            .catch(error => console.error('Error al actualizar:', error));
    }

    // Actualizar cuando el usuario escribe en el filtro
    let timeoutFiltro = null;
    filtroInput.addEventListener('input', function() {
        clearTimeout(timeoutFiltro);
        timeoutFiltro = setTimeout(actualizarTabla, 300); // Pequeño retraso para no saturar
    });

    // Limpiar filtro
    function limpiarFiltro() {
        filtroInput.value = '';
        actualizarTabla();
    }

    // Actualización automática cada 3 segundos
    setInterval(actualizarTabla, 3000);
</script>

</body>
</html>