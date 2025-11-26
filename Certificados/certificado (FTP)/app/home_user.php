<?php
/**
 * Archivo: home_user.php
 * Propósito: panel principal del estudiante (renovado con gestión de carreras + estado de solicitudes)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

if (!defined('BASE_URL')) {
    define('BASE_URL', 'https://certificados.saladillo.gob.ar/');
}


// Validar sesión
if (!isset($_SESSION['id_usuario'], $_SESSION['rol'])) {
    header("Location: login.php");
    exit;
}

// Si entra un admin → sacarlo
if ($_SESSION['rol'] === 'admin') {
    header("Location: home_admin.php");
    exit;
}

if (!in_array($_SESSION['rol'], ['estudiante', 'usuario', 'user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_usuario'];
$nombre = htmlspecialchars($_SESSION['nombre']);

// Traer carreras del usuario
$stmtCarr = $pdo->prepare("
    SELECT 
        uc.id_uc,
        uc.id_carrera,
        uc.legajo,
        c.nombre_carrera
    FROM usuario_carreras uc
    INNER JOIN carreras c ON uc.id_carrera = c.id_carrera
    WHERE uc.id_usuario = :id
");
$stmtCarr->execute([':id' => $id_user]);
$carreras = $stmtCarr->fetchAll(PDO::FETCH_ASSOC);

// Contar notificaciones no leídas
$stmtNotif = $pdo->prepare("
    SELECT COUNT(*) 
    FROM notificaciones 
    WHERE id_usuario = :id AND leido = 0
");
$stmtNotif->execute([':id' => $id_user]);
$notif_count = $stmtNotif->fetchColumn();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Inicio - Estudiante</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        body { font-family: system-ui, Segoe UI, Roboto, Arial; background:#f6f7f9; margin:0; color:#111827; }
        header { background:#111827; color:#fff; padding:16px 24px; }
        header h1 { margin:0; font-size:22px; }

        nav { background:#f9fafb; padding:12px 24px; display:flex; gap:12px; border-bottom:1px solid #e5e7eb; }
        a.nav-link { color:#111827; text-decoration:none; padding:8px 14px; border-radius:8px; font-size:14px; }
        a.nav-link:hover { background:#e5e7eb; }
        a.logout { margin-left:auto; color:#b91c1c; }

        main { padding:32px; max-width:900px; margin:auto; }

        .card { background:#fff; padding:20px; border-radius:10px; box-shadow:0 1px 3px rgba(0,0,0,0.1); margin-bottom:30px; }
        .card h2 { margin-top:0; }

        table { width:100%; border-collapse:collapse; margin-top:16px; }
        th, td { padding:12px; border-bottom:1px solid #e5e7eb; font-size:14px; }
        th { background:#f9fafb; }

        .btn-sm { padding:6px 10px; font-size:12px; text-decoration:none; border-radius:6px; color:#fff; }
        .btn-add { background:#16a34a; }
        .btn-edit { background:#2563eb; }
        .btn-add:hover { background:#15803d; }
        .btn-edit:hover { background:#1e40af; }

        .sin-legajo { color:#b91c1c; font-style:italic; }
        .pendiente { color:#d97706; font-weight:600; }
    </style>
</head>

<body>

<header>
    <h1>Bienvenido, <?= $nombre ?></h1>
</header>

<nav>
    <a class="nav-link" href="<?= BASE_URL ?>app/mi_perfil.php">Mi Perfil</a>
    <a class="nav-link" href="<?= BASE_URL ?>app/solicitar_certificado.php">Solicitar certificado</a>
    <a class="nav-link" href="<?= BASE_URL ?>app/mis_solicitudes.php">Mis solicitudes</a>

    <a class="nav-link" href="<?= BASE_URL ?>app/notificaciones.php" style="position:relative;">
        Notificaciones
        <?php if ($notif_count > 0): ?>
            <span style="
                position:absolute;
                top:-6px;
                right:-10px;
                background:#dc2626;
                color:#fff;
                font-size:11px;
                padding:2px 6px;
                border-radius:999px;
            "><?= $notif_count ?></span>
        <?php endif; ?>
    </a>

    <a class="nav-link logout" href="<?= BASE_URL ?>app/logout.php">Cerrar sesión</a>
</nav>

<main>

    <div class="card">
        <h2>Mis Carreras</h2>
        <a class="btn-sm btn-add" href="<?= BASE_URL ?>app/agregar_carrera.php">Agregar carrera</a>

        <p>Acá podés ver tus carreras y gestionar los legajos correspondientes.</p>

        <?php if (empty($carreras)): ?>
            <p>No tenés carreras registradas actualmente.</p>
        <?php else: ?>


        <table>
            <tr>
                <th>Carrera</th>
                <th>Legajo</th>
                <th>Acción</th>
            </tr>

            <?php foreach ($carreras as $c): ?>

            <?php
                // Ver si hay solicitud pendiente
                $stmtPend = $pdo->prepare("
                    SELECT estado 
                    FROM solicitudes_legajo
                    WHERE id_uc = :id_uc
                    ORDER BY fecha_solicitud DESC
                    LIMIT 1
                ");
                $stmtPend->execute([':id_uc' => $c['id_uc']]);
                $pend = $stmtPend->fetch();
            ?>

            <tr>
                <td><?= htmlspecialchars($c['nombre_carrera']) ?></td>

                <td>
                    <?php
                    if ($pend && $pend['estado'] === 'pendiente') {
                        echo "<span class='pendiente'>Pendiente</span>";
                    } elseif ($c['legajo']) {
                        echo htmlspecialchars($c['legajo']);
                    } else {
                        echo "<span class='sin-legajo'>Sin legajo</span>";
                    }
                    ?>
                </td>

                <td>
                    <?php if ($pend && $pend['estado'] === 'pendiente'): ?>
                        <span class="pendiente">En revisión</span>

                    <?php elseif ($c['legajo']): ?>
                        <a class="btn-sm btn-edit" href="<?= BASE_URL ?>app/solicitar_legajo.php?id_uc=<?= $c['id_uc'] ?>">Modificar</a>

                    <?php else: ?>
                        <a class="btn-sm btn-add" href="<?= BASE_URL ?>app/solicitar_legajo.php?id_uc=<?= $c['id_uc'] ?>">Solicitar legajo</a>
                    <?php endif; ?>
                </td>
            </tr>

            <?php endforeach; ?>
        </table>

        <?php endif; ?>
    </div>

</main>

</body>
</html>
