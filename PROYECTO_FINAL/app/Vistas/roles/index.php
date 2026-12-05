<header class="titulo">
    <div><p class="rotulo">Permisos y alcance</p><h1>Roles</h1></div>
    <div class="acciones"><?php if (puede('roles.gestionar')): ?><a class="boton" href="<?= e(url('roles.form')) ?>">+ Nuevo rol</a><?php endif; ?></div>
</header>
<section class="tarjetas-rol">
    <?php foreach ($roles as $r): ?>
        <article class="bloque">
            <h2><?= e($r['nombre']) ?><?php if (!$r['activo']): ?> <span class="chip">Inactivo</span><?php endif; ?></h2>
            <p><?= e($r['descripcion']) ?></p>
            <p class="tenue"><?= (int) $r['usuarios'] ?> usuario(s) · <?= (int) $r['permisos'] ?> permiso(s)</p>
            <?php if (puede('roles.gestionar') && $r['clave'] !== 'administrador'): ?><a href="<?= e(url('roles.form', ['id' => $r['id']])) ?>">Modificar alcance →</a><?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<section class="bloque">
    <h2>Matriz de permisos</h2>
    <div class="tabla"><table class="matriz">
        <thead><tr><th>Permiso</th><?php foreach ($roles as $r): ?><th><?= e($r['nombre']) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($modulos as $modulo => $permisos): ?>
            <tr class="grupo"><th colspan="<?= count($roles) + 1 ?>"><?= e($modulo) ?></th></tr>
            <?php foreach ($permisos as $p): ?>
                <tr><td><?= e($p['descripcion']) ?></td>
                <?php foreach ($roles as $r): $si = in_array((int) $p['id'], $matriz[$r['id']], true); ?>
                    <td class="cen"><span class="punto <?= $si ? 'si' : '' ?>" title="<?= $si ? 'Permitido' : 'No permitido' ?>"></span></td>
                <?php endforeach; ?></tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
