<?php
/**
 * Archivo: register.php
 * Propósito: formulario de registro de usuarios (estudiantes) con selección de múltiples carreras
 * Dependencias: requiere 'app/conexion.php' y tabla 'carreras' + facultades + universidades
 * Flujo: envía datos por POST a 'guardar_registro.php' para alta pendiente (status=0)
 */

require_once __DIR__ . '/conexion.php';

$basePath = '/curs_certificados/app/';

// Obtener carreras con facultad y universidad
$carreras = [];
try {
    $stmt = $pdo->query("
        SELECT 
            c.id_carrera,
            c.nombre_carrera,
            f.nombre_facultad,
            u.nombre_universidad
        FROM carreras c
        LEFT JOIN facultades f ON c.id_facultad = f.id_facultad
        LEFT JOIN universidades u ON f.id_universidad = u.id_universidad
        WHERE c.estado = 'activa'
        ORDER BY c.nombre_carrera
    ");
    $carreras = $stmt->fetchAll();
} catch (Exception $e) {
    $carreras = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Registro de usuario</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; margin: 0; background: #f6f7f9; color: #222; }
        .wrap { max-width: 860px; margin: 40px auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 24px; }
        h1 { margin: 0 0 16px 0; font-size: 22px; }
        p.desc { margin: 6px 0 22px 0; color: #555; font-size: 14px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .grid-1 { display: grid; grid-template-columns: 1fr; gap: 16px; }
        label { display: block; font-size: 14px; margin-bottom: 6px; color: #111; }
        input, select { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: #fff; }
        .muted { color: #666; font-size: 13px; }
        .carreras-box { background: #fafafa; border: 1px dashed #d1d5db; padding: 16px; border-radius: 10px; }
        .carrera-row { display: grid; grid-template-columns: 1fr 160px auto; gap: 8px; margin-bottom: 10px; }
        .btn { display: inline-block; padding: 10px 14px; font-size: 14px; border-radius: 8px; border: 1px solid transparent; cursor: pointer; }
        .btn-primary { background: #111827; color: #fff; }
        .btn-ghost { background: #fff; border-color: #d1d5db; color: #111; }
        .btn-danger { background: #b91c1c; color: #fff; }
        .actions { display: flex; gap: 10px; align-items: center; margin-top: 8px; }
        .footer-note { margin-top: 18px; font-size: 13px; color: #444; }
        .error { color: #b91c1c; font-size: 13px; margin-top: 6px; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Registro de usuario</h1>
    <p class="desc">Completá tus datos. Tu cuenta quedará pendiente de activación por parte del administrador. Una vez activa, vas a poder iniciar sesión y solicitar certificados.</p>

    <form action="guardar_registro.php" method="post" id="form-register" novalidate>
        <div class="grid">
            <div>
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" maxlength="100" required>
            </div>
            <div>
                <label for="apellido">Apellido</label>
                <input type="text" id="apellido" name="apellido" maxlength="100" required>
            </div>
            <div>
                <label for="dni">DNI</label>
                <input type="text" id="dni" name="dni" maxlength="15" required
                       oninput="this.value=this.value.replace(/[^0-9]/g,'')">
            </div>
            <div>
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" maxlength="120" required>
                <span class="muted" style="font-size:12px;color:#888;">
                    Recibirás una notificación al correo ingresado cuando tu cuenta sea aprobada por el administrador.
                </span>
            </div>

            <div>
                <label for="password_register">Contraseña</label>
                <div class="password-box" style="position: relative;">
                    <input type="password" id="password_register" name="password" minlength="6" required style="width: 100%; padding-right: 45px;">
                    <button type="button" id="togglePassRegister"
                        style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
                        background: none; border: none; cursor: pointer;">
                        <svg id="iconRegister" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#6b7280" viewBox="0 0 24 24">
                            <path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zm0 12a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div>
                <label>&nbsp;</label>
                <span class="muted">Mínimo 6 caracteres.</span>
            </div>
        </div>

        <!-- Carreras + legajos -->
        <div class="grid-1" style="margin-top: 18px;">
            <label>Carreras</label>
            <div class="carreras-box">
                <div id="carreras-container">
                    <div class="carrera-row" data-row>
                        <select name="carreras[]" required>
                            <option value="" selected disabled>Seleccionar carrera</option>
                            <?php if (!empty($carreras)): ?>
                                <?php foreach ($carreras as $c): ?>
                                    <?php
                                        $extra = "";

                                        if (!empty($c['nombre_facultad'])) {
                                            $extra = " (" . htmlspecialchars($c['nombre_facultad']);

                                            if (!empty($c['nombre_universidad'])) {
                                                $extra .= " – " . htmlspecialchars($c['nombre_universidad']);
                                            }

                                            $extra .= ")";
                                        } else if (!empty($c['nombre_universidad'])) {
                                            $extra = " (" . htmlspecialchars($c['nombre_universidad']) . ")";
                                        }
                                    ?>
                                    <option value="<?= $c['id_carrera'] ?>">
                                        <?= htmlspecialchars($c['nombre_carrera'] . $extra) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>No hay carreras activas</option>
                            <?php endif; ?>
                        </select>

                        <!-- Legajo por carrera -->
                        <input type="text" name="legajos[]" placeholder="Legajo (opcional)" maxlength="30"
                         oninput="this.value=this.value.replace(/[^0-9\/\-]/g,'')">

                                        
                        <button type="button" class="btn btn-ghost" data-remove style="display:none;">Quitar</button>
                    </div>
                </div>

                <div class="actions">
                    <button type="button" class="btn btn-ghost" id="btn-add-carrera">Agregar otra carrera</button>
                </div>

                <div class="muted" style="margin-top:8px;">
                    Podés agregar todas las carreras que estés cursando actualmente.
                </div>
            </div>
        </div>

        <div class="actions" style="margin-top: 22px;">
            <button type="submit" class="btn btn-primary">Registrarme</button>
            <a class="btn btn-ghost" href="<?= $basePath ?>../resources/index.php">Volver</a>
        </div>

        <div class="footer-note">
            Al registrarte, tu cuenta queda en estado pendiente. El administrador deberá activarla para que puedas ingresar.
        </div>
    </form>
</div>

<script>
// Lógica para carreras dinámicas
(function() {
    const addBtn = document.getElementById('btn-add-carrera');
    const container = document.getElementById('carreras-container');

    addBtn.addEventListener('click', function() {
        const rows = container.querySelectorAll('[data-row]');
        const firstRow = rows[0];
        const clone = firstRow.cloneNode(true);

        const sel = clone.querySelector('select');
        const inputLegajo = clone.querySelector('input[name="legajos[]"]');

        if (sel) sel.selectedIndex = 0;
        if (inputLegajo) inputLegajo.value = "";

        const removeBtn = clone.querySelector('[data-remove]');

        if (removeBtn) {
            removeBtn.style.display = 'inline-block';
            removeBtn.addEventListener('click', function() {
                clone.remove();
                toggleRemoveButtons();
            });
        }

        container.appendChild(clone);
        toggleRemoveButtons();
    });

    function toggleRemoveButtons() {
        const rows = container.querySelectorAll('[data-row]');
        rows.forEach((row, idx) => {
            const btn = row.querySelector('[data-remove]');
            if (!btn) return;
            btn.style.display = (idx === 0) ? 'none' : 'inline-block';
            btn.onclick = function() {
                row.remove();
                toggleRemoveButtons();
            };
        });
    }

    toggleRemoveButtons();
})();

// Mostrar/ocultar contraseña
const toggleRegister = document.getElementById('togglePassRegister');
const inputRegister = document.getElementById('password_register');
const iconRegister = document.getElementById('iconRegister');

toggleRegister.addEventListener('click', () => {
    const open = inputRegister.type === 'password';
    inputRegister.type = open ? 'text' : 'password';
    iconRegister.setAttribute('fill', open ? '#111827' : '#6b7280');
});
</script>
</body>
</html>
