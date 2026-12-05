<?php
namespace App\Excepciones;

class NoEncontrado extends ErrorAplicacion
{
    protected int $estadoHttp = 404;

    public function __construct(string $mensaje = 'No existe el registro o la página solicitada.')
    {
        parent::__construct($mensaje);
    }
}
