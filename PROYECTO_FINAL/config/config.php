<?php
// config/config.php - Ajustes generales. Se pueden sobrescribir con variables de entorno.

const APP_NOMBRE   = 'NEXUM';
const APP_LEMA     = 'Todo queda enlazado.';
// DRY: el nombre de la empresa vive solo aquí; sale en pantallas, informes, PDF y certificados.
const APP_EMPRESA  = 'NextSystem S.A.';
const APP_AUTOR    = 'Cesar Campbell';
const APP_MONEDA   = 'B/.';
const APP_ZONA     = 'America/Panama';
const REPO_URL     = 'https://github.com/Cesar-campbell/Desarrollo-Web-UTP/tree/main/PROYECTO_FINAL';

// Base de datos. Las cuentas se crean en database/database.sql con privilegios mínimos.
// PDO: datos de conexión. DSN = tipo de base (mysql), servidor y nombre de la base. Usuarios y claves abajo.
define('DB_DSN', getenv('BALANZA_DB_DSN') ?: 'mysql:host=localhost;dbname=balanza_db;charset=utf8mb4');
const DB_CUENTAS = [
    'app'     => ['usuario' => 'balanza_app',     'clave' => 'Bal4nza#App2026'],
    'lectura' => ['usuario' => 'balanza_lectura', 'clave' => 'Bal4nza#Lee2026'],
];

// Clave del sello (HMAC) que protege la bitácora y los informes. Vive FUERA de la base de datos:
// quien solo tenga acceso a la base no puede recalcular los sellos. Cámbiala en una instalación real
// (antes de registrar datos: si cambia, los sellos anteriores dejan de coincidir).
define('APP_CLAVE_SELLO', getenv('BALANZA_CLAVE_SELLO') ?: 'cambia-esta-clave-balanza-utp-2026-9f3b1c7a5d20e864');

// Acceso
const SESION_INACTIVIDAD   = 1800;  // segundos sin actividad antes de cerrar la sesión
const TIEMPO_FASE_CODIGO   = 300;   // segundos para escribir el código del segundo paso
const MAX_FALLOS_BLOQUEO   = 5;     // fallos en la ventana que bloquean al usuario
const MAX_CUENTAS_EN_ESPERA = 20;  // cuentas nuevas sin rol que se admiten a la vez
const MAX_REGISTROS_HORA = 8;      // cuentas nuevas por dirección IP en una hora
const VENTANA_BLOQUEO_MIN  = 15;
const CLAVE_LONGITUD_MIN   = 10;

const POR_PAGINA = 10;
