<?php
// Clases/Autenticador2FA.php - Envuelve la librería de la guía (sonata-project/google-authenticator):
// genera el secreto, arma la dirección del QR y valida el código de Google Authenticator (TOTP).
use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

final class Autenticador2FA
{
    private GoogleAuthenticator $g;

    public function __construct()
    {
        // Código de 6 dígitos; secreto de 20 bytes (160 bits)
        $this->g = new GoogleAuthenticator(6, 20);
    }

    // Paso 4 de la guía: $g->generateSecret()
    public function generarSecreto(): string
    {
        return $this->g->generateSecret();
    }

    // Paso 5 de la guía: $g->checkCode($secret, $codigo). Acepta ±30 s de desfase de reloj.
    public function verificar(string $secreto, string $codigo): bool
    {
        return preg_match('/^\d{6}$/', $codigo) === 1 && $this->g->checkCode($secreto, $codigo);
    }

    // GoogleQrUrl::generate() devuelve una URL de api.qrserver.com cuyo parámetro "data" es la
    // dirección otpauth://. Se extrae esa dirección y el QR se dibuja en el navegador (js/qr.js),
    // así el secreto no se envía a ningún servicio externo.
    public function uriOtpauth(string $correo, string $secreto, string $app): string
    {
        $url = GoogleQrUrl::generate($correo, $secreto, $app);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $consulta);
        return (string) ($consulta['data'] ?? '');
    }
}
