<?php
/**
 * Archivo: home_admin.php
 * Propósito: panel principal del administrador (Estilo Moderno Minimalista)
 * Dependencias: requiere sesión iniciada y rol = 'admin'
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Si no hay sesión, mandalo al login
if (!isset($_SESSION['id_usuario'], $_SESSION['rol'])) {
    header("Location: login.php");
    exit;
}

// Si no es admin, redirigir al home_user
if ($_SESSION['rol'] !== 'admin') {
    header("Location: home_user.php");
    exit;
}

// Usuario admin válido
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
    <title>Panel de Administración - C.U.R.S.</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../public/img/logo.png" type="image/png">
    <link rel="stylesheet" href="../public/css/style2.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <style>
        /* Variables y base de home_user.php */
        :root {
            --primary-blue: #032262;
            --primary-green: #128A42;
            --light-bg: #f5f5f5;
            --white: #ffffff;
            --text-dark: #333;
            --text-gray: #555;
            --shadow: 0 4px 15px rgba(0,0,0,0.1);
            --shadow-hover: 0 8px 25px rgba(0,0,0,0.15);
            --border-radius: 8px;
        }

        body {
            background-color: var(--light-bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            color: var(--text-dark);
        }

        /* 1. Header Sólido (Admin) */
        header {
            background: var(--primary-blue); /* Color sólido, sin degradado */
            color: white;
            padding: 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            padding: 0;
        }

        .header-top {
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        header h1 {
            font-size: 1.4rem;
            font-weight: 600;
            margin: 0;
        }
        
        /* 2. Navegación (Admin) */
        .dashboard-nav {
            display: flex;
            gap: 0;
            flex-wrap: wrap;
            padding: 0;
        }

        .dashboard-nav a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            padding: 1rem 1.5rem;
            font-size: 0.95rem;
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .dashboard-nav a:hover, .dashboard-nav a.active {
            background: rgba(255, 255, 255, 0.15);
            border-bottom-color: white;
        }
        
        .dashboard-nav a.logout-link {
            margin-left: auto;
            color: #ffcccc;
        }

        .dashboard-nav a.logout-link:hover {
            background: rgba(220, 38, 38, 0.3);
            border-bottom-color: #ffcccc;
        }

        .notification-badge {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: #dc2626;
            color: #fff;
            font-size: 0.7rem;
            padding: 0.15rem 0.4rem;
            border-radius: 10px;
            font-weight: 700;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        /* 3. Contenido Principal */
        .dashboard-main {
            padding: 3rem 2rem;
            max-width: 1400px;
            margin: 0 auto;
            flex-grow: 1;
            width: 100%;
        }

        /* 4. Welcome Banner Minimalista */
        .welcome-banner {
            background: var(--white); /* Fondo blanco sólido */
            border: 1px solid #e5e7eb;
            color: var(--text-dark);
            padding: 2rem 2.5rem;
            border-radius: 15px;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow);
        }

        .welcome-banner h2 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-blue);
        }

        .welcome-banner p {
            margin: 0;
            font-size: 1rem;
            color: var(--text-gray);
        }
        
        /* 5. Quick Links Grid (Admin Actions) */
        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .quick-link-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-dark);
            transition: all 0.3s ease;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 1rem;
            border-left: 5px solid var(--primary-blue); /* Destaca con el color principal */
        }

        .quick-link-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
            border-left-color: var(--primary-green);
        }

        .quick-link-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
            background: var(--primary-green); /* Color sólido de acento */
            color: white;
        }

        .quick-link-content h4 {
            margin: 0 0 0.3rem 0;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--primary-blue);
        }

        .quick-link-content p {
            margin: 0;
            font-size: 0.9rem;
            color: var(--text-gray);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .header-top { flex-direction: column; gap: 0.5rem; align-items: flex-start; }
            .dashboard-nav a { padding: 0.8rem 1rem; font-size: 0.85rem; }
            .dashboard-main { padding: 2rem 1rem; }
            .welcome-banner { padding: 2rem 1.5rem; }
            .quick-links { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<header>
    <div class="header-content">
        <div class="header-top">
            <h1>Panel de Administración - C.U.R.S.</h1>
        </div>
        
        <nav class="dashboard-nav">
            <a class="active" href="home_admin.php">
                <i class="bi bi-house-door-fill"></i> Inicio
            </a>
            <a href="usuarios.php">
                <i class="bi bi-people-fill"></i> Usuarios
            </a>
            <a href="solicitudes.php">
                <i class="bi bi-file-text-fill"></i> Sol. Certificados
            </a>
             <a href="solicitudes_legajo.php">
                <i class="bi bi-person-badge-fill"></i> Sol. Legajo
            </a>
            <a href="catalogos.php">
                <i class="bi bi-list-columns-reverse"></i> Catálogos
            </a>
            <a href="notificaciones_admin.php">
                <i class="bi bi-bell"></i> Notificaciones
                <?php if ($total_notificaciones > 0): ?>
                    <span class="notification-badge"><?= $total_notificaciones ?></span>
                <?php endif; ?>
            </a>
            <a class="logout-link" href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Cerrar sesión
            </a>
        </nav>
    </div>
</header>

<main class="dashboard-main">
    
    <div class="welcome-banner">
        <h2>¡Bienvenido, <?= $nombre ?>!</h2>
        <p>Utilice esta interfaz para gestionar usuarios, solicitudes y catálogos de cursos.</p>
    </div>

    <h2 style="color: var(--primary-blue); margin-bottom: 1.5rem;"><i class="bi bi-grid-fill" style="color: var(--primary-green); margin-right: 0.5rem;"></i> Acciones Rápidas</h2>

    <div class="quick-links">
        
        <a class="quick-link-card" href="usuarios.php">
            <div class="quick-link-icon" style="background: var(--primary-blue);">
                <i class="bi bi-person-circle"></i>
            </div>
            <div class="quick-link-content">
                <h4>Gestión de Usuarios</h4>
                <p>Ver, editar y crear cuentas de estudiantes.</p>
            </div>
        </a>

        <a class="quick-link-card" href="solicitudes.php">
            <div class="quick-link-icon">
                <i class="bi bi-list-check"></i>
            </div>
            <div class="quick-link-content">
                <h4>Certificados Pendientes</h4>
                <p>Revisar y resolver solicitudes de certificados.</p>
            </div>
        </a>
        
        <a class="quick-link-card" href="solicitudes_legajo.php">
            <div class="quick-link-icon" style="background: #e2a03f;">
                <i class="bi bi-person-badge"></i>
            </div>
            <div class="quick-link-content">
                <h4>Legajos Pendientes</h4>
                <p>Aprobar o rechazar solicitudes de asignación de legajo.</p>
            </div>
        </a>

        <a class="quick-link-card" href="catalogos.php">
            <div class="quick-link-icon" style="background: #3f9be2;">
                <i class="bi bi-book"></i>
            </div>
            <div class="quick-link-content">
                <h4>Catálogo de Cursos</h4>
                <p>Administrar carreras y materias disponibles.</p>
            </div>
        </a>
        
        <a class="quick-link-card" href="certificados.php">
            <div class="quick-link-icon" style="background: var(--primary-green);">
                <i class="bi bi-patch-check"></i>
            </div>
            <div class="quick-link-content">
                <h4>Tipos de Certificados</h4>
                <p>Configurar los modelos de certificados disponibles.</p>
            </div>
        </a>
        
        <a class="quick-link-card" href="solicitudes_cambio_admin.php">
            <div class="quick-link-icon" style="background: #8b5cf6;">
                <i class="bi bi-arrow-repeat"></i>
            </div>
            <div class="quick-link-content">
                <h4>Cambios de Datos</h4>
                <p>Gestionar solicitudes de actualización de datos de usuario.</p>
            </div>
        </a>
    </div>

</main>

</body>
</html>