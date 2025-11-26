<?php
require_once __DIR__ . '/conexion.php';

function registrarNotificacion($pdo, $id_usuario, $titulo, $mensaje, $link_interno = null) {
    $sql = "INSERT INTO notificaciones (id_usuario, titulo, mensaje, link_interno, fecha_envio, leido)
            VALUES (:id_usuario, :titulo, :mensaje, :link_interno, NOW(), 0)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id_usuario' => $id_usuario,
        ':titulo' => $titulo,
        ':mensaje' => $mensaje,
        ':link_interno' => $link_interno
    ]);
}
?>
