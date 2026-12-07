<p class="rotulo">Paso 1 de 2</p>
<h1>Crear cuenta</h1>
<?php if (isset($errores['general'])): ?><div class="aviso aviso-error" role="alert"><?= e($errores['general']) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('registro')) ?>" class="formulario" novalidate>
    <?= csrf() ?>
    <div class="en-linea">
        <label>Nombre<input name="nombre" value="<?= e($datos['nombre']) ?>" maxlength="50" autocomplete="given-name" required autofocus><?= errorCampo($errores, 'nombre') ?></label>
        <label>Apellido<input name="apellido" value="<?= e($datos['apellido']) ?>" maxlength="50" autocomplete="family-name" required><?= errorCampo($errores, 'apellido') ?></label>
    </div>
    <label>Usuario<input name="usuario" value="<?= e($datos['usuario']) ?>" maxlength="20" autocomplete="username" required><?= errorCampo($errores, 'usuario') ?></label>
    <label>Correo<input type="email" name="correo" value="<?= e($datos['correo']) ?>" maxlength="100" autocomplete="email" required><?= errorCampo($errores, 'correo') ?></label>
    <label>Contraseña
        <span class="con-boton"><input type="password" name="clave" id="clave" maxlength="72" autocomplete="new-password" required data-fuerza><button type="button" data-ver="clave">Ver</button></span>
        <meter class="fuerza" min="0" max="5" low="3" high="4" optimum="5" value="0"></meter>
        <small class="tenue">Mínimo <?= (int) CLAVE_LONGITUD_MIN ?> caracteres, con mayúscula, minúscula, número y símbolo.</small>
        <?= errorCampo($errores, 'clave') ?></label>
    <label>Repite la contraseña<input type="password" name="repetir" maxlength="72" autocomplete="new-password" required><?= errorCampo($errores, 'repetir') ?></label>
    <button class="boton boton-grande">Continuar</button>
</form>
<p class="tenue">¿Ya tienes cuenta? <a href="<?= e(url('acceso')) ?>">Ingresar</a></p>
