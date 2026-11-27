<?php
// inicio.php - Arranque común de todas las páginas: sesión, clases y utilidades.

ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
session_start();

require_once __DIR__ . '/vendor/autoload.php';   // Composer: sonata-project/google-authenticator
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Utilidades/CSRFProtection.php';
require_once __DIR__ . '/Modelo/conexion.php';
require_once __DIR__ . '/Modelo/RepositorioUsuarios.php';
require_once __DIR__ . '/Clases/SanitizarEntrada.php';
require_once __DIR__ . '/Clases/Validadores.php';
require_once __DIR__ . '/Clases/FormularioRegistro.php';
require_once __DIR__ . '/Clases/HasheadorBase.php';
require_once __DIR__ . '/Clases/HasheadorArgon2.php';
require_once __DIR__ . '/Clases/HasheadorBcrypt.php';
require_once __DIR__ . '/Clases/Autenticador2FA.php';

// Escapa texto para mostrarlo en HTML
function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function redirigir(string $destino): never
{
    header('Location: ' . $destino);
    exit;
}

// Mensaje de un solo uso que se muestra en la página siguiente
function avisar(string $tipo, string $texto): void
{
    $_SESSION['aviso'] = ['tipo' => $tipo, 'texto' => $texto];
}

function tomarAviso(): ?array
{
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    return $aviso;
}

// ---- Las dos sesiones del acceso ----
// Sesión 1 ($_SESSION['fase1']): la contraseña fue correcta, falta el código.
// Sesión 2 ($_SESSION['acceso']): el código fue correcto; solo entonces se entra al sistema.

function iniciarFase1(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['fase1'] = [
        'id'       => (int) $usuario['id'],
        'usuario'  => $usuario['Usuario'],
        'hora'     => time(),
        'intentos' => 0,
    ];
}

// Devuelve la fase 1 vigente o null si no existe / venció
function fase1Vigente(): ?array
{
    $f = $_SESSION['fase1'] ?? null;
    if (!$f || time() - $f['hora'] > TIEMPO_FASE_CODIGO) {
        unset($_SESSION['fase1']);
        return null;
    }
    return $f;
}

// Código correcto: se cierra la fase 1 y se crea la sesión de acceso con un id de sesión nuevo
function completarAcceso(array $usuario): void
{
    session_regenerate_id(true);
    unset($_SESSION['fase1']);
    $_SESSION['acceso'] = [
        'ok'      => true,
        'id'      => (int) $usuario['id'],
        'usuario' => $usuario['Usuario'],
        'hora'    => time(),
    ];
}

function usuarioAutenticado(): bool
{
    return ($_SESSION['acceso']['ok'] ?? false) === true;
}

function exigirAcceso(): array
{
    if (!usuarioAutenticado()) {
        redirigir('login.php');
    }
    return $_SESSION['acceso'];
}

// Cabecera y pie HTML compartidos
function cabecera(string $titulo, string $clase = '', string $descripcion = 'Registro e inicio de sesión con verificación en dos pasos mediante Google Authenticator.'): void
{
    $tituloCompleto = $titulo . ' · ' . APP_NOMBRE;
    ?><!DOCTYPE html>
<html lang="es">
<head>
    <!-- Metadatos del documento -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="author" content="Cesar Campbell">
    <meta name="description" content="<?= e($descripcion) ?>">
    <meta name="keywords" content="2FA, autenticación de dos factores, Google Authenticator, PHP, MariaDB, login">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#5B2D90">
    <!-- Open Graph: cómo se ve el enlace al compartirlo -->
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_PA">
    <meta property="og:site_name" content="<?= e(APP_NOMBRE) ?>">
    <meta property="og:title" content="<?= e($tituloCompleto) ?>">
    <meta property="og:description" content="<?= e($descripcion) ?>">
    <?= CSRFProtection::metaTag() ?>
    <title><?= e($tituloCompleto) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 32 32%27%3E%3Crect width=%2732%27 height=%2732%27 rx=%277%27 fill=%27%235B2D90%27/%3E%3Crect x=%278%27 y=%278%27 width=%2716%27 height=%2716%27 rx=%274%27 fill=%27%23FB542B%27/%3E%3C/svg%3E">
    <link rel="stylesheet" href="../extras/brave-style.css">
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body class="<?= e($clase) ?>">
<?php
}

function pie(string ...$scripts): void
{
    foreach ($scripts as $js) {
        echo '<script src="' . e($js) . '"></script>' . "\n";
    }
    echo "</body>\n</html>";
}

// Panel izquierdo (marca) de las pantallas de acceso
function panelMarca(string $frase): void
{
    ?>
    <aside class="marca">
        <div class="marca-sello" aria-hidden="true"><span></span><span></span><span></span></div>
        <h1 class="marca-nombre"><?= e(APP_NOMBRE) ?></h1>
        <p class="marca-frase"><?= e($frase) ?></p>
        <p class="marca-pie">Acceso protegido en dos pasos</p>
    </aside>
    <?php
}

function mostrarAviso(?array $aviso): void
{
    if ($aviso) {
        echo '<div class="aviso aviso-' . e($aviso['tipo']) . '" role="alert">' . e($aviso['texto']) . '</div>';
    }
}

function ipCliente(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

// Cierra la fase 1 y vuelve al login con un mensaje
function abortarFase1(string $mensaje): never
{
    unset($_SESSION['fase1']);
    avisar('error', $mensaje);
    redirigir('login.php');
}

// Procesa el código de 6 dígitos de la fase 1 (lo usan activar.php y codigo.php).
// Si es correcto completa el acceso y redirige; si no, devuelve el mensaje de error.
function procesarCodigo(RepositorioUsuarios $repo, array $usuario): string
{
    CSRFProtection::verificarFormulario();
    $nombre = $usuario['Usuario'];

    if ($repo->fallosRecientes($nombre) >= MAX_FALLOS_BLOQUEO) {
        $repo->registrarIntento($nombre, ipCliente(), 'bloqueado');
        abortarFase1('Demasiados intentos fallidos. Espera unos minutos e inténtalo de nuevo.');
    }

    $codigo = SanitizarEntrada::codigo((string) ($_POST['codigo'] ?? ''));
    if ((new Autenticador2FA())->verificar((string) $usuario['secret_2fa'], $codigo)) {
        $repo->registrarIntento($nombre, ipCliente(), 'codigo_ok');
        if (!$usuario['Confirmado2fa']) {
            $repo->confirmar2fa((int) $usuario['id']);
        }
        CSRFProtection::regenerarToken();
        completarAcceso($usuario);
        redirigir('dashboard.php');
    }

    $repo->registrarIntento($nombre, ipCliente(), 'codigo_fallo');
    $_SESSION['fase1']['intentos']++;
    if ($_SESSION['fase1']['intentos'] >= MAX_INTENTOS_CODIGO) {
        abortarFase1('Demasiados intentos con el código. Vuelve a iniciar sesión.');
    }
    return 'El código no es correcto. Revisa que el teléfono tenga la hora automática.';
}
