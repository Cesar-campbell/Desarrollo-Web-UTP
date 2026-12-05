<?php
namespace App\Excepciones;

class ReglaNegocio extends ErrorAplicacion
{
    protected int $estadoHttp = 422;

    public function __construct(string $mensaje = 'La operación no está permitida.')
    {
        parent::__construct($mensaje);
    }
}
