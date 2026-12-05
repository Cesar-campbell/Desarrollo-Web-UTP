<?php
namespace App\Seguridad;

// Alternativa para instalaciones de PHP sin Argon2
final class HasheadorBcrypt extends HasheadorBase
{
    public function algoritmo(): string
    {
        return 'bcrypt';
    }

    protected function identificador(): string
    {
        return PASSWORD_BCRYPT;
    }

    protected function opciones(): array
    {
        return ['cost' => 12];
    }
}
