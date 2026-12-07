<?php
/**
 * auth/jwt.php
 * Implementación mínima de JWT con HS256 (HMAC-SHA256) en PHP puro.
 * Sin librerías externas: solo hash_hmac, base64 y json.
 *
 * Funciones públicas:
 *   jwt_generar(array $claims): string
 *   jwt_verificar(?string $token): array  ['ok', 'http', 'motivo', 'paso', 'payload']
 *   jwt_decodificar_sin_verificar(string $token): ?array   (solo para mostrar/depurar)
 */

declare(strict_types=1);

// Esta biblioteca solo se incluye: abrirla directamente desde el navegador da 404.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

// Clave secreta del servidor. Nunca sale del servidor: el navegador NO la conoce,
// por eso no puede volver a firmar un token alterado.
// Se puede sobreescribir con la variable de entorno ZT_JWT_SECRET (SetEnv en Apache).
define('JWT_SECRET', getenv('ZT_JWT_SECRET') ?: 'UTP-FISC-ZeroTrust-Lab-2026-cambia-esta-clave');
define('JWT_ALG', 'HS256');
define('JWT_TTL', 60); // segundos de vida del token (corto a propósito para la demo)

// Horas legibles (whoami, ts) en hora local de Panamá. Los claims iat/exp son UTC (timestamp Unix).
date_default_timezone_set('America/Panama');

/** Base64 URL-safe sin padding (RFC 7515). */
function b64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/** Decodifica Base64 URL-safe. Devuelve null si no es válido. */
function b64url_decode(string $data): ?string
{
    if (!preg_match('/^[A-Za-z0-9_-]*$/', $data)) {
        return null;
    }
    $resto = strlen($data) % 4;
    if ($resto === 1) {
        return null;
    }
    if ($resto > 0) {
        $data .= str_repeat('=', 4 - $resto);
    }
    $out = base64_decode(strtr($data, '-_', '+/'), true);
    return $out === false ? null : $out;
}

/** Calcula la firma HS256 de "header.payload". */
function jwt_firmar(string $headerB64, string $payloadB64): string
{
    $firma = hash_hmac('sha256', $headerB64 . '.' . $payloadB64, JWT_SECRET, true);
    return b64url_encode($firma);
}

/**
 * Genera un JWT firmado. Añade iat y exp automáticamente si no vienen.
 */
function jwt_generar(array $claims): string
{
    $ahora = time();
    $claims['iat'] = $claims['iat'] ?? $ahora;
    $claims['exp'] = $claims['exp'] ?? $ahora + JWT_TTL;

    $header  = ['alg' => JWT_ALG, 'typ' => 'JWT'];
    $h = b64url_encode(json_encode($header, JSON_UNESCAPED_UNICODE));
    $p = b64url_encode(json_encode($claims, JSON_UNESCAPED_UNICODE));

    return $h . '.' . $p . '.' . jwt_firmar($h, $p);
}

/**
 * Verifica un JWT. El orden importa (Zero Trust):
 *   1. Estructura   2. Algoritmo   3. Firma   4. Expiración   5. Claims obligatorios
 * Nunca se confía en el contenido del payload hasta que la firma es válida.
 *
 * 'paso' indica en qué verificación falló: token | firma | expiracion | claims
 *
 * @return array{ok:bool, http:int, motivo:string, paso:?string, payload:?array}
 */
function jwt_verificar(?string $token): array
{
    $falla = fn(string $paso, string $motivo, int $http = 401) =>
        ['ok' => false, 'http' => $http, 'motivo' => $motivo, 'paso' => $paso, 'payload' => null];

    if ($token === null || $token === '') {
        return $falla('token', 'Sin token: no se presentó ninguna credencial');
    }

    // 1. Estructura: header.payload.firma
    $partes = explode('.', $token);
    if (count($partes) !== 3) {
        return $falla('token', 'Token mal formado: se esperaban 3 segmentos');
    }
    [$h, $p, $s] = $partes;

    $headerJson = b64url_decode($h);
    $header = $headerJson !== null ? json_decode($headerJson, true) : null;
    if (!is_array($header)) {
        return $falla('token', 'Token mal formado: header ilegible');
    }

    // 2. Algoritmo: solo HS256 (bloquea el ataque "alg: none")
    if (($header['alg'] ?? '') !== JWT_ALG) {
        return $falla('firma', 'Algoritmo no permitido: ' . ($header['alg'] ?? 'ninguno'));
    }

    // 3. Firma: comparación en tiempo constante
    if (!hash_equals(jwt_firmar($h, $p), $s)) {
        return $falla('firma', 'Firma inválida: el token fue alterado o no lo emitió este servidor');
    }

    $payloadJson = b64url_decode($p);
    $payload = $payloadJson !== null ? json_decode($payloadJson, true) : null;
    if (!is_array($payload)) {
        return $falla('claims', 'Token mal formado: payload ilegible');
    }

    // 4. Expiración
    if (!isset($payload['exp']) || !is_int($payload['exp'])) {
        return $falla('expiracion', 'Token sin fecha de expiración');
    }
    if (time() >= $payload['exp']) {
        $hace = time() - $payload['exp'];
        return $falla('expiracion', "Token expirado hace {$hace} s: vuelve a autenticarte");
    }

    // 5. Claims obligatorios
    foreach (['sub', 'rol', 'facultad', 'iat'] as $claim) {
        if (!isset($payload[$claim])) {
            return $falla('claims', "Falta el claim obligatorio '{$claim}'");
        }
    }

    return ['ok' => true, 'http' => 200, 'motivo' => 'Token válido', 'paso' => null, 'payload' => $payload];
}

/**
 * Decodifica el payload SIN verificar la firma.
 * Solo para mostrar información en pantalla; jamás para decisiones de acceso.
 */
function jwt_decodificar_sin_verificar(string $token): ?array
{
    $partes = explode('.', $token);
    if (count($partes) !== 3) {
        return null;
    }
    $json = b64url_decode($partes[1]);
    $data = $json !== null ? json_decode($json, true) : null;
    return is_array($data) ? $data : null;
}
