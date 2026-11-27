// script.js - Captura eventos, arma FormData, llama a registrar.php con fetch y
// procesa la respuesta JSON con SweetAlert2.

const URL_API = 'registrar.php';

const form        = document.getElementById('formProducto');
const tbody       = document.getElementById('tbodyProductos');
const txtBuscar   = document.getElementById('txtBuscar');
const btnGuardar  = document.getElementById('btnGuardar');
const btnCancelar = document.getElementById('btnCancelar');
const campos      = ['Codigo', 'Producto', 'Precio', 'Cantidad'];

// Última lista cargada (para llenar el formulario al editar sin otra petición)
let productos = [];
// Texto de la última búsqueda, para recargar la tabla con el mismo filtro
let filtroActual = '';

// Escapa texto antes de meterlo en el HTML de la tabla
function esc(t) {
    const d = document.createElement('div');
    d.textContent = t ?? '';
    return d.innerHTML;
}

// ---------- Estado del formulario: Guardar / Modificar ----------
function modoFormulario(accion) {
    switch (accion) {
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
            form.id.value = 0;
    }
}

// Acción actual según el id oculto (0 = nuevo)
function accionActual() {
    return Number(form.id.value) > 0 ? 'Modificar' : 'Guardar';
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
}

// Marca un campo con su mensaje de error
function marcarError(campo, mensaje) {
    const input = form[campo];
    if (!input) return;
    input.classList.add('is-invalid');
    input.nextElementSibling.textContent = mensaje;
}

// Devuelve un objeto campo => mensaje (vacío si todo está bien)
function validarCliente() {
    const errores = {};
    const minimo = accionActual() === 'Guardar' ? 1 : 0;

    if (!form.Codigo.value.trim())   errores.Codigo   = 'El código es obligatorio.';
    if (!form.Producto.value.trim()) errores.Producto = 'El nombre del producto es obligatorio.';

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

// Atiende la respuesta según la acción que la originó
function procesarRespuesta(r) {
    switch (r.accion) {
        case 'Guardar':
        case 'Modificar':
            if (r.success) {
                Swal.fire({ icon: 'success', title: 'Listo', text: r.message, confirmButtonColor: '#d9480f' });
                limpiarFormulario();
                ListarProductos(filtroActual, r.data?.id);
            } else {
                Object.entries(r.errors || {}).forEach(([c, m]) => marcarError(c, m));
                Swal.fire({ icon: 'error', title: 'No se pudo guardar', text: r.message, confirmButtonColor: '#d9480f' });
            }
            break;
        case 'Eliminar':
            if (r.success) {
                Swal.fire({ icon: 'success', title: 'Eliminado', text: r.message, confirmButtonColor: '#d9480f' });
                ListarProductos(filtroActual);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: r.message, confirmButtonColor: '#d9480f' });
            }
            break;
        default:
            Swal.fire({ icon: 'error', title: 'Error', text: r.message, confirmButtonColor: '#d9480f' });
    }
}

function errorDeRed(e) {
    Swal.fire({ icon: 'error', title: 'Sin conexión', text: e.message || 'No se pudo contactar al servidor.', confirmButtonColor: '#d9480f' });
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
        pintarTabla(resaltarId);
    } catch (e) {
        errorDeRed(e);
    }
}

function pintarTabla(resaltarId) {
    if (!productos.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-secondary">No hay productos para mostrar.</td></tr>';
        return;
    }
    tbody.innerHTML = productos.map(p => `
        <tr class="${Number(p.id) === Number(resaltarId) ? 'nueva' : ''}">
            <td class="fw-bold">${esc(p.codigo)}</td>
            <td>${esc(p.producto)}</td>
            <td class="text-end">$${Number(p.precio).toFixed(2)}</td>
            <td class="text-end">${Number(p.cantidad) === 0 ? '<span class="agotado">Agotado</span>' : esc(p.cantidad)}</td>
            <td class="text-end text-nowrap">
                <button class="btn btn-claro btn-sm" data-accion="editar" data-id="${p.id}">Editar</button>
                <button class="btn btn-claro btn-sm" data-accion="eliminar" data-id="${p.id}">Eliminar</button>
            </td>
        </tr>`).join('');
}

// ---------- Eventos ----------
form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    quitarErrores();

    const errores = validarCliente();
    if (Object.keys(errores).length) {
        Object.entries(errores).forEach(([c, m]) => marcarError(c, m));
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
            form.id.value       = p.id;
            form.Codigo.value   = p.codigo;
            form.Producto.value = p.producto;
            form.Precio.value   = p.precio;
            form.Cantidad.value = p.cantidad;
            modoFormulario('Modificar');
            form.Codigo.focus();
            break;
        }
        case 'eliminar': {
            const conf = await Swal.fire({
                icon: 'warning', title: '¿Eliminar producto?', text: 'Esta acción no se puede deshacer.',
                showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar',
                confirmButtonColor: '#d9480f'
            });
            if (!conf.isConfirmed) return;
            const fd = new FormData();
            fd.append('Accion', 'Eliminar');
            fd.append('id', id);
            try { procesarRespuesta(await enviar(fd)); } catch (e) { errorDeRed(e); }
            break;
        }
    }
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
