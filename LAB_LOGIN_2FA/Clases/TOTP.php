<?php
// Clases/TOTP.php - Código de un solo uso de 6 dígitos que cambia cada 30 s (RFC 6238),
// el mismo que generan Google Authenticator, Authy, Microsoft Authenticator, etc.

final class TOTP
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function __construct(
        private int $digitos = 6,
        private int $periodo = 30,
        private int $ventana = 1   // se aceptan códigos de ±1 periodo por desfase de reloj
    ) {}

    // Secreto aleatorio de 160 bits, en base32 (formato que entienden las apps)
    public function generarSecreto(): string
    {
        return self::base32Codificar(random_bytes(20));
    }

    // Código vigente para un secreto en el instante dado
    public function codigo(string $secreto, ?int $tiempo = null): string
    {
        $contador = intdiv($tiempo ?? time(), $this->periodo);
        return $this->codigoPorContador($secreto, $contador);
    }

    // Verifica el código del usuario con comparación segura
    public function validar(string $secreto, string $codigo, ?int $tiempo = null): bool
    {
        if (!preg_match('/^\d{' . $this->digitos . '}$/', $codigo)) {
            return false;
        }
        $actual = intdiv($tiempo ?? time(), $this->periodo);
        for ($i = -$this->ventana; $i <= $this->ventana; $i++) {
            if (hash_equals($this->codigoPorContador($secreto, $actual + $i), $codigo)) {
                return true;
            }
        }
        return false;
    }

    // Dirección otpauth:// que se convierte en QR
    public function uri(string $secreto, string $cuenta, string $emisor): string
    {
        return 'otpauth://totp/' . rawurlencode($emisor . ':' . $cuenta)
            . '?secret=' . $secreto
            . '&issuer=' . rawurlencode($emisor)
            . '&algorithm=SHA1&digits=' . $this->digitos . '&period=' . $this->periodo;
    }

    private function codigoPorContador(string $secreto, int $contador): string
    {
        $clave = self::base32Decodificar($secreto);
        $hmac  = hash_hmac('sha1', pack('J', $contador), $clave, true);
        // Truncado dinámico (RFC 4226)
        $desplazamiento = ord($hmac[19]) & 0x0F;
        $numero = ((ord($hmac[$desplazamiento]) & 0x7F) << 24)
                | (ord($hmac[$desplazamiento + 1]) << 16)
                | (ord($hmac[$desplazamiento + 2]) << 8)
                |  ord($hmac[$desplazamiento + 3]);
        return str_pad((string) ($numero % (10 ** $this->digitos)), $this->digitos, '0', STR_PAD_LEFT);
    }

    public static function base32Codificar(string $binario): string
    {
        $bits = '';
        foreach (str_split($binario) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $salida = '';
        foreach (str_split($bits, 5) as $grupo) {
            $salida .= self::ALFABETO[bindec(str_pad($grupo, 5, '0'))];
        }
        return $salida;
    }

    public static function base32Decodificar(string $texto): string
    {
        $bits = '';
        foreach (str_split(strtoupper($texto)) as $c) {
            $pos = strpos(self::ALFABETO, $c);
            if ($pos !== false) {
                $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
            }
        }
        $salida = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $salida .= chr(bindec($byte));
            }
        }
        return $salida;
    }
}
