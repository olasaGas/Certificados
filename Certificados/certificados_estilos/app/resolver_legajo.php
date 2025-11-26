<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Solo admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$accion = $_GET['accion'] ?? '';

if ($id <= 0 || !in_array($accion, ['aprobar', 'rechazar'])) {
    die("Solicitud inválida.");
}

// Obtener la solicitud primero
$stmt = $pdo->prepare("
    SELECT sl.id_solicitud, sl.id_uc, sl.id_usuario, sl.legajo_solicitado,
           uc.id_carrera, uc.legajo AS legajo_actual,
           u.nombre, u.apellido
    FROM solicitudes_legajo sl
    INNER JOIN usuario_carreras uc ON sl.id_uc = uc.id_uc
    INNER JOIN usuarios u ON sl.id_usuario = u.id_usuario
    WHERE sl.id_solicitud = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$data = $stmt->fetch();

if (!$data) {
    die("Solicitud no encontrada.");
}

// APROBAR
if ($accion === 'aprobar') {

    // ✏️ Actualizar el legajo
    $upd = $pdo->prepare("
        UPDATE usuario_carreras
        SET legajo = :l
        WHERE id_uc = :id_uc
    ");
    $upd->execute([
        ':l' => $data['legajo_solicitado'],
        ':id_uc' => $data['id_uc']
    ]);

    // Cambiar estado en la solicitud
    $pdo->prepare("
        UPDATE solicitudes_legajo
        SET estado = 'aprobado'
        WHERE id_solicitud = :id
    ")->execute([':id' => $id]);

    // Crear notificación al usuario
    $titulo = "Legajo aprobado";
    $mensaje = "Tu solicitud de legajo para la carrera fue aprobada. Ahora está registrado correctamente.";
    $link = "home_user.php";

    $notif = $pdo->prepare("
        INSERT INTO notificaciones (id_usuario, titulo, mensaje, link_interno)
        VALUES (:u, :t, :m, :l)
    ");
    $notif->execute([
        ':u' => $data['id_usuario'],
        ':t' => $titulo,
        ':m' => $mensaje,
        ':l' => $link
    ]);

}

// RECHAZAR
if ($accion === 'rechazar') {

    $pdo->prepare("
        UPDATE solicitudes_legajo
        SET estado = 'rechazado'
        WHERE id_solicitud = :id
    ")->execute([':id' => $id]);

    // Notificar al usuario
    $notif = $pdo->prepare("
        INSERT INTO notificaciones (id_usuario, titulo, mensaje, link_interno)
        VALUES (:u, 'Solicitud rechazada', 'Tu solicitud de legajo fue rechazada por el administrador.', 'home_user.php')
    ");
    $notif->execute([':u' => $data['id_usuario']]);
}

// Volver a la lista
header("Location: solicitudes_legajo.php");
exit;

?>
