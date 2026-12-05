// Editor de líneas del asiento: agrega, quita y muestra si cuadra (el servidor vuelve a comprobarlo)
const cuerpo = document.getElementById('lineas');
const plantilla = document.getElementById('plantillaLinea');
let siguiente = cuerpo.rows.length;

const centavos = (texto) => Math.round((parseFloat(String(texto).replace(/,/g, '')) || 0) * 100);
const formato = (c) => (c / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function sumar() {
    let debe = 0, haber = 0;
    cuerpo.querySelectorAll('[data-debe]').forEach((i) => { debe += centavos(i.value); });
    cuerpo.querySelectorAll('[data-haber]').forEach((i) => { haber += centavos(i.value); });
    document.getElementById('totalDebe').textContent = formato(debe);
    document.getElementById('totalHaber').textContent = formato(haber);
    const marca = document.getElementById('cuadre');
    const cuadra = debe > 0 && debe === haber;
    marca.textContent = cuadra ? '✔ El asiento cuadra' : 'Diferencia: ' + formato(Math.abs(debe - haber));
    marca.className = 'chip ' + (cuadra ? 'chip-bien' : 'chip-mal');
}

document.getElementById('agregar').addEventListener('click', () => {
    const html = plantilla.innerHTML.replaceAll('__i__', siguiente++);
    cuerpo.insertAdjacentHTML('beforeend', html);
    cuerpo.lastElementChild.querySelector('select').focus();
});

cuerpo.addEventListener('click', (ev) => {
    if (ev.target.closest('[data-quitar]') && cuerpo.rows.length > 2) {
        ev.target.closest('tr').remove();
        sumar();
    }
});

// Al escribir en Debe se limpia Haber de la misma línea, y al revés
cuerpo.addEventListener('input', (ev) => {
    const fila = ev.target.closest('tr');
    if (ev.target.matches('[data-debe]') && ev.target.value) fila.querySelector('[data-haber]').value = '';
    if (ev.target.matches('[data-haber]') && ev.target.value) fila.querySelector('[data-debe]').value = '';
    sumar();
});

sumar();
