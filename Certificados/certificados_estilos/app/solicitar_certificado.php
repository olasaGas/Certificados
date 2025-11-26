<?php
// solicitar_certificado.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Solo estudiantes
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) ||
    !in_array($_SESSION['rol'], ['estudiante', 'usuario', 'user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int)$_SESSION['id_usuario'];
$nombre  = htmlspecialchars($_SESSION['nombre'] ?? '');

// 1) Traer carreras del usuario + legajo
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

// Si no tiene carreras, mostramos mensaje
if (!$carreras) {
    $sinCarreras = true;
    $mapMaterias = [];
} else {
    $sinCarreras = false;

    // 2) Traer materias de esas carreras
    $idsCarr = array_column($carreras, 'id_carrera');
    
    // Solo consultar si hay IDs de carrera
    if (count($idsCarr) > 0) {
        $place   = implode(',', array_fill(0, count($idsCarr), '?'));
        
        $stmtMat = $pdo->prepare("
            SELECT id_materia, id_carrera, nombre_materia
            FROM materias
            WHERE id_carrera IN ($place)
              AND estado = 'activo'
            ORDER BY nombre_materia
        ");
        $stmtMat->execute($idsCarr);
        $materias = $stmtMat->fetchAll(PDO::FETCH_ASSOC);

        // Armamos estructura carrera -> materias
        $mapMaterias = [];
        foreach ($materias as $m) {
            $cid = $m['id_carrera'];
            if (!isset($mapMaterias[$cid])) $mapMaterias[$cid] = [];
            $mapMaterias[$cid][] = [
                'id_materia'     => (int)$m['id_materia'],
                'nombre_materia' => $m['nombre_materia'],
            ];
        }
    } else {
        $mapMaterias = [];
    }
}

// Contar notificaciones no leídas
$stmtNotif = $pdo->prepare("
    SELECT COUNT(*) 
    FROM notificaciones 
    WHERE id_usuario = :id AND leido = 0
");
$stmtNotif->execute([':id' => $id_user]);
$notif_count = $stmtNotif->fetchColumn();

// Mapeo interno tipo -> id_certificado
$mapTipoCert = [
    'examen'  => 1, // Rendí un examen
    'cursada' => 2, // Asistí a cursada
    'regular' => 3, // Curso como alumno regular
];

$tipoCertJson = htmlspecialchars(json_encode($mapTipoCert), ENT_QUOTES, 'UTF-8');
$materiasJson = json_encode($mapMaterias, JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Solicitar Certificado - C.U.R.S.</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../public/img/logo.png" type="image/png">
    <link rel="stylesheet" href="../public/css/style2.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <style>
        /* Variables y base para garantizar el look */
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
            background-color: var(--light-bg); /* Fondo gris claro */
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .dashboard-main {
            padding: 3rem 2rem;
            max-width: 1400px;
            margin: 0 auto;
            flex-grow: 1; /* Para empujar el footer hacia abajo */
            width: 100%;
        }
        
        /* 2. Tarjeta (El DIV "bonito") */
        .card {
            padding: 2rem;
            background-color: var(--white);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: box-shadow 0.3s ease;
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

        /* 4. Estilos de Formulario (Para asegurar el look de style2.css) */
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
        }
        .form-group input:not([type="checkbox"]), .form-group select, .form-group textarea {
            padding: 0.75rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            width: 100%;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 2px rgba(3, 34, 98, 0.2);
            outline: none;
        }
        
        /* 5. Header (para degradado y navegación) */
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
        .dashboard-nav a { color: rgba(255, 255, 255, 0.9); text-decoration: none; padding: 1rem 1.5rem; font-weight: 500; border-bottom: 3px solid transparent; transition: all 0.3s ease; position: relative; display: flex; align-items: center; gap: 0.5rem; }
        .dashboard-nav a:hover, .dashboard-nav a.active { background: rgba(255, 255, 255, 0.15); border-bottom-color: white; }
        .dashboard-nav a.logout-link { margin-left: auto; }
        .notification-badge { background: #dc2626; color: #fff; font-size: 0.7rem; padding: 0.15rem 0.4rem; border-radius: 10px; position: absolute; top: 0.5rem; right: 0.5rem; }


        /* Estilos de alerta para el mensaje "sin carreras" */
        .alert-error {
            padding: 1.5rem;
            border-radius: var(--border-radius);
            background-color: #fef2f2;
            color: #dc2626;
            border: 1px solid #fca5a5;
            text-align: center;
        }
        .alert-error a {
            color: #dc2626 !important;
        }
        
        /* Checkbox inline fix */
        .checkbox-inline {
            display:flex; 
            align-items:center; 
            gap: 0.5rem; 
            margin-top: 0.5rem;
        }
        .checkbox-inline input[type="checkbox"] {
             width: 18px !important; 
             height: 18px; 
             margin:0;
        }
        .checkbox-inline label {
            margin:0; 
            font-weight: 400; 
            width: auto; 
            color: var(--text-gray);
        }

        /* Footer (ajustes mínimos, ya están en style2.css) */
        .footer-about a { text-decoration: none; }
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

    <h2 class="section-title"><i class="bi bi-file-earmark-text-fill"></i> Solicitud de Certificado</h2>
    <hr style="border: none; border-top: 1px solid #ddd; margin-bottom: 2rem;">

    <div class="card">
        
        <?php if ($sinCarreras): ?>
            <div class="alert-error">
                <p><strong><i class="bi bi-exclamation-triangle-fill"></i> Atención:</strong> No tenés carreras asociadas todavía.</p>
                <p>Por favor, <a href="agregar_carrera.php" style="font-weight: 600;">agrega una carrera</a> desde tu inicio antes de solicitar certificados.</p>
            </div>
        <?php else: ?>
            <form action="nuevo_certificado.php" method="post" id="form-cert" class="form-container">
                
                <div class="form-group">
                    <label for="tipo"><i class="bi bi-award"></i> Tipo de certificado</label>
                    <select name="tipo" id="tipo" required>
                        <option value="">Seleccionar...</option>
                        <option value="examen">Rendí un examen</option>
                        <option value="cursada">Asistí a cursada</option>
                        <option value="regular">Curso como alumno regular</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="carrera"><i class="bi bi-mortarboard"></i> Carrera</label>
                    <select name="id_carrera" id="carrera" required>
                        <option value="">Seleccionar carrera...</option>
                        <?php foreach ($carreras as $c): ?>
                            <option value="<?= (int)$c['id_carrera'] ?>">
                                <?= htmlspecialchars($c['nombre_carrera']) ?>
                                <?php if ($c['legajo']): ?>
                                    (Legajo: <?= htmlspecialchars($c['legajo']) ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" id="grupo-materia" style="display:none;">
                    <label for="materia"><i class="bi bi-book"></i> Materia</label>
                    <select name="id_materia" id="materia">
                        <option value="">Seleccionar materia...</option>
                    </select>
                </div>

                <div class="form-group" id="grupo-examen" style="display:none;">
                    <label for="tipo_examen"><i class="bi bi-calendar-event"></i> Tipo de examen</label>
                    <select name="tipo_examen" id="tipo_examen">
                        <option value="">Seleccionar...</option>
                        <option value="parcial">Parcial</option>
                        <option value="final">Final</option>
                    </select>
                </div>

                <div class="form-group" id="grupo-virtual" style="display:none;">
                    <label><i class="bi bi-globe"></i> Modalidad</label>
                    <div class="checkbox-inline">
                        <input type="checkbox" id="es_virtual" name="es_virtual" value="1">
                        <label for="es_virtual">Marcar si fue de manera virtual</label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="fecha_cert"><i class="bi bi-calendar-date"></i> Fecha que debe figurar en el certificado</label>
                    <input type="date" name="fecha_cert" id="fecha_cert"
                           value="<?= date('Y-m-d') ?>" required>
                    <small><i class="bi bi-info-circle"></i> Por defecto es la fecha actual, pero podés ajustarla.</small>
                </div>

                <div class="form-group">
                    <label for="comentario"><i class="bi bi-chat-dots"></i> Comentario (opcional para el administrador)</label>
                    <textarea name="comentario" id="comentario" rows="3"
                              placeholder="Ej: 'Examen del primer parcial de Sistemas'"></textarea>
                </div>

                <input type="hidden" name="map_tipo" id="map_tipo" value="<?= $tipoCertJson ?>">

                <button type="submit" class="btn-submit">
                    <i class="bi bi-send-fill"></i> Enviar solicitud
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
        <p>© <span>Copyright</span> <strong class="px-1 sitename">C.U.R.S.</strong> <span> 2025 All Rights Reserved - Diseño y desarrollo: alumnos de la E.E.S.T. N°1 (Valentino Olasagaste, Antonieta Yancarelli)</span></p>
    </div>
</footer>

<script>
// Materias por carrera (desde PHP) – JSON ya PARSEADO, sin comillas raras
const MATERIAS_POR_CARRERA = <?= $materiasJson ?> || {};

// Mostrar/ocultar campos según tipo
const selTipo   = document.getElementById('tipo');
const grupoMat  = document.getElementById('grupo-materia');
const grupoExam = document.getElementById('grupo-examen');
const grupoVirt = document.getElementById('grupo-virtual');

function actualizarVisibilidad() {
    const t = selTipo.value;
    
    // Ocultar todos por defecto
    grupoMat.style.display  = 'none';
    grupoExam.style.display = 'none';
    grupoVirt.style.display = 'none';

    // Usamos el valor por defecto ('') que style2.css define como flex para .form-group
    if (t === 'examen') {
        grupoMat.style.display  = ''; // Muestra Materia
        grupoExam.style.display = ''; // Muestra Tipo de Examen
        grupoVirt.style.display = ''; // Muestra Virtual
    } else if (t === 'cursada') {
        grupoMat.style.display  = ''; // Muestra Materia
        grupoExam.style.display = 'none'; // Oculta Tipo de Examen
        grupoVirt.style.display = ''; // Muestra Virtual
    } else if (t === 'regular') {
        grupoMat.style.display  = 'none'; // Oculta Materia
        grupoExam.style.display = 'none'; // Oculta Tipo de Examen
        grupoVirt.style.display = 'none'; // Oculta Virtual
    }
}
selTipo.addEventListener('change', actualizarVisibilidad);
actualizarVisibilidad();

// Cargar materias al cambiar carrera
const selCarrera = document.getElementById('carrera');
const selMateria = document.getElementById('materia');

selCarrera.addEventListener('change', () => {
    const idCarr = selCarrera.value;
    selMateria.innerHTML = '<option value="">Seleccionar materia...</option>';

    if (!idCarr || !MATERIAS_POR_CARRERA[idCarr]) return;

    MATERIAS_POR_CARRERA[idCarr].forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.id_materia;
        opt.textContent = m.nombre_materia;
        selMateria.appendChild(opt);
    });
});
</script>
</body>
</html>