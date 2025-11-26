<?php
/**
 * Archivo: mis_solicitudes.php
 * Propósito: mostrar al estudiante todas las solicitudes realizadas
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

$id_usuario = (int)$_SESSION['id_usuario'];

// Ahora usamos id_materia y la tabla materias
$sql = "SELECT 
            s.id_solicitud,
            s.fecha_solicitud,
            s.estado,
            s.ruta_pdf_generado,
            s.id_materia,
            c.nombre_carrera,
            cert.nombre_certificado,
            m.nombre_materia
        FROM solicitudes s
        INNER JOIN carreras c    ON s.id_carrera = c.id_carrera
        INNER JOIN certificados cert ON s.id_certificado = cert.id_certificado
        LEFT JOIN materias m     ON s.id_materia = m.id_materia
        WHERE s.id_usuario = :id_usuario
        ORDER BY s.fecha_solicitud DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id_usuario' => $id_usuario]);
$solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Mis Solicitudes</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: #f6f7f9; color: #111827; margin: 0; }
        header { background: #111827; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header h1 { margin: 0; font-size: 20px; }
        a.btn { text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 14px; }
        a.btn-back { background: #374151; color: #fff; }
        main { padding: 24px; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        th, td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: left; font-size: 14px; }
        th { background: #f9fafb; font-weight: 600; }
        tr:hover { background: #f3f4f6; }
        .estado { font-weight: 600; text-transform: capitalize; }
        .pendiente { color: #b91c1c; }
        .aceptado { color: #16a34a; }
        .rechazado { color: #dc2626; }
        .link { color: #1d4ed8; text-decoration:none; font-weight:500; }
        .link:hover { text-decoration:underline; }
    </style>
</head>
<body>

<header>
    <h1>Mis Solicitudes</h1>
    <a href="home_user.php" class="btn btn-back">Volver</a>
</header>

<main>
    <h2>Historial de solicitudes</h2>

    <?php if (empty($solicitudes)): ?>
        <p>No realizaste ninguna solicitud todavía.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Certificado</th>
                    <th>Carrera</th>
                    <th>Materia</th>
                    <th>Estado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($solicitudes as $s): ?>
                    <?php
                        $estado_class = htmlspecialchars($s['estado']);
                        $estado_label = ucfirst($s['estado']);
                        $materia = $s['id_materia'] ? htmlspecialchars($s['nombre_materia']) : '—';
                    ?>
                    <tr>
                        <td><?= (int)$s['id_solicitud'] ?></td>
                        <td><?= htmlspecialchars(date('d/m/Y', strtotime($s['fecha_solicitud']))) ?></td>
                        <td><?= htmlspecialchars($s['nombre_certificado']) ?></td>
                        <td><?= htmlspecialchars($s['nombre_carrera']) ?></td>
                        <td><?= $materia ?></td>
                        <td><span class="estado <?= $estado_class ?>"><?= $estado_label ?></span></td>
                        <td>
                            <a href="ver_mi_solicitud.php?id=<?= (int)$s['id_solicitud'] ?>" class="link">Ver</a>
                            <?php if ($s['estado'] === 'aceptado' && !empty($s['ruta_pdf_generado'])): ?>
                                <br>
                            <?php if ($s['estado'] === 'aceptado' && !empty($s['ruta_pdf_generado'])): ?>
                                <br>
                                <a href="../<?= htmlspecialchars($s['ruta_pdf_generado']) ?>" 
                                class="link" target="_blank">Ver PDF</a>
                            <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

</body>
</html>
