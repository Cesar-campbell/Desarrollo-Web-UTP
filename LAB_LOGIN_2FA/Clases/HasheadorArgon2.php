<?php
// Clases/HasheadorArgon2.php - Hash con Argon2id (el más recomendado).
require_once __DIR__ . '/HasheadorBase.php';

final class HasheadorArgon2 extends HasheadorBase
{
    protected function algoritmo(): string|int
    {
        return PASSWORD_ARGON2ID;
    }
}
