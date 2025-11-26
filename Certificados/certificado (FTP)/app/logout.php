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

// Cargar BASE_URL
require_once __DIR__ . '/conexion.php';

// Redirigir al inicio (landing)
header("Location: " . BASE_URL . "resources/index.php");
exit;
?>

