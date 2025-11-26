<?php
/**
 * Archivo: catalogos.php
 * Propósito: Catálogo académico en forma de árbol (Universidad > Facultad / Carrera > Materia)
 * Acceso: solo administradores.
 * Notas:
 * - Botones CRUD ahora son INLINE para cada elemento.
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/conexion.php'; // Asegúrate de que esta ruta sea correcta

if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Lógica de carga de datos para los select del modal de CRUD (simple listado)
function getSimpleList(string $tipo): array {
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
        default:
            return [];
    }
    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

$universidades = getSimpleList('universidad');
$facultades = getSimpleList('facultad');
$carreras = getSimpleList('carrera');

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Catálogo Académico</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
body {
  font-family: "Segoe UI", Arial, sans-serif;
  margin: 0;
  background: #f4f5f8;
  color: #111827;
}

/* Estilos para el árbol */
.tree-container {
    padding: 20px;
}
ul.tree {
    list-style-type: none;
    padding-left: 0;
}
ul.nested {
    display: none; /* Oculta por defecto los hijos */
    padding-left: 25px;
    list-style-type: none;
}
ul.nested.active {
    display: block; /* Muestra los hijos al ser activado */
}
ul.tree li, ul.nested li {
    padding: 8px 0;
    border-bottom: 1px solid #eee;
}
ul.tree li:last-child, ul.nested li:last-child {
    border-bottom: none;
}
.item-nombre {
    font-weight: 500;
}
</style>
</head>
<body>

<div class="container mt-5">
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h2 class="h4 mb-0">Catálogo Académico (Árbol)</h2>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal" id="btnAdd">
                    <i class="fas fa-plus"></i> Agregar Elemento
                </button>
            </div>
        </div>
        <div class="card-body tree-container">
            <p class="text-muted">Estructura jerárquica: Universidad > Facultad / Carrera > Materia</p>
            <ul class="tree" id="academicTree">
                <li class="text-center text-muted">Cargando catálogo...</li>
            </ul>
        </div>
    </div>
</div>


<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="addItemForm" method="POST" action="catalogo_accion.php">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="tipo" id="addTipo"> 
                <input type="hidden" name="padre" id="addPadre">

                <div class="modal-header">
                    <h5 class="modal-title" id="addModalLabel">Agregar Nuevo Elemento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="addSelectTipo" class="form-label">Tipo de Elemento</label>
                        <select class="form-select" id="addSelectTipo" required>
                            <option value="">Selecciona el tipo</option>
                            <option value="universidad">Universidad</option>
                            <option value="facultad">Facultad</option>
                            <option value="carrera">Carrera</option>
                            <option value="materia">Materia</option>
                        </select>
                    </div>

                    <div class="mb-3" id="addParentUniversidadGroup" style="display:none;">
                        <label for="addParentUniversidad" class="form-label">Universidad (Padre)</label>
                        <select class="form-select" id="addParentUniversidad">
                            <option value="">Seleccionar Universidad</option>
                            <?php foreach ($universidades as $uni): ?>
                                <option value="<?= $uni['id'] ?>"><?= htmlspecialchars($uni['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3" id="addParentFacultadGroup" style="display:none;">
                        <label for="addParentFacultad" class="form-label">Facultad (Padre) <span class="text-muted">(Opcional para Carrera)</span></label>
                        <select class="form-select" id="addParentFacultad">
                            <option value="">Seleccionar Facultad</option>
                            <?php foreach ($facultades as $fac): ?>
                                <option value="<?= $fac['id'] ?>"><?= htmlspecialchars($fac['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3" id="addParentCarreraGroup" style="display:none;">
                        <label for="addParentCarrera" class="form-label">Carrera (Padre)</label>
                        <select class="form-select" id="addParentCarrera">
                            <option value="">Seleccionar Carrera</option>
                            <?php foreach ($carreras as $car): ?>
                                <option value="<?= $car['id'] ?>"><?= htmlspecialchars($car['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="addNombre" class="form-label">Nombre del Elemento</label>
                        <input type="text" class="form-control" id="addNombre" name="nombre" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="addSubmitBtn">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="editItemForm" method="POST" action="catalogo_accion.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <input type="hidden" name="tipo" id="editType">
                <input type="hidden" name="padre" id="editPadre">

                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Editar Elemento: <span id="editElementName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    
                    <div class="mb-3" id="editParentUniOrFacGroup" style="display:none;">
                        <label for="editParentUniOrFacId" class="form-label">Padre (Universidad o Facultad)</label>
                        <select class="form-select" id="editParentUniOrFacId" name="parent_id">
                            <option value="">Seleccionar Padre (Universidad o Facultad)</option>
                        </select>
                    </div>

                    <div class="mb-3" id="editParentUniversidadGroup" style="display:none;">
                        <label for="editParentUniversidad" class="form-label">Universidad (Padre)</label>
                        <select class="form-select" id="editParentUniversidad" name="parent_id">
                            <option value="">Seleccionar Universidad</option>
                            <?php foreach ($universidades as $uni): ?>
                                <option value="<?= $uni['id'] ?>"><?= htmlspecialchars($uni['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3" id="editParentCarreraGroup" style="display:none;">
                        <label for="editParentCarrera" class="form-label">Carrera (Padre)</label>
                        <select class="form-select" id="editParentCarrera" name="parent_id">
                            <option value="">Seleccionar Carrera</option>
                            <?php foreach ($carreras as $car): ?>
                                <option value="<?= $car['id'] ?>"><?= htmlspecialchars($car['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editNombre" class="form-label">Nuevo Nombre</label>
                        <input type="text" class="form-control" id="editNombre" name="nombre" required>
                    </div>
                    
                    <div class="mb-3" id="editEstadoGroup">
                        <label for="editEstado" class="form-label">Estado</label>
                        <select class="form-select" id="editEstado" name="estado" required>
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="editSubmitBtn">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="deleteItemForm" method="POST" action="catalogo_accion.php">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteId">
                <input type="hidden" name="tipo" id="deleteType">

                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Eliminar Elemento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>¿Estás seguro de que deseas eliminar <strong id="deleteElementName"></strong>?</p>
                    <p class="text-danger small">Esto eliminará el elemento y todos sus descendientes (Facultades, Carreras, Materias, etc.).</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger" id="deleteSubmitBtn">Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
const ACCION_URL = 'catalogo_accion.php';
let treeData = []; 
const globalUniversidades = <?= json_encode($universidades) ?>;
const globalFacultades = <?= json_encode($facultades) ?>;
const globalCarreras = <?= json_encode($carreras) ?>;

// =======================================================
// FUNCIONES DE RENDERIZADO DEL ÁRBOL
// =======================================================

function renderTree(nodes, parentElement) {
    let html = '';
    
    const getIcon = (type) => {
        switch (type) {
            case 'universidad': return 'fas fa-university text-primary';
            case 'facultad': return 'fas fa-landmark text-secondary';
            case 'carrera': return 'fas fa-graduation-cap text-info';
            case 'materia': return 'fas fa-book text-success';
            default: return 'fas fa-circle';
        }
    };

    nodes.forEach(node => {
        const iconClass = getIcon(node.type);
        const estadoClass = node.estado === 'activo' || node.estado === 'activa' ? 'success' : 'danger';
        const hasChildren = node.children && node.children.length > 0;
        
        let viewChildrenButton = '';

        // Usa 'hasChildren' de PHP (carreras directas o facultades) para la Universidad
        if (node.type === 'universidad' && node.hasChildren) {
            viewChildrenButton = `<button class="btn btn-sm btn-outline-secondary ms-auto btn-ver-hijos" data-type="${node.type}" data-id="${node.id}">Mostrar hijos</button>`;
        } else if (node.type === 'facultad' && hasChildren) {
            viewChildrenButton = `<button class="btn btn-sm btn-outline-secondary ms-auto btn-ver-hijos" data-type="${node.type}" data-id="${node.id}">Mostrar carreras</button>`;
        } else if (node.type === 'carrera' && hasChildren) {
            viewChildrenButton = `<button class="btn btn-sm btn-outline-secondary ms-auto btn-ver-hijos" data-type="${node.type}" data-id="${node.id}">Mostrar materias</button>`;
        }
        
        // Atributos de datos del padre
        const parentData = `data-id-universidad="${node.id_universidad_padre || ''}" data-id-facultad="${node.id_facultad || ''}" data-id-carrera="${node.id_carrera_padre || ''}"`;

        html += `<li data-id="${node.id}" data-type="${node.type}" data-nombre="${node.nombre}" data-estado="${node.estado}" ${parentData}>
                    <span class="d-flex align-items-center">
                        <i class="${iconClass} me-2"></i>
                        <span class="item-nombre">${node.nombre}</span>
                        <span class="item-estado ms-2 badge bg-${estadoClass}">${node.estado}</span>
                        ${viewChildrenButton}
                        
                        <button class="btn btn-sm btn-outline-warning ms-2 btn-editar" data-bs-toggle="modal" data-bs-target="#editModal">Editar</button>
                        <button class="btn btn-sm btn-outline-danger ms-2 btn-eliminar" data-bs-toggle="modal" data-bs-target="#deleteModal">Eliminar</button>
                    </span>`;
        
        if (hasChildren) {
            html += `<ul class="nested">`;
            html += renderTree(node.children, null);
            html += `</ul>`;
        }
        
        html += `</li>`;
    });

    if (parentElement) {
        parentElement.html(html);
    }
    return html;
}

// Carga el árbol completo desde el servidor
function loadTree() {
    $('#academicTree').html('<li class="text-center text-muted">Cargando catálogo...</li>');
    $.ajax({
        url: ACCION_URL,
        method: 'GET',
        data: { action: 'list_tree' },
        dataType: 'json',
        success: function(response) {
            treeData = response; 
            if (treeData && treeData.length > 0) {
                renderTree(treeData, $('#academicTree'));
            } else {
                $('#academicTree').html('<li class="text-center text-muted">No hay elementos en el catálogo.</li>');
            }
        },
        error: function(jqXHR, textStatus, errorThrown) {
            console.error("Error al cargar el catálogo:", textStatus, errorThrown);
            $('#academicTree').html('<li class="text-center text-danger">Error al cargar el catálogo. Inténtalo de nuevo.</li>');
        }
    });
}


// =======================================================
// MANEJADORES DE EVENTOS
// =======================================================

// 1. Manejo del click en "Mostrar hijos" / "Ocultar hijos"
$(document).on('click', '.btn-ver-hijos', function() {
    const listElement = $(this).closest('li').find('> ul.nested');
    listElement.toggleClass('active');
    $(this).closest('li').toggleClass('caret-down');
    
    const currentText = $(this).text();
    const newText = currentText.startsWith('Mostrar') ? 'Ocultar' + currentText.substring(7) : currentText.replace('Ocultar', 'Mostrar');
    $(this).text(newText);
});


// 2. Lógica para el Modal de EDICIÓN (Cargar datos)
$('#editModal').on('show.bs.modal', function(event) {
    const button = $(event.relatedTarget);
    const li = button.closest('li');
    const id = li.data('id');
    const type = li.data('type');
    const nombre = li.data('nombre'); 
    const estado = li.data('estado');

    // Resetear/ocultar todos los campos de padre
    $('#editParentUniversidadGroup').hide();
    $('#editParentCarreraGroup').hide();
    $('#editParentUniOrFacGroup').hide();
    $('#editPadre').val(''); 

    // 1. Cargar datos generales
    $('#editId').val(id);
    $('#editType').val(type);
    $('#editNombre').val(nombre);
    $('#editEstado').val(estado === 'activa' ? 'activo' : estado);
    $('#editElementName').text(`${type.charAt(0).toUpperCase() + type.slice(1)}: ${nombre}`);

    // 2. Lógica para el campo "Padre"
    switch (type) {
        case 'universidad':
            // No tiene padre.
            break;
            
        case 'facultad':
            $('#editParentUniversidadGroup').show();
            const uniIdFacultad = li.data('id-universidad');
            if (uniIdFacultad) {
                $('#editParentUniversidad').val(uniIdFacultad);
                $('#editPadre').val(uniIdFacultad);
            }
            // Listener para actualizar el hidden Padre al cambiar el select
            $('#editParentUniversidad').off('change').on('change', function() {
                $('#editPadre').val($(this).val());
            });
            break;
            
        case 'carrera':
            $('#editParentUniOrFacGroup').show();
            
            const idFacultad = li.data('id-facultad');
            const idUniversidad = li.data('id-universidad'); 

            // Llenar el select unificado con Universidades y Facultades
            let parentOptions = '<option value="">Seleccionar Padre</option>';
            // Añadir Universidades
            globalUniversidades.forEach(uni => {
                parentOptions += `<option value="${uni.id}" data-type="universidad">Universidad: ${uni.nombre}</option>`;
            });
            // Añadir Facultades
            globalFacultades.forEach(fac => {
                parentOptions += `<option value="${fac.id}" data-type="facultad">Facultad: ${fac.nombre}</option>`;
            });
            $('#editParentUniOrFacId').html(parentOptions);

            // Seleccionar el padre actual y setear el hidden
            if (idFacultad) {
                $('#editParentUniOrFacId').val(idFacultad);
                $('#editPadre').val(idFacultad); 
            } else if (idUniversidad) {
                $('#editParentUniOrFacId').val(idUniversidad);
                $('#editPadre').val(idUniversidad); 
            }
            
            // Listener para actualizar el hidden Padre al cambiar el select unificado
            $('#editParentUniOrFacId').off('change').on('change', function() {
                $('#editPadre').val($(this).val());
            });
            break;

        case 'materia':
            $('#editParentCarreraGroup').show();
            const idCarreraMateria = li.data('id-carrera');
            if (idCarreraMateria) {
                $('#editParentCarrera').val(idCarreraMateria);
                $('#editPadre').val(idCarreraMateria);
            }
             // Listener para actualizar el hidden Padre al cambiar el select
             $('#editParentCarrera').off('change').on('change', function() {
                $('#editPadre').val($(this).val());
            });
            break;
    }
});


// 3. Lógica para el Modal de ELIMINAR (Cargar datos)
$('#deleteModal').on('show.bs.modal', function(event) {
    const button = $(event.relatedTarget);
    const li = button.closest('li');
    const id = li.data('id');
    const type = li.data('type');
    const nombre = li.data('nombre');

    $('#deleteId').val(id);
    $('#deleteType').val(type);
    $('#deleteElementName').text(`${type.charAt(0).toUpperCase() + type.slice(1)}: ${nombre}`);
});


// 4. Lógica para el Modal de AGREGAR (Actualizar campos de padre)
$('#addSelectTipo').on('change', function() {
    const tipo = $(this).val();
    $('#addParentUniversidadGroup').hide();
    $('#addParentFacultadGroup').hide();
    $('#addParentCarreraGroup').hide();

    // Resetear selectores y el campo padre oculto
    $('#addParentUniversidad').val('');
    $('#addParentFacultad').val('');
    $('#addParentCarrera').val('');
    $('#addPadre').val('');
    
    // Lógica para mostrar los campos de padre relevantes
    switch (tipo) {
        case 'facultad':
            $('#addParentUniversidadGroup').show();
            break;
        case 'carrera':
            $('#addParentUniversidadGroup').show(); // Para carreras directas (opcional)
            $('#addParentFacultadGroup').show(); // Para carreras bajo facultad (opcional)
            break;
        case 'materia':
            $('#addParentCarreraGroup').show();
            break;
    }
});

// Listener unificado para actualizar el campo oculto 'padre' al cambiar los select del modal AGREGAR
$(document).on('change', '#addParentUniversidad, #addParentFacultad, #addParentCarrera', function() {
    const tipo = $('#addSelectTipo').val();
    let padreId = '';
    
    if (tipo === 'facultad') {
        padreId = $('#addParentUniversidad').val(); // Solo Universidad
        $('#addPadre').val(padreId);
    } else if (tipo === 'materia') {
        padreId = $('#addParentCarrera').val(); // Solo Carrera
        $('#addPadre').val(padreId);
    }
    // Para 'carrera' se maneja la prioridad en el submit
});


// 5. Manejo del Submit del formulario (AGREGAR / EDITAR / ELIMINAR)
$(document).on('submit', '#addItemForm, #editItemForm, #deleteItemForm', async function(e) {
    e.preventDefault();
    
    const form = $(this);
    const action = form.find('input[name="action"]').val();
    
    // --- LÓGICA DE VALIDACIÓN Y SETEO DE CAMPOS OCULTOS ---
    if (action === 'add') {
        const tipo = $('#addSelectTipo').val();
        const nombre = $('#addNombre').val().trim();
        
        $('#addTipo').val(tipo); // Seteamos el tipo en el hidden

        // Lógica de seteo de padre para CARRERA: Prioridad Facultad sobre Universidad
        if (tipo === 'carrera') {
            const padreFac = $('#addParentFacultad').val();
            const padreUni = $('#addParentUniversidad').val();
            const padre = padreFac || padreUni;
            $('#addPadre').val(padre);
        }

        const padre = $('#addPadre').val();

        if (!tipo || !nombre) {
            alert('Por favor, completa el Tipo y el Nombre.');
            return;
        }
        if (tipo !== 'universidad' && !padre) {
            alert('Debes seleccionar un Padre.');
            return;
        }

    } else if (action === 'edit') {
        const tipo = $('#editType').val();
        const nombre = $('#editNombre').val().trim();
        const padre = $('#editPadre').val();

        if (!nombre) {
             alert('El nombre es requerido.');
             return;
        }
        if (tipo !== 'universidad' && !padre) {
            alert('El Padre es requerido para este tipo de elemento.');
            return;
        }
    } else if (action === 'delete') {
         const id = $('#deleteId').val();
         if (!id) {
             alert('No se ha seleccionado el elemento a eliminar.');
             return;
         }
         if (!confirm('ADVERTENCIA: ¿Estás realmente seguro de eliminar este elemento y TODOS sus hijos? Esta acción es irreversible.')) {
             return;
         }
    }

    try {
        const btnSubmit = form.find('button[type="submit"]');
        btnSubmit.prop('disabled', true).text('Procesando...');
        
        const data = new FormData(form[0]); 
        
        const res  = await fetch(ACCION_URL, { method: 'POST', body: data });

        if (!res.ok) {
            const errorText = await res.text();
            let errorMessage = 'Error desconocido al procesar la solicitud.';
            try {
                const errorJson = JSON.parse(errorText);
                errorMessage = errorJson.error || errorMessage;
            } catch {
                errorMessage = 'Error en el servidor: ' + errorText;
            }
            alert('Error: ' + errorMessage);
        } else {
            alert('Operación realizada con éxito.');
            $('.modal').modal('hide'); 
            loadTree(); 
        }
    } catch (error) {
        console.error("Error en la operación AJAX:", error);
        alert('Error de conexión o proceso.');
    } finally {
        const btnSubmit = form.find('button[type="submit"]');
        btnSubmit.prop('disabled', false).text(action === 'add' ? 'Guardar' : (action === 'edit' ? 'Guardar Cambios' : 'Eliminar'));
    }
});


// Carga inicial del árbol al cargar la página
$(document).ready(function() {
    loadTree();
});
</script>
</body>
</html>