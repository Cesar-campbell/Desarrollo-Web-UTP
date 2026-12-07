# Zero Trust, paso a paso (blackwall)

Laboratorio didáctico que compara el modelo **Zero Trust** con el modelo **tradicional** (confianza implícita). PHP plano, sin base de datos ni dependencias.

## Cómo ejecutarlo

- Apache sirve la carpeta: <http://localhost/Desarrollo-Web-UTP/blackwall/>
- Pruebas automáticas (con Apache activo): `python3 pruebas/probar.py` (opción `--url` para otra ruta).

## Arquitectura

| Archivo | Rol |
|---|---|
| `index.php` | Interfaz de la demostración (usa `estilo.css`). |
| `entrar.php` | Recepción: `POST {"persona": "cesar"}` y devuelve un carné `datos.sello`. Con `"vencido": true` emite un carné ya caducado (solo demo). |
| `puerta.php` | Recurso protegido: `GET ?puerta=notas&modo=zerotrust` con header `X-Carne`. Solo entrega el contenido si el guardia dice que sí. |
| `guardia.php` | Lógica de revisión. Zero Trust hace 4 preguntas en orden (carné, sello, vigencia, permiso) y se detiene en el primer "no". El modo tradicional solo pide carné y cree lo que dice. |
| `config.php` | Personas, roles, puertas, clave secreta (`CLAVE_SECRETA`) y duración del carné (120 s). Es el único archivo a tocar para cambiar datos. |
| `docs/` | Guías en HTML/PDF. |
| `pruebas/` | `probar.py` (pruebas), `demo.html`, `capturas.html`, `generar-capturas.sh`. |

## Carné

`base64url(JSON datos) + "." + base64url(HMAC-SHA256(datos, CLAVE_SECRETA))`. Los datos son legibles por cualquiera; el sello impide alterarlos.

## Personas y puertas

- Personas: `cesar` (profesor), `nicole` (secretaria), `angel` (estudiante).
- Puertas: `perfil` (todos), `notas` (profesor), `matricula` (secretaria).

`config.php` y `guardia.php` responden 404 si se abren directo en el navegador.
