<?php
namespace App\Core;

// Acceso ordenado a los datos que llegan en la petición
final class Peticion
{
    public static function esPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    public static function esperaJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    // Texto sin procesar (la limpieza la hace App\Seguridad\Sanitizador)
    public static function post(string $campo, string $defecto = ''): string
    {
        $valor = $_POST[$campo] ?? $defecto;
        return is_string($valor) ? $valor : $defecto;
    }

    public static function get(string $campo, string $defecto = ''): string
    {
        $valor = $_GET[$campo] ?? $defecto;
        return is_string($valor) ? $valor : $defecto;
    }

    public static function lista(string $campo): array
    {
        $valor = $_POST[$campo] ?? [];
        return is_array($valor) ? $valor : [];
    }

    public static function id(string $campo = 'id'): int
    {
        $valor = $_POST[$campo] ?? $_GET[$campo] ?? 0;
        return is_scalar($valor) ? max(0, (int) $valor) : 0;
    }

    public static function pagina(): int
    {
        return max(1, (int) self::get('pagina', '1'));
    }
}
