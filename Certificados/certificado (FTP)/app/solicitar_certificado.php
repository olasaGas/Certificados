<?php
// solicitar_certificado.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

// Solo estudiantes
if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) ||
    !in_array($_SESSION['rol'], ['estudiante', 'usuario', 'user'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int)$_SESSION['id_usuario'];
$nombre  = htmlspecialchars($_SESSION['nombre'] ?? '');

// 1) Traer carreras del usuario + legajo
$stmtCarr = $pdo->prepare("
    SELECT 
        uc.id_uc,
        uc.id_carrera,
        uc.legajo,
        c.nombre_carrera
    FROM usuario_carreras uc
    INNER JOIN carreras c ON uc.id_carrera = c.id_carrera
    WHERE uc.id_usuario = :id
");
$stmtCarr->execute([':id' => $id_user]);
$carreras = $stmtCarr->fetchAll(PDO::FETCH_ASSOC);

// Si no tiene carreras, mostramos mensaje
if (!$carreras) {
    $sinCarreras = true;
    $mapMaterias = [];
} else {
    $sinCarreras = false;

    // 2) Traer materias de esas carreras
    $idsCarr = array_column($carreras, 'id_carrera');
    $place   = implode(',', array_fill(0, count($idsCarr), '?'));

    $stmtMat = $pdo->prepare("
        SELECT id_materia, id_carrera, nombre_materia
        FROM materias
        WHERE id_carrera IN ($place)
          AND estado = 'activo'
        ORDER BY nombre_materia
    ");
    $stmtMat->execute($idsCarr);
    $materias = $stmtMat->fetchAll(PDO::FETCH_ASSOC);

    // Armamos estructura carrera -> materias
    $mapMaterias = [];
    foreach ($materias as $m) {
        $cid = $m['id_carrera'];
        if (!isset($mapMaterias[$cid])) $mapMaterias[$cid] = [];
        $mapMaterias[$cid][] = [
            'id_materia'     => (int)$m['id_materia'],
            'nombre_materia' => $m['nombre_materia'],
        ];
    }
}

// Mapeo interno tipo -> id_certificado
$mapTipoCert = [
    'examen'  => 1, // Rendí un examen
    'cursada' => 2, // Asistí a cursada
    'regular' => 3, // Curso como alumno regular
];

// esto sí va escapado porque viaja en un input hidden
$tipoCertJson = htmlspecialchars(json_encode($mapTipoCert), ENT_QUOTES, 'UTF-8');

// PERO las materias las mando como JSON crudo para JS (si las escapo se rompe)
$materiasJson = json_encode($mapMaterias, JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Solicitar certificado</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        body { font-family: system-ui, Segoe UI, Roboto, Arial; background:#f6f7f9; margin:0; color:#111827; }
         header { background: #111827; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header h1 { margin: 0; font-size: 20px; }
        nav { background:#0f172a; padding:12px 24px; color:#e5e7eb; display:flex; align-items:center; }
        nav a { color:#e5e7eb; text-decoration:none; font-size:14px; margin-right:12px; padding:6px 10px; border-radius:6px; }
        nav a:hover { background:#111827; }
        nav .logout { margin-left:auto; color:#fecaca; }

        main { padding:32px; max-width:700px; margin:auto; }

        .card { background:#fff; padding:24px; border-radius:10px; box-shadow:0 1px 3px rgba(0,0,0,0.1); }
        .card h2 { margin-top:0; margin-bottom:12px; }

        .field { margin-bottom:16px; }
        .field label { display:block; font-size:14px; margin-bottom:4px; }
        .field select,
        .field input[type="date"],
        .field textarea {
            width:100%;
            padding:8px 10px;
            border-radius:8px;
            border:1px solid #d1d5db;
            font-size:14px;
            box-sizing:border-box;
        }
        .field small { color:#6b7280; font-size:12px; }

        .inline { display:flex; gap:10px; align-items:center; }
        a.btn { text-decoration: none; padding: 8px 12px; border-radius: 6px; font-size: 14px; }
        a.btn-back { background: #374151; color: #fff; }
        .btn-primary {
            background:#111827; color:#fff; border:none;
            padding:10px 18px; border-radius:8px; font-size:14px;
            cursor:pointer;
        }
        .btn-primary:hover { background:#1f2937; }

        .alert { padding:12px 14px; border-radius:8px; background:#fee2e2; color:#b91c1c; margin-top:16px; }
    </style>
</head>
<body>

<header>
    <h1>Hola <?= $nombre ?> – Solicitar certificado</h1>
</header>

<nav>
    <a href="home_admin.php" class="btn btn-back">Volver</a>
</nav>

<main>
    <div class="card">
        <h2>Nueva solicitud de certificado</h2>

        <?php if ($sinCarreras): ?>
            <div class="alert">
                No tenés carreras asociadas todavía. Agregá una carrera desde tu inicio antes de pedir certificados.
            </div>
        <?php else: ?>
            <form action="nuevo_certificado.php" method="post" id="form-cert">
                <!-- tipo -> se mapea a id_certificado en el backend -->
                <div class="field">
                    <label for="tipo">Tipo de certificado</label>
                    <select name="tipo" id="tipo" required>
                        <option value="">Seleccionar...</option>
                        <option value="examen">Rendí un examen</option>
                        <option value="cursada">Asistí a cursada</option>
                        <option value="regular">Curso como alumno regular</option>
                    </select>
                </div>

                <div class="field">
                    <label for="carrera">Carrera</label>
                    <select name="id_carrera" id="carrera" required>
                        <option value="">Seleccionar carrera...</option>
                        <?php foreach ($carreras as $c): ?>
                            <option value="<?= (int)$c['id_carrera'] ?>">
                                <?= htmlspecialchars($c['nombre_carrera']) ?>
                                <?php if ($c['legajo']): ?>
                                    (Legajo: <?= htmlspecialchars($c['legajo']) ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field" id="grupo-materia" style="display:none;">
                    <label for="materia">Materia</label>
                    <select name="id_materia" id="materia">
                        <option value="">Seleccionar materia...</option>
                    </select>
                </div>

                <div class="field" id="grupo-examen" style="display:none;">
                    <label for="tipo_examen">Tipo de examen</label>
                    <select name="tipo_examen" id="tipo_examen">
                        <option value="">Seleccionar...</option>
                        <option value="parcial">Parcial</option>
                        <option value="final">Final</option>
                    </select>
                </div>

                <div class="field" id="grupo-virtual" style="display:none;">
                    <label>Modalidad</label>
                    <div class="inline">
                        <input type="checkbox" id="es_virtual" name="es_virtual" value="1">
                        <label for="es_virtual" style="margin:0;">Marcar si fue de manera virtual</label>
                    </div>
                </div>

                <div class="field">
                    <label for="fecha_cert">Fecha que debe figurar en el certificado</label>
                    <input type="date" name="fecha_cert" id="fecha_cert"
                           value="<?= date('Y-m-d') ?>" required>
                    <small>Por defecto es la fecha actual, pero podés ajustarla.</small>
                </div>

                <div class="field">
                    <label for="comentario">Comentario (opcional para el administrador)</label>
                    <textarea name="comentario" id="comentario" rows="3"
                              placeholder="Ej: 'Examen del primer parcial de Sistemas'"></textarea>
                </div>

                <!-- mapa tipo -> id_certificado -->
                <input type="hidden" name="map_tipo" id="map_tipo" value="<?= $tipoCertJson ?>">

                <button type="submit" class="btn-primary">Enviar solicitud</button>
            </form>
        <?php endif; ?>
    </div>
</main>

<script>
// Materias por carrera (desde PHP) – JSON ya PARSEADO, sin comillas raras
const MATERIAS_POR_CARRERA = <?= $materiasJson ?> || {};

// Mostrar/ocultar campos según tipo
const selTipo   = document.getElementById('tipo');
const grupoMat  = document.getElementById('grupo-materia');
const grupoExam = document.getElementById('grupo-examen');
const grupoVirt = document.getElementById('grupo-virtual');

function actualizarVisibilidad() {
    const t = selTipo.value;

    if (t === 'examen') {
        grupoMat.style.display  = '';
        grupoExam.style.display = '';
        grupoVirt.style.display = '';
    } else if (t === 'cursada') {
        grupoMat.style.display  = '';
        grupoExam.style.display = 'none';
        grupoVirt.style.display = '';
    } else if (t === 'regular') {
        grupoMat.style.display  = 'none';
        grupoExam.style.display = 'none';
        grupoVirt.style.display = 'none';
    } else {
        grupoMat.style.display  = 'none';
        grupoExam.style.display = 'none';
        grupoVirt.style.display = 'none';
    }
}
selTipo.addEventListener('change', actualizarVisibilidad);
actualizarVisibilidad();

// Cargar materias al cambiar carrera
const selCarrera = document.getElementById('carrera');
const selMateria = document.getElementById('materia');

selCarrera.addEventListener('change', () => {
    const idCarr = selCarrera.value;
    selMateria.innerHTML = '<option value="">Seleccionar materia...</option>';

    if (!idCarr || !MATERIAS_POR_CARRERA[idCarr]) return;

    MATERIAS_POR_CARRERA[idCarr].forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.id_materia;
        opt.textContent = m.nombre_materia;
        selMateria.appendChild(opt);
    });
});
</script>
</body>
</html>
