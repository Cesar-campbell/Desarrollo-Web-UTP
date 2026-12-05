<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Core\Sesion;
use App\Excepciones\ReglaNegocio;
use App\Seguridad\Sanitizador;
use App\Servicios\ServicioAcceso;

final class AccesoControlador extends Controlador
{
    public function ingresar(): void
    {
        if (Sesion::usuario()) {
            $this->redirigir('panel');
        }
        $usuario = '';
        $error = '';
        if (Peticion::esPost()) {
            $usuario = Sanitizador::usuario(Peticion::post('usuario'));
            try {
                if ($usuario === '' || Peticion::post('clave') === '') {
                    throw new ReglaNegocio('Escribe tu usuario y tu contraseña.');
                }
                $paso = (new ServicioAcceso())->ingresar($usuario, Peticion::post('clave'));
                $this->redirigir($paso === 'codigo' ? 'acceso.codigo' : 'panel');
            } catch (ReglaNegocio $e) {
                $error = $e->getMessage();
            }
        }
        $this->vista('acceso/ingresar', ['titulo' => 'Ingresar', 'usuario' => $usuario, 'error' => $error], 'plantillas/acceso');
    }

    public function codigo(): void
    {
        if (!Sesion::fase1()) {
            $this->redirigir('acceso');
        }
        $error = '';
        if (Peticion::esPost()) {
            try {
                (new ServicioAcceso())->confirmarCodigo(Sanitizador::codigo2fa(Peticion::post('codigo')));
                $this->redirigir('panel');
            } catch (ReglaNegocio $e) {
                if (!Sesion::fase1()) {
                    $this->avisar('error', $e->getMessage());
                    $this->redirigir('acceso');
                }
                $error = $e->getMessage();
            }
        }
        $this->vista('acceso/codigo', ['titulo' => 'Verificación en dos pasos', 'error' => $error], 'plantillas/acceso');
    }

    public function salir(): void
    {
        (new ServicioAcceso())->salir();
        header('Location: ' . url('acceso'));
        exit;
    }
}
