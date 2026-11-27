<?php
// Clases/HasheadorBase.php - Clase abstracta con lo común a todos los hasheadores.
// Cada subclase solo dice qué algoritmo usa (herencia + método abstracto).
require_once __DIR__ . '/HasheadorInterface.php';

abstract class HasheadorBase implements HasheadorInterface
{
    private ?string $falso = null;

    // Algoritmo de password_hash que usa cada subclase
    abstract protected function algoritmo(): string|int;

    // Opciones del algoritmo (las subclases pueden sobrescribirlo)
    protected function opciones(): array
    {
        return [];
    }

    public function generar(string $clave): string
    {
        return password_hash($clave, $this->algoritmo(), $this->opciones());
    }

    // password_verify lee el algoritmo desde el propio hash, sirve para cualquier subclase
    public function validar(string $clave, string $hash): bool
    {
        return password_verify($clave, $hash);
    }

    // Hash de relleno para comparar el tiempo cuando el usuario no existe (evita revelar usuarios)
    public function hashFalso(): string
    {
        return $this->falso ??= $this->generar('relleno-sin-uso');
    }

    // Elige Argon2id si este PHP lo trae; si no, bcrypt
    public static function predeterminado(): HasheadorBase
    {
        return defined('PASSWORD_ARGON2ID') ? new HasheadorArgon2() : new HasheadorBcrypt();
    }
}
