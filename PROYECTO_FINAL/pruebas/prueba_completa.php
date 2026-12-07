<?php
// pruebas/prueba_completa.php - Prueba de punta a punta por HTTP.
//
// ATENCIÓN: modifica datos. Úsala sobre una base recién creada con database/database.sql
// y vuelve a ejecutar ese script al terminar.
//
//   php pruebas/prueba_completa.php [url_base] [dsn_admin] [usuario_admin] [clave_admin]
//   php pruebas/prueba_completa.php http://127.0.0.1:8099/ "mysql:unix_socket=/ruta/m.sock;dbname=balanza_db" root ""

if (PHP_SAPI !== 'cli') {
    exit('Solo por consola.');
}
require __DIR__ . '/../vendor/autoload.php';

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8099/', '/') . '/';
$admin = new PDO($argv[2] ?? 'mysql:host=localhost;dbname=balanza_db', $argv[3] ?? 'root', $argv[4] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$salida = getenv('SALIDA_PDF') ?: sys_get_temp_dir();

final class Navegador
{
    private string $galletas;
    public int $estado = 0;
    public string $cuerpo = '';
    public string $url = '';

    public function __construct(private string $base)
    {
        $this->galletas = tempnam(sys_get_temp_dir(), 'bz');
    }

    public function ir(string $ruta, ?array $post = null, array $cabeceras = []): self
    {
        $c = curl_init($this->base . 'index.php?r=' . $ruta);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_COOKIEJAR => $this->galletas, CURLOPT_COOKIEFILE => $this->galletas, CURLOPT_HTTPHEADER => $cabeceras]);
        if ($post !== null) {
            $archivo = array_filter($post, fn($v) => $v instanceof CURLFile);
            curl_setopt($c, CURLOPT_POSTFIELDS, $archivo ? $post : http_build_query($post));
        }
        $this->cuerpo = (string) curl_exec($c);
        $this->estado = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $this->url = (string) curl_getinfo($c, CURLINFO_EFFECTIVE_URL);
        $cookie = $c; unset($c, $cookie);
        return $this;
    }

    public function token(): string
    {
        preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $this->cuerpo, $m);
        return $m[1] ?? '';
    }

    // POST con el token de la página $desde
    public function enviar(string $desde, string $ruta, array $datos = []): self
    {
        $token = $this->ir($desde)->token();
        return $this->ir($ruta, ['csrf_token' => $token] + $datos);
    }

    public function json(string $ruta, ?array $post = null): array
    {
        $cab = ['Accept: application/json'];
        if ($post !== null) {
            $cab[] = 'X-CSRF-Token: ' . $this->ir('panel')->token();
        }
        return json_decode($this->ir($ruta, $post, $cab)->cuerpo, true) ?? ['success' => false, 'message' => $this->cuerpo];
    }

    public function tiene(string $texto): bool
    {
        return str_contains(html_entity_decode($this->cuerpo, ENT_QUOTES), $texto);
    }
}

$total = $fallos = 0;
function probar(string $nombre, bool $ok, string $detalle = ''): void
{
    global $total, $fallos;
    $total++;
    if (!$ok) {
        $fallos++;
    }
    echo ($ok ? '  OK    ' : '  FALLA ') . $nombre . (!$ok && $detalle ? "\n        " . mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($detalle))), 0, 400) : '') . "\n";
}
function entrar(string $base, string $usuario, string $clave): Navegador
{
    $n = new Navegador($base);
    $n->enviar('acceso', 'acceso', ['usuario' => $usuario, 'clave' => $clave]);
    return $n;
}
$dato = fn(string $sql) => $admin->query($sql)->fetchColumn();

echo "1. Página pública y control de acceso\n";
$anon = new Navegador($base);
probar('La página pública carga', $anon->ir('inicio')->estado === 200 && $anon->tiene('Bondades') && $anon->tiene('Valor estratégico'), $anon->cuerpo);
probar('Sin sesión, el panel manda al acceso', str_contains($anon->ir('panel')->url, 'r=acceso'));
probar('Ruta inexistente: 404', $anon->ir('no.existe')->estado === 404);
probar('POST sin token CSRF se rechaza', $anon->ir('acceso', ['usuario' => 'admin', 'clave' => 'x'])->estado === 419);
$malo = entrar($base, 'admin', 'incorrecta');
probar('Contraseña incorrecta', $malo->tiene('Usuario o contraseña incorrectos'), $malo->cuerpo);
$sqli = entrar($base, "admin' OR '1'='1", 'x');
probar('Inyección SQL en el login no entra', $sqli->tiene('incorrectos'));

$adm = entrar($base, 'admin', 'Admin#2026Utp');
probar('Administrador entra', $adm->tiene('Hola, Ana'), $adm->cuerpo);
$ger = entrar($base, 'gerente', 'Gerente#2026Utp');
$con = entrar($base, 'contador', 'Contador#2026Utp');
$ope = entrar($base, 'operador', 'Operador#2026Utp');
$aud = entrar($base, 'auditor', 'Auditor#2026Utp');
probar('Entran los otros cuatro roles', $ger->tiene('Hola, Gabriel') && $con->tiene('Hola, Carla') && $ope->tiene('Hola, Omar') && $aud->tiene('Hola, Lucía'));

echo "2. Roles y permisos\n";
probar('Operador no ve usuarios (403)', $ope->ir('usuarios')->estado === 403);
probar('Operador no ve la auditoría (403)', $ope->ir('auditoria')->estado === 403);
probar('Auditor no puede crear asientos (403)', $aud->ir('diario.nuevo')->estado === 403);
probar('Gerente no administra roles (403)', $ger->ir('roles')->estado === 403);
foreach (['panel', 'usuarios', 'usuarios.nuevo', 'usuarios.ver&id=3', 'usuarios.editar&id=3', 'roles', 'roles.form', 'roles.form&id=3', 'cuentas', 'diario', 'diario.ver&id=1',
          'diario.nuevo', 'diario.editar&id=19', 'informes', 'informes&tipo=balance', 'informes&tipo=diario', 'cierres', 'auditoria', 'perfil', 'perfil.segundopaso'] as $r) {
    probar("Pantalla $r", $adm->ir($r)->estado === 200 && !$adm->tiene('Algo no salió bien'), $adm->cuerpo);
}
$adm->enviar('roles.form', 'roles.form', ['nombre' => 'Intruso', 'descripcion' => 'Intenta firmar sin ser gerente', 'activo' => '1', 'permisos' => ['17']]);
probar('Solo el rol Gerente puede tener la firma', $adm->tiene('únicamente al rol Gerente Financiero'), $adm->cuerpo);
$adm->enviar('roles.form', 'roles.form', ['nombre' => 'Consulta contable', 'descripcion' => 'Solo consulta informes', 'activo' => '1', 'permisos' => ['14']]);
probar('Alta de un rol nuevo', $adm->tiene('Rol guardado'), $adm->cuerpo);

echo "3. Usuarios administrativos\n";
$nuevo = ['nombre' => 'Pedro', 'apellido' => 'Sánchez', 'usuario' => 'psanchez', 'correo' => 'pedro@nexum.test', 'clave' => 'Temporal#2026', 'roles' => ['4']];
$adm->enviar('usuarios.nuevo', 'usuarios.nuevo', $nuevo);
probar('Alta de usuario', $adm->tiene('Usuario creado'), $adm->cuerpo);
$idNuevo = (int) $dato("SELECT id FROM usuarios WHERE usuario='psanchez'");
probar('La clave se guarda como hash Argon2id', str_starts_with((string) $dato("SELECT clave_hash FROM usuarios WHERE id=$idNuevo"), '$argon2id$'));
$adm->enviar('usuarios.nuevo', 'usuarios.nuevo', $nuevo);
probar('No permite usuario ni correo repetidos', $adm->tiene('Ese usuario ya existe') && $adm->tiene('Ese correo ya está registrado'), $adm->cuerpo);
$adm->enviar('usuarios.nuevo', 'usuarios.nuevo', ['clave' => 'corta', 'usuario' => 'otro1', 'correo' => 'malo'] + $nuevo);
probar('Valida clave débil y correo', $adm->tiene('Mínimo 10 caracteres') && $adm->tiene('formato válido'), $adm->cuerpo);
$adm->enviar("usuarios.editar&id=$idNuevo", "usuarios.editar&id=$idNuevo", ['nombre' => 'Pedro <script>alert(1)</script>', 'apellido' => 'Sánchez', 'correo' => 'pedro2@nexum.test', 'roles' => ['4']]);
probar('Actualización con saneamiento (sin etiquetas)', $adm->tiene('Usuario actualizado') && !str_contains((string) $dato("SELECT nombre FROM usuarios WHERE id=$idNuevo"), '<'), $adm->cuerpo);
$pedro = entrar($base, 'psanchez', 'Temporal#2026');
probar('Usuario nuevo debe cambiar la clave', str_contains($pedro->url, 'r=perfil') && str_contains($pedro->ir('diario')->url, 'r=perfil'));
$adm->enviar("usuarios.ver&id=$idNuevo", 'usuarios.eliminar', ['id' => $idNuevo]);
probar('Con actividad no se elimina', $adm->tiene('no se elimina') && $dato("SELECT COUNT(*) FROM usuarios WHERE id=$idNuevo") == 1, $adm->cuerpo);
$adm->enviar("usuarios.ver&id=$idNuevo", 'usuarios.estado', ['id' => $idNuevo, 'activo' => '0']);
probar('Desactivar usuario', $dato("SELECT activo FROM usuarios WHERE id=$idNuevo") == 0, $adm->cuerpo);
probar('La sesión del desactivado se corta', str_contains($pedro->ir('panel')->url, 'r=acceso'));
$adm->enviar('usuarios.nuevo', 'usuarios.nuevo', ['usuario' => 'borrable', 'correo' => 'borrable@nexum.test'] + $nuevo);
$idB = (int) $dato("SELECT id FROM usuarios WHERE usuario='borrable'");
$adm->enviar("usuarios.ver&id=$idB", 'usuarios.eliminar', ['id' => $idB]);
probar('Sin actividad sí se puede eliminar', $dato("SELECT COUNT(*) FROM usuarios WHERE id=$idB") == 0, $adm->cuerpo);
$adm->enviar('usuarios.ver&id=1', 'usuarios.estado', ['id' => 1, 'activo' => '0']);
probar('No puede desactivarse a sí mismo', $dato('SELECT activo FROM usuarios WHERE id=1') == 1);
for ($i = 0; $i < 5; $i++) {
    entrar($base, 'borrable2', 'x');
}
probar('Bloqueo tras 5 intentos fallidos', entrar($base, 'borrable2', 'x')->tiene('Demasiados intentos'));

echo "4. Catálogo de cuentas (fetch + JSON)\n";
$cuenta = ['codigo' => '6.1.05', 'nombre' => 'Papelería y útiles', 'naturaleza' => 'deudora', 'acepta_movimientos' => '1', 'activa' => '1'];
$r = $con->json('cuentas.crear', $cuenta);
probar('Crear cuenta', $r['success'] === true, json_encode($r));
$idC = (int) $dato("SELECT id FROM cuentas WHERE codigo='6.1.05'");
probar('Guarda quién y cuándo', $dato("SELECT creado_por FROM cuentas WHERE id=$idC") == 3 && $dato("SELECT creado_en FROM cuentas WHERE id=$idC") !== null);
probar('Código repetido', isset($con->json('cuentas.crear', $cuenta)['errors']['codigo']));
probar('Código sin cuenta de grupo', isset($con->json('cuentas.crear', ['codigo' => '6.9.01'] + $cuenta)['errors']['codigo']));
probar('Código de clase inválida', isset($con->json('cuentas.crear', ['codigo' => '9.1'] + $cuenta)['errors']['codigo']));
probar('Modificar cuenta', $con->json('cuentas.editar', ['id' => $idC, 'nombre' => 'Papelería'] + $cuenta)['success'] === true);
$r = $con->json('cuentas.lista&q=Papel');
probar('Consultar catálogo', $r['success'] && count($r['filas']) === 1 && $r['filas'][0]['editor'] === 'contador', json_encode($r));
probar('Comprobar código en vivo', $con->json('cuentas.disponible&valor=1.1.01')['disponible'] === false);
probar('No elimina cuenta con movimientos', $con->json('cuentas.eliminar', ['id' => 4])['success'] === false);
probar('Elimina cuenta sin movimientos', $con->json('cuentas.eliminar', ['id' => $idC])['success'] === true);
probar('Operador no crea cuentas', $ope->json('cuentas.crear', $cuenta)['success'] === false);

echo "5. Diario general\n";
$asiento = ['fecha' => '2026-12-01', 'descripcion' => 'Compra de papelería', 'referencia' => 'FC-900',
    'cuenta' => ['33', '3'], 'glosa' => ['', ''], 'debe' => ['125.50', ''], 'haber' => ['', '125.50']];
$ope->enviar('diario.nuevo', 'diario.nuevo', ['haber' => ['', '100']] + $asiento);
probar('Rechaza asiento descuadrado', $ope->tiene('no cuadra'), $ope->cuerpo);
$ope->enviar('diario.nuevo', 'diario.nuevo', ['cuenta' => ['1', '3']] + $asiento);
probar('Rechaza cuenta de grupo', $ope->tiene('cuenta de movimiento'), $ope->cuerpo);
$ope->enviar('diario.nuevo', 'diario.nuevo', $asiento);
probar('Registrar asiento', $ope->tiene('registrado'), $ope->cuerpo);
$idT = (int) $dato('SELECT MAX(id) FROM transacciones');
probar('Queda quién lo registró', $dato("SELECT usuario_id FROM transacciones WHERE id=$idT") == 4);
probar('Operador no corrige (403)', $ope->ir("diario.editar&id=$idT")->estado === 403);
$con->enviar("diario.editar&id=$idT", "diario.editar&id=$idT", ['debe' => ['130', ''], 'haber' => ['', '130']] + $asiento);
probar('Corregir asiento', $con->tiene('corregido'), $con->cuerpo);
$con->enviar("diario.ver&id=$idT", 'diario.anular', ['id' => $idT, 'motivo' => 'Factura duplicada']);
probar('Anular asiento', $dato("SELECT estado FROM transacciones WHERE id=$idT") === 'anulada', $con->cuerpo);
try {
    $admin->exec("DELETE FROM transacciones WHERE id=$idT");
    probar('La base impide borrar transacciones', false);
} catch (PDOException) {
    probar('La base impide borrar transacciones', true);
}

echo "6. Informes\n";
$aud->ir('informes&tipo=resultados&desde=2026-10-01&hasta=2026-10-31');
probar('Estado de Resultados de octubre: utilidad 720.00', $aud->tiene('Utilidad neta del período') && $aud->tiene('B/. 720.00'), $aud->cuerpo);
$aud->ir('informes&tipo=balance&hasta=2026-11-30');
probar('Balance: Activo = Pasivo + Patrimonio', $aud->tiene('ecuacion bien'), $aud->cuerpo);

echo "7. Cierre, firma y confiabilidad\n";
$ope->enviar('cierres', 'cierres.solicitar', ['desde' => '2026-10-01', 'hasta' => '2026-10-31']);
probar('Operador solicita el cierre', $ope->tiene('listo para cierre'), $ope->cuerpo);
$idCierre = (int) $dato('SELECT MAX(id) FROM cierres');
$con->enviar('diario.nuevo', 'diario.nuevo', ['fecha' => '2026-10-15'] + $asiento);
probar('Período en revisión: no admite asientos', $con->tiene('período cerrado o en revisión'), $con->cuerpo);
probar('Administrador no puede autorizar (403)', $adm->enviar("cierres.ver&id=$idCierre", 'cierres.autorizar', ['id' => $idCierre, 'confirmo' => '1', 'clave_firma' => 'x'])->estado === 403);
$ger->enviar("cierres.ver&id=$idCierre", 'cierres.autorizar', ['id' => $idCierre, 'confirmo' => '1', 'clave_firma' => 'x']);
probar('Sin certificado no se firma', $ger->tiene('certificado de firma'), $ger->cuerpo);
$clave = 'Sello#Gerencia2026';
$ger->enviar('perfil', 'perfil.firma', ['actual' => 'Gerente#2026Utp', 'clave_firma' => $clave, 'repetir_firma' => $clave]);
probar('Gerente crea su certificado', $ger->tiene('Certificado de firma creado'), $ger->cuerpo);
probar('La llave privada queda cifrada', str_contains((string) $dato('SELECT llave_privada FROM certificados'), 'ENCRYPTED'));
$ger->enviar("cierres.ver&id=$idCierre", 'cierres.autorizar', ['id' => $idCierre, 'confirmo' => '1', 'clave_firma' => 'Otra#Clave2026']);
probar('Clave de firma incorrecta', $ger->tiene('clave de firma no es correcta'), $ger->cuerpo);
$ger->enviar("cierres.ver&id=$idCierre", 'cierres.autorizar', ['id' => $idCierre, 'confirmo' => '1', 'clave_firma' => $clave, 'observacion' => 'Conforme']);
probar('Gerente autoriza y firma', $ger->tiene('autorizados y firmados'), $ger->cuerpo);
probar('Se firman los tres informes', $dato("SELECT COUNT(*) FROM informes WHERE cierre_id=$idCierre") == 3);
probar('El cierre se muestra confiable', $ger->ir("cierres.ver&id=$idCierre")->tiene('sello-confiable.svg') && !$ger->tiene('sello-no-confiable'), $ger->cuerpo);

$firmados = $admin->query("SELECT id, tipo, codigo_verificacion FROM informes WHERE cierre_id=$idCierre")->fetchAll(PDO::FETCH_ASSOC);
foreach ($firmados as $f) {
    $pdf = $aud->ir("cierres.pdf&id={$f['id']}")->cuerpo;
    file_put_contents("$salida/{$f['tipo']}_firmado.pdf", $pdf);
    probar("PDF firmado de {$f['tipo']} (con firma y marca PDF/A)", str_starts_with($pdf, '%PDF') && str_contains($pdf, '/ByteRange') && str_contains($pdf, 'pdfaid:part'));
}
$primero = $firmados[0];
$token = $anon->ir('verificar')->token();
$anon->ir('verificar', ['csrf_token' => $token, 'documento' => new CURLFile("$salida/{$primero['tipo']}_firmado.pdf", 'application/pdf')]);
probar('Verificación pública del archivo original', $anon->tiene('sello-confiable.svg'), $anon->cuerpo);
file_put_contents("$salida/tocado.pdf", file_get_contents("$salida/{$primero['tipo']}_firmado.pdf") . "\n%x");
$token = $anon->ir('verificar')->token();
$anon->ir('verificar', ['csrf_token' => $token, 'documento' => new CURLFile("$salida/tocado.pdf", 'application/pdf')]);
probar('Un PDF modificado no se reconoce', $anon->tiene('Documento no reconocido'), $anon->cuerpo);
probar('Verificación por código (QR)', $anon->ir("verificar&codigo={$primero['codigo_verificacion']}")->tiene('coincide con la que se autorizó'), $anon->cuerpo);

$con->enviar('diario.ver&id=8', 'diario.anular', ['id' => 8, 'motivo' => 'Sin confirmar']);
probar('En período firmado exige confirmación', $dato('SELECT estado FROM transacciones WHERE id=8') === 'registrada', $con->cuerpo);

// Alteración por fuera del sistema, directamente en la base
$admin->exec('UPDATE transaccion_detalle SET debe = 1600 WHERE transaccion_id = 8 AND debe > 0');
$admin->exec('UPDATE transaccion_detalle SET haber = 1600 WHERE transaccion_id = 8 AND haber > 0');
$ger->ir("cierres.ver&id=$idCierre");
probar('Cambiar un dato muestra NO CONFIABLE', $ger->tiene('sello-no-confiable.svg') && $ger->tiene('ya no son confiables'), $ger->cuerpo);
probar('Indica qué cambió', $ger->tiene('6.1.02') && $ger->tiene('1,600.00'), $ger->cuerpo);
$copia = $aud->ir("cierres.pdf&id={$primero['id']}")->cuerpo;
file_put_contents("$salida/copia_no_confiable.pdf", $copia);
probar('La descarga pasa a ser una copia marcada y sin firma', str_starts_with($copia, '%PDF') && !str_contains($copia, '/ByteRange'), substr($copia, 0, 300));
probar('La verificación pública también cambia', $anon->ir("verificar&codigo={$primero['codigo_verificacion']}")->tiene('sello-no-confiable.svg'));
$admin->exec('UPDATE transaccion_detalle SET debe = 1500 WHERE transaccion_id = 8 AND debe > 0');
$admin->exec('UPDATE transaccion_detalle SET haber = 1500 WHERE transaccion_id = 8 AND haber > 0');
probar('Al restaurar el dato vuelve a ser confiable', !$ger->ir("cierres.ver&id=$idCierre")->tiene('sello-no-confiable'));

$admin->exec("UPDATE informes SET firma = CONCAT('AAAA', SUBSTRING(firma, 5)) WHERE id = {$primero['id']}");
probar('Firma manipulada se detecta', $ger->ir("cierres.ver&id=$idCierre")->tiene('sello-no-confiable.svg'));

// Corrección a través del sistema, aceptando la advertencia
$con->enviar('diario.ver&id=9', 'diario.anular', ['id' => 9, 'motivo' => 'Planilla mal calculada', 'confirmo' => '1']);
probar('Con confirmación se anula en período firmado', $dato('SELECT estado FROM transacciones WHERE id=9') === 'anulada', $con->cuerpo);

echo "8. Rechazo de una solicitud\n";
$ope->enviar('cierres', 'cierres.solicitar', ['desde' => '2026-11-01', 'hasta' => '2026-11-30']);
$idR = (int) $dato('SELECT MAX(id) FROM cierres');
$ger->enviar("cierres.ver&id=$idR", 'cierres.rechazar', ['id' => $idR, 'observacion' => 'Falta conciliar el banco']);
probar('Gerente rechaza', $dato("SELECT estado FROM cierres WHERE id=$idR") === 'rechazado', $ger->cuerpo);

echo "9. Segundo paso de acceso (2FA)\n";
$aud->ir('perfil.segundopaso');
preg_match('/<p class="huella">([A-Z2-7 ]+)<\/p>/', $aud->cuerpo, $m);
$secreto = str_replace(' ', '', $m[1] ?? '');
$g = new Sonata\GoogleAuthenticator\GoogleAuthenticator(6, 20);
$aud->enviar('perfil.segundopaso', 'perfil.segundopaso', ['codigo' => $g->getCode($secreto)]);
probar('Activar verificación en dos pasos', $aud->tiene('se pedirá un código'), $aud->cuerpo);
$aud2 = entrar($base, 'auditor', 'Auditor#2026Utp');
probar('Pide el código antes de entrar', str_contains($aud2->url, 'acceso.codigo') && str_contains($aud2->ir('panel')->url, 'r=acceso'));
$aud2->enviar('acceso.codigo', 'acceso.codigo', ['codigo' => $g->getCode($secreto)]);
probar('Con el código correcto entra', $aud2->tiene('Hola, Lucía'), $aud2->cuerpo);

echo "10. Crear cuenta y Administración\n";
// Alta hecha por la propia persona; devuelve el navegador y el secreto del QR
$registrar = function (string $usuario) use ($base): array {
    $n = new Navegador($base);
    $n->enviar('registro', 'registro', ['nombre' => 'Marta', 'apellido' => 'Ruiz', 'usuario' => $usuario,
        'correo' => "$usuario@nexum.test", 'clave' => 'Equipo#2026Utp', 'repetir' => 'Equipo#2026Utp']);
    preg_match('/<p class="huella">([A-Z2-7 ]+)<\/p>/', $n->cuerpo, $m);
    return [$n, str_replace(' ', '', $m[1] ?? '')];
};
$visita = new Navegador($base);
$visita->enviar('registro', 'registro', ['nombre' => 'Marta', 'apellido' => 'Ruiz', 'usuario' => 'admin',
    'correo' => 'malo', 'clave' => 'corta', 'repetir' => 'otra']);
probar('El registro valida datos y duplicados', $visita->tiene('Ese usuario ya existe') && $visita->tiene('formato válido') && $visita->tiene('Mínimo 10 caracteres'), $visita->cuerpo);
[$marta, $secretoM] = $registrar('mruiz');
probar('El segundo paso muestra el QR', str_contains($marta->url, 'registro.codigo') && $marta->tiene('data-uri="otpauth://') && $secretoM !== '', $marta->cuerpo);
$marta->enviar('registro.codigo', 'registro.codigo', ['codigo' => '000000']);
probar('Sin el código correcto no se crea la cuenta', $marta->tiene('El código no es correcto') && !$dato("SELECT id FROM usuarios WHERE usuario='mruiz'"), $marta->cuerpo);
$marta->enviar('registro.codigo', 'registro.codigo', ['codigo' => $g->getCode($secretoM)]);
$idM = (int) $dato("SELECT id FROM usuarios WHERE usuario='mruiz'");
probar('Con el código se crea la cuenta', $idM > 0 && $marta->tiene('Cuenta creada'), $marta->cuerpo);
probar('Nace con dos pasos, clave Argon2id y sin roles', $dato("SELECT dosfa_activo FROM usuarios WHERE id=$idM") == 1
    && str_starts_with((string) $dato("SELECT clave_hash FROM usuarios WHERE id=$idM"), '$argon2id$')
    && $dato("SELECT COUNT(*) FROM usuario_rol WHERE usuario_id=$idM") == 0);
$marta = entrar($base, 'mruiz', 'Equipo#2026Utp');
$marta->enviar('acceso.codigo', 'acceso.codigo', ['codigo' => $g->getCode($secretoM)]);
probar('Sin rol entra pero no ve módulos', $marta->tiene('Falta que te asignen un rol') && $marta->ir('diario')->estado === 403
    && $marta->ir('administracion')->estado === 403, $marta->cuerpo);
probar('Operador no entra a Administración (403)', $ope->ir('administracion')->estado === 403);
$adm->ir('administracion');
probar('Administración lista la solicitud y la conexión', $adm->tiene('Solicitudes de acceso') && $adm->tiene('mruiz') && $adm->tiene('En línea') && $adm->tiene('127.0.0.1'), $adm->cuerpo);
$adm->enviar('administracion', 'administracion.roles', ['id' => $idM, 'roles' => ['3']]);
probar('Asignar un rol da acceso al instante', $adm->tiene('Roles actualizados') && $marta->ir('diario')->estado === 200, $adm->cuerpo);
$adm->enviar('administracion', 'administracion.roles', ['id' => 1, 'roles' => ['3']]);
probar('No deja el sistema sin administrador', $adm->tiene('al menos un administrador') && $dato('SELECT COUNT(*) FROM usuario_rol WHERE usuario_id=1 AND rol_id=1') == 1, $adm->cuerpo);
$marta->enviar('panel', 'salir');
probar('Al salir deja de figurar en línea', $dato("SELECT abierta FROM presencia WHERE usuario_id=$idM") == 0);
$adm->enviar('administracion', 'administracion.rechazar', ['id' => $idM]);
probar('Rechazar una cuenta con actividad solo la desactiva', $dato("SELECT activo FROM usuarios WHERE id=$idM") == 0);
[$otra, $secretoO] = $registrar('intrusa');
$otra->enviar('registro.codigo', 'registro.codigo', ['codigo' => $g->getCode($secretoO)]);
$idO = (int) $dato("SELECT id FROM usuarios WHERE usuario='intrusa'");
$adm->enviar('administracion', 'administracion.rechazar', ['id' => $idO]);
probar('Rechazar una solicitud sin actividad la elimina', $idO > 0 && !$dato("SELECT id FROM usuarios WHERE id=$idO"), $adm->cuerpo);

echo "11. Auditoría\n";
$r = $aud2->json('auditoria.comprobar', []);
probar('Bitácora íntegra', ($r['integra'] ?? false) === true, json_encode($r));
probar('Registra IP, usuario y acción', $dato("SELECT COUNT(*) FROM audit_logs WHERE ip_address <> '' AND action IN ('INSERT','UPDATE','DELETE','AUTHORIZE')") > 10);
probar('Hay registros AUTHORIZE', $dato("SELECT COUNT(*) FROM audit_logs WHERE action='AUTHORIZE'") == 4);
probar('No guarda contraseñas ni secretos', $dato("SELECT COUNT(*) FROM audit_logs WHERE CONCAT_WS('',old_values,new_values) REGEXP 'argon2|PRIVATE KEY|secreto_2fa'") == 0);
try {
    $admin->exec('UPDATE audit_logs SET user_name = "otro" LIMIT 1');
    probar('La base impide editar la bitácora', false);
} catch (PDOException) {
    probar('La base impide editar la bitácora', true);
}
$admin->exec('DROP TRIGGER audit_logs_sin_cambios');
$admin->exec('UPDATE audit_logs SET user_name = "otro" WHERE id = 5');
$r = $aud2->json('auditoria.comprobar', []);
probar('Si alguien salta el disparador, la cadena lo delata', ($r['integra'] ?? true) === false, json_encode($r));

echo "12. Privilegios mínimos\n";
$app = new PDO(preg_replace('/$/', '', $argv[2] ?? 'mysql:host=localhost;dbname=balanza_db'), 'balanza_app', 'Bal4nza#App2026', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach (['DELETE FROM transacciones', 'UPDATE audit_logs SET user_id=0', 'DELETE FROM informes', 'DROP TABLE cuentas'] as $sql) {
    try {
        $app->exec($sql);
        probar("La cuenta de la aplicación NO puede: $sql", false);
    } catch (PDOException) {
        probar("La cuenta de la aplicación NO puede: $sql", true);
    }
}

echo "\n$total pruebas, $fallos fallos.\n";
exit($fallos ? 1 : 0);
