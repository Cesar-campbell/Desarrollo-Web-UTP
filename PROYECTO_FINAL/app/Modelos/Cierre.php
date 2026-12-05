<?php
namespace App\Modelos;

// Persistencia de los cierres de período (el flujo está en App\Servicios\ServicioCierre)
final class Cierre extends Modelo
{
    protected const TABLA = 'cierres';

    private const SELECT = 'SELECT c.*, s.usuario AS solicitante, r.usuario AS resolutor,
        CONCAT(r.nombre, " ", r.apellido) AS resolutor_nombre
        FROM cierres c JOIN usuarios s ON s.id = c.solicitado_por LEFT JOIN usuarios r ON r.id = c.resuelto_por';

    public function todos(): array
    {
        return $this->db->todos(self::SELECT . ' ORDER BY c.id DESC');
    }

    public function completo(int $id): array
    {
        return $this->db->uno(self::SELECT . ' WHERE c.id = ?', [$id]) ?? throw new \App\Excepciones\NoEncontrado();
    }

    // El balance es acumulado: un movimiento afecta a todo cierre que termine en su fecha o después
    public function pendienteQueAfecta(string $fecha): bool
    {
        return (bool) $this->db->valor("SELECT 1 FROM cierres WHERE estado = 'solicitado' AND periodo_fin >= ? LIMIT 1", [$fecha]);
    }

    public function firmadoQueAfecta(string $fecha): bool
    {
        return (bool) $this->db->valor("SELECT 1 FROM cierres WHERE estado = 'autorizado' AND periodo_fin >= ? LIMIT 1", [$fecha]);
    }

    public function hayPendienteEntre(string $desde, string $hasta): bool
    {
        return (bool) $this->db->valor("SELECT 1 FROM cierres WHERE estado = 'solicitado' AND periodo_inicio <= ? AND periodo_fin >= ? LIMIT 1", [$hasta, $desde]);
    }

    public function crear(array $datos): int
    {
        return $this->db->insertar(self::TABLA, $datos);
    }

    // Bloquea la fila mientras se resuelve, para que no se autorice dos veces
    public function bloquear(int $id): array
    {
        return $this->db->uno('SELECT * FROM cierres WHERE id = ? FOR UPDATE', [$id]) ?? throw new \App\Excepciones\NoEncontrado();
    }

    public function resolver(int $id, string $estado, int $autor, string $observacion): void
    {
        $this->db->actualizar(self::TABLA, ['estado' => $estado, 'resuelto_por' => $autor,
            'resuelto_en' => ahora(), 'observacion' => $observacion ?: null], $id);
    }
}
