<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Core\Sesion;
use App\Excepciones\ErrorValidacion;
use App\Excepciones\ReglaNegocio;
use App\Seguridad\Autenticador2FA;
use App\Seguridad\Sanitizador;
use App\Servicios\ServicioRegistro;

// Crear cuenta: formulario y verificación en dos pasos con código QR
final class RegistroControlador extends Controlador
{
    public function datos(): void
    {
        if (Sesion::usuario()) {
            $this->redirigir('panel');
        }
        $servicio = new ServicioRegistro();
        $datos = $servicio->pendiente()['datos'] ?? ['nombre' => '', 'apellido' => '', 'usuario' => '', 'correo' => ''];
        $errores = [];

        if (Peticion::esPost()) {
            $datos = [
                'nombre'   => Sanitizador::nombre(Peticion::post('nombre')),
                'apellido' => Sanitizador::nombre(Peticion::post('apellido')),
                'usuario'  => Sanitizador::usuario(Peticion::post('usuario')),
                'correo'   => Sanitizador::correo(Peticion::post('correo')),
            ];
            try {
                $servicio->preparar($datos, Peticion::post('clave'), Peticion::post('repetir'));
                $this->redirigir('registro.codigo');
            } catch (ErrorValidacion $e) {
                $errores = $e->errores();
            } catch (ReglaNegocio $e) {
                $errores = ['general' => $e->getMessage()];
            }
        }
        $this->vista('acceso/registro', ['titulo' => 'Crear cuenta', 'datos' => $datos, 'errores' => $errores], 'plantillas/acceso');
    }

    public function codigo(): void
    {
        $servicio = new ServicioRegistro();
        if (!$servicio->pendiente()) {
            $this->redirigir('registro');
        }
        $error = '';
        if (Peticion::esPost()) {
            try {
                $servicio->confirmar(Sanitizador::codigo2fa(Peticion::post('codigo')));
                $this->avisar('exito', 'Cuenta creada. Ya puedes ingresar con tu contraseña y tu código.');
                $this->redirigir('acceso');
            } catch (ReglaNegocio $e) {
                if (!$servicio->pendiente()) {
                    $this->avisar('error', $e->getMessage());
                    $this->redirigir('registro');
                }
                $error = $e->getMessage();
            }
        }
        $r = $servicio->pendiente();
        $this->vista('acceso/registro_codigo', ['titulo' => 'Protege tu cuenta', 'secreto' => $r['secreto'],
            'uri' => (new Autenticador2FA())->uri($r['datos']['usuario'], $r['secreto']), 'error' => $error], 'plantillas/acceso');
    }
}
