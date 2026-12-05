<?php
namespace App\Seguridad;

use App\Contratos\ServicioCriptografico;

// Sello de integridad de registros: HMAC-SHA256 con una clave que no está en la base de datos
final class SelloHMAC implements ServicioCriptografico
{
    public function __construct(private string $clave) {}

    public function algoritmo(): string
    {
        return 'HMAC-SHA256';
    }

    public function proteger(string $datos): string
    {
        return hash_hmac('sha256', $datos, $this->clave);
    }

    public function verificar(string $datos, string $prueba): bool
    {
        return hash_equals($this->proteger($datos), $prueba);
    }
}
