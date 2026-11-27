// js/registro.js - Validación del formulario de registro en el navegador:
// campos requeridos, correo válido, contraseñas iguales y usuario/correo sin duplicar (fetch).

const form = document.getElementById('formRegistro');
const token = document.querySelector('meta[name="csrf-token"]').content;
const reglas = {};            // campo => función que devuelve '' (bien) o el mensaje de error
const duplicado = {};         // campo => true si el servidor dijo que ya existe
const temporizadores = {};

const el = nombre => form.elements[nombre];
const caja = nombre => form.querySelector(`[data-campo="${nombre}"]`);

// Pinta el estado (ok / mal) y el mensaje de un campo
function mostrar(nombre, mensaje, bien = false) {
    const c = caja(nombre);
    c.classList.toggle('mal', mensaje !== '');
    c.classList.toggle('ok', mensaje === '' && bien);
    c.querySelector('.msg').textContent = mensaje;
}

reglas.nombre = () => {
    const v = el('nombre').value.trim();
    return v.length < 2 ? 'Escribe tu nombre.' : '';
};
reglas.apellido = () => {
    const v = el('apellido').value.trim();
    return v.length < 2 ? 'Escribe tu apellido.' : '';
};
reglas.sexo = () => (form.querySelector('[name="sexo"]:checked') ? '' : 'Elige una opción.');
reglas.usuario = () => {
    const v = el('usuario').value;
    if (v === '') return 'Elige un nombre de usuario.';
    if (!/^[a-z0-9_]+$/.test(v)) return 'Solo minúsculas, números y guion bajo.';
    if (v.length < 4) return 'Mínimo 4 caracteres.';
    return duplicado.usuario ? 'Ese usuario ya está en uso.' : '';
};
reglas.correo = () => {
    const v = el('correo').value.trim();
    if (v === '') return 'Escribe tu correo.';
    if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(v)) return 'El correo no es válido.';
    return duplicado.correo ? 'Ese correo ya está registrado.' : '';
};
reglas.clave = () => {
    const v = el('clave').value;
    if (v === '') return 'Escribe una contraseña.';
    if (v.length < 8) return 'Mínimo 8 caracteres.';
    if (!/[a-z]/.test(v) || !/[A-Z]/.test(v) || !/\d/.test(v)) return 'Usa mayúsculas, minúsculas y números.';
    return '';
};
reglas.clave2 = () => (el('clave2').value !== '' && el('clave2').value === el('clave').value ? '' : 'Las contraseñas no coinciden.');

function validar(nombre) {
    const mensaje = reglas[nombre]();
    mostrar(nombre, mensaje, true);
    return mensaje === '';
}

// Pregunta al servidor si el usuario o correo ya existe (cuenta de solo lectura en MySQL)
async function consultarDuplicado(campo) {
    if (reglas[campo]() !== '' && !duplicado[campo]) return;   // primero debe tener buen formato
    const datos = new FormData();
    datos.append('campo', campo);
    datos.append('valor', el(campo).value);
    datos.append('csrf_token', token);
    const valorEnviado = el(campo).value;
    try {
        const resp = await fetch('verificar.php', { method: 'POST', body: datos });
        const json = await resp.json();
        if (el(campo).value !== valorEnviado) return;           // el usuario siguió escribiendo
        duplicado[campo] = json.success && json.disponible === false;
        validar(campo);
    } catch {
        // Si falla la consulta no se bloquea: el servidor vuelve a comprobar al enviar
    }
}

// Medidor de fuerza de la contraseña (0 a 4)
function medirFuerza() {
    const v = el('clave').value;
    let puntos = 0;
    if (v.length >= 8) puntos++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) puntos++;
    if (/\d/.test(v)) puntos++;
    if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) puntos++;
    document.getElementById('fuerza').dataset.nivel = v ? puntos : 0;
}

// Eventos de cada campo: al salir (blur) y mientras se corrige
['nombre', 'apellido', 'usuario', 'correo', 'clave', 'clave2'].forEach(nombre => {
    el(nombre).addEventListener('blur', () => validar(nombre));
    el(nombre).addEventListener('input', () => {
        if (nombre === 'usuario') el(nombre).value = el(nombre).value.toLowerCase();
        if (caja(nombre).classList.contains('mal')) validar(nombre);
        if (nombre === 'clave') { medirFuerza(); if (el('clave2').value) validar('clave2'); }
        if (nombre === 'usuario' || nombre === 'correo') {
            duplicado[nombre] = false;
            clearTimeout(temporizadores[nombre]);
            temporizadores[nombre] = setTimeout(() => consultarDuplicado(nombre), 450);
        }
    });
});
form.querySelectorAll('[name="sexo"]').forEach(r => r.addEventListener('change', () => validar('sexo')));

form.addEventListener('submit', evento => {
    const orden = ['nombre', 'apellido', 'sexo', 'usuario', 'correo', 'clave', 'clave2'];
    const fallos = orden.filter(n => !validar(n));
    if (fallos.length) {
        evento.preventDefault();
        const primero = caja(fallos[0]).querySelector('input');
        primero.focus();
    }
});

// Errores que ya trajo el servidor (por ejemplo, duplicado detectado al enviar)
form.querySelectorAll('.campo').forEach(c => {
    if (c.querySelector('.msg').textContent.trim() !== '') c.classList.add('mal');
});
