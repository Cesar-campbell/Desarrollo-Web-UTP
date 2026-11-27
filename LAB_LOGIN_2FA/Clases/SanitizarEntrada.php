<?php
// Clases/SanitizarEntrada.php - Métodos estáticos para limpiar lo que escribe el usuario.
// Sanitizar = quitar lo peligroso o sobrante. Validar (si el dato es correcto) lo hace FormularioRegistro.

final class SanitizarEntrada
{
    // Base común: quita etiquetas HTML, caracteres de control y espacios sobrantes
    public static function limpiarCadena(string $valor): string
    {
        $valor = strip_tags($valor);
        $valor = preg_replace('/[\x00-\x1F\x7F]/u', '', $valor) ?? '';
        return trim(preg_replace('/\s+/u', ' ', $valor) ?? '');
    }

    // Nombres y apellidos: letras (con tildes), espacios, apóstrofe y guion
    public static function nombre(string $valor): string
    {
        $valor = preg_replace("/[^\p{L}\s'’-]/u", '', self::limpiarCadena($valor)) ?? '';
        return trim($valor);
    }

    // Usuario: minúsculas, números y guion bajo
    public static function usuario(string $valor): string
    {
        return preg_replace('/[^a-z0-9_]/', '', strtolower(trim($valor))) ?? '';
    }

    // Correo: minúsculas y sin caracteres no permitidos en una dirección
    public static function correo(string $valor): string
    {
        return filter_var(strtolower(trim($valor)), FILTER_SANITIZE_EMAIL) ?: '';
    }

    // Sexo: solo se acepta uno de los valores fijos; lo demás queda vacío
    public static function sexo(string $valor): string
    {
        $valor = self::limpiarCadena($valor);
        return in_array($valor, ['M', 'F', 'Otro'], true) ? $valor : '';
    }

    // Secreto 2FA: solo caracteres base32 (A-Z y 2-7)
    public static function secreto(string $valor): string
    {
        return preg_replace('/[^A-Z2-7]/', '', strtoupper($valor)) ?? '';
    }

    // Comprueba que el secreto sea base32 válido (expresión de la rúbrica)
    public static function secretoValido(string $valor): bool
    {
        return preg_match('/^[A-Z2-7=]+$/', $valor) === 1;
    }

    // Código de verificación: solo dígitos, máximo 6
    public static function codigo(string $valor): string
    {
        return substr(preg_replace('/\D/', '', $valor) ?? '', 0, 6);
    }
}
