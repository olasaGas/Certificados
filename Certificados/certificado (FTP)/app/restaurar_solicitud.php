<?php
/**
 * Archivo: restaurar_solicitud.php
 * Propósito: restaurar una solicitud archivada al panel activo
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

// Validar acceso
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "ID inválido.";
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE solicitudes SET archivado = 0 WHERE id_solicitud = :id");
    $stmt->execute([':id' => $id]);

    header("Location: solicitudes_archivadas.php");
    exit;
} catch (Exception $e) {
    echo "Error al restaurar solicitud: " . $e->getMessage();
}
?>
