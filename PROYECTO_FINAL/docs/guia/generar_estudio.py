#!/usr/bin/env python3
# Genera docs/guia/estudio.html: guía de estudio corta (rol administrador, rutas y código clave según la rúbrica).
# Reutiliza las piezas de generar_codigo.py (fragmentos reales con su número de línea) y su hoja de estilos.
#   python3 docs/guia/generar_estudio.py   → luego se imprime estudio.html a PDF (A4 horizontal)
import pathlib
import re

AQUI = pathlib.Path(__file__).resolve().parent
fuente = (AQUI / 'generar_codigo.py').read_text(encoding='utf-8')
exec(fuente.split('HOJAS = []')[0])                                        # codigo, lista, porque, preguntas, flujo, tabla, hoja
ESTILO = re.search(r'ESTILO = """(.*?)"""', fuente, re.S).group(1)
RAIZ = AQUI.parents[1]


def foto(nombre, pie=''):
    return f'<figure><img src="../capturas/informe/{nombre}.png" alt="">{f"<figcaption>{pie}</figcaption>" if pie else ""}</figure>'


def nota(texto):
    return f'<div class="caja"><p>{texto}</p></div>'


HOJAS = []

# ------------------------------------------------------------------ 1. La app en una página
HOJAS.append(hoja('Panorama', 'Qué es NEXUM y quién hace qué', '',
    tabla(['Rol', 'Qué puede hacer', 'Qué NO puede'], [
        ['<b>Administrador</b> (tú)', 'Todo: usuarios, roles, cuentas, diario, informes, cierres (solicitar), auditoría y administración', 'Firmar o autorizar cierres'],
        ['Gerente Financiero', 'Revisar y <b>firmar</b> cierres; ver informes, cuentas, diario y auditoría', 'Registrar asientos o crear usuarios'],
        ['Contador', 'Catálogo completo, asientos (crear, corregir, anular), solicitar cierres', 'Firmar, administrar usuarios'],
        ['Operador', 'Registrar asientos y solicitar cierres; ver cuentas e informes', 'Corregir o anular asientos'],
        ['Auditor', 'Ver casi todo, incluida la bitácora (solo lectura)', 'Modificar cualquier dato']])
    + lista('El ciclo completo del sistema', [
        'El <b>contador</b> u operador registra asientos en el Diario General (partida doble).',
        'Los <b>informes</b> (Resultados y Balance) se calculan solos con esos asientos.',
        'Al terminar el mes, se <b>solicita el cierre</b> del período.',
        'El <b>Gerente Financiero</b> lo autoriza con su clave de firma: se generan 3 PDF/A firmados.',
        'Si alguien cambia un dato después, el informe muestra <b>«No confiable»</b>.',
        'Todo queda en la <b>bitácora de auditoría</b>: quién, cuándo, desde qué IP, antes y después.']),
    flujo(('Asiento', 'Diario General'), ('Informes', 'se calculan'), ('Solicitud', 'cierre del mes'),
          ('Firma', 'Gerente + OpenSSL'), ('Verificación', 'QR o PDF'))
    + porque('Un usuario puede tener <b>varios roles</b> a la vez: sus permisos se suman. Por eso Jennifer es Contador y Operador al mismo tiempo.')
    + tabla(['Dato', 'Valor'], [
        ['App publicada', '<code>https://blackwall.tailacc3f5.ts.net:8443/</code>'],
        ['Tecnología', 'PHP 8 sin framework (MVC propio) · MariaDB · TCPDF · OpenSSL · Google Authenticator'],
        ['Entrada única', '<code>index.php?r=ruta</code> (todas las pantallas pasan por ahí)'],
        ['Base de datos', '<code>balanza_db</code>, script en <code>database/database.sql</code>']])
    + preguntas(('¿Por qué el administrador no firma?', 'Separación de funciones: quien administra el sistema no debe poder aprobar la información financiera. La rúbrica pide que firme el Gerente Financiero.')),
    ancho='1.15fr 1fr'))

# ------------------------------------------------------------------ 2. Recorrido del administrador I
HOJAS.append(hoja('Rol administrador', 'Tu recorrido I: entrar y revisar solicitudes', '',
    foto('11_8_panel', 'Panel financiero: lo primero que ves al entrar.')
    + lista('Entrar', [
        'Abre <code>?r=acceso</code>, escribe usuario y contraseña.',
        'Si tu cuenta tiene doble factor, te pide el código de Google Authenticator.',
        'Llegas al <b>Panel</b>: activos, pasivos, patrimonio, resultado y últimos asientos.',
        'El menú de la izquierda solo muestra los módulos que tus roles permiten.']),
    foto('11_4_administracion', 'Administración: una cuenta nueva esperando rol.')
    + lista('Cuando alguien se registra', [
        'Crea su cuenta en <code>?r=registro</code> y escanea el QR (2FA obligatorio).',
        'La cuenta <b>nace sin rol</b>: puede entrar, pero no ve ningún módulo.',
        'Tú la ves en <b>Administración → Solicitudes de acceso</b> (contador «Esperando rol»).',
        'Marcas uno o más roles y pulsas <b>Dar acceso</b>, o <b>Rechazar</b>.']),
    ancho='1fr 1fr'))

# ------------------------------------------------------------------ 3. Recorrido del administrador II
HOJAS.append(hoja('Rol administrador', 'Tu recorrido II: roles, usuarios y conexiones', '',
    foto('11_6b_rol_asignado', 'Rol asignado: la cuenta ya aparece con «Operador».')
    + foto('11_5d_desactivado', 'Usuario actualizado y desactivado (no se borra porque tiene actividad).'),
    tabla(['Para…', 'Ve a', 'Qué pasa por dentro'], [
        ['Dar o quitar roles', 'Administración → Roles (clic en el rol)', '<code>Usuario::cambiarRoles</code> · siempre debe quedar un administrador'],
        ['Crear un usuario', 'Usuarios → + Nuevo usuario', '<code>Usuario::crear</code> · contraseña con Argon2id'],
        ['Editar datos', 'Usuarios → Abrir → Actualizar', '<code>Usuario::modificar</code> · guarda antes y después en la bitácora'],
        ['Desactivar', 'Usuarios → Abrir → Desactivar', '<code>cambiarEstado</code> · ya no puede entrar y se le cierra la sesión'],
        ['Contraseña temporal o quitar 2FA', 'Usuarios → Abrir → Restablecer / Retirar', 'Para quien olvidó la clave o perdió el teléfono'],
        ['Eliminar', 'Usuarios → Abrir → Eliminar', 'Solo si <b>no tiene actividad</b>; si tiene, se desactiva'],
        ['Crear un rol', 'Roles y permisos → + Nuevo rol', 'Eliges sus permisos (alcance)'],
        ['Ver conexiones e intentos', 'Administración (abajo)', 'En línea, equipo, IP e ingresos fallidos']])
    + codigo('app/Controladores/AdministracionControlador.php', 'public function roles(): void', 9)
    + preguntas(('¿Puedo desactivarme a mí mismo?', 'No: <code>cambiarEstado</code> lo impide, y tampoco se puede dejar el sistema sin ningún administrador.')),
    ancho='0.9fr 1.1fr'))

# ------------------------------------------------------------------ 4. Rutas
GRUPOS = [
    ('Pública', ['inicio', 'verificar', 'acceso', 'acceso.codigo', 'registro', 'registro.codigo'], '12 · Página pública, 1 · Login'),
    ('Administración', ['administracion', 'administracion.roles', 'administracion.rechazar'], '2 · Usuarios, 5 · Roles'),
    ('Usuarios', ['usuarios', 'usuarios.nuevo', 'usuarios.editar', 'usuarios.estado', 'usuarios.eliminar'], '2 · Usuarios'),
    ('Roles', ['roles', 'roles.form'], '5 · Roles'),
    ('Catálogo', ['cuentas', 'cuentas.crear', 'cuentas.editar', 'cuentas.eliminar'], '4 · Catálogo'),
    ('Diario', ['diario', 'diario.nuevo', 'diario.editar', 'diario.anular'], '3 · Diario General'),
    ('Informes', ['informes'], '9 · Resultados y Balance'),
    ('Cierres', ['cierres', 'cierres.solicitar', 'cierres.autorizar', 'cierres.pdf'], '6 · Cierre, 8 · Firmas'),
    ('Auditoría', ['auditoria', 'auditoria.comprobar'], '12 · Trazabilidad'),
]
texto_rutas = (RAIZ / 'app/rutas.php').read_text(encoding='utf-8')
rutas = dict(re.findall(r"'([a-z.]+)'\s*=>\s*\[[^\]]*'([a-z.]+)'\]", texto_rutas))
filas_rutas = []
for modulo, claves, req in GRUPOS:
    filas_rutas.append([f'<b>{modulo}</b>', ' '.join(f'<code>{c}</code>' for c in claves),
                        ' '.join(sorted({f'<code>{rutas[c]}</code>' for c in claves})), req])
HOJAS.append(hoja('Rutas', 'Las rutas y el requisito que cumple cada una', '',
    tabla(['Módulo', 'Rutas (<code>?r=</code>)', 'Acceso que exige', 'Requisito de la rúbrica'], filas_rutas),
    codigo('app/rutas.php', "'usuarios'            => ['UsuarioControlador'", 4, antes=2)
    + lista('Cómo leer la tabla de rutas', [
        '<b>Controlador y método</b>: quién atiende la ruta.',
        '<b>Verbo</b>: GET (ver), POST (cambiar) o AMBOS (formulario).',
        '<b>Acceso</b>: <code>publico</code>, <code>sesion</code> o el permiso exacto.'])
    + porque('Si alguien pega el enlace de una ruta sin tener el permiso, el servidor responde <b>403 Acceso restringido</b>. No depende de esconder botones.')
    + foto('12_5b_acceso_denegado'),
    ancho='1.55fr 1fr'))

# ------------------------------------------------------------------ 5. MVC
HOJAS.append(hoja('MVC', 'Cómo viaja una petición (MVC)', '0.05',
    codigo('index.php', '<?php', 5)
    + codigo('app/Core/Enrutador.php', "$ruta = Peticion::get('r', 'inicio');", 21),
    lista('Al abrir «Usuarios»', [
        'El navegador pide <code>index.php?r=usuarios</code>.',
        'El <b>enrutador</b> busca la ruta en <code>rutas.php</code>.',
        'Revisa verbo, token CSRF, sesión y permiso.',
        'El <b>controlador</b> limpia los datos y llama al modelo.',
        'El <b>modelo</b> consulta la base con PDO.',
        'La <b>vista</b> arma el HTML (con <code>e()</code> para escapar).'])
    + tabla(['Capa', 'Carpeta'], [
        ['Modelo', '<code>app/Modelos</code> (una clase por tabla)'], ['Vista', '<code>app/Vistas</code>'],
        ['Controlador', '<code>app/Controladores</code>'], ['Apoyo', '<code>Core</code>, <code>Servicios</code>, <code>Seguridad</code>, <code>Contratos</code>']])
    + preguntas(('¿Usaron framework?', 'No. MVC propio; las clases se cargan con el autoload de Composer (PSR-4).'),
                ('¿Por qué una sola entrada?', 'La seguridad se aplica en un único lugar: ninguna pantalla se la puede saltar.')),
    arriba=flujo(('Navegador', '?r=usuarios'), ('Enrutador', 'revisa permisos'), ('Controlador', 'decide'),
                 ('Modelo', 'consulta la base'), ('Vista', 'arma el HTML'))))

# ------------------------------------------------------------------ 6. Conexión
HOJAS.append(hoja('Requisito 10', 'Cómo se conecta la base de datos', '2',
    codigo('app/Modelos/Conexion.php', 'private function __construct(string $rol)', 15)
    + codigo('app/Modelos/Conexion.php', 'public function ejecutar(string $sql', 14),
    codigo('config/config.php', "define('DB_DSN'", 5)
    + codigo('app/Modelos/Modelo.php', 'abstract class Modelo', 12)
    + lista('Paso a paso', [
        '<code>config.php</code> tiene el DSN y dos cuentas de MariaDB.',
        '<code>Conexion::instancia()</code> crea el PDO <b>una sola vez</b> (Singleton).',
        'Cada modelo hereda de <code>Modelo</code> y recibe esa conexión.',
        'Toda consulta es <b>preparada</b>: el SQL va por un lado y los datos por otro.'])
    + preguntas(('¿Cómo evitan la inyección SQL?', 'Con consultas preparadas (<code>prepare</code> + <code>bindValue</code>) y <code>EMULATE_PREPARES = false</code>.'),
                ('¿Por qué dos cuentas?', '<code>app</code> opera sin poder borrar transacciones ni la bitácora; <code>lectura</code> solo comprueba duplicados.')),
    ancho='1fr 1fr'))

# ------------------------------------------------------------------ 7. Seguridad I: login
HOJAS.append(hoja('Requisito 1 · Seguridad', 'Login, contraseñas y doble factor', '2',
    codigo('app/Servicios/ServicioAcceso.php', 'public function ingresar(string $usuario', 29),
    codigo('app/Seguridad/Autenticador2FA.php', 'public function verificar(string $secreto', 4)
    + codigo('app/Core/Sesion.php', "if (time() - $acceso['actividad'] > SESION_INACTIVIDAD) {", 6)
    + tabla(['Control', 'Cómo'], [
        ['Contraseña', 'Hash <b>Argon2id</b> (nunca se guarda en texto)'],
        ['Fuerza bruta', '5 fallos → bloqueo de 15 minutos'],
        ['Doble factor', 'Google Authenticator (TOTP, código de 6 dígitos)'],
        ['Sesión', 'Cookie <code>HttpOnly</code> y <code>SameSite=Strict</code>; ID nuevo al entrar; cierre tras 30 min sin uso'],
        ['Mensajes', 'Genéricos: no revelan si el usuario existe']])
    + preguntas(('¿Cómo funciona el código de 6 dígitos?', 'El servidor y el teléfono comparten un secreto; con él y la hora actual ambos calculan el mismo código cada 30 s.')),
    ancho='1.15fr 1fr'))

# ------------------------------------------------------------------ 8. Seguridad II: CSRF, roles, sanitizar
HOJAS.append(hoja('Requisitos 5, 11 y 14', 'Permisos, CSRF, sanitizar y validar', '3 + 2 + 2',
    codigo('app/Core/Enrutador.php', 'private function exigir(string $ruta', 19)
    + codigo('app/Seguridad/ProteccionCSRF.php', 'public static function valido(): bool', 6),
    codigo('app/Seguridad/Sanitizador.php', 'public static function texto', 7)
    + codigo('app/Controladores/UsuarioControlador.php', '$v = (new Validador())', 9)
    + tabla(['', 'Sanitizar', 'Validar'], [
        ['Clase', '<code>Sanitizador</code>', '<code>Validador</code>'],
        ['Hace', 'Limpia (quita etiquetas, espacios)', 'Revisa reglas (formato, largo, clave segura)'],
        ['Si falla', 'Devuelve el dato limpio', 'Junta todos los errores y avisa']])
    + preguntas(('¿Qué es CSRF?', 'Que otra página envíe un formulario a tu nombre. Cada formulario lleva un token secreto de la sesión; sin él, la solicitud se rechaza (error 419).'),
                ('¿Basta validar en el navegador?', 'No, se puede saltar. La validación real está en el servidor.')),
    ancho='1fr 1fr'))

# ------------------------------------------------------------------ 9. Contratos
HOJAS.append(hoja('Requisito 15', 'Contratos: programación por interfaces', '5',
    codigo('app/Contratos/ServicioCriptografico.php', 'interface ServicioCriptografico', 11)
    + codigo('app/Seguridad/FabricaCriptografica.php', 'public static function hasheador', 14),
    tabla(['Implementa el contrato', 'proteger()', 'verificar()'], [
        ['<code>HasheadorArgon2id</code>', 'Hash de contraseña', 'Compara la contraseña'],
        ['<code>FirmaRSA</code>', 'Firma digital con la llave privada', 'Valida con el certificado'],
        ['<code>SelloHMAC</code>', 'Sello de un registro', 'Detecta cambios']])
    + porque('El resto del sistema solo conoce la interfaz. Para cambiar de algoritmo se escribe otra clase y la fábrica la entrega, sin tocar la lógica de negocio.')
    + preguntas(('¿Dónde hay polimorfismo?', 'Las tres clases tienen los mismos métodos y cada una los resuelve a su manera.'),
                ('¿Interfaz o clase abstracta?', 'La interfaz dice <i>qué</i> hacer; <code>HasheadorBase</code> (abstracta) además comparte código.'),
                ('¿Qué patrón es la fábrica?', 'Factory: un solo lugar decide qué clase concreta se usa.'))))

# ------------------------------------------------------------------ 10. Usuarios, diario y catálogo
HOJAS.append(hoja('Requisitos 2, 3 y 4', 'Usuarios, Diario General y Catálogo', '5 + 3 + 5',
    codigo('app/Modelos/Usuario.php', 'public function tieneActividad(int $id): bool', 12)
    + codigo('app/Modelos/Transaccion.php', 'public function anular(int $id', 10)
    + codigo('database/database.sql', 'CREATE TRIGGER transacciones_sin_borrado', 2),
    tabla(['Pide la rúbrica', 'Cómo lo cumple'], [
        ['Usuarios: altas, actualizaciones, consultas', '<code>Usuario::crear</code>, <code>modificar</code>, <code>listar</code>'],
        ['No eliminar usuarios con actividad', '<code>tieneActividad</code>; si tiene, solo se desactiva'],
        ['Diario: CRUD y quién registra', '<code>Transaccion::registrar</code> guarda <code>usuario_id</code>'],
        ['Transacciones no se eliminan, se anulan', '<code>anular</code> guarda quién, cuándo y por qué; un disparador impide el DELETE'],
        ['Partida doble', 'Debe = Haber, sumado en centavos (enteros)'],
        ['Catálogo: quién y cuándo', '<code>creado_por</code>, <code>creado_en</code>, <code>actualizado_por</code>, <code>actualizado_en</code>'],
        ['Catálogo sin recargar', '<code>fetch</code> + JSON (<code>assets/js/cuentas.js</code>)']])
    + porque('Borrar a quien ya registró algo dejaría asientos sin autor. Desactivar conserva el rastro.')
    + preguntas(('¿Dónde está la «D» del CRUD del diario?', 'Es la anulación: la rúbrica prohíbe eliminar.'),
                ('¿Qué decide la clase de una cuenta?', 'Su primer dígito (1 a 7): define en qué informe aparece.'))))

# ------------------------------------------------------------------ 11. Cierre y firma
HOJAS.append(hoja('Requisitos 6 y 8', 'Cierre, firma digital y PDF/A', '5 + 7',
    codigo('app/Servicios/ServicioCierre.php', '$momento = ahora();', 16)
    + codigo('app/Servicios/GeneradorPDF.php', "$pdf->setSignature($certificado", 6)
    + lista('Del pedido a la firma', [
        'Contador u operador <b>solicita</b> el cierre: se guarda un resumen JSON con su huella SHA-256.',
        'El <b>Gerente Financiero</b> autoriza con su clave de firma (llaves RSA 3072 creadas con OpenSSL).',
        'Por cada informe: <code>openssl_sign</code> firma el JSON y TCPDF firma el PDF (ejemplo 052, PDF/A).',
        'En cada consulta se repiten 4 pruebas: firma, registro, archivo y datos. Si una falla: <b>«No confiable»</b>.']),
    codigo('app/Servicios/ServicioCierre.php', 'public function verificar(array $fila): array', 12)
    + tabla(['Prueba', 'Pregunta que responde'], [
        ['<code>firma</code>', '¿La firma corresponde a lo firmado?'], ['<code>registro</code>', '¿Alguien tocó la fila en la base?'],
        ['<code>archivo</code>', '¿El PDF guardado es el mismo?'], ['<code>datos</code>', '¿La contabilidad actual sigue igual?']])
    + preguntas(('¿Quién puede firmar?', 'Solo el rol Gerente Financiero. Ni el administrador puede: la clave de firma no se guarda (no repudio).')),
    ancho='1.1fr 1fr'))

# ------------------------------------------------------------------ 12. Informes, auditoría y errores
HOJAS.append(hoja('Requisitos 9, 12 y 13', 'Informes, auditoría y control de errores', '10 + 5 + 3',
    codigo('app/Servicios/InformeResultados.php', '$s = $this->saldos([4, 5, 6, 7]', 8)
    + codigo('app/Servicios/InformeBalance.php', '$s = $this->saldos([1, 2, 3]', 8)
    + codigo('app/Modelos/Auditoria.php', '$autor ??= Sesion::usuario()', 16),
    tabla(['Informe', 'Clases', 'Fórmula'], [
        ['Estado de Resultados', '4, 5, 6, 7', 'Ingresos − costos − gastos = utilidad neta'],
        ['Balance General', '1, 2, 3', 'Activo = Pasivo + Patrimonio']])
    + tabla(['Bitácora <code>audit_logs</code>', 'Guarda'], [
        ['<code>table_name</code>, <code>record_id</code>', 'Qué se tocó'], ['<code>action</code>', 'INSERT, UPDATE, DELETE, AUTHORIZE…'],
        ['<code>user_id</code>, <code>created_at</code>, <code>ip_address</code>', 'Quién, cuándo y desde dónde'],
        ['<code>old_values</code>, <code>new_values</code>', 'Antes y después, en JSON']])
    + tabla(['Error', 'Qué ve la persona'], [
        ['<code>ErrorValidacion</code> / <code>ReglaNegocio</code>', 'El aviso exacto en el formulario'],
        ['<code>AccesoDenegado</code> / <code>NoEncontrado</code>', 'Página 403 o 404'],
        ['Cualquier otro', 'Mensaje amable + código de referencia; el detalle queda en el registro']])
    + preguntas(('¿Se puede borrar la bitácora?', 'No: disparadores lo impiden y cada registro lleva el sello del anterior (cadena). «Comprobar integridad» lo revisa.'))))

# ------------------------------------------------------------------ 13. Página pública + chuleta
HOJAS.append({'criterio': 'Requisito 12 · Para la defensa', 'titulo': 'Página pública y preguntas rápidas', 'puntos': '5',
    'cuerpo': '<div class="cols" style="grid-template-columns:.8fr 1.2fr"><div class="pila">'
    + foto('11_1_publica_recorte', 'Página pública: importancia, bondades y valor estratégico.')
    + tabla(['Lo pedido', 'En <code>app/Vistas/publico/inicio.php</code>'], [
        ['Importancia de registrar', 'sección <code>importancia</code>'], ['Bondades', 'sección <code>bondades</code>'],
        ['Valor estratégico', 'sección <code>valor</code>'], ['Verificar un informe', '<code>?r=verificar</code> (QR o subir PDF)']])
    + '</div><div class="pila">'
    + preguntas(
        ('¿Cómo se conecta a la base?', 'Clase <code>Conexion</code> con PDO, Singleton, consultas preparadas (Requisito 10).'),
        ('¿Cómo guardan las contraseñas?', 'Hash Argon2id con <code>password_hash</code>; se comparan con <code>password_verify</code>.'),
        ('¿Qué pasa si pego un enlace sin permiso?', 'El enrutador revisa el permiso en el servidor y responde 403.'),
        ('¿Qué protege el token CSRF?', 'Que otra página envíe formularios a tu nombre.'),
        ('¿Dónde sanitizan y validan?', '<code>Sanitizador</code> y <code>Validador</code> en <code>app/Seguridad</code>.'),
        ('¿Cómo saben que un informe fue alterado?', 'Se recalcula y se compara con lo firmado: firma, sello del registro, huella del PDF y datos.'),
        ('¿Qué hace OpenSSL y qué hace TCPDF?', 'OpenSSL crea las llaves y firma; TCPDF dibuja el PDF/A e incrusta la firma.'),
        ('¿Por qué no se borran usuarios ni asientos?', 'Para no perder el rastro: se desactivan o se anulan.'),
        ('¿Hay CSS propio?', 'Sí: <code>assets/css/estilo.css</code> (sin CSS se restan 30 puntos).'))
    + '<div class="porque"><h3>Demostración en una línea</h3><p>Registrar asiento → solicitar cierre → firmar como gerente → verificar con QR → cambiar un dato → «No confiable» → mostrar la auditoría.</p></div>'
    + '</div></div>'})

# ------------------------------------------------------------------ Armado
mapa = [
    ['1 · Login', '2', 'Login, contraseñas y doble factor', 8], ['2 · Usuarios', '5', 'Tu recorrido II · Usuarios, Diario y Catálogo', '4, 11'],
    ['3 · Diario General', '3', 'Usuarios, Diario General y Catálogo', 11], ['4 · Catálogo', '5', 'Usuarios, Diario General y Catálogo', 11],
    ['5 · Roles', '3', 'Rutas · Permisos', '5, 9'], ['6 · Cierre confiable', '5', 'Cierre, firma digital y PDF/A', 12],
    ['8 · TCPDF + OpenSSL (PDF/A)', '7', 'Cierre, firma digital y PDF/A', 12], ['9 · Resultados y Balance', '10', 'Informes, auditoría y errores', 13],
    ['10 · Conexión con una clase', '2', 'Cómo se conecta la base de datos', 7], ['11 y 14 · Sanitizar y validar', '4', 'Permisos, CSRF, sanitizar y validar', 9],
    ['12 · Trazabilidad', '5', 'Informes, auditoría y errores', 13], ['12 · Página pública', '5', 'Página pública', 14],
    ['13 · Control de errores', '3', 'Informes, auditoría y errores', 13], ['15 · Contratos (interfaces)', '5', 'Contratos', 10],
    ['MVC (hoja principal)', '0.05', 'Cómo viaja una petición', 6]]
portada = ('<section class="hoja portada"><header><div><span class="num">NEXUM · Guía de estudio · Rol administrador</span>'
           '<h1>Cómo funciona la app<br>y <em>qué explicar del código</em></h1></div>'
           '<p>César Campbell · Jennifer Yau · Joshua Reyes · Víctor Flavio<br>Desarrollo Web · UTP · 1S3122</p></header>'
           '<div class="cols" style="grid-template-columns:1.5fr 1fr"><div class="pila">'
           + tabla(['Requisito de la rúbrica', 'Pts', 'Dónde se explica', 'Pág.'], mapa)
           + '</div><div class="pila">'
           + lista('Cómo usar esta guía', [
               'Páginas 2 a 4: cómo se usa la app como <b>administrador</b>.',
               'Página 5: todas las <b>rutas</b> y el requisito que cumple cada una.',
               'Páginas 6 a 13: el <b>código</b> que la profesora puede pedir, con archivo y número de línea reales.',
               'Página 14: <b>preguntas rápidas</b> para la defensa.'])
           + '<div class="porque"><h3>Consejo</h3><p>Ten abierto el proyecto en VS Code. Cuando pregunten «¿dónde está…?», abre el archivo que indica el recuadro morado y ve a la línea.</p></div>'
           + '</div></div></section>')
cuerpo = portada + ''.join(
    f'<section class="hoja"><header><div><span class="num">{h["criterio"]}</span><h2>{h["titulo"]}</h2></div>'
    + (f'<span class="puntos">{h["puntos"]} pts</span>' if h['puntos'] else '')
    + f'</header>{h["cuerpo"]}<span class="pie">{n}</span></section>' for n, h in enumerate(HOJAS, 2))

EXTRA = """
figcaption { font-size: 7.6pt; padding: 1.2mm 2.5mm; border-top: .3mm solid #dcdae0; color: #555; }
.caja p { font-size: 9pt; }
.portada header p { max-width: 125mm; }
"""
(AQUI / 'estudio.html').write_text(
    f'<!DOCTYPE html>\n<html lang="es"><head><meta charset="utf-8"><title>NEXUM · Guía de estudio</title><style>{ESTILO}{EXTRA}</style></head><body>{cuerpo}</body></html>',
    encoding='utf-8')
print(f'{len(HOJAS) + 1} hojas')
