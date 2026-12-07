<?php
use App\Core\Sesion;
use App\Modelos\IntentoLogin;

$enLinea = count(array_filter($cuentas, fn($u) => $u['conexion']['en_linea'] ?? false));
$protegidas = count(array_filter($cuentas, fn($u) => $u['dosfa_activo']));

// Casillas de roles de una cuenta
$casillas = function (array $u) use ($roles): void { ?>
    <div class="fichas">
    <?php foreach ($roles as $r): ?>
        <label class="ficha" title="<?= e($r['descripcion']) ?>"><input type="checkbox" name="roles[]" value="<?= (int) $r['id'] ?>"<?= isset($u['roles'][(int) $r['id']]) ? ' checked' : '' ?>><span><?= e($r['nombre']) ?></span></label>
    <?php endforeach; ?>
    </div>
<?php };
?>
<header class="titulo">
    <div><p class="rotulo">Control de acceso</p><h1>Administración</h1></div>
    <div class="acciones">
        <?php if (puede('usuarios.crear')): ?><a class="boton boton-claro" href="<?= e(url('usuarios.nuevo')) ?>">+ Alta de usuario</a><?php endif; ?>
        <?php if (puede('roles.gestionar')): ?><a class="boton" href="<?= e(url('roles.form')) ?>">+ Nuevo rol</a><?php endif; ?>
    </div>
</header>

<section class="cifras">
    <article class="cifra cifra-mayor"><p>Cuentas</p><strong><?= count($cuentas) ?></strong></article>
    <article class="cifra<?= $enEspera ? ' cifra-acento' : '' ?>"><p>Esperando rol</p><strong><?= count($enEspera) ?></strong></article>
    <article class="cifra"><p>En línea</p><strong><?= $enLinea ?></strong></article>
    <article class="cifra"><p>Con dos pasos</p><strong><?= $protegidas ?></strong></article>
</section>

<?php if ($enEspera): ?>
<section class="bloque">
    <h2>Solicitudes de acceso</h2>
    <ul class="solicitudes">
    <?php foreach ($enEspera as $u): ?>
        <li>
            <div class="quien">
                <b><?= e($u['nombre'] . ' ' . $u['apellido']) ?></b>
                <small><?= e($u['usuario']) ?> · <?= e($u['correo']) ?></small>
                <small>Creada el <?= e(fechaHora($u['creado_en'])) ?><?= $u['dosfa_activo'] ? ' · con dos pasos' : '' ?></small>
            </div>
            <form method="post" action="<?= e(url('administracion.roles')) ?>">
                <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <?php $casillas($u); ?>
                <button class="boton">Dar acceso</button>
            </form>
            <form method="post" action="<?= e(url('administracion.rechazar')) ?>" data-confirmar="¿Rechazar la cuenta de <?= e($u['usuario']) ?>?">
                <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="boton boton-claro">Rechazar</button>
            </form>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="bloque">
    <h2>Personas y conexiones</h2>
    <div class="tabla"><table>
        <thead><tr><th>Persona</th><th>Roles</th><th>Conexión</th><th>Dos pasos</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($cuentas as $u): $c = $u['conexion']; ?>
            <tr class="<?= $u['activo'] ? '' : 'inactivo' ?>">
                <td><b><?= e($u['nombre'] . ' ' . $u['apellido']) ?></b><small><?= e($u['usuario']) ?><?= (int) $u['id'] === Sesion::id() ? ' · tú' : '' ?></small></td>
                <td>
                    <details class="editar-roles">
                        <summary><?= e(implode(', ', $u['roles']) ?: 'Sin rol') ?></summary>
                        <form method="post" action="<?= e(url('administracion.roles')) ?>">
                            <?= csrf() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <?php $casillas($u); ?>
                            <button class="boton boton-oscuro">Guardar</button>
                        </form>
                    </details>
                </td>
                <td>
                    <?php if ($c && $c['en_linea']): ?><span class="pulso">En línea</span>
                    <?php else: ?><span><?= e(fechaHora($c['vista_en'] ?? $u['ultimo_acceso'])) ?></span><?php endif; ?>
                    <?php if ($c): ?><small><?= e($c['dispositivo']) ?> · <?= e($c['ip']) ?></small><?php endif; ?>
                </td>
                <td><span class="chip <?= $u['dosfa_activo'] ? 'chip-bien' : '' ?>"><?= $u['dosfa_activo'] ? 'Activa' : 'No' ?></span></td>
                <td><span class="chip <?= $u['activo'] ? 'chip-bien' : '' ?>"><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="der"><a href="<?= e(url('usuarios.ver', ['id' => $u['id']])) ?>">Abrir →</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<div class="dos-columnas">
    <section class="bloque">
        <h2>Accesos recientes</h2>
        <div class="tabla"><table>
            <thead><tr><th>Cuándo</th><th>Usuario</th><th>Resultado</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($intentos as $i): ?>
                <tr>
                    <td><?= e(fechaHora($i['creado_en'])) ?></td><td><?= e($i['usuario']) ?></td>
                    <td><span class="chip <?= $i['resultado'] === 'codigo_ok' ? 'chip-bien' : 'chip-mal' ?>"><?= e(IntentoLogin::RESULTADOS[$i['resultado']] ?? $i['resultado']) ?></span></td>
                    <td><?= e($i['ip']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$intentos): ?><tr><td colspan="4" class="vacio">Todavía no hay accesos.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
    <section class="bloque">
        <h2>Roles</h2>
        <ul class="lista-roles">
        <?php foreach ($roles as $r): ?>
            <li>
                <span><b><?= e($r['nombre']) ?></b><small><?= (int) $r['permisos'] ?> permisos · <?= (int) $r['usuarios'] ?> <?= (int) $r['usuarios'] === 1 ? 'persona' : 'personas' ?></small></span>
                <?php if (puede('roles.gestionar') && $r['clave'] !== 'administrador'): ?><a href="<?= e(url('roles.form', ['id' => $r['id']])) ?>">Permisos →</a><?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
    </section>
</div>
