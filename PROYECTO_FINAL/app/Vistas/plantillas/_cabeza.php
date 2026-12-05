<?php /** @var string $titulo */
$tituloCompleto = $titulo . ' · ' . APP_NOMBRE;
$descripcion ??= 'Sistema financiero para registrar transacciones, llevar el catálogo de cuentas y entregar informes firmados digitalmente.';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="author" content="<?= e(APP_AUTOR) ?>">
<meta name="description" content="<?= e($descripcion) ?>">
<meta name="keywords" content="contabilidad, sistema financiero, diario general, estado de resultados, balance general, firma digital, auditoría">
<meta name="robots" content="<?= e($robots ?? 'noindex, nofollow') ?>">
<meta name="theme-color" content="#212529">
<meta property="og:type" content="website">
<meta property="og:locale" content="es_PA">
<meta property="og:site_name" content="<?= e(APP_NOMBRE) ?>">
<meta property="og:title" content="<?= e($tituloCompleto) ?>">
<meta property="og:description" content="<?= e($descripcion) ?>">
<meta name="csrf-token" content="<?= e(App\Seguridad\ProteccionCSRF::token()) ?>">
<title><?= e($tituloCompleto) ?></title>
<link rel="icon" href="assets/img/marca.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/css/estilo.css">
