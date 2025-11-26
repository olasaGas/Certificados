<?php
/**
 * Archivo: catalogos.php
 * Propósito: Catálogo académico en forma de árbol (Universidad > Facultad > Carrera > Materia)
 * Acceso: solo administradores.
 * Notas:
 *  - El árbol se usa solo como vista.
 *  - Las operaciones CRUD se hacen con tres botones globales:
 *      Agregar / Editar / Eliminar
 *  - Para Editar y Eliminar se selecciona primero el tipo
 *    y luego la jerarquía (universidad, facultad, carrera, materia).
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/conexion.php';

if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Catálogo Académico</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<style>
/* ========= BASE ========= */
body {
  font-family: "Segoe UI", Arial, sans-serif;
  margin: 0;
  background: #f4f5f8;
  color: #111827;
}
h1, h2, h3 {
  margin: 0;
  font-weight: 600;
}
a {
  text-decoration: none;
  cursor: pointer;
}

/* ========= TOPBAR ========= */
.topbar {
  background: #111827;
  color: #fff;
  padding: 14px 22px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.topbar__actions a {
  background: #1f2937;
  color: #fff;
  border-radius: 6px;
  padding: 8px 12px;
  margin-left: 8px;
  font-size: 14px;
  transition: background .2s;
}
.topbar__actions a:hover {
  background: #374151;
}
.btn--danger {
  background: #b91c1c !important;
}

/* ========= CONTENEDOR ========= */
.container {
  padding: 24px 40px;
}
.title {
  font-size: 20px;
  margin-bottom: 10px;
}

/* ========= TOOLBAR CRUD GLOBAL ========= */
.toolbar {
  display: flex;
  gap: 10px;
  margin-bottom: 14px;
}
.btn-main {
  background: #111827;
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: 8px 16px;
  font-size: 14px;
  cursor: pointer;
  transition: background .2s;
}
.btn-main:hover {
  background: #1f2937;
}
.btn-main--danger {
  background: #b91c1c;
}
.btn-main--danger:hover {
  background: #991b1b;
}

/* ========= ÁRBOL ========= */
.tree {
  background: #fff;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid #e5e7eb;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.tree-empty {
  color: #6b7280;
  font-size: 14px;
}
.node {
  margin: 6px 0;
  padding-left: 20px;
  position: relative;
}
.node::before {
  content: "";
  position: absolute;
  left: 6px;
  top: 14px;
  width: 10px;
  height: 1px;
  background: #d1d5db;
}
.node--universidad > .node__title {
  color: #1e3a8a;
}
.node--facultad > .node__title {
  color: #065f46;
}
.node--carrera > .node__title {
  color: #92400e;
}
.node--materia > .node__title {
  color: #4b5563;
}
.node__title {
  font-weight: 600;
  display: inline-block;
}
.node__actions {
  display: inline-block;
  margin-left: 10px;
}
.node__actions .btn-small {
  font-size: 12px;
  padding: 2px 8px;
  margin-left: 6px;
  border-radius: 4px;
  border: 1px solid #d1d5db;
  background: #f9fafb;
  cursor: pointer;
  transition: all .2s;
}
.node__actions .btn-small:hover {
  background: #1e40af;
  color: white;
  border-color: #1e40af;
}

/* ========= LÍNEAS DE CONEXIÓN ========= */
.branch {
  margin-left: 20px;
  border-left: 1px dashed #cbd5e1;
  padding-left: 20px;
  transition: all 0.25s ease;
  overflow: hidden;
}
.branch.collapsed {
  max-height: 0;
  opacity: 0;
  padding: 0;
  margin-left: 20px;
}

/* ========= MODAL CRUD ========= */
.modal {
  position: fixed;
  inset: 0;
  display: none;
  justify-content: center;
  align-items: center;
  backdrop-filter: blur(5px);
  background: rgba(0, 0, 0, 0.35);
  z-index: 20;
}
.modal.show {
  display: flex;
}
.modal__dialog {
  background: white;
  border-radius: 10px;
  width: 440px;
  max-width: 95%;
  padding: 20px 22px 18px;
  box-shadow: 0 10px 25px rgba(0,0,0,0.25);
  animation: fadeIn .25s ease;
}
@keyframes fadeIn {
  from {opacity: 0; transform: scale(0.9);}
  to {opacity: 1; transform: scale(1);}
}
.modal__dialog h3 {
  margin-top: 0;
  margin-bottom: 14px;
}
.form-row {
  margin-bottom: 10px;
}
.form-row label {
  display: block;
  font-size: 14px;
  margin-bottom: 4px;
}
.form-row select,
.form-row input[type="text"] {
  width: 100%;
  padding: 8px 10px;
  border-radius: 6px;
  border: 1px solid #d1d5db;
  font-size: 14px;
  box-sizing: border-box;
}
.modal__footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 6px;
}
.modal__footer button {
  padding: 7px 14px;
  border-radius: 6px;
  border: none;
  cursor: pointer;
  font-weight: 500;
  font-size: 14px;
}
.btn-cancel { background: #9ca3af; color: white; }
.btn-save { background: #1e40af; color: white; }
.btn-save--danger { background: #b91c1c; }

/* Helpers */
.hidden {
  display: none;
}
</style>
</head>
<body>

<header class="topbar">
  <h1>Catálogo Académico</h1>
  <div class="topbar__actions">
    <a href="home_admin.php">Volver</a>
    <a href="logout.php" class="btn--danger">Cerrar sesión</a>
  </div>
</header>

<div class="container">
  <div class="title">Estructura académica</div>

  <div class="toolbar">
    <button type="button" class="btn-main" id="btnAddGlobal">Agregar</button>
    <button type="button" class="btn-main" id="btnEditGlobal">Editar</button>
    <button type="button" class="btn-main btn-main--danger" id="btnDeleteGlobal">Eliminar</button>
  </div>

  <div class="tree" id="treeContainer">
    <div class="tree-empty">Cargando estructura...</div>
  </div>
</div>

<!-- Modal CRUD global -->
<div class="modal" id="crudModal">
  <div class="modal__dialog">
    <h3 id="modalTitle">Acción</h3>
    <form id="formCrud">
      <!-- Estos campos se envían al backend -->
      <input type="hidden" name="action" id="frmAction">
      <input type="hidden" name="tipo" id="frmTipo">
      <input type="hidden" name="id" id="frmId">
      <input type="hidden" name="padre" id="frmPadre">

      <div class="form-row">
        <label for="selTipo">¿Sobre qué querés operar?</label>
        <select id="selTipo">
          <option value="universidad">Universidad</option>
          <option value="facultad">Facultad</option>
          <option value="carrera">Carrera</option>
          <option value="materia">Materia</option>
        </select>
      </div>

      <div class="form-row" id="rowUni">
        <label for="selUni">Universidad</label>
        <select id="selUni">
          <option value="">Seleccionar universidad</option>
        </select>
      </div>

      <div class="form-row" id="rowFac">
        <label for="selFac">Facultad</label>
        <select id="selFac">
          <option value="">Seleccionar facultad</option>
        </select>
      </div>

      <div class="form-row" id="rowCar">
        <label for="selCar">Carrera</label>
        <select id="selCar">
          <option value="">Seleccionar carrera</option>
        </select>
      </div>

      <div class="form-row" id="rowMat">
        <label for="selMat">Materia</label>
        <select id="selMat">
          <option value="">Seleccionar materia</option>
        </select>
      </div>

      <div class="form-row" id="rowNombre">
        <label for="frmNombre">Nombre</label>
        <input type="text" id="frmNombre" name="nombre">
      </div>

      <div class="modal__footer">
        <button type="button" class="btn-cancel" id="btnCancel">Cancelar</button>
        <button type="submit" class="btn-save" id="btnSubmit">Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
const ACCION_URL   = 'catalogo_accion.php';
const treeContainer = document.getElementById('treeContainer');
const modal         = document.getElementById('crudModal');
const form          = document.getElementById('formCrud');

const btnAddGlobal    = document.getElementById('btnAddGlobal');
const btnEditGlobal   = document.getElementById('btnEditGlobal');
const btnDeleteGlobal = document.getElementById('btnDeleteGlobal');

const modalTitle = document.getElementById('modalTitle');
const btnCancel  = document.getElementById('btnCancel');
const btnSubmit  = document.getElementById('btnSubmit');

const selTipo = document.getElementById('selTipo');
const selUni  = document.getElementById('selUni');
const selFac  = document.getElementById('selFac');
const selCar  = document.getElementById('selCar');
const selMat  = document.getElementById('selMat');

const rowUni     = document.getElementById('rowUni');
const rowFac     = document.getElementById('rowFac');
const rowCar     = document.getElementById('rowCar');
const rowMat     = document.getElementById('rowMat');
const rowNombre  = document.getElementById('rowNombre');

const frmAction = document.getElementById('frmAction');
const frmTipo   = document.getElementById('frmTipo');
const frmId     = document.getElementById('frmId');
const frmPadre  = document.getElementById('frmPadre');
const frmNombre = document.getElementById('frmNombre');

let treeData = [];
let currentMode = 'add'; // add | edit | delete

/* ==================== CARGA ÁRBOL ==================== */
loadTree();

async function loadTree() {
  treeContainer.innerHTML = '<div class="tree-empty">Cargando estructura...</div>';
  try {
    const res = await fetch(`${ACCION_URL}?action=list_tree`);
    if (!res.ok) {
      treeContainer.innerHTML = '<div class="tree-empty">Error cargando datos.</div>';
      return;
    }
    treeData = await res.json();
    renderTree();
  } catch (e) {
    treeContainer.innerHTML = '<div class="tree-empty">Error de conexión.</div>';
  }
}

function renderTree() {
  treeContainer.innerHTML = '';
  if (!treeData.length) {
    treeContainer.innerHTML =
      '<p class="tree-empty">Todavía no hay universidades cargadas. Usá el botón "Agregar" para crear la primera.</p>';
    return;
  }

  const wrapper = document.createElement('div');
  treeData.forEach(uni => {
    wrapper.appendChild(createNode(uni, 'universidad'));
  });
  treeContainer.appendChild(wrapper);
}

function createNode(item, tipo) {
  const node = document.createElement('div');
  node.className = 'node node--' + tipo;

  const title = document.createElement('span');
  title.className = 'node__title';
  title.textContent = item.nombre;
  node.appendChild(title);

  const actions = document.createElement('span');
  actions.className = 'node__actions';

  const children = item.children || [];
  let labelSub = '';
  if (children.length) {
    if (tipo === 'universidad') labelSub = 'facultades';
    else if (tipo === 'facultad') labelSub = 'carreras';
    else if (tipo === 'carrera') labelSub = 'materias';
  }

  let branch = null;
  if (children.length) {
    const btnToggle = document.createElement('button');
    btnToggle.type = 'button';
    btnToggle.className = 'btn-small';
    btnToggle.textContent = 'Mostrar ' + labelSub;
    actions.appendChild(btnToggle);

    branch = document.createElement('div');
    branch.className = 'branch collapsed';

    children.forEach(hijo => {
      branch.appendChild(createNode(hijo, nextTipo(tipo)));
    });

    btnToggle.addEventListener('click', () => {
      const isOpen = !branch.classList.contains('collapsed');
      branch.classList.toggle('collapsed');
      btnToggle.textContent = (isOpen ? 'Mostrar ' : 'Ocultar ') + labelSub;
    });
  }

  node.appendChild(actions);
  if (branch) node.appendChild(branch);

  return node;
}

function nextTipo(tipo) {
  if (tipo === 'universidad') return 'facultad';
  if (tipo === 'facultad') return 'carrera';
  if (tipo === 'carrera') return 'materia';
  return 'materia';
}

/* ==================== MODAL GLOBAL ==================== */

btnAddGlobal.addEventListener('click', () => openModal('add'));
btnEditGlobal.addEventListener('click', () => openModal('edit'));
btnDeleteGlobal.addEventListener('click', () => openModal('delete'));

btnCancel.addEventListener('click', closeModal);
window.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeModal();
});
window.addEventListener('click', e => {
  if (e.target === modal) closeModal();
});

function openModal(mode) {
  currentMode = mode;

  // Título
  if (mode === 'add')      modalTitle.textContent = 'Agregar elemento';
  else if (mode === 'edit') modalTitle.textContent = 'Editar elemento';
  else                      modalTitle.textContent = 'Eliminar elemento';

  // Acción para el backend
  frmAction.value = (mode === 'add') ? 'add' : (mode === 'edit' ? 'update' : 'delete');

  // Reset selects
  selTipo.value = 'universidad';
  frmNombre.value = '';
  frmId.value = '';
  frmPadre.value = '';

  // Rellenar combo de universidades desde treeData
  fillUniversidades();

  // Según el modo ajustamos visibilidad de campos
  updateFieldsVisibility();
  modal.classList.add('show');
}

function closeModal() {
  modal.classList.remove('show');
}

/* ==================== SELECTS JERÁRQUICOS ==================== */

selTipo.addEventListener('change', () => {
  // Cada vez que cambia el tipo, reseteamos la jerarquía
  frmNombre.value = '';
  selUni.value = '';
  selFac.innerHTML = '<option value="">Seleccionar facultad</option>';
  selCar.innerHTML = '<option value="">Seleccionar carrera</option>';
  selMat.innerHTML = '<option value="">Seleccionar materia</option>';
  updateFieldsVisibility();
});

selUni.addEventListener('change', () => {
  fillFacultades();
  if (currentMode === 'edit' && selTipo.value === 'universidad') {
    copySelectedTextToNombre(selUni);
  }
});

selFac.addEventListener('change', () => {
  fillCarreras();
  if (currentMode === 'edit' && selTipo.value === 'facultad') {
    copySelectedTextToNombre(selFac);
  }
});

selCar.addEventListener('change', () => {
  fillMaterias();
  if (currentMode === 'edit' && selTipo.value === 'carrera') {
    copySelectedTextToNombre(selCar);
  }
});

selMat.addEventListener('change', () => {
  if (currentMode === 'edit' && selTipo.value === 'materia') {
    copySelectedTextToNombre(selMat);
  }
});

function copySelectedTextToNombre(selectEl) {
  const opt = selectEl.options[selectEl.selectedIndex];
  frmNombre.value = opt && opt.value ? opt.textContent : '';
}

function fillUniversidades() {
  selUni.innerHTML = '<option value="">Seleccionar universidad</option>';
  treeData.forEach(u => {
    const opt = document.createElement('option');
    opt.value = u.id;
    opt.textContent = u.nombre;
    selUni.appendChild(opt);
  });
}

function fillFacultades() {
  selFac.innerHTML = '<option value="">Seleccionar facultad</option>';
  selCar.innerHTML = '<option value="">Seleccionar carrera</option>';
  selMat.innerHTML = '<option value="">Seleccionar materia</option>';
  const idUni = selUni.value;
  if (!idUni) return;
  const uni = treeData.find(u => String(u.id) === String(idUni));
  if (!uni || !uni.children) return;
  uni.children.forEach(f => {
    const opt = document.createElement('option');
    opt.value = f.id;
    opt.textContent = f.nombre;
    selFac.appendChild(opt);
  });
}

function fillCarreras() {
  selCar.innerHTML = '<option value="">Seleccionar carrera</option>';
  selMat.innerHTML = '<option value="">Seleccionar materia</option>';
  const idUni = selUni.value;
  const idFac = selFac.value;
  if (!idUni || !idFac) return;
  const uni = treeData.find(u => String(u.id) === String(idUni));
  if (!uni || !uni.children) return;
  const fac = uni.children.find(f => String(f.id) === String(idFac));
  if (!fac || !fac.children) return;
  fac.children.forEach(c => {
    const opt = document.createElement('option');
    opt.value = c.id;
    opt.textContent = c.nombre;
    selCar.appendChild(opt);
  });
}

function fillMaterias() {
  selMat.innerHTML = '<option value="">Seleccionar materia</option>';
  const idUni = selUni.value;
  const idFac = selFac.value;
  const idCar = selCar.value;
  if (!idUni || !idFac || !idCar) return;
  const uni = treeData.find(u => String(u.id) === String(idUni));
  if (!uni || !uni.children) return;
  const fac = uni.children.find(f => String(f.id) === String(idFac));
  if (!fac || !fac.children) return;
  const car = fac.children.find(c => String(c.id) === String(idCar));
  if (!car || !car.children) return;
  car.children.forEach(m => {
    const opt = document.createElement('option');
    opt.value = m.id;
    opt.textContent = m.nombre;
    selMat.appendChild(opt);
  });
}

/* ==================== VISIBILIDAD CAMPOS SEGÚN MODO/TIPO ==================== */

function updateFieldsVisibility() {
  const tipo = selTipo.value;

  // Mostrar / ocultar fila de nombre según modo
  if (currentMode === 'delete') {
    rowNombre.classList.add('hidden');
    frmNombre.disabled = true;
    btnSubmit.classList.add('btn-save--danger');
  } else {
    rowNombre.classList.remove('hidden');
    frmNombre.disabled = false;
    btnSubmit.classList.remove('btn-save--danger');
  }

  // Reset de selects cuando se cambia modo/tipo
  if (currentMode === 'add') {
    frmNombre.value = '';
  }

  // Lógica por tipo y modo
  // Primero mostramos todo en false
  rowUni.classList.add('hidden');
  rowFac.classList.add('hidden');
  rowCar.classList.add('hidden');
  rowMat.classList.add('hidden');

  if (tipo === 'universidad') {
    // Universidad
    if (currentMode === 'add') {
      // Solo nombre
    } else if (currentMode === 'edit' || currentMode === 'delete') {
      rowUni.classList.remove('hidden');
    }
  } else if (tipo === 'facultad') {
    // Facultad
    rowUni.classList.remove('hidden');
    if (currentMode === 'add') {
      // universidad + nombre
    } else {
      // universidad + facultad (+ nombre para editar)
      rowFac.classList.remove('hidden');
    }
  } else if (tipo === 'carrera') {
    // Carrera
    rowUni.classList.remove('hidden');
    rowFac.classList.remove('hidden');
    if (currentMode === 'add') {
      // hasta facultad
    } else {
      // universidad + facultad + carrera
      rowCar.classList.remove('hidden');
    }
  } else if (tipo === 'materia') {
    // Materia
    rowUni.classList.remove('hidden');
    rowFac.classList.remove('hidden');
    rowCar.classList.remove('hidden');
    if (currentMode === 'add') {
      // hasta carrera
    } else {
      // universidad + facultad + carrera + materia
      rowMat.classList.remove('hidden');
    }
  }
}

/* ==================== ENVÍO CRUD ==================== */

form.addEventListener('submit', async e => {
  e.preventDefault();

  const tipo = selTipo.value;
  frmTipo.value = tipo;

  let id = '';
  let padre = '';

  // Resolver id y padre según modo y tipo
  if (currentMode === 'add') {
    if (tipo === 'universidad') {
      padre = '';
    } else if (tipo === 'facultad') {
      padre = selUni.value;
    } else if (tipo === 'carrera') {
      padre = selFac.value;
    } else if (tipo === 'materia') {
      padre = selCar.value;
    }

    if ((tipo !== 'universidad') && !padre) {
      alert('Tenés que seleccionar la ubicación donde se va a agregar.');
      return;
    }

    if (!frmNombre.value.trim()) {
      alert('Escribí el nombre.');
      return;
    }

  } else if (currentMode === 'edit') {

    if (tipo === 'universidad') {
      id = selUni.value;
      padre = '';
    } else if (tipo === 'facultad') {
      id = selFac.value;
      padre = selUni.value;
    } else if (tipo === 'carrera') {
      id = selCar.value;
      padre = selFac.value;
    } else if (tipo === 'materia') {
      id = selMat.value;
      padre = selCar.value;
    }

    if (!id) {
      alert('Tenés que seleccionar el elemento a editar.');
      return;
    }
    if (!frmNombre.value.trim()) {
      alert('Escribí el nuevo nombre.');
      return;
    }

  } else if (currentMode === 'delete') {

    if (tipo === 'universidad') {
      id = selUni.value;
    } else if (tipo === 'facultad') {
      id = selFac.value;
    } else if (tipo === 'carrera') {
      id = selCar.value;
    } else if (tipo === 'materia') {
      id = selMat.value;
    }

    if (!id) {
      alert('Tenés que seleccionar qué querés eliminar.');
      return;
    }

    if (!confirm('¿Seguro que querés eliminar este elemento?')) {
      return;
    }
  }

  frmId.value = id;
  frmPadre.value = padre;

  try {
    const data = new FormData(form);
    const res  = await fetch(ACCION_URL, { method: 'POST', body: data });
    if (!res.ok) {
      alert('Error al guardar.');
      return;
    }
    closeModal();
    await loadTree();
  } catch (e) {
    alert('Error al guardar.');
  }
});
</script>
</body>
</html>
