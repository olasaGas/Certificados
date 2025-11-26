<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) ||
    !in_array($_SESSION['rol'], ['estudiante','usuario','user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int)$_SESSION['id_usuario'];
$id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "ID inválido.";
    exit;
}

$sql = "SELECT 
            s.*,
            c.nombre_carrera,
            cert.nombre_certificado,
            m.nombre_materia,
            f.nombre_facultad,
            un.nombre_universidad
        FROM solicitudes s
        INNER JOIN carreras c        ON s.id_carrera = c.id_carrera
        INNER JOIN certificados cert ON s.id_certificado = cert.id_certificado
        LEFT JOIN materias m         ON s.id_materia = m.id_materia
        LEFT JOIN facultades f       ON c.id_facultad = f.id_facultad
        LEFT JOIN universidades un   ON f.id_universidad = un.id_universidad
        WHERE s.id_solicitud = :id AND s.id_usuario = :user
        LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id, ':user' => $id_user]);
$sol = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sol) {
    echo "No se encontró la solicitud.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Detalle de mi solicitud</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { font-family: system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif; background:#f6f7f9; margin:0; color:#111827; }
header { background:#0f172a; color:#fff; padding:14px 24px; display:flex; justify-content:space-between; align-items:center; }
header h1 { margin:0; font-size:20px; }
a.btn { text-decoration:none; padding:8px 12px; border-radius:6px; font-size:14px; }
a.btn-back { background:#374151; color:#fff; }
main { padding:24px; max-width:800px; margin:24px auto; background:#fff; border-radius:10px; box-shadow:0 1px 3px rgba(0,0,0,.1); }
dl { display:grid; grid-template-columns:180px 1fr; gap:8px 18px; font-size:14px; }
dt { font-weight:600; }
.estado { text-transform:capitalize; font-weight:600; }
.estado.pendiente { color:#b91c1c; }
.estado.aceptado  { color:#16a34a; }
.estado.rechazado { color:#dc2626; }
p { font-size:14px; }
a.link { color:#1d4ed8; text-decoration:none; font-size:13px; }
a.link:hover { text-decoration:underline; }
</style>
</head>
<body>

<header>
  <h1>Detalle de mi solicitud</h1>
  <a href="mis_solicitudes.php" class="btn btn-back">Volver</a>
</header>

<main>
  <dl>
    <dt>Certificado:</dt> <dd><?= htmlspecialchars($sol['nombre_certificado']) ?></dd>
    <dt>Carrera:</dt>     <dd><?= htmlspecialchars($sol['nombre_carrera']) ?></dd>
    <?php if (!empty($sol['nombre_materia'])): ?>
      <dt>Materia:</dt>   <dd><?= htmlspecialchars($sol['nombre_materia']) ?></dd>
    <?php endif; ?>
    <dt>Facultad:</dt>    <dd><?= htmlspecialchars($sol['nombre_facultad']) ?></dd>
    <dt>Universidad:</dt> <dd><?= htmlspecialchars($sol['nombre_universidad']) ?></dd>

    <dt>Fecha de certificado:</dt>
    <dd><?= htmlspecialchars($sol['fecha_certificado']) ?></dd>

    <dt>Fecha de solicitud:</dt>
    <dd><?= htmlspecialchars(date('d/m/Y', strtotime($sol['fecha_solicitud']))) ?></dd>

    <dt>Estado:</dt>
    <dd><span class="estado <?= htmlspecialchars($sol['estado']) ?>">
        <?= htmlspecialchars($sol['estado']) ?>
    </span></dd>
    <?php if (!empty($sol['tipo_examen'])): ?>
  <dt>Tipo de examen:</dt>
  <dd><?= htmlspecialchars(ucfirst($sol['tipo_examen'])) ?></dd>
<?php endif; ?>

<?php if (!is_null($sol['es_virtual'])): ?>
  <dt>Modalidad:</dt>
  <dd><?= $sol['es_virtual'] ? 'Virtual' : 'Presencial' ?></dd>
<?php endif; ?>
  </dl>
  <?php if ($sol['estado'] === 'rechazado' && !empty($sol['comentario_admin'])): ?>
    <p><strong>Respuesta del administrador:</strong><br>
       <?= nl2br(htmlspecialchars($sol['comentario_admin'])) ?></p>
<?php endif; ?>

<?php if (!empty($sol['comentario'])): ?>
    <p><strong>Comentario que enviaste al administrador:</strong><br>
       <?= nl2br(htmlspecialchars($sol['comentario'])) ?></p>
<?php endif; ?>


  <?php if (!empty($sol['ruta_pdf_generado'])): ?>
    <p><a class="link" href="<?= htmlspecialchars($sol['ruta_pdf_generado']) ?>" target="_blank">Ver PDF generado</a></p>
  <?php endif; ?>
</main>

</body>
</html>
