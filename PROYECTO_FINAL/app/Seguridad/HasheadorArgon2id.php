<?php
namespace App\Seguridad;

final class HasheadorArgon2id extends HasheadorBase
{
    public function algoritmo(): string
    {
        return 'Argon2id';
    }

    protected function identificador(): string
    {
        return PASSWORD_ARGON2ID;
    }
}
