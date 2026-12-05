<header class="titulo"><div><p class="rotulo">Roles</p><h1><?= $id ? e($datos['nombre']) : 'Nuevo rol' ?></h1></div></header>
<?php if (isset($errores['general'])): ?><div class="aviso aviso-error"><?= e($errores['general']) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('roles.form', $id ? ['id' => $id] : [])) ?>" class="bloque formulario rejilla-form">
    <?= csrf() ?>
    <label>Nombre<input name="nombre" value="<?= e($datos['nombre']) ?>" maxlength="50" required><?= errorCampo($errores, 'nombre') ?></label>
    <label>Estado
        <select name="activo"<?= $datos['es_sistema'] ? ' disabled' : '' ?>>
            <option value="1"<?= $datos['activo'] ? ' selected' : '' ?>>Activo</option>
            <option value="0"<?= $datos['activo'] ? '' : ' selected' ?>>Inactivo</option>
        </select>
        <?php if ($datos['es_sistema']): ?><input type="hidden" name="activo" value="1"><small class="tenue">Los roles base permanecen activos.</small><?php endif; ?>
    </label>
    <label class="ancho">Descripción<input name="descripcion" value="<?= e($datos['descripcion']) ?>" maxlength="200" required><?= errorCampo($errores, 'descripcion') ?></label>
    <div class="ancho modulos">
        <?php foreach ($modulos as $modulo => $permisos): ?>
            <fieldset><legend><?= e($modulo) ?></legend>
                <?php foreach ($permisos as $p): $soloGerente = $p['clave'] === 'cierres.autorizar' && $datos['clave'] !== 'gerente'; ?>
                    <label class="opcion"><input type="checkbox" name="permisos[]" value="<?= (int) $p['id'] ?>"<?= in_array((int) $p['id'], $elegidos, true) ? ' checked' : '' ?><?= $soloGerente ? ' disabled' : '' ?>>
                        <span><?= e($p['descripcion']) ?></span></label>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>
    </div>
    <?= errorCampo($errores, 'permisos') ?>
    <p class="ancho acciones"><button class="boton">Guardar rol</button> <a class="boton boton-claro" href="<?= e(url('roles')) ?>">Cancelar</a></p>
</form>
