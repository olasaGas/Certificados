<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar administrador
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Traer TODAS las solicitudes de cambio de datos
$sql = "
    SELECT 
        s.id_solicitud,
        s.id_usuario,
        s.campo,
        s.valor_anterior,
        s.valor_nuevo,
        s.estado,
        s.fecha_solicitud,
        u.nombre,
        u.apellido
    FROM solicitudes_cambio_datos s
    INNER JOIN usuarios u ON u.id_usuario = s.id_usuario
    ORDER BY s.fecha_solicitud DESC
";

$stmt = $pdo->query($sql);
$solicitudes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Solicitudes de Cambio de Datos</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { font-family: system-ui; background:#f6f7f9; margin:0; }
header { background:#111827; color:white; padding:14px 24px; display:flex; justify-content:space-between; }
a.btn-back { background:#374151; color:white; padding:8px 12px; text-decoration:none; border-radius:6px; }
main { padding:24px; }
table { width:100%; border-collapse:collapse; background:white; border-radius:10px; overflow:hidden; }
th, td { padding:10px; border-bottom:1px solid #e5e7eb; }
th { background:#f3f4f6; font-weight:600; }
.btn-aprobar { background:#16a34a; color:white; padding:6px 10px; text-decoration:none; border-radius:6px; }
.btn-rechazar { background:#dc2626; color:white; padding:6px 10px; text-decoration:none; border-radius:6px; }
.estado-p { color:#d97706; font-weight:600; }
.estado-a { color:#16a34a; font-weight:600; }
.estado-r { color:#dc2626; font-weight:600; }
</style>
</head>
<body>

<header>
    <h2>Solicitudes de Cambio de Datos</h2>
    <a class="btn-back" href="home_admin.php">Volver</a>
</header>

<main>

<?php if (empty($solicitudes)): ?>
    <p>No hay solicitudes de cambio de datos.</p>
<?php else: ?>

<table>
<tr>
    <th>Usuario</th>
    <th>Campo</th>
    <th>Anterior</th>
    <th>Nuevo</th>
    <th>Fecha</th>
    <th>Estado</th>
    <th>Acción</th>
</tr>

<?php foreach ($solicitudes as $s): ?>
<tr>
    <td><?= htmlspecialchars($s['nombre'] . " " . $s['apellido']) ?></td>
    <td><?= htmlspecialchars($s['campo']) ?></td>
    <td><?= htmlspecialchars($s['valor_anterior']) ?></td>
    <td><strong><?= htmlspecialchars($s['valor_nuevo']) ?></strong></td>
    <td><?= date("d/m/Y H:i", strtotime($s['fecha_solicitud'])) ?></td>

    <td>
        <?php if ($s['estado'] === 'pendiente'): ?>
            <span class="estado-p">Pendiente</span>
        <?php elseif ($s['estado'] === 'aprobado'): ?>
            <span class="estado-a">Aprobado</span>
        <?php else: ?>
            <span class="estado-r">Rechazado</span>
        <?php endif; ?>
    </td>

    <td>
        <?php if ($s['estado'] === 'pendiente'): ?>
            <a class="btn-aprobar"
               href="resolver_cambio_datos.php?id=<?= $s['id_solicitud'] ?>&accion=aprobar">
               Aprobar
            </a>
            <a class="btn-rechazar"
               href="resolver_cambio_datos.php?id=<?= $s['id_solicitud'] ?>&accion=rechazar">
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
