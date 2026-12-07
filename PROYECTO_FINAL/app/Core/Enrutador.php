<?php
namespace App\Core;

use App\Excepciones\AccesoDenegado;
use App\Excepciones\NoEncontrado;
use App\Excepciones\SolicitudInvalida;
use App\Seguridad\ProteccionCSRF;

// Decide qué controlador atiende cada petición y aplica en un solo lugar las reglas de acceso:
// método HTTP, token CSRF, sesión iniciada y permiso del rol.
final class Enrutador
{
    /** @param array<string,array> $rutas  ruta => [Controlador, método, 'GET'|'POST'|'AMBOS', acceso] */
    public function __construct(private array $rutas) {}

    public function despachar(): void
    {
        $this->cabecerasSeguridad();
        Sesion::iniciar();

        $ruta = Peticion::get('r', 'inicio');
        if (!isset($this->rutas[$ruta])) {
            throw new NoEncontrado();
        }
        [$controlador, $metodo, $verbo, $acceso] = $this->rutas[$ruta];

        if (($verbo === 'POST' && !Peticion::esPost()) || ($verbo === 'GET' && Peticion::esPost())) {
            throw new NoEncontrado();
        }
        // Todo POST exige el token anti-CSRF
        if (Peticion::esPost() && !ProteccionCSRF::valido()) {
            throw new SolicitudInvalida();
        }

        if ($acceso !== 'publico') {
            $this->exigir($ruta, $acceso);
        }

        $clase = 'App\\Controladores\\' . $controlador;
        (new $clase())->$metodo();
    }

    // $acceso: 'sesion' (cualquier usuario) o la clave de un permiso
    private function exigir(string $ruta, string $acceso): void
    {
        $usuario = Sesion::usuario();
        if (!$usuario) {
            if (Peticion::esperaJson()) {
                throw new AccesoDenegado('Tu sesión terminó. Vuelve a ingresar.');
            }
            header('Location: ' . url('acceso'));
            exit;
        }
        if ($usuario['debe_cambiar_clave'] && !in_array($ruta, ['perfil', 'perfil.clave', 'salir'], true)) {
            Sesion::avisar('info', 'Antes de continuar, cambia la contraseña temporal.');
            header('Location: ' . url('perfil'));
            exit;
        }
        // DRY: el permiso se revisa una vez para todas las páginas; ningún controlador lo repite.
        if ($acceso !== 'sesion' && !Sesion::puede($acceso)) {
            throw new AccesoDenegado();
        }
    }

    private function cabecerasSeguridad(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
        header('Cache-Control: no-store');
    }
}
