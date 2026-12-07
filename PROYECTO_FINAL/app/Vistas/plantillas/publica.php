<?php use App\Core\Vista; use App\Core\Sesion; $dentro = Sesion::usuario(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
<?= Vista::generar('plantillas/_cabeza', ['titulo' => $titulo, 'robots' => 'index, follow',
    'descripcion' => 'Por qué una empresa necesita registrar sus transacciones en un sistema confiable: trazabilidad, control preventivo e informes firmados.'], null) ?>
</head>
<body class="publica">
<header class="p-barra">
    <a class="marca" href="<?= e(url('inicio')) ?>"><img src="assets/img/marca.svg" alt="" width="32" height="32"><img src="assets/img/palabra.svg" alt="<?= e(APP_NOMBRE) ?>"></a>
    <nav>
        <a href="<?= e(url('inicio')) ?>#importancia">Por qué importa</a>
        <a href="<?= e(url('inicio')) ?>#bondades">Bondades</a>
        <a href="<?= e(url('inicio')) ?>#valor">Valor estratégico</a>
        <a href="<?= e(url('verificar')) ?>">Verificar informe</a>
        <a class="boton" href="<?= e(url($dentro ? 'panel' : 'acceso')) ?>"><?= $dentro ? 'Ir al panel' : 'Ingresar' ?></a>
    </nav>
</header>
<main><?= $contenido ?></main>
<footer class="p-pie">
    <p><b><?= e(APP_NOMBRE) ?></b> · <?= e(APP_LEMA) ?></p>
    <p>Desarrollo Web · Universidad Tecnológica de Panamá · <a href="<?= e(REPO_URL) ?>" rel="noopener">Repositorio del proyecto</a></p>
</footer>
<script src="assets/js/app.js"></script>
</body>
</html>
