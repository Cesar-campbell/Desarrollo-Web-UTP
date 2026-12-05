<header class="titulo">
    <div><p class="rotulo">Usuarios</p><h1><?= $id ? 'Actualizar usuario' : 'Alta de usuario' ?></h1></div>
</header>
<?php if (isset($errores['general'])): ?><div class="aviso aviso-error"><?= e($errores['general']) ?></div><?php endif; ?>
<form method="post" action="<?= e(url($id ? 'usuarios.editar' : 'usuarios.nuevo', $id ? ['id' => $id] : [])) ?>" class="bloque formulario rejilla-form">
    <?= csrf() ?>
    <label>Nombre<input name="nombre" value="<?= e($datos['nombre']) ?>" maxlength="50" required><?= errorCampo($errores, 'nombre') ?></label>
    <label>Apellido<input name="apellido" value="<?= e($datos['apellido']) ?>" maxlength="50" required><?= errorCampo($errores, 'apellido') ?></label>
    <label>Usuario
        <input name="usuario" value="<?= e($datos['usuario']) ?>" maxlength="20" autocomplete="off"
            <?= $id ? 'readonly' : 'required data-disponible="' . e(url('usuarios.disponible', ['campo' => 'usuario'])) . '"' ?>>
        <?php if ($id): ?><small class="tenue">El nombre de usuario no cambia.</small><?php endif; ?>
        <?= errorCampo($errores, 'usuario') ?></label>
    <label>Correo<input type="email" name="correo" value="<?= e($datos['correo']) ?>" maxlength="100" required
            data-disponible="<?= e(url('usuarios.disponible', ['campo' => 'correo', 'id' => $id])) ?>"><?= errorCampo($errores, 'correo') ?></label>
    <?php if (!$id): ?>
    <label class="ancho">Contraseña temporal
        <span class="con-boton"><input type="password" name="clave" id="clave" maxlength="72" autocomplete="new-password" required data-fuerza><button type="button" data-ver="clave">Ver</button></span>
        <meter class="fuerza" min="0" max="5" low="3" high="4" optimum="5" value="0"></meter>
        <small class="tenue">La persona deberá cambiarla al ingresar por primera vez.</small>
        <?= errorCampo($errores, 'clave') ?></label>
    <?php endif; ?>
    <fieldset class="ancho"><legend>Roles</legend>
        <div class="opciones">
        <?php foreach ($roles as $r): ?>
            <label class="opcion"><input type="checkbox" name="roles[]" value="<?= (int) $r['id'] ?>"<?= in_array((int) $r['id'], $rolesElegidos, true) ? ' checked' : '' ?>>
                <span><b><?= e($r['nombre']) ?></b><small><?= e($r['descripcion']) ?></small></span></label>
        <?php endforeach; ?>
        </div>
        <?= errorCampo($errores, 'roles') ?>
    </fieldset>
    <p class="ancho acciones"><button class="boton">Guardar</button>
        <a class="boton boton-claro" href="<?= e(url($id ? 'usuarios.ver' : 'usuarios', $id ? ['id' => $id] : [])) ?>">Cancelar</a></p>
</form>
