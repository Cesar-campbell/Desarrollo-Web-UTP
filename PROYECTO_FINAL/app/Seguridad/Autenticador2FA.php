<?php
namespace App\Seguridad;

use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

// Segundo paso de acceso con Google Authenticator (TOTP)
final class Autenticador2FA
{
    private GoogleAuthenticator $google;

    public function __construct()
    {
        $this->google = new GoogleAuthenticator(6, 20);
    }

    public function generarSecreto(): string
    {
        return $this->google->generateSecret();
    }

    public function verificar(string $secreto, string $codigo): bool
    {
        return preg_match('/^\d{6}$/', $codigo) === 1 && $this->google->checkCode($secreto, $codigo);
    }

    // Se extrae la dirección otpauth:// para dibujar el QR en el navegador: el secreto no sale a terceros
    public function uri(string $cuenta, string $secreto): string
    {
        parse_str((string) parse_url(GoogleQrUrl::generate($cuenta, $secreto, APP_NOMBRE), PHP_URL_QUERY), $consulta);
        return (string) ($consulta['data'] ?? '');
    }
}
