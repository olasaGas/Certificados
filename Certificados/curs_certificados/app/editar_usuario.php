<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die("ID inválido.");

// Datos del usuario
$stmt = $pdo->prepare("
    SELECT id_usuario, nombre, apellido, dni, email, status
    FROM usuarios 
    WHERE id_usuario = :id LIMIT 1
");
$stmt->execute([':id' => $id]);
$usuario = $stmt->fetch();
if (!$usuario) die("Usuario no encontrado.");

// Procesar edición del usuario base
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre  = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $dni = trim($_POST['dni']);
    $email = trim($_POST['email']);

    if ($nombre === '' || $apellido === '' || $dni === '' || $email === '') {
        $error = "Todos los campos son obligatorios.";
    } else {
        $upd = $pdo->prepare("
            UPDATE usuarios
            SET nombre = :n, apellido = :a, dni = :d, email = :e
            WHERE id_usuario = :id
        ");
        $upd->execute([
            ':n' => $nombre,
            ':a' => $apellido,
            ':d' => $dni,
            ':e' => $email,
            ':id' => $id
        ]);

        header("Location: usuarios.php");
        exit;
    }
}

// Obtener carreras del usuario (estructura REAL)
$stmtCarr = $pdo->prepare("
    SELECT 
        uc.id_uc,
        uc.legajo,
        c.nombre_carrera
    FROM usuario_carreras uc
    INNER JOIN carreras c ON uc.id_carrera = c.id_carrera
    WHERE uc.id_usuario = :id
");
$stmtCarr->execute([':id' => $id]);
$carreras = $stmtCarr->fetchAll();

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Editar Usuario</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:system-ui; background:#f6f7f9; margin:0;}
header{background:#111827;color:#fff;padding:14px 24px;display:flex;justify-content:space-between;}
a.btn-back{background:#374151;color:#fff;padding:8px 12px;text-decoration:none;border-radius:6px;}
main{padding:24px;max-width:700px;margin:0 auto;background:#fff;border-radius:10px;}
form{display:grid;gap:16px;}
input{padding:10px;border:1px solid #d1d5db;border-radius:8px;width:100%;}
.btn-primary{background:#111827;color:#fff;border:none;padding:10px 14px;border-radius:8px;}
.table{width:100%;margin-top:24px;border-collapse:collapse;}
.table th,.table td{padding:10px;border-bottom:1px solid #e5e7eb;}
.table th{background:#f9fafb;}
.btn-sm{padding:5px 8px;font-size:12px;border-radius:6px;text-decoration:none;color:#fff;}
.btn-edit{background:#2563eb;}
.btn-add{background:#16a34a;}
</style>
</head>
<body>

<header>
    <h1>Editar Usuario</h1>
    <a href="usuarios.php" class="btn-back">Volver</a>
</header>

<main>

<?php if (!empty($error)): ?>
    <div style="background:#fee2e2;color:#b91c1c;padding:10px;border-radius:6px;"><?= $error ?></div>
<?php endif; ?>

<form method="post">
    <label>Nombre</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($usuario['nombre']) ?>">

    <label>Apellido</label>
    <input type="text" name="apellido" value="<?= htmlspecialchars($usuario['apellido']) ?>">

    <label>DNI</label>
    <input type="text" name="dni" value="<?= htmlspecialchars($usuario['dni']) ?>">

    <label>Correo electrónico</label>
    <input type="email" name="email" value="<?= htmlspecialchars($usuario['email']) ?>">

    <button class="btn-primary" type="submit">Guardar cambios</button>
</form>

<h2 style="margin-top:40px;">Carreras asociadas</h2>

<table class="table">
<tr>
    <th>Carrera</th>
    <th>Legajo</th>
    <th>Acción</th>
</tr>

<?php foreach ($carreras as $c): ?>
<tr>
    <td><?= htmlspecialchars($c['nombre_carrera']) ?></td>

    <td>
        <?php if ($c['legajo']): ?>
            <?= htmlspecialchars($c['legajo']) ?>
        <?php else: ?>
            <em style="color:#b91c1c;">Sin legajo</em>
        <?php endif; ?>
    </td>

    <td>
        <?php if ($c['legajo']): ?>
            <a class="btn-sm btn-edit" href="editar_legajo_carrera.php?id_uc=<?= $c['id_uc'] ?>">Editar</a>
        <?php else: ?>
            <a class="btn-sm btn-add" href="editar_legajo_carrera.php?id_uc=<?= $c['id_uc'] ?>">Agregar</a>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>

</table>

</main>
</body>
</html>
