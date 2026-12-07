# Guion — Video tutorial de NEXUM

**Integrantes:** César Campbell, Jennifer Yau, Joshua Reyes y Víctor Flavio

Duración: 4:50 · Pantalla de laptop con cursor y clics · Narración con voz sintética (es-MX Dalia) y subtítulos.

| Tiempo | Escena | Qué se ve | Narración |
|---|---|---|---|
| 0:00 | Portada | Título e integrantes | — |
| 0:05 | Página pública | Página pública (r=inicio) | Hola. En este tutorial vamos a recorrer NEXUM, un sistema financiero con auditoría y firma digital. Está hecho en PHP sin framework, con arquitectura MVC y una base de datos MariaDB. Esta es la página pública: explica el valor del sistema y permite verificar un informe sin iniciar sesión. |
| 0:27 | Inicio de sesión | Inicio de sesión del contador | Entramos con la cuenta del contador. Las contraseñas se guardan con Argon2id, cada formulario lleva un token contra CSRF y, tras cinco intentos fallidos, el acceso se bloquea quince minutos. Las cuentas que crea su propio titular piden además un código de Google Authenticator. |
| 0:48 | Panel financiero | Panel financiero y menú por rol | El panel resume la situación financiera: activos, pasivos, patrimonio y resultado acumulado, junto con los últimos asientos. El menú solo muestra los módulos que el rol tiene permitidos. |
| 1:02 | Catálogo de cuentas | Catálogo: se crea la cuenta 1.1.05 Caja chica | En el catálogo de cuentas están las clases 1 a 7. Creamos una cuenta nueva: Caja chica, con el código 1.1.05. Se guarda sin recargar la página, con fetch y JSON, y queda registrado quién la creó y cuándo. |
| 1:19 | Diario General y partida doble | Asiento descuadrado rechazado; se agrega ITBMS y se guarda | Ahora registramos una venta al contado en el Diario General. Si el Debe y el Haber no cuadran, el sistema no guarda el asiento. Agregamos la línea del ITBMS: ahora sí cuadra, y el asiento queda guardado con el nombre de quien lo registró. |
| 1:51 | Estado de Resultados y Balance General | Estado de Resultados y Balance General | En Informes, el Estado de Resultados toma las clases 4 a 7 y calcula la utilidad del período. El Balance General usa las clases 1 a 3 y comprueba que el Activo sea igual al Pasivo más el Patrimonio. |
| 2:09 | Solicitud de cierre | El contador solicita el cierre de octubre | Con octubre revisado, el contador solicita el cierre del período. El sistema guarda un resumen con su huella SHA-256 y la solicitud queda pendiente de la revisión del Gerente Financiero. |
| 2:24 | Certificado del Gerente Financiero | El gerente crea su certificado RSA | Cambiamos al Gerente Financiero, el único rol que puede firmar. Primero crea su certificado: el sistema genera con OpenSSL un par de llaves RSA de 3072 bits y guarda la llave privada cifrada con su clave de firma. |
| 2:46 | Autorización y firma | El gerente autoriza y firma; sello confiable | Abre la solicitud, revisa el resumen y autoriza escribiendo su clave de firma. Se generan tres informes en PDF/A firmados digitalmente: el Diario General, el Estado de Resultados y el Balance General. El sello confirma que los informes son confiables. |
| 3:10 | Informe firmado | PDF firmado con QR | Este es uno de los PDF firmados, con su código QR de verificación. |
| 3:21 | Alteración de datos | UPDATE directo en la BD; sello no confiable | ¿Y si alguien cambia un dato después de la firma? Lo simulamos modificando un asiento de octubre directamente en la base de datos. Al volver al cierre, los datos ya no coinciden con lo firmado: aparece el sello de no confiable y el sistema indica qué cambió. |
| 3:39 | Verificación pública | Verificación pública del informe | Cualquier persona puede comprobar un informe sin tener cuenta, con el código QR o subiendo el PDF. Aquí la verificación avisa que el documento ya no coincide con lo autorizado. |
| 3:52 | Bitácora de auditoría | El auditor revisa la bitácora y su integridad | Ahora entra el auditor: puede consultar casi todo, pero no modificar nada. La bitácora guarda quién hizo cada acción, cuándo, desde qué IP y los valores de antes y después. Los registros están encadenados: al comprobar la integridad, cualquier cambio rompería la cadena. |
| 4:12 | Acceso denegado | El auditor abre un enlace sin permiso: 403 | Si el auditor pega el enlace de una pantalla que no le corresponde, el servidor responde: acceso restringido. |
| 4:20 | Administración | El administrador asigna roles y ve conexiones | Por último, el administrador asigna roles a las cuentas nuevas y ve quién está conectado, desde qué IP y con qué equipo. |
| 4:35 | Cierre | Resumen y cierre | Eso es NEXUM: partida doble, roles con permisos, firma digital y auditoría encadenada. Gracias por ver este tutorial. |
| 4:45 | Final | Agradecimiento e integrantes | — |
