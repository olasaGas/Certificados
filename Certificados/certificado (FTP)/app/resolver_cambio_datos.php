<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id_solicitud = $_GET['id'] ?? 0;
$accion = $_GET['accion'] ?? '';

// Traer solicitud
$stmt = $pdo->prepare("
    SELECT s.*, u.nombre, u.apellido 
    FROM solicitudes_cambio_datos s
    INNER JOIN usuarios u ON u.id_usuario = s.id_usuario
    WHERE id_solicitud = :id
");
$stmt->execute([':id' => $id_solicitud]);
$sol = $stmt->fetch();

if (!$sol) {
    die("Solicitud no encontrada.");
}

$id_usuario = $sol['id_usuario'];
$campo = $sol['campo'];
$valor_nuevo = $sol['valor_nuevo'];

if ($accion === "aprobar") {

    // Actualizar el usuario
    $update = $pdo->prepare("
        UPDATE usuarios SET $campo = :valor WHERE id_usuario = :id
    ");
    $update->execute([
        ':valor' => $valor_nuevo,
        ':id' => $id_usuario
    ]);

    // Marcar solicitud aprobada
    $pdo->prepare("UPDATE solicitudes_cambio_datos SET estado='aprobado' WHERE id_solicitud = :id")
        ->execute([':id' => $id_solicitud]);

    // Notificación al usuario
    $msg = "Tu solicitud para cambiar el campo '{$campo}' fue APROBADA.";
} else {

    // Marcar como rechazada
    $pdo->prepare("UPDATE solicitudes_cambio_datos SET estado='rechazado' WHERE id_solicitud = :id")
        ->execute([':id' => $id_solicitud]);

    // Notificación al usuario
    $msg = "Tu solicitud para cambiar el campo '{$campo}' fue RECHAZADA.";
}

// Mandar notificación al usuario
$notif = $pdo->prepare("
    INSERT INTO notificaciones (id_usuario, titulo, mensaje, rol_destino, link_interno, leido, fecha_envio)
    VALUES (:u, 'Resultado de solicitud', :msg, 'estudiante', 'mi_perfil.php', 0, NOW())
");

$notif->execute([
    ':u' => $id_usuario,
    ':msg' => $msg
]);

header("Location: solicitudes_cambio_admin.php");
exit;
