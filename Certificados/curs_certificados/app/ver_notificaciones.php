<?php
/**
 * Archivo: ver_notificaciones.php
 * Propósito: mostrar notificaciones del estudiante (tabla adaptada)
 * Acceso: rol = 'estudiante'
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar sesión
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'estudiante') {
    header("Location: login.php");
    exit;
}

$id_usuario = $_SESSION['id_usuario'];

// Obtener notificaciones
$sql = "SELECT id_notificacion, titulo, mensaje, link_interno, leido, fecha_envio
        FROM notificaciones
        WHERE id_usuario = :id_usuario
        ORDER BY fecha_envio DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id_usuario' => $id_usuario]);
$notificaciones = $stmt->fetchAll();

// Marcar como leídas
$pdo->prepare("UPDATE notificaciones SET leido = 1 WHERE id_usuario = :id_usuario")->execute([':id_usuario' => $id_usuario]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Notificaciones</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: #f6f7f9; color: #111827; margin: 0; }
        header { background: #111827; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header h1 { margin: 0; font-size: 20px; }
        a.btn { text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 14px; }
        a.btn-back { background: #374151; color: #fff; }
        main { padding: 24px; max-width: 700px; margin: 0 auto; }
        .card { background: #fff; border-radius: 10px; padding: 16px; margin-bottom: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .titulo { font-weight: 600; font-size: 15px; margin-bottom: 6px; }
        .fecha { font-size: 13px; color: #555; margin-top: 6px; }
        .link { display: inline-block; margin-top: 8px; font-size: 13px; color: #1d4ed8; text-decoration: none; }
        .link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<header>
    <h1>Notificaciones</h1>
    <a href="home_user.php" class="btn btn-back">Volver</a>
</header>

<main>
    <h2>Tus notificaciones</h2>

    <?php if (empty($notificaciones)): ?>
        <p>No tenés notificaciones por el momento.</p>
    <?php else: ?>
        <?php foreach ($notificaciones as $n): ?>
            <div class="card">
                <div class="titulo"><?= htmlspecialchars($n['titulo']) ?></div>
                <div><?= htmlspecialchars($n['mensaje']) ?></div>
                <div class="fecha"><?= date('d/m/Y H:i', strtotime($n['fecha_envio'])) ?></div>
                <?php if (!empty($n['link_interno'])): ?>
                    <a class="link" href="<?= htmlspecialchars($n['link_interno']) ?>">Ver más</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

</body>
</html>
