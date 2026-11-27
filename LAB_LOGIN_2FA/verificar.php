<?php
// verificar.php - Responde por fetch si un usuario o correo ya existe (validación mientras se escribe).
// Usa la cuenta de SOLO LECTURA de MySQL. Salida: únicamente JSON.
ini_set('display_errors', '0');
require __DIR__ . '/inicio.php';
header('Content-Type: application/json; charset=utf-8');

function responderJson(array $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(['success' => false, 'message' => 'Método no permitido.'], 405);
}
CSRFProtection::verificarAjax();

try {
    $repo  = new RepositorioUsuarios(DB::instancia('lectura'));
    $campo = $_POST['campo'] ?? '';
    switch ($campo) {
        case 'usuario':
            $valor = SanitizarEntrada::usuario((string) ($_POST['valor'] ?? ''));
            $existe = $valor !== '' && $repo->existeUsuario($valor);
            responderJson(['success' => true, 'disponible' => !$existe, 'message' => $existe ? 'Ese usuario ya está en uso.' : 'Usuario disponible.']);
        case 'correo':
            $valor = SanitizarEntrada::correo((string) ($_POST['valor'] ?? ''));
            $existe = $valor !== '' && $repo->existeCorreo($valor);
            responderJson(['success' => true, 'disponible' => !$existe, 'message' => $existe ? 'Ese correo ya está registrado.' : 'Correo disponible.']);
        default:
            responderJson(['success' => false, 'message' => 'Campo no válido.'], 400);
    }
} catch (Throwable $e) {
    error_log('LAB_LOGIN_2FA verificar: ' . $e->getMessage());
    responderJson(['success' => false, 'message' => 'No se pudo verificar.'], 500);
}
