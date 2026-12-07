# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Qué es este repo

Repositorio de laboratorios del curso Desarrollo Web (UTP). El README y los comentarios están en español; mantén ese idioma. Cada carpeta es un laboratorio independiente, no hay build ni tests a nivel raíz. Se sirve con Apache desde `/var/www/html/`, así que los scripts PHP se prueban por navegador (`http://localhost/Desarrollo-Web-UTP/...`) o con `php archivo.php`.

## Estructura

- `LAB_1_PHP`, `Laboratorio_2`, `LAB_4_POO`, `practicas`, `problemas_basico`, `Taller-Aspirantes`: PHP/HTML plano, un archivo por ejercicio. `Taller-Aspirantes` no usa base de datos y guarda fotos en `uploaded_files/`.
- `zerotrust/`: ejercicio de autenticación (gateway/guardia) en PHP plano, con sus propias `docs/` y `pruebas/`.
- `PROYECTO_FINAL/`: examen semestral, sistema financiero "NEXUM" (PHP MVC sin framework, MariaDB `balanza_db`, TCPDF + OpenSSL). Entrada única `index.php?r=ruta`; ver su `README.md`. La base se crea con `sudo mariadb < database/database.sql` (la borra y recrea). `pruebas/prueba_completa.php` es la prueba de punta a punta (modifica datos). La interfaz no muestra texto técnico.
- `blackwall/` (antes `zerotrust-facil/`): el proyecto final. Contiene el ejercicio zero trust fácil en PHP plano (`entrar.php`, `puerta.php`, `guardia.php`) y `proyecto-final/`, con la app real Blackwall (Docker: OpenLDAP + Keycloak + PHP; ver `blackwall/RESUMEN.md` y `blackwall/proyecto-final/RESUMEN.md`). Lo que no es la web está en `proyecto-final/recursos-varios-blackwall/`.
- `extras/brave-style.css`: CSS compartido; los labs 1 y 2 lo enlazan con `../extras/brave-style.css`, así que no muevas esas carpetas sin actualizar las rutas.
- `index.php` (raíz): menú automático que lista archivos. Las subcarpetas lo reutilizan con un `index.php` de una línea que lo incluye; usa `$_SERVER['SCRIPT_FILENAME']` para saber qué carpeta mostrar. Si agregas una carpeta de laboratorio, copia ese `index.php` de una línea.
- Hay que mantener actualizado el `README.md` raíz cuando se agregan o renombran carpetas (los commits recientes lo hacen).

## LAB_5_LARAVEL (única app con tooling)

Laravel 13, PHP ^8.3, Breeze, SQLite (`DB_CONNECTION=sqlite`), Tailwind 4 + Vite. Ejecutar desde `LAB_5_LARAVEL/`:

```
composer setup          # install, .env, key:generate, migrate, npm install, build
composer dev            # servidor de desarrollo (php artisan dev)
composer test           # limpia config y corre php artisan test
php artisan test --filter=NombreDelTest   # un solo test
./vendor/bin/pint       # formato de código (Laravel Pint)
npm run build           # compilar assets
```

Arquitectura: auth y perfil vienen de Breeze (`routes/auth.php`, `ProfileController`). El CRUD de `Product` se generó con `ibex/crud-generator` (config en `config/crud.php`) y está registrado con `Route::resource('products', ...)` dentro del grupo `auth` en `routes/web.php`; usa `ProductRequest` para validación y vistas en `resources/views/product/`.

`vendor/` y `node_modules/` están en el directorio; no los leas ni busques dentro de ellos.
