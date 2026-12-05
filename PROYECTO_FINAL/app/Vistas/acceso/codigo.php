<p class="rotulo">Segundo paso</p>
<h1>Escribe tu código</h1>
<p>Abre Google Authenticator y escribe los 6 dígitos.</p>
<?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('acceso.codigo')) ?>" class="formulario">
    <?= csrf() ?>
    <label for="codigo">Código</label>
    <input id="codigo" name="codigo" class="codigo" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
    <button class="boton boton-grande">Confirmar</button>
</form>
<p class="tenue"><a href="<?= e(url('acceso')) ?>">← Usar otra cuenta</a></p>
