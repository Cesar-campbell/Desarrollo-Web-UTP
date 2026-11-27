<?php
// Clases/HasheadorPassword.php - Implementación con password_hash (Argon2id si existe, si no bcrypt).
require_once __DIR__ . '/HasheadorInterface.php';

final class HasheadorPassword implements HasheadorInterface
{
    private string|int $algoritmo;

    public function __construct()
    {
        $this->algoritmo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    public function generar(string $clave): string
    {
        return password_hash($clave, $this->algoritmo);
    }

    public function validar(string $clave, string $hash): bool
    {
        return password_verify($clave, $hash);
    }

    // Hash de relleno para comparar el tiempo cuando el usuario no existe (evita revelar usuarios)
    public function hashFalso(): string
    {
        static $falso = null;
        return $falso ??= $this->generar('relleno-sin-uso');
    }
}
