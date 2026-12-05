<?php
namespace App\Modelos;

use App\Excepciones\ErrorValidacion;
use App\Excepciones\ReglaNegocio;

// Catálogo de cuentas. Guarda quién creó y modificó cada cuenta, y cuándo.
final class Cuenta extends Modelo
{
    protected const TABLA = 'cuentas';

    public const CLASES = [1 => 'Activo', 2 => 'Pasivo', 3 => 'Patrimonio', 4 => 'Ingresos',
                           5 => 'Costos', 6 => 'Gastos', 7 => 'Otros ingresos y gastos'];

    public static function naturalezaPorClase(int $clase): string
    {
        return in_array($clase, [1, 5, 6], true) ? 'deudora' : 'acreedora';
    }

    public function listar(string $texto, int $clase, int $pagina): array
    {
        $donde = ['1=1'];
        $params = [];
        if ($texto !== '') {
            $donde[] = '(c.codigo LIKE ? OR c.nombre LIKE ?)';
            array_push($params, self::comodin($texto), self::comodin($texto));
        }
        if (isset(self::CLASES[$clase])) {
            $donde[] = 'c.clase = ?';
            $params[] = $clase;
        }
        return $this->paginar(
            "c.*, u.usuario AS creador, m.usuario AS editor,
             EXISTS(SELECT 1 FROM transaccion_detalle d WHERE d.cuenta_id = c.id) AS con_movimientos,
             EXISTS(SELECT 1 FROM cuentas h WHERE h.padre_id = c.id) AS con_hijas",
            'FROM cuentas c JOIN usuarios u ON u.id = c.creado_por LEFT JOIN usuarios m ON m.id = c.actualizado_por WHERE ' . implode(' AND ', $donde),
            'ORDER BY c.codigo', $params, $pagina, 15);
    }

    // Cuentas que pueden recibir movimientos en el diario
    public function deMovimiento(array $incluir = []): array
    {
        $extra = $incluir ? ' OR id IN (' . implode(',', array_map('intval', $incluir)) . ')' : '';
        return $this->db->todos("SELECT id, codigo, nombre, clase FROM cuentas WHERE (acepta_movimientos = 1 AND activa = 1)$extra ORDER BY codigo");
    }

    public static function codigoEnUso(string $codigo, int $excepto = 0): bool
    {
        return (bool) Conexion::instancia('lectura')->valor('SELECT id FROM cuentas WHERE codigo = ? AND id <> ?', [$codigo, $excepto]);
    }

    /** @param array{codigo:string,nombre:string,naturaleza:string,acepta_movimientos:int,activa:int} $datos */
    public function guardar(int $id, array $datos, int $autor): int
    {
        return $this->db->transaccion(function () use ($id, $datos, $autor) {
            $actual = $id ? $this->exigir($id) : null;
            $codigo = $datos['codigo'];
            if (self::codigoEnUso($codigo, $id)) {
                throw new ErrorValidacion(['codigo' => 'Ya existe una cuenta con ese código.']);
            }
            if ($actual) {
                $usada = $this->tieneMovimientos($id);
                if (($usada || $this->tieneHijas($id)) && $actual['codigo'] !== $codigo) {
                    throw new ErrorValidacion(['codigo' => 'No se cambia el código de una cuenta con movimientos o subcuentas.']);
                }
                if ($usada && (!$datos['acepta_movimientos'] || $actual['naturaleza'] !== $datos['naturaleza'])) {
                    throw new ReglaNegocio('La cuenta ya tiene movimientos: no cambian su naturaleza ni su tipo.');
                }
            }

            $datos['clase'] = (int) $codigo[0];
            $datos['padre_id'] = null;
            if (str_contains($codigo, '.')) {
                $codigoPadre = substr($codigo, 0, strrpos($codigo, '.'));
                $padre = $this->db->uno('SELECT * FROM cuentas WHERE codigo = ?', [$codigoPadre]);
                if (!$padre) {
                    throw new ErrorValidacion(['codigo' => "Primero crea la cuenta de grupo $codigoPadre."]);
                }
                if ($padre['acepta_movimientos']) {
                    throw new ErrorValidacion(['codigo' => "La cuenta $codigoPadre es de movimiento: no admite subcuentas."]);
                }
                $datos['padre_id'] = (int) $padre['id'];
            }
            if ($actual && $datos['acepta_movimientos'] && $this->tieneHijas($id)) {
                throw new ReglaNegocio('Una cuenta con subcuentas es de grupo y no recibe movimientos.');
            }

            if ($actual) {
                $this->db->actualizar(self::TABLA, $datos + ['actualizado_por' => $autor, 'actualizado_en' => ahora()], $id);
            } else {
                $id = $this->db->insertar(self::TABLA, $datos + ['creado_por' => $autor, 'creado_en' => ahora()]);
            }
            $this->auditoria->registrar(self::TABLA, $id, $actual ? 'UPDATE' : 'INSERT', $actual, $this->buscar($id));
            return $id;
        });
    }

    public function eliminar(int $id): void
    {
        $this->db->transaccion(function () use ($id) {
            $antes = $this->exigir($id);
            if ($this->tieneMovimientos($id) || $this->tieneHijas($id)) {
                throw new ReglaNegocio('La cuenta tiene movimientos o subcuentas: desactívala en lugar de eliminarla.');
            }
            $this->db->ejecutar('DELETE FROM cuentas WHERE id = ?', [$id]);
            $this->auditoria->registrar(self::TABLA, $id, 'DELETE', $antes, null);
        });
    }

    private function tieneMovimientos(int $id): bool
    {
        return (bool) $this->db->valor('SELECT 1 FROM transaccion_detalle WHERE cuenta_id = ? LIMIT 1', [$id]);
    }

    private function tieneHijas(int $id): bool
    {
        return (bool) $this->db->valor('SELECT 1 FROM cuentas WHERE padre_id = ? LIMIT 1', [$id]);
    }
}
