// js/codigo.js - Campo del código de 6 dígitos: solo números y envío automático al completarlo.
const campoCodigo = document.getElementById('codigo');
if (campoCodigo) {
    campoCodigo.addEventListener('input', () => {
        campoCodigo.value = campoCodigo.value.replace(/\D/g, '').slice(0, 6);
        if (campoCodigo.value.length === 6) {
            campoCodigo.form.requestSubmit();
        }
    });
}
