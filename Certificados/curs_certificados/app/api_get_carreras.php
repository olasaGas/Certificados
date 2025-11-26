<?php
require_once __DIR__ . '/conexion.php';

$id_fac = $_GET['id_fac'] ?? 0;

$stmt = $pdo->prepare("
    SELECT id_carrera, nombre_carrera 
    FROM carreras
    WHERE id_facultad = :id AND estado = 'activa'
    ORDER BY nombre_carrera
");
$stmt->execute([':id' => $id_fac]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
