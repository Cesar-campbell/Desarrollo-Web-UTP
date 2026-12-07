<?php
namespace App\Modelos;

use App\Excepciones\ReglaNegocio;
use App\Seguridad\FabricaCriptografica;

// Usuarios administrativos: altas, actualizaciones y consultas.
// Con registros o actividad no se eliminan: solo se desactivan.
final class Usuario extends Modelo
{
    protected const TABLA = 'usuarios';

    public function porUsuario(string $usuario): ?array
    {
        return $this->db->uno('SELECT * FROM usuarios WHERE usuario = ?', [$usuario]);
    }

    // Usuario con sus roles (clave => nombre) y la unión de sus permisos
    public function conAcceso(int $id): ?array
    {
        $u = $this->buscar($id);
        if (!$u) {
            return null;
        }
        $u['roles'] = [];
        foreach ($this->db->todos('SELECT r.clave, r.nombre FROM usuario_rol ur JOIN roles r ON r.id = ur.rol_id
                                    WHERE ur.usuario_id = ? AND r.activo = 1', [$id]) as $r) {
            $u['roles'][$r['clave']] = $r['nombre'];
        }
        $u['permisos'] = array_column($this->db->todos(
            'SELECT DISTINCT p.clave FROM usuario_rol ur
               JOIN roles r ON r.id = ur.rol_id AND r.activo = 1
               JOIN rol_permiso rp ON rp.rol_id = r.id
               JOIN permisos p ON p.id = rp.permiso_id
              WHERE ur.usuario_id = ?', [$id]), 'clave');
        return $u;
    }

    public function listar(string $texto, string $estado, int $pagina): array
    {
        $donde = ['1=1'];
        $params = [];
        if ($texto !== '') {
            $donde[] = "(u.usuario LIKE ? OR CONCAT(u.nombre,' ',u.apellido) LIKE ? OR u.correo LIKE ?)";
            array_push($params, self::comodin($texto), self::comodin($texto), self::comodin($texto));
        }
        if ($estado !== '') {
            $donde[] = 'u.activo = ?';
            $params[] = $estado === 'activos' ? 1 : 0;
        }
        return $this->paginar(
            "u.*, (SELECT GROUP_CONCAT(r.nombre ORDER BY r.nombre SEPARATOR ', ') FROM usuario_rol ur JOIN roles r ON r.id = ur.rol_id WHERE ur.usuario_id = u.id) AS roles",
            'FROM usuarios u WHERE ' . implode(' AND ', $donde), 'ORDER BY u.activo DESC, u.apellido, u.nombre', $params, $pagina);
    }

    public function idsRoles(int $id): array
    {
        return array_map('intval', array_column($this->db->todos('SELECT rol_id FROM usuario_rol WHERE usuario_id = ?', [$id]), 'rol_id'));
    }

    // Comprobación de duplicados con la cuenta de solo lectura
    public static function enUso(string $columna, string $valor, int $excepto = 0): bool
    {
        $columna = $columna === 'correo' ? 'correo' : 'usuario';
        return (bool) Conexion::instancia('lectura')->valor("SELECT id FROM usuarios WHERE $columna = ? AND id <> ?", [$valor, $excepto]);
    }

    public function crear(array $datos, string $clave, array $roles, int $autor): int
    {
        return $this->db->transaccion(function () use ($datos, $clave, $roles, $autor) {
            $id = $this->db->insertar(self::TABLA, $datos + [
                'clave_hash' => FabricaCriptografica::hasheador()->proteger($clave),
                'debe_cambiar_clave' => 1, 'creado_por' => $autor, 'creado_en' => ahora(),
            ]);
            $this->asignarRoles($id, $roles);
            $this->auditoria->registrar(self::TABLA, $id, 'INSERT', null, $this->foto($id));
            return $id;
        });
    }

    // Cuenta creada por su titular: nace con la verificación en dos pasos activa y sin ningún rol
    public function registrarPropia(array $datos, string $claveHash, string $secreto): int
    {
        return $this->db->transaccion(function () use ($datos, $claveHash, $secreto) {
            $id = $this->db->insertar(self::TABLA, $datos + [
                'clave_hash' => $claveHash, 'secreto_2fa' => $secreto, 'dosfa_activo' => 1, 'creado_en' => ahora(),
            ]);
            // El autor es "registro": mientras no ingrese, la cuenta sigue sin actividad y se puede rechazar
            $this->auditoria->registrar(self::TABLA, $id, 'INSERT', null, $this->foto($id), ['id' => 0, 'usuario' => 'registro']);
            return $id;
        });
    }

    // Cambia solo los roles (panel de Administración)
    public function cambiarRoles(int $id, array $roles): void
    {
        $this->db->transaccion(function () use ($id, $roles) {
            $this->exigir($id);
            $antes = $this->foto($id);
            $this->asignarRoles($id, $roles);
            $this->db->actualizar(self::TABLA, ['actualizado_en' => ahora()], $id);
            $this->exigirUnAdministrador();
            $this->auditoria->registrar(self::TABLA, $id, 'UPDATE', $antes, $this->foto($id));
        });
    }

    public function cuentasEnEspera(): int
    {
        return (int) $this->db->valor('SELECT COUNT(*) FROM usuarios u WHERE u.activo = 1
                                        AND NOT EXISTS (SELECT 1 FROM usuario_rol ur WHERE ur.usuario_id = u.id)');
    }

    public function registrosRecientes(string $ip): int
    {
        return (int) $this->db->valor("SELECT COUNT(*) FROM audit_logs WHERE table_name = 'usuarios' AND action = 'INSERT'
                                        AND user_name = 'registro' AND ip_address = ? AND created_at >= ?",
            [$ip, date('Y-m-d H:i:s', time() - 3600)]);
    }

    // Todas las cuentas con sus roles, para el panel de Administración
    public function conRoles(): array
    {
        $filas = $this->db->todos('SELECT id, nombre, apellido, usuario, correo, activo, dosfa_activo, creado_en, ultimo_acceso
                                     FROM usuarios ORDER BY activo DESC, apellido, nombre');
        $roles = [];
        foreach ($this->db->todos('SELECT ur.usuario_id, r.id, r.nombre FROM usuario_rol ur JOIN roles r ON r.id = ur.rol_id ORDER BY r.nombre') as $r) {
            $roles[$r['usuario_id']][(int) $r['id']] = $r['nombre'];
        }
        return array_map(fn($u) => $u + ['roles' => $roles[$u['id']] ?? []], $filas);
    }

    public function modificar(int $id, array $datos, array $roles): void
    {
        $this->db->transaccion(function () use ($id, $datos, $roles) {
            $this->exigir($id);
            $antes = $this->foto($id);
            $this->db->actualizar(self::TABLA, $datos + ['actualizado_en' => ahora()], $id);
            $this->asignarRoles($id, $roles);
            $this->exigirUnAdministrador();
            $this->auditoria->registrar(self::TABLA, $id, 'UPDATE', $antes, $this->foto($id));
        });
    }

    public function cambiarEstado(int $id, bool $activo, int $autor): void
    {
        if (!$activo && $id === $autor) {
            throw new ReglaNegocio('No puedes desactivar tu propia cuenta.');
        }
        $this->db->transaccion(function () use ($id, $activo) {
            $this->exigir($id);
            $antes = $this->foto($id);
            $this->db->actualizar(self::TABLA, ['activo' => (int) $activo, 'actualizado_en' => ahora()], $id);
            $this->exigirUnAdministrador();
            $this->auditoria->registrar(self::TABLA, $id, 'UPDATE', $antes, $this->foto($id));
        });
    }

    // Registros o actividad: lo que impide eliminar
    public function tieneActividad(int $id): bool
    {
        $u = $this->exigir($id);
        return $u['ultimo_acceso'] !== null
            || $this->auditoria->tieneActividad($id)
            || (bool) $this->db->valor(
                'SELECT 1 FROM transacciones WHERE ? IN (usuario_id, actualizado_por, anulada_por)
                 UNION SELECT 1 FROM cuentas WHERE ? IN (creado_por, actualizado_por)
                 UNION SELECT 1 FROM cierres WHERE ? IN (solicitado_por, resuelto_por)
                 UNION SELECT 1 FROM certificados WHERE usuario_id = ?
                 UNION SELECT 1 FROM usuarios WHERE creado_por = ? LIMIT 1', [$id, $id, $id, $id, $id]);
    }

    public function eliminar(int $id, int $autor): void
    {
        if ($id === $autor || $this->tieneActividad($id)) {
            throw new ReglaNegocio('Este usuario tiene registros o actividad: no se elimina, solo se desactiva.');
        }
        $this->db->transaccion(function () use ($id) {
            $antes = $this->foto($id);
            $this->db->ejecutar('DELETE FROM usuarios WHERE id = ?', [$id]);
            $this->exigirUnAdministrador();
            $this->auditoria->registrar(self::TABLA, $id, 'DELETE', $antes, null);
        });
    }

    public function cambiarClave(int $id, string $clave, bool $temporal): void
    {
        $this->db->transaccion(function () use ($id, $clave, $temporal) {
            $this->db->actualizar(self::TABLA, [
                'clave_hash' => FabricaCriptografica::hasheador()->proteger($clave),
                'debe_cambiar_clave' => (int) $temporal, 'actualizado_en' => ahora(),
            ], $id);
            $this->auditoria->registrar(self::TABLA, $id, 'UPDATE', null,
                ['contraseña' => $temporal ? 'restablecida (temporal)' : 'cambiada por su titular']);
        });
    }

    public function guardarSegundoPaso(int $id, ?string $secreto): void
    {
        $this->db->transaccion(function () use ($id, $secreto) {
            $this->db->actualizar(self::TABLA, ['secreto_2fa' => $secreto, 'dosfa_activo' => $secreto === null ? 0 : 1], $id);
            $this->auditoria->registrar(self::TABLA, $id, 'UPDATE', null,
                ['segundo paso de acceso' => $secreto === null ? 'desactivado' : 'activado']);
        });
    }

    public function marcarAcceso(int $id, ?string $nuevoHash = null): void
    {
        $datos = ['ultimo_acceso' => ahora()];
        if ($nuevoHash !== null) {
            $datos['clave_hash'] = $nuevoHash;
        }
        $this->db->actualizar(self::TABLA, $datos, $id);
    }

    private function asignarRoles(int $id, array $roles): void
    {
        $this->db->ejecutar('DELETE FROM usuario_rol WHERE usuario_id = ?', [$id]);
        foreach ($roles as $rol) {
            $this->db->insertar('usuario_rol', ['usuario_id' => $id, 'rol_id' => $rol]);
        }
    }

    private function exigirUnAdministrador(): void
    {
        $hay = (int) $this->db->valor("SELECT COUNT(*) FROM usuarios u JOIN usuario_rol ur ON ur.usuario_id = u.id
                                        JOIN roles r ON r.id = ur.rol_id WHERE u.activo = 1 AND r.clave = 'administrador'");
        if ($hay === 0) {
            throw new ReglaNegocio('Debe quedar al menos un administrador activo.');
        }
    }

    // Estado del usuario para la bitácora
    private function foto(int $id): array
    {
        $u = $this->exigir($id);
        $u['roles'] = array_column($this->db->todos(
            'SELECT r.nombre FROM usuario_rol ur JOIN roles r ON r.id = ur.rol_id WHERE ur.usuario_id = ? ORDER BY r.nombre', [$id]), 'nombre');
        unset($u['clave_hash'], $u['secreto_2fa']);
        return $u;
    }
}
