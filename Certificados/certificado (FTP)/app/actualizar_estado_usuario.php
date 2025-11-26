<?php
/**
 * Archivo: actualizar_estado_usuario.php
 * Propósito: actualizar el estado (status) de un usuario y enviar email si se activa
 * Acceso: solo administrador
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/phpmailer/src/PHPMailer.php';
require __DIR__ . '/vendor/phpmailer/src/SMTP.php';
require __DIR__ . '/vendor/phpmailer/src/Exception.php';

// Verificar admin
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Validar parámetros
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$estado = isset($_GET['estado']) ? (int) $_GET['estado'] : null;

if ($id <= 0 || ($estado !== 0 && $estado !== 1)) {
    echo "Parámetros inválidos.";
    exit;
}

try {
    // Verificar que no sea admin
    $stmtCheck = $pdo->prepare("SELECT nombre, apellido, email, rol FROM usuarios WHERE id_usuario = :id");
    $stmtCheck->execute([':id' => $id]);
    $user = $stmtCheck->fetch();

    if (!$user || $user['rol'] === 'admin') {
        echo "Operación no permitida.";
        exit;
    }

    // Actualizar estado en BD
    $stmt = $pdo->prepare("UPDATE usuarios SET status = :estado WHERE id_usuario = :id");
    $stmt->execute([':estado' => $estado, ':id' => $id]);

    /**
     * ------------------------------
     *  ENVÍO DE EMAIL AL ACTIVAR
     * ------------------------------
     */
    if ($estado === 1) {

        $mail = new PHPMailer(true);

        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';


        try {
            // Configuración del servidor SMTP
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            
            // PONÉ TU CORREO Y CONTRASEÑA DE APLICACIÓN
$mail->Username   = 'certificadoscurssaladillo@gmail.com';   // tu gmail real
$mail->Password   = 'qyhb emik zfdx hjgs';   // tu contraseña de aplicación


            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            // Remitente
            $mail->setFrom('certificadoscurssaladillo@gmail.com', 'Gestión de Certificados CURS');

            // Destinatario (usuario que fue activado)
            $mail->addAddress($user['email'], $user['nombre'] . " " . $user['apellido']);

            // Contenido
            $mail->isHTML(true);
            $mail->Subject = 'Tu cuenta ha sido activada - CURS';
            $mail->Body = "
                <h3>¡Hola {$user['nombre']}!</h3>
                <p>Tu cuenta en el sistema de <b>Gestión de Certificados del CURS</b> ha sido aprobada por el administrador.</p>
                <p>Ahora ya podés iniciar sesión para solicitar tus certificados.</p>
                <br>
                <a href='http://localhost/curs_certificados/index.php' 
                   style='background:#0d6efd; color:white; padding:10px 18px; text-decoration:none; border-radius:6px;'>
                   Iniciar sesión
                </a>
                <br><br>
                <small>Este mensaje fue generado automáticamente, por favor no responder.</small>
            ";

            $mail->send();

        } catch (Exception $e) {
            // Mostrar error solo para debug
            error_log("No se pudo enviar el email: {$mail->ErrorInfo}");
        }
    }

    // Redirigir
    header("Location: usuarios.php");
    exit;

} catch (Exception $e) {
    echo "Error al actualizar el estado: " . $e->getMessage();
}
?>
