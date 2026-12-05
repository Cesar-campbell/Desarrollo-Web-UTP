<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Core\Sesion;
use App\Excepciones\ErrorValidacion;
use App\Excepciones\ReglaNegocio;
use App\Modelos\Cuenta;
use App\Seguridad\Sanitizador;
use App\Seguridad\Validador;

// Catálogo de cuentas. La pantalla trabaja con fetch y este controlador responde en JSON.
final class CuentaControlador extends Controlador
{
    public function index(): void
    {
        $this->vista('cuentas/index', ['titulo' => 'Catálogo de cuentas']);
    }

    public function lista(): void
    {
        $r = (new Cuenta())->listar(Sanitizador::texto(Peticion::get('q'), 50), (int) Peticion::get('clase'), Peticion::pagina());
        $r['filas'] = array_map(fn($c) => [
            'id' => (int) $c['id'], 'codigo' => $c['codigo'], 'nombre' => $c['nombre'],
            'clase' => (int) $c['clase'], 'claseNombre' => Cuenta::CLASES[(int) $c['clase']],
            'naturaleza' => $c['naturaleza'], 'movimiento' => (bool) $c['acepta_movimientos'], 'activa' => (bool) $c['activa'],
            'creador' => $c['creador'], 'creada' => fechaHora($c['creado_en']),
            'editor' => $c['editor'], 'editada' => $c['actualizado_en'] ? fechaHora($c['actualizado_en']) : null,
            'eliminable' => !$c['con_movimientos'] && !$c['con_hijas'],
        ], $r['filas']);
        $this->json(true, 'ok', $r);
    }

    public function disponible(): void
    {
        $codigo = Sanitizador::codigoCuenta(Peticion::get('valor'));
        $libre = $codigo !== '' && !Cuenta::codigoEnUso($codigo, Peticion::id());
        $this->json(true, $libre ? 'Disponible' : 'Ese código ya existe', ['disponible' => $libre]);
    }

    public function crear(): void
    {
        $this->guardar(0);
    }

    public function editar(): void
    {
        $this->guardar(Peticion::id());
    }

    public function eliminar(): void
    {
        try {
            (new Cuenta())->eliminar(Peticion::id());
            $this->json(true, 'Cuenta eliminada.');
        } catch (ReglaNegocio $e) {
            $this->json(false, $e->getMessage(), [], 422);
        }
    }

    private function guardar(int $id): never
    {
        $datos = [
            'codigo' => Sanitizador::codigoCuenta(Peticion::post('codigo')),
            'nombre' => Sanitizador::texto(Peticion::post('nombre'), 80),
            'naturaleza' => Sanitizador::opcion(Peticion::post('naturaleza'), ['deudora', 'acreedora']),
            'acepta_movimientos' => Peticion::post('acepta_movimientos') === '1' ? 1 : 0,
            'activa' => Peticion::post('activa') === '1' ? 1 : 0,
        ];
        try {
            (new Validador())
                ->codigoCuenta('codigo', $datos['codigo'])
                ->longitud('nombre', $datos['nombre'], 3, 80, 'El nombre')
                ->requerido('naturaleza', $datos['naturaleza'], 'La naturaleza')
                ->exigir();
            (new Cuenta())->guardar($id, $datos, Sesion::id());
            $this->json(true, $id ? 'Cuenta actualizada.' : 'Cuenta creada.');
        } catch (ErrorValidacion $e) {
            $this->json(false, $e->getMessage(), ['errors' => $e->errores()], 422);
        } catch (ReglaNegocio $e) {
            $this->json(false, $e->getMessage(), [], 422);
        }
    }
}
