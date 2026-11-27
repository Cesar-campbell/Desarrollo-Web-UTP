<?php
// Clases/HasheadorBcrypt.php - Hash con bcrypt (alternativa compatible con cualquier PHP).
require_once __DIR__ . '/HasheadorBase.php';

final class HasheadorBcrypt extends HasheadorBase
{
    protected function algoritmo(): string|int
    {
        return PASSWORD_BCRYPT;
    }

    protected function opciones(): array
    {
        return ['cost' => 12];
    }
}
