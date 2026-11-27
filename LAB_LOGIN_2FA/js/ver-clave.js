// js/ver-clave.js - Botón "Ver / Ocultar" de los campos de contraseña.
document.querySelectorAll('[data-ver]').forEach(boton => {
    boton.addEventListener('click', () => {
        const campo = document.getElementById(boton.dataset.ver);
        const mostrar = campo.type === 'password';
        campo.type = mostrar ? 'text' : 'password';
        boton.textContent = mostrar ? 'Ocultar' : 'Ver';
        boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
});
