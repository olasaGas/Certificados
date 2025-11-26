/* Dashboard horizontal para catálogo académico */
let tree = [];           // árbol completo
let current = {          // selección activa por nivel
  uni: null,             // id_universidad
  fac: null,             // id_facultad
  car: null              // id_carrera
};

const colUniversidades = document.getElementById('colUniversidades');
const colFacultades    = document.getElementById('colFacultades');
const colCarreras      = document.getElementById('colCarreras');
const colMaterias      = document.getElementById('colMaterias');

const btnAddUni = document.getElementById('btnAddUni');
const btnAddFac = document.getElementById('btnAddFac');
const btnAddCar = document.getElementById('btnAddCar');
const btnAddMat = document.getElementById('btnAddMat');

const tip = document.getElementById('hoverTip');

// -------- helpers UI ----------
function clearCol(el, placeholder){
  el.innerHTML = `<div class="empty">${placeholder}</div>`;
}
function mkNode({name, type}){
  const div = document.createElement('div');
  div.className = `node node--${type}`;
  div.innerHTML = `
    <div class="node__label">${name}</div>
    <div class="node__actions">
      <a class="link" data-act="show">Mostrar ${nextLabel(type)}</a>
      <a class="link" data-act="edit">Editar</a>
      <a class="link link--danger" data-act="del">Eliminar</a>
    </div>`;
  return div;
}
function nextLabel(type){
  if(type==='uni') return 'facultades';
  if(type==='fac') return 'carreras';
  if(type==='car') return 'materias';
  return '…';
}
function showTip(text, x, y){
  tip.textContent = text;
  tip.style.left = `${x}px`;
  tip.style.top  = `${y}px`;
  tip.hidden = false;
}
function hideTip(){ tip.hidden = true; }

// -------- fetch tree ----------
async function loadTree(){
  const res = await fetch(`${ACCION_URL}?action=list_tree`);
  if(!res.ok){ colUniversidades.innerHTML = '<div class="empty">Error cargando datos.</div>'; return; }
  tree = await res.json();
  renderUniversidades();
}

function renderUniversidades(){
  colUniversidades.innerHTML = '';
  tree.forEach(u=>{
    const node = mkNode({name:u.nombre, type:'uni'});
    node.addEventListener('mouseover', e=> showTip('Mostrar facultades', e.pageX, e.pageY));
    node.addEventListener('mouseout', hideTip);
    node.querySelector('[data-act="show"]').onclick = ()=> selectUniversidad(u);
    node.querySelector('[data-act="edit"]').onclick = ()=> openModal('universidad', 'update', u.id, u.nombre);
    node.querySelector('[data-act="del"]').onclick  = ()=> removeItem('universidad', u.id, ()=> loadTree());
    colUniversidades.appendChild(node);
  });
  // reset columnas siguientes
  clearCol(colFacultades, 'Elegí una universidad para ver sus facultades.');
  clearCol(colCarreras,   'Elegí una facultad para ver sus carreras.');
  clearCol(colMaterias,   'Elegí una carrera para ver sus materias.');
  current.uni = current.fac = current.car = null;
  btnAddFac.disabled = btnAddCar.disabled = btnAddMat.disabled = true;
}

function selectUniversidad(u){
  current.uni = u.id;
  btnAddFac.disabled = false;
  renderFacultades(u.children || []);
}

function renderFacultades(list){
  colFacultades.innerHTML = '';
  if(!list.length){ clearCol(colFacultades, 'Esta universidad no tiene facultades.'); }
  list.forEach(f=>{
    const node = mkNode({name:f.nombre, type:'fac'});
    node.addEventListener('mouseover', e=> showTip('Mostrar carreras', e.pageX, e.pageY));
    node.addEventListener('mouseout', hideTip);
    node.querySelector('[data-act="show"]').onclick = ()=> selectFacultad(f);
    node.querySelector('[data-act="edit"]').onclick = ()=> openModal('facultad', 'update', f.id, f.nombre, f.id_universidad);
    node.querySelector('[data-act="del"]').onclick  = ()=> removeItem('facultad', f.id, ()=> loadTree());
    colFacultades.appendChild(node);
  });
  clearCol(colCarreras, 'Elegí una facultad para ver sus carreras.');
  clearCol(colMaterias, 'Elegí una carrera para ver sus materias.');
  current.fac = current.car = null;
  btnAddCar.disabled = btnAddMat.disabled = true;
}

function selectFacultad(f){
  current.fac = f.id;
  btnAddCar.disabled = false;
  renderCarreras(f.children || []);
}

function renderCarreras(list){
  colCarreras.innerHTML = '';
  if(!list.length){ clearCol(colCarreras, 'Esta facultad no tiene carreras.'); }
  list.forEach(c=>{
    const node = mkNode({name:c.nombre, type:'car'});
    node.addEventListener('mouseover', e=> showTip('Mostrar materias', e.pageX, e.pageY));
    node.addEventListener('mouseout', hideTip);
    node.querySelector('[data-act="show"]').onclick = ()=> selectCarrera(c);
    node.querySelector('[data-act="edit"]').onclick = ()=> openModal('carrera', 'update', c.id, c.nombre, c.id_facultad);
    node.querySelector('[data-act="del"]').onclick  = ()=> removeItem('carrera', c.id, ()=> loadTree());
    colCarreras.appendChild(node);
  });
  clearCol(colMaterias, 'Elegí una carrera para ver sus materias.');
  current.car = null;
  btnAddMat.disabled = true;
}

function selectCarrera(c){
  current.car = c.id;
  btnAddMat.disabled = false;
  renderMaterias(c.children || []);
}

function renderMaterias(list){
  colMaterias.innerHTML = '';
  if(!list.length){ clearCol(colMaterias, 'Esta carrera no tiene materias.'); }
  list.forEach(m=>{
    const node = mkNode({name:m.nombre, type:'mat'});
    node.querySelector('[data-act="show"]').remove(); // no hay más nivel
    node.querySelector('[data-act="edit"]').onclick = ()=> openModal('materia', 'update', m.id, m.nombre, m.id_carrera);
    node.querySelector('[data-act="del"]').onclick  = ()=> removeItem('materia', m.id, ()=> loadTree());
    colMaterias.appendChild(node);
  });
}

// -------- botones agregar ----------
btnAddUni.onclick = ()=> openModal('universidad', 'add');
btnAddFac.onclick = ()=> {
  if(!current.uni) return;
  openModal('facultad', 'add', null, '', current.uni);
};
btnAddCar.onclick = ()=> {
  if(!current.fac) return;
  openModal('carrera', 'add', null, '', current.fac);
};
btnAddMat.onclick = ()=> {
  if(!current.car) return;
  openModal('materia', 'add', null, '', current.car);
};

// -------- modal ----------
const modal     = document.getElementById('crudModal');
const frm       = document.getElementById('formCrud');
const frmAction = document.getElementById('frmAction');
const frmTipo   = document.getElementById('frmTipo');
const frmId     = document.getElementById('frmId');
const frmNombre = document.getElementById('frmNombre');
const frmPadre  = document.getElementById('frmPadre');
const closeBtn  = document.getElementById('closeModal');
const cancelBtn = document.getElementById('btnCancel');
const titleEl   = document.getElementById('modalTitle');

function openModal(tipo, action='add', id=null, nombre='', padre=null){
  titleEl.textContent = (action==='add' ? 'Agregar ' : 'Editar ') + tipo;
  frmAction.value = action;
  frmTipo.value   = tipo;
  frmId.value     = id || '';
  frmNombre.value = nombre || '';
  frmPadre.value  = padre || '';
  modal.hidden = false;
  frmNombre.focus();
}
function closeModal(){ modal.hidden = true; }
closeBtn.onclick = closeModal;
cancelBtn.onclick = closeModal;
window.addEventListener('keydown', e=>{ if(e.key==='Escape') closeModal(); });

// submit
frm.addEventListener('submit', async e=>{
  e.preventDefault();
  const fd = new FormData(frm);
  const res = await fetch(ACCION_URL, { method:'POST', body: fd });
  if(!res.ok){ alert('Error al guardar.'); return; }
  closeModal();
  await loadTree();
});

// delete
async function removeItem(tipo, id, onOk){
  if(!confirm('¿Eliminar este registro?')) return;
  const url = `${ACCION_URL}?action=delete&tipo=${encodeURIComponent(tipo)}&id=${encodeURIComponent(id)}`;
  const res = await fetch(url);
  if(!res.ok){ alert('No se pudo eliminar.'); return; }
  onOk && onOk();
}

// hover tip smart follow
document.addEventListener('mousemove', e=>{
  if(!tip.hidden){
    tip.style.left = `${e.pageX}px`;
    tip.style.top  = `${e.pageY}px`;
  }
});

loadTree();
