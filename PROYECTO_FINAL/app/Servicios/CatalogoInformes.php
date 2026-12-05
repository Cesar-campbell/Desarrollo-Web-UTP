<?php
namespace App\Servicios;

use App\Excepciones\NoEncontrado;

// Los tres informes que se firman en cada cierre
final class CatalogoInformes
{
    private const CLASES = [
        'diario'     => InformeDiario::class,
        'resultados' => InformeResultados::class,
        'balance'    => InformeBalance::class,
    ];

    public static function crear(string $tipo): InformeFinanciero
    {
        $clase = self::CLASES[$tipo] ?? throw new NoEncontrado('Ese informe no existe.');
        return new $clase();
    }

    /** @return InformeFinanciero[] */
    public static function todos(): array
    {
        return array_map(fn($tipo) => self::crear($tipo), array_keys(self::CLASES));
    }
}
