# LAB_LOGIN_2FA — Registro y login con autenticación de dos factores

Parcial práctico de Desarrollo Web (UTP). Registro de usuarios con contraseña hasheada, código QR para vincular **Google Authenticator** y login en dos fases: contraseña, y luego el código de 6 dígitos del teléfono.

## Instalación

1. Crea la base, las tablas y las cuentas de MySQL con un administrador: `sudo mariadb < database.sql` (o pega `database.sql` en phpMyAdmin).
2. Si cambias las contraseñas de `login_app` / `login_lectura`, actualízalas en [`config.php`](config.php).
3. Abre `http://localhost/Desarrollo-Web-UTP/LAB_LOGIN_2FA/` y crea una cuenta.
4. Escanea el QR con Google Authenticator (u otra app de códigos) y escribe el primer código.

No hay dependencias de Composer: el código TOTP está en `Clases/TOTP.php` y el QR se dibuja en el navegador con `js/qrcode.js` (qrcode-generator, MIT). Así el secreto nunca viaja a un servicio externo.

## Estructura

```
LAB_LOGIN_2FA/
├── database.sql              BD, 2 tablas y cuentas de MySQL con privilegios mínimos
├── config.php                Ajustes (cuentas de BD, intentos permitidos)
├── inicio.php                Arranque común: sesión, clases, manejo de las dos sesiones
├── registro.php              Formulario de registro
├── verificar.php             Usuario / correo duplicados (fetch, cuenta de solo lectura)
├── login.php                 Fase 1: usuario y contraseña
├── activar.php               Muestra el QR y confirma el primer código
├── codigo.php                Fase 2: pide el código antes de entrar
├── dashboard.php             Zona protegida
├── privilegios.php           Privilegios de las cuentas de MySQL y el comando para verlos
├── logout.php                Cierra sesión (solo POST con token CSRF)
├── Modelo/
│   ├── conexion.php          Clase DB (PDO, una instancia por cuenta)
│   └── RepositorioUsuarios.php   Consultas de usuarios, 2FA e intentos
├── Clases/
│   ├── FormularioRegistro.php    Clase del formulario: un método por campo
│   ├── SanitizarEntrada.php      Métodos estáticos de sanitización
│   ├── HasheadorInterface.php    Interfaz para generar y validar el hash
│   ├── HasheadorPassword.php     Implementación con Argon2id (o bcrypt)
│   └── TOTP.php                  Código de 6 dígitos (RFC 6238) y dirección otpauth://
├── Utilidades/CSRFProtection.php Tokens anti-CSRF (la clase entregada por la profesora)
├── css/estilo.css
└── js/                       registro.js, ver-clave.js, codigo.js, qr.js, qrcode.js
```

## Flujo

1. **Registro:** valida (cliente y servidor), sanitiza, guarda el hash en `HashMagic` y un secreto nuevo en `secret_2fa`, y abre la **sesión 1**.
2. **Activar:** muestra el QR (`otpauth://`) y la clave escrita; al confirmar un código correcto se marca `Confirmado2fa = 1`.
3. **Login:** usuario y contraseña correctos abren la **sesión 1** (`$_SESSION['fase1']`, vence en 5 min) y se pide el código. Aún no se puede entrar al panel.
4. **Código:** si es válido se destruye la sesión 1 y se crea la **sesión 2** (`$_SESSION['acceso']`) con un id de sesión nuevo. Solo esa sesión abre el panel.

Los códigos se aceptan con ±30 s de tolerancia por desfase de reloj; 5 intentos por sesión y bloqueo de 15 min tras 5 fallos del usuario (se registran en `intentos_login`).

## Base de datos

| Tabla | Para qué |
|---|---|
| `usuarios` | Nombre, Apellido, Sexo, Usuario, Correo, `HashMagic`, `secret_2fa`, `Confirmado2fa`, `FechaDelSistema` |
| `intentos_login` | Usuario, ipRemoto, Resultado (clave_ok, clave_fallo, codigo_ok, codigo_fallo, bloqueado), fecha |

Cuentas de MySQL (ninguna es root ni superusuario):

| Cuenta | Privilegios |
|---|---|
| `login_app` | `SELECT, INSERT` en `usuarios` e `intentos_login`; `UPDATE (Confirmado2fa)` en `usuarios` |
| `login_lectura` | `SELECT (Usuario, Correo)` en `usuarios` (no ve hashes ni secretos) |

Comando para ver los privilegios: `SHOW GRANTS FOR 'login_app'@'localhost';` (la página `privilegios.php` lo ejecuta con `SHOW GRANTS FOR CURRENT_USER()` en cada cuenta y lo muestra).

## Rúbrica

| Criterio | Dónde |
|---|---|
| Usuarios con privilegios mínimos, mostrados en pantalla | `database.sql`, `privilegios.php` |
| Formulario de registro con validaciones | `registro.php`, `js/registro.js` |
| Usuario y correo no duplicados (frontend) | `js/registro.js` + `verificar.php` |
| Clase del formulario, métodos con una responsabilidad | `Clases/FormularioRegistro.php` |
| Sanitización, métodos estáticos (7) | `Clases/SanitizarEntrada.php` |
| Código QR | `activar.php`, `js/qr.js` |
| Login y código antes de entrar | `login.php`, `codigo.php` |
| Otra sesión que confirma la fase del código | `inicio.php` (`iniciarFase1`, `completarAcceso`) |
| Interfaz para generar y validar el hash (POO) | `HasheadorInterface`, `HasheadorPassword` |
| Token anti-CSRF | `Utilidades/CSRFProtection.php` en todos los formularios y en `verificar.php` |
| Tablas que registran datos | `usuarios`, `intentos_login` |
| CSS y valor agregado | `css/estilo.css` (medidor de fuerza, validación en vivo, ver contraseña) |

## Límites conocidos

- `secret_2fa` se guarda tal cual (la app necesita leerlo para verificar códigos). En producción iría cifrado con una clave fuera de la base.
- Un código válido se puede reutilizar dentro de su ventana de 30 s.
