<?php
use App\Core\Peticion;
use App\Core\Sesion;
use App\Core\Vista;

$u = Sesion::usuario();
$ruta = Peticion::get('r', 'inicio');
$menu = [
    ['panel',     'Panel',              null],
    ['diario',    'Diario general',     'transacciones.ver'],
    ['cuentas',   'Catálogo de cuentas','cuentas.ver'],
    ['informes',  'Informes',           'informes.ver'],
    ['cierres',   'Cierres y firmas',   'cierres.ver'],
    ['auditoria', 'Auditoría',          'auditoria.ver'],
    ['administracion', 'Administración', 'usuarios.editar'],
    ['usuarios',  'Usuarios',           'usuarios.ver'],
    ['roles',     'Roles y permisos',   'roles.ver'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php // DRY: _cabeza y _aviso se comparten entre las plantillas principal, acceso y pública. ?>
<?= Vista::generar('plantillas/_cabeza', compact('titulo'), null) ?>
</head>
<body class="app">
<a class="saltar" href="#contenido">Saltar al contenido</a>
<aside class="lateral" id="lateral">
    <a class="marca" href="<?= e(url('panel')) ?>"><img src="assets/img/marca.svg" alt="" width="34" height="34"><img src="assets/img/palabra.svg" alt="<?= e(APP_NOMBRE) ?>"></a>
    <p class="lateral-empresa"><?= e(APP_EMPRESA) ?></p>
    <nav aria-label="Módulos">
        <?php $n = 0; foreach ($menu as [$destino, $texto, $permiso]): if ($permiso && !puede($permiso)) continue; ?>
            <a href="<?= e(url($destino)) ?>"<?= explode('.', $ruta)[0] === $destino ? ' class="activo" aria-current="page"' : '' ?>>
                <i><?= str_pad((string) ++$n, 2, '0', STR_PAD_LEFT) ?></i><?= e($texto) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="lateral-pie">
        <a class="persona" href="<?= e(url('perfil')) ?>">
            <b><?= e(mb_substr($u['nombre'], 0, 1) . mb_substr($u['apellido'], 0, 1)) ?></b>
            <span><?= e($u['nombre'] . ' ' . $u['apellido']) ?><small><?= e(implode(', ', $u['roles']) ?: 'Sin rol') ?></small></span>
        </a>
        <form method="post" action="<?= e(url('salir')) ?>"><?= csrf() ?><button class="salir">Cerrar sesión</button></form>
    </div>
</aside>
<div class="cuerpo">
    <button type="button" class="menu-movil" data-menu aria-controls="lateral">☰ Menú</button>
    <main id="contenido">
        <?= Vista::generar('plantillas/_aviso', ['aviso' => $aviso ?? null], null) ?>
        <?= $contenido ?>
    </main>
</div>
<script src="assets/js/app.js"></script>
<?php foreach ($scripts ?? [] as $s): ?><script src="<?= e($s) ?>"></script><?php endforeach; ?>
</body>
</html>
