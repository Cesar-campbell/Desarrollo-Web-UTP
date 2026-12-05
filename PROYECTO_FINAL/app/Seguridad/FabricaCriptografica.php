<?php
namespace App\Seguridad;

use App\Contratos\ServicioCriptografico;

// Único lugar donde se eligen los algoritmos concretos
final class FabricaCriptografica
{
    public static function hasheador(): HasheadorBase
    {
        return defined('PASSWORD_ARGON2ID') ? new HasheadorArgon2id() : new HasheadorBcrypt();
    }

    public static function sello(): ServicioCriptografico
    {
        return new SelloHMAC(APP_CLAVE_SELLO);
    }

    public static function firmante(string $certificado, string $llavePrivada, string $clave): ServicioCriptografico
    {
        return new FirmaRSA($certificado, $llavePrivada, $clave);
    }

    public static function verificadorFirma(string $certificado): ServicioCriptografico
    {
        return new FirmaRSA($certificado);
    }
}
