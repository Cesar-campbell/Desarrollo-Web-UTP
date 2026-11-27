<?php
// logout.php - Cierra la sesión (solo por POST con token CSRF, para que otro sitio no pueda forzarlo).
require __DIR__ . '/inicio.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRFProtection::verificarFormulario();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    avisar('ok', 'Sesión cerrada.');
}
redirigir('login.php');
