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

// Traer solicitudes pendientes
$sql = "
    SELECT 
        sl.id_solicitud,
        sl.id_uc,
        sl.legajo_solicitado,
        sl.estado,
        sl.fecha_solicitud,
        u.id_usuario,
        u.nombre,
        u.apellido,
        c.nombre_carrera
    FROM solicitudes_legajo sl
    INNER JOIN usuario_carreras uc ON sl.id_uc = uc.id_uc
    INNER JOIN usuarios u ON sl.id_usuario = u.id_usuario
    INNER JOIN carreras c ON uc.id_carrera = c.id_carrera
    ORDER BY sl.fecha_solicitud DESC
";
$stmt = $pdo->query($sql);
$solicitudes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Solicitudes de Legajo</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { font-family: system-ui; background:#f6f7f9; margin:0;}
header { background:#111827; color:#fff; padding:14px 24px; display:flex; justify-content:space-between;}
a.btn-back { background:#374151; padding:8px 12px; color:#fff; text-decoration:none; border-radius:6px;}
main { padding:24px; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; }
th, td { padding:10px; border-bottom:1px solid #e5e7eb; font-size:14px; }
th { background:#f9fafb; }
.btn-approve { background:#16a34a; color:#fff; padding:6px 10px; border-radius:6px; text-decoration:none;}
.btn-reject { background:#dc2626; color:#fff; padding:6px 10px; border-radius:6px; text-decoration:none;}
.status-pend { color:#d97706; font-weight:600; }
.status-ok { color:#16a34a; font-weight:600; }
.status-no { color:#dc2626; font-weight:600; }
.topbar {
    background:#111827;
    color:#fff;
    padding:16px 24px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.topbar h1 {
    margin:0;
    font-size:22px;
}

.btn-back {
    background:#374151;
    color:#fff;
    padding:8px 12px;
    text-decoration:none;
    border-radius:6px;
    font-size:14px;
}

.btn-back:hover {
    background:#4b5563;
}

</style>
</head>

<body>
<header class="topbar">
    <h1>Solicitudes de Legajo</h1>
    <a class="btn-back" href="home_admin.php">Volver</a>
</header>


<main>
<h2>Solicitudes recibidas</h2>

<?php if (empty($solicitudes)): ?>
    <p>No hay solicitudes por el momento.</p>
<?php else: ?>

<table>
<tr>
    <th>Usuario</th>
    <th>Carrera</th>
    <th>Legajo solicitado</th>
    <th>Fecha</th>
    <th>Estado</th>
    <th>Acción</th>
</tr>

<?php foreach ($solicitudes as $s): ?>
<tr>
    <td><?= htmlspecialchars($s['nombre'].' '.$s['apellido']) ?></td>
    <td><?= htmlspecialchars($s['nombre_carrera']) ?></td>
    <td><strong><?= htmlspecialchars($s['legajo_solicitado']) ?></strong></td>
    <td><?= date("d/m/Y H:i", strtotime($s['fecha_solicitud'])) ?></td>
    <td>
        <?php if ($s['estado'] === 'pendiente'): ?>
            <span class="status-pend">Pendiente</span>
        <?php elseif ($s['estado'] === 'aprobado'): ?>
            <span class="status-ok">Aprobado</span>
        <?php else: ?>
            <span class="status-no">Rechazado</span>
        <?php endif; ?>
    </td>
    <td>
        <?php if ($s['estado'] === 'pendiente'): ?>
            <a class="btn-approve"
               href="resolver_legajo.php?id=<?= $s['id_solicitud'] ?>&accion=aprobar">
               Aprobar
            </a>

            <a class="btn-reject"
               href="resolver_legajo.php?id=<?= $s['id_solicitud'] ?>&accion=rechazar">
               Rechazar
            </a>
        <?php else: ?>
            —
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>

</table>

<?php endif; ?>
</main>
</body>
</html>
