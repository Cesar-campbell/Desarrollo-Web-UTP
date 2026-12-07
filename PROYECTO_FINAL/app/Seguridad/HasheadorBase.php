<?php
namespace App\Seguridad;

use App\Contratos\ServicioCriptografico;

// Lo común de los hasheadores de contraseñas. Cada subclase solo define su algoritmo.
// DRY: proteger() y verificar() se comparten; cada subclase solo indica su algoritmo.
abstract class HasheadorBase implements ServicioCriptografico
{
    abstract protected function identificador(): string;

    protected function opciones(): array
    {
        return [];
    }

    public function proteger(string $datos): string
    {
        return password_hash($datos, $this->identificador(), $this->opciones());
    }

    // password_verify lee el algoritmo desde el propio hash
    public function verificar(string $datos, string $prueba): bool
    {
        return password_verify($datos, $prueba);
    }

    // Indica si un hash antiguo conviene regenerarlo con el algoritmo actual
    public function necesitaActualizar(string $hash): bool
    {
        return password_needs_rehash($hash, $this->identificador(), $this->opciones());
    }
}
