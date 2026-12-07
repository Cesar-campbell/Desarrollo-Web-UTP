<?php
namespace App\Core;

// Clase base de los controladores
// DRY: los 15 controladores heredan vista(), redirigir(), avisar(), json() y descargar().
abstract class Controlador
{
    protected function vista(string $vista, array $datos = [], ?string $plantilla = 'plantillas/principal'): void
    {
        echo Vista::generar($vista, $datos + ['aviso' => Sesion::tomarAviso()], $plantilla);
    }

    protected function redirigir(string $ruta, array $params = []): never
    {
        header('Location: ' . url($ruta, $params));
        exit;
    }

    protected function avisar(string $tipo, string $texto): void
    {
        Sesion::avisar($tipo, $texto);
    }

    protected function json(bool $success, string $message, array $extra = [], int $estado = 200): never
    {
        http_response_code($estado);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => $success, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function descargar(string $contenido, string $nombre, string $tipo): never
    {
        header('Content-Type: ' . $tipo);
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        header('Content-Length: ' . strlen($contenido));
        echo $contenido;
        exit;
    }
}
