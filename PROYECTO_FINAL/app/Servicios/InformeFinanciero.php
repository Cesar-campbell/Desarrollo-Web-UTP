<?php
namespace App\Servicios;

use App\Modelos\Conexion;

// Base de los tres informes. Cada subclase dice qué datos reúne y cómo se comparan
// (herencia + polimorfismo). Los importes viajan en centavos para que el resultado sea exacto.
// DRY: Estado de Resultados, Balance y Diario heredan el cálculo común; solo definen titulo() y datos().
abstract class InformeFinanciero
{
    public function __construct(protected ?Conexion $db = null)
    {
        $this->db ??= Conexion::instancia();
    }

    abstract public function tipo(): string;

    abstract public function titulo(): string;

    abstract public function datos(string $desde, string $hasta): array;

    /** @return array<string,array{0:string,1:string}> clave => [etiqueta, valor] para detectar cambios */
    abstract protected function partidas(array $datos): array;

    public function periodoTexto(string $desde, string $hasta): string
    {
        return 'Del ' . fecha($desde) . ' al ' . fecha($hasta);
    }

    // Documento completo que se firma
    public function documento(string $desde, string $hasta): array
    {
        return [
            'tipo'    => $this->tipo(),
            'titulo'  => $this->titulo(),
            'empresa' => APP_EMPRESA,
            'periodo' => ['desde' => $desde, 'hasta' => $hasta],
            'datos'   => $this->datos($desde, $hasta),
        ];
    }

    public static function canonico(array $documento): string
    {
        return json_encode($documento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /** @return string[] diferencias legibles entre lo firmado y lo actual */
    public function cambios(array $firmado, array $actual): array
    {
        $antes = $this->partidas($firmado);
        $ahora = $this->partidas($actual);
        $cambios = [];
        foreach ($antes + $ahora as $clave => [$etiqueta]) {
            $a = $antes[$clave][1] ?? null;
            $b = $ahora[$clave][1] ?? null;
            if ($a === $b) {
                continue;
            }
            $cambios[] = match (true) {
                $a === null => "$etiqueta: no existía al firmar (ahora: $b)",
                $b === null => "$etiqueta: estaba en el informe firmado ($a) y ya no aparece",
                default     => "$etiqueta: firmado «{$a}», ahora «{$b}»",
            };
        }
        return $cambios;
    }

    // Saldo (debe - haber, en centavos) de las cuentas de ciertas clases, sin asientos anulados
    // DRY: única consulta que suma debe y haber por cuenta; la usan los informes.
    protected function saldos(array $clases, ?string $desde, string $hasta): array
    {
        $marcas = implode(',', array_fill(0, count($clases), '?'));
        $params = [$hasta];
        $filtro = '';
        if ($desde !== null) {
            $filtro = ' AND t.fecha >= ?';
            $params[] = $desde;
        }
        $filas = $this->db->todos(
            "SELECT c.codigo, c.nombre, c.clase, c.naturaleza, SUM(d.debe) AS debe, SUM(d.haber) AS haber
               FROM transaccion_detalle d
               JOIN transacciones t ON t.id = d.transaccion_id AND t.estado = 'registrada' AND t.fecha <= ?$filtro
               JOIN cuentas c ON c.id = d.cuenta_id
              WHERE c.clase IN ($marcas)
              GROUP BY c.id, c.codigo, c.nombre, c.clase, c.naturaleza
              ORDER BY c.codigo", array_merge($params, $clases));
        foreach ($filas as &$f) {
            $f['saldo'] = centavos($f['debe']) - centavos($f['haber']);
        }
        return $filas;
    }

    // Sección de un informe: cuentas de una clase con el signo que le corresponde
    protected function seccion(array $saldos, int $clase, int $signo): array
    {
        $cuentas = [];
        $total = 0;
        foreach ($saldos as $s) {
            if ((int) $s['clase'] !== $clase || $s['saldo'] === 0) {
                continue;
            }
            $monto = $s['saldo'] * $signo;
            $cuentas[] = ['codigo' => $s['codigo'], 'nombre' => $s['nombre'], 'monto' => $monto];
            $total += $monto;
        }
        return ['cuentas' => $cuentas, 'total' => $total];
    }

    protected function partidasDeCuentas(array $secciones): array
    {
        $p = [];
        foreach ($secciones as $s) {
            foreach ($s['cuentas'] as $c) {
                $p['c' . $c['codigo']] = ["Cuenta {$c['codigo']}", $c['nombre'] . ' ' . dinero($c['monto'], true)];
            }
        }
        return $p;
    }
}
