# Desarrollo Web UTP

Repositorio de prácticas y laboratorios del curso de Desarrollo Web, usando **PHP, HTML y CSS**.

**Estudiante:** Cesar Campbell  
**Cédula:** 8-1041-2239

## Estructura

```
Desarrollo-Web-UTP/
├── LAB_1_PHP/          Laboratorio 1: fundamentos de PHP
├── Laboratorio_2/      Laboratorio 2: HTML5 y CSS3
├── Taller-Aspirantes/  Laboratorio 3: registro de aspirantes
├── LAB_4_POO/          Laboratorio 4: programación orientada a objetos
├── LAB_5_LARAVEL/      Laboratorio 5: usuarios y CRUD de productos con Laravel
├── LAB_6_OPENSSL/      Laboratorio 6: firma digital y cifrado con OpenSSL y Sodium
├── LAB_CRUD_JSON/      Laboratorio: CRUD con Fetch API, PHP OOP y MySQL
├── LAB_LOGIN_2FA/      Parcial práctico: registro y login con 2FA (Google Authenticator)
├── PROYECTO_FINAL/     Examen semestral: Sistema Financiero "Balanza"
├── practicas/          Ejercicios sueltos de PHP
└── extras/             Estilo Brave compartido por los laboratorios
```

## Laboratorios

### [LAB_1_PHP](LAB_1_PHP/) — Fundamentos de PHP
- [`Variable.php`](LAB_1_PHP/Variable.php) — Variables y salida dinámica con `echo`.
- [`Operaciones.php`](LAB_1_PHP/Operaciones.php) — Operaciones matemáticas básicas (suma, resta, multiplicación, división, módulo, potenciación, redondeo).
- [`Embebido.php`](LAB_1_PHP/Embebido.php) — Código PHP embebido dentro de HTML.
- [`Calculadora.php`](LAB_1_PHP/Calculadora.php) — Calculadora básica con formulario y redondeo de resultados.
- [`Circunferencia.php`](LAB_1_PHP/Circunferencia.php) — Área y perímetro de un círculo a partir del radio.
- [`Convertidor.php`](LAB_1_PHP/Convertidor.php) — Convertidor de pulgadas a centímetros.
- [`Formulario.php`](LAB_1_PHP/Formulario.php) — Formulario HTML que envía datos a `pagina2.php`.
- [`pagina2.php`](LAB_1_PHP/pagina2.php) — Procesa el formulario (nombre y edad) y valida mayoría de edad.
- [`info.php`](LAB_1_PHP/info.php) — Información de configuración de PHP (`phpinfo()`).
- [`Equipos.php`](LAB_1_PHP/Equipos.php) — Recorrido de un array asociativo (equipo de fútbol) con `foreach`.
- [`Random.php`](LAB_1_PHP/Random.php) — Generador de números aleatorios con `do...while`.

### [Laboratorio_2](Laboratorio_2/) — HTML5 y CSS3
- Párrafos: [`parrafos.html`](Laboratorio_2/parrafos.html) con [`estilosParrafos.css`](Laboratorio_2/estilosParrafos.css).
- Tablas: [`tablas.html`](Laboratorio_2/tablas.html), [`tablas2.html`](Laboratorio_2/tablas2.html) y [`Tablas.html`](Laboratorio_2/Tablas.html) con [`estilosTabla.css`](Laboratorio_2/estilosTabla.css).
- Ejemplos: [`Ejemplo1.html`](Laboratorio_2/Ejemplo1.html) y [`EjemploSecciones.php`](Laboratorio_2/EjemploSecciones.php).

### [Taller-Aspirantes](Taller-Aspirantes/) — Registro de Aspirantes
Sistema en PHP y Bootstrap para registrar aspirantes: formulario con datos personales y fotografía, validación y saneamiento en el backend, y almacenamiento de la foto en una carpeta protegida. No usa base de datos. Ver su [README](Taller-Aspirantes/README.md).

### [LAB_4_POO](LAB_4_POO/) — Programación orientada a objetos
- [`Problema_1_Herencia.php`](LAB_4_POO/Problema_1_Herencia.php) a [`Problema_5_Herencia.php`](LAB_4_POO/Problema_5_Herencia.php) — Cinco problemas de herencia en PHP.

### [LAB_5_LARAVEL](LAB_5_LARAVEL/) — Usuarios y CRUD de productos con Laravel
Aplicación en Laravel 13 con Breeze y SQLite: registro, inicio de sesión, modificación del perfil y eliminación de la cuenta, más un CRUD completo de la tabla `products` generado con `ibex/crud-generator`. Su [README](LAB_5_LARAVEL/README.md) documenta con capturas cada operación (insertar, modificar, eliminar) y el CRUD de productos, los controles usados, la instalación paso a paso y las versiones.

### [LAB_CRUD_JSON](LAB_CRUD_JSON/) — CRUD con Fetch + PHP OOP + MySQL
Guardar, modificar, buscar y eliminar productos desde un formulario dinámico. `script.js` envía `FormData` con `fetch` a `registrar.php`, que usa un `switch` sobre la acción, las clases `DB` (PDO, singleton) y `Producto`, y responde solo JSON (`success`, `message`, `accion`, `errors`). Validación en cliente y servidor, Bootstrap 5 y SweetAlert2. Ver su [README](LAB_CRUD_JSON/README.md).

### [LAB_LOGIN_2FA](LAB_LOGIN_2FA/) — Registro y login con 2FA
Registro con validación y sanitización, contraseña hasheada (interfaz `HasheadorInterface`), código QR para vincular Google Authenticator, login en dos fases con dos sesiones, tokens anti-CSRF, cuentas de MySQL con privilegios mínimos y bitácora de intentos. Ver su [README](LAB_LOGIN_2FA/README.md).

### [PROYECTO_FINAL](PROYECTO_FINAL/) — Sistema Financiero «Balanza» (examen semestral)
Contabilidad en PHP con MVC y MariaDB: usuarios y roles, catálogo de cuentas, diario general, Estado de Resultados, Balance General, bitácora de auditoría, cierre con firma digital (OpenSSL + TCPDF, PDF/A) que delata alteraciones y página pública. Incluye documentación UML, video y base de datos. Ver su [README](PROYECTO_FINAL/README.md).

## Prácticas — [practicas/](practicas/)
- [`For.php`](practicas/For.php) — Bucle `for`.
- [`Foreach.php`](practicas/Foreach.php) — Bucle `foreach` sobre un array de animales.
- [`EjemploLateStatic.php`](practicas/EjemploLateStatic.php) — Ejemplo de enlace estático tardío (`static::`).
- [`IA.php`](practicas/IA.php) — Chat con IA básica usando `$_SESSION` para mantener el historial.

## Extras — [extras/](extras/)
- [`Brave.html`](extras/Brave.html) y [`brave-style.css`](extras/brave-style.css) — Página de ejemplo y hoja de estilos inspirada en Brave Browser. Los laboratorios 1 y 2 enlazan este CSS con `../extras/brave-style.css`.

---
Curso: Desarrollo Web — UTP

### [LAB_6_OPENSSL](LAB_6_OPENSSL/) — Seguridad en PHP con OpenSSL y Sodium
Formularios para cifrado AES, firma digital RSA, certificados X.509 autofirmados y un ejemplo con Libsodium (Argon2, secretbox, Ed25519). Su [README](LAB_6_OPENSSL/README.md) documenta las funciones usadas.
