<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/conexion.php';

$id_user = $_SESSION['id_usuario'] ?? 0;
$id_carrera = $_GET['id_carrera'] ?? 0;

// Evitar duplicado
$stmt = $pdo->prepare("
    SELECT 1 FROM usuario_carreras
    WHERE id_usuario = :u AND id_carrera = :c
");
$stmt->execute([':u'=>$id_user, ':c'=>$id_carrera]);

if ($stmt->fetch()) {
    exit("Esa carrera ya está registrada.");
}

$stmt = $pdo->prepare("
    INSERT INTO usuario_carreras (id_usuario, id_carrera, creado_en)
    VALUES (:u, :c, NOW())
");
$stmt->execute([':u'=>$id_user, ':c'=>$id_carrera]);

echo "Carrera agregada correctamente.";
