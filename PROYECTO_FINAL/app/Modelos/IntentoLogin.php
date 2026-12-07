<?php
namespace App\Modelos;

// Registro de intentos de acceso; sirve para frenar la fuerza bruta
final class IntentoLogin extends Modelo
{
    protected const TABLA = 'intentos_login';

    public function registrar(string $usuario, string $resultado): void
    {
        $this->db->insertar(self::TABLA, ['usuario' => mb_substr($usuario, 0, 20), 'ip' => ipCliente(),
            'resultado' => $resultado, 'creado_en' => ahora()]);
    }

    public const RESULTADOS = [
        'clave_ok' => 'Contraseña correcta', 'clave_fallo' => 'Contraseña incorrecta', 'codigo_ok' => 'Ingreso completado',
        'codigo_fallo' => 'Código incorrecto', 'bloqueado' => 'Bloqueado por intentos',
    ];

    public function recientes(int $cuantos = 15): array
    {
        // La contraseña correcta es un paso intermedio: se muestran los desenlaces
        return $this->db->todos("SELECT * FROM intentos_login WHERE resultado <> 'clave_ok' ORDER BY id DESC LIMIT " . max(1, $cuantos));
    }

    // Fallos recientes contando solo los posteriores al último acceso correcto
    public function bloqueado(string $usuario): bool
    {
        $desde = date('Y-m-d H:i:s', time() - VENTANA_BLOQUEO_MIN * 60);
        $fallos = (int) $this->db->valor(
            "SELECT COUNT(*) FROM intentos_login
              WHERE usuario = ? AND creado_en >= ? AND resultado IN ('clave_fallo','codigo_fallo')
                AND id > COALESCE((SELECT MAX(id) FROM intentos_login WHERE usuario = ? AND resultado = 'codigo_ok'), 0)",
            [$usuario, $desde, $usuario]);
        return $fallos >= MAX_FALLOS_BLOQUEO;
    }
}
