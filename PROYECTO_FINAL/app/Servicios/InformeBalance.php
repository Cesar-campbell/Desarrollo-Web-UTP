<?php
namespace App\Servicios;

// Balance General a una fecha: Activo = Pasivo + Patrimonio (clases 1, 2 y 3).
// El resultado aún no trasladado a patrimonio se muestra como una línea propia dentro de este.
final class InformeBalance extends InformeFinanciero
{
    public function tipo(): string
    {
        return 'balance';
    }

    public function titulo(): string
    {
        return 'Balance General';
    }

    public function periodoTexto(string $desde, string $hasta): string
    {
        return 'Al ' . fecha($hasta);
    }

    public function datos(string $desde, string $hasta): array
    {
        $s = $this->saldos([1, 2, 3], null, $hasta);
        $activo     = $this->seccion($s, 1, 1);
        $pasivo     = $this->seccion($s, 2, -1);
        $patrimonio = $this->seccion($s, 3, -1);
        $resultado = -array_sum(array_column($this->saldos([4, 5, 6, 7], null, $hasta), 'saldo'));
        $totalPatrimonio = $patrimonio['total'] + $resultado;
        return compact('activo', 'pasivo', 'patrimonio') + [
            'resultado_acumulado'     => $resultado,
            'total_patrimonio'        => $totalPatrimonio,
            'total_pasivo_patrimonio' => $pasivo['total'] + $totalPatrimonio,
            'cuadra'                  => $activo['total'] === $pasivo['total'] + $totalPatrimonio,
        ];
    }

    protected function partidas(array $d): array
    {
        return $this->partidasDeCuentas([$d['activo'], $d['pasivo'], $d['patrimonio']]) + [
            'resultado' => ['Resultado acumulado', dinero($d['resultado_acumulado'], true)],
            'activo'    => ['Total activo', dinero($d['activo']['total'], true)],
        ];
    }
}
