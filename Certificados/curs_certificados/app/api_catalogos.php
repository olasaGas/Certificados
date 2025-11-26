<?php
/**
 * Endpoint API para selects dependientes:
 * universidades → facultades → carreras → materias
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/conexion.php';

// Solo roles válidos
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(403);
    exit;
}

$q = $_GET['q'] ?? '';

header('Content-Type: application/json; charset=utf-8');

try {

    /* ===================== UNIVERSIDADES ===================== */
    if ($q === 'universidades') {
        $sql = "SELECT id_universidad AS id, nombre_universidad AS nombre
                FROM universidades
                ORDER BY nombre_universidad ASC";
        $res = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($res);
        exit;
    }

    /* ===================== FACULTADES POR UNIVERSIDAD ===================== */
    if ($q === 'facultades') {
        $id_uni = (int)($_GET['u'] ?? 0);
        if (!$id_uni) { echo json_encode([]); exit; }

        $sql = "SELECT id_facultad AS id, nombre_facultad AS nombre
                FROM facultades
                WHERE id_universidad = :u
                ORDER BY nombre_facultad ASC";
        $st = $pdo->prepare($sql);
        $st->execute([':u' => $id_uni]);
        echo json_encode($st->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    /* ===================== CARRERAS POR FACULTAD ===================== */
    if ($q === 'carreras') {
        $id_fac = (int)($_GET['f'] ?? 0);
        if (!$id_fac) { echo json_encode([]); exit; }

        $sql = "SELECT id_carrera AS id, nombre_carrera AS nombre
                FROM carreras
                WHERE id_facultad = :f
                ORDER BY nombre_carrera ASC";
        $st = $pdo->prepare($sql);
        $st->execute([':f' => $id_fac]);
        echo json_encode($st->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    /* ===================== MATERIAS POR CARRERA ===================== */
    if ($q === 'materias') {
        $id_car = (int)($_GET['c'] ?? 0);
        if (!$id_car) { echo json_encode([]); exit; }

        $sql = "SELECT id_materia AS id, nombre_materia AS nombre
                FROM materias
                WHERE id_carrera = :c
                ORDER BY nombre_materia ASC";
        $st = $pdo->prepare($sql);
        $st->execute([':c' => $id_car]);
        echo json_encode($st->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    echo json_encode([]);
    exit;

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
    exit;
}
