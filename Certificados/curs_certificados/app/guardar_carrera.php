<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/conexion.php';

if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'estudiante') {
    header("Location: login.php");
    exit;
}

$id_user    = $_SESSION['id_usuario'];
$id_carrera = $_POST['id_carrera'] ?? '';

if (!$id_carrera) {
    header("Location: agregar_carrera.php?error=falta_carrera");
    exit;
}

// Verificar si ya la tiene
$stmt = $pdo->prepare("SELECT COUNT(*) FROM usuario_carreras WHERE id_usuario = :u AND id_carrera = :c");
$stmt->execute([':u' => $id_user, ':c' => $id_carrera]);

if ($stmt->fetchColumn() > 0) {
    header("Location: home_user.php?msg=ya_tenida");
    exit;
}

// Insertar
$stmtIns = $pdo->prepare("
    INSERT INTO usuario_carreras (id_usuario, id_carrera, creado_en)
    VALUES (:u, :c, NOW())
");
$stmtIns->execute([':u' => $id_user, ':c' => $id_carrera]);

header("Location: home_user.php?msg=ok");
exit;
