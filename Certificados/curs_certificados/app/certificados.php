<?php
// Vista deshabilitada temporalmente
// Aquí estaba la administración de certificados
// Queda comentado según pedido del CURS
// Esta vista está deshabilitada

/**
 * Archivo: certificados.php
 * Propósito: listar, administrar y visualizar los tipos de certificados existentes.
 * Acceso: exclusivo para usuarios con rol = 'admin'.
 *
 * Funcionalidades:
 *  - Lista todos los certificados registrados en la base.
 *  - Permite ver la plantilla PDF asociada.
 *  - Incluye acciones de editar y eliminar.
 *  - Enlace para crear nuevos certificados.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar acceso de administrador
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Obtener certificados existentes
$sql = "SELECT * FROM certificados ORDER BY id_certificado ASC";
$stmt = $pdo->query($sql);
$certificados = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Certificados - Administración</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { font-family: system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif; background:#f6f7f9; margin:0; color:#111827; }
header { background:#111827; color:#fff; padding:14px 24px; display:flex; justify-content:space-between; align-items:center; }
header h1 { margin:0; font-size:20px; }
a.btn { text-decoration:none; padding:8px 12px; border-radius:6px; font-size:14px; }
a.btn-back { background:#374151; color:#fff; margin-right:8px; }
a.btn-add { background:#16a34a; color:#fff; }
main { padding:24px; }
table { width:100%; border-collapse:collapse; margin-top:24px; background:#fff; border-radius:10px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.1); }
th,td { padding:10px; text-align:left; border-bottom:1px solid #e5e7eb; font-size:14px; }
th { background:#f9fafb; font-weight:600; }
tr:hover { background:#f3f4f6; }
.acciones a { margin-right:8px; text-decoration:none; font-weight:500; }
.editar { color:#1d4ed8; }
.eliminar { color:#b91c1c; }
.ver { color:#047857; }
.inactivo { color:#9ca3af; }
</style>
</head>
<body>

<header>
  <h1>Administrar Certificados</h1>
  <div>
      <a href="home_admin.php" class="btn btn-back">Volver</a>
      <a href="nuevo_certificado.php" class="btn btn-add">+ Nuevo</a>
  </div>
</header>

<main>
  <?php if (empty($certificados)): ?>
      <p>No hay certificados registrados todavía.</p>
  <?php else: ?>
      <table>
          <thead>
              <tr>
                  <th>ID</th>
                  <th>Nombre</th>
                  <th>Plantilla PDF</th>
                  <th>Estado</th>
                  <th>Fecha creación</th>
                  <th>Acciones</th>
              </tr>
          </thead>
          <tbody>
              <?php foreach ($certificados as $cert): ?>
                  <tr>
                      <td><?= htmlspecialchars($cert['id_certificado']) ?></td>
                      <td><?= htmlspecialchars($cert['nombre_certificado']) ?></td>
                      <td>
                          <?php if (!empty($cert['plantilla_pdf'])): ?>
                              <a href="../resources/plantillas/<?= htmlspecialchars($cert['plantilla_pdf']) ?>" target="_blank" class="ver">📄 Ver plantilla</a>
                          <?php else: ?>
                              <span class="inactivo">- Sin plantilla -</span>
                          <?php endif; ?>
                      </td>
                      <td><?= htmlspecialchars(ucfirst($cert['estado'])) ?></td>
                      <td><?= htmlspecialchars(date('d/m/Y', strtotime($cert['fecha_creacion']))) ?></td>
                      <td class="acciones">
                          <a href="editar_certificado.php?id=<?= $cert['id_certificado'] ?>" class="editar">Editar</a>
                          <a href="eliminar_certificado.php?id=<?= $cert['id_certificado'] ?>" class="eliminar" onclick="return confirm('¿Seguro que querés eliminar este certificado?')">Eliminar</a>
                      </td>
                  </tr>
              <?php endforeach; ?>
          </tbody>
      </table>
  <?php endif; ?>
</main>

</body>
</html>
