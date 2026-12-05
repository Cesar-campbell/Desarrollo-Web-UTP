<main>
    <p class="fallo-numero"><?= (int) $estado ?></p>
    <h1><?= $estado === 404 ? 'No lo encontramos' : ($estado === 403 ? 'Acceso restringido' : 'Algo no salió bien') ?></h1>
    <p><?= e($mensaje) ?></p>
    <?php if ($referencia): ?><p class="tenue">Si necesitas ayuda, indica la referencia <b><?= e($referencia) ?></b>.</p><?php endif; ?>
    <a class="boton" href="index.php?r=panel">Volver al inicio</a>
</main>
