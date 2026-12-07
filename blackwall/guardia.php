<?php
/**
 * guardia.php — El guardia que está en CADA puerta.
 *
 * Zero Trust:   hace siempre las 4 preguntas, en orden, y se detiene en el primer "no".
 *   1. ¿Trae carné?
 *   2. ¿El sello es auténtico?   (nadie modificó los datos)
 *   3. ¿Sigue vigente?           (no ha vencido)
 *   4. ¿Tiene permiso para esta puerta?
 *
 * Tradicional:  solo pregunta si trae carné y confía en lo que el carné dice.
 *               (Se incluye para comparar: es el modelo que Zero Trust reemplaza.)
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

const PREGUNTAS = [
    'carne'   => '¿Trae carné?',
    'sello'   => '¿El sello es auténtico?',
    'vigente' => '¿Sigue vigente?',
    'permiso' => '¿Tiene permiso para esta puerta?',
];

/** Separa el carné en datos y sello. Devuelve null si no tiene forma de carné. */
function leer_carne(string $carne): ?array
{
    $partes = explode('.', $carne);
    if (count($partes) !== 2) {
        return null;
    }
    [$parteDatos, $sello] = $partes;
    $json  = b64url_decodificar($parteDatos);
    $datos = $json !== null ? json_decode($json, true) : null;
    if (!is_array($datos) || !isset($datos['nombre'], $datos['rol'], $datos['vence'])) {
        return null;
    }
    return [
        'datos'      => $datos,
        // Se recalcula el sello con la clave secreta y se compara con el que trae el carné
        'sello_ok'   => hash_equals(sellar($parteDatos), $sello),
    ];
}

/** Lista de las 4 preguntas con su estado: si | no | omitida | no_se_pregunta. */
function lista_preguntas(array $respuestas): array
{
    $lista = [];
    foreach (PREGUNTAS as $id => $texto) {
        $lista[] = [
            'id'      => $id,
            'texto'   => $texto,
            'estado'  => $respuestas[$id][0] ?? 'omitida',
            'detalle' => $respuestas[$id][1] ?? 'No hizo falta preguntar',
        ];
    }
    return $lista;
}

function nombre_rol(string $rol): string
{
    return ROLES[$rol] ?? $rol;
}

function quienes_pueden(array $puerta): string
{
    return implode(' o ', array_map('nombre_rol', $puerta['permitidos']));
}

/**
 * Zero Trust: las 4 preguntas, siempre.
 */
function guardia_zero_trust(?string $carne, string $idPuerta): array
{
    $puerta = PUERTAS[$idPuerta];
    $r = [];

    $no = function (string $pregunta, string $detalle, int $http, string $motivo, string $explicacion, string $principio, ?array $datos = null) use (&$r) {
        $r[$pregunta] = ['no', $detalle];
        return [
            'pasa'        => false,
            'http'        => $http,
            'fallo'       => $pregunta,
            'motivo'      => $motivo,
            'explicacion' => $explicacion,
            'principio'   => $principio,
            'datos'       => $datos,
            'preguntas'   => lista_preguntas($r),
        ];
    };

    // 1. ¿Trae carné?
    if ($carne === null || $carne === '') {
        return $no('carne', 'No presentó ningún carné', 401,
            'No presentó carné.',
            'En Zero Trust nadie pasa sin identificarse, aunque ya esté dentro del edificio o de la red.',
            'Verificar siempre');
    }
    $leido = leer_carne($carne);
    if ($leido === null) {
        return $no('carne', 'Lo que presentó no es un carné válido', 401,
            'El carné está dañado o no es un carné.',
            'El guardia no puede leerlo, así que no puede saber quién es. Sin identidad clara, no se pasa.',
            'Verificar siempre');
    }
    $r['carne'] = ['si', 'Presentó un carné'];
    $d = $leido['datos'];

    // 2. ¿El sello es auténtico?
    if (!$leido['sello_ok']) {
        return $no('sello', 'El sello no coincide con los datos', 401,
            'El carné fue alterado: el sello no coincide.',
            'Alguien cambió los datos del carné (por ejemplo, el rol). El sello se calculó con los datos originales y una clave que solo tiene el servidor, así que no se puede rehacer.',
            'Asumir que hay intrusos');
    }
    $r['sello'] = ['si', 'Sello original del servidor'];

    // 3. ¿Sigue vigente?
    $faltan = (int)$d['vence'] - time();
    if ($faltan <= 0) {
        return $no('vigente', 'Venció hace ' . -$faltan . ' s', 401,
            'El carné venció hace ' . -$faltan . ' segundos.',
            'El carné es auténtico, pero ya caducó. Si alguien roba un carné, solo le sirve por poco tiempo.',
            'Verificar siempre', $d);
    }
    $r['vigente'] = ['si', 'Vence en ' . $faltan . ' s'];

    // 4. ¿Tiene permiso para esta puerta?
    $rol = nombre_rol((string)$d['rol']);
    if (!in_array($d['rol'], $puerta['permitidos'], true)) {
        return $no('permiso', "Es {$rol}; aquí solo entra " . quienes_pueden($puerta), 403,
            "{$d['nombre']} es {$rol} y {$puerta['titulo']} es solo para " . quienes_pueden($puerta) . '.',
            'El guardia sabe perfectamente quién es (carné auténtico y vigente), pero cada persona solo abre las puertas que necesita para su trabajo.',
            'Mínimo privilegio', $d);
    }
    $r['permiso'] = ['si', "Es {$rol}: permitido"];

    return [
        'pasa'        => true,
        'http'        => 200,
        'fallo'       => null,
        'motivo'      => "{$d['nombre']} ({$rol}) puede abrir {$puerta['titulo']}.",
        'explicacion' => 'Respondió "sí" a las 4 preguntas. Aun así, en la próxima puerta lo volverán a revisar desde cero.',
        'principio'   => 'Verificar siempre',
        'datos'       => $d,
        'preguntas'   => lista_preguntas($r),
    ];
}

/**
 * Modelo tradicional (para comparar): solo revisa que haya carné y cree lo que dice.
 */
function guardia_tradicional(?string $carne, string $idPuerta): array
{
    $puerta = PUERTAS[$idPuerta];
    $noPregunta = ['no_se_pregunta', 'El modelo tradicional no lo revisa'];
    $r = ['sello' => $noPregunta, 'vigente' => $noPregunta, 'permiso' => $noPregunta];

    $leido = ($carne !== null && $carne !== '') ? leer_carne($carne) : null;
    if ($leido === null) {
        $r['carne'] = ['no', 'No presentó un carné legible'];
        return [
            'pasa'        => false,
            'http'        => 401,
            'fallo'       => 'carne',
            'motivo'      => 'No presentó carné en la entrada.',
            'explicacion' => 'Incluso el modelo tradicional pide identificarse para entrar al edificio.',
            'principio'   => 'Seguridad perimetral',
            'datos'       => null,
            'preguntas'   => lista_preguntas($r),
            'alerta'      => null,
        ];
    }

    $d = $leido['datos'];   // ¡se cree lo que dice el carné sin comprobar el sello!
    $r['carne'] = ['si', 'Presentó un carné'];

    // ¿Qué habría dicho Zero Trust? Sirve para mostrar el riesgo.
    $zt = guardia_zero_trust($carne, $idPuerta);

    return [
        'pasa'        => true,
        'http'        => 200,
        'fallo'       => null,
        'motivo'      => $zt['pasa']
            ? "{$d['nombre']} abrió {$puerta['titulo']}. Aquí ambos modelos coinciden."
            : "{$d['nombre']} abrió {$puerta['titulo']}… pero no debía.",
        'explicacion' => $zt['pasa']
            ? 'La persona sí tenía permiso, así que el resultado es el mismo. La diferencia aparece cuando alguien hace trampa.'
            : 'El guardia solo revisa en la entrada y luego confía en lo que dice el carné. Por eso un carné alterado, vencido o sin permiso abre la puerta.',
        'principio'   => 'Confianza implícita',
        'datos'       => $d,
        'preguntas'   => lista_preguntas($r),
        'alerta'      => $zt['pasa'] ? null : 'Zero Trust lo habría bloqueado. ' . $zt['motivo'],
    ];
}
