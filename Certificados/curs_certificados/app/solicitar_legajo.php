<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar rol
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'estudiante') {
    header("Location: login.php");
    exit;
}

$id_uc = isset($_GET['id_uc']) ? (int)$_GET['id_uc'] : 0;
if ($id_uc <= 0) die("ID inválido.");

// Traer datos correctos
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
    WHERE uc.id_uc = :id_uc
    LIMIT 1
");
$stmt->execute([':id_uc' => $id_uc]);
$data = $stmt->fetch();

if (!$data) die("Registro no encontrado.");

// Verificar si ya hay una solicitud pendiente
$stmtCheck = $pdo->prepare("
    SELECT id_solicitud 
    FROM solicitudes_legajo
    WHERE id_uc = :id_uc AND estado = 'pendiente'
    LIMIT 1
");
$stmtCheck->execute([':id_uc' => $id_uc]);
$ya_pendiente = $stmtCheck->fetch();

// Guardar solicitud
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($ya_pendiente) {
        $error = "Ya tenés una solicitud pendiente para esta carrera.";
    } else {

        $legajo_solicitado = trim($_POST['legajo']);

        if ($legajo_solicitado === '') {
            $error = "El legajo no puede estar vacío.";
        } else {

            // Insertar solicitud nueva
            $insert = $pdo->prepare("
                INSERT INTO solicitudes_legajo (id_usuario, id_uc, legajo_solicitado, estado, fecha_solicitud)
                VALUES (:u, :uc, :legajo, 'pendiente', NOW())
            ");
            $insert->execute([
                ':u' => $data['id_usuario'],
                ':uc' => $data['id_uc'],
                ':legajo' => $legajo_solicitado
            ]);

            // Mandar notificación al admin
            $admins = $pdo->query("SELECT id_usuario FROM usuarios WHERE rol='admin' AND status=1")->fetchAll();

            if ($admins) {
                $notif = $pdo->prepare("
                    INSERT INTO notificaciones (id_usuario, titulo, mensaje, link_interno, leido, fecha_envio)
                    VALUES (:id_admin, :t, :m, :l, 0, NOW())
                ");

                $titulo = "Solicitud de legajo";
                $mensaje = "El usuario {$data['nombre']} {$data['apellido']} solicitó un legajo para {$data['nombre_carrera']}.";
                $link = "solicitudes_legajo.php";

                foreach ($admins as $admin) {
                    $notif->execute([
                        ':id_admin' => $admin['id_usuario'],
                        ':t' => $titulo,
                        ':m' => $mensaje,
                        ':l' => $link
                    ]);
                }
            }

            header("Location: home_user.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Solicitar Legajo</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:system-ui;background:#f6f7f9;margin:0;}
header{background:#111827;color:#fff;padding:14px 24px;display:flex;justify-content:space-between;}
a.btn-back{background:#374151;color:#fff;padding:8px 12px;text-decoration:none;border-radius:6px;}
main{padding:24px;max-width:600px;margin:0 auto;background:#fff;border-radius:10px;}
form{display:grid;gap:16px;}
input{padding:10px;border:1px solid #d1d5db;border-radius:8px;width:100%;}
.btn-primary{background:#111827;color:#fff;border:none;padding:10px 14px;border-radius:8px;}
.error{background:#fee2e2;color:#b91c1c;padding:10px;border-radius:6px;}
</style>
</head>
<body>

<header>
    <h1>Solicitar Legajo</h1>
    <a class="btn-back" href="home_user.php">Volver</a>
</header>

<main>

<h2><?= htmlspecialchars($data['nombre'] . " " . $data['apellido']) ?></h2>
<p><strong>Carrera:</strong> <?= htmlspecialchars($data['nombre_carrera']) ?></p>

<?php if (!empty($error)): ?>
    <div class="error"><?= $error ?></div>
<?php endif; ?>

<?php if ($ya_pendiente): ?>
    <div class="error">Ya tenés una solicitud pendiente para esta carrera.</div>
<?php else: ?>

<form method="post">
    <label>Nuevo legajo solicitado</label>
    <input type="text" name="legajo" placeholder="Ingresá tu legajo..." required>

    <button class="btn-primary" type="submit">Enviar solicitud</button>
</form>

<?php endif; ?>

</main>
</body>
</html>
