// js/qr.js - Dibuja el código QR en el navegador a partir de la dirección otpauth://
// (el secreto nunca sale del servidor hacia sitios externos).
const contenedor = document.getElementById('qr');
if (contenedor && typeof qrcode === 'function') {
    const qr = qrcode(0, 'M');
    qr.addData(contenedor.dataset.uri);
    qr.make();
    contenedor.innerHTML = qr.createSvgTag({ cellSize: 1, margin: 2, scalable: true });
}
