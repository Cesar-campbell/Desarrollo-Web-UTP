<?php
/**
 * api/notas.php — Servicio protegido: solo rol "profesor".
 */

declare(strict_types=1);

require_once __DIR__ . '/../gateway.php';

$ctx = zt_proteger('Servicio de Notas', ['profesor']);

// Datos ficticios para la demostración
zt_permitir($ctx, [
    'curso'       => 'Desarrollo de Software VII',
    'grupo'       => '1IL-131',
    'periodo'     => 'II Semestre 2026',
    'calificaciones' => [
        ['estudiante' => 'Cesar Campbell', 'parcial_1' => 91, 'parcial_2' => 88, 'proyecto' => 95, 'final' => 'A'],
        ['estudiante' => 'Nicole Pinto'  , 'parcial_1' => 78, 'parcial_2' => 84, 'proyecto' => 80, 'final' => 'B'],
        ['estudiante' => 'Angel Galvez'  , 'parcial_1' => 65, 'parcial_2' => 72, 'proyecto' => 70, 'final' => 'C'],
        ['estudiante' => 'Moises Cordero', 'parcial_1' => 85, 'parcial_2' => 90, 'proyecto' => 88, 'final' => 'B'],
    ],
]);
