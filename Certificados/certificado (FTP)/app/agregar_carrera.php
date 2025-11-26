<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

// Traer universidades
$stmt = $pdo->query("
    SELECT id_universidad, nombre_universidad
    FROM universidades
    WHERE estado = 'activo'
    ORDER BY nombre_universidad
");
$universidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Agregar Carrera</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
    body { font-family: system-ui, Segoe UI, Arial; background:#f6f7f9; margin:0; }
    .container { max-width:500px; margin:40px auto; background:#fff; padding:25px; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.1);}
    h2 { margin-top:0; color:#111827; }
    label { font-size:14px; margin-bottom:6px; display:block; color:#374151; }
    select { width:100%; padding:10px; border-radius:8px; border:1px solid #d1d5db; font-size:14px; margin-bottom:14px; }
    button { width:100%; background:#2563eb; color:#fff; border:none; padding:12px; border-radius:8px; font-size:15px; cursor:pointer; }
    button:hover { background:#1e40af; }
    a { display:inline-block; margin-top:12px; color:#2563eb; font-size:14px; }
</style>
</head>

<body>

<div class="container">
    <h2>Agregar Carrera</h2>

    <label>Universidad</label>
    <select id="selUni">
        <option value="">Seleccionar...</option>
        <?php foreach($universidades as $u): ?>
            <option value="<?= $u['id_universidad'] ?>"><?= $u['nombre_universidad'] ?></option>
        <?php endforeach; ?>
    </select>

    <label>Facultad</label>
    <select id="selFac">
        <option value="">Seleccionar universidad...</option>
    </select>

    <label>Carrera</label>
    <select id="selCar">
        <option value="">Seleccionar facultad...</option>
    </select>

    <button id="btnGuardar">Guardar</button>
    <a href="home_user.php">Volver</a>
</div>

<script>
document.getElementById('selUni').addEventListener('change', async function() {
    const idUni = this.value;
    const fac = document.getElementById('selFac');
    fac.innerHTML = '<option value="">Cargando...</option>';

    const res = await fetch('<?= BASE_URL ?>app/guardar_carrera_usuario.php?id_carrera=' + car);

    const data = await res.json();

    fac.innerHTML = '<option value="">Seleccionar facultad...</option>';
    data.forEach(f => {
        fac.innerHTML += `<option value="${f.id_facultad}">${f.nombre_facultad}</option>`;
    });
});

document.getElementById('selFac').addEventListener('change', async function() {
    const idFac = this.value;
    const car = document.getElementById('selCar');
    car.innerHTML = '<option value="">Cargando...</option>';

    const res = await fetch('api_get_carreras.php?id_fac=' + idFac);
    const data = await res.json();

    car.innerHTML = '<option value="">Seleccionar carrera...</option>';
    data.forEach(c => {
        car.innerHTML += `<option value="${c.id_carrera}">${c.nombre_carrera}</option>`;
    });
});

document.getElementById('btnGuardar').addEventListener('click', async function() {
    const uni = selUni.value;
    const fac = selFac.value;
    const car = selCar.value;

    if (!car) return alert('Seleccioná una carrera.');

    const res = await fetch('guardar_carrera_usuario.php?id_carrera=' + car);
    const txt = await res.text();

    alert(txt);
    window.location = 'home_user.php';
});
</script>

</body>
</html>
