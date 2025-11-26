<?php
/**
 * Archivo: editar_certificado.php
 * Propósito: editar certificado existente, con reemplazo de PDF.
 * Acceso: solo administrador.
 *
 * Funcionalidades:
 * - Permite cambiar nombre y subir un nuevo PDF.
 * - Si se sube uno nuevo, borra el anterior.
 * - Renombra con fecha y hora actual (zona horaria Argentina).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

// Forzar zona horaria Argentina
$pdo->exec("SET time_zone = '-03:00'");
date_default_timezone_set('America/Argentina/Buenos_Aires');

// Validar acceso
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "ID inválido.";
    exit;
}

// Obtener datos actuales
$stmt = $pdo->prepare("SELECT * FROM certificados WHERE id_certificado = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$cert = $stmt->fetch();

if (!$cert) {
    echo "Certificado no encontrado.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_certificado = trim($_POST['nombre_certificado'] ?? '');
    $error = '';

    if ($nombre_certificado === '') {
        $error = "Debe ingresar un nombre.";
    }

    $nuevoNombreArchivo = $cert['plantilla_pdf'];

    // Ver si se subió un nuevo archivo
    if (isset($_FILES['plantilla_pdf']) && $_FILES['plantilla_pdf']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['plantilla_pdf']['tmp_name'];
        $fileName = basename($_FILES['plantilla_pdf']['name']);
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExt !== 'pdf') {
            $error = "Solo se permiten archivos PDF.";
        } else {
            // Borrar archivo anterior (solo si existe y es archivo)
            $oldPath = __DIR__ . '/../resources/plantillas/' . $cert['plantilla_pdf'];
            if (!empty($cert['plantilla_pdf']) && file_exists($oldPath) && is_file($oldPath)) {
                unlink($oldPath);
            }

            // Renombrar con fecha y hora (zona Argentina)
            $fecha = date('Y-m-d_H-i');
            $nuevoNombreArchivo = pathinfo($fileName, PATHINFO_FILENAME) . "_$fecha.pdf";
            $destino = __DIR__ . '/../resources/plantillas/' . $nuevoNombreArchivo;

            if (!move_uploaded_file($fileTmp, $destino)) {
                $error = "Error al subir el nuevo archivo.";
            }
        }
    }

    if (empty($error)) {
        // Verificamos si la columna actualizado_en existe
        $columnExists = false;
        try {
            $pdo->query("SELECT actualizado_en FROM certificados LIMIT 1");
            $columnExists = true;
        } catch (PDOException $e) {
            $columnExists = false;
        }

        // Armamos el SQL según exista la columna
        if ($columnExists) {
            $sql = "UPDATE certificados 
                    SET nombre_certificado = :nombre, plantilla_pdf = :pdf, actualizado_en = NOW()
                    WHERE id_certificado = :id";
        } else {
            $sql = "UPDATE certificados 
                    SET nombre_certificado = :nombre, plantilla_pdf = :pdf
                    WHERE id_certificado = :id";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre_certificado,
            ':pdf' => $nuevoNombreArchivo,
            ':id' => $id
        ]);

        header("Location: certificados.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Editar Certificado</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f6f7f9;color:#111;margin:0;}
header{background:#111827;color:#fff;padding:14px 24px;display:flex;justify-content:space-between;align-items:center;}
a.btn-back{text-decoration:none;padding:8px 12px;border-radius:6px;font-size:14px;background:#374151;color:#fff;}
main{padding:24px;max-width:600px;margin:auto;background:#fff;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,0.1);}
input,button{width:100%;padding:10px;margin-bottom:10px;border-radius:8px;border:1px solid #d1d5db;font-size:14px;}
button{background:#111827;color:#fff;cursor:pointer;}
.error{color:#b91c1c;background:#fee2e2;padding:10px;border-radius:6px;margin-bottom:10px;}
</style>
</head>
<body>

<header>
  <h1>Editar Certificado</h1>
  <a href="certificados.php" class="btn-back">Volver</a>
</header>

<main>
  <?php if (!empty($error)): ?>
      <div class="error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
      <label>Nombre del certificado</label>
      <input type="text" name="nombre_certificado" required value="<?= htmlspecialchars($cert['nombre_certificado']) ?>">

      <label>Plantilla actual:</label>
      <p><?= htmlspecialchars($cert['plantilla_pdf'] ?? 'Sin archivo') ?></p>

      <label>Subir nuevo PDF (opcional)</label>
      <input type="file" name="plantilla_pdf" accept=".pdf">

      <button type="submit">Guardar cambios</button>
  </form>
</main>

</body>
</html>
