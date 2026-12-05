<?php if (!empty($aviso)): ?>
    <div class="aviso aviso-<?= e($aviso['tipo']) ?>" role="alert">
        <span><?= e($aviso['texto']) ?></span>
        <button type="button" class="aviso-cerrar" data-cerrar aria-label="Cerrar">×</button>
    </div>
<?php endif; ?>
