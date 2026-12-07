<?php
namespace App\Core;

use App\Modelos\Presencia;
use App\Modelos\Usuario;

// Manejo de la sesión. Dos fases cuando hay segundo paso:
//   fase1  -> la contraseña fue correcta, falta el código
//   acceso -> sesión completa
final class Sesion
{
    private static ?array $usuario = null;

    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        session_name('NEXUM');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    public static function iniciarFase1(int $usuarioId): void
    {
        session_regenerate_id(true);
        $_SESSION['fase1'] = ['id' => $usuarioId, 'hora' => time(), 'intentos' => 0];
    }

    public static function fase1(): ?array
    {
        $fase = $_SESSION['fase1'] ?? null;
        if (!$fase || time() - $fase['hora'] > TIEMPO_FASE_CODIGO) {
            unset($_SESSION['fase1']);
            return null;
        }
        return $fase;
    }

    public static function completarAcceso(int $usuarioId): void
    {
        session_regenerate_id(true);
        unset($_SESSION['fase1']);
        $_SESSION['acceso'] = ['id' => $usuarioId, 'actividad' => time()];
        self::$usuario = null;
    }

    // Usuario de la sesión, releído de la base en cada petición: si lo desactivan o le cambian
    // los roles, el efecto es inmediato.
    public static function usuario(): ?array
    {
        if (self::$usuario !== null) {
            return self::$usuario;
        }
        $acceso = $_SESSION['acceso'] ?? null;
        if (!$acceso) {
            return null;
        }
        if (time() - $acceso['actividad'] > SESION_INACTIVIDAD) {
            self::cerrar();
            self::iniciar();
            self::avisar('info', 'Tu sesión se cerró por inactividad.');
            return null;
        }
        $usuario = (new Usuario())->conAcceso($acceso['id']);
        if (!$usuario || !$usuario['activo']) {
            self::cerrar();
            return null;
        }
        $_SESSION['acceso']['actividad'] = time();
        (new Presencia())->marcar((int) $usuario['id']);
        return self::$usuario = $usuario;
    }

    public static function id(): int
    {
        return (int) (self::usuario()['id'] ?? 0);
    }

    public static function puede(string $permiso): bool
    {
        return in_array($permiso, self::usuario()['permisos'] ?? [], true);
    }

    public static function tieneRol(string $clave): bool
    {
        return isset(self::usuario()['roles'][$clave]);
    }

    public static function avisar(string $tipo, string $texto): void
    {
        $_SESSION['aviso'] = ['tipo' => $tipo, 'texto' => $texto];
    }

    public static function tomarAviso(): ?array
    {
        $aviso = $_SESSION['aviso'] ?? null;
        unset($_SESSION['aviso']);
        return $aviso;
    }

    public static function cerrar(): void
    {
        self::$usuario = null;
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
