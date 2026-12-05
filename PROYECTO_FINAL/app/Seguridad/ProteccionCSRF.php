<?php
namespace App\Seguridad;

// Token anti-CSRF (adaptado de la clase CSRFProtection entregada en el curso)
final class ProteccionCSRF
{
    public static function token(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function campo(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::token() . '">';
    }

    // Acepta el token del formulario o de la cabecera de las peticiones fetch
    public static function valido(): bool
    {
        $recibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
        return isset($_SESSION['csrf_token']) && is_string($recibido)
            && hash_equals($_SESSION['csrf_token'], $recibido);
    }

    public static function regenerar(): void
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}
