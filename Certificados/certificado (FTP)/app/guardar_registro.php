<?php
/**
 * Archivo: guardar_registro.php
 * Propósito: procesar el formulario de registro de estudiantes.
 * - Inserta usuario con status=0 (pendiente)
 * - Verifica duplicados de DNI y EMAIL
 * - Inserta carreras + legajo opcional por carrera en usuario_carreras
 */

require_once __DIR__ . '/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre   = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $dni      = trim($_POST['dni'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Nuevos arrays
    $carreras = $_POST['carreras'] ?? [];
    $legajosCarrera = $_POST['legajos'] ?? [];

    // Validaciones mínimas
    if ($nombre === '' || $apellido === '' || $dni === '' || $email === '' || $password === '' || empty($carreras)) {
        die("Error: Todos los campos obligatorios deben completarse.");
    }

    try {
        // Verificar duplicado de DNI o EMAIL
        $stmtCheck = $pdo->prepare("
            SELECT dni, email
            FROM usuarios
            WHERE dni = :dni OR email = :email
            LIMIT 1
        ");
        $stmtCheck->execute([
            ':dni' => $dni,
            ':email' => $email
        ]);

        $existe = $stmtCheck->fetch();

        if ($existe) {

            if ($existe['dni'] == $dni) {
                $mensaje = "El DNI que ingresaste ya está registrado.";
            }
            elseif ($existe['email'] == $email) {
                $mensaje = "El correo electrónico que ingresaste ya está registrado.";
            } else {
                $mensaje = "Datos duplicados.";
            }
            ?>
            <div style="max-width:600px;margin:60px auto;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:24px;text-align:center;font-family:system-ui;">
                <h2 style="font-size:20px;margin-bottom:10px;color:#111827;">Registro no completado</h2>
                <p style="color:#374151;font-size:15px;margin-bottom:20px;"><?= htmlspecialchars($mensaje) ?></p>
                <a href="register.php"
                   style="display:inline-block;padding:10px 16px;background:#111827;color:#fff;text-decoration:none;border-radius:8px;font-size:14px;">
                    Volver al formulario
                </a>
            </div>
            <?php
            exit;
        }

        // Validar password
        $password = trim($password);
        if (strlen($password) < 6) {
            echo "<div style='max-width:600px;margin:60px auto;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:24px;text-align:center;font-family:system-ui;'>
                    <h2 style='font-size:20px;margin-bottom:10px;color:#111827;'>Contraseña inválida</h2>
                    <p style='color:#374151;font-size:15px;margin-bottom:20px;'>La contraseña debe tener al menos 6 caracteres.</p>
                    <a href='register.php' style='display:inline-block;padding:10px 16px;background:#111827;color:#fff;text-decoration:none;border-radius:8px;font-size:14px;'>Volver al formulario</a>
                  </div>";
            exit;
        }

        // Generar hash
        $hash = password_hash($password, PASSWORD_DEFAULT);

        if ($hash === false || strlen($hash) < 60) {
            echo "<div style='max-width:600px;margin:60px auto;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:24px;text-align:center;font-family:system-ui;'>
                    <h2 style='font-size:20px;margin-bottom:10px;color:#111827;'>Error interno</h2>
                    <p style='color:#374151;font-size:15px;margin-bottom:20px;'>No se pudo generar la contraseña de forma segura.</p>
                    <a href='register.php' style='display:inline-block;padding:10px 16px;background:#111827;color:#fff;text-decoration:none;border-radius:8px;font-size:14px;'>Volver al formulario</a>
                  </div>";
            exit;
        }

        // Insertar usuario → legajo general YA NO EXISTE
        $stmtUser = $pdo->prepare("
            INSERT INTO usuarios (nombre, apellido, dni, email, password, rol, status, fecha_registro)
            VALUES (:nombre, :apellido, :dni, :email, :password, 'estudiante', 0, NOW())
        ");
        $stmtUser->execute([
            ':nombre'   => $nombre,
            ':apellido' => $apellido,
            ':dni'      => $dni,
            ':email'    => $email,
            ':password' => $hash
        ]);

        $id_usuario = $pdo->lastInsertId();

        // Insertar carreras + legajo opcional por carrera
        $stmtCarr = $pdo->prepare("
            INSERT INTO usuario_carreras (id_usuario, id_carrera, legajo)
            VALUES (:id_usuario, :id_carrera, :legajo)
        ");

        foreach ($carreras as $index => $id_carrera) {

            $leg = trim($legajosCarrera[$index] ?? '');

            // legajo opcional = NULL si está vacío
            $legValue = ($leg !== '') ? $leg : null;

            $stmtCarr->execute([
                ':id_usuario' => $id_usuario,
                ':id_carrera' => $id_carrera,
                ':legajo'     => $legValue
            ]);
        }

        // Notificar admins
        try {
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

                $titulo = 'Nuevo registro pendiente';
                $mensaje = "El usuario {$nombre} {$apellido} ({$email}) se registró y está pendiente de activación.";
                $link = 'usuarios.php';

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
            // Si falla la notificación, no afecta al registro
        }

        // Mensaje final
        echo '
<div style="max-width:600px;margin:60px auto;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:24px;text-align:center;font-family:system-ui;">
    <h2 style="font-size:20px;margin-bottom:10px;color:#111827;">Registro completado</h2>
    <p style="color:#374151;font-size:15px;margin-bottom:20px;">
        Tu cuenta fue creada correctamente y se encuentra pendiente de activación por parte del administrador.<br>
        Cuando tu cuenta sea aprobada, podrás iniciar sesión para solicitar certificados.
    </p>
    <a href="login.php" style="display:inline-block;padding:10px 16px;background:#111827;color:#fff;text-decoration:none;border-radius:8px;font-size:14px;">
        Ir al inicio de sesión
    </a>
</div>
';

    } catch (PDOException $e) {
        echo "<h3 style='color:red;text-align:center;margin-top:30px;'>Error de base de datos: " . htmlspecialchars($e->getMessage()) . "</h3>";
    }

} else {
    header("Location: register.php");
    exit;
}
?>
