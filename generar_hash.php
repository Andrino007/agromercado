<?php
$password_plano = "259388"; // La contraseña que quieras usar
$hash = password_hash($password_plano, PASSWORD_DEFAULT);
echo "Contraseña: " . $password_plano . "<br>";
echo "Hash para copiar en la BD:<br>";
echo "<code>" . $hash . "</code>";
?>