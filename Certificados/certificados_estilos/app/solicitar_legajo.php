<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar rol (Solo estudiantes)
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || !in_array($_SESSION['rol'], ['estudiante', 'usuario', 'user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int)$_SESSION['id_usuario'];
$id_uc = isset($_GET['id_uc']) ? (int)$_GET['id_uc'] : 0;

if ($id_uc <= 0) die("ID de registro de carrera inválido.");

// Traer datos correctos de la asociación usuario-carrera
$stmt = $pdo->prepare("
    SELECT 
        uc.id_uc,
        uc.id_usuario,
        uc.id_carrera,
        uc.legajo,
        c.nombre_carrera,
        u.nombre,
        u.apellido
    FROM usuario_carreras uc
    INNER JOIN carreras c ON uc.id_carrera = c.id_carrera
    INNER JOIN usuarios u ON uc.id_usuario = u.id_usuario
    WHERE uc.id_uc = :id_uc AND uc.id_usuario = :id_user
    LIMIT 1
");
$stmt->execute([':id_uc' => $id_uc, ':id_user' => $id_user]);
$data = $stmt->fetch();

if (!$data) die("Registro de carrera o usuario no encontrado.");

// Verificar si ya hay una solicitud pendiente o aprobada
$stmtCheck = $pdo->prepare("
    SELECT id_solicitud, estado, legajo_solicitado, fecha_solicitud
    FROM solicitudes_legajo 
    WHERE id_uc = :id_uc AND id_usuario = :id_user 
    AND estado IN ('pendiente', 'aprobado')
    ORDER BY fecha_solicitud DESC LIMIT 1
");
$stmtCheck->execute([':id_uc' => $id_uc, ':id_user' => $id_user]);
$solicitud_existente = $stmtCheck->fetch();

$mensaje_error = "";
$mensaje_ok = "";

// Lógica de procesamiento de formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($solicitud_existente) {
        $mensaje_error = "Ya existe una solicitud de legajo <strong>" . htmlspecialchars($solicitud_existente['estado']) . "</strong> para esta carrera.";
    } else {
        $legajo_solicitado = trim($_POST['legajo'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9]{1,20}$/', $legajo_solicitado)) {
            $mensaje_error = "El formato de legajo no es válido (máximo 20 caracteres alfanuméricos).";
        } else {
            // Insertar solicitud
            $insert = $pdo->prepare("
                INSERT INTO solicitudes_legajo 
                (id_uc, id_usuario, legajo_solicitado, estado, fecha_solicitud)
                VALUES (:id_uc, :id_user, :legajo, 'pendiente', NOW())
            ");
            if ($insert->execute([
                ':id_uc' => $id_uc,
                ':id_user' => $id_user,
                ':legajo' => $legajo_solicitado
            ])) {
                $mensaje_ok = "Solicitud de legajo enviada con éxito. Un administrador la revisará pronto.";
                // Recargar el estado para mostrar el mensaje de solicitud_existente
                header("Location: solicitar_legajo.php?id_uc=" . $id_uc . "&msg=ok");
                exit;
            } else {
                $mensaje_error = "Error al registrar la solicitud en la base de datos.";
            }
        }
    }
}

// Mensaje de éxito después de redirección
if (isset($_GET['msg']) && $_GET['msg'] === 'ok') {
    $mensaje_ok = "Solicitud de legajo enviada con éxito. Un administrador la revisará pronto.";
}

// Contar notificaciones no leídas (Para el badge en el header)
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
    <meta charset="UTF-8">
    <title>Solicitar Legajo - C.U.R.S.</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../public/img/logo.png" type="image/png">
    <link rel="stylesheet" href="../public/css/style2.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <style>
        /* Variables y base para garantizar el look (Copiado de style2.css) */
        :root {
            --primary-blue: #032262;
            --primary-green: #128A42;
            --light-bg: #f5f5f5;
            --white: #ffffff;
            --text-dark: #333;
            --text-gray: #555;
            --shadow: 0 4px 15px rgba(0,0,0,0.1);
            --border-radius: 8px;
        }
        
        /* 1. Body y Layout Principal */
        body {
            background-color: var(--light-bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .dashboard-main {
            padding: 3rem 2rem;
            max-width: 800px; /* Reducido para un formulario centrado */
            margin: 0 auto;
            flex-grow: 1; 
            width: 100%;
        }
        
        /* 2. Tarjeta base (El DIV "bonito") */
        .card {
            padding: 2rem;
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: box-shadow 0.3s ease;
            border-left: 5px solid var(--primary-green);
        }
        .card:hover {
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        /* 3. Estilo del Título de Sección */
        .section-title {
            color: var(--primary-blue);
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }
        .section-title i {
            margin-right: 0.75rem;
            color: var(--primary-green);
        }
        
        /* 4. Header (para degradado y navegación) */
        header {
            background: linear-gradient(90deg, var(--primary-blue), var(--primary-green) 100%);
            color: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0;
        }
        .header-top { padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; }
        .dashboard-nav { display: flex; gap: 0; flex-wrap: wrap; padding: 0; }
        .dashboard-nav a { 
            color: rgba(255, 255, 255, 0.9); 
            text-decoration: none; 
            padding: 1rem 1.5rem; 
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
        .dashboard-nav a.logout-link { margin-left: auto; }
        .notification-badge { 
            background: #dc2626; 
            color: #fff; 
            font-size: 0.7rem; 
            padding: 0.15rem 0.4rem; 
            border-radius: 10px; 
            position: absolute; 
            top: 0.5rem; 
            right: 0.5rem; 
        }

        /* 5. Estilos de Formulario (para form-container y form-group) */
        .form-container {
            padding-top: 1rem;
            border-top: 1px dashed #eee;
            margin-top: 1rem;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            margin-bottom: 1.5rem;
        }
        .form-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }
        .form-group label i {
            color: var(--primary-green);
            margin-right: 0.5rem;
        }
        .form-group input, .form-group select, .form-group textarea {
            padding: 0.75rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            width: 100%;
        }
        
        .btn-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(90deg, var(--primary-green), #0d6e36);
            color: var(--white);
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            text-transform: uppercase;
            box-shadow: 0 4px 10px rgba(18, 138, 66, 0.4);
            transition: all 0.3s ease;
            text-decoration: none;
        }

        /* Estilos de Alertas */
        .card-alert-error {
            border-left: 5px solid #dc3545; 
            color: #721c24; 
            background-color: #f8d7da; 
            padding: 1rem; 
            margin-bottom: 1.5rem;
            border-radius: var(--border-radius);
        }
        .card-alert-ok {
            border-left: 5px solid var(--primary-green); 
            color: #0e6f36; 
            background-color: #d4edda; 
            padding: 1rem; 
            margin-bottom: 1.5rem;
            border-radius: var(--border-radius);
        }

        /* Estilo específico para la información de carrera */
        .carrera-info {
            background-color: var(--light-bg);
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
        }
        .carrera-info p {
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-blue);
        }
        .carrera-info span {
            font-weight: 400;
            color: var(--text-dark);
            font-size: 1rem;
        }

        /* Estilo para solicitud pendiente/aprobada */
        .solicitud-existente {
            background-color: #fffbe6;
            border-left: 5px solid #f6ad55;
            color: #a05000;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: var(--border-radius);
            font-size: 1.1rem;
        }
        .solicitud-existente strong {
            color: #b97d00;
        }
        
        /* FOOTER (estructura básica) */
        .footer { background-color: var(--primary-blue); color: white; padding: 2rem 0 1rem; width: 100%; }
        .footer-top { max-width: 1400px; margin: 0 auto; padding: 0 2rem; }
        .footer-about { padding-bottom: 1.5rem; }
        .footer-about .sitename { font-size: 1.5rem; font-weight: 700; margin-bottom: 1rem; display: block; }
        .footer-contact p { margin-bottom: 0.5rem; font-size: 0.9rem; }
        .footer-contact a { color: rgba(255, 255, 255, 0.8); text-decoration: none; transition: color 0.3s; }
        .footer-contact a:hover { color: var(--primary-green); }
        .social-links a { color: white; font-size: 1.2rem; margin-right: 1rem; transition: color 0.3s; }
        .social-links a:hover { color: var(--primary-green); }
        .copyright { text-align: center; font-size: 0.8rem; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        .container2 { display: flex; align-items: center; justify-content: flex-end; gap: 1.5rem; }
        @media (max-width: 768px) {
            .container2 { justify-content: center; }
            .header-top { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

<header>
    <div class="header-content">
        <div class="header-top">
            <h1>Centro Universitario Regional Saladillo</h1>
        </div>
        <nav class="dashboard-nav">
            <a href="home_user.php">
                <i class="bi bi-house-door-fill"></i> Inicio
            </a>
            <a href="mi_perfil.php">
                <i class="bi bi-person"></i> Mi Perfil
            </a>
            <a href="mis_solicitudes.php">
                <i class="bi bi-list-check"></i> Mis solicitudes
            </a>
            <a href="notificaciones.php">
                <i class="bi bi-bell"></i> Notificaciones
                <?php if ($notif_count > 0): ?>
                    <span class="notification-badge"><?= $notif_count ?></span>
                <?php endif; ?>
            </a>
            <a class="logout-link" href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Cerrar sesión
            </a>
        </nav>
    </div>
</header>

<main class="dashboard-main">
    <h2 class="section-title"><i class="bi bi-card-heading"></i> Solicitud de Legajo</h2>
    
    <div class="card">
        <h3>
            <?= htmlspecialchars($data['nombre'] . " " . $data['apellido']) ?>
        </h3>

        <div class="carrera-info">
            <p><i class="bi bi-mortarboard-fill"></i> Carrera: <span><?= htmlspecialchars($data['nombre_carrera']) ?></span></p>
            <p><i class="bi bi-person-badge"></i> Legajo actual: <span><?= empty($data['legajo']) ? 'No asignado' : htmlspecialchars($data['legajo']) ?></span></p>
        </div>

        <?php if (!empty($mensaje_error)): ?>
            <div class="card-alert-error">
                <p><i class="bi bi-x-octagon-fill"></i> <?= $mensaje_error ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($mensaje_ok)): ?>
            <div class="card-alert-ok">
                <p><i class="bi bi-check-circle-fill"></i> <?= $mensaje_ok ?></p>
            </div>
        <?php endif; ?>

        <?php if ($solicitud_existente): ?>
            
            <div class="solicitud-existente">
                <i class="bi bi-info-circle-fill"></i> 
                <?php if ($solicitud_existente['estado'] === 'pendiente'): ?>
                    Ya existe una solicitud <strong>PENDIENTE</strong> (Legajo: <strong><?= htmlspecialchars($solicitud_existente['legajo_solicitado']) ?></strong>) desde el <?= date("d/m/Y", strtotime($solicitud_existente['fecha_solicitud'])) ?>.
                    Debes esperar a que un administrador la apruebe o rechace.
                <?php elseif ($solicitud_existente['estado'] === 'aprobado'): ?>
                    ¡Tu solicitud fue <strong>APROBADA</strong>! Tienes asignado el Legajo: <strong><?= htmlspecialchars($solicitud_existente['legajo_solicitado']) ?></strong>.
                    Este legajo se asociará a tu perfil.
                <?php endif; ?>
            </div>
            
            <a href="home_user.php" class="btn-submit" style="background: var(--primary-blue); margin-top: 1rem;">
                <i class="bi bi-house-door-fill"></i> Volver al inicio
            </a>
            
        <?php elseif (!empty($data['legajo'])): ?>
            
            <div class="card-alert-ok" style="border-left-color: var(--primary-blue);">
                <i class="bi bi-check-circle-fill"></i> 
                Ya tienes un legajo asignado (<strong><?= htmlspecialchars($data['legajo']) ?></strong>). No es necesario solicitar uno nuevo.
            </div>

            <a href="home_user.php" class="btn-submit" style="background: var(--primary-blue); margin-top: 1rem;">
                <i class="bi bi-house-door-fill"></i> Volver al inicio
            </a>

        <?php else: ?>
            
            <p style="margin-bottom: 1.5rem; color: var(--text-gray);">
                Ingresa el número de legajo o matrícula que te fue asignado por la institución correspondiente a tu carrera.
            </p>

            <form action="solicitar_legajo.php?id_uc=<?= $id_uc ?>" method="POST" class="form-container">
                <div class="form-group">
                    <label for="legajo"><i class="bi bi-input-cursor-text"></i> Número de Legajo/Matrícula</label>
                    <input type="text" name="legajo" id="legajo" required 
                           placeholder="Ej: 123456" 
                           maxlength="20" style="text-transform: uppercase;">
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="bi bi-send-fill"></i> Enviar Solicitud de Legajo
                </button>
            </form>
            
        <?php endif; ?>
    </div>
</main>

<footer id="footer" class="footer">
    <div class="container footer-top">
        <div class="row gy-4">
            <div class="col-lg-4 col-md-6 footer-about">
                <a href="https://curs.saladillo.gob.ar/" class="logo d-flex align-items-center">
                    <span class="sitename">C.U.R.S.</span>
                </a>
                <div class="footer-contact pt-3">
                    <p><strong>Dirección:</strong><span>
                        <a href="https://www.google.com/maps/@-35.6296537,-59.7650601,337m/data=!3m1!1e3?authuser=0&entry=ttu&g_ep=EgoyMDI1MTEwOS4wIKXMDSoASAFQAw%3D%3D" target="_blank" rel="noopener noreferrer">
                            Zamorano 2960, Saladillo, Buenos Aires
                        </a>
                    </span></p>
                    <p><strong>Teléfono:</strong> <span>
                        <a href="tel:+54 9 2344 431190" target="_blank" rel="noopener noreferrer">
                            (2344) 43-1190
                        </a>
                    </span></p>
                    <p><strong>WhatsApp:</strong> <span>
                        <a href="https://wa.me/5492345653563" target="_blank" rel="noopener noreferrer"> (2345) 65-3563</a>
                    </span></p>
                    <p><strong>Email:</strong> <span>
                        <a href="https://mail.google.com/mail/?view=cm&fs=1&to=curs@saladillo.gob.ar" target="_blank" rel="noopener noreferrer">
                            curs@saladillo.gob.ar
                        </a>
                    </span></p>
                </div>
                <div class="social-links d-flex mt-4">
                    <a href="https://www.facebook.com/curs.saladillo" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="https://www.instagram.com/curs.saladillo/" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-instagram"></i>
                    </a>
                </div>
            </div>

            <div class="col-lg-6 col-md-12 container2">
                <a href="https://www.saladillo.gob.ar/"><img src="../public/img/Saladillo_logo.png" height="90" width="230" class="align-items-center justify-content-center" alt="Logo Saladillo"></a>
                <a href="https://www.saladillo.gob.ar/"><img src="../public/img/MejorConVos_logo.png" height="70" width="230" class="align-items-center justify-content-center" alt="Logo Mejor Con Vos"></a>
            </div>
        </div>
    </div>

    <div class="container copyright text-center mt-1">
        <p>© <span>Copyright</span> <strong class="px-1 sitename">C.U.R.S.</strong> <span> 2025 All Rights Reserved - Diseño y desarrollo: alumnos de la E.E.S. N° 2.</span></p>
    </div>
</footer>

</body>
</html>