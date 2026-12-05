// Comportamiento común de la interfaz
const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

// Petición fetch que espera JSON { success, message, errors }
async function pedir(url, datos) {
    const opciones = { headers: { Accept: 'application/json', 'X-CSRF-Token': token } };
    if (datos) {
        opciones.method = 'POST';
        opciones.body = datos;
    }
    try {
        const respuesta = await fetch(url, opciones);
        return await respuesta.json();
    } catch {
        return { success: false, message: 'No hubo respuesta del servidor. Revisa tu conexión.' };
    }
}

// Ventana de confirmación propia
function confirmar(mensaje) {
    return new Promise((resolver) => {
        const d = document.createElement('dialog');
        const p = document.createElement('p');
        const barra = document.createElement('p');
        const si = document.createElement('button');
        const no = document.createElement('button');
        p.textContent = mensaje;
        barra.className = 'acciones';
        si.className = 'boton';
        si.textContent = 'Sí, continuar';
        no.className = 'boton boton-claro';
        no.textContent = 'Cancelar';
        barra.append(si, no);
        d.append(p, barra);
        document.body.append(d);
        si.onclick = () => d.close('si');
        no.onclick = () => d.close('no');
        d.onclose = () => { resolver(d.returnValue === 'si'); d.remove(); };
        d.showModal();
    });
}

document.addEventListener('submit', async (ev) => {
    const form = ev.target;
    if (!form.dataset.confirmar) return;
    ev.preventDefault();
    if (await confirmar(form.dataset.confirmar)) form.submit();
});

document.addEventListener('click', (ev) => {
    const ver = ev.target.closest('[data-ver]');
    if (ver) {
        const campo = document.getElementById(ver.dataset.ver);
        campo.type = campo.type === 'password' ? 'text' : 'password';
        ver.textContent = campo.type === 'password' ? 'Ver' : 'Ocultar';
    }
    if (ev.target.closest('[data-cerrar]')) ev.target.closest('.aviso').remove();
    if (ev.target.closest('[data-menu]')) document.getElementById('lateral').classList.toggle('abierto');
    if (ev.target.closest('[data-imprimir]')) window.print();
});

// Medidor de fuerza de contraseña
document.querySelectorAll('[data-fuerza]').forEach((campo) => {
    const medidor = campo.closest('label').querySelector('meter');
    campo.addEventListener('input', () => {
        const v = campo.value;
        medidor.value = [v.length >= 10, /\p{Lu}/u.test(v), /\p{Ll}/u.test(v), /\d/.test(v), /[^\p{L}\d]/u.test(v)].filter(Boolean).length;
    });
});

// ¿Usuario o correo ya en uso? (consulta en vivo)
document.querySelectorAll('input[data-disponible]').forEach((campo) => {
    const nota = document.createElement('small');
    nota.className = 'estado-campo';
    campo.after(nota);
    let espera;
    campo.addEventListener('input', () => {
        clearTimeout(espera);
        nota.textContent = '';
        campo.classList.remove('valido', 'invalido');
        if (campo.value.trim().length < 4) return;
        espera = setTimeout(async () => {
            const r = await pedir(campo.dataset.disponible + '&valor=' + encodeURIComponent(campo.value.trim()));
            if (!r.success) return;
            nota.textContent = r.message;
            nota.className = 'estado-campo ' + (r.disponible ? 'libre' : 'usado');
            campo.classList.add(r.disponible ? 'valido' : 'invalido');
        }, 350);
    });
});

// Comprobación de integridad de la bitácora
document.querySelector('[data-comprobar]')?.addEventListener('click', async (ev) => {
    const boton = ev.currentTarget;
    const caja = document.getElementById('integridad');
    boton.disabled = true;
    const r = await pedir(boton.dataset.comprobar, new FormData());
    caja.hidden = false;
    caja.className = 'aviso ' + (r.success && r.integra ? 'aviso-exito' : 'aviso-error');
    caja.textContent = r.message;
    boton.disabled = false;
});
