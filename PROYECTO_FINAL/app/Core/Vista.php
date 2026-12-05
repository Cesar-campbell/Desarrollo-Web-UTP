<?php
namespace App\Core;

// Capa de presentación (la V de MVC): une una vista con su plantilla
final class Vista
{
    public static function generar(string $vista, array $datos = [], ?string $plantilla = 'plantillas/principal'): string
    {
        $contenido = self::incluir($vista, $datos);
        if ($plantilla === null) {
            return $contenido;
        }
        return self::incluir($plantilla, $datos + ['contenido' => $contenido]);
    }

    private static function incluir(string $_vista, array $_datos): string
    {
        extract($_datos, EXTR_SKIP);
        ob_start();
        require RAIZ . '/app/Vistas/' . $_vista . '.php';
        return (string) ob_get_clean();
    }
}
