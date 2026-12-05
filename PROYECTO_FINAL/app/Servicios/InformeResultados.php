<?php
namespace App\Servicios;

// Estado de Resultados: ingresos, costos y gastos del período (clases 4, 5, 6 y 7)
final class InformeResultados extends InformeFinanciero
{
    public function tipo(): string
    {
        return 'resultados';
    }

    public function titulo(): string
    {
        return 'Estado de Resultados';
    }

    public function datos(string $desde, string $hasta): array
    {
        $s = $this->saldos([4, 5, 6, 7], $desde, $hasta);
        $ingresos = $this->seccion($s, 4, -1);   // naturaleza acreedora
        $costos   = $this->seccion($s, 5, 1);
        $gastos   = $this->seccion($s, 6, 1);
        $otros    = $this->seccion($s, 7, -1);   // positivo: ingreso; negativo: gasto
        $bruta = $ingresos['total'] - $costos['total'];
        $operativa = $bruta - $gastos['total'];
        return compact('ingresos', 'costos', 'gastos', 'otros') + [
            'utilidad_bruta'     => $bruta,
            'utilidad_operativa' => $operativa,
            'utilidad_neta'      => $operativa + $otros['total'],
        ];
    }

    protected function partidas(array $d): array
    {
        return $this->partidasDeCuentas([$d['ingresos'], $d['costos'], $d['gastos'], $d['otros']])
            + ['neta' => ['Utilidad neta', dinero($d['utilidad_neta'], true)]];
    }
}
