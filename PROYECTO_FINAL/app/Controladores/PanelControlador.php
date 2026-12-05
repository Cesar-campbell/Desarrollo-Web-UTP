<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Modelos\Transaccion;
use App\Servicios\InformeBalance;
use App\Servicios\InformeResultados;
use App\Servicios\ServicioCierre;

final class PanelControlador extends Controlador
{
    public function index(): void
    {
        $datos = ['titulo' => 'Panel', 'balance' => null, 'meses' => [], 'recientes' => [], 'cierres' => []];

        if (puede('informes.ver')) {
            $datos['balance'] = (new InformeBalance())->datos('2000-01-01', date('Y-m-d'));
            $resultados = new InformeResultados();
            for ($i = 5; $i >= 0; $i--) {
                $inicio = date('Y-m-01', strtotime("first day of -$i month"));
                $r = $resultados->datos($inicio, date('Y-m-t', strtotime($inicio)));
                $datos['meses'][] = ['mes' => $inicio, 'ingresos' => $r['ingresos']['total'],
                    'egresos' => $r['costos']['total'] + $r['gastos']['total'], 'neta' => $r['utilidad_neta']];
            }
        }
        if (puede('transacciones.ver')) {
            $datos['recientes'] = array_slice((new Transaccion())->listar([], 1)['filas'], 0, 5);
        }
        if (puede('cierres.ver')) {
            $datos['cierres'] = array_slice((new ServicioCierre())->listado(), 0, 4);
        }
        $this->vista('panel/index', $datos);
    }
}
