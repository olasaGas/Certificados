<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

// Solo admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "ID de solicitud inválido.";
    exit;
}

// Traer solicitud + datos relacionados
$sql = "SELECT 
            s.*,
            u.nombre  AS nombre_usuario,
            u.apellido,
            u.email,
            cert.nombre_certificado,
            ca.nombre_carrera,
            m.nombre_materia,
            f.nombre_facultad,
            un.nombre_universidad,
            uc.legajo AS legajo_carrera
        FROM solicitudes s
        LEFT JOIN usuarios u          ON s.id_usuario = u.id_usuario
        LEFT JOIN certificados cert   ON s.id_certificado = cert.id_certificado
        LEFT JOIN carreras ca         ON s.id_carrera = ca.id_carrera
        LEFT JOIN facultades f        ON ca.id_facultad = f.id_facultad
        LEFT JOIN universidades un    ON f.id_universidad = un.id_universidad
        LEFT JOIN materias m          ON s.id_materia = m.id_materia
        LEFT JOIN usuario_carreras uc ON uc.id_usuario = s.id_usuario AND uc.id_carrera = s.id_carrera
        WHERE s.id_solicitud = :id
        LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);
$sol = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sol) {
    echo "Solicitud no encontrada.";
    exit;
}

$legajoMostrar = $sol['legajo_carrera'] ?: ''; // si querés, podrías caer a otro campo

// Procesar aceptar / rechazar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_estado = $_POST['estado'] ?? '';
    $comentario   = trim($_POST['comentario_admin'] ?? '');

    if (!in_array($nuevo_estado, ['aceptado', 'rechazado'], true)) {
        $error = "Estado inválido.";
    } else {
        try {
            // Actualizar estado
            $stmtUp = $pdo->prepare("UPDATE solicitudes 
                    SET estado = :estado, fecha_respuesta = NOW(), comentario_admin = :comentario 
                    WHERE id_solicitud = :id");
            $stmtUp->execute([
                ':estado'     => $nuevo_estado,
                ':comentario' => $comentario,
                ':id'         => $id
            ]);

            // Notificación rápida
            try {
                $tituloNotif   = "Solicitud de certificado actualizada";
                $mensajeNotif  = "Tu solicitud del certificado '" . $sol['nombre_certificado'] . "' fue " . $nuevo_estado .
                                 " el " . date('d/m/Y') . ".";
                $linkNotif     = "mis_solicitudes.php";

                $stmtNotif = $pdo->prepare("INSERT INTO notificaciones 
                        (id_usuario, titulo, mensaje, link_interno, leido, fecha_envio)
                        VALUES (:id_usuario, :titulo, :mensaje, :link, 0, NOW())");
                $stmtNotif->execute([
                    ':id_usuario' => $sol['id_usuario'],
                    ':titulo'     => $tituloNotif,
                    ':mensaje'    => $mensajeNotif,
                    ':link'       => $linkNotif
                ]);
            } catch (Exception $e) {
                error_log("Error al crear notificación: " . $e->getMessage());
            }

            // Helper de notificación interna
            require_once __DIR__ . '/registrar_notificacion.php';
            registrarNotificacion(
                $pdo,
                $sol['id_usuario'],
                'Solicitud de certificado',
                "Tu solicitud de certificado fue " . $nuevo_estado . ".",
                'mis_solicitudes.php'
            );

            header("Location: solicitudes.php");
            exit;
        } catch (Exception $e) {
            $error = "Error al actualizar la solicitud: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Detalle de Solicitud</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body { font-family: system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif; background:#f6f7f9; margin:0; color:#111827; }
header { background:#0f172a; color:#fff; padding:14px 24px; display:flex; justify-content:space-between; align-items:center; }
header h1 { margin:0; font-size:20px; }
a.btn { text-decoration:none; padding:8px 12px; border-radius:6px; font-size:14px; }
a.btn-back { background:#374151; color:#fff; }
main { padding:24px; max-width:900px; margin:24px auto; background:#fff; border-radius:10px; box-shadow:0 1px 3px rgba(0,0,0,.1); }
h2 { margin-top:0; }
dl { display:grid; grid-template-columns:180px 1fr; gap:8px 18px; font-size:14px; }
dt { font-weight:600; }
.estado { text-transform:capitalize; font-weight:600; }
.estado.pendiente { color:#b91c1c; }
.estado.aceptado  { color:#16a34a; }
.estado.rechazado { color:#dc2626; }
form { margin-top:24px; display:grid; gap:12px; }
textarea { width:100%; padding:10px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; resize:vertical; min-height:80px; }
.btn-primary { background:#16a34a; color:#fff; border:none; padding:10px 14px; border-radius:8px; cursor:pointer; }
.btn-danger  { background:#dc2626; color:#fff; border:none; padding:10px 14px; border-radius:8px; cursor:pointer; }
.btn-pdf     { background:#1d4ed8; color:#fff; border:none; padding:9px 14px; border-radius:8px; cursor:pointer; text-decoration:none; font-size:14px; }
.btn-pdf:hover { background:#1e40af; }
.error { color:#b91c1c; background:#fee2e2; padding:10px; border-radius:6px; margin-top:10px; }
</style>
</head>
<body>

<header>
  <h1>Detalle de Solicitud</h1>
  <a href="solicitudes.php" class="btn btn-back">Volver</a>
</header>

<main>
  <h2>Información del estudiante</h2>

  <dl>
    <dt>Nombre:</dt>      <dd><?= htmlspecialchars($sol['nombre_usuario'].' '.$sol['apellido']) ?></dd>
    <?php if ($legajoMostrar): ?>
      <dt>Legajo:</dt>    <dd><?= htmlspecialchars($legajoMostrar) ?></dd>
    <?php endif; ?>
    <dt>Email:</dt>       <dd><?= htmlspecialchars($sol['email']) ?></dd>
    <dt>Carrera:</dt>     <dd><?= htmlspecialchars($sol['nombre_carrera']) ?></dd>
    <dt>Certificado:</dt> <dd><?= htmlspecialchars($sol['nombre_certificado']) ?></dd>

    <?php if (!empty($sol['nombre_materia'])): ?>
      <dt>Materia:</dt>   <dd><?= htmlspecialchars($sol['nombre_materia']) ?></dd>
    <?php endif; ?>
        <?php if (!empty($sol['tipo_examen'])): ?>
  <dt>Tipo de examen:</dt>
  <dd><?= htmlspecialchars(ucfirst($sol['tipo_examen'])) ?></dd>
<?php endif; ?>

<?php if (!is_null($sol['es_virtual'])): ?>
  <dt>Modalidad:</dt>
  <dd><?= $sol['es_virtual'] ? 'Virtual' : 'Presencial' ?></dd>
<?php endif; ?>

    <dt>Facultad:</dt>    <dd><?= htmlspecialchars($sol['nombre_facultad']) ?></dd>
    <dt>Universidad:</dt> <dd><?= htmlspecialchars($sol['nombre_universidad']) ?></dd>

    <dt>Fecha de Certificado:</dt>
    <dd><?= htmlspecialchars($sol['fecha_certificado']) ?></dd>

    <dt>Fecha de Solicitud:</dt>
    <dd><?= htmlspecialchars(date('d/m/Y', strtotime($sol['fecha_solicitud']))) ?></dd>

    <dt>Estado actual:</dt>
    <dd><span class="estado <?= htmlspecialchars($sol['estado']) ?>">
        <?= htmlspecialchars($sol['estado']) ?>
    </span></dd>

    <?php if (!empty($sol['comentario'])): ?>
      <dt>Comentario del estudiante:</dt>
      <dd><?= nl2br(htmlspecialchars($sol['comentario'])) ?></dd>
    <?php endif; ?>
  </dl>

  <?php if (!empty($error)): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if ($sol['estado'] === 'pendiente'): ?>
    <form method="post">
      <label for="comentario_admin">Comentario (opcional, solo si rechazás)</label>
      <textarea name="comentario_admin" id="comentario_admin"
                placeholder="Ej: falta documentación o datos..."></textarea>

      <div style="display:flex; gap:10px;">
        <button type="submit" name="estado" value="aceptado" class="btn-primary">Aceptar</button>
        <button type="submit" name="estado" value="rechazado" class="btn-danger">Rechazar</button>
      </div>
    </form>

  <?php elseif ($sol['estado'] === 'aceptado'): ?>
    <p><strong>Resolución:</strong> Aceptado el <?= htmlspecialchars(date('d/m/Y', strtotime($sol['fecha_respuesta']))) ?></p>
    <?php if (!empty($sol['comentario_admin'])): ?>
      <p><strong>Comentario del administrador:</strong> <?= nl2br(htmlspecialchars($sol['comentario_admin'])) ?></p>
    <?php endif; ?>

        <div style="margin-top:16px; display:flex; gap:10px;">

            <?php if (empty($sol['ruta_pdf_generado'])): ?>
                <!-- Si NO hay PDF todavía -->
                <a href="generar_pdf_certificado.php?id=<?= $sol['id_solicitud'] ?>" class="btn-pdf">Generar PDF</a>

            <?php else: ?>
                <!-- Si YA hay PDF -->
                <a href="generar_pdf_certificado.php?id=<?= $sol['id_solicitud'] ?>" class="btn-pdf">Regenerar PDF</a>
                <a href="../<?= htmlspecialchars($sol['ruta_pdf_generado']) ?>" target="_blank" class="btn-pdf">Ver PDF</a>

            <?php endif; ?>

        </div>


  <?php else: ?>
    <p><strong>Resolución:</strong> <?= htmlspecialchars(ucfirst($sol['estado'])) ?>
       el <?= htmlspecialchars(date('d/m/Y', strtotime($sol['fecha_respuesta']))) ?></p>
    <?php if (!empty($sol['comentario_admin'])): ?>
      <p><strong>Comentario del administrador:</strong> <?= nl2br(htmlspecialchars($sol['comentario_admin'])) ?></p>
    <?php endif; ?>
  <?php endif; ?>

</main>

</body>
</html>
