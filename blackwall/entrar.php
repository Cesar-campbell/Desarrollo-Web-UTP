<?php
/**
 * entrar.php — La recepción: identifica a la persona y le entrega un carné sellado.
 *
 * Petición:  POST {"persona": "cesar"}
 * Respuesta: {"ok": true, "carne": "<datos>.<sello>", "datos": {...}}
 *
 * El carné tiene dos partes separadas por un punto:
 *   datos  → nombre, rol y hora de vencimiento (cualquiera puede leerlos)
 *   sello  → huella de los datos hecha con la clave secreta (nadie puede falsificarla)
 */

declare(strict_types=1);

require __DIR__ . '/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['ok' => false, 'motivo' => 'Usa POST']);
}

$entrada = json_decode(file_get_contents('php://input') ?: '', true);
$id      = is_array($entrada) ? (string)($entrada['persona'] ?? '') : '';
$persona = PERSONAS[$id] ?? null;

if ($persona === null) {
    responder(401, ['ok' => false, 'motivo' => 'Persona desconocida']);
}

$ahora = time();

// Solo para la demostración: emite un carné que ya venció hace un minuto,
// para no tener que esperar a que caduque durante la presentación.
$vencido = is_array($entrada) && !empty($entrada['vencido']);
$emitido = $vencido ? $ahora - DURACION_CARNE - 60 : $ahora;

$datos = [
    'persona' => $id,
    'nombre'  => $persona['nombre'],
    'rol'     => $persona['rol'],
    'emitido' => $emitido,
    'vence'   => $emitido + DURACION_CARNE,
];

$parteDatos = b64url_codificar(json_encode($datos, JSON_UNESCAPED_UNICODE));
$carne      = $parteDatos . '.' . sellar($parteDatos);

responder(200, ['ok' => true, 'carne' => $carne, 'datos' => $datos]);
