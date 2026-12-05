<?php
namespace App\Modelos;

use App\Excepciones\ErrorValidacion;
use App\Excepciones\ReglaNegocio;

// Diario general. Cada asiento guarda quién lo registró. No se elimina: se anula.
final class Transaccion extends Modelo
{
    protected const TABLA = 'transacciones';

    public function listar(array $f, int $pagina): array
    {
        $donde = ['1=1'];
        $params = [];
        if (($f['texto'] ?? '') !== '') {
            $donde[] = '(t.descripcion LIKE ? OR t.referencia LIKE ?)';
            array_push($params, self::comodin($f['texto']), self::comodin($f['texto']));
        }
        if (($f['desde'] ?? '') !== '') {
            $donde[] = 't.fecha >= ?';
            $params[] = $f['desde'];
        }
        if (($f['hasta'] ?? '') !== '') {
            $donde[] = 't.fecha <= ?';
            $params[] = $f['hasta'];
        }
        if (($f['estado'] ?? '') !== '') {
            $donde[] = 't.estado = ?';
            $params[] = $f['estado'];
        }
        return $this->paginar(
            't.*, u.usuario AS registrado_por, (SELECT SUM(d.debe) FROM transaccion_detalle d WHERE d.transaccion_id = t.id) AS total',
            'FROM transacciones t JOIN usuarios u ON u.id = t.usuario_id WHERE ' . implode(' AND ', $donde),
            'ORDER BY t.fecha DESC, t.id DESC', $params, $pagina);
    }

    public function completa(int $id): array
    {
        $t = $this->db->uno(
            'SELECT t.*, u.usuario AS registrado_por, e.usuario AS editado_por, a.usuario AS anulado_por
               FROM transacciones t JOIN usuarios u ON u.id = t.usuario_id
               LEFT JOIN usuarios e ON e.id = t.actualizado_por
               LEFT JOIN usuarios a ON a.id = t.anulada_por WHERE t.id = ?', [$id])
            ?? throw new \App\Excepciones\NoEncontrado();
        $t['lineas'] = $this->lineas($id);
        return $t;
    }

    public function lineas(int $id): array
    {
        return $this->db->todos(
            'SELECT d.*, c.codigo, c.nombre FROM transaccion_detalle d JOIN cuentas c ON c.id = d.cuenta_id
              WHERE d.transaccion_id = ? ORDER BY d.id', [$id]);
    }

    // Asientos de un período con sus líneas (para el informe del diario)
    public function delPeriodo(string $desde, string $hasta): array
    {
        $asientos = [];
        $filas = $this->db->todos(
            'SELECT t.id, t.fecha, t.descripcion, t.referencia, t.estado, u.usuario,
                    c.codigo, c.nombre AS cuenta, d.debe, d.haber
               FROM transacciones t
               JOIN usuarios u ON u.id = t.usuario_id
               JOIN transaccion_detalle d ON d.transaccion_id = t.id
               JOIN cuentas c ON c.id = d.cuenta_id
              WHERE t.fecha BETWEEN ? AND ?
              ORDER BY t.fecha, t.id, d.id', [$desde, $hasta]);
        foreach ($filas as $f) {
            $asientos[$f['id']] ??= [
                'id' => (int) $f['id'], 'fecha' => $f['fecha'], 'descripcion' => $f['descripcion'],
                'referencia' => $f['referencia'], 'estado' => $f['estado'], 'usuario' => $f['usuario'], 'lineas' => [],
            ];
            $asientos[$f['id']]['lineas'][] = ['codigo' => $f['codigo'], 'cuenta' => $f['cuenta'],
                'debe' => centavos($f['debe']), 'haber' => centavos($f['haber'])];
        }
        return array_values($asientos);
    }

    /**
     * @param array{fecha:string,descripcion:string,referencia:string} $datos
     * @param array<array{cuenta_id:int,glosa:string,debe:string,haber:string}> $lineas
     */
    public function registrar(array $datos, array $lineas, int $autor): int
    {
        return $this->db->transaccion(function () use ($datos, $lineas, $autor) {
            $this->exigirPeriodoAbierto($datos['fecha']);
            $this->exigirPartidaDoble($lineas, []);
            $id = $this->db->insertar(self::TABLA, $datos + ['usuario_id' => $autor, 'creado_en' => ahora()]);
            $this->guardarLineas($id, $lineas);
            $this->auditoria->registrar(self::TABLA, $id, 'INSERT', null, $this->completa($id));
            return $id;
        });
    }

    public function corregir(int $id, array $datos, array $lineas, int $autor, bool $aceptaInvalidar): void
    {
        $this->db->transaccion(function () use ($id, $datos, $lineas, $autor, $aceptaInvalidar) {
            $antes = $this->completa($id);
            $this->exigirModificable($antes, $aceptaInvalidar);
            if ($datos['fecha'] !== $antes['fecha']) {
                $this->exigirPeriodoAbierto($datos['fecha']);
            }
            $this->exigirPartidaDoble($lineas, array_column($antes['lineas'], 'cuenta_id'));
            $this->db->actualizar(self::TABLA, $datos + ['actualizado_por' => $autor, 'actualizado_en' => ahora()], $id);
            $this->db->ejecutar('DELETE FROM transaccion_detalle WHERE transaccion_id = ?', [$id]);
            $this->guardarLineas($id, $lineas);
            $this->auditoria->registrar(self::TABLA, $id, 'UPDATE', $antes, $this->completa($id));
        });
    }

    public function anular(int $id, string $motivo, int $autor, bool $aceptaInvalidar): void
    {
        $this->db->transaccion(function () use ($id, $motivo, $autor, $aceptaInvalidar) {
            $antes = $this->completa($id);
            $this->exigirModificable($antes, $aceptaInvalidar);
            $this->db->actualizar(self::TABLA, ['estado' => 'anulada', 'anulada_por' => $autor,
                'anulada_en' => ahora(), 'motivo_anulacion' => $motivo], $id);
            $this->auditoria->registrar(self::TABLA, $id, 'UPDATE', $antes, $this->completa($id));
        });
    }

    private function exigirModificable(array $t, bool $aceptaInvalidar): void
    {
        if ($t['estado'] === 'anulada') {
            throw new ReglaNegocio('El asiento está anulado y ya no se modifica.');
        }
        $cierres = new Cierre($this->db);
        if ($cierres->pendienteQueAfecta($t['fecha'])) {
            throw new ReglaNegocio('El período está en revisión para cierre. Espera a que se autorice o se rechace.');
        }
        if ($cierres->firmadoQueAfecta($t['fecha']) && !$aceptaInvalidar) {
            throw new ReglaNegocio('El asiento pertenece a un período firmado. Marca la casilla de confirmación para continuar.');
        }
    }

    private function exigirPeriodoAbierto(string $fecha): void
    {
        $cierres = new Cierre($this->db);
        if ($cierres->pendienteQueAfecta($fecha) || $cierres->firmadoQueAfecta($fecha)) {
            throw new ErrorValidacion(['fecha' => 'Esa fecha pertenece a un período cerrado o en revisión. Usa una fecha posterior.']);
        }
    }

    // Partida doble: dos líneas como mínimo, cada una con debe O haber, y los totales iguales
    private function exigirPartidaDoble(array $lineas, array $cuentasPrevias): void
    {
        if (count($lineas) < 2) {
            throw new ErrorValidacion(['lineas' => 'El asiento necesita al menos dos líneas.']);
        }
        $validas = array_column((new Cuenta($this->db))->deMovimiento($cuentasPrevias), 'id');
        $debe = $haber = 0;
        foreach ($lineas as $n => $l) {
            $fila = $n + 1;
            if (!in_array($l['cuenta_id'], array_map('intval', $validas), true)) {
                throw new ErrorValidacion(['lineas' => "Línea $fila: elige una cuenta de movimiento activa."]);
            }
            if ((centavos($l['debe']) > 0) === (centavos($l['haber']) > 0)) {
                throw new ErrorValidacion(['lineas' => "Línea $fila: anota un importe en Debe o en Haber (solo uno)."]);
            }
            $debe += centavos($l['debe']);
            $haber += centavos($l['haber']);
        }
        if ($debe !== $haber) {
            throw new ErrorValidacion(['lineas' => 'El asiento no cuadra: la diferencia es ' . dinero(abs($debe - $haber), true) . '.']);
        }
    }

    private function guardarLineas(int $id, array $lineas): void
    {
        foreach ($lineas as $l) {
            $this->db->insertar('transaccion_detalle', ['transaccion_id' => $id] + $l);
        }
    }
}
