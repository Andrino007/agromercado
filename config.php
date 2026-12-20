<?php
// config.php

// 1. Establecer la zona horaria correcta
date_default_timezone_set('America/El_Salvador');

// 2. Definir las credenciales de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'mi_sitio');     // Asegúrate de que este sea el nombre de tu BD
define('DB_USER', 'root');         
define('DB_PASS', 'root');             

// 3. Iniciar sesión de forma segura
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '', // <-- CAMBIA ESTO
        'secure' => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    session_start();
}

// 4. Conexión a la base de datos
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}
?>