<?php
namespace App\Seguridad;

// Crea el par de llaves RSA y un certificado X.509 autofirmado (lo visto en el laboratorio de OpenSSL).
// La llave privada sale ya cifrada con la clave de firma de la persona: la aplicación no puede
// firmar por ella.
final class GeneradorCertificado
{
    public const DIAS_VIGENCIA = 365;

    /** @return array{certificado:string, llave_privada:string, huella:string, valido_desde:string, valido_hasta:string} */
    public function generar(string $nombre, string $correo, string $empresa, string $claveFirma): array
    {
        $config = ['private_key_bits' => 3072, 'private_key_type' => OPENSSL_KEYTYPE_RSA,
                   'digest_alg' => 'sha256', 'encrypt_key_cipher' => OPENSSL_CIPHER_AES_256_CBC];

        $llave = openssl_pkey_new($config) ?: $this->fallar('crear la llave');
        $dn = ['countryName' => 'PA', 'stateOrProvinceName' => 'Panama', 'localityName' => 'Panama', 'organizationName' => $empresa,
               'organizationalUnitName' => 'Gerencia Financiera', 'commonName' => $nombre, 'emailAddress' => $correo];
        $solicitud = openssl_csr_new($dn, $llave, $config) ?: $this->fallar('crear la solicitud');
        $x509 = openssl_csr_sign($solicitud, null, $llave, self::DIAS_VIGENCIA, $config, random_int(1, PHP_INT_MAX))
            ?: $this->fallar('firmar el certificado');

        openssl_x509_export($x509, $certificado) ?: $this->fallar('exportar el certificado');
        openssl_pkey_export($llave, $privada, $claveFirma, $config) ?: $this->fallar('proteger la llave');
        $info = openssl_x509_parse($x509);

        return [
            'certificado'   => $certificado,
            'llave_privada' => $privada,
            'huella'        => openssl_x509_fingerprint($x509, 'sha256'),
            'valido_desde'  => date('Y-m-d H:i:s', $info['validFrom_time_t']),
            'valido_hasta'  => date('Y-m-d H:i:s', $info['validTo_time_t']),
        ];
    }

    private function fallar(string $paso): never
    {
        throw new \RuntimeException("OpenSSL no pudo $paso: " . openssl_error_string());
    }
}
