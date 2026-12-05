<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Excepciones\ErrorValidacion;
use App\Excepciones\ReglaNegocio;
use App\Modelos\Rol;
use App\Seguridad\Sanitizador;
use App\Seguridad\Validador;

// Roles: permisos y alcance por módulo
final class RolControlador extends Controlador
{
    public function index(): void
    {
        $modelo = new Rol();
        $roles = $modelo->todos();
        $matriz = [];
        foreach ($roles as $r) {
            $matriz[$r['id']] = $modelo->idsPermisos((int) $r['id']);
        }
        $this->vista('roles/index', ['titulo' => 'Roles y permisos', 'roles' => $roles,
            'modulos' => $modelo->permisosPorModulo(), 'matriz' => $matriz]);
    }

    public function formulario(): void
    {
        $modelo = new Rol();
        $id = Peticion::id();
        $actual = $id ? $modelo->exigir($id) : null;
        if (($actual['clave'] ?? '') === 'administrador') {
            $this->avisar('info', 'El rol Administrador tiene el control total y no se modifica.');
            $this->redirigir('roles');
        }
        $datos = $actual ?? ['nombre' => '', 'descripcion' => '', 'activo' => 1, 'es_sistema' => 0, 'clave' => ''];
        $elegidos = $id ? $modelo->idsPermisos($id) : [];
        $errores = [];

        if (Peticion::esPost()) {
            $nombre = Sanitizador::texto(Peticion::post('nombre'), 50);
            $nuevo = [
                'nombre' => $nombre,
                'descripcion' => Sanitizador::texto(Peticion::post('descripcion'), 200),
                'activo' => Peticion::post('activo') === '1' ? 1 : 0,
            ];
            if (!$id) {
                $nuevo['clave'] = Sanitizador::clave($nombre);
            }
            $datos = array_merge($datos, $nuevo);
            $validos = [];
            foreach ($modelo->permisosPorModulo() as $lista) {
                $validos = array_merge($validos, array_map('intval', array_column($lista, 'id')));
            }
            $elegidos = array_values(array_intersect(Sanitizador::ids(Peticion::lista('permisos')), $validos));
            try {
                (new Validador())
                    ->longitud('nombre', $nombre, 3, 50, 'El nombre')
                    ->longitud('descripcion', $nuevo['descripcion'], 5, 200, 'La descripción')
                    ->si($elegidos !== [], 'permisos', 'Elige al menos un permiso.')
                    ->si($id || ($nuevo['clave'] !== '' && !$modelo->existeClave($nuevo['clave'])), 'nombre', 'Ya existe un rol con ese nombre.')
                    ->exigir();
                $modelo->guardar($id, $nuevo, $elegidos);
                $this->avisar('exito', 'Rol guardado.');
                $this->redirigir('roles');
            } catch (ErrorValidacion $e) {
                $errores = $e->errores();
            } catch (ReglaNegocio $e) {
                $errores = ['general' => $e->getMessage()];
            }
        }
        $this->vista('roles/formulario', ['titulo' => $id ? 'Editar rol' : 'Nuevo rol', 'id' => $id, 'datos' => $datos,
            'elegidos' => $elegidos, 'modulos' => $modelo->permisosPorModulo(), 'errores' => $errores]);
    }
}
