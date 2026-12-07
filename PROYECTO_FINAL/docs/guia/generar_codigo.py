#!/usr/bin/env python3
# Genera docs/guia/codigo.html: la guía del código ordenada por la rúbrica.
# Los fragmentos y sus números de línea se leen del proyecto, así que basta volver a
# ejecutarlo si el código cambia:  python3 docs/guia/generar_codigo.py
import html
import pathlib
import re

RAIZ = pathlib.Path(__file__).resolve().parents[2]
e = html.escape


def codigo(archivo, ancla, cuantas, antes=0):
    """Bloque de código real: desde la línea que contiene el ancla."""
    lineas = (RAIZ / archivo).read_text(encoding='utf-8').split('\n')
    halladas = [i for i, l in enumerate(lineas) if ancla in l]
    assert halladas, f'No se encontró «{ancla}» en {archivo}'
    ini = halladas[0] - antes
    # Los comentarios de estudio (// DRY: / // PDO:) no le quitan líneas al fragmento
    marca = lambda l: re.match(r'\s*(<\?php )?// (DRY|PDO)( \+ DRY)?:', l)
    extra = 0
    while sum(1 for l in lineas[ini:ini + cuantas + extra] if marca(l)) > extra:
        extra += 1
    trozo = lineas[ini:ini + cuantas + extra]
    sangria = min((len(l) - len(l.lstrip()) for l in trozo if l.strip()), default=0)
    filas = ''
    for n, l in enumerate(trozo, ini + 1):
        texto = re.sub(r"('clave' => )'[^']*'", r"\1'••••••'", l[sangria:])  # sin contraseñas en la guía
        nivel = len(texto) - len(texto.lstrip())
        t = e(texto.lstrip(), quote=False)
        t = re.sub(r'((?<![:\'"])//.*$|^\s*--.*$|^/\*\*.*$|^\*.*$)', r'<i>\1</i>', t)
        filas += f'<div class="l"><b>{n}</b><span style="padding-left:{nivel * .55}em">{t or "&nbsp;"}</span></div>'
    rango = f'línea {ini + 1}' if len(trozo) == 1 else f'líneas {ini + 1}–{ini + len(trozo)}'
    return f'<div class="cod"><p>{archivo}<em>{rango}</em></p>{filas}</div>'


def lista(titulo, pasos):
    return f'<div class="caja"><h3>{titulo}</h3><ol>{"".join(f"<li>{p}</li>" for p in pasos)}</ol></div>'


def porque(texto):
    return f'<div class="porque"><h3>Por qué</h3><p>{texto}</p></div>'


def preguntas(*pares):
    return '<div class="preg"><h3>Si preguntan</h3>' + ''.join(f'<p><b>{p}</b>{r}</p>' for p, r in pares) + '</div>'


def flujo(*cajas):
    return '<div class="flujo">' + ''.join(f'<div><b>{t}</b>{d}</div>' for t, d in cajas) + '</div>'


def tabla(cab, filas):
    return ('<table><thead><tr>' + ''.join(f'<th>{c}</th>' for c in cab) + '</tr></thead><tbody>'
            + ''.join('<tr>' + ''.join(f'<td>{c}</td>' for c in f) + '</tr>' for f in filas) + '</tbody></table>')


def hoja(criterio, titulo, puntos, izquierda, derecha, arriba='', ancho='1.75fr 1fr'):
    return {'criterio': criterio, 'titulo': titulo, 'puntos': puntos,
            'cuerpo': f'{arriba}<div class="cols" style="grid-template-columns:{ancho}"><div class="pila">{izquierda}</div><div class="pila">{derecha}</div></div>'}


HOJAS = []

# ---------------------------------------------------------------- MVC
HOJAS.append(hoja('MVC', 'MVC: el recorrido de una petición', '0.05',
    codigo('index.php', '<?php', 5)
    + codigo('app/Core/Enrutador.php', "$ruta = Peticion::get('r', 'inicio');", 21)
    + codigo('app/rutas.php', "'usuarios'            => ['UsuarioControlador'", 3),
    lista('Qué pasa al abrir «Usuarios»', [
        'El navegador pide <code>index.php?r=usuarios</code>.',
        '<code>index.php</code> es la única puerta de entrada.',
        'El enrutador busca la ruta en <code>rutas.php</code>.',
        'Revisa método, token CSRF, sesión y permiso.',
        'Crea el controlador y llama su método.'])
    + porque('Un solo punto de entrada permite aplicar la seguridad en un único lugar: ninguna pantalla puede olvidarla.')
    + preguntas(('¿Usaron un framework?', 'No. MVC propio en PHP.'),
                ('¿Cómo se cargan las clases?', 'Con el autoload de Composer (PSR-4): <code>App\\</code> apunta a <code>app/</code>.')),
    arriba=flujo(('Navegador', '?r=usuarios'), ('Enrutador', 'revisa permisos'), ('Controlador', 'decide'),
                 ('Modelo', 'consulta la base'), ('Vista', 'arma el HTML'))))

HOJAS.append(hoja('MVC', 'MVC: Modelo, Vista y Controlador', '0.05',
    codigo('app/Controladores/UsuarioControlador.php', 'public function index(): void', 7)
    + codigo('app/Modelos/Usuario.php', 'public function listar(string $texto', 14)
    + codigo('app/Vistas/usuarios/index.php', "<?php foreach ($pagina['filas'] as $u): ?>", 5)
    + codigo('app/Core/Vista.php', 'public static function generar', 8),
    tabla(['Capa', 'Carpeta', 'Su trabajo'], [
        ['<b>M</b>odelo', '<code>app/Modelos</code>', 'Opera sobre las tablas.'],
        ['<b>V</b>ista', '<code>app/Vistas</code>', 'Solo muestra. <code>e()</code> escapa el texto.'],
        ['<b>C</b>ontrolador', '<code>app/Controladores</code>', 'Recibe, limpia, valida y elige la vista.'],
        ['Apoyo', '<code>Core · Servicios · Seguridad · Contratos</code>', 'Enrutado, reglas grandes y criptografía.']])
    + porque('Cada cosa en su sitio: se puede cambiar una pantalla sin tocar la base de datos.')
    + preguntas(('¿Qué hace el controlador?', 'Toma la búsqueda, la sanitiza, le pide los datos al modelo y se los pasa a la vista.'),
                ('¿La vista consulta la base?', 'Las pantallas reciben los datos ya listos desde el controlador.'))))

# ---------------------------------------------------------------- Conexión
HOJAS.append(hoja('Requisito 10', 'Cómo se conecta la base de datos', '2',
    codigo('config/config.php', "define('DB_DSN'", 5)
    + codigo('app/Modelos/Conexion.php', 'private function __construct(string $rol)', 16)
    + codigo('app/Modelos/Conexion.php', 'public function ejecutar(string $sql', 14),
    lista('Paso a paso', [
        '<code>config.php</code> guarda la dirección (DSN) y las cuentas.',
        '<code>Conexion::instancia()</code> crea el objeto PDO una sola vez (Singleton).',
        'Los modelos heredan de <code>Modelo</code> y usan esa conexión.',
        'Cada consulta se <b>prepara</b>: primero el SQL, después los datos.'])
    + porque('Los datos nunca se pegan dentro del SQL, así que no hay inyección. Y la cuenta de la aplicación no es root: no puede borrar transacciones ni la bitácora.')
    + codigo('database/database.sql', 'ON balanza_db.transacciones       TO', 1)
    + preguntas(('¿Qué es PDO?', 'La capa de PHP para hablar con bases de datos de forma segura.'),
                ('¿Qué es Singleton?', 'Un patrón que garantiza una sola instancia: aquí, una conexión por cuenta.'),
                ('¿Por qué dos cuentas?', '<code>app</code> opera; <code>lectura</code> solo comprueba duplicados y no ve contraseñas.'))))

# ---------------------------------------------------------------- Firmas
HOJAS.append(hoja('Requisito 8', 'Firmas I: las llaves del gerente', '7',
    codigo('app/Seguridad/GeneradorCertificado.php', "$config = ['private_key_bits'", 12)
    + codigo('app/Seguridad/FirmaRSA.php', 'public function proteger(string $datos): string', 21),
    lista('Cómo nace una firma', [
        'El gerente define una <b>clave de firma</b> en «Mi cuenta».',
        'OpenSSL crea un par de llaves RSA de 3072 bits.',
        'Se genera un certificado X.509 (identifica al gerente).',
        'La llave <b>privada</b> se guarda cifrada con su clave.',
        'Firmar usa la privada; verificar usa el certificado (público).'])
    + porque('La clave de firma no se guarda. Ni la aplicación ni el administrador pueden firmar por el gerente: eso da <b>no repudio</b>.')
    + preguntas(('¿Hash y firma son lo mismo?', 'No. El hash solo resume; la firma usa una llave privada y prueba quién aprobó.'),
                ('¿Por qué el lector dice «emisor desconocido»?', 'El certificado es autofirmado: la firma es válida, pero no la respalda una autoridad.'))))

HOJAS.append(hoja('Requisito 8', 'Firmas II: autorizar y generar el PDF/A', '7',
    codigo('app/Servicios/ServicioCierre.php', '$momento = ahora();', 16)
    + codigo('app/Servicios/GeneradorPDF.php', "$pdf->setSignature($certificado", 6)
    + codigo('app/Servicios/GeneradorPDF.php', '$pdf->setSignatureAppearance', 3)
    + codigo('app/Servicios/DocumentoFinanciero.php', "parent::__construct('P'", 1),
    lista('Por cada uno de los tres informes', [
        'Se arman los datos y se convierten a JSON.',
        '<b>Firma 1:</b> <code>openssl_sign</code> sobre ese JSON.',
        '<b>Firma 2:</b> TCPDF firma el PDF con <code>setSignature</code> (ejemplo 052).',
        'El último <code>1</code> del constructor activa <b>PDF/A</b>.',
        'Se guardan firma, PDF, sus huellas y un sello; queda AUTHORIZE en la bitácora.'])
    + porque('PDF/A es el formato para archivar: el documento se verá igual dentro de años. Firmar también el JSON permite comparar los datos sin abrir el PDF.')
    + preguntas(('¿Dónde aparece TCPDF + OpenSSL?', 'OpenSSL crea llaves y firma; TCPDF dibuja el PDF y le incrusta la firma.'),
                ('¿Por qué todo dentro de una transacción?', 'O se firman los tres informes o ninguno.'))))

HOJAS.append(hoja('Requisito 6', 'Firmas III: saber si ya no es confiable', '5',
    codigo('app/Servicios/ServicioCierre.php', 'public function verificar(array $fila): array', 19)
    + codigo('app/Servicios/ServicioCierre.php', 'private function exigirGerente(): void', 6),
    tabla(['Prueba', 'Pregunta que responde'], [
        ['<code>firma</code>', '¿La firma corresponde a lo firmado?'],
        ['<code>registro</code>', '¿Alguien tocó la fila en la base?'],
        ['<code>archivo</code>', '¿El PDF guardado es el mismo?'],
        ['<code>datos</code>', '¿La contabilidad actual sigue igual?']])
    + lista('El evento de cierre', [
        'El operador <b>solicita</b> el cierre del período.',
        'El <b>Gerente Financiero</b> revisa y autoriza con su clave.',
        'En cada consulta se repiten las cuatro pruebas.',
        'Si una falla: imagen <b>«No confiable»</b> y qué cambió.'])
    + preguntas(('¿Quién puede firmar?', 'Solo el rol Gerente Financiero (<code>exigirGerente</code>).'),
                ('La hoja «Cierre de Operaciones» dice Administrador, ¿por qué el Gerente?', 'Porque el requisito 6 pide el rol del Gerente Financiero.'))))

# ---------------------------------------------------------------- Contratos
HOJAS.append(hoja('Requisito 15', 'Contratos: programación por interfaces', '5',
    codigo('app/Contratos/ServicioCriptografico.php', 'interface ServicioCriptografico', 11)
    + codigo('app/Seguridad/HasheadorBase.php', 'abstract class HasheadorBase', 1)
    + codigo('app/Seguridad/HasheadorBase.php', 'public function proteger(string $datos)', 10)
    + codigo('app/Seguridad/FabricaCriptografica.php', 'public static function hasheador', 14),
    tabla(['Implementa el contrato', 'proteger()', 'verificar()'], [
        ['<code>HasheadorArgon2id</code>', 'Hash de contraseña', 'Compara la contraseña'],
        ['<code>FirmaRSA</code>', 'Firma digital', 'Valida la firma'],
        ['<code>SelloHMAC</code>', 'Sello de un registro', 'Detecta cambios']])
    + porque('La lógica de negocio solo conoce el contrato. Para cambiar de algoritmo se escribe otra clase y se entrega desde la fábrica, sin tocar el resto.')
    + preguntas(('¿Interfaz o clase abstracta?', 'La interfaz dice <i>qué</i> hacer; la abstracta (<code>HasheadorBase</code>) además comparte código.'),
                ('¿Dónde hay polimorfismo?', 'Los tres cumplen los mismos métodos y cada uno los resuelve a su manera.'),
                ('¿Qué patrón es la fábrica?', 'Factory: un solo lugar decide qué clase concreta se usa.'))))

# ---------------------------------------------------------------- Login y roles
HOJAS.append(hoja('Requisito 1', 'Login', '2',
    codigo('app/Servicios/ServicioAcceso.php', 'public function ingresar(string $usuario', 29),
    lista('Orden de las comprobaciones', [
        '¿Está bloqueado por intentos?',
        'Busca el usuario.',
        'Compara la contraseña contra el hash.',
        'Si falla: lo registra y responde un mensaje genérico.',
        'Con segundo paso: pide el código; sin él, entra.'])
    + porque('Argon2id guarda un hash, no la contraseña. El mensaje genérico no revela si el usuario existe.')
    + preguntas(('¿Contra fuerza bruta?', '5 fallos bloquean 15 minutos.'),
                ('¿Cómo funciona el 2FA?', 'Google Authenticator genera un código con un secreto compartido y la hora.'))))

HOJAS.append(hoja('Requisito 5', 'Roles: permisos y alcance', '3',
    codigo('app/Core/Enrutador.php', 'private function exigir(string $ruta', 19)
    + codigo('app/Modelos/Rol.php', 'private function exigirFirmaSoloGerente', 7)
    + codigo('app/Modelos/Usuario.php', "$u['permisos'] = array_column", 7),
    lista('Cómo se arma el permiso', [
        'Un usuario tiene uno o varios roles (<code>usuario_rol</code>).',
        'Cada rol tiene permisos (<code>rol_permiso</code>).',
        'La sesión suma todos sus permisos.',
        'Cada ruta exige uno; si falta: error 403.'])
    + porque('Control total (Administrador) o solo algunos módulos (los demás). Ocultar un botón no basta: se revisa en el servidor.')
    + preguntas(('¿Puede el administrador firmar?', 'No. Solo el rol Gerente puede tener ese permiso.'),
                ('¿Si cambio un rol, cuándo aplica?', 'En la siguiente petición: el usuario se relee de la base.'))))

# ---------------------------------------------------------------- Usuarios, diario, catálogo
HOJAS.append(hoja('Requisito 2', 'Usuarios: altas, actualizaciones y consultas', '5',
    codigo('app/Modelos/Usuario.php', 'public function crear(array $datos', 11)
    + codigo('app/Modelos/Usuario.php', 'public function tieneActividad(int $id): bool', 25),
    tabla(['Lo pedido', 'Método'], [
        ['Altas', '<code>Usuario::crear</code>'], ['Actualizaciones', '<code>Usuario::modificar</code>, <code>cambiarEstado</code>'],
        ['Consultas', '<code>Usuario::listar</code>, <code>conAcceso</code>'], ['No eliminar con actividad', '<code>tieneActividad</code>, <code>eliminar</code>']])
    + porque('Borrar a quien ya hizo algo rompería el rastro: sus asientos quedarían sin autor. Por eso se desactiva.')
    + preguntas(('¿Entonces nunca se elimina?', 'Solo si no tiene registros ni actividad.'),
                ('¿Y las llaves foráneas?', 'También lo impiden desde la base.'))))

HOJAS.append(hoja('Requisito 3', 'Diario General', '3',
    codigo('app/Modelos/Transaccion.php', 'public function registrar(array $datos', 11)
    + codigo('app/Modelos/Transaccion.php', 'public function anular(int $id', 10)
    + codigo('app/Modelos/Transaccion.php', '$debe += centavos', 6)
    + codigo('database/database.sql', 'CREATE TRIGGER transacciones_sin_borrado', 2),
    tabla(['Lo pedido', 'Cómo'], [
        ['CRUD', 'Registrar, consultar, corregir y anular'],
        ['Quién registra', '<code>usuario_id</code>'],
        ['No se eliminan', 'No hay opción y un disparador lo impide'],
        ['Se pueden anular', 'Cambia el estado y guarda quién, cuándo y por qué']])
    + porque('<b>Partida doble:</b> Debe = Haber. Se suma en centavos (enteros) para no perder precisión con decimales.')
    + preguntas(('¿Dónde está la «D» del CRUD?', 'Es la anulación: la rúbrica prohíbe eliminar.'),
                ('¿Una anulada suma?', 'No. Los informes solo suman las registradas.'))))

HOJAS.append(hoja('Requisito 4', 'Catálogo de cuentas', '5',
    codigo('app/Modelos/Cuenta.php', "$datos['clase'] = (int) $codigo[0];", 1)
    + codigo('app/Modelos/Cuenta.php', "$this->db->actualizar(self::TABLA, $datos + ['actualizado_por'", 8, antes=1)
    + codigo('app/Modelos/Cuenta.php', 'public function eliminar(int $id): void', 11),
    tabla(['Lo pedido', 'Cómo'], [
        ['Crear / modificar', '<code>Cuenta::guardar</code>'], ['Consultar', '<code>Cuenta::listar</code>'],
        ['Eliminar', 'Solo sin movimientos ni subcuentas'],
        ['Quién y cuándo', '<code>creado_por</code>, <code>creado_en</code>, <code>actualizado_por</code>, <code>actualizado_en</code>']])
    + porque('El primer dígito del código es la clase (1 a 7) y decide en qué informe aparece.')
    + preguntas(('¿Cómo funciona sin recargar?', 'JavaScript usa <code>fetch</code> y el controlador responde JSON (<code>assets/js/cuentas.js</code>).'),
                ('¿Cuenta de grupo?', 'Agrupa subcuentas y no recibe movimientos.'))))

# ---------------------------------------------------------------- Sanitizar y validar
HOJAS.append(hoja('Requisitos 11 y 14', 'Sanitizar y validar', '2 + 2',
    codigo('app/Seguridad/Sanitizador.php', 'public static function texto', 7)
    + codigo('app/Seguridad/Validador.php', 'public function claveSegura', 7)
    + codigo('app/Seguridad/Validador.php', 'public function si(bool $condicion', 7)
    + codigo('app/Controladores/UsuarioControlador.php', '$v = (new Validador())', 9),
    tabla(['', 'Sanitizar', 'Validar'], [
        ['Qué hace', 'Limpia el dato', 'Comprueba reglas'],
        ['Clase', '<code>Sanitizador</code>', '<code>Validador</code>'],
        ['Ejemplo', 'Quita etiquetas <code>&lt;script&gt;</code>', '¿El correo tiene formato válido?'],
        ['Si falla', 'Devuelve el dato limpio', 'Junta los errores y avisa']])
    + porque('Primero se limpia y luego se revisa. Las reglas se encadenan y <code>exigir()</code> muestra todos los errores juntos.')
    + preguntas(('¿Basta validar en el navegador?', 'No: se puede saltar. La validación real está en el servidor.'))))

# ---------------------------------------------------------------- Informes
HOJAS.append(hoja('Requisito 9', 'Estado de Resultados y Balance General', '5 + 5',
    codigo('app/Servicios/InformeResultados.php', '$s = $this->saldos([4, 5, 6, 7]', 12)
    + codigo('app/Servicios/InformeBalance.php', '$s = $this->saldos([1, 2, 3]', 12)
    + codigo('app/Servicios/InformeFinanciero.php', '$filas = $this->db->todos(', 8),
    tabla(['Informe', 'Clases', 'Fórmula'], [
        ['Resultados (un período)', '4, 5, 6, 7', 'Ingresos − costos − gastos ± otros = utilidad neta'],
        ['Balance (una fecha)', '1, 2, 3', 'Activo = Pasivo + Patrimonio']])
    + porque('Los dos heredan de <code>InformeFinanciero</code>: comparten la consulta y cada uno define sus datos.')
    + preguntas(('El balance pide clases 1 a 3, ¿por qué consulta 4 a 7?', 'Solo para la línea «resultado del ejercicio» dentro del patrimonio: es la ganancia aún no trasladada y sin ella la ecuación no cuadra.'),
                ('¿Por qué signo −1?', 'Ingresos, pasivo y patrimonio son de naturaleza acreedora: se invierte para mostrarlos en positivo.'))))

# ---------------------------------------------------------------- Trazabilidad y errores
HOJAS.append(hoja('Requisito 12', 'Trazabilidad: tabla de auditoría', '5',
    codigo('app/Modelos/Auditoria.php', '$autor ??= Sesion::usuario()', 21)
    + codigo('database/database.sql', 'CREATE TRIGGER audit_logs_sin_cambios', 4),
    tabla(['Columna (hoja «Trazabilidad»)', 'Guarda'], [
        ['<code>id</code>', 'Número del registro'], ['<code>table_name</code>, <code>record_id</code>', 'Qué se tocó'],
        ['<code>action</code>', 'INSERT, UPDATE, DELETE, AUTHORIZE…'], ['<code>user_id</code>', 'Quién'],
        ['<code>created_at</code>', 'Cuándo'], ['<code>ip_address</code>', 'Desde dónde'],
        ['<code>old_values</code>, <code>new_values</code>', 'Antes y después, en JSON']])
    + porque('Una tabla independiente guarda la historia completa, no solo el estado actual.')
    + preguntas(('¿Qué es la cadena de sellos?', 'Cada registro incluye el sello del anterior: si alguien edita o borra uno, la comprobación lo descubre.'),
                ('¿Se puede borrar?', 'La base lo impide con disparadores y la cuenta de la app no tiene ese permiso.'))))

HOJAS.append(hoja('Requisito 13', 'Control de errores', '3',
    codigo('app/Core/ManejadorErrores.php', 'set_error_handler(', 12)
    + codigo('app/Core/ManejadorErrores.php', 'if ($error instanceof ErrorAplicacion) {', 12),
    lista('Qué se atrapa', [
        'Advertencias de PHP, convertidas en excepciones.',
        'Excepciones no capturadas.',
        'Errores fatales al terminar la ejecución.'])
    + tabla(['Excepción', 'Cuándo'], [
        ['<code>ErrorValidacion</code>', 'Un dato no cumple'], ['<code>ReglaNegocio</code>', 'La acción no está permitida'],
        ['<code>AccesoDenegado</code>', 'Sin permiso (403)'], ['<code>NoEncontrado</code>', 'No existe (404)'],
        ['<code>SolicitudInvalida</code>', 'Token vencido o inválido']])
    + porque('La persona ve un mensaje claro y un código de referencia; el detalle técnico queda en el registro del servidor.')))

# ---------------------------------------------------------------- Página pública y entregables
HOJAS.append(hoja('Requisito 12 · Página pública', 'Página pública', '5',
    '<figure><img src="img/publica.png" alt=""></figure>'
    + codigo('app/rutas.php', "'inicio'    => ['PublicoControlador'", 1),
    tabla(['Lo pedido', 'En <code>app/Vistas/publico/inicio.php</code>'], [
        ['Importancia', 'sección <code>importancia</code>, línea 25'],
        ['Bondades', 'sección <code>bondades</code>, línea 36'],
        ['Valor estratégico', 'sección <code>valor</code>, línea 48']])
    + porque('Es la única parte informativa sin cuenta: la ruta está marcada como <code>publico</code>.')
    + preguntas(('¿Hay CSS?', 'Sí: <code>assets/css/estilo.css</code>, propio, con la paleta de Brave. Sin CSS la hoja resta 30.'))))

HOJAS.append({'criterio': 'Hoja principal', 'titulo': 'Entregables', 'puntos': 'UML 0.1 · GitHub 0.1 · Video 0.03',
    'cuerpo': '<div class="cols" style="grid-template-columns:1.25fr 1fr"><div class="pila">'
    + tabla(['Hoja «Documentación UML» (puntos)', 'En Documentacion_Sistema_Financiero.pdf'], [
        ['Requisitos de hardware, software, instalación, funcionales, no funcionales, rendimiento, lógicos, restricciones, atributos (4)', 'Páginas 3 a 5'],
        ['Modelado funcional: casos de uso y descripción textual (4)', 'Páginas 6 a 10'],
        ['Modelo estructural: clases del negocio con relaciones y componentes (4)', 'Páginas 11 a 15'],
        ['Modelo dinámico: actividad, estados y secuencia (4)', 'Páginas 16 a 23'],
        ['Base de datos: entidad-relación, diccionario y script (4)', 'Páginas 24 a 41']])
    + tabla(['Hoja principal (puntaje)', 'Dónde'], [
        ['URL de GitHub en el proyecto, resumen de requisitos y base de datos (0.1)', '<code>config.php</code> (REPO_URL), pie de la página pública, <code>README.md</code>, <code>database/</code>'],
        ['Video explicando el proyecto (0.03)', '<code>docs/video/Video_NEXUM.mp4</code>'],
        ['MVC (0.05)', '<code>app/Modelos</code>, <code>app/Vistas</code>, <code>app/Controladores</code>'],
        ['Cumplir los requisitos (0.64)', 'Las páginas anteriores'],
        ['Revisión preliminar (0.1)', 'La define la profesora']])
    + '</div><div class="pila">'
    + tabla(['Hoja «Cierre de Operaciones»', 'En el código'], [
        ['1. Solicitud: «listo para cierre»', '<code>ServicioCierre::solicitar</code>'],
        ['2. JSON con el resumen', '<code>InformeFinanciero::canonico</code>'],
        ['3. Autorización y firma con llave privada', '<code>ServicioCierre::autorizar</code>'],
        ['4. Log en audit_logs y firma guardada', 'tablas <code>audit_logs</code> e <code>informes</code>']])
    + '<div class="porque"><h3>La demostración en una línea</h3><p>Registrar asiento → solicitar cierre → firmar como gerente → verificar con QR → cambiar un dato → «No confiable» → mostrar la auditoría.</p></div>'
    + '<div class="preg"><h3>Antes de exponer</h3><p><b>Abran los archivos</b>Cada integrante debe poder abrir su archivo y señalar las líneas de su criterio.</p></div>'
    + '</div></div>'})

# ---------------------------------------------------------------- Armado
filas = {}
for n, h in enumerate(HOJAS, 2):
    clave = (h['criterio'], h['puntos'])
    filas.setdefault(clave, [h['titulo'], []])[1].append(n)
mapa = [[c, t, p, ', '.join(map(str, pags))] for (c, p), (t, pags) in filas.items()]
mapa[0][1] = 'Modelo, Vista y Controlador'
for m in mapa:
    if m[0] == 'Requisito 8':
        m[1] = 'Firmas y PDF/A con TCPDF + OpenSSL'

portada = ('<section class="hoja portada"><header><div><span class="num">NEXUM · Guía del código</span>'
           '<h1>Qué evalúa la rúbrica<br>y <em>dónde está en el código</em></h1></div>'
           '<p>Cada página: el fragmento real con sus líneas, cómo funciona, por qué se hizo así y qué pueden preguntar.</p></header>'
           + tabla(['Criterio', 'Tema', 'Puntos', 'Página'], mapa)
           + '</section>')
cuerpo = portada + ''.join(
    f'<section class="hoja"><header><div><span class="num">{h["criterio"]}</span><h2>{h["titulo"]}</h2></div>'
    f'<span class="puntos">{h["puntos"]} {"pts" if h["criterio"].startswith("Requisito") else ""}</span></header>'
    f'{h["cuerpo"]}<span class="pie">{n}</span></section>' for n, h in enumerate(HOJAS, 2))

ESTILO = """
@font-face { font-family: 'Inter'; src: url('../../assets/fonts/Inter-Regular.ttf'); font-weight: 400; }
@font-face { font-family: 'Inter'; src: url('../../assets/fonts/Inter-SemiBold.ttf'); font-weight: 600; }
@font-face { font-family: 'Inter'; src: url('../../assets/fonts/Inter-Bold.ttf'); font-weight: 700; }
@font-face { font-family: 'Inter Display'; src: url('../../assets/fonts/InterDisplay-ExtraBold.ttf'); font-weight: 800; }
:root { --naranja: #FB542B; --claro: #FF7654; --morado: #5B2D90; --oscuro: #212529; --gris: #F1F1F1; --texto: #3F3F3F; }
@page { size: A4 landscape; margin: 0; }
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Inter', sans-serif; color: var(--texto); font-size: 9.8pt; line-height: 1.38; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.hoja { width: 297mm; height: 210mm; padding: 9mm 11mm 8mm; background: var(--gris); position: relative; overflow: hidden; break-after: page; display: flex; flex-direction: column; gap: 4mm; }
h1, h2, h3 { font-family: 'Inter Display', sans-serif; font-weight: 800; color: var(--oscuro); letter-spacing: -.01em; line-height: 1.1; }
h1 { font-size: 27pt; } h1 em { font-style: normal; color: var(--morado); }
h2 { font-size: 19pt; } h3 { font-size: 10.5pt; margin-bottom: 1.5mm; }
header { display: flex; justify-content: space-between; align-items: flex-end; gap: 8mm; border-bottom: .8mm solid var(--oscuro); padding-bottom: 2.5mm; position: relative; }
header::after { content: ''; position: absolute; left: 0; bottom: -.8mm; width: 34mm; height: .8mm; background: var(--naranja); }
.num { display: block; font-size: 7.5pt; font-weight: 700; letter-spacing: .18em; text-transform: uppercase; color: var(--morado); margin-bottom: 1mm; }
.puntos { background: var(--naranja); color: #fff; border: .45mm solid var(--oscuro); border-radius: 2mm; padding: 1.5mm 4mm; font-weight: 700; font-size: 11pt; box-shadow: 1.2mm 1.2mm 0 var(--oscuro); white-space: nowrap; }
.pie { position: absolute; right: 11mm; bottom: 2.6mm; font-size: 7pt; color: #8a8a92; }
.cols { display: grid; gap: 5mm; align-items: start; min-height: 0; }
.pila { display: flex; flex-direction: column; gap: 3mm; min-width: 0; }
.cod { background: var(--oscuro); color: #f1f1f4; border-radius: 2mm; overflow: hidden; box-shadow: 1.2mm 1.2mm 0 var(--morado); padding-bottom: 1.2mm; }
.cod p { background: var(--morado); color: #fff; font-weight: 700; font-size: 8pt; padding: 1mm 3mm; margin-bottom: 1mm; display: flex; justify-content: space-between; }
.cod p em { font-style: normal; color: #ffd2c6; }
.l { display: grid; grid-template-columns: 8.5mm 1fr; font-family: 'JetBrains Mono', 'Fira Code', 'DejaVu Sans Mono', monospace; font-size: 7.35pt; line-height: 1.36; }
.l b { color: var(--claro); text-align: right; padding-right: 2mm; font-weight: 400; opacity: .8; }
.l span { white-space: pre-wrap; overflow-wrap: anywhere; padding-right: 2mm; }
.l i { font-style: normal; color: #9aa0ad; }
.caja, .porque, .preg { border-radius: 2mm; padding: 3mm 4mm; }
.caja { background: #fff; border: .4mm solid var(--oscuro); }
.caja ol { padding-left: 4.5mm; } .caja li::marker { color: var(--naranja); font-weight: 700; }
.porque { background: var(--morado); color: #fff; } .porque h3 { color: #fff; }
.preg { background: #fff; border: .45mm dashed var(--oscuro); border-left: 2mm solid var(--naranja); }
.preg p + p { margin-top: 1.8mm; } .preg b { display: block; color: var(--oscuro); }
code { font-family: 'JetBrains Mono', 'DejaVu Sans Mono', monospace; font-size: .86em; color: var(--morado); overflow-wrap: anywhere; }
.porque code { color: #fff; }
table { width: 100%; border-collapse: collapse; background: #fff; border: .4mm solid var(--oscuro); font-size: 8.8pt; }
th { background: var(--oscuro); color: #fff; text-align: left; padding: 1.4mm 2.5mm; font-size: 7.2pt; letter-spacing: .08em; text-transform: uppercase; }
th code { color: #fff; }
td { padding: 1.4mm 2.5mm; border-top: .25mm solid #dcdae0; vertical-align: top; }
.flujo { display: grid; grid-template-columns: repeat(5, 1fr); gap: 6mm; }
.flujo div { background: #fff; border: .4mm solid var(--oscuro); border-radius: 2mm; padding: 2mm 3mm; text-align: center; position: relative; box-shadow: 1.2mm 1.2mm 0 var(--naranja); font-size: 8.5pt; }
.flujo b { display: block; color: var(--oscuro); font-size: 10pt; }
.flujo div:not(:last-child)::after { content: '→'; position: absolute; right: -5.4mm; top: 25%; color: var(--morado); font-weight: 700; font-size: 13pt; }
figure { border: .45mm solid var(--oscuro); border-radius: 2mm; overflow: hidden; box-shadow: 1.2mm 1.2mm 0 var(--oscuro); background: #fff; }
figure img { display: block; width: 100%; }
.portada { gap: 5mm; padding-top: 13mm; }
.portada header p { max-width: 90mm; text-align: right; font-weight: 600; }
.portada table { font-size: 9.6pt; } .portada td { padding: 1.75mm 3mm; }
.portada td:first-child { font-weight: 700; color: var(--oscuro); } .portada td:nth-child(3) { font-weight: 700; color: var(--naranja); }
"""

(RAIZ / 'docs/guia/codigo.html').write_text(
    f'<!DOCTYPE html>\n<html lang="es"><head><meta charset="utf-8"><title>NEXUM · Guía del código</title><style>{ESTILO}</style></head><body>{cuerpo}</body></html>',
    encoding='utf-8')
print(f'{len(HOJAS) + 1} hojas')
