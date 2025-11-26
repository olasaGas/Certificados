<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? 0;
$accion = $_GET['accion'] ?? '';

if (!$id || !in_array($accion, ['aprobar','rechazar'])) {
    die("Solicitud inválida.");
}

$stmt = $pdo->prepare("
    SELECT sc.id_solicitud, sc.id_usuario, sc.campo, sc.valor_solicitado,
           u.nombre, u.email
    FROM solicitudes_cambio sc
    INNER JOIN usuarios u ON sc.id_usuario = u.id_usuario
    WHERE sc.id_solicitud = :id
    LIMIT 1
");
$stmt->execute([':id' => $id]);
$data = $stmt->fetch();

if (!$data) die("Solicitud no encontrada.");

// Si aprueba → actualizar usuario
if ($accion === 'aprobar') {

    $campo = $data['campo'];
    $valor = $data['valor_solicitado'];

    $upd = $pdo->prepare("UPDATE usuarios SET $campo = :valor WHERE id_usuario = :id");
    $upd->execute([':valor'=>$valor, ':id'=>$data['id_usuario']]);
}

// Actualizar estado
$stmtU = $pdo->prepare("
    UPDATE solicitudes_cambio
    SET estado = :e
    WHERE id_solicitud = :id
");
$stmtU->execute([
    ':e' => ($accion==='aprobar' ? 'aprobado' : 'rechazado'),
    ':id' => $id
]);

// Notificación al usuario
$titulo = ($accion==='aprobar' ? "Solicitud aprobada" : "Solicitud rechazada");
$mensaje = ($accion==='aprobar'
            ? "Tu solicitud de cambio de {$data['campo']} fue aprobada."
            : "Tu solicitud de cambio de {$data['campo']} fue rechazada.");

$stmtN = $pdo->prepare("
    INSERT INTO notificaciones (id_usuario, titulo, mensaje, link_interno, rol_destino)
    VALUES (:id_u, :t, :m, 'mi_perfil.php', 'estudiante')
");
$stmtN->execute([
    ':id_u' => $data['id_usuario'],
    ':t' => $titulo,
    ':m' => $mensaje
]);

header("Location: solicitudes_cambio.php");
exit;
