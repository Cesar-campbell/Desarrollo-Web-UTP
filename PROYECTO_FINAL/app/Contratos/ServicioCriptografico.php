<?php
namespace App\Contratos;

/**
 * Contrato único para las operaciones criptográficas de la aplicación.
 *
 * Todo servicio "protege" unos datos produciendo una prueba (hash, firma o sello) y después
 * puede "verificar" que esos datos siguen correspondiendo a la prueba. El hash de contraseñas,
 * la firma digital de los informes y el sello de la bitácora cumplen este mismo contrato, así
 * que la lógica de negocio no depende de ningún algoritmo concreto: para cambiarlo basta con
 * escribir otra clase y entregarla desde FabricaCriptografica.
 */
interface ServicioCriptografico
{
    /** Nombre del algoritmo, para guardarlo junto a la prueba */
    public function algoritmo(): string;

    /** Genera la prueba de los datos */
    public function proteger(string $datos): string;

    /** Comprueba que los datos correspondan a la prueba */
    public function verificar(string $datos, string $prueba): bool;
}
