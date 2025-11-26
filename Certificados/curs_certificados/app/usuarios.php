<?php
/**
 * Archivo: usuarios.php
 * Propósito: mostrar y administrar usuarios registrados (solo administrador)
 * Funcionalidad:
 *  - Lista todos los usuarios (excepto el admin principal)
 *  - Permite activar o desactivar cuentas (status 1/0)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar que sea admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Mostrar usuarios (excepto admins)
$stmt = $pdo->query("
    SELECT id_usuario, nombre, apellido, dni, legajo, email, status, rol
    FROM usuarios
    WHERE rol <> 'admin'
    ORDER BY fecha_registro DESC
");
$usuarios = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Administrar Usuarios</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background:#f6f7f9; margin:0; }
header { background:#111827; color:#fff; padding:14px 24px; display:flex; justify-content:space-between; align-items:center; }
header h1 { margin:0; font-size:20px; }
a.btn { text-decoration:none; padding:8px 12px; border-radius:6px; }
a.btn-back { background:#374151; color:#fff; }

main { padding:24px; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; }
th, td { padding:12px 10px; border-bottom:1px solid #e5e7eb; font-size:14px; }
th { background:#f9fafb; font-weight:600; }
.status-activo { color:#16a34a; font-weight:600; }
.status-pendiente { color:#b91c1c; font-weight:600; }

.carr-box { font-size:13px; color:#374151; line-height:1.4; }
.carr-box span { font-weight:600; color:#111827; }

.actions { display:flex; gap:8px; }
a.btn-editar { background:#2563eb; color:#fff; }
a.btn-activar { background:#16a34a; color:#fff; }
a.btn-desactivar { background:#dc2626; color:#fff; }
a.btn-eliminar { background:#991b1b; color:#fff; }
</style>
</head>

<body>
<header>
    <h1>Panel de Usuarios</h1>
    <a href="home_admin.php" class="btn btn-back">Volver</a>
</header>

<main>
<h2>Usuarios Registrados</h2>

<?php if (empty($usuarios)): ?>
    <p>No hay usuarios registrados.</p>
<?php else: ?>
<table>
<thead>
<tr>
    <th>ID</th>
    <th>Nombre y Apellido</th>
    <th>DNI</th>
    <th>Email</th>
    <th>Carreras y Legajos</th>
    <th>Estado</th>
    <th>Acción</th>
</tr>
</thead>
<tbody>

<?php foreach ($usuarios as $u): ?>

    <?php
$stmtCarr = $pdo->prepare("
    SELECT uc.id_carrera, uc.legajo, c.nombre_carrera
    FROM usuario_carreras uc
    INNER JOIN carreras c ON uc.id_carrera = c.id_carrera
    WHERE uc.id_usuario = :id
");
    $stmtCarr->execute([':id' => $u['id_usuario']]);
    $carreras = $stmtCarr->fetchAll();
    ?>

<tr>
    <td><?= $u['id_usuario'] ?></td>
    <td><?= htmlspecialchars($u['nombre'].' '.$u['apellido']) ?></td>
    <td><?= htmlspecialchars($u['dni']) ?></td>
    <td><?= htmlspecialchars($u['email']) ?></td>

    <td class="carr-box">
    <?php if ($carreras): ?>
        <?php foreach ($carreras as $c): ?>
            <div>
                <span><?= htmlspecialchars($c['nombre_carrera']) ?></span><br>
                Legajo: 
                <?php if (!empty($c['legajo'])): ?>
                    <?= htmlspecialchars($c['legajo']) ?>
                <?php else: ?>
                    <em style="color:#b91c1c;">Sin legajo</em>
                <?php endif; ?>
            </div>
            <hr style="border:0;border-top:1px solid #eee;margin:6px 0;">
        <?php endforeach; ?>
    <?php else: ?>
        <em>No tiene carreras cargadas</em>
    <?php endif; ?>
</td>


    <td>
        <?php if ($u['status']==1): ?>
            <span class="status-activo">Activo</span>
        <?php else: ?>
            <span class="status-pendiente">Pendiente</span>
        <?php endif; ?>
    </td>

    <td class="actions">
        <a class="btn-editar" href="editar_usuario.php?id=<?= $u['id_usuario'] ?>">Editar</a>

        <?php if ($u['status']==0): ?>
            <a class="btn-activar" 
               href="actualizar_estado_usuario.php?id=<?= $u['id_usuario'] ?>&estado=1"
               onclick="return confirm('¿Seguro que querés activar este usuario?')">
               Activar
            </a>
        <?php else: ?>
            <a class="btn-desactivar" 
               href="actualizar_estado_usuario.php?id=<?= $u['id_usuario'] ?>&estado=0"
               onclick="return confirm('¿Seguro que querés desactivar este usuario?')">
               Desactivar
            </a>
        <?php endif; ?>

        <a class="btn-eliminar" 
           href="eliminar_usuario.php?id=<?= $u['id_usuario'] ?>"
           onclick="return confirm('Eliminará al usuario y carreras asociadas. ¿Confirmás?')">
           Eliminar
        </a>
    </td>
</tr>

<?php endforeach; ?>

</tbody>
</table>
<?php endif; ?>
</main>
</body>
</html>
