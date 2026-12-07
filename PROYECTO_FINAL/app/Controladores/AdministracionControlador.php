<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Core\Sesion;
use App\Excepciones\ReglaNegocio;
use App\Modelos\IntentoLogin;
use App\Modelos\Presencia;
use App\Modelos\Rol;
use App\Modelos\Usuario;
use App\Seguridad\Sanitizador;

// Panel de Administración: cuentas, conexiones y asignación de roles
final class AdministracionControlador extends Controlador
{
    public function index(): void
    {
        $presencia = (new Presencia())->todas();
        $cuentas = array_map(fn($u) => $u + ['conexion' => $presencia[(int) $u['id']] ?? null], (new Usuario())->conRoles());
        $this->vista('administracion/index', [
            'titulo'    => 'Administración',
            'cuentas'   => $cuentas,
            'enEspera'  => array_values(array_filter($cuentas, fn($u) => $u['activo'] && !$u['roles'])),
            'roles'     => (new Rol())->todos(true),
            'intentos'  => (new IntentoLogin())->recientes(),
        ]);
    }

    public function roles(): void
    {
        $this->intentar(function () {
            $validos = array_map('intval', array_column((new Rol())->todos(true), 'id'));
            $roles = array_values(array_intersect(Sanitizador::ids(Peticion::lista('roles')), $validos));
            (new Usuario())->cambiarRoles(Peticion::id(), $roles);
            $this->avisar('exito', $roles ? 'Roles actualizados.' : 'La cuenta quedó sin roles: no puede ver ningún módulo.');
        });
    }

    // Rechazar una solicitud: sin actividad se elimina; con actividad solo se desactiva
    public function rechazar(): void
    {
        $this->intentar(function () {
            $modelo = new Usuario();
            $id = Peticion::id();
            if ($modelo->tieneActividad($id)) {
                $modelo->cambiarEstado($id, false, Sesion::id());
                $this->avisar('exito', 'Cuenta desactivada. Su actividad se conserva.');
            } else {
                $modelo->eliminar($id, Sesion::id());
                $this->avisar('exito', 'Solicitud rechazada.');
            }
        });
    }

    private function intentar(callable $accion): never
    {
        try {
            $accion();
        } catch (ReglaNegocio $e) {
            $this->avisar('error', $e->getMessage());
        }
        $this->redirigir('administracion');
    }
}
