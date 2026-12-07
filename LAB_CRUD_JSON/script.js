// script.js - Captura eventos, arma FormData, llama a registrar.php con fetch y
// procesa la respuesta JSON con SweetAlert2.

const URL_API = 'registrar.php';
const POR_PAGINA = 6;                       // filas por página de la tabla
const COLOR_OK = '#FB542B';                 // naranja Brave para los botones de SweetAlert2
const COLOR_CANCELAR = '#5B2D90';           // morado Brave

const form        = document.getElementById('formProducto');
const tbody       = document.getElementById('tbodyProductos');
const txtBuscar   = document.getElementById('txtBuscar');
const btnGuardar  = document.getElementById('btnGuardar');
const btnCancelar = document.getElementById('btnCancelar');
const alertaForm  = document.getElementById('alertaForm');
const campos      = ['Codigo', 'Producto', 'Precio', 'Cantidad'];
// Las mismas listas blancas que en Modelo/Productos.php
const PATRON_CODIGO   = /^[A-Za-z0-9-]+$/;
const PATRON_PRODUCTO = /^[\p{L}\p{M}\p{N} .-]+$/u;

// Última lista cargada (para editar sin otra petición y para paginar)
let productos = [];
// Texto de la última búsqueda, para recargar la tabla con el mismo filtro
let filtroActual = '';
let pagina = 1;

// Escapa texto antes de meterlo en el HTML de la tabla
function esc(t) {
    const d = document.createElement('div');
    d.textContent = t ?? '';
    return d.innerHTML;
}

// ---------- Estado del formulario: Guardar / Modificar ----------
function modoFormulario(accion) {
    switch (accion) {    //Este seria el switch que usamos en el JS
        case 'Modificar':
            document.getElementById('tituloForm').textContent = 'Editar producto';
            btnGuardar.textContent = 'Actualizar';
            btnCancelar.classList.remove('d-none');
            form.classList.add('editando');
            // Regla de negocio: un producto agotado (0) debe poder modificarse
            form.Cantidad.min = 0;
            break;
        default: // 'Guardar'
            document.getElementById('tituloForm').textContent = 'Nuevo producto';
            btnGuardar.textContent = 'Registrar';
            btnCancelar.classList.add('d-none');
            form.classList.remove('editando');
            // Producto nuevo: debe nacer con existencia real
            form.Cantidad.min = 1;
            form.idp.value = 0;
    }
}

// Acción actual según el id oculto (0 = nuevo)
function accionActual() {
    return Number(form.idp.value) > 0 ? 'Modificar' : 'Guardar';
}

function limpiarFormulario() {
    form.reset();
    quitarErrores();
    modoFormulario('Guardar');
}

// ---------- Validación en el cliente ----------
function quitarErrores() {
    campos.forEach(c => {
        form[c].classList.remove('is-invalid');
        form[c].nextElementSibling.textContent = '';
    });
    alertaForm.classList.add('d-none');
}

// Marca un campo con su mensaje de error
function marcarError(campo, mensaje) {
    const input = form[campo];
    if (!input) return;
    input.classList.add('is-invalid');
    input.nextElementSibling.textContent = mensaje;
}

// Alerta de Bootstrap con el resumen de errores
function mostrarAlerta(texto) {
    alertaForm.textContent = texto;
    alertaForm.classList.remove('d-none');
}

// Devuelve un objeto campo => mensaje (vacío si todo está bien)
function validarCliente() {
    const errores = {};
    const minimo = accionActual() === 'Guardar' ? 1 : 0;

    const codigo = form.Codigo.value.trim();
    if (!codigo)                          errores.Codigo = 'El código es obligatorio.';
    else if (!PATRON_CODIGO.test(codigo)) errores.Codigo = 'El código solo admite letras sin tilde, números y guion.';

    const nombre = form.Producto.value.trim();
    if (!nombre)                            errores.Producto = 'El nombre del producto es obligatorio.';
    else if (!PATRON_PRODUCTO.test(nombre)) errores.Producto = 'El producto solo admite letras, números, espacios, punto y guion.';

    const precio = form.Precio.value.trim();
    if (precio === '' || isNaN(precio) || Number(precio) < 0) {
        errores.Precio = 'Ingresa un precio válido (0 o más).';
    }

    const cant = form.Cantidad.value.trim();
    if (cant === '' || !Number.isInteger(Number(cant)) || Number(cant) < minimo) {
        errores.Cantidad = `La cantidad debe ser un entero de ${minimo} o más.`;
    }
    return errores;
}

// ---------- Comunicación con el servidor ----------
// Envía FormData a registrar.php y devuelve el JSON; lanza Error si la red o el formato fallan
async function enviar(formData) {
    const resp = await fetch(URL_API, { method: 'POST', body: formData });
    let json;
    try {
        json = await resp.json();
    } catch {
        throw new Error('El servidor devolvió una respuesta inválida.');
    }
    // Los errores de validación llegan como JSON con success=false; los demás fallos HTTP se avisan
    if (!resp.ok && !json.message) throw new Error('Error del servidor (' + resp.status + ').');
    return json;
}

function alerta(icono, titulo, texto) { //SweetAlert2 es esto de aqui
    return Swal.fire({ icon: icono, title: titulo, text: texto, confirmButtonColor: COLOR_OK });
}

// Atiende la respuesta según la acción que la originó
function procesarRespuesta(r) {
    switch (r.accion) {
        case 'Guardar':
        case 'Modificar':
            if (r.success) {
                alerta('success', 'Listo', r.message);
                limpiarFormulario();
                ListarProductos(filtroActual, r.data?.id);
            } else {
                Object.entries(r.errors || {}).forEach(([c, m]) => marcarError(c, m));
                mostrarAlerta(r.message);
                alerta('error', 'No se pudo guardar', r.message);
            }
            break;
        case 'Eliminar':
            alerta(r.success ? 'success' : 'error', r.success ? 'Eliminado' : 'Error', r.message);
            if (r.success) ListarProductos(filtroActual);
            break;
        default:
            alerta('error', 'Error', r.message);
    }
}

function errorDeRed(e) {
    alerta('error', 'Sin conexión', e.message || 'No se pudo contactar al servidor.');
}

// ---------- Listar / Buscar ----------
async function ListarProductos(texto = '', resaltarId = null) {
    filtroActual = texto;
    const fd = new FormData();
    fd.append('Accion', 'Buscar');
    fd.append('Texto', texto);
    try {
        const r = await enviar(fd);
        if (!r.success) return errorDeRed(new Error(r.message));
        productos = r.data;
        if (texto === '') document.getElementById('totalProductos').textContent = productos.length;

        // Si se acaba de guardar algo, se salta a la página donde quedó
        const pos = resaltarId ? productos.findIndex(p => Number(p.id) === Number(resaltarId)) : -1;
        pagina = pos >= 0 ? Math.floor(pos / POR_PAGINA) + 1 : 1;
        pintarTabla(resaltarId);
    } catch (e) {
        errorDeRed(e);
    }
}

// Etiqueta de existencias: agotado / pocas / número normal
function celdaCantidad(cant) {
    const n = Number(cant);
    if (n === 0) return '<span class="pildora pildora-agotado">Agotado</span>';
    if (n < 5)   return `<span class="pildora pildora-pocas">Quedan ${n}</span>`;
    return String(n);
}

function pintarTabla(resaltarId = null) {
    const total = productos.length;
    const paginas = Math.max(1, Math.ceil(total / POR_PAGINA));
    pagina = Math.min(Math.max(1, pagina), paginas);

    if (!total) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-secondary">No hay productos para mostrar.</td></tr>';
    } else {
        const inicio = (pagina - 1) * POR_PAGINA;
        tbody.innerHTML = productos.slice(inicio, inicio + POR_PAGINA).map(p => `
            <tr class="${Number(p.id) === Number(resaltarId) ? 'nueva' : ''}">
                <td class="codigo">${esc(p.codigo)}</td>
                <td>${esc(p.producto)}</td>
                <td class="text-end">$${Number(p.precio).toFixed(2)}</td>
                <td class="text-end">${celdaCantidad(p.cantidad)}</td>
                <td class="text-end text-nowrap">
                    <button class="btn btn-outline-brave btn-sm" data-accion="editar" data-id="${p.id}">Editar</button>
                    <button class="btn btn-peligro btn-sm" data-accion="eliminar" data-id="${p.id}">Eliminar</button>
                </td>
            </tr>`).join('');
    }
    pintarPaginacion(total, paginas);
}

function pintarPaginacion(total, paginas) {
    const info = document.getElementById('infoPagina');
    const lista = document.getElementById('paginacion');
    if (!total) {
        info.textContent = '';
        lista.innerHTML = '';
        return;
    }
    const desde = (pagina - 1) * POR_PAGINA + 1;
    info.textContent = `Mostrando ${desde}–${Math.min(pagina * POR_PAGINA, total)} de ${total}`;

    const item = (txt, p, activo = false, off = false) =>
        `<li class="page-item${activo ? ' active' : ''}${off ? ' disabled' : ''}"><a class="page-link" href="#" data-pagina="${p}">${txt}</a></li>`;
    let html = item('«', pagina - 1, false, pagina === 1);
    for (let p = 1; p <= paginas; p++) html += item(p, p, p === pagina);
    html += item('»', pagina + 1, false, pagina === paginas);
    lista.innerHTML = paginas > 1 ? html : '';
}

// ---------- Eventos ----------
form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    quitarErrores();

    const errores = validarCliente();
    if (Object.keys(errores).length) {
        Object.entries(errores).forEach(([c, m]) => marcarError(c, m));
        mostrarAlerta('Revisa los campos marcados en rojo.');
        form[Object.keys(errores)[0]].focus();
        return;
    }

    const fd = new FormData(form);
    fd.append('Accion', accionActual());
    btnGuardar.disabled = true;
    try {
        procesarRespuesta(await enviar(fd));
    } catch (e) {
        errorDeRed(e);
    } finally {
        btnGuardar.disabled = false;
    }
});

btnCancelar.addEventListener('click', limpiarFormulario);

// Delegación de eventos para los botones de cada fila
tbody.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('button[data-accion]');
    if (!btn) return;
    const id = Number(btn.dataset.id);

    switch (btn.dataset.accion) {
        case 'editar': {
            const p = productos.find(x => Number(x.id) === id);
            if (!p) return;
            quitarErrores();
            form.idp.value      = p.id;
            form.Codigo.value   = p.codigo;
            form.Producto.value = p.producto;
            form.Precio.value   = p.precio;
            form.Cantidad.value = p.cantidad;
            modoFormulario('Modificar');
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            form.Codigo.focus();
            break;
        }
        case 'eliminar': {
            const conf = await Swal.fire({
                icon: 'warning', title: '¿Eliminar producto?', text: 'Esta acción no se puede deshacer.',
                showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar',
                confirmButtonColor: COLOR_OK, cancelButtonColor: COLOR_CANCELAR
            });
            if (!conf.isConfirmed) return;
            const fd = new FormData();
            fd.append('Accion', 'Eliminar');
            fd.append('idp', id);
            try { procesarRespuesta(await enviar(fd)); } catch (e) { errorDeRed(e); }
            break;
        }
    }
});

// Paginación
document.getElementById('paginacion').addEventListener('click', (ev) => {
    const a = ev.target.closest('a[data-pagina]');
    if (!a) return;
    ev.preventDefault();
    pagina = Number(a.dataset.pagina);
    pintarTabla();
});

document.getElementById('btnBuscar').addEventListener('click', () => ListarProductos(txtBuscar.value));

// Búsqueda mientras se escribe, con pequeña espera para no saturar al servidor
let temporizador;
txtBuscar.addEventListener('input', () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => ListarProductos(txtBuscar.value), 300);
});

// Carga inicial
modoFormulario('Guardar');
ListarProductos();
