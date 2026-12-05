<?php
namespace App\Modelos;

use App\Excepciones\ReglaNegocio;

// Roles y su alcance (permisos por módulo). Un usuario puede tener varios.
final class Rol extends Modelo
{
    protected const TABLA = 'roles';

    public function todos(bool $soloActivos = false): array
    {
        return $this->db->todos(
            'SELECT r.*, (SELECT COUNT(*) FROM usuario_rol ur WHERE ur.rol_id = r.id) AS usuarios,
                    (SELECT COUNT(*) FROM rol_permiso rp WHERE rp.rol_id = r.id) AS permisos
               FROM roles r ' . ($soloActivos ? 'WHERE r.activo = 1 ' : '') . 'ORDER BY r.es_sistema DESC, r.id');
    }

    /** @return array<string,array> permisos agrupados por módulo */
    public function permisosPorModulo(): array
    {
        $grupos = [];
        foreach ($this->db->todos('SELECT * FROM permisos ORDER BY id') as $p) {
            $grupos[$p['modulo']][] = $p;
        }
        return $grupos;
    }

    public function idsPermisos(int $rolId): array
    {
        return array_map('intval', array_column($this->db->todos('SELECT permiso_id FROM rol_permiso WHERE rol_id = ?', [$rolId]), 'permiso_id'));
    }

    public function existeClave(string $clave, int $excepto = 0): bool
    {
        return (bool) $this->db->valor('SELECT id FROM roles WHERE clave = ? AND id <> ?', [$clave, $excepto]);
    }

    public function guardar(int $id, array $datos, array $permisos): int
    {
        return $this->db->transaccion(function () use ($id, $datos, $permisos) {
            $actual = $id ? $this->exigir($id) : null;
            if ($actual) {
                unset($datos['clave']); // la clave interna no cambia
                if ($actual['clave'] === 'administrador') {
                    throw new ReglaNegocio('El rol Administrador no se modifica para no perder el control del sistema.');
                }
                if ($actual['es_sistema']) {
                    $datos['activo'] = 1;
                }
            }
            $this->exigirFirmaSoloGerente($actual['clave'] ?? $datos['clave'], $permisos);
            $antes = $actual ? $this->foto($id) : null;
            if ($actual) {
                $this->db->actualizar(self::TABLA, $datos, $id);
            } else {
                $id = $this->db->insertar(self::TABLA, $datos);
            }
            $this->db->ejecutar('DELETE FROM rol_permiso WHERE rol_id = ?', [$id]);
            foreach ($permisos as $p) {
                $this->db->insertar('rol_permiso', ['rol_id' => $id, 'permiso_id' => $p]);
            }
            $this->auditoria->registrar(self::TABLA, $id, $actual ? 'UPDATE' : 'INSERT', $antes, $this->foto($id));
            return $id;
        });
    }

    // Segregación de funciones: solo el Gerente Financiero puede tener la facultad de firmar
    private function exigirFirmaSoloGerente(string $clave, array $permisos): void
    {
        $firma = (int) $this->db->valor("SELECT id FROM permisos WHERE clave = 'cierres.autorizar'");
        if ($clave !== 'gerente' && in_array($firma, $permisos, true)) {
            throw new ReglaNegocio('La facultad de autorizar y firmar pertenece únicamente al rol Gerente Financiero.');
        }
    }

    private function foto(int $id): array
    {
        $rol = $this->exigir($id);
        $rol['permisos'] = array_column($this->db->todos(
            'SELECT p.clave FROM rol_permiso rp JOIN permisos p ON p.id = rp.permiso_id WHERE rp.rol_id = ? ORDER BY p.id', [$id]), 'clave');
        return $rol;
    }
}
