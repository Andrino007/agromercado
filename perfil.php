<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$mensaje = '';
$tipo_mensaje = '';

$stmt = $pdo->prepare("SELECT nombre, apellidos, usuario, email, telefono FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellidos = trim($_POST['apellidos']);
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $telefono = trim($_POST['telefono']);
    $nueva_password = trim($_POST['password']);

    if ($email) {
        try {
            $stmt_check = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
            $stmt_check->execute([$email, $_SESSION['user_id']]);
            
            if ($stmt_check->rowCount() > 0) {
                $mensaje = "El correo electrónico ya está registrado por otro usuario.";
                $tipo_mensaje = "danger";
            } else {
                $sql = "UPDATE usuarios SET nombre = ?, apellidos = ?, email = ?, telefono = ?";
                $params = [$nombre, $apellidos, $email, $telefono];

                if (!empty($nueva_password)) {
                    $sql .= ", password = ?";
                    $params[] = password_hash($nueva_password, PASSWORD_DEFAULT);
                }

                $sql .= " WHERE id = ?";
                $params[] = $_SESSION['user_id'];

                $stmt_update = $pdo->prepare($sql);
                $stmt_update->execute($params);

                $_SESSION['user_name'] = $nombre;

                $mensaje = "Perfil actualizado correctamente.";
                $tipo_mensaje = "success";

                $stmt = $pdo->prepare("SELECT nombre, apellidos, usuario, email, telefono FROM usuarios WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            $mensaje = "Error al actualizar: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    } else {
        $mensaje = "Por favor, ingresa un correo electrónico válido.";
        $tipo_mensaje = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Mi Sitio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">

<!-- AQUÍ LLAMAMOS AL MENÚ -->
<?php include 'includes/navbar.php'; ?>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8"> 
            
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0">Editar Datos del Perfil</h5>
                </div>
                <div class="card-body p-4 p-md-5">
                    
                    <?php if ($mensaje): ?>
                        <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($mensaje) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <h6 class="text-muted mb-3 pb-2 border-bottom">Información Personal</h6>
                        
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-bold">Nombre(s) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($usuario['nombre'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Apellidos</label>
                                <input type="text" class="form-control" name="apellidos" value="<?= htmlspecialchars($usuario['apellidos'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label class="form-label fw-bold">Nombre de Usuario (No editable)</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($usuario['usuario'] ?? '') ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Correo Electrónico <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($usuario['email'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Teléfono</label>
                                <input type="text" class="form-control" name="telefono" value="<?= htmlspecialchars($usuario['telefono'] ?? '') ?>">
                            </div>
                        </div>

                        <h6 class="text-muted mb-3 pb-2 border-bottom mt-4">Seguridad</h6>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Nueva Contraseña</label>
                            <input type="password" class="form-control" name="password" placeholder="Escribe una nueva contraseña aquí...">
                            <div class="form-text text-muted">Si no deseas cambiar tu contraseña actual, deja este campo vacío.</div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <a href="dashboard.php" class="btn btn-light border">Cancelar</a>
                            <button type="submit" class="btn btn-primary px-4">Guardar Cambios</button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>