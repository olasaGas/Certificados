<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// validar sesión + rol admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id_usuario = $_SESSION['id_usuario'];
$nombre = htmlspecialchars($_SESSION['nombre']);

// traer notificaciones DEL ADMIN
$sql = "SELECT titulo, mensaje, link_interno, leido, fecha_envio 
        FROM notificaciones 
        WHERE id_usuario = :id 
        ORDER BY fecha_envio DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id_usuario]);
$notificaciones = $stmt->fetchAll();

// marcar todas como leídas
if (!empty($notificaciones)) {
    $upd = $pdo->prepare("UPDATE notificaciones SET leido = 1 WHERE id_usuario = :id");
    $upd->execute([':id' => $id_usuario]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Notificaciones del administrador</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background:#f6f7f9; margin:0; color:#222; }
header { background:#111827; color:#fff; padding:14px 20px; display:flex; justify-content:space-between; align-items:center; }
header h1{ font-size:18px; margin:0; }
a.btn-back { text-decoration:none; color:#fff; background:#374151; padding:6px 12px; border-radius:6px; font-size:14px; }
a.btn-back:hover{ background:#4b5563; }
.wrap { max-width:800px; margin:40px auto; background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:24px; }
h2 { color:#111827; margin-top:0; }
.noti { border-bottom:1px solid #e5e7eb; padding:12px 0; }
.noti:last-child { border-bottom:none; }
.fecha { font-size:13px; color:#6b7280; }
.titulo { font-weight:600; }
.msg { margin-top:6px; }
a.link { color:#111827; text-decoration:none; font-size:13px; }
a.link:hover { text-decoration:underline; }
</style>
</head>
<body>

<header>
    <h1>Notificaciones del administrador - <?= $nombre ?></h1>
    <a href="home_admin.php" class="btn-back">Volver</a>
</header>

<div class="wrap">
    <h2>Notificaciones recibidas</h2>

    <?php if (empty($notificaciones)): ?>
        <p>No hay notificaciones nuevas.</p>
    <?php else: ?>
        <?php foreach ($notificaciones as $n): ?>
            <div class="noti">
                <div class="fecha"><?= date("d/m/Y H:i", strtotime($n['fecha_envio'])) ?></div>
                <div class="titulo"><?= htmlspecialchars($n['titulo']) ?></div>
                <div class="msg"><?= nl2br(htmlspecialchars($n['mensaje'])) ?></div>
                <?php if (!empty($n['link_interno'])): ?>
                    <a class="link" href="<?= htmlspecialchars($n['link_interno']) ?>">Ver detalle</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>
