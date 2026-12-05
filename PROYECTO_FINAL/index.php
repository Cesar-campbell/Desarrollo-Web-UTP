<?php
// index.php - Controlador frontal: todas las peticiones entran por aquí (?r=ruta).
require __DIR__ . '/app/arranque.php';

(new App\Core\Enrutador(require __DIR__ . '/app/rutas.php'))->despachar();
