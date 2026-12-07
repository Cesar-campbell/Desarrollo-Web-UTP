<?php use App\Core\Vista; ?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= Vista::generar('plantillas/_cabeza', compact('titulo'), null) ?>
</head>
<body class="acceso">
<aside class="acceso-marca">
    <a class="marca" href="<?= e(url('inicio')) ?>"><img src="assets/img/marca.svg" alt="" width="40" height="40"><img src="assets/img/palabra.svg" alt="<?= e(APP_NOMBRE) ?>"></a>
    <p class="acceso-lema"><?= e(APP_LEMA) ?></p>
    <div class="libro" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div>
    <p class="acceso-empresa"><?= e(APP_EMPRESA) ?></p>
</aside>
<main class="acceso-lado">
    <div class="acceso-caja">
        <?= Vista::generar('plantillas/_aviso', ['aviso' => $aviso ?? null], null) ?>
        <?= $contenido ?>
    </div>
</main>
<script src="assets/js/app.js"></script>
</body>
</html>
