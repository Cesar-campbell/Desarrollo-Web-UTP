<p class="rotulo">Paso 2 de 2</p>
<h1>Protege tu cuenta</h1>
<p>Escanea el código con Google Authenticator y escribe los 6 dígitos.</p>
<?php if ($error): ?><div class="aviso aviso-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<div id="qr" class="qr" data-uri="<?= e($uri) ?>"></div>
<details class="clave-manual">
    <summary>No puedo escanear</summary>
    <p class="huella"><?= e(trim(chunk_split($secreto, 4, ' '))) ?></p>
</details>
<form method="post" action="<?= e(url('registro.codigo')) ?>" class="formulario">
    <?= csrf() ?>
    <label for="codigo">Código</label>
    <input id="codigo" name="codigo" class="codigo" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
    <button class="boton boton-grande">Crear mi cuenta</button>
</form>
<p class="tenue"><a href="<?= e(url('registro')) ?>">← Corregir mis datos</a></p>
<script src="assets/js/qrcode.js" defer></script>
<script src="assets/js/qr.js" defer></script>
