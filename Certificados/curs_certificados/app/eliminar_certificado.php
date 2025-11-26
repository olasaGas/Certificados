<?php
/**
 * Archivo: eliminar_certificado.php
 * Propósito: eliminar un certificado existente y su plantilla PDF asociada.
 * Acceso: solo administrador.
 *
 * Comportamiento:
 *  - Verifica que el ID recibido sea válido.
 *  - Busca el nombre del PDF para eliminarlo del servidor si existe.
 *  - Borra el registro de la base de datos.
 *  - Redirige nuevamente al listado.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar acceso de administrador
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // Obtener el nombre del archivo antes de eliminar
    $stmt = $pdo->prepare("SELECT plantilla_pdf FROM certificados WHERE id_certificado = :id");
    $stmt->execute([':id' => $id]);
    $cert = $stmt->fetch();

    if ($cert && !empty($cert['plantilla_pdf'])) {
        $filePath = __DIR__ . '/../resources/plantillas/' . $cert['plantilla_pdf'];
        if (file_exists($filePath)) {
            unlink($filePath); // Elimina el archivo físico del servidor
        }
    }

    // Eliminar registro de la base
    $stmtDel = $pdo->prepare("DELETE FROM certificados WHERE id_certificado = :id");
    $stmtDel->execute([':id' => $id]);
}

// Redirigir al listado
header("Location: certificados.php");
exit;
?>
