<?php
namespace App\Modelos;

// Última actividad de cada persona: desde qué IP y equipo, y si su sesión sigue abierta.
// Es información de apoyo: si la tabla aún no existe, el sistema sigue funcionando.
final class Presencia extends Modelo
{
    protected const TABLA = 'presencia';

    // Minutos sin actividad a partir de los cuales ya no se muestra "En línea"
    public const MINUTOS_EN_LINEA = 5;

    public function marcar(int $usuarioId): void
    {
        try {
            $this->db->ejecutar(
                'INSERT INTO presencia (usuario_id, ip, dispositivo, vista_en, abierta) VALUES (?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE ip = VALUES(ip), dispositivo = VALUES(dispositivo), vista_en = VALUES(vista_en), abierta = 1',
                [$usuarioId, ipCliente(), self::dispositivo($_SERVER['HTTP_USER_AGENT'] ?? ''), ahora()]);
        } catch (\PDOException $e) {
            error_log('[NEXUM] presencia: ' . $e->getMessage());
        }
    }

    public function cerrar(int $usuarioId): void
    {
        try {
            $this->db->ejecutar('UPDATE presencia SET abierta = 0, vista_en = ? WHERE usuario_id = ?', [ahora(), $usuarioId]);
        } catch (\PDOException $e) {
            error_log('[NEXUM] presencia: ' . $e->getMessage());
        }
    }

    /** @return array<int,array> indexado por id de usuario */
    public function todas(): array
    {
        try {
            $filas = $this->db->todos('SELECT * FROM presencia');
        } catch (\PDOException $e) {
            error_log('[NEXUM] presencia: ' . $e->getMessage());
            return [];
        }
        $limite = date('Y-m-d H:i:s', time() - self::MINUTOS_EN_LINEA * 60);
        $mapa = [];
        foreach ($filas as $f) {
            $f['en_linea'] = $f['abierta'] && $f['vista_en'] >= $limite;
            $mapa[(int) $f['usuario_id']] = $f;
        }
        return $mapa;
    }

    // Resume el navegador y el sistema a partir de la cabecera User-Agent
    public static function dispositivo(string $agente): string
    {
        $buscar = function (array $opciones) use ($agente): ?string {
            foreach ($opciones as $marca => $nombre) {
                if (stripos($agente, $marca) !== false) {
                    return $nombre;
                }
            }
            return null;
        };
        $navegador = $buscar(['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
        $sistema = $buscar(['Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Windows', 'Mac OS' => 'macOS', 'Linux' => 'Linux']);
        return implode(' · ', array_filter([$navegador, $sistema])) ?: 'Equipo no identificado';
    }
}
