# Guion del video (para narrarlo con voz propia)

El video [video/Video_Balanza.mp4](video/Video_Balanza.mp4) dura 4:36 y ya trae subtítulos. Si quieren grabar voz encima, o repetir la demostración en vivo, sigan este orden. Está repartido en tres voces según la división del grupo. Los tiempos son aproximados: revisen el video mientras ensayan.

## Persona A — Base y seguridad (inicio, ~1:30)

1. **Portada y construcción.** «Balanza es un sistema financiero en PHP con arquitectura MVC y MariaDB. La conexión se hace con una clase PDO y la seguridad usa un contrato, una interfaz, que comparten el hash de contraseñas y la firma digital.»
2. **Página pública.** «Explica por qué importa registrar las transacciones, sus bondades y su valor estratégico.»
3. **Login y panel.** «Las contraseñas se guardan con Argon2id; hay token anti-CSRF y bloqueo por intentos.»
4. **Usuarios.** «Altas, actualizaciones y consultas. Se sanitiza y valida. Con actividad no se eliminan, se desactivan.»
5. **Roles.** «Cada rol tiene su alcance. Firmar es exclusivo del Gerente Financiero.»

## Persona B — Contabilidad (~1:15)

6. **Catálogo de cuentas.** «Clases 1 a 7. Se guarda quién creó cada cuenta y cuándo. Funciona con fetch y JSON.»
7. **Diario General.** «Partida doble: Debe igual a Haber. Queda quién registró. No se elimina: se anula.»
8. **Estado de Resultados.** «Clases 4, 5, 6 y 7: utilidad del período.»
9. **Balance General.** «Clases 1, 2 y 3. Activo igual a Pasivo más Patrimonio; el resultado acumulado se muestra dentro del patrimonio.»

## Persona C — Auditoría y firmas (~1:50)

10. **Solicitud.** «El Operador marca el período como listo; el sistema genera un resumen en JSON y lo bloquea.»
11. **Certificado y autorización.** «El gerente crea sus llaves con OpenSSL y firma con su clave. Se generan tres PDF/A firmados con TCPDF.»
12. **Alteración.** «Cambiamos un dato directamente en la base. La firma ya no corresponde: aparece la imagen de No confiable y se indica qué cambió.»
13. **Verificación pública.** «Con el QR cualquiera lo comprueba.»
14. **Auditoría.** «Tabla audit_logs independiente: quién, cuándo, qué, desde qué IP, antes y después. Los registros están encadenados.»
15. **Cierre.** «Transparencia total, cumplimiento normativo y control preventivo.»

## Preguntas probables

| Pregunta | Respuesta corta |
|---|---|
| ¿Por qué una interfaz para la criptografía? | Para cambiar de algoritmo sin tocar la lógica: hash, firma y sello cumplen `proteger()` y `verificar()`. |
| ¿Cómo saben que un informe fue alterado? | Se recalcula con los datos actuales y se compara con lo firmado; además se verifican firma, PDF y sello. |
| ¿Hash y firma son lo mismo? | No. El hash resume; la firma usa una llave privada, así que prueba quién aprobó (no repudio). |
| ¿Qué pasa si alguien borra un registro de auditoría? | La base lo impide con un disparador; si alguien lo salta, la cadena de sellos se rompe. |
| ¿Por qué no se eliminan las transacciones? | Porque borrar destruye la evidencia; anular conserva el historial y deja de sumar. |
| ¿Por qué el lector de PDF dice emisor desconocido? | Porque el certificado es autofirmado; la firma es válida, pero no viene de una autoridad certificadora. |
