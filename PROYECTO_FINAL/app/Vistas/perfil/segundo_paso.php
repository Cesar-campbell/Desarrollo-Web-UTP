<header class="titulo"><div><p class="rotulo">Mi cuenta</p><h1>Verificación en dos pasos</h1></div></header>
<div class="dos-columnas">
    <section class="bloque">
        <h2>1. Escanea el código</h2>
        <p>Con Google Authenticator u otra aplicación de códigos.</p>
        <div id="qr" class="qr" data-uri="<?= e($uri) ?>"></div>
        <p class="tenue">O escribe la clave a mano:</p>
        <p class="huella"><?= e(trim(chunk_split($secreto, 4, ' '))) ?></p>
    </section>
    <section class="bloque">
        <h2>2. Confirma</h2>
        <?php if ($error): ?><div class="aviso aviso-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('perfil.segundopaso')) ?>" class="formulario">
            <?= csrf() ?>
            <label>Código de 6 dígitos<input name="codigo" class="codigo" inputmode="numeric" maxlength="6" pattern="\d{6}" required autofocus></label>
            <button class="boton">Activar</button> <a class="boton boton-claro" href="<?= e(url('perfil')) ?>">Cancelar</a>
        </form>
    </section>
</div>
<script src="assets/js/qrcode.js" defer></script>
<script src="assets/js/qr.js" defer></script>
