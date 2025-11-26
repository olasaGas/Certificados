<?php
/**
 * Archivo: catalogo_accion.php
 * Manejo CRUD para:
 * Universidades → Facultades / Carreras directas → Carreras (bajo Facultad) → Materias
 *
 * NOTA: La lógica asume que la tabla 'carreras' tiene las columnas 'id_facultad' e 'id_universidad' (para carreras directas).
 */

if (session_status() === PHP_SESSION_NONE) session_start();
// Asegúrate de que tu archivo de conexión esté en el directorio correcto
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
            $nombre = limpiar($_POST['nombre'] ?? '');
            $padre = $_POST['padre'] ?? null;
            addItem($tipo, $nombre, $padre);
            break;

        case 'edit':
            $nombre = limpiar($_POST['nombre'] ?? '');
            $estado = limpiar($_POST['estado'] ?? '');
            $padre = $_POST['padre'] ?? null;
            editItem($tipo, $id, $nombre, $estado, $padre);
            break;

        case 'delete':
            deleteItem($tipo, $id);
            break;

        default:
            jsonResponse(['error' => 'Acción inválida'], 400);
    }
} catch (PDOException $e) {
    // Captura el error específico de violación de restricción (23000)
    if ($e->getCode() == 23000 && strpos($e->getMessage(), 'Duplicate entry') !== false) {
        $msg = "Error: Violación de restricción de unicidad. Ya existe un elemento con ese nombre. Posiblemente necesites eliminar el índice único en la tabla 'carreras'.";
        jsonResponse(['error' => $msg], 400);
    }
    // Manejo de otros errores de base de datos
    error_log("Error de BD: " . $e->getMessage());
    jsonResponse(['error' => 'Error de base de datos: ' . $e->getMessage()], 500);
}

/* =======================================================
   ======================== LIST TREE ======================
   ======================================================= */
function listTree() {
    global $pdo;
    $tree = [];

    // 1. Obtener todas las Universidades
    $sqlUnis = "SELECT id_universidad AS id, nombre_universidad AS nombre, estado FROM universidades";
    $stmt = $pdo->query($sqlUnis);
    $unis = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Obtener todas las Facultades anidadas por Universidad
    $sqlFacs = "SELECT id_facultad AS id, id_universidad, nombre_facultad AS nombre, estado FROM facultades";
    $stmt = $pdo->query($sqlFacs);
    $facs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $facsByUni = [];
    foreach ($facs as $f) {
        $fNode = [
            'type' => 'facultad',
            'id'    => $f['id'],
            'id_universidad_padre' => $f['id_universidad'],
            'nombre'=> $f['nombre'],
            'estado'=> $f['estado'],
            'children' => []
        ];
        $facsByUni[$f['id_universidad']][] = $fNode;
    }

    // 3. Obtener todas las Materias
    $sqlMats = "SELECT id_materia AS id, id_carrera, nombre_materia AS nombre, estado FROM materias";
    $stmt = $pdo->query($sqlMats);
    $mats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $matsByCar = [];
    foreach ($mats as $m) {
        $mNode = [
            'type' => 'materia',
            'id'    => $m['id'],
            'id_carrera_padre' => $m['id_carrera'],
            'nombre'=> $m['nombre'],
            'estado'=> $m['estado']
        ];
        $matsByCar[$m['id_carrera']][] = $mNode;
    }

    // 4. Obtener todas las Carreras
    $sqlCars = "SELECT id_carrera AS id, id_facultad, id_universidad, nombre_carrera AS nombre, estado FROM carreras";
    $stmt = $pdo->query($sqlCars);
    $cars = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $carsByFac = [];
    $carsByUniDirecta = []; 

    foreach ($cars as $c) {
        // Adjuntar materias a la carrera
        $carreraChildren = $matsByCar[$c['id']] ?? [];
        usort($carreraChildren, fn($a, $b) => strcmp($a['nombre'], $b['nombre']));

        $carreraNode = [
            'type' => 'carrera',
            'id'    => $c['id'],
            'id_facultad' => $c['id_facultad'],
            'id_universidad_padre' => $c['id_universidad'],
            'nombre'=> $c['nombre'],
            'estado'=> $c['estado'],
            'children' => $carreraChildren
        ];

        if ($c['id_facultad']) {
            // Carrera hija de Facultad
            $carsByFac[$c['id_facultad']][] = $carreraNode;
        } elseif ($c['id_universidad']) {
            // Carrera hija directa de Universidad
            $carsByUniDirecta[$c['id_universidad']][] = $carreraNode;
        }
    }

    // 5. Anidar Carreras en Facultades
    foreach ($facsByUni as $uniId => &$facsArray) {
        foreach ($facsArray as &$f) {
            $f['children'] = $carsByFac[$f['id']] ?? [];
            usort($f['children'], fn($a, $b) => strcmp($a['nombre'], $b['nombre']));
        }
    }
    unset($facsArray, $f);

    // 6. Construir el Árbol Principal (Universidades)
    foreach ($unis as $u) {
        $currentUniId = $u['id'];

        // Combinar facultades y carreras directas
        $uChildren = array_merge(
            $facsByUni[$currentUniId] ?? [],
            $carsByUniDirecta[$currentUniId] ?? []
        );

        usort($uChildren, fn($a, $b) => strcmp($a['nombre'], $b['nombre']));

        $uNode = [
            'type' => 'universidad',
            'id'    => $currentUniId,
            'nombre'=> $u['nombre'],
            'estado'=> $u['estado'],
            // hasChildren es TRUE si tiene facultades O carreras directas. ¡CLAVE!
            'hasChildren' => !empty($uChildren), 
            'children' => $uChildren
        ];
        $tree[] = $uNode;
    }
    
    usort($tree, fn($a, $b) => strcmp($a['nombre'], $b['nombre']));

    jsonResponse($tree);
}


/* =======================================================
   ======================== ADD ============================
   ======================================================= */
function addItem($tipo, $nombre, $padreId) {
    global $pdo;

    if (!$nombre) jsonResponse(['error' => 'Nombre es requerido'], 400);

    $sql = '';
    $params = [':n' => $nombre];

    switch ($tipo) {
        case 'universidad':
            $sql = "INSERT INTO universidades (nombre_universidad) VALUES (:n)";
            break;

        case 'facultad':
            $padreId = (int)$padreId;
            if (!$padreId) jsonResponse(['error' => 'Universidad padre es requerida'], 400);
            $sql = "INSERT INTO facultades (nombre_facultad, id_universidad) VALUES (:n, :p)";
            $params[':p'] = $padreId;
            break;

        case 'carrera':
            $padreId = (int)$padreId;
            if (!$padreId) jsonResponse(['error' => 'Padre (Universidad o Facultad) es requerido'], 400);

            // Verificamos si el ID de padre es una Facultad
            $stmt = $pdo->prepare("SELECT id_facultad FROM facultades WHERE id_facultad = :id LIMIT 1");
            $stmt->execute([':id' => $padreId]);
            $isFacultad = $stmt->fetchColumn();

            if ($isFacultad) {
                // El padre es una Facultad
                $sql = "INSERT INTO carreras (nombre_carrera, id_facultad, id_universidad) 
                        VALUES (:n, :p, NULL)"; 
                $params[':p'] = $padreId;
            } else {
                // Asumimos que el padre es una Universidad (para carreras directas)
                $sql = "INSERT INTO carreras (nombre_carrera, id_facultad, id_universidad) 
                        VALUES (:n, NULL, :p)"; 
                $params[':p'] = $padreId;
            }
            break;

        case 'materia':
            $padreId = (int)$padreId;
            if (!$padreId) jsonResponse(['error' => 'Carrera padre es requerida'], 400);
            $sql = "INSERT INTO materias (nombre_materia, id_carrera) VALUES (:n, :p)";
            $params[':p'] = $padreId;
            break;

        default:
            jsonResponse(['error' => 'Tipo inválido'], 400);
    }

    $pdo->prepare($sql)->execute($params);
    exit('ok');
}

/* =======================================================
   ======================== EDIT ===========================
   ======================================================= */
function editItem($tipo, $id, $nombre, $estado, $padreId) {
    global $pdo;

    $id = (int)$id;
    if (!$id) jsonResponse(['error' => 'ID inválido'], 400);

    if ($estado !== 'activo' && $estado !== 'inactivo' && $estado !== 'activa') $estado = 'activo';
    if ($estado === 'activa') $estado = 'activo';

    $sql = '';
    $params = [':n' => $nombre, ':e' => $estado, ':id' => $id];

    switch ($tipo) {
        case 'universidad':
            // Universidad no usa $padreId
            $sql = "UPDATE universidades SET nombre_universidad=:n, estado=:e WHERE id_universidad=:id";
            break;

        case 'facultad':
            $padreId = (int)$padreId;
            if (!$padreId) jsonResponse(['error' => 'Universidad padre es requerida'], 400);
            $sql = "UPDATE facultades SET nombre_facultad=:n, estado=:e, id_universidad=:p WHERE id_facultad=:id";
            $params[':p'] = $padreId;
            break;

        case 'carrera':
            $padreId = (int)$padreId;
            if (!$padreId) {
                jsonResponse(['error' => 'Padre (Universidad o Facultad) es requerido'], 400);
            }
            
            // Verificamos si el ID de padre es una Facultad
            $stmt = $pdo->prepare("SELECT id_facultad FROM facultades WHERE id_facultad = :id LIMIT 1");
            $stmt->execute([':id' => $padreId]);
            $isFacultad = $stmt->fetchColumn();

            if ($isFacultad) {
                // El padre es una Facultad. Actualizamos id_facultad y seteamos id_universidad a NULL.
                $sql = "UPDATE carreras 
                        SET nombre_carrera=:n, estado=:e, id_facultad=:p, id_universidad=NULL 
                        WHERE id_carrera=:id";
                $params[':p'] = $padreId;
            } else {
                // Asumimos que el padre es una Universidad. Actualizamos id_universidad y seteamos id_facultad a NULL.
                $sql = "UPDATE carreras 
                        SET nombre_carrera=:n, estado=:e, id_universidad=:p, id_facultad=NULL 
                        WHERE id_carrera=:id";
                $params[':p'] = $padreId;
            }
            break;
            

        case 'materia':
            $padreId = (int)$padreId;
            if (!$padreId) jsonResponse(['error' => 'Carrera padre es requerida'], 400);
            $sql = "UPDATE materias SET nombre_materia=:n, estado=:e, id_carrera=:p WHERE id_materia=:id";
            $params[':p'] = $padreId;
            break;

        default:
            jsonResponse(['error' => 'Tipo inválido'], 400);
    }

    $pdo->prepare($sql)->execute($params);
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
        // Error de integridad referencial
        if ($e->getCode() == 23000) {
             jsonResponse(['error' => "No se puede eliminar porque existen elementos asociados (hijos) en el catálogo."], 400);
        }
        throw $e;
    }

    exit('ok');
}


/* =======================================================
   ======================== LIST SIMPLE ====================
   ======================================================= */
function listSimple($tipo) {
    global $pdo;
    $sql = '';

    switch ($tipo) {
        case 'universidad':
            $sql = "SELECT id_universidad AS id, nombre_universidad AS nombre FROM universidades WHERE estado = 'activo' ORDER BY nombre";
            break;
        case 'facultad':
            $sql = "SELECT id_facultad AS id, nombre_facultad AS nombre FROM facultades WHERE estado = 'activo' ORDER BY nombre";
            break;
        case 'carrera':
            $sql = "SELECT id_carrera AS id, nombre_carrera AS nombre FROM carreras WHERE estado = 'activa' ORDER BY nombre";
            break;
        case 'materia':
            $sql = "SELECT id_materia AS id, nombre_materia AS nombre FROM materias WHERE estado = 'activo' ORDER BY nombre";
            break;
        default:
            jsonResponse(['error' => 'Tipo inválido'], 400);
    }

    $stmt = $pdo->query($sql);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    jsonResponse($items);
}

?>