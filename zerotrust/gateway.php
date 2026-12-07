<?php
/**
 * gateway.php — Policy Enforcement Point (PEP)
 *
 * Se incluye al inicio de cada servicio en /api/. Ninguna petición llega a la
 * lógica del servicio sin pasar por aquí. No hay sesiones ni cookies: cada
 * petición se verifica desde cero ("nunca confiar, siempre verificar").
 *
 * Uso en un servicio:
 *   require_once __DIR__ . '/../gateway.php';
 *   $ctx = zt_proteger('Servicio de Notas', ['profesor']);   // bloquea y termina si falla
 *   zt_permitir($ctx, $datos);                                // responde 200
 */

declare(strict_types=1);

require_once __DIR__ . '/auth/jwt.php';

// El gateway no es un endpoint: solo se incluye.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

/** Verificaciones que hace el PEP, en orden. */
const ZT_PASOS = [
    'token'      => 'Token presente',
    'firma'      => 'Firma HS256',
    'expiracion' => 'No expirado',
    'claims'     => 'Claims completos',
    'politica'   => 'Política (rol/facultad)',
];

/** Facultades admitidas por la política de acceso (contexto ABAC simple). */
const ZT_FACULTADES = ['FISC'];

/** Envía la respuesta JSON y termina la ejecución. */
function zt_responder(int $http, array $cuerpo): void
{
    http_response_code($http);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    if ($http === 401) {
        header('WWW-Authenticate: Bearer realm="zerotrust"');
    }
    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Lista de verificaciones con su estado: las anteriores al fallo pasan,
 * la que falla se marca y las siguientes no se evalúan.
 * null = todas pasaron; '' = no se llegó a verificar nada.
 */
function zt_verificaciones(?string $pasoFallido): array
{
    if ($pasoFallido === '') {
        return []; // la petición se rechazó antes de llegar a verificar el token
    }
    $lista = [];
    $estado = 'ok';
    foreach (ZT_PASOS as $clave => $nombre) {
        if ($clave === $pasoFallido) {
            $estado = 'fallo';
        }
        $lista[] = ['paso' => $clave, 'nombre' => $nombre, 'estado' => $estado];
        if ($estado === 'fallo') {
            $estado = 'omitido';
        }
    }
    return $lista;
}

/** Recorrido de la petición: Usuario → Gateway → Servicio. */
function zt_nodos(string $servicio, bool $permitido, string $detalleGateway): array
{
    return [
        ['nodo' => 'Usuario', 'estado' => 'ok', 'detalle' => 'Petición enviada'],
        ['nodo' => 'Gateway (PEP)', 'estado' => $permitido ? 'ok' : 'bloqueado', 'detalle' => $detalleGateway],
        [
            'nodo'    => $servicio,
            'estado'  => $permitido ? 'ok' : 'no_alcanzado',
            'detalle' => $permitido ? 'Datos entregados' : 'Nunca recibió la petición',
        ],
    ];
}

/** Extrae el token del header Authorization: Bearer <token>. */
function zt_extraer_token(): array
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;

    if ($header === null && function_exists('getallheaders')) {
        foreach (getallheaders() as $nombre => $valor) {
            if (strcasecmp($nombre, 'Authorization') === 0) {
                $header = $valor;
                break;
            }
        }
    }

    if ($header === null || trim($header) === '') {
        return [null, null];
    }
    if (!preg_match('/^Bearer\s+(\S+)$/i', trim($header), $m)) {
        return [null, 'Esquema de autorización no soportado: se espera "Bearer <token>"'];
    }
    return [$m[1], null];
}

/** Respuesta de bloqueo (401/403). */
function zt_bloquear(string $servicio, string $paso, string $motivo, int $http, ?array $sujeto = null): void
{
    zt_responder($http, [
        'ok'             => false,
        'http'           => $http,
        'decision'       => 'BLOQUEADO',
        'motivo'         => $motivo,
        'servicio'       => $servicio,
        'metodo'         => $_SERVER['REQUEST_METHOD'] ?? 'GET',
        'endpoint'       => $_SERVER['SCRIPT_NAME'] ?? '',
        'sujeto'         => $sujeto,   // solo se informa si la identidad ya fue verificada
        'nodos'          => zt_nodos($servicio, false, $motivo),
        'verificaciones' => zt_verificaciones($paso),
        'datos'          => null,
        'ts'             => date('c'),
    ]);
}

/**
 * Punto de control. Si algo falla responde 401/403 y termina;
 * si todo pasa devuelve el contexto verificado para el servicio.
 *
 * @param string[] $rolesPermitidos  vacío = cualquier rol autenticado
 */
function zt_proteger(string $servicio, array $rolesPermitidos = []): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        header('Allow: GET');
        zt_bloquear($servicio, '', 'Método no permitido: solo GET', 405);
    }

    [$token, $errorHeader] = zt_extraer_token();
    if ($errorHeader !== null) {
        zt_bloquear($servicio, 'token', $errorHeader, 401);
    }

    // Autenticación: firma, expiración y claims
    $r = jwt_verificar($token);
    if (!$r['ok']) {
        zt_bloquear($servicio, $r['paso'], $r['motivo'], $r['http']);
    }

    // A partir de aquí la identidad está verificada criptográficamente
    $p = $r['payload'];
    $sujeto = ['sub' => $p['sub'], 'rol' => $p['rol'], 'facultad' => $p['facultad']];

    // Autorización: contexto (facultad) y RBAC (rol)
    if (!in_array($p['facultad'], ZT_FACULTADES, true)) {
        zt_bloquear($servicio, 'politica', "Facultad '{$p['facultad']}' sin acceso a este recurso", 403, $sujeto);
    }
    if ($rolesPermitidos !== [] && !in_array($p['rol'], $rolesPermitidos, true)) {
        $requeridos = implode(', ', $rolesPermitidos);
        zt_bloquear(
            $servicio,
            'politica',
            "RBAC: el rol '{$p['rol']}' no está autorizado para {$servicio} (requiere: {$requeridos})",
            403,
            $sujeto
        );
    }

    return ['servicio' => $servicio, 'payload' => $p, 'sujeto' => $sujeto];
}

/** Respuesta 200 con los datos del servicio. */
function zt_permitir(array $ctx, $datos): void
{
    $rol = $ctx['payload']['rol'];
    zt_responder(200, [
        'ok'             => true,
        'http'           => 200,
        'decision'       => 'PERMITIDO',
        'motivo'         => "Token válido y rol '{$rol}' autorizado para {$ctx['servicio']}",
        'servicio'       => $ctx['servicio'],
        'metodo'         => $_SERVER['REQUEST_METHOD'] ?? 'GET',
        'endpoint'       => $_SERVER['SCRIPT_NAME'] ?? '',
        'sujeto'         => $ctx['sujeto'],
        'nodos'          => zt_nodos($ctx['servicio'], true, 'Firma, expiración y rol verificados'),
        'verificaciones' => zt_verificaciones(null),
        'datos'          => $datos,
        'ts'             => date('c'),
    ]);
}
