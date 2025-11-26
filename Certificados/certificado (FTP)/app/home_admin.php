<?php
/**
 * Archivo: home_admin.php
 * Propósito: panel principal del administrador
 * Dependencias: requiere sesión iniciada y rol = 'admin'
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Asegurar que BASE_URL exista
if (!defined('BASE_URL')) {
    define('BASE_URL', 'https://certificados.saladillo.gob.ar/');
}

// Si no hay sesión => login
if (!isset($_SESSION['id_usuario'], $_SESSION['rol'])) {
    header("Location: " . BASE_URL . "app/login.php");
    exit;
}

// Si no es admin => home_user
if ($_SESSION['rol'] !== 'admin') {
    header("Location: " . BASE_URL . "app/home_user.php");
    exit;
}

$nombre = htmlspecialchars($_SESSION['nombre']);


// ------------------------------------------------------------------
//  Cantidad de notificaciones sin leer para ESTE admin
// ------------------------------------------------------------------
$total_notificaciones = 0;
try {
    $stmtNotif = $pdo->prepare("
        SELECT COUNT(*) 
        FROM notificaciones 
        WHERE id_usuario = :id AND leido = 0
    ");
    $stmtNotif->execute([':id' => $_SESSION['id_usuario']]);
    $total_notificaciones = (int) $stmtNotif->fetchColumn();
} catch (Exception $e) {
    // Si falla, simplemente dejamos el contador en 0
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Inicio - Administrador</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            background: #f6f7f9;
            color: #222;
            margin: 0;
        }
        header {
            background: #111827;
            color: #fff;
            padding: 14px 20px;
        }
        header h1 {
            font-size: 20px;
            margin: 0;
        }
        nav {
            background: #f9fafb;
            padding: 12px 20px;
            display: flex;
            gap: 10px;
            border-bottom: 1px solid #e5e7eb;
            flex-wrap: wrap;
        }
        a.nav-link {
            text-decoration: none;
            color: #111827;
            font-size: 14px;
            padding: 6px 10px;
            border-radius: 6px;
        }
        a.nav-link:hover {
            background: #e5e7eb;
        }
        .logout {
            color: #b91c1c;
            margin-left: auto;
        }

        /*  estilos para el icono de notificaciones */
        .nav-notif {
            position: relative;
        }
        .nav-notif-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background: #b91c1c;
            color: #fff;
            font-size: 11px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        main {
            padding: 24px;
        }
        main h2 {
            margin-top: 0;
            color: #111827;
        }
        main p {
            color: #374151;
            line-height: 1.6;
        }
    </style>
</head>
<body>
<header>
    <h1>Panel del administrador - <?= $nombre ?></h1>
</header>

<nav>
    <a class="nav-link" href="<?= BASE_URL ?>app/usuarios.php">Usuarios</a>
    <a class="nav-link" href="<?= BASE_URL ?>app/solicitudes.php">Solicitudes</a>
    <a class="nav-link" href="<?= BASE_URL ?>app/catalogos.php">Catálogos</a>
    <a class="nav-link" href="<?= BASE_URL ?>app/certificados.php">Certificados</a>
    <a class="nav-link" href="<?= BASE_URL ?>app/solicitudes_legajo.php">Solicitudes de Legajo</a>
    <a class="nav-link" href="<?= BASE_URL ?>app/solicitudes_cambio_admin.php">Cambios de datos</a>

    <a class="nav-link nav-notif" href="<?= BASE_URL ?>app/notificaciones_admin.php" style="margin-left:auto;">
        Notificaciones
        <?php if ($total_notificaciones > 0): ?>
            <span class="nav-notif-badge"><?= $total_notificaciones ?></span>
        <?php endif; ?>
    </a>

    <a class="nav-link logout" href="<?= BASE_URL ?>app/logout.php">Cerrar sesión</a>
</nav>

<main>
    <h2>Panel principal del administrador</h2>
    <p>Desde aquí podés gestionar usuarios, revisar y responder solicitudes, administrar los tipos de certificados y actualizar el catálogo académico (universidades, facultades, carreras y materias).</p>
</main>
</body>
</html>
