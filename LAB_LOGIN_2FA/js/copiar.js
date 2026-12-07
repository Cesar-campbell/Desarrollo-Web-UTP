// js/copiar.js - Botón "Copiar hash": copia el texto del elemento indicado en data-copiar.
document.querySelectorAll('[data-copiar]').forEach(boton => {
    boton.addEventListener('click', async () => {
        const texto = document.getElementById(boton.dataset.copiar).textContent;
        const original = boton.textContent;
        try {
            await navigator.clipboard.writeText(texto);
            boton.textContent = '¡Copiado!';
        } catch {
            boton.textContent = 'No se pudo copiar';
        }
        setTimeout(() => { boton.textContent = original; }, 1500);
    });
});
