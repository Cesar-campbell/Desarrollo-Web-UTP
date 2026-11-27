<?php
// config.php - Ajustes de la aplicación y de la base de datos.
// Las cuentas de MySQL se crean en database.sql con privilegios mínimos (nunca root).

const APP_NOMBRE   = 'Cerrojo';
const DB_HOST      = 'localhost';
const DB_NOMBRE    = 'login2fa_db';

// rol => credenciales
const DB_CUENTAS = [
    'app'     => ['usuario' => 'login_app',     'clave' => 'App2fa#Utp2026'],
    'lectura' => ['usuario' => 'login_lectura', 'clave' => 'Lee2fa#Utp2026'],
];

// Segundos que dura la fase "ya puse la clave, falta el código"
const TIEMPO_FASE_CODIGO = 300;
// Intentos permitidos para el código de 6 dígitos
const MAX_INTENTOS_CODIGO = 5;

// Fallos (clave o código) en 15 minutos que bloquean temporalmente al usuario
const MAX_FALLOS_BLOQUEO = 5;
