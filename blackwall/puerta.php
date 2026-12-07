<?php
/**
 * puerta.php — Las puertas (recursos protegidos).
 *
 * Petición:  GET puerta.php?puerta=notas&modo=zerotrust   con el header  X-Carne: <carné>
 * Lo primero que pasa es la revisión del guardia. Si dice que no, la puerta
 * ni siquiera se entera: no se ejecuta nada del contenido.
 */

declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/guardia.php';

$idPuerta = (string)($_GET['puerta'] ?? '');
if (!isset(PUERTAS[$idPuerta])) {
    responder(404, ['pasa' => false, 'motivo' => 'Esa puerta no existe']);
}

// Solo para la demostración: permite comparar con el modelo tradicional.
$modo  = ($_GET['modo'] ?? '') === 'tradicional' ? 'tradicional' : 'zerotrust';
$carne = trim((string)($_SERVER['HTTP_X_CARNE'] ?? '')) ?: null;

// 1) El guardia revisa
$revision = $modo === 'zerotrust'
    ? guardia_zero_trust($carne, $idPuerta)
    : guardia_tradicional($carne, $idPuerta);

$revision['modo']   = $modo;
$revision['puerta'] = ['id' => $idPuerta, 'titulo' => PUERTAS[$idPuerta]['titulo']];
$revision['contenido'] = null;

// 2) Solo si el guardia dijo que sí, la puerta entrega su contenido
if ($revision['pasa']) {
    $revision['contenido'] = contenido($idPuerta, $revision['datos']);
}

responder($revision['http'], $revision);

/** Lo que hay detrás de cada puerta (datos de ejemplo). */
function contenido(string $idPuerta, array $d): array
{
    switch ($idPuerta) {
        case 'perfil':
            return [
                'columnas' => ['Dato', 'Valor'],
                'filas'    => [
                    ['Nombre', (string)$d['nombre']],
                    ['Rol', nombre_rol((string)$d['rol'])],
                    ['Facultad', 'FISC'],
                    ['Carné emitido', date('H:i:s', (int)($d['emitido'] ?? 0))],
                    ['Carné vence', date('H:i:s', (int)($d['vence'] ?? 0))],
                ],
            ];
        case 'notas':
            return [
                'columnas' => ['Estudiante', 'Parcial 1', 'Parcial 2', 'Proyecto', 'Final'],
                'filas'    => [
                    ['Angel Galvez',   '88', '91', '95', 'A'],
                    ['Moises Cordero', '79', '85', '90', 'B'],
                    ['Irvin Cruz',     '92', '87', '89', 'A'],
                ],
            ];
        case 'matricula':
            return [
                'columnas' => ['Trámite', 'Estudiante', 'Estado'],
                'filas'    => [
                    ['Inclusión de materia', 'Angel Galvez',   'Aprobado'],
                    ['Cambio de grupo',      'Moises Cordero', 'En revisión'],
                    ['Retiro de materia',    'Irvin Cruz',     'Pendiente'],
                ],
            ];
    }
    return ['columnas' => [], 'filas' => []];
}
