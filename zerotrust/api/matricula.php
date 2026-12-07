<?php
/**
 * api/matricula.php — Servicio protegido: solo rol "asistente".
 */

declare(strict_types=1);

require_once __DIR__ . '/../gateway.php';

$ctx = zt_proteger('Servicio de Matrícula', ['asistente']);

// Datos ficticios para la demostración
zt_permitir($ctx, [
    'periodo'   => 'II Semestre 2026',
    'facultad'  => 'FISC',
    'resumen'   => ['matriculados' => 1240, 'pendientes_pago' => 87, 'retiros' => 12],
    'solicitudes_pendientes' => [
        ['id' => 'MAT-0412', 'tipo' => 'Inclusión de asignatura', 'estado' => 'En revisión'],
        ['id' => 'MAT-0418', 'tipo' => 'Retiro de asignatura',    'estado' => 'Pendiente de firma'],
        ['id' => 'MAT-0425', 'tipo' => 'Cambio de grupo',         'estado' => 'En revisión'],
    ],
]);
