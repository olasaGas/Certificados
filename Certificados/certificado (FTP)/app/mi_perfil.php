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

// Obtener datos del usuario
$stmt = $pdo->prepare("
    SELECT id_usuario, nombre, apellido, dni, email 
    FROM usuarios 
    WHERE id_usuario = :id LIMIT 1
");
$stmt->execute([':id'=>$id_usuario]);
$u = $stmt->fetch();

// Obtener carreras
$stmtCarr = $pdo->prepare("
    SELECT 
        uc.id_uc,
        uc.legajo,
        c.nombre_carrera
    FROM usuario_carreras uc
    INNER JOIN carreras c ON uc.id_carrera = c.id_carrera
    WHERE uc.id_usuario = :id
");
$stmtCarr->execute([':id'=>$id_usuario]);
$carreras = $stmtCarr->fetchAll();

// Cambiar contraseña
$mensaje_ok = "";
$mensaje_error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_pass'])) {

    $actual = $_POST['actual'] ?? '';
    $nueva = $_POST['nueva'] ?? '';
    $repetir = $_POST['repetir'] ?? '';

    $stmtPass = $pdo->prepare("SELECT password FROM usuarios WHERE id_usuario = :id");
    $stmtPass->execute([':id'=>$id_usuario]);
    $row = $stmtPass->fetch();

    if (!$row || !password_verify($actual, $row['password'])) {
        $mensaje_error = "La contraseña actual no es correcta.";
    } elseif (strlen($nueva) < 6) {
        $mensaje_error = "La nueva contraseña debe tener al menos 6 caracteres.";
    } elseif ($nueva !== $repetir) {
        $mensaje_error = "Las contraseñas nuevas no coinciden.";
    } else {
        $hash = password_hash($nueva, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE usuarios SET password = :p WHERE id_usuario = :id");
        $upd->execute([':p'=>$hash, ':id'=>$id_usuario]);
        $mensaje_ok = "Contraseña cambiada correctamente.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Mi Perfil</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:system-ui;background:#f6f7f9;margin:0;color:#111;}

header{
    background:#111827;
    color:#fff;
    padding:14px 20px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

header h1{margin:0;font-size:20px;}

a.btn-back{
    background:#374151;
    color:#fff;
    padding:8px 12px;
    border-radius:6px;
    text-decoration:none;
    font-size:14px;
}
a.btn-back:hover{ background:#4b5563; }

.container{max-width:900px;margin:30px auto;padding:20px;}

.card{
    background:white;
    border:1px solid #e5e7eb;
    border-radius:12px;
    padding:20px;
    margin-bottom:22px;
    box-shadow:0 1px 3px rgba(0,0,0,0.08);
}

.card h2{margin-top:0;font-size:18px;color:#111827;}

.row{margin-bottom:10px;}
.label{font-weight:600;}
.value{color:#374151;padding-left:4px;}

.btn{
    padding:6px 12px;
    background:#2563eb;
    color:white;
    text-decoration:none;
    border-radius:6px;
    font-size:13px;
}
.btn:hover{background:#1e40af;}

.btn-green{background:#16a34a;}
.btn-danger{background:#b91c1c;}

input{
    width:100%;
    padding:10px;
    border:1px solid #d1d5db;
    border-radius:8px;
}

.pass-group{ position:relative; }
.toggle-pass{
    position:absolute;
    right:10px; top:50%;
    transform:translateY(-50%);
    background:none;
    border:none;
    cursor:pointer;
    font-size:16px;
    opacity:0.6;
}
.toggle-pass:hover{opacity:1;}
</style>
</head>

<body>

<header>
    <h1>Mi Perfil</h1>
    <a href="home_user.php" class="btn-back">← Volver</a>
</header>

<div class="container">

    <!-- DATOS PERSONALES -->
    <div class="card">
        <h2>Datos personales</h2>

        <div class="row">
            <span class="label">Nombre:</span>
            <span class="value"><?= htmlspecialchars($u['nombre']) ?></span>
            <a class="btn" href="solicitar_cambio.php?campo=nombre">Solicitar cambio</a>
        </div>

        <div class="row">
            <span class="label">Apellido:</span>
            <span class="value"><?= htmlspecialchars($u['apellido']) ?></span>
            <a class="btn" href="solicitar_cambio.php?campo=apellido">Solicitar cambio</a>
        </div>

        <div class="row">
            <span class="label">DNI:</span>
            <span class="value"><?= htmlspecialchars($u['dni']) ?></span>
            <a class="btn" href="solicitar_cambio.php?campo=dni">Solicitar cambio</a>
        </div>

        <div class="row">
            <span class="label">Correo electrónico:</span>
            <span class="value"><?= htmlspecialchars($u['email']) ?></span>
            <a class="btn" href="solicitar_cambio.php?campo=email">Solicitar cambio</a>
        </div>
    </div>

    <!-- CARRERAS -->
    <div class="card">
        <h2>Mis carreras</h2>

        <?php if (!$carreras): ?>
            <p>No tenés carreras cargadas.</p>
        <?php else: ?>
            <?php foreach ($carreras as $c): ?>
                <div class="row">
                    <strong><?= htmlspecialchars($c['nombre_carrera']) ?></strong><br>
                    Legajo:
                    <?= $c['legajo'] ? htmlspecialchars($c['legajo']) : "<em style='color:#b91c1c'>Sin legajo</em>" ?>

                    <a class="btn" href="solicitar_legajo.php?id_uc=<?= $c['id_uc'] ?>">Modificar</a>
                </div>
                <hr>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- CAMBIAR CONTRASEÑA -->
    <div class="card">
        <h2>Cambiar contraseña</h2>

        <?php if ($mensaje_ok): ?>
            <p style="color:#16a34a;font-weight:600;"><?= $mensaje_ok ?></p>
        <?php endif; ?>

        <?php if ($mensaje_error): ?>
            <p style="color:#b91c1c;font-weight:600;"><?= $mensaje_error ?></p>
        <?php endif; ?>

        <form method="post">

            <label>Contraseña actual</label>
            <div class="pass-group">
                <input type="password" name="actual" id="actual" required>
                <button type="button" class="toggle-pass" data-target="actual">👁</button>
            </div>

            <label>Nueva contraseña</label>
            <div class="pass-group">
                <input type="password" name="nueva" id="nueva" required>
                <button type="button" class="toggle-pass" data-target="nueva">👁</button>
            </div>

            <label>Repetir nueva contraseña</label>
            <div class="pass-group">
                <input type="password" name="repetir" id="repetir" required>
                <button type="button" class="toggle-pass" data-target="repetir">👁</button>
            </div>

            <br>
            <button class="btn btn-green" name="cambiar_pass" type="submit">Actualizar contraseña</button>
        </form>
    </div>

</div>

<script>
document.querySelectorAll('.toggle-pass').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-target');
        const input = document.getElementById(id);

        input.type = (input.type === "password") ? "text" : "password";
    });
});
</script>

</body>
</html>
