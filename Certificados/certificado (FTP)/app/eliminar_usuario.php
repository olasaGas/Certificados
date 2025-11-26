<?php
/**
 * Archivo: eliminar_usuario.php
 * Propósito: eliminar usuario completamente (y todos sus datos asociados)
 * Acceso: solo administrador
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

// Validar admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Obtener ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "ID inválido.";
    exit;
}

try {
    // Eliminar solicitudes asociadas
    $pdo->prepare("DELETE FROM solicitudes WHERE id_usuario = :id")->execute([':id' => $id]);

    // Eliminar notificaciones del usuario
    $pdo->prepare("DELETE FROM notificaciones WHERE id_usuario = :id")->execute([':id' => $id]);

    // Finalmente eliminar usuario
    $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = :id")->execute([':id' => $id]);

    header("Location: usuarios.php");
    exit;
} catch (Exception $e) {
    echo "Error al eliminar el usuario: " . $e->getMessage();
    exit;
}
?>
