<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Core\Sesion;
use App\Excepciones\ErrorValidacion;
use App\Excepciones\ReglaNegocio;
use App\Modelos\Auditoria;
use App\Modelos\Cierre;
use App\Modelos\Cuenta;
use App\Modelos\Transaccion;
use App\Seguridad\Sanitizador;
use App\Seguridad\Validador;

// Diario general: registrar, consultar, corregir y anular (nunca eliminar)
final class TransaccionControlador extends Controlador
{
    public function index(): void
    {
        $filtros = [
            'texto' => Sanitizador::texto(Peticion::get('q'), 60),
            'desde' => Sanitizador::fecha(Peticion::get('desde')),
            'hasta' => Sanitizador::fecha(Peticion::get('hasta')),
            'estado' => Sanitizador::opcion(Peticion::get('estado'), ['registrada', 'anulada']),
        ];
        $this->vista('transacciones/index', ['titulo' => 'Diario general', 'filtros' => $filtros,
            'pagina' => (new Transaccion())->listar($filtros, Peticion::pagina())]);
    }

    public function ver(): void
    {
        $t = (new Transaccion())->completa(Peticion::id());
        $cierres = new Cierre();
        $this->vista('transacciones/ver', ['titulo' => 'Asiento ' . numeroAsiento((int) $t['id']), 't' => $t,
            'enRevision' => $cierres->pendienteQueAfecta($t['fecha']),
            'firmado' => $cierres->firmadoQueAfecta($t['fecha']),
            'historial' => puede('auditoria.ver') ? (new Auditoria())->historial('transacciones', (int) $t['id']) : []]);
    }

    public function nuevo(): void
    {
        $this->formulario(null);
    }

    public function editar(): void
    {
        $t = (new Transaccion())->completa(Peticion::id());
        if ($t['estado'] === 'anulada' || (new Cierre())->pendienteQueAfecta($t['fecha'])) {
            $this->avisar('error', 'Este asiento no admite cambios en este momento.');
            $this->redirigir('diario.ver', ['id' => $t['id']]);
        }
        $this->formulario($t);
    }

    public function anular(): void
    {
        $id = Peticion::id();
        try {
            $motivo = Sanitizador::texto(Peticion::post('motivo'), 200);
            (new Validador())->longitud('motivo', $motivo, 5, 200, 'El motivo')->exigir();
            (new Transaccion())->anular($id, $motivo, Sesion::id(), Peticion::post('confirmo') === '1');
            $this->avisar('exito', 'Asiento anulado. Queda en el diario, sin afectar los saldos.');
        } catch (ErrorValidacion $e) {
            $this->avisar('error', implode(' ', $e->errores()));
        } catch (ReglaNegocio $e) {
            $this->avisar('error', $e->getMessage());
        }
        $this->redirigir('diario.ver', ['id' => $id]);
    }

    private function formulario(?array $actual): void
    {
        $modelo = new Transaccion();
        $datos = ['fecha' => $actual['fecha'] ?? date('Y-m-d'), 'descripcion' => $actual['descripcion'] ?? '',
                  'referencia' => $actual['referencia'] ?? ''];
        $lineas = array_map(fn($l) => ['cuenta_id' => (int) $l['cuenta_id'], 'glosa' => $l['glosa'],
            'debe' => (float) $l['debe'] > 0 ? $l['debe'] : '', 'haber' => (float) $l['haber'] > 0 ? $l['haber'] : ''],
            $actual['lineas'] ?? []);
        $errores = [];

        if (Peticion::esPost()) {
            $datos = [
                'fecha' => Sanitizador::fecha(Peticion::post('fecha')),
                'descripcion' => Sanitizador::texto(Peticion::post('descripcion'), 200),
                'referencia' => Sanitizador::texto(Peticion::post('referencia'), 40),
            ];
            $lineas = $this->leerLineas();
            try {
                $v = (new Validador())->fecha('fecha', $datos['fecha'])
                    ->longitud('descripcion', $datos['descripcion'], 5, 200, 'La descripción');
                if ($v->correcto()) {
                    $v->noFutura('fecha', $datos['fecha']);
                }
                $limpias = [];
                foreach ($lineas as $n => $l) {
                    $debe = $l['debe'] === '' ? '0' : $l['debe'];
                    $haber = $l['haber'] === '' ? '0' : $l['haber'];
                    $v->importe('lineas', $debe)->importe('lineas', $haber);
                    $limpias[] = ['cuenta_id' => $l['cuenta_id'], 'glosa' => $l['glosa'], 'debe' => $debe, 'haber' => $haber];
                }
                $v->exigir();
                if ($actual) {
                    $modelo->corregir((int) $actual['id'], $datos, $limpias, Sesion::id(), Peticion::post('confirmo') === '1');
                    $id = (int) $actual['id'];
                    $this->avisar('exito', 'Asiento corregido. La versión anterior queda en la bitácora.');
                } else {
                    $id = $modelo->registrar($datos, $limpias, Sesion::id());
                    $this->avisar('exito', 'Asiento ' . numeroAsiento($id) . ' registrado.');
                }
                $this->redirigir('diario.ver', ['id' => $id]);
            } catch (ErrorValidacion $e) {
                $errores = $e->errores();
            } catch (ReglaNegocio $e) {
                $errores = ['general' => $e->getMessage()];
            }
        }

        $this->vista('transacciones/formulario', [
            'titulo' => $actual ? 'Corregir ' . numeroAsiento((int) $actual['id']) : 'Nuevo asiento',
            'actual' => $actual, 'datos' => $datos, 'lineas' => $lineas, 'errores' => $errores,
            'cuentas' => (new Cuenta())->deMovimiento(array_column($actual['lineas'] ?? [], 'cuenta_id')),
            'firmado' => $actual && (new Cierre())->firmadoQueAfecta($actual['fecha']),
        ]);
    }

    private function leerLineas(): array
    {
        $cuentas = Peticion::lista('cuenta');
        $lineas = [];
        foreach (array_slice(array_keys($cuentas), 0, 40) as $i) {
            $texto = fn(string $campo) => is_string($_POST[$campo][$i] ?? null) ? $_POST[$campo][$i] : '';
            $l = ['cuenta_id' => (int) $texto('cuenta'), 'glosa' => Sanitizador::texto($texto('glosa'), 120),
                  'debe' => Sanitizador::importe($texto('debe')), 'haber' => Sanitizador::importe($texto('haber'))];
            if ($l['cuenta_id'] || $l['debe'] !== '' || $l['haber'] !== '') {
                $lineas[] = $l;
            }
        }
        return $lineas;
    }
}
