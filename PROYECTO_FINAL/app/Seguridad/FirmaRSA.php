<?php
namespace App\Seguridad;

use App\Contratos\ServicioCriptografico;
use App\Excepciones\ReglaNegocio;

// Firma digital con OpenSSL (RSA + SHA-256).
// Para firmar necesita la llave privada y su clave; para verificar basta el certificado.
final class FirmaRSA implements ServicioCriptografico
{
    public function __construct(
        private string $certificado,
        private ?string $llavePrivada = null,
        private string $claveLlave = ''
    ) {}

    public function algoritmo(): string
    {
        return 'RSA-SHA256';
    }

    public function proteger(string $datos): string
    {
        $privada = $this->llavePrivada ? openssl_pkey_get_private($this->llavePrivada, $this->claveLlave) : false;
        if ($privada === false) {
            throw new ReglaNegocio('La clave de firma no es correcta.');
        }
        if (!openssl_sign($datos, $firma, $privada, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('OpenSSL no pudo firmar: ' . openssl_error_string());
        }
        return base64_encode($firma);
    }

    public function verificar(string $datos, string $prueba): bool
    {
        $publica = openssl_pkey_get_public($this->certificado);
        $firma   = base64_decode($prueba, true);
        if ($publica === false || $firma === false) {
            return false;
        }
        return openssl_verify($datos, $firma, $publica, OPENSSL_ALGO_SHA256) === 1;
    }
}
