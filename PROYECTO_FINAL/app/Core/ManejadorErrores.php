<?php
namespace App\Core;

use App\Excepciones\ErrorAplicacion;
use App\Excepciones\ErrorValidacion;

// Control de errores centralizado: nada técnico llega a la pantalla; el detalle va al registro
// del servidor con un código de referencia que la persona puede reportar.
final class ManejadorErrores
{
    public static function registrar(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        // Avisos y advertencias de PHP se convierten en excepciones
        set_error_handler(function (int $nivel, string $mensaje, string $archivo, int $linea): bool {
            if (!(error_reporting() & $nivel)) {
                return false;
            }
            if ($nivel === E_DEPRECATED || $nivel === E_USER_DEPRECATED) {
                error_log("[NEXUM aviso] $mensaje en $archivo:$linea");
                return true;
            }
            throw new \ErrorException($mensaje, 0, $nivel, $archivo, $linea);
        });

        set_exception_handler([self::class, 'atender']);

        // Errores fatales que no pasan por las excepciones
        register_shutdown_function(function (): void {
            $ultimo = error_get_last();
            if ($ultimo && in_array($ultimo['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                self::atender(new \ErrorException($ultimo['message'], 0, $ultimo['type'], $ultimo['file'], $ultimo['line']));
            }
        });
    }

    public static function atender(\Throwable $error): void
    {
        $referencia = null;
        if ($error instanceof ErrorAplicacion) {
            $estado  = $error->estadoHttp();
            $mensaje = $error->getMessage();
        } else {
            $estado     = 500;
            $referencia = strtoupper(bin2hex(random_bytes(4)));
            error_log(sprintf('[NEXUM %s] %s: %s en %s:%d', $referencia, $error::class,
                $error->getMessage(), $error->getFile(), $error->getLine()));
            // PDO: si falla la base (PDOException) se muestra un mensaje general; el detalle técnico solo va al log.
            $mensaje = $error instanceof \PDOException
                ? 'No fue posible completar la operación con la base de datos.'
                : 'Ocurrió un problema inesperado.';
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code($estado);
        }

        if (Peticion::esperaJson()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'success' => false,
                'message' => $referencia ? "$mensaje Referencia: $referencia" : $mensaje,
                'errors'  => $error instanceof ErrorValidacion ? $error->errores() : new \stdClass(),
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            echo Vista::generar('errores/error', compact('estado', 'mensaje', 'referencia'), 'plantillas/simple');
        } catch (\Throwable) {
            echo 'Error ' . $estado . '. ' . htmlspecialchars($mensaje);
        }
    }
}
