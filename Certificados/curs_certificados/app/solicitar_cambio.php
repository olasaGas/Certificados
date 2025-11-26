<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar usuario
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'estudiante') {
    header("Location: login.php");
    exit;
}

$id_usuario = $_SESSION['id_usuario'];

// Campo permitido
$campo = isset($_GET['campo']) ? trim($_GET['campo']) : '';
$permitidos = ['nombre', 'apellido', 'dni', 'email'];

if (!in_array($campo, $permitidos)) {
    die("Campo inválido.");
}

$mensaje_ok = "";
$mensaje_error = "";

// PROCESO DEL FORM
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nuevo_valor = trim($_POST['nuevo_valor'] ?? '');

    if ($nuevo_valor === '') {
        $mensaje_error = "Debés completar el valor nuevo.";
    } else {

        try {

            // INSERTAR SOLICITUD
            $sql = "
                INSERT INTO solicitudes_cambio_datos
                    (id_usuario, campo, valor_anterior, valor_nuevo, estado, fecha_solicitud)
                SELECT :id_usuario, :campo, u.$campo, :nuevo_valor, 'pendiente', NOW()
                FROM usuarios u
                WHERE u.id_usuario = :id_usuario
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':id_usuario' => $id_usuario,
                ':campo' => $campo,
                ':nuevo_valor' => $nuevo_valor
            ]);

            // SACAR NOMBRE Y APELLIDO DEL USUARIO
            $q = $pdo->prepare("SELECT nombre, apellido FROM usuarios WHERE id_usuario = :id");
            $q->execute([':id' => $id_usuario]);
            $u = $q->fetch();

            // MENSAJE DE NOTIFICACIÓN PARA EL ADMIN
            $mensaje_admin =
                "El usuario " . $u['nombre'] . " " . $u['apellido'] .
                " solicitó cambiar su {$campo}.";

            // ID DEL ADMIN
            $id_admin = 6;

            // CREAR NOTIFICACIÓN PARA EL ADMINISTRADOR
            $notif = $pdo->prepare("
                INSERT INTO notificaciones 
                    (id_usuario, titulo, mensaje, rol_destino, link_interno, leido, fecha_envio)
                VALUES 
                    (:id_admin, 'Solicitud de cambio de datos', :msg, 'admin', 'solicitudes_cambio_admin.php', 0, NOW())
            ");

            $notif->execute([
                ':id_admin' => $id_admin,
                ':msg' => $mensaje_admin
            ]);

            $mensaje_ok = "Solicitud enviada correctamente.";

        } catch (Exception $e) {
            $mensaje_error = "Error al enviar solicitud: " . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Solicitar cambio</title>

<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
body { font-family: system-ui; background:#f6f7f9; margin:0; }
main { max-width:600px; margin:40px auto; background:white; padding:25px; border-radius:12px; }
label { font-weight:600; }
input[type=text] {
    width:100%; padding:10px; border-radius:8px;
    border:1px solid #d1d5db; margin-top:6px; margin-bottom:16px;
}
.btn {
    background:#2563eb; color:white; padding:10px 14px;
    border-radius:8px; border:none; cursor:pointer;
}
.ok { background:#dcfce7; color:#166534; padding:10px; border-radius:8px; margin-bottom:15px; }
.error { background:#fee2e2; color:#b91c1c; padding:10px; border-radius:8px; margin-bottom:15px; }
</style>
</head>

<body>

<main>
<h2>Solicitar cambio de <?= htmlspecialchars($campo) ?></h2>

<?php if ($mensaje_ok): ?>
    <div class="ok"><?= $mensaje_ok ?></div>
<?php endif; ?>

<?php if ($mensaje_error): ?>
    <div class="error"><?= $mensaje_error ?></div>
<?php endif; ?>

<form method="post">

    <label>Nuevo valor para <?= htmlspecialchars($campo) ?></label>
    <input type="text" name="nuevo_valor" placeholder="Ingresá el nuevo valor" required>

    <button class="btn" type="submit">Enviar solicitud</button>
</form>

<br>
<a href="mi_perfil.php" style="text-decoration:none; color:#2563eb;">Volver a Mi Perfil</a>

</main>

</body>
</html>
