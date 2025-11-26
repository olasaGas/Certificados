<?php
/**
 * Archivo: archivar_solicitud.php
 * Propósito: marcar una solicitud como archivada (solo admin)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

// Validar que sea admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Validar ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "ID inválido.";
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE solicitudes SET archivado = 1 WHERE id_solicitud = :id");
    $stmt->execute([':id' => $id]);
    header("Location: solicitudes.php");
    exit;
} catch (Exception $e) {
    echo "Error al archivar solicitud: " . $e->getMessage();
}
?>
