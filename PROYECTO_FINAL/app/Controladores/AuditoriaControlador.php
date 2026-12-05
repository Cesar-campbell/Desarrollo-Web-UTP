<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Modelos\Auditoria;
use App\Seguridad\Sanitizador;

// Consulta de la bitácora (solo lectura)
final class AuditoriaControlador extends Controlador
{
    public function index(): void
    {
        $modelo = new Auditoria();
        $filtros = [
            'tabla' => Sanitizador::opcion(Peticion::get('tabla'), array_keys(Auditoria::TABLAS)),
            'accion' => Sanitizador::opcion(Peticion::get('accion'), array_keys(Auditoria::ACCIONES)),
            'usuario' => Sanitizador::texto(Peticion::get('usuario'), 20),
            'registro' => (int) Peticion::get('registro'),
            'desde' => Sanitizador::fecha(Peticion::get('desde')),
            'hasta' => Sanitizador::fecha(Peticion::get('hasta')),
        ];
        $this->vista('auditoria/index', ['titulo' => 'Bitácora de auditoría', 'filtros' => $filtros,
            'pagina' => $modelo->listar($filtros, Peticion::pagina()), 'usuarios' => $modelo->usuariosConActividad()]);
    }

    public function comprobar(): void
    {
        $r = (new Auditoria())->comprobarCadena();
        $mensaje = $r['integra']
            ? "Bitácora íntegra: {$r['revisados']} registros comprobados."
            : 'La bitácora fue manipulada' . ($r['fallo'] ? " (registro N.º {$r['fallo']})" : '') . '. ' . $r['motivo'];
        $this->json(true, $mensaje, ['integra' => $r['integra']]);
    }
}
