<?php
// index.php - Punto de entrada: manda al panel si ya hay acceso, y al login si no.
require __DIR__ . '/inicio.php';
redirigir(usuarioAutenticado() ? 'dashboard.php' : 'login.php');
