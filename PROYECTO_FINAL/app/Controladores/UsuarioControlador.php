<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Core\Sesion;
use App\Excepciones\ErrorValidacion;
use App\Excepciones\ReglaNegocio;
use App\Modelos\Auditoria;
use App\Modelos\Rol;
use App\Modelos\Usuario;
use App\Seguridad\Sanitizador;
use App\Seguridad\Validador;

// Módulo de usuarios administrativos: altas, actualizaciones y consultas
final class UsuarioControlador extends Controlador
{
    public function index(): void
    {
        $texto = Sanitizador::texto(Peticion::get('q'), 50);
        $estado = Sanitizador::opcion(Peticion::get('estado'), ['activos', 'inactivos']);
        $this->vista('usuarios/index', ['titulo' => 'Usuarios', 'q' => $texto, 'estado' => $estado,
            'pagina' => (new Usuario())->listar($texto, $estado, Peticion::pagina())]);
    }

    public function ver(): void
    {
        $modelo = new Usuario();
        $id = Peticion::id();
        $modelo->exigir($id);
        $this->vista('usuarios/ver', ['titulo' => 'Ficha de usuario', 'u' => $modelo->conAcceso($id),
            'conActividad' => $modelo->tieneActividad($id),
            'historial' => puede('auditoria.ver') ? (new Auditoria())->historial('usuarios', $id) : []]);
    }

    public function nuevo(): void
    {
        $this->formulario(0);
    }

    public function editar(): void
    {
        $this->formulario(Peticion::id());
    }

    private function formulario(int $id): void
    {
        $modelo = new Usuario();
        $actual = $id ? $modelo->exigir($id) : null;
        $datos = $actual ?? ['nombre' => '', 'apellido' => '', 'usuario' => '', 'correo' => ''];
        $roles = $id ? $modelo->idsRoles($id) : [];
        $errores = [];

        if (Peticion::esPost()) {
            $datos = [
                'nombre'   => Sanitizador::nombre(Peticion::post('nombre')),
                'apellido' => Sanitizador::nombre(Peticion::post('apellido')),
                // El nombre de usuario no cambia: identifica a la persona en los informes firmados
                'usuario'  => $actual['usuario'] ?? Sanitizador::usuario(Peticion::post('usuario')),
                'correo'   => Sanitizador::correo(Peticion::post('correo')),
            ];
            $validos = array_map('intval', array_column((new Rol())->todos(true), 'id'));
            $roles = array_values(array_intersect(Sanitizador::ids(Peticion::lista('roles')), $validos));
            try {
                $v = (new Validador())
                    ->longitud('nombre', $datos['nombre'], 2, 50, 'El nombre')
                    ->longitud('apellido', $datos['apellido'], 2, 50, 'El apellido')
                    ->usuario('usuario', $datos['usuario'])
                    ->correo('correo', $datos['correo'])
                    ->si($roles !== [], 'roles', 'Asigna al menos un rol.')
                    ->si(!Usuario::enUso('usuario', $datos['usuario'], $id), 'usuario', 'Ese usuario ya existe.')
                    ->si(!Usuario::enUso('correo', $datos['correo'], $id), 'correo', 'Ese correo ya está registrado.');
                if (!$id) {
                    $v->claveSegura('clave', Peticion::post('clave'));
                }
                $v->exigir();
                if ($id) {
                    $modelo->modificar($id, $datos, $roles);
                    $this->avisar('exito', 'Usuario actualizado.');
                } else {
                    $id = $modelo->crear($datos + [], Peticion::post('clave'), $roles, Sesion::id());
                    $this->avisar('exito', 'Usuario creado. Deberá cambiar la contraseña al ingresar.');
                }
                $this->redirigir('usuarios.ver', ['id' => $id]);
            } catch (ErrorValidacion $e) {
                $errores = $e->errores();
            } catch (ReglaNegocio $e) {
                $errores = ['general' => $e->getMessage()];
            }
        }
        $this->vista('usuarios/formulario', ['titulo' => $id ? 'Editar usuario' : 'Nuevo usuario', 'id' => $id,
            'datos' => $datos, 'rolesElegidos' => $roles, 'roles' => (new Rol())->todos(true), 'errores' => $errores]);
    }

    public function estado(): void
    {
        $id = Peticion::id();
        $this->intentar($id, function () use ($id) {
            $activo = Peticion::post('activo') === '1';
            (new Usuario())->cambiarEstado($id, $activo, Sesion::id());
            $this->avisar('exito', $activo ? 'Usuario activado.' : 'Usuario desactivado. Sus registros se conservan.');
        });
    }

    public function restablecer(): void
    {
        $id = Peticion::id();
        $this->intentar($id, function () use ($id) {
            $modelo = new Usuario();
            $modelo->exigir($id);
            (new Validador())->claveSegura('clave', Peticion::post('clave'))->exigir();
            $modelo->cambiarClave($id, Peticion::post('clave'), true);
            $this->avisar('exito', 'Contraseña temporal asignada.');
        });
    }

    public function quitar2fa(): void
    {
        $id = Peticion::id();
        $this->intentar($id, function () use ($id) {
            $modelo = new Usuario();
            $modelo->exigir($id);
            $modelo->guardarSegundoPaso($id, null);
            $this->avisar('exito', 'Verificación en dos pasos retirada.');
        });
    }

    public function eliminar(): void
    {
        $id = Peticion::id();
        $this->intentar($id, function () use ($id) {
            (new Usuario())->eliminar($id, Sesion::id());
            $this->avisar('exito', 'Usuario eliminado (no tenía registros ni actividad).');
            $this->redirigir('usuarios');
        });
    }

    // Consulta en vivo desde el formulario (fetch)
    public function disponible(): void
    {
        $campo = Sanitizador::opcion(Peticion::get('campo'), ['usuario', 'correo'], 'usuario');
        $valor = $campo === 'correo' ? Sanitizador::correo(Peticion::get('valor')) : Sanitizador::usuario(Peticion::get('valor'));
        $libre = $valor !== '' && !Usuario::enUso($campo, $valor, Peticion::id());
        $this->json(true, $libre ? 'Disponible' : 'Ya está en uso', ['disponible' => $libre]);
    }

    private function intentar(int $id, callable $accion): never
    {
        try {
            $accion();
        } catch (ErrorValidacion $e) {
            $this->avisar('error', implode(' ', $e->errores()));
        } catch (ReglaNegocio $e) {
            $this->avisar('error', $e->getMessage());
        }
        $this->redirigir('usuarios.ver', ['id' => $id]);
    }
}
