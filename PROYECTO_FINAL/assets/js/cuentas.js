// Catálogo de cuentas: CRUD con fetch y respuestas JSON
const caja = document.getElementById('catalogo');
const filas = document.getElementById('filas');
const filtros = document.getElementById('filtros');
const ficha = document.getElementById('ficha');
const form = document.getElementById('formCuenta');
let pagina = 1;
let cuentas = [];

// Crea un elemento con texto (sin innerHTML: los datos nunca se interpretan como HTML)
function crear(etiqueta, texto = '', clase = '') {
    const el = document.createElement(etiqueta);
    el.textContent = texto;
    if (clase) el.className = clase;
    return el;
}

function celda(texto, detalle = '') {
    const td = crear('td', texto);
    if (detalle) td.append(crear('small', detalle));
    return td;
}

function avisar(ok, texto) {
    const m = document.getElementById('mensaje');
    m.hidden = false;
    m.className = 'aviso ' + (ok ? 'aviso-exito' : 'aviso-error');
    m.textContent = texto;
}

function boton(texto, accion, id) {
    const b = crear('button', texto, 'boton boton-claro');
    b.type = 'button';
    b.dataset.accion = accion;
    b.dataset.id = id;
    return b;
}

async function cargar() {
    const q = new URLSearchParams({ q: filtros.q.value, clase: filtros.clase.value, pagina });
    const r = await pedir(caja.dataset.lista + '&' + q);
    filas.replaceChildren();
    if (!r.success) return avisar(false, r.message);
    cuentas = r.filas;
    pagina = r.pagina;
    for (const c of cuentas) {
        const tr = crear('tr', '', c.activa ? '' : 'inactivo');
        const codigo = crear('td');
        codigo.append(crear('b', c.codigo));
        const nombre = celda(c.nombre, (c.movimiento ? 'De movimiento' : 'De grupo') + (c.activa ? '' : ' · inactiva'));
        nombre.style.paddingLeft = (0.7 + (c.codigo.split('.').length - 1) * 1.1) + 'rem';
        const acciones = crear('td', '', 'der');
        if (caja.dataset.puedeEditar === '1') acciones.append(boton('Editar', 'editar', c.id), ' ');
        if (caja.dataset.puedeEliminar === '1' && c.eliminable) acciones.append(boton('Eliminar', 'eliminar', c.id));
        tr.append(codigo, nombre, celda(c.claseNombre), celda(c.naturaleza), celda(c.creador, c.creada),
            c.editor ? celda(c.editor, c.editada) : celda('—'), acciones);
        filas.append(tr);
    }
    if (!cuentas.length) {
        const tr = crear('tr');
        const td = crear('td', 'No hay cuentas con esos filtros.', 'vacio');
        td.colSpan = 7;
        tr.append(td);
        filas.append(tr);
    }
    document.getElementById('resumen').textContent = `${r.total} cuentas · página ${r.pagina} de ${r.paginas}`;
    document.getElementById('anterior').disabled = r.pagina <= 1;
    document.getElementById('siguiente').disabled = r.pagina >= r.paginas;
}

function limpiarErrores() {
    form.querySelectorAll('[data-error]').forEach((s) => { s.textContent = ''; });
}

function abrir(cuenta) {
    form.reset();
    limpiarErrores();
    form.codigo.classList.remove('valido', 'invalido');
    form.elements.id.value = cuenta?.id ?? '';
    document.getElementById('fichaTitulo').textContent = cuenta ? 'Editar cuenta ' + cuenta.codigo : 'Nueva cuenta';
    if (cuenta) {
        form.codigo.value = cuenta.codigo;
        form.nombre.value = cuenta.nombre;
        form.naturaleza.value = cuenta.naturaleza;
        form.acepta_movimientos.checked = cuenta.movimiento;
        form.activa.checked = cuenta.activa;
    }
    ficha.showModal();
}

document.getElementById('nueva')?.addEventListener('click', () => abrir(null));
form.querySelector('[data-cancelar]').addEventListener('click', () => ficha.close());

// Naturaleza sugerida según la clase y aviso de código repetido
let espera;
form.codigo.addEventListener('input', () => {
    if (!form.elements.id.value) form.naturaleza.value = ['1', '5', '6'].includes(form.codigo.value[0]) ? 'deudora' : 'acreedora';
    clearTimeout(espera);
    espera = setTimeout(async () => {
        if (!form.codigo.value) return;
        const r = await pedir(`${caja.dataset.disponible}&id=${form.elements.id.value || 0}&valor=${encodeURIComponent(form.codigo.value)}`);
        form.querySelector('[data-error="codigo"]').textContent = r.success && !r.disponible ? r.message : '';
        form.codigo.classList.toggle('invalido', r.success && !r.disponible);
        form.codigo.classList.toggle('valido', r.success && r.disponible);
    }, 350);
});

form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarErrores();
    const datos = new FormData(form);
    const id = datos.get('id');
    const r = await pedir(id ? caja.dataset.editar : caja.dataset.crear, datos);
    if (r.success) {
        ficha.close();
        avisar(true, r.message);
        return cargar();
    }
    const errores = Object.entries(r.errors ?? {});
    errores.forEach(([campo, texto]) => {
        const s = form.querySelector(`[data-error="${campo}"]`);
        if (s) s.textContent = texto;
    });
    if (!errores.length) form.querySelector('[data-error="nombre"]').textContent = r.message;
});

filas.addEventListener('click', async (ev) => {
    const b = ev.target.closest('[data-accion]');
    if (!b) return;
    const cuenta = cuentas.find((c) => c.id === Number(b.dataset.id));
    if (b.dataset.accion === 'editar') return abrir(cuenta);
    if (!await confirmar(`¿Eliminar la cuenta ${cuenta.codigo} · ${cuenta.nombre}?`)) return;
    const datos = new FormData();
    datos.append('id', cuenta.id);
    const r = await pedir(caja.dataset.eliminar, datos);
    avisar(r.success, r.message);
    cargar();
});

let buscando;
filtros.addEventListener('input', () => {
    clearTimeout(buscando);
    buscando = setTimeout(() => { pagina = 1; cargar(); }, 250);
});
filtros.addEventListener('submit', (ev) => ev.preventDefault());
document.getElementById('anterior').addEventListener('click', () => { pagina--; cargar(); });
document.getElementById('siguiente').addEventListener('click', () => { pagina++; cargar(); });

cargar();
