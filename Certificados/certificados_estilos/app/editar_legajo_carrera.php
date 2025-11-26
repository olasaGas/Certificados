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

$id_uc = isset($_GET['id_uc']) ? (int)$_GET['id_uc'] : 0;
if ($id_uc <= 0) die("ID inválido.");

// Obtener datos reales según tu BD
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

// Guardar cambios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nuevo_legajo = trim($_POST['legajo']);

    if ($nuevo_legajo === '') {
        $error = "El legajo no puede estar vacío.";
    } else {
        $upd = $pdo->prepare("
            UPDATE usuario_carreras
            SET legajo = :l
            WHERE id_uc = :id_uc
        ");
        $upd->execute([
            ':l' => $nuevo_legajo,
            ':id_uc' => $id_uc
        ]);

        header("Location: editar_usuario.php?id=" . $data['id_usuario']);
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Editar Legajo</title>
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
    <h1>Editar Legajo</h1>
    <a class="btn-back" href="editar_usuario.php?id=<?= $data['id_usuario'] ?>">Volver</a>
</header>

<main>

<h2><?= htmlspecialchars($data['nombre'] . " " . $data['apellido']) ?></h2>
<p><strong>Carrera:</strong> <?= htmlspecialchars($data['nombre_carrera']) ?></p>

<?php if (!empty($error)): ?>
    <div class="error"><?= $error ?></div>
<?php endif; ?>

<form method="post">
    <label>Legajo de esta carrera</label>
    <input type="text" name="legajo" value="<?= htmlspecialchars($data['legajo']) ?>">

    <button class="btn-primary" type="submit">Guardar</button>
</form>

</main>
</body>
</html>
