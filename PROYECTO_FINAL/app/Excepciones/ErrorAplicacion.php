<?php
namespace App\Excepciones;

// Error controlado de la aplicación: su mensaje sí se puede mostrar a la persona usuaria.
class ErrorAplicacion extends \RuntimeException
{
    protected int $estadoHttp = 400;

    public function estadoHttp(): int
    {
        return $this->estadoHttp;
    }
}
