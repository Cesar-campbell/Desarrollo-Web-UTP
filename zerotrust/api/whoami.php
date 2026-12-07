<?php
/**
 * api/whoami.php — Cualquier rol autenticado.
 * Devuelve la identidad verificada por el gateway.
 */

declare(strict_types=1);

require_once __DIR__ . '/../gateway.php';

$ctx = zt_proteger('Servicio WhoAmI');   // sin lista de roles: basta con estar autenticado
$p   = $ctx['payload'];

zt_permitir($ctx, [
    'usuario'            => $p['sub'],
    'rol'                => $p['rol'],
    'facultad'           => $p['facultad'],
    'emitido'            => date('H:i:s', $p['iat']),
    'expira'             => date('H:i:s', $p['exp']),
    'segundos_restantes' => $p['exp'] - time(),
]);
