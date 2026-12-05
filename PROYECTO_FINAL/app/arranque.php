<?php
// app/arranque.php - Preparación común: autoload, configuración, errores y zona horaria.
define('RAIZ', dirname(__DIR__));

if (!is_file(RAIZ . '/vendor/autoload.php')) {
    http_response_code(500);
    exit('Faltan las dependencias. Ejecuta "composer install" dentro de la carpeta del proyecto.');
}
require RAIZ . '/vendor/autoload.php';
require RAIZ . '/config/config.php';
require RAIZ . '/app/ayudas.php';

date_default_timezone_set(APP_ZONA);
mb_internal_encoding('UTF-8');

App\Core\ManejadorErrores::registrar();
