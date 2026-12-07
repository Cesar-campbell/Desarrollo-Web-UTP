<?php
/**
 * index.php — Login (emisor de identidad)
 *
 * - Formulario HTML: valida credenciales, guarda el JWT en localStorage y redirige al dashboard.
 * - POST JSON {usuario, password}: devuelve el JWT en JSON (lo usa el dashboard para cambiar de usuario).
 */

declare(strict_types=1);

require_once __DIR__ . '/auth/jwt.php';

const USUARIOS = [
    'profesor'   => ['password' => 'pass123', 'rol' => 'profesor',   'facultad' => 'FISC'],
    'asistente'  => ['password' => 'pass123', 'rol' => 'asistente',  'facultad' => 'FISC'],
    'estudiante' => ['password' => 'pass123', 'rol' => 'estudiante', 'facultad' => 'FISC'],
];

/** Devuelve el JWT si las credenciales son válidas, o null. */
function autenticar(string $usuario, string $password): ?string
{
    $u = USUARIOS[$usuario] ?? null;
    if ($u === null || !hash_equals($u['password'], $password)) {
        return null;
    }
    return jwt_generar([
        'sub'      => $usuario,
        'rol'      => $u['rol'],
        'facultad' => $u['facultad'],
    ]);
}

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$esJson = stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
$error  = null;
$token  = null;

if ($metodo === 'POST') {
    if ($esJson) {
        $entrada  = json_decode(file_get_contents('php://input') ?: '', true);
        $usuario  = is_array($entrada) ? (string)($entrada['usuario'] ?? '') : '';
        $password = is_array($entrada) ? (string)($entrada['password'] ?? '') : '';
    } else {
        $usuario  = trim((string)($_POST['usuario'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
    }

    $token = autenticar($usuario, $password);

    if ($esJson) {
        $ok = $token !== null;
        http_response_code($ok ? 200 : 401);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'ok'      => $ok,
            'http'    => $ok ? 200 : 401,
            'motivo'  => $ok ? "Credenciales válidas: JWT emitido para '{$usuario}' (expira en " . JWT_TTL . ' s)'
                             : 'Credenciales inválidas',
            'token'   => $token,
            'payload' => $ok ? jwt_decodificar_sin_verificar($token) : null,
            'nodos'   => [
                ['nodo' => 'Usuario', 'estado' => 'ok', 'detalle' => 'Credenciales enviadas'],
                ['nodo' => 'Login (IdP)', 'estado' => $ok ? 'ok' : 'bloqueado',
                 'detalle' => $ok ? 'Usuario y contraseña correctos' : 'Usuario o contraseña incorrectos'],
                ['nodo' => 'Emisión JWT', 'estado' => $ok ? 'ok' : 'no_alcanzado',
                 'detalle' => $ok ? 'Firmado HS256, exp ' . JWT_TTL . ' s' : 'No se emitió token'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($token === null) {
        http_response_code(401);
        $error = 'Usuario o contraseña incorrectos.';
    }
}

header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingreso · Laboratorio Zero Trust UTP</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="pagina-login">
<?php if ($token !== null): ?>
    <main class="login-card">
        <p>Autenticado. Redirigiendo al panel…</p>
        <noscript>Se requiere JavaScript para guardar el token.</noscript>
    </main>
    <script>
        try { localStorage.setItem('zt_token', <?= json_encode($token, JSON_HEX_TAG | JSON_HEX_AMP) ?>); } catch (e) {}
        location.replace('dashboard.php');
    </script>
<?php else: ?>
    <main class="login-card">
        <div class="login-marca">
            <span class="logo">UTP</span>
            <div>
                <h1>Laboratorio Zero Trust</h1>
                <p>Facultad de Ingeniería de Sistemas Computacionales</p>
            </div>
        </div>

        <p class="lema">Nunca confiar, siempre verificar.</p>

        <?php if ($error): ?>
            <div class="alerta alerta-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="index.php" class="form-login" autocomplete="off">
            <label for="usuario">Usuario</label>
            <input id="usuario" name="usuario" required autofocus
                   value="<?= htmlspecialchars((string)($_POST['usuario'] ?? '')) ?>">

            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" required>

            <button type="submit" class="btn btn-primario btn-bloque">Iniciar sesión y obtener JWT</button>
        </form>

        <div class="usuarios-demo">
            <p>Usuarios de prueba <small>(contraseña: pass123)</small></p>
            <div class="chips">
                <?php foreach (USUARIOS as $nombre => $u): ?>
                    <button type="button" class="chip" data-usuario="<?= $nombre ?>">
                        <strong><?= $nombre ?></strong><small><?= $u['rol'] ?> · <?= $u['facultad'] ?></small>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <p class="pie-login">
            Token: JWT HS256 · vida <?= JWT_TTL ?> s · guardado en <code>localStorage</code>
            · <a href="dashboard.php">Ir al panel sin sesión</a>
        </p>
    </main>
    <script>
        document.querySelectorAll('.chip').forEach(function (chip) {
            chip.addEventListener('click', function () {
                document.getElementById('usuario').value = chip.dataset.usuario;
                document.getElementById('password').value = 'pass123';
                document.getElementById('password').focus();
            });
        });
    </script>
<?php endif; ?>
</body>
</html>
