<?php
/**
 * Archivo: nueva_solicitud.php
 * Propósito: permitir al estudiante generar una nueva solicitud de certificado
 * Acceso: solo rol = 'estudiante'
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Validar sesión
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'estudiante') {
    header("Location: login.php");
    exit;
}

// Obtener datos del usuario
$id_usuario = $_SESSION['id_usuario'];

// Obtener carreras activas del usuario
$sql_carreras = "SELECT c.id_carrera, c.nombre_carrera 
                 FROM usuario_carreras uc
                 INNER JOIN carreras c ON uc.id_carrera = c.id_carrera
                 WHERE uc.id_usuario = :id";
$stmt = $pdo->prepare($sql_carreras);
$stmt->execute([':id' => $id_usuario]);
$carreras = $stmt->fetchAll();

// Obtener tipos de certificados disponibles
$sql_certificados = "SELECT id_certificado, nombre_certificado FROM certificados ORDER BY nombre_certificado";
$certificados = $pdo->query($sql_certificados)->fetchAll();

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_carrera = (int)($_POST['id_carrera'] ?? 0);
    $id_certificado = (int)($_POST['id_certificado'] ?? 0);
    $materia = trim($_POST['materia'] ?? '');
    $facultad = trim($_POST['facultad'] ?? '');
    $universidad = trim($_POST['universidad'] ?? '');
    $fecha_certificado = $_POST['fecha_certificado'] ?? '';

    if ($id_carrera && $id_certificado && $materia !== '' && $facultad !== '' && $universidad !== '' && $fecha_certificado !== '') {
        $stmt = $pdo->prepare("INSERT INTO solicitudes 
            (id_usuario, id_carrera, id_certificado, materia, facultad, universidad, fecha_certificado, fecha_solicitud, estado) 
            VALUES (:id_usuario, :id_carrera, :id_certificado, :materia, :facultad, :universidad, :fecha_certificado, NOW(), 'pendiente')");
        $stmt->execute([
            ':id_usuario' => $id_usuario,
            ':id_carrera' => $id_carrera,
            ':id_certificado' => $id_certificado,
            ':materia' => $materia,
            ':facultad' => $facultad,
            ':universidad' => $universidad,
            ':fecha_certificado' => $fecha_certificado
        ]);

        // ------------------------------------------------------
        //  Notificación a administradores por nueva solicitud
        // ------------------------------------------------------
        try {
            // Nombre del usuario que pide el certificado
            $nom = $_SESSION['nombre'] ?? '';
            $ape = $_SESSION['apellido'] ?? '';
            $nombreCompleto = trim($nom . ' ' . $ape);

            // Nombre del certificado seleccionado (para el texto)
            $nombreCert = '';
            foreach ($certificados as $c) {
                if ((int)$c['id_certificado'] === $id_certificado) {
                    $nombreCert = $c['nombre_certificado'];
                    break;
                }
            }

            $stmtAdmins = $pdo->query("
                SELECT id_usuario 
                FROM usuarios 
                WHERE rol = 'admin' AND status = 1
            ");
            $admins = $stmtAdmins->fetchAll(PDO::FETCH_ASSOC);

            if ($admins) {
                $stmtNotif = $pdo->prepare("
                    INSERT INTO notificaciones (id_usuario, titulo, mensaje, link_interno, leido)
                    VALUES (:id_admin, :titulo, :mensaje, :link, 0)
                ");

                $titulo = 'Nueva solicitud de certificado';
                $detalleUsuario = $nombreCompleto !== '' ? $nombreCompleto : "ID usuario {$id_usuario}";
                $mensaje = "El usuario {$detalleUsuario} generó una nueva solicitud de certificado ({$nombreCert}).";
                $link = 'solicitudes.php';

                foreach ($admins as $admin) {
                    $stmtNotif->execute([
                        ':id_admin' => $admin['id_usuario'],
                        ':titulo'   => $titulo,
                        ':mensaje'  => $mensaje,
                        ':link'     => $link
                    ]);
                }
            }
        } catch (Exception $e) {
            // Si falla, no rompe la creación de la solicitud
        }

        header("Location: mis_solicitudes.php");
        exit;
    } else {
        $error = "Debés completar todos los campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Nueva Solicitud</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: #f6f7f9; color: #111827; margin: 0; }
        header { background: #111827; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header h1 { margin: 0; font-size: 20px; }
        a.btn { text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 14px; }
        a.btn-back { background: #374151; color: #fff; }
        main { padding: 24px; max-width: 700px; margin: 0 auto; background: #fff; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        h2 { margin-top: 0; }
        form { display: grid; gap: 16px; }
        label { font-size: 14px; font-weight: 600; }
        input, select { padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; }
        .btn-primary { background: #111827; color: #fff; border: none; padding: 10px 14px; border-radius: 8px; cursor: pointer; }
        .error { background: #fee2e2; border: 1px solid #b91c1c; color: #b91c1c; padding: 10px; border-radius: 6px; font-size: 14px; }
    </style>
</head>
<body>

<header>
    <h1>Nueva Solicitud de Certificado</h1>
    <a href="home_user.php" class="btn btn-back">Volver</a>
</header>

<main>
    <h2>Completá los datos</h2>

    <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post">
        <label for="id_carrera">Carrera</label>
        <select name="id_carrera" id="id_carrera" required>
            <option value="">Seleccionar carrera</option>
            <?php foreach ($carreras as $c): ?>
                <option value="<?= htmlspecialchars($c['id_carrera']) ?>"><?= htmlspecialchars($c['nombre_carrera']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="id_certificado">Tipo de certificado</label>
        <select name="id_certificado" id="id_certificado" required>
            <option value="">Seleccionar tipo</option>
            <?php foreach ($certificados as $cert): ?>
                <option value="<?= htmlspecialchars($cert['id_certificado']) ?>"><?= htmlspecialchars($cert['nombre_certificado']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="materia">Materia</label>
        <input type="text" id="materia" name="materia" maxlength="120" required>

        <label for="facultad">Facultad</label>
        <input type="text" id="facultad" name="facultad" maxlength="120" required>

        <label for="universidad">Universidad</label>
        <input type="text" id="universidad" name="universidad" maxlength="120" required>

        <label for="fecha_certificado">Fecha del certificado</label>
        <input type="date" id="fecha_certificado" name="fecha_certificado" required>

        <button type="submit" class="btn-primary">Enviar solicitud</button>
    </form>
</main>

</body>
</html>
