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

$sql = "
    SELECT 
        sc.id_solicitud,
        sc.id_usuario,
        sc.campo,
        sc.valor_solicitado,
        sc.estado,
        sc.fecha_solicitud,
        u.nombre,
        u.apellido
    FROM solicitudes_cambio sc
    INNER JOIN usuarios u ON sc.id_usuario = u.id_usuario
    ORDER BY sc.fecha_solicitud DESC
";

$stmt = $pdo->query($sql);
$listado = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Solicitudes de Cambio</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:system-ui;background:#f6f7f9;margin:0;}
header{background:#111827;color:#fff;padding:14px 24px;display:flex;justify-content:space-between;}
a.btn-back{background:#374151;color:#fff;padding:8px 12px;border-radius:6px;text-decoration:none;}
main{padding:24px;}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;}
th,td{padding:10px;border-bottom:1px solid #e5e7eb;font-size:14px;}
th{background:#f9fafb;}
.btn-approve{background:#16a34a;padding:6px 10px;color:white;border-radius:6px;text-decoration:none;}
.btn-reject{background:#dc2626;padding:6px 10px;color:white;border-radius:6px;text-decoration:none;}
.status-p{color:#d97706;font-weight:600;}
.status-ok{color:#16a34a;font-weight:600;}
.status-no{color:#dc2626;font-weight:600;}
</style>
</head>

<body>
<header>
    <h1>Solicitudes de Cambio</h1>
    <a class="btn-back" href="home_admin.php">Volver</a>
</header>

<main>
    <h2>Listado</h2>

    <?php if(!$listado): ?>
        <p>No hay solicitudes.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Usuario</th>
                <th>Campo</th>
                <th>Valor solicitado</th>
                <th>Fecha</th>
                <th>Estado</th>
                <th>Acción</th>
            </tr>

            <?php foreach ($listado as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['nombre'].' '.$s['apellido']) ?></td>
                    <td><?= htmlspecialchars($s['campo']) ?></td>
                    <td><strong><?= htmlspecialchars($s['valor_solicitado']) ?></strong></td>
                    <td><?= date("d/m/Y H:i", strtotime($s['fecha_solicitud'])) ?></td>

                    <td>
                        <?php if ($s['estado']==='pendiente'): ?>
                            <span class="status-p">Pendiente</span>
                        <?php elseif ($s['estado']==='aprobado'): ?>
                            <span class="status-ok">Aprobado</span>
                        <?php else: ?>
                            <span class="status-no">Rechazado</span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ($s['estado']==='pendiente'): ?>
                            <a class="btn-approve" 
                               href="resolver_cambio.php?id=<?= $s['id_solicitud'] ?>&accion=aprobar">
                                Aprobar
                            </a>
                            <a class="btn-reject" 
                               href="resolver_cambio.php?id=<?= $s['id_solicitud'] ?>&accion=rechazar">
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
