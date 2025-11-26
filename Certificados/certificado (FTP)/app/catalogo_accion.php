<?php
/**
 * Archivo: catalogo_accion.php
 * Manejo CRUD para:
 * Universidades → Facultades → Carreras → Materias
 * Compatible con tu BD real.
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/conexion.php';

if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$tipo   = $_GET['tipo']   ?? $_POST['tipo']   ?? '';
$id     = $_GET['id']     ?? $_POST['id']     ?? null;

function limpiar($str) {
    return htmlspecialchars(trim((string)$str), ENT_QUOTES, 'UTF-8');
}

function jsonResponse($data, int $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    switch ($action) {
        case 'list_tree':
            listTree();
            break;

        case 'list_simple':
            listSimple($tipo);
            break;

        case 'add':
            addItem($tipo);
            break;

        case 'update':
            updateItem($tipo);
            break;

        case 'delete':
            deleteItem($tipo, $id);
            break;

        default:
            jsonResponse(['error' => 'Acción inválida'], 400);
    }

} catch (Throwable $e) {
    jsonResponse(['error' => $e->getMessage()], 500);
}


/* =======================================================
   =============== LISTAR ÁRBOL COMPLETO ==================
   ======================================================= */
function listTree() {
    global $pdo;

    // Universidades
    $unis = $pdo->query("
        SELECT id_universidad AS id,
               nombre_universidad AS nombre,
               COALESCE(estado,'activo') AS estado
        FROM universidades
        ORDER BY nombre_universidad
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Facultades
    $facs = $pdo->query("
        SELECT id_facultad AS id,
               id_universidad,
               nombre_facultad AS nombre,
               COALESCE(estado,'activo') AS estado
        FROM facultades
        ORDER BY nombre_facultad
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Carreras
    $cars = $pdo->query("
        SELECT id_carrera AS id,
               id_facultad,
               nombre_carrera AS nombre,
               COALESCE(estado,'activa') AS estado
        FROM carreras
        ORDER BY nombre_carrera
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Materias
    $mats = $pdo->query("
        SELECT id_materia AS id,
               id_carrera,
               nombre_materia AS nombre,
               COALESCE(estado,'activo') AS estado
        FROM materias
        ORDER BY nombre_materia
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Agrupar por padre
    $facsByUni = [];
    foreach ($facs as $f) $facsByUni[$f['id_universidad']][] = $f;

    $carsByFac = [];
    foreach ($cars as $c) $carsByFac[$c['id_facultad']][] = $c;

    $matsByCar = [];
    foreach ($mats as $m) $matsByCar[$m['id_carrera']][] = $m;

    // Construcción árbol
    $tree = [];
    foreach ($unis as $u) {

        $uNode = [
            'type' => 'universidad',
            'id'    => $u['id'],
            'nombre'=> $u['nombre'],
            'estado'=> $u['estado'],
            'children' => []
        ];

        foreach ($facsByUni[$u['id']] ?? [] as $f) {

            $fNode = [
                'type' => 'facultad',
                'id'    => $f['id'],
                'id_universidad' => $f['id_universidad'],
                'nombre'=> $f['nombre'],
                'estado'=> $f['estado'],
                'children' => []
            ];

            foreach ($carsByFac[$f['id']] ?? [] as $c) {

                $cNode = [
                    'type' => 'carrera',
                    'id'    => $c['id'],
                    'id_facultad' => $c['id_facultad'],
                    'nombre'=> $c['nombre'],
                    'estado'=> $c['estado'],
                    'children' => []
                ];

                foreach ($matsByCar[$c['id']] ?? [] as $m) {
                    $cNode['children'][] = [
                        'type' => 'materia',
                        'id'    => $m['id'],
                        'id_carrera' => $m['id_carrera'],
                        'nombre'=> $m['nombre'],
                        'estado'=> $m['estado']
                    ];
                }

                $fNode['children'][] = $cNode;
            }

            $uNode['children'][] = $fNode;
        }

        $tree[] = $uNode;
    }

    jsonResponse($tree);
}


/* =======================================================
   =============== LISTA SIMPLE PARA SELECT ===============
   ======================================================= */
function listSimple($tipo) {
    global $pdo;

    switch ($tipo) {
        case 'universidad':
            $sql = "SELECT id_universidad AS id, nombre_universidad AS nombre FROM universidades ORDER BY nombre_universidad";
            break;
        case 'facultad':
            $sql = "SELECT id_facultad AS id, nombre_facultad AS nombre FROM facultades ORDER BY nombre_facultad";
            break;
        case 'carrera':
            $sql = "SELECT id_carrera AS id, nombre_carrera AS nombre FROM carreras ORDER BY nombre_carrera";
            break;
        default:
            jsonResponse([]);
    }

    $r = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    jsonResponse($r);
}


/* =======================================================
   ======================== ADD ===========================
   ======================================================= */
function addItem($tipo) {
    global $pdo;

    $nombre = limpiar($_POST['nombre'] ?? '');
    $padre  = $_POST['padre'] ?? null;

    if ($nombre === '') jsonResponse(['error' => 'Nombre requerido'], 400);

    switch ($tipo) {
        case 'universidad':
            $sql = "INSERT INTO universidades (nombre_universidad, estado)
                    VALUES (:n, 'activo')";
            $pdo->prepare($sql)->execute([':n' => $nombre]);
            break;

        case 'facultad':
            if (!$padre) jsonResponse(['error' => 'Universidad requerida'], 400);
            $sql = "INSERT INTO facultades (id_universidad, nombre_facultad, estado)
                    VALUES (:p, :n, 'activo')";
            $pdo->prepare($sql)->execute([':p' => $padre, ':n' => $nombre]);
            break;

        case 'carrera':
            if (!$padre) jsonResponse(['error' => 'Facultad requerida'], 400);
            $sql = "INSERT INTO carreras (id_facultad, nombre_carrera, estado)
                    VALUES (:p, :n, 'activa')";
            $pdo->prepare($sql)->execute([':p' => $padre, ':n' => $nombre]);
            break;

        case 'materia':
            if (!$padre) jsonResponse(['error' => 'Carrera requerida'], 400);
            $sql = "INSERT INTO materias (id_carrera, nombre_materia, estado)
                    VALUES (:p, :n, 'activo')";
            $pdo->prepare($sql)->execute([':p' => $padre, ':n' => $nombre]);
            break;

        default:
            jsonResponse(['error' => 'Tipo inválido'], 400);
    }

    exit('ok');
}


/* =======================================================
   ======================== UPDATE =========================
   ======================================================= */
function updateItem($tipo) {
    global $pdo;

    $id     = (int)($_POST['id'] ?? 0);
    $nombre = limpiar($_POST['nombre'] ?? '');
    $padre  = $_POST['padre'] ?? null;

    if (!$id) jsonResponse(['error' => 'ID inválido'], 400);
    if ($nombre === '') jsonResponse(['error' => 'Nombre requerido'], 400);

    switch ($tipo) {

        case 'universidad':
            $sql = "UPDATE universidades
                    SET nombre_universidad=:n
                    WHERE id_universidad=:id";
            $pdo->prepare($sql)->execute([':n' => $nombre, ':id' => $id]);
            break;

        case 'facultad':
            $sql = "UPDATE facultades
                    SET nombre_facultad=:n,
                        id_universidad=:p
                    WHERE id_facultad=:id";
            $pdo->prepare($sql)->execute([':n'=>$nombre, ':p'=>$padre, ':id'=>$id]);
            break;

        case 'carrera':
            $sql = "UPDATE carreras
                    SET nombre_carrera=:n,
                        id_facultad=:p
                    WHERE id_carrera=:id";
            $pdo->prepare($sql)->execute([':n'=>$nombre, ':p'=>$padre, ':id'=>$id]);
            break;

        case 'materia':
            $sql = "UPDATE materias
                    SET nombre_materia=:n,
                        id_carrera=:p
                    WHERE id_materia=:id";
            $pdo->prepare($sql)->execute([':n'=>$nombre, ':p'=>$padre, ':id'=>$id]);
            break;

        default:
            jsonResponse(['error'=>'Tipo inválido'], 400);
    }

    exit('ok');
}


/* =======================================================
   ======================== DELETE =========================
   ======================================================= */
function deleteItem($tipo, $id) {
    global $pdo;

    $id = (int)$id;
    if (!$id) jsonResponse(['error'=>'ID inválido'], 400);

    $map = [
        'universidad' => ['universidades','id_universidad'],
        'facultad'    => ['facultades','id_facultad'],
        'carrera'     => ['carreras','id_carrera'],
        'materia'     => ['materias','id_materia']
    ];

    if (!isset($map[$tipo])) jsonResponse(['error'=>'Tipo inválido'], 400);

    [$tabla, $col] = $map[$tipo];

    try {
        $pdo->prepare("DELETE FROM $tabla WHERE $col=:id")
            ->execute([':id'=>$id]);
    } catch (PDOException $e) {
        if ($e->getCode()==23000) {
            jsonResponse(['error'=>'No se puede eliminar: tiene elementos dependientes.'],409);
        }
        throw $e;
    }

    exit('ok');
}
