<?php
require 'config.php';

// 1. Protección: Solo usuarios logueados
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// 2. Protección: Solo administradores
if (!isset($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$mensaje = '';
$tipo = '';

// --- 1. CREAR NUEVO USUARIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_usuario'])) {
    $nombre = trim($_POST['nombre']);
    $apellidos = trim($_POST['apellidos']);
    $usuario = trim($_POST['usuario']);
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $telefono = trim($_POST['telefono'] ?? '');
    $password = trim($_POST['password']);
    $rol = $_POST['rol'] === 'admin' ? 'admin' : 'usuario';

    if ($nombre && $usuario && $email && $password) {
        $check = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ? OR email = ?");
        $check->execute([$usuario, $email]);
        
        if ($check->rowCount() > 0) {
            $mensaje = "El correo o nombre de usuario ya está en uso.";
            $tipo = "danger";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, apellidos, usuario, email, telefono, password, rol) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $apellidos, $usuario, $email, $telefono, $hash, $rol]);
            $mensaje = "Usuario creado exitosamente.";
            $tipo = "success";
        }
    } else {
        $mensaje = "Todos los campos obligatorios deben ser llenados.";
        $tipo = "danger";
    }
}

// --- 2. EDITAR USUARIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_usuario'])) {
    $id_usuario = $_POST['id_usuario'];
    $nombre = trim($_POST['nombre']);
    $apellidos = trim($_POST['apellidos']);
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $telefono = trim($_POST['telefono'] ?? '');
    $password = trim($_POST['password']);
    $rol = $_POST['rol'] === 'admin' ? 'admin' : 'usuario';

    // Si se está editando a sí mismo, no permitir quitarse el rol de admin
    if ($id_usuario == $_SESSION['user_id'] && $rol !== 'admin') {
        $mensaje = "No puedes quitarte tu propio rol de administrador.";
        $tipo = "warning";
    } elseif (!$nombre || !$email) {
        $mensaje = "El nombre y el correo son obligatorios.";
        $tipo = "danger";
    } else {
        // Verificar que el correo no esté en uso por OTRO usuario
        $check = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $check->execute([$email, $id_usuario]);
        
        if ($check->rowCount() > 0) {
            $mensaje = "El correo electrónico ya está en uso por otro usuario.";
            $tipo = "danger";
        } else {
            $sql = "UPDATE usuarios SET nombre = ?, apellidos = ?, email = ?, telefono = ?, rol = ?";
            $params = [$nombre, $apellidos, $email, $telefono, $rol];

            if (!empty($password)) {
                $sql .= ", password = ?";
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }

            $sql .= " WHERE id = ?";
            $params[] = $id_usuario;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $mensaje = "Usuario actualizado correctamente.";
            $tipo = "success";

            // Si se editó a sí mismo, actualizar nombre en sesión
            if ($id_usuario == $_SESSION['user_id']) {
                $_SESSION['user_name'] = $nombre;
            }
        }
    }
}

// --- 3. ELIMINAR USUARIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_usuario'])) {
    $id_usuario = $_POST['id_usuario'];
    
    if ($id_usuario == $_SESSION['user_id']) {
        $mensaje = "No puedes eliminar tu propio usuario.";
        $tipo = "warning";
    } else {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
        if ($stmt->execute([$id_usuario])) {
            $mensaje = "Usuario eliminado correctamente.";
            $tipo = "success";
        } else {
            $mensaje = "Hubo un error al eliminar el usuario.";
            $tipo = "danger";
        }
    }
}

// --- 4. CAMBIAR ROL RÁPIDO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_rol'])) {
    $id_usuario = $_POST['id_usuario'];
    $nuevo_rol = $_POST['nuevo_rol'];
    
    if ($id_usuario != $_SESSION['user_id']) {
        $stmt = $pdo->prepare("UPDATE usuarios SET rol = ? WHERE id = ?");
        $stmt->execute([$nuevo_rol, $id_usuario]);
        $mensaje = "Rol actualizado correctamente.";
        $tipo = "success";
    } else {
        $mensaje = "No puedes cambiar tu propio rol.";
        $tipo = "warning";
    }
}

// Obtener todos los usuarios
$stmt = $pdo->query("SELECT id, nombre, apellidos, usuario, email, telefono, rol FROM usuarios ORDER BY id ASC");
$usuarios = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - AgroSistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">

<?php include 'includes/navbar.php'; ?>

<div class="container mt-5 mb-5">
    
    <?php if ($mensaje): ?>
        <div class="alert alert-<?= $tipo ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Columna Izquierda: Formulario de Creación -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white py-3">
                    <h5 class="mb-0"><i class="bi bi-person-plus-fill me-1"></i> Crear Nuevo Usuario</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <input type="hidden" name="crear_usuario" value="1">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nombre(s) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Apellidos</label>
                            <input type="text" class="form-control" name="apellidos">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nombre de Usuario <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="usuario" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Correo Electrónico <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Teléfono</label>
                            <input type="text" class="form-control" name="telefono">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Contraseña <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Rol</label>
                            <select class="form-select" name="rol">
                                <option value="usuario">Usuario Normal</option>
                                <option value="admin">Administrador</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Crear Usuario</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Columna Derecha: Tabla de Usuarios -->
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0"><i class="bi bi-people-fill me-1"></i> Lista de Usuarios</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Nombre Completo</th>
                                    <th>Usuario / Correo</th>
                                    <th>Rol</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellidos']) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($u['usuario']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($u['email']) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?= $u['rol'] == 'admin' ? 'bg-danger' : 'bg-secondary' ?>">
                                            <?= strtoupper($u['rol']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <!-- Botón Editar (abre modal) -->
                                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalEditar<?= $u['id'] ?>"
                                                title="Editar usuario">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <!-- Botón Eliminar (formulario) -->
                                            <form method="POST" class="d-inline" onsubmit="return confirm('¿Seguro que deseas eliminar al usuario <?= htmlspecialchars($u['usuario']) ?>? Se borrarán también sus registros.');">
                                                <input type="hidden" name="eliminar_usuario" value="1">
                                                <input type="hidden" name="id_usuario" value="<?= $u['id'] ?>">
                                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar usuario">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="No puedes eliminarte a ti mismo">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <!-- MODAL DE EDICIÓN PARA CADA USUARIO -->
                                <div class="modal fade" id="modalEditar<?= $u['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">Editar Usuario: <?= htmlspecialchars($u['usuario']) ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="editar_usuario" value="1">
                                                    <input type="hidden" name="id_usuario" value="<?= $u['id'] ?>">

                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Nombre(s) *</label>
                                                        <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($u['nombre']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Apellidos</label>
                                                        <input type="text" class="form-control" name="apellidos" value="<?= htmlspecialchars($u['apellidos'] ?? '') ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Nombre de Usuario (No editable)</label>
                                                        <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($u['usuario']) ?>" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Correo Electrónico *</label>
                                                        <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($u['email']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Teléfono</label>
                                                        <input type="text" class="form-control" name="telefono" value="<?= htmlspecialchars($u['telefono'] ?? '') ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Nueva Contraseña</label>
                                                        <input type="password" class="form-control" name="password" placeholder="Dejar vacío para no cambiar">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Rol</label>
                                                        <select class="form-select" name="rol" <?= $u['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                                            <option value="usuario" <?= $u['rol'] == 'usuario' ? 'selected' : '' ?>>Usuario Normal</option>
                                                            <option value="admin" <?= $u['rol'] == 'admin' ? 'selected' : '' ?>>Administrador</option>
                                                        </select>
                                                        <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                                            <input type="hidden" name="rol" value="admin">
                                                            <small class="text-warning">No puedes cambiarte tu propio rol.</small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <?php endforeach; ?>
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