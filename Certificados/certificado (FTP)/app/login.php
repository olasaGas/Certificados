<?php
/**
 * Archivo: login.php
 * Propósito: autenticar usuarios (administrador o estudiante)
 * Incluye:
 *  - Verificación robusta de contraseñas (hash bcrypt/argon2)
 *  - Rehash automático si cambia el algoritmo
 *  - Detección de cuentas pendientes de activación
 *  - Diseño con botón “ver contraseña”
 */

require_once __DIR__ . '/conexion.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$basePath = BASE_URL . 'app/'; // ✅ Ruta absoluta base para evitar errores

if (isset($_SESSION['id_usuario'], $_SESSION['rol'])) {
    if ($_SESSION['rol'] === 'admin') {
     
if ($user['rol'] === 'admin') {
    header("Location: " . BASE_URL . "app/home_admin.php");
} else {
    header("Location: " . BASE_URL . "app/home_user.php");
}
exit;


// Procesar envío del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Debe completar ambos campos.";
    } else {
        $sql = "SELECT * FROM usuarios WHERE email = :email LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = "No existe una cuenta con ese correo electrónico.";
        } else {
            $stored = trim((string)$user['password']);
            $verified = false;

            // Detectar si parece hash válido
            if (strlen($stored) >= 60 && (strpos($stored, '$2y$') === 0 || strpos($stored, '$argon2') !== false)) {
                if (password_verify($password, $stored)) {
                    $verified = true;

                    // Rehash si el algoritmo cambió
                    if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $upd = $pdo->prepare("UPDATE usuarios SET password = :pw WHERE id_usuario = :id");
                        $upd->execute([':pw' => $newHash, ':id' => $user['id_usuario']]);
                    }
                }
            } elseif ($stored === $password) {
                // Contraseña guardada en texto plano (caso raro)
                $verified = true;
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare("UPDATE usuarios SET password = :pw WHERE id_usuario = :id");
                $upd->execute([':pw' => $newHash, ':id' => $user['id_usuario']]);
            }

            if ($verified) {
                if ((int)$user['status'] === 1) {
                    $_SESSION['id_usuario'] = $user['id_usuario'];
                    $_SESSION['nombre'] = $user['nombre'];
                    $_SESSION['rol'] = $user['rol'];

                    // ✅ Redirección absoluta
                        if ($user['rol'] === 'admin') {
                            header("Location: {$basePath}home_admin.php");
                        } else {
                            header("Location: {$basePath}home_user.php");
                        }

                } else {
                    $error = "Tu cuenta está pendiente de activación por el administrador.";
                }
            } else {
                $error = "Contraseña incorrecta. Verificá los datos e intentá nuevamente.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Inicio de sesión</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: #f6f7f9; margin: 0; color: #222; }
        .wrap { max-width: 400px; margin: 60px auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 24px; }
        h1 { margin: 0 0 16px 0; font-size: 22px; }
        form { display: flex; flex-direction: column; gap: 14px; }
        label { font-size: 14px; }
        input { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; }
        .password-box { position: relative; }
        .toggle-pass {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer;
        }
        .btn { padding: 10px 14px; border: none; border-radius: 8px; font-size: 14px; cursor: pointer; }
        .btn-primary { background: #111827; color: #fff; }
        .error { background: #fee2e2; border: 1px solid #b91c1c; color: #b91c1c; padding: 10px; border-radius: 6px; font-size: 14px; }
        .link { display: inline-block; margin-top: 10px; font-size: 13px; color: #111827; text-decoration: none; }
        .link:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Iniciar sesión</h1>
    <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="">
        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">

        <label for="password">Contraseña</label>
        <div class="password-box">
            <input type="password" id="password_login" name="password" required style="width: 100%; padding-right: 45px;">
            <button type="button" id="togglePassLogin" class="toggle-pass">
                <svg id="iconLogin" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#6b7280" viewBox="0 0 24 24">
                    <path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zm0 12a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9z"/>
                </svg>
            </button>
        </div>

        <button type="submit" class="btn btn-primary">Ingresar</button>
    </form>

    <a class="link" href="register.php">¿No tenés cuenta? Registrate</a>
</div>

<script>
const toggleLogin = document.getElementById('togglePassLogin');
const inputLogin = document.getElementById('password_login');
const iconLogin = document.getElementById('iconLogin');

toggleLogin.addEventListener('click', () => {
    const open = inputLogin.type === 'password';
    inputLogin.type = open ? 'text' : 'password';
    iconLogin.setAttribute('fill', open ? '#111827' : '#6b7280');
});
</script>
</body>
</html>
