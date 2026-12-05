<?php
namespace App\Excepciones;

class SolicitudInvalida extends ErrorAplicacion
{
    protected int $estadoHttp = 419;

    public function __construct(string $mensaje = 'La sesión del formulario venció. Vuelve a cargar la página e inténtalo de nuevo.')
    {
        parent::__construct($mensaje);
    }
}
