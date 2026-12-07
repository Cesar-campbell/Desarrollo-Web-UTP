<?php
namespace App\Seguridad;

// SANITIZAR = limpiar lo que llega (quitar lo peligroso o sobrante).
// Comprobar si el dato es correcto es tarea de la clase Validador.
// DRY: reglas de limpieza escritas una vez; las usan todos los formularios.
final class Sanitizador
{
    // Base común: sin etiquetas, sin caracteres de control y sin espacios sobrantes
    public static function texto(string $valor, int $maximo = 255): string
    {
        $valor = mb_scrub($valor, 'UTF-8');
        $valor = strip_tags($valor);
        $valor = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $valor) ?? '';
        return mb_substr(trim(preg_replace('/\s+/u', ' ', $valor) ?? ''), 0, $maximo);
    }

    // Nombres de persona: letras (con tildes), espacios, apóstrofe y guion
    public static function nombre(string $valor): string
    {
        return trim(preg_replace("/[^\p{L}\s'’-]/u", '', self::texto($valor, 50)) ?? '');
    }

    public static function usuario(string $valor): string
    {
        return substr(preg_replace('/[^a-z0-9_]/', '', strtolower(trim($valor))) ?? '', 0, 20);
    }

    public static function correo(string $valor): string
    {
        return mb_substr(filter_var(strtolower(trim($valor)), FILTER_SANITIZE_EMAIL) ?: '', 0, 100);
    }

    // Clave interna de un rol: minúsculas y guion bajo
    public static function clave(string $valor): string
    {
        $valor = strtr(mb_strtolower(trim($valor)), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n']);
        return substr(trim(preg_replace('/[^a-z0-9]+/', '_', $valor) ?? '', '_'), 0, 30);
    }

    public static function codigoCuenta(string $valor): string
    {
        return substr(preg_replace('/[^0-9.]/', '', $valor) ?? '', 0, 15);
    }

    public static function codigo2fa(string $valor): string
    {
        return substr(preg_replace('/\D/', '', $valor) ?? '', 0, 6);
    }

    // "1,234.50" -> "1234.50". Devuelve el texto limpio; Validador decide si es un importe
    public static function importe(string $valor): string
    {
        return str_replace([',', ' ', APP_MONEDA], '', trim($valor));
    }

    public static function fecha(string $valor): string
    {
        return substr(preg_replace('/[^0-9-]/', '', $valor) ?? '', 0, 10);
    }

    // Solo deja uno de los valores permitidos
    public static function opcion(string $valor, array $permitidas, string $defecto = ''): string
    {
        return in_array($valor, $permitidas, true) ? $valor : $defecto;
    }

    /** @return int[] identificadores positivos sin repetir */
    public static function ids(array $valores): array
    {
        $ids = array_map(fn($v) => is_scalar($v) ? (int) $v : 0, $valores);
        return array_values(array_unique(array_filter($ids, fn($v) => $v > 0)));
    }
}
