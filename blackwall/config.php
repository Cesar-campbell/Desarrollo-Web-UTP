<?php
/**
 * config.php — Quién es quién, qué puertas existen y la clave del sello.
 *
 * Es el único archivo que hay que tocar para cambiar personas, roles o puertas.
 */

declare(strict_types=1);

// Este archivo solo se incluye; abrirlo en el navegador da 404.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

date_default_timezone_set('America/Panama');

/** Clave secreta con la que el servidor sella los carnés. Nunca sale del servidor. */
const CLAVE_SECRETA = 'UTP-FISC-zero-trust-facil-2026';

/** Segundos que dura un carné. */
const DURACION_CARNE = 120;

/** Roles y su nombre para mostrar. */
const ROLES = [
    'profesor'   => 'Profesor',
    'secretaria' => 'Secretaría',
    'estudiante' => 'Estudiante',
];

/** Personas del laboratorio. */
const PERSONAS = [
    'cesar'  => ['nombre' => 'Cesar Campbell', 'iniciales' => 'CC', 'rol' => 'profesor'],
    'nicole' => ['nombre' => 'Nicole Pinto',   'iniciales' => 'NP', 'rol' => 'secretaria'],
    'angel'  => ['nombre' => 'Angel Galvez',   'iniciales' => 'AG', 'rol' => 'estudiante'],
];

/** Puertas (recursos protegidos) y qué roles pueden abrirlas. */
const PUERTAS = [
    'perfil' => [
        'titulo'     => 'Mi perfil',
        'detalle'    => 'Tus propios datos',
        'icono'      => 'usuario',
        'permitidos' => ['profesor', 'secretaria', 'estudiante'],
    ],
    'notas' => [
        'titulo'     => 'Calificaciones',
        'detalle'    => 'Notas de todos los estudiantes',
        'icono'      => 'grafica',
        'permitidos' => ['profesor'],
    ],
    'matricula' => [
        'titulo'     => 'Matrícula',
        'detalle'    => 'Inscripciones y trámites',
        'icono'      => 'carpeta',
        'permitidos' => ['secretaria'],
    ],
];

/* ---------- Utilidades compartidas ---------- */

function b64url_codificar(string $texto): string
{
    return rtrim(strtr(base64_encode($texto), '+/', '-_'), '=');
}

function b64url_decodificar(string $texto): ?string
{
    if (!preg_match('/^[A-Za-z0-9_-]+$/', $texto)) {
        return null;
    }
    $bin = base64_decode(strtr($texto, '-_', '+/'), true);
    return $bin === false ? null : $bin;
}

/**
 * El sello: una "huella" de los datos calculada con la clave secreta (HMAC-SHA256).
 * Si cambia una sola letra de los datos, el sello cambia por completo.
 * Sin la clave secreta es imposible calcular el sello correcto.
 */
function sellar(string $datos): string
{
    return b64url_codificar(hash_hmac('sha256', $datos, CLAVE_SECRETA, true));
}

/** Envía una respuesta JSON y termina. */
function responder(int $http, array $cuerpo): void
{
    http_response_code($http);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
