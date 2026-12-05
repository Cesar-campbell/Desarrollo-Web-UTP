<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Modelos\Conexion;
use App\Seguridad\Sanitizador;
use App\Seguridad\Validador;
use App\Servicios\CatalogoInformes;

// Consulta en vivo de los informes (sin firma)
final class InformeControlador extends Controlador
{
    public function index(): void
    {
        $tipo = Sanitizador::opcion(Peticion::get('tipo'), ['diario', 'resultados', 'balance'], 'resultados');
        // Por defecto se muestra el mes del último movimiento
        $ultima = Conexion::instancia()->valor('SELECT MAX(fecha) FROM transacciones') ?? date('Y-m-d');
        $hasta = Sanitizador::fecha(Peticion::get('hasta', min(date('Y-m-d'), date('Y-m-t', strtotime($ultima)))));
        $inicioMes = date('Y-m-01', strtotime($hasta) ?: time());
        // El balance es una foto a una fecha: la fecha inicial no interviene
        $desde = $tipo === 'balance' ? $inicioMes : Sanitizador::fecha(Peticion::get('desde', $inicioMes));

        $v = (new Validador())->fecha('desde', $desde)->fecha('hasta', $hasta);
        if ($v->correcto()) {
            $v->si($desde <= $hasta, 'desde', 'El inicio no puede ser posterior al final.');
        }
        $informe = CatalogoInformes::crear($tipo);
        $this->vista('informes/index', ['titulo' => 'Informes financieros', 'informe' => $informe, 'tipo' => $tipo,
            'desde' => $desde, 'hasta' => $hasta, 'errores' => $v->errores(),
            'd' => $v->correcto() ? $informe->datos($desde, $hasta) : null]);
    }
}
