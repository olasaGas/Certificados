<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

// Validar acceso admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Consultar archivadas
$sql = "SELECT s.id_solicitud, s.fecha_solicitud, s.estado,
               u.nombre, u.apellido, u.legajo,
               c.nombre_carrera, cert.nombre_certificado
        FROM solicitudes s
        LEFT JOIN usuarios u ON s.id_usuario = u.id_usuario
        LEFT JOIN carreras c ON s.id_carrera = c.id_carrera
        LEFT JOIN certificados cert ON s.id_certificado = cert.id_certificado
        WHERE s.archivado = 1
        ORDER BY s.fecha_solicitud DESC";
$stmt = $pdo->query($sql);
$solicitudes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Solicitudes Archivadas</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: #f6f7f9; color: #111827; margin: 0; }
header { background: #111827; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
a.btn { text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 14px; }
a.btn-back { background: #374151; color: #fff; }
table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-top: 20px; }
th, td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: left; font-size: 14px; }
th { background: #f9fafb; font-weight: 600; }
tr:hover { background: #f3f4f6; }
.actions { display: flex; gap: 8px; }
a.btn-ver, a.btn-restaurar { 
    text-decoration: none; 
    font-size: 13px; 
    font-weight: 500; 
    color: #fff; 
    padding: 6px 10px; 
    border-radius: 6px; 
}
a.btn-ver { background: #2563eb; }
a.btn-restaurar { background: #16a34a; }
a.btn-ver:hover { background: #1e40af; }
a.btn-restaurar:hover { background: #15803d; }
</style>
</head>
<body>

<header>
  <h1>Solicitudes Archivadas</h1>
  <a href="solicitudes.php" class="btn btn-back">Volver</a>
</header>

<main style="padding:24px;">
  <?php if (empty($solicitudes)): ?>
      <p>No hay solicitudes archivadas.</p>
  <?php else: ?>
      <table>
          <thead>
              <tr>
                  <th>ID</th>
                  <th>Estudiante</th>
                  <th>Carrera</th>
                  <th>Certificado</th>
                  <th>Fecha</th>
                  <th>Estado</th>
                  <th>Acciones</th>
              </tr>
          </thead>
          <tbody>
              <?php foreach ($solicitudes as $s): ?>
                  <tr>
                      <td><?= htmlspecialchars($s['id_solicitud']) ?></td>
                      <td><?= htmlspecialchars($s['nombre'] . ' ' . $s['apellido']) ?></td>
                      <td>
                        <?= htmlspecialchars($s['nombre_carrera']) ?>
                        <?php if (!empty($s['legajo'])): ?>
                            (Legajo: <?= htmlspecialchars($s['legajo']) ?>)
                        <?php endif; ?>
                      </td>
                      <td><?= htmlspecialchars($s['nombre_certificado']) ?></td>
                      <td><?= htmlspecialchars(date('d/m/Y', strtotime($s['fecha_solicitud']))) ?></td>
                      <td><?= ucfirst($s['estado']) ?></td>
                      <td class="actions">
                          <a href="ver_solicitud.php?id=<?= $s['id_solicitud'] ?>" class="btn-ver">Ver</a>
                          <a href="restaurar_solicitud.php?id=<?= $s['id_solicitud'] ?>" class="btn-restaurar"
                             onclick="return confirm('¿Seguro que querés restaurar esta solicitud?')">
                             Restaurar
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
