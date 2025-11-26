<?php
// nuevo_certificado.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/conexion.php';

if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) ||
    !in_array($_SESSION['rol'], ['estudiante', 'usuario', 'user'])) {
    header("Location: login.php");
    exit;
}

$id_usuario = (int)$_SESSION['id_usuario'];

// --- Leer y validar datos del formulario ---
$tipo       = $_POST['tipo'] ?? '';
$id_carrera = isset($_POST['id_carrera']) ? (int)$_POST['id_carrera'] : 0;
$id_materia = isset($_POST['id_materia']) ? (int)$_POST['id_materia'] : 0;
$tipo_examen= $_POST['tipo_examen'] ?? '';
$es_virtual = isset($_POST['es_virtual']) ? 1 : 0;
$fecha_cert = $_POST['fecha_cert'] ?? '';
$comentario = trim($_POST['comentario'] ?? '');
$map_tipo   = $_POST['map_tipo'] ?? '{}';

$map = json_decode($map_tipo, true) ?: [];

if (!$tipo || !isset($map[$tipo])) {
    die("Tipo de certificado inválido.");
}
$id_certificado = (int)$map[$tipo];

if ($id_carrera <= 0) {
    die("Debés seleccionar una carrera.");
}

// Reglas según tipo
if ($tipo === 'examen') {
    if ($id_materia <= 0)  die("Debés seleccionar la materia.");
    if ($tipo_examen !== 'parcial' && $tipo_examen !== 'final') {
        die("Debés indicar si fue parcial o final.");
    }
} elseif ($tipo === 'cursada') {
    if ($id_materia <= 0)  die("Debés seleccionar la materia.");
    $tipo_examen = null; // no aplica
} elseif ($tipo === 'regular') {
    $id_materia  = null;
    $tipo_examen = null;
    $es_virtual  = 0;
}

// Validar fecha
if (!$fecha_cert) {
    $fecha_cert = date('Y-m-d');
}

// Buscar legajo de esa carrera para el usuario (si existe)
$stmtLeg = $pdo->prepare("
    SELECT legajo
    FROM usuario_carreras
    WHERE id_usuario = :u AND id_carrera = :c
    LIMIT 1
");
$stmtLeg->execute([
    ':u' => $id_usuario,
    ':c' => $id_carrera,
]);
$legajo = $stmtLeg->fetchColumn();
if ($legajo === false) {
    $legajo = null;
}

// Insertar solicitud
$stmt = $pdo->prepare("
    INSERT INTO solicitudes
    (id_usuario, id_carrera, id_materia, tipo_examen, es_virtual,
     id_certificado, legajo, fecha_certificado, fecha_solicitud,
     estado, archivado, comentario_admin)
    VALUES
    (:id_usuario, :id_carrera, :id_materia, :tipo_examen, :es_virtual,
     :id_certificado, :legajo, :fecha_certificado, NOW(),
     'pendiente', 0, :comentario)
");

$stmt->execute([
    ':id_usuario'     => $id_usuario,
    ':id_carrera'     => $id_carrera,
    ':id_materia'     => $id_materia,
    ':tipo_examen'    => $tipo_examen,
    ':es_virtual'     => $es_virtual,
    ':id_certificado' => $id_certificado,
    ':legajo'         => $legajo,
    ':fecha_certificado' => $fecha_cert,
    ':comentario'     => $comentario,
]);

// Opcional: notificar a todos los admins
try {
    $admins = $pdo->query("SELECT id_usuario FROM usuarios WHERE rol='admin' AND status=1")->fetchAll();
    if ($admins) {
        $id_solicitud = $pdo->lastInsertId();

        $notif = $pdo->prepare("
            INSERT INTO notificaciones (id_usuario, titulo, mensaje, link_interno, leido)
            VALUES (:id_admin, :t, :m, :l, 0)
        ");

        $titulo = "Nueva solicitud de certificado";
        $mensaje = "El usuario ID $id_usuario generó una solicitud de certificado (ID $id_solicitud).";
        $link = "solicitudes.php?id=" . $id_solicitud;

        foreach ($admins as $a) {
            $notif->execute([
                ':id_admin' => $a['id_usuario'],
                ':t'        => $titulo,
                ':m'        => $mensaje,
                ':l'        => $link,
            ]);
        }
    }
} catch (Exception $e) {
    // Si falla la notificación, no rompemos el flujo
}

// Redirigir al listado del usuario
header("Location: mis_solicitudes.php?ok=1");
exit;
