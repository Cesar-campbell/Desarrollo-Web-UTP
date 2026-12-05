<header class="titulo"><div><p class="rotulo">Mi cuenta</p><h1><?= e($u['nombre'] . ' ' . $u['apellido']) ?></h1></div></header>
<div class="dos-columnas">
    <section class="bloque">
        <h2>Cambiar contraseña</h2>
        <form method="post" action="<?= e(url('perfil.clave')) ?>" class="formulario">
            <?= csrf() ?>
            <label>Actual<input type="password" name="actual" required autocomplete="current-password"><?= errorCampo($errores, 'actual') ?></label>
            <label>Nueva<span class="con-boton"><input type="password" name="nueva" id="nueva" maxlength="72" required autocomplete="new-password" data-fuerza><button type="button" data-ver="nueva">Ver</button></span>
                <meter class="fuerza" min="0" max="5" low="3" high="4" optimum="5" value="0"></meter><?= errorCampo($errores, 'nueva') ?></label>
            <label>Repetir<input type="password" name="repetir" maxlength="72" required autocomplete="new-password"><?= errorCampo($errores, 'repetir') ?></label>
            <button class="boton">Actualizar contraseña</button>
        </form>
    </section>
    <section class="bloque">
        <h2>Verificación en dos pasos</h2>
        <?php if ($u['dosfa_activo']): ?>
            <p><span class="chip chip-bien">Activada</span></p>
            <form method="post" action="<?= e(url('perfil.segundopaso')) ?>" class="formulario">
                <?= csrf() ?><input type="hidden" name="accion" value="desactivar">
                <label>Código actual<input name="codigo" inputmode="numeric" maxlength="6" pattern="\d{6}" required></label>
                <button class="boton boton-claro">Desactivar</button>
            </form>
        <?php else: ?>
            <p>Protege tu cuenta pidiendo un código de tu teléfono al ingresar.</p>
            <a class="boton" href="<?= e(url('perfil.segundopaso')) ?>">Activar</a>
        <?php endif; ?>
    </section>
</div>
<?php if ($esGerente && !$u['debe_cambiar_clave']): ?>
<section class="bloque bloque-acento">
    <h2>Certificado de firma</h2>
    <?php if ($certificado): ?>
        <dl class="datos"><dt>Estado</dt><dd><span class="chip chip-bien">Vigente</span></dd>
            <dt>Válido hasta</dt><dd><?= e(fecha($certificado['valido_hasta'])) ?></dd>
            <dt>Huella</dt><dd class="huella"><?= e($certificado['huella']) ?></dd></dl>
    <?php else: ?><p>Todavía no tienes certificado. Sin él no puedes autorizar cierres.</p><?php endif; ?>
    <details<?= $certificado ? '' : ' open' ?>><summary><?= $certificado ? 'Emitir uno nuevo (reemplaza al actual)' : 'Crear certificado' ?></summary>
        <form method="post" action="<?= e(url('perfil.firma')) ?>" class="formulario rejilla-form">
            <?= csrf() ?>
            <label class="ancho">Tu contraseña de ingreso<input type="password" name="actual" required autocomplete="current-password"><?= errorCampo($errores, 'actual_firma') ?></label>
            <label>Clave de firma<input type="password" name="clave_firma" maxlength="72" required autocomplete="new-password"><?= errorCampo($errores, 'clave_firma') ?></label>
            <label>Repetir clave de firma<input type="password" name="repetir_firma" maxlength="72" required autocomplete="new-password"><?= errorCampo($errores, 'repetir_firma') ?></label>
            <p class="ancho nota">La clave de firma solo la conoces tú y no se guarda en ningún lado. Si la olvidas, emite un certificado nuevo.</p>
            <p class="ancho"><button class="boton">Crear certificado</button></p>
        </form>
    </details>
</section>
<?php endif; ?>
