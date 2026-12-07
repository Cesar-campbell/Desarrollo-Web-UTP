<p class="rotulo">Acceso</p>
<h1>Ingresar</h1>
<?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('acceso')) ?>" class="formulario" novalidate>
    <?= csrf() ?>
    <label for="usuario">Usuario</label>
    <input id="usuario" name="usuario" value="<?= e($usuario) ?>" maxlength="20" autocomplete="username" required autofocus>
    <label for="clave">Contraseña</label>
    <div class="con-boton">
        <input type="password" id="clave" name="clave" maxlength="72" autocomplete="current-password" required>
        <button type="button" data-ver="clave">Ver</button>
    </div>
    <button class="boton boton-grande">Entrar</button>
</form>
<p class="alta">¿Primera vez? <a href="<?= e(url('registro')) ?>">Crear cuenta →</a></p>
<p class="tenue"><a href="<?= e(url('inicio')) ?>">← Volver al inicio</a></p>
