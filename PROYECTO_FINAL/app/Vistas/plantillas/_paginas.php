<?php /** @var array $pagina @var string $ruta @var array $filtros */
if ($pagina['paginas'] > 1): ?>
<nav class="paginas" aria-label="Páginas">
    <span><?= (int) $pagina['total'] ?> registros · página <?= (int) $pagina['pagina'] ?> de <?= (int) $pagina['paginas'] ?></span>
    <?php if ($pagina['pagina'] > 1): ?><a class="boton boton-claro" href="<?= e(url($ruta, $filtros + ['pagina' => $pagina['pagina'] - 1])) ?>">← Anterior</a><?php endif; ?>
    <?php if ($pagina['pagina'] < $pagina['paginas']): ?><a class="boton boton-claro" href="<?= e(url($ruta, $filtros + ['pagina' => $pagina['pagina'] + 1])) ?>">Siguiente →</a><?php endif; ?>
</nav>
<?php else: ?>
<p class="tenue paginas"><?= (int) $pagina['total'] ?> registro<?= $pagina['total'] === 1 ? '' : 's' ?></p>
<?php endif; ?>
