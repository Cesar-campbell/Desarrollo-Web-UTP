<header class="titulo">
    <div><p class="rotulo">Consulta en vivo · sin firma</p><h1><?= e($informe->titulo()) ?></h1></div>
    <div class="acciones"><button type="button" class="boton boton-claro" data-imprimir>Imprimir</button></div>
</header>
<nav class="pestanas" aria-label="Tipo de informe">
    <?php foreach (['resultados' => 'Estado de Resultados', 'balance' => 'Balance General', 'diario' => 'Diario General'] as $k => $v): ?>
        <a href="<?= e(url('informes', ['tipo' => $k, 'desde' => $desde, 'hasta' => $hasta])) ?>"<?= $k === $tipo ? ' class="activo"' : '' ?>><?= e($v) ?></a>
    <?php endforeach; ?>
</nav>
<form class="filtros" method="get">
    <input type="hidden" name="r" value="informes"><input type="hidden" name="tipo" value="<?= e($tipo) ?>">
    <label<?= $tipo === 'balance' ? ' hidden' : '' ?>>Desde<input type="date" name="desde" value="<?= e($desde) ?>" required><?= errorCampo($errores, 'desde') ?></label>
    <label><?= $tipo === 'balance' ? 'A la fecha' : 'Hasta' ?><input type="date" name="hasta" value="<?= e($hasta) ?>" required><?= errorCampo($errores, 'hasta') ?></label>
    <button class="boton boton-oscuro">Generar</button>
</form>
<?php if ($d !== null): ?>
<section class="bloque hoja">
    <h2><?= e(APP_EMPRESA) ?><small><?= e($informe->periodoTexto($desde, $hasta)) ?></small></h2>
    <?= App\Core\Vista::generar('informes/_' . $tipo, ['d' => $d], null) ?>
</section>
<?php endif; ?>
