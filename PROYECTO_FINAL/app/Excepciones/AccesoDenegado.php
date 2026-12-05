<?php
namespace App\Excepciones;

class AccesoDenegado extends ErrorAplicacion
{
    protected int $estadoHttp = 403;

    public function __construct(string $mensaje = 'No tienes permiso para realizar esta acción.')
    {
        parent::__construct($mensaje);
    }
}
