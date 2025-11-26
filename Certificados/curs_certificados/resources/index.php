<?php 
/**
 * Archivo: index.php
 * Propósito: página de inicio (landing) del sistema de certificados del CURS.
 * Ajustado para redirigir correctamente al home según el rol,
 * evitando rutas erróneas desde /resources o subcarpetas.
 */

session_start();
$isLogged = isset($_SESSION['id_usuario']);
$rol = $_SESSION['rol'] ?? '';

// Normalizamos ruta base (absoluta desde raíz del proyecto)
$basePath = '/curs_certificados/app/';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Certificados CURS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            background: #f3f4f6;
            margin: 0;
            color: #111827;
        }
        header {
            background: #111827;
            color: #fff;
            padding: 14px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        header h1 { margin: 0; font-size: 20px; }
        nav { display: flex; gap: 10px; }
        button, a.btn {
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid transparent;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-secondary { background: #fff; border-color: #d1d5db; color: #111827; }
        main { max-width: 800px; margin: 60px auto; padding: 0 16px; text-align: center; }
        main h2 { font-size: 28px; margin-bottom: 10px; }
        main p { color: #374151; font-size: 16px; margin-bottom: 30px; }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fff;
            margin: 10% auto;
            padding: 20px;
            border-radius: 10px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            text-align: left;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 22px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover { color: #000; }
    </style>
</head>
<body>

<header>
    <h1>Certificados CURS</h1>
    <nav>
        <?php if ($isLogged): ?>
            <?php if ($rol === 'admin'): ?>
                <a class="btn btn-primary" href="<?= $basePath ?>home_admin.php">Home</a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= $basePath ?>home_user.php">Home</a>
            <?php endif; ?>
            <a class="btn btn-secondary" href="<?= $basePath ?>logout.php">Cerrar sesión</a>
        <?php else: ?>
            <button class="btn btn-primary" onclick="openModal('loginModal')">Iniciar sesión</button>
            <button class="btn btn-secondary" onclick="openModal('registerModal')">Registrarme</button>
        <?php endif; ?>
    </nav>
</header>

<main>
    <h2>Sistema de Gestión de Certificados - CURS</h2>
    <p>Plataforma web para gestionar las solicitudes de certificados de estudiantes del Centro Universitario Regional Saladillo.</p>
    <p>Podés registrarte, iniciar sesión y solicitar tus certificados de forma sencilla y rápida.</p>
</main>

<!-- Modal de login -->
<div id="loginModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('loginModal')">&times;</span>
        <?php include "../app/login.php"; ?>
    </div>
</div>

<!-- Modal de registro -->
<div id="registerModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('registerModal')">&times;</span>
        <?php include "../app/register.php"; ?>
    </div>
</div>

<script>
function openModal(id) {
    document.getElementById(id).style.display = 'block';
}
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
</script>

</body>
</html>
