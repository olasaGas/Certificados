<?php
require_once __DIR__ . '/conexion.php';

$id_uni = $_GET['id_uni'] ?? 0;

$stmt = $pdo->prepare("
    SELECT id_facultad, nombre_facultad 
    FROM facultades
    WHERE id_universidad = :id AND estado = 'activo'
    ORDER BY nombre_facultad
");
$stmt->execute([':id' => $id_uni]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
