# NEXUM — Sistema Financiero

Proyecto asignado como examen semestral de **Desarrollo Web** (UTP, grupo 1S3122, código 1269, II semestre 2026). Docente: Ing. Irina Fong.

**Participantes:** César Campbell (8-1041-2239), Jennifer Yau, Joshua Reyes y Víctor Flavio

**Repositorio:** <https://github.com/Cesar-campbell/Desarrollo-Web-UTP/tree/main/PROYECTO_FINAL>

| Entregable | Archivo |
|---|---|
| Guía rápida con capturas (8 páginas) | [docs/Guia_Rapida_NEXUM.pdf](docs/Guia_Rapida_NEXUM.pdf) · fuente en [docs/guia/](docs/guia/) |
| Guía del código ordenada por la rúbrica (19 páginas) | [docs/Guia_Codigo_NEXUM.pdf](docs/Guia_Codigo_NEXUM.pdf) · se regenera con `python3 docs/guia/generar_codigo.py` |
| Guía de estudio: rol administrador, rutas y código según la rúbrica (14 páginas) | [docs/Guia_Estudio_NEXUM.pdf](docs/Guia_Estudio_NEXUM.pdf) · se regenera con `python3 docs/guia/generar_estudio.py` |
| Presentación para la defensa (11 diapositivas) | [docs/NEXUM_Presentacion.pptx](docs/NEXUM_Presentacion.pptx) |
| Documentación UML (requisitos, casos de uso, clases, componentes, actividad, estados, secuencia, E/R, diccionario, script) | [docs/Documentacion_Sistema_Financiero.pdf](docs/Documentacion_Sistema_Financiero.pdf) |
| Video explicando el proyecto (4 min 42 s, con subtítulos) | [docs/video/Video_NEXUM.mp4](docs/video/Video_NEXUM.mp4) · [guion para narrarlo](docs/GUION_VIDEO.md) |
| Video tutorial (4 min 50 s, pantalla de laptop con clics, narración y subtítulos) | [docs/video/Video_NEXUM_tutorial.mp4](docs/video/Video_NEXUM_tutorial.mp4) · [guion con tiempos](docs/video/GUION_Video_NEXUM_tutorial.md) · [subtítulos](docs/video/Video_NEXUM_tutorial.srt) |
| Capturas para el informe (sección 11, 12.5, 12.6 y 14) | [docs/capturas/informe/](docs/capturas/informe/) |
| Base de datos | [database/database.sql](database/database.sql) |
| Diagramas (fuente PlantUML y SVG) | [docs/uml/](docs/uml/) · [docs/img/](docs/img/) |

## Qué hace

Sistema de contabilidad en PHP: registra cuentas y transacciones por partida doble, calcula el **Estado de Resultados** y el **Balance General**, deja cada operación en una **bitácora de auditoría** y permite que el **Gerente Financiero** autorice los informes con **firma digital**. Si algún dato cambia después de la firma, el informe muestra la imagen **«No confiable»** e indica qué cambió.

## Requisitos del sistema

- Apache 2.4 (o XAMPP), **PHP 8.2+** con `pdo_mysql`, `openssl`, `mbstring`, `curl`
- **MariaDB 10.6+** o MySQL 8
- **Composer 2**
- Navegador actual

## Instalación

```bash
cd PROYECTO_FINAL
composer install                      # TCPDF y Google Authenticator
sudo mariadb < database/database.sql  # base, tablas, datos de ejemplo y cuentas
```

Abre `http://localhost/Desarrollo-Web-UTP/PROYECTO_FINAL/`.

> `database.sql` **borra y vuelve a crear** `balanza_db`. Sirve para reiniciar la demostración.
> Si ya tenías la base instalada y quieres conservar los datos, ejecuta solo `sudo mariadb < database/actualizacion_administracion.sql`.
> Si cambias las contraseñas de las cuentas de MariaDB, actualízalas en [config/config.php](config/config.php).

### Usuarios de demostración

| Usuario | Contraseña | Rol | Alcance |
|---|---|---|---|
| `admin` | `Admin#2026Utp` | Administrador | Todo, menos firmar |
| `gerente` | `Gerente#2026Utp` | Gerente Financiero | Revisa, autoriza y firma; ve la auditoría |
| `contador` | `Contador#2026Utp` | Contador | Catálogo, diario, informes, solicitar cierre |
| `operador` | `Operador#2026Utp` | Operador | Registra transacciones y solicita cierre |
| `auditor` | `Auditor#2026Utp` | Auditor | Solo consulta, incluida la bitácora |

### Cuentas propias y Administración

1. Cada persona entra a **Ingresar → Crear cuenta**, llena sus datos, escanea el código QR con Google Authenticator y confirma con el código. La cuenta se guarda solo si el código es correcto.
2. La cuenta nace **sin roles**: puede ingresar, pero no ve ningún módulo.
3. Un administrador abre **Administración** y le asigna uno o varios roles (el efecto es inmediato) o rechaza la solicitud.
4. En el mismo panel se ve quién está en línea, desde qué IP y equipo, los accesos recientes y los roles con sus permisos.

Para dar el rol Administrador a una cuenta desde el equipo del servidor: `php servidor/administrador.php USUARIO`.

### Demostración del cierre

1. `operador` → **Cierres y firmas** → marca del 01/10/2026 al 31/10/2026.
2. `gerente` → **Mi cuenta** → crea su certificado (define una clave de firma).
3. `gerente` → abre el cierre → revisa, escribe la clave y **autoriza**. Aparece «Confiable».
4. Cambia un dato. Desde el sistema: `contador` anula el asiento AS-000008 aceptando la advertencia. O por fuera:
   ```sql
   UPDATE balanza_db.transaccion_detalle SET debe = 2100 WHERE transaccion_id = 8 AND debe > 0;
   ```
5. Vuelve a abrir el cierre: aparece «No confiable», con el detalle del cambio. El PDF que se descarga queda marcado.

## Publicar para el equipo (Tailscale Funnel)

Sirve para que otras personas entren desde sus casas sin instalar nada. Todas trabajan sobre la misma base.

```bash
./servidor/servidor.sh arriba   # enciende y muestra el enlace
./servidor/servidor.sh estado
./servidor/servidor.sh claves   # contraseñas nuevas para las cinco cuentas
./servidor/servidor.sh abajo    # deja de publicar
```

- Requiere Tailscale encendido y con Funnel habilitado. En la laptop del proyecto se usa el mismo Tailscale del servidor Blackwall: si ese servidor se detiene, el enlace de NEXUM también cae.
- Usa el puerto público 8443 y un servidor local en `127.0.0.1:8095` que solo entrega `index.php` y `assets/`.
- Al publicar se cambian las contraseñas de demostración que siguen siendo las del repositorio. Quedan en `~/.local/share/balanza/claves.txt`, fuera del proyecto.
- Desde internet nunca se aceptan las contraseñas publicadas, aunque se reinicie la base. Después de ejecutar `database.sql` hay que correr `./servidor/servidor.sh claves`.
- Quien tenga el enlace puede crear una cuenta, pero no ve nada hasta recibir un rol. Se admiten hasta 20 cuentas en espera y 8 registros por hora desde una misma IP (`config/config.php`).
- El equipo que publica debe permanecer encendido y con internet.

## Cumplimiento de requisitos

| # | Requisito (pts) | Dónde está |
|---|---|---|
| 1 | Login (2) | `app/Controladores/AccesoControlador.php`, `app/Servicios/ServicioAcceso.php`; crear cuenta: `RegistroControlador.php`, `app/Servicios/ServicioRegistro.php` |
| 2 | Usuarios administrativos: altas, actualizaciones, consultas; con actividad no se eliminan (5) | `UsuarioControlador.php`, `app/Modelos/Usuario.php` (`tieneActividad`, `eliminar`, `cambiarEstado`) |
| 3 | Diario General: CRUD, quién registra, se anula y no se elimina (3) | `TransaccionControlador.php`, `app/Modelos/Transaccion.php`, disparador `transacciones_sin_borrado` |
| 4 | Catálogo de cuentas: CRUD con quién y cuándo (5) | `CuentaControlador.php`, `app/Modelos/Cuenta.php`, `assets/js/cuentas.js` |
| 5 | Roles: permisos y alcance (3) | `RolControlador.php`, `AdministracionControlador.php`, `app/Modelos/Rol.php`, `app/rutas.php`, `app/Core/Enrutador.php` |
| 6 | Cierre autorizado por el Gerente Financiero, firma de los tres informes e imagen de no confiable (5) | `app/Servicios/ServicioCierre.php`, `app/Vistas/cierres/ver.php`, `assets/img/sello-*.svg` |
| 8 | TCPDF + OpenSSL, documento firmado digitalmente PDF/A (7) | `app/Servicios/GeneradorPDF.php` (`setSignature`, ejemplo 052), `DocumentoFinanciero.php`, `app/Seguridad/FirmaRSA.php`, `GeneradorCertificado.php` |
| 9 | Estado de Resultados, clases 4–7 (5) | `app/Servicios/InformeResultados.php` |
| 9 | Balance General, clases 1–3, Activo = Pasivo + Patrimonio (5) | `app/Servicios/InformeBalance.php` |
| 10 | Conexión mediante una clase (2) | `app/Modelos/Conexion.php` (PDO, singleton) |
| 11 / 14 | Clases para sanitizar y validar (2 + 2) | `app/Seguridad/Sanitizador.php`, `app/Seguridad/Validador.php` |
| 12 | Trazabilidad: tabla `audit_logs` independiente (5) | `app/Modelos/Auditoria.php`, `AuditoriaControlador.php` |
| 12 | Página pública: importancia, bondades y valor estratégico (5) | `app/Vistas/publico/inicio.php` |
| 13 | Control de errores (3) | `app/Core/ManejadorErrores.php`, `app/Excepciones/` |
| 15 | Contratos / programación por interfaces (5) | `app/Contratos/ServicioCriptografico.php` y sus implementaciones en `app/Seguridad/` |
| — | MVC | `app/Modelos`, `app/Vistas`, `app/Controladores`; entrada única `index.php` |
| — | CSS | `assets/css/estilo.css`, paleta de Brave (naranja `#FB542B`, morado `#5B2D90`, oscuro `#212529`); logo en `assets/img/marca.svg` |

## Estructura

```
PROYECTO_FINAL/
├── index.php              Controlador frontal (?r=ruta)
├── config/config.php      Ajustes y cuentas de la base
├── database/database.sql  Tablas, disparadores, datos y privilegios
├── app/
│   ├── arranque.php, rutas.php, ayudas.php
│   ├── Core/              Enrutador, Controlador, Vista, Sesion, Peticion, ManejadorErrores
│   ├── Controladores/     C de MVC
│   ├── Modelos/           M de MVC: Conexion y un modelo por tabla
│   ├── Vistas/            V de MVC (incluye plantillas de los PDF)
│   ├── Servicios/         Acceso, informes, cierre y PDF
│   ├── Seguridad/         Hash, firma, sello, CSRF, 2FA, sanitizar, validar
│   ├── Contratos/         Interfaz ServicioCriptografico
│   └── Excepciones/
├── servidor/              Publicación en internet (Tailscale Funnel)
├── assets/                CSS, JavaScript, imágenes y tipografía Inter (licencia OFL)
├── docs/                  Documentación UML, diagramas, capturas y video
└── pruebas/               Prueba de punta a punta
```

## Cómo funciona la confianza

Cada informe firmado se comprueba **cada vez que se consulta**:

1. **Datos:** se recalcula el informe con la contabilidad actual y se compara con lo firmado.
2. **Firma:** se verifica con el certificado del gerente (RSA 3072 + SHA-256).
3. **Archivo:** el PDF guardado conserva su huella SHA-256.
4. **Registro:** un sello HMAC (con una clave que está fuera de la base) protege la fila.

Si una falla, aparece «No confiable». Cualquiera puede comprobarlo sin cuenta, escaneando el QR del PDF o subiendo el archivo en **Verificar informe**.

La bitácora guarda `table_name`, `record_id`, `action`, `user_id`, `created_at`, `ip_address` y los datos antes y después en JSON. Cada fila sella a la anterior; la base rechaza `UPDATE` y `DELETE`, y el botón **Comprobar integridad** detecta manipulaciones.

## Seguridad

- Contraseñas con Argon2id · bloqueo de 15 minutos tras 5 fallos · segundo paso con Google Authenticator (obligatorio al crear cuenta propia, opcional en las dadas de alta por un administrador)
- Consultas preparadas (PDO) · escape de salida · token anti-CSRF en todo POST · cabeceras CSP
- Cuentas de MariaDB con privilegios mínimos (`balanza_app`, `balanza_lectura`); nunca root
- Llave privada cifrada con una clave de firma que no se guarda

## Programación orientada a objetos

| Técnica | Dónde |
|---|---|
| Interfaz | `ServicioCriptografico` |
| Clase abstracta y herencia | `HasheadorBase`, `InformeFinanciero`, `Modelo`, `Controlador`, `ErrorAplicacion`, `DocumentoFinanciero extends TCPDF` |
| Polimorfismo | `ServicioCierre` firma y compara los tres informes sin saber cuál es cada uno |
| Singleton | `Conexion::instancia()` |
| Fábrica | `FabricaCriptografica`, `CatalogoInformes` |
| Encapsulamiento y enlace estático (`static::`) | `Modelo::TABLA` |

## Pruebas

```bash
php -S 127.0.0.1:8099   # en una terminal, dentro de PROYECTO_FINAL
php pruebas/prueba_completa.php http://127.0.0.1:8099/ "mysql:host=localhost;dbname=balanza_db" USUARIO_ADMIN CLAVE
```

La prueba **modifica datos**: vuelve a ejecutar `database.sql` al terminar. Resultado en el desarrollo (sobre una MariaDB temporal): **118 de 118**. Los PDF se validaron con `pdfsig` (firma válida) y veraPDF (PDF/A-1b aprobado).

## Límites conocidos

- El certificado es **autofirmado**: el lector de PDF muestra la firma válida pero de un emisor no reconocido. En producción se usaría uno de una autoridad certificadora.
- Con la configuración por defecto de Apache (`AllowOverride None`) los `.htaccess` se ignoran y archivos como `database/database.sql` se pueden descargar. En un servidor real hay que habilitarlos o publicar solo `index.php` y `assets/`.
- `APP_CLAVE_SELLO` y las contraseñas de ejemplo están en el repositorio por ser un proyecto académico; en producción van en variables de entorno.
- Cambiar el nombre de una cuenta que aparece en un informe firmado también lo deja como no confiable (es parte de lo firmado).
- Un administrador podría asignarse el rol de gerente o restablecer su contraseña; no puede usar la clave de firma ajena y todo queda en la bitácora.
- `sonata-project/google-authenticator` figura como abandonado en Packagist; es la librería usada en el curso.
