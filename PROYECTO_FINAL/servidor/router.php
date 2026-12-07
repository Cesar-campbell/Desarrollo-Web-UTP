<?php
// servidor/router.php - Filtro del servidor que se publica en internet.
// Solo deja pasar la entrada única (index.php) y los archivos de assets/.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
$ruta = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// El servidor solo escucha en este equipo: quien llega es el túnel, que informa el origen real
if (($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1') {
    $saltos = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
    $ip = filter_var(trim(end($saltos)), FILTER_VALIDATE_IP);
    if ($ip) {
        $_SERVER['REMOTE_ADDR'] = $ip;
    }
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        $_SERVER['HTTPS'] = 'on';
    }
}

if (str_starts_with($ruta, '/assets/') && !str_contains($ruta, '..')
    && preg_match('/\.(css|js|svg|png|woff2?|ttf|txt)$/', $ruta) && is_file($raiz . $ruta)) {
    return false;   // lo entrega el propio servidor
}

if ($ruta !== '/' && $ruta !== '/index.php') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'No encontrado';
    return true;
}

$clave = $_POST['clave'] ?? null;
if (($_GET['r'] ?? '') === 'acceso' && is_string($clave) && in_array($clave, require __DIR__ . '/publicadas.php', true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Usuario o contraseña incorrectos.';
    return true;
}

$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $raiz . '/index.php';
require $raiz . '/index.php';
return true;
