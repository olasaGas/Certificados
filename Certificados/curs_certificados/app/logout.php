<?php
/**
 * Archivo: logout.php
 * Propósito: cerrar sesión del usuario y redirigir al inicio de sesión
 * Flujo:
 *   - Destruye todas las variables de sesión.
 *   - Redirige a login.php.
 */

session_start();
session_unset();
session_destroy();
header("Location: login.php");
exit;
?>
