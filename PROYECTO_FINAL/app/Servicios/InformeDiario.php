<?php
namespace App\Servicios;

use App\Modelos\Transaccion;

// Diario general del período, incluidos los asientos anulados (no suman)
final class InformeDiario extends InformeFinanciero
{
    public function tipo(): string
    {
        return 'diario';
    }

    public function titulo(): string
    {
        return 'Diario General';
    }

    public function datos(string $desde, string $hasta): array
    {
        $asientos = (new Transaccion($this->db))->delPeriodo($desde, $hasta);
        $debe = $haber = $anulados = 0;
        foreach ($asientos as $a) {
            if ($a['estado'] === 'anulada') {
                $anulados++;
                continue;
            }
            $debe += array_sum(array_column($a['lineas'], 'debe'));
            $haber += array_sum(array_column($a['lineas'], 'haber'));
        }
        return ['asientos' => $asientos, 'total_debe' => $debe, 'total_haber' => $haber, 'anulados' => $anulados];
    }

    protected function partidas(array $datos): array
    {
        $p = [];
        foreach ($datos['asientos'] as $a) {
            $lineas = implode('; ', array_map(
                fn($l) => $l['codigo'] . ' ' . $l['cuenta'] . ' ' . dinero($l['debe']) . '/' . dinero($l['haber']), $a['lineas']));
            $p['a' . $a['id']] = ['Asiento ' . numeroAsiento($a['id']),
                fecha($a['fecha']) . " · {$a['descripcion']} · {$a['referencia']} · {$a['estado']} · {$a['usuario']} · $lineas"];
        }
        return $p;
    }
}
