<?php
namespace App\Excepciones;

// Datos de un formulario que no cumplen las reglas. Lleva un mensaje por campo.
class ErrorValidacion extends ErrorAplicacion
{
    protected int $estadoHttp = 422;

    /** @param array<string,string> $errores */
    public function __construct(private array $errores, string $mensaje = 'Revisa los datos marcados.')
    {
        parent::__construct($mensaje);
    }

    /** @return array<string,string> */
    public function errores(): array
    {
        return $this->errores;
    }
}
