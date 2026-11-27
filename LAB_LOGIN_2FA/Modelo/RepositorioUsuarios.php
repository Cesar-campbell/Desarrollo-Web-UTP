<?php
// Modelo/RepositorioUsuarios.php - Consultas de usuarios, del segundo factor y de la bitácora de intentos.

class RepositorioUsuarios
{
    public function __construct(private DB $db) {}

    public function existeUsuario(string $usuario): bool
    {
        return !empty($this->db->query('SELECT Usuario FROM usuarios WHERE Usuario = :u LIMIT 1', ['u' => $usuario]));
    }

    public function existeCorreo(string $correo): bool
    {
        return !empty($this->db->query('SELECT Correo FROM usuarios WHERE Correo = :c LIMIT 1', ['c' => $correo]));
    }

    // Guarda el usuario con su hash y el secreto 2FA generado; devuelve el id nuevo
    public function crear(array $datos, string $hash, string $secreto): int
    {
        return $this->db->insertSeguro('usuarios', [
            'Nombre'     => $datos['nombre'],
            'Apellido'   => $datos['apellido'],
            'Sexo'       => $datos['sexo'],
            'Usuario'    => $datos['usuario'],
            'Correo'     => $datos['correo'],
            'HashMagic'  => $hash,
            'secret_2fa' => $secreto,
        ]);
    }

    public function buscarPorUsuario(string $usuario): ?array
    {
        $filas = $this->db->query('SELECT * FROM usuarios WHERE Usuario = :u LIMIT 1', ['u' => $usuario]);
        return $filas[0] ?? null;
    }

    public function buscarPorId(int $id): ?array
    {
        $filas = $this->db->query('SELECT * FROM usuarios WHERE id = :id LIMIT 1', ['id' => $id]);
        return $filas[0] ?? null;
    }

    // Marca que el usuario ya escaneó el QR y comprobó un código
    public function confirmar2fa(int $usuarioId): void
    {
        $this->db->updateSeguro('usuarios', ['Confirmado2fa' => 1], $usuarioId);
    }

    // Bitácora: resultado = clave_ok | clave_fallo | codigo_ok | codigo_fallo | bloqueado
    public function registrarIntento(string $usuario, string $ip, string $resultado): void
    {
        $this->db->insertSeguro('intentos_login', ['Usuario' => $usuario, 'ipRemoto' => $ip, 'Resultado' => $resultado]);
    }

    // Fallos (clave o código) de un usuario en los últimos minutos
    public function fallosRecientes(string $usuario, int $minutos = 15): int
    {
        $filas = $this->db->query(
            "SELECT COUNT(*) AS total FROM intentos_login
             WHERE Usuario = :u AND Resultado IN ('clave_fallo','codigo_fallo')
               AND FechaDelSistema > (NOW() - INTERVAL $minutos MINUTE)",
            ['u' => $usuario]
        );
        return (int) ($filas[0]['total'] ?? 0);
    }
}
