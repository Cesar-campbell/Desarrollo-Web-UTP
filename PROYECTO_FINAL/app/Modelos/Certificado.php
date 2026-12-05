<?php
namespace App\Modelos;

// Certificados de firma del Gerente Financiero
final class Certificado extends Modelo
{
    protected const TABLA = 'certificados';

    public function vigenteDe(int $usuarioId): ?array
    {
        return $this->db->uno('SELECT * FROM certificados WHERE usuario_id = ? AND activo = 1 AND valido_hasta > ? ORDER BY id DESC LIMIT 1',
            [$usuarioId, ahora()]);
    }

    public function emitir(int $usuarioId, array $datos): int
    {
        return $this->db->transaccion(function () use ($usuarioId, $datos) {
            $this->db->ejecutar('UPDATE certificados SET activo = 0 WHERE usuario_id = ?', [$usuarioId]);
            $id = $this->db->insertar(self::TABLA, $datos + ['usuario_id' => $usuarioId, 'creado_en' => ahora()]);
            $this->auditoria->registrar(self::TABLA, $id, 'INSERT', null,
                ['usuario_id' => $usuarioId, 'huella' => $datos['huella'], 'valido_hasta' => $datos['valido_hasta']]);
            return $id;
        });
    }
}
