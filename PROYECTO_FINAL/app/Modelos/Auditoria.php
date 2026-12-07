<?php
namespace App\Modelos;

use App\Core\Sesion;
use App\Seguridad\FabricaCriptografica;

// Bitácora de auditoría independiente: quién, cuándo, qué acción, desde qué IP y el estado
// anterior y posterior en JSON. Cada registro sella al anterior (cadena): si alguien edita o
// borra una fila por fuera del sistema, la comprobación lo descubre.
final class Auditoria extends Modelo
{
    protected const TABLA = 'audit_logs';

    public const ACCIONES = [
        'INSERT' => 'Creación', 'UPDATE' => 'Cambio', 'DELETE' => 'Eliminación', 'AUTHORIZE' => 'Autorización',
        'REQUEST' => 'Solicitud', 'LOGIN' => 'Ingreso', 'LOGIN_FAIL' => 'Ingreso fallido', 'LOGOUT' => 'Salida',
    ];

    public const TABLAS = [
        'usuarios' => 'Usuarios', 'roles' => 'Roles', 'cuentas' => 'Catálogo de cuentas',
        'transacciones' => 'Diario general', 'cierres' => 'Cierres', 'informes' => 'Informes firmados',
        'certificados' => 'Certificados de firma',
    ];

    // Nunca se copian secretos a la bitácora
    private const RESERVADOS = ['clave_hash', 'secreto_2fa', 'llave_privada', 'pdf'];

    // DRY: único método que escribe en la bitácora; lo llaman los modelos en 15 lugares.
    public function registrar(string $tabla, int $registro, string $accion, ?array $antes = null, ?array $despues = null, ?array $autor = null): void
    {
        $autor ??= Sesion::usuario() ?? ['id' => 0, 'usuario' => 'sistema'];
        $this->db->transaccion(function (Conexion $db) use ($tabla, $registro, $accion, $antes, $despues, $autor) {
            // El bloqueo pone en fila a quienes escriben a la vez: la cadena nunca se bifurca
            $anterior = (string) $db->valor('SELECT ultimo_sello FROM audit_cadena WHERE id = 1 FOR UPDATE');
            $fila = [
                'table_name'    => $tabla,
                'record_id'     => $registro,
                'action'        => $accion,
                'user_id'       => (int) $autor['id'],
                'user_name'     => (string) $autor['usuario'],
                'created_at'    => ahora(),
                'ip_address'    => ipCliente(),
                'old_values'    => $this->aJson($antes),
                'new_values'    => $this->aJson($despues),
                'hash_anterior' => $anterior,
            ];
            $fila['sello'] = FabricaCriptografica::sello()->proteger($this->canonico($fila));
            $db->insertar(self::TABLA, $fila);
            $db->ejecutar('UPDATE audit_cadena SET ultimo_sello = ? WHERE id = 1', [$fila['sello']]);
        });
    }

    /** @return array{integra:bool, revisados:int, fallo:?int, motivo:string} */
    public function comprobarCadena(): array
    {
        $sello = FabricaCriptografica::sello();
        $anterior = str_repeat('0', 64);
        $revisados = 0;
        foreach ($this->db->ejecutar('SELECT * FROM audit_logs ORDER BY id') as $fila) {
            if ($fila['hash_anterior'] !== $anterior) {
                return $this->resultado(false, $revisados, (int) $fila['id'], 'Falta o se reordenó un registro anterior.');
            }
            if (!$sello->verificar($this->canonico($fila), $fila['sello'])) {
                return $this->resultado(false, $revisados, (int) $fila['id'], 'El contenido del registro fue alterado.');
            }
            $anterior = $fila['sello'];
            $revisados++;
        }
        if ($this->db->valor('SELECT ultimo_sello FROM audit_cadena WHERE id = 1') !== $anterior) {
            return $this->resultado(false, $revisados, null, 'Faltan los registros más recientes.');
        }
        return $this->resultado(true, $revisados, null, '');
    }

    public function listar(array $filtros, int $pagina): array
    {
        $donde = [];
        $params = [];
        foreach (['tabla' => 'table_name = ?', 'accion' => 'action = ?', 'usuario' => 'user_name = ?'] as $k => $sql) {
            if (($filtros[$k] ?? '') !== '') {
                $donde[] = $sql;
                $params[] = $filtros[$k];
            }
        }
        if (($filtros['registro'] ?? 0) > 0) {
            $donde[] = 'record_id = ?';
            $params[] = (int) $filtros['registro'];
        }
        if (($filtros['desde'] ?? '') !== '') {
            $donde[] = 'created_at >= ?';
            $params[] = $filtros['desde'] . ' 00:00:00';
        }
        if (($filtros['hasta'] ?? '') !== '') {
            $donde[] = 'created_at <= ?';
            $params[] = $filtros['hasta'] . ' 23:59:59';
        }
        $where = $donde ? ' WHERE ' . implode(' AND ', $donde) : '';
        return $this->paginar('*', "FROM audit_logs$where", 'ORDER BY id DESC', $params, $pagina, 15);
    }

    public function historial(string $tabla, int $registro): array
    {
        return $this->db->todos('SELECT * FROM audit_logs WHERE table_name = ? AND record_id = ? ORDER BY id', [$tabla, $registro]);
    }

    public function usuariosConActividad(): array
    {
        return array_column($this->db->todos('SELECT DISTINCT user_name FROM audit_logs ORDER BY user_name'), 'user_name');
    }

    public function tieneActividad(int $usuarioId): bool
    {
        return (bool) $this->db->valor('SELECT 1 FROM audit_logs WHERE user_id = ? LIMIT 1', [$usuarioId]);
    }

    private function aJson(?array $datos): ?string
    {
        if ($datos === null) {
            return null;
        }
        return json_encode(array_diff_key($datos, array_flip(self::RESERVADOS)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function canonico(array $f): string
    {
        return json_encode([
            $f['table_name'], (string) $f['record_id'], $f['action'], (string) $f['user_id'], $f['user_name'],
            $f['created_at'], $f['ip_address'], $f['old_values'], $f['new_values'], $f['hash_anterior'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function resultado(bool $integra, int $revisados, ?int $fallo, string $motivo): array
    {
        return compact('integra', 'revisados', 'fallo', 'motivo');
    }
}
