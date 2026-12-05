<?php
namespace App\Modelos;

// Informes firmados: se insertan una vez y no se modifican
final class Informe extends Modelo
{
    protected const TABLA = 'informes';

    private const COLUMNAS = 'i.*, c.periodo_inicio, c.periodo_fin, c.resuelto_por, u.nombre AS firmante_nombre,
        u.apellido AS firmante_apellido, k.certificado, k.huella';

    private const DESDE = 'FROM informes i JOIN cierres c ON c.id = i.cierre_id
        JOIN certificados k ON k.id = i.certificado_id JOIN usuarios u ON u.id = k.usuario_id';

    public function guardar(array $datos): int
    {
        return $this->db->insertar(self::TABLA, $datos);
    }

    public function completo(int $id): array
    {
        return $this->db->uno('SELECT ' . self::COLUMNAS . ' ' . self::DESDE . ' WHERE i.id = ?', [$id])
            ?? throw new \App\Excepciones\NoEncontrado();
    }

    public function delCierre(int $cierreId): array
    {
        return $this->db->todos('SELECT ' . self::COLUMNAS . ' ' . self::DESDE . " WHERE i.cierre_id = ?
            ORDER BY FIELD(i.tipo,'diario','resultados','balance')", [$cierreId]);
    }

    public function porCodigo(string $codigo): ?array
    {
        return $this->db->uno('SELECT ' . self::COLUMNAS . ' ' . self::DESDE . ' WHERE i.codigo_verificacion = ?', [$codigo]);
    }

    public function porHashPdf(string $hash): ?array
    {
        return $this->db->uno('SELECT ' . self::COLUMNAS . ' ' . self::DESDE . ' WHERE i.hash_pdf = ?', [$hash]);
    }
}
