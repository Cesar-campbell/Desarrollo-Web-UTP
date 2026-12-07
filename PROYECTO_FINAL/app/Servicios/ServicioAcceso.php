<?php
namespace App\Servicios;

use App\Core\Sesion;
use App\Excepciones\ReglaNegocio;
use App\Modelos\Auditoria;
use App\Modelos\IntentoLogin;
use App\Modelos\Presencia;
use App\Modelos\Usuario;
use App\Seguridad\Autenticador2FA;
use App\Seguridad\FabricaCriptografica;
use App\Seguridad\ProteccionCSRF;

// Reglas del inicio de sesión
final class ServicioAcceso
{
    private const MENSAJE_BLOQUEO = 'Demasiados intentos fallidos. Espera unos minutos e inténtalo de nuevo.';

    private Usuario $usuarios;
    private IntentoLogin $intentos;
    private Auditoria $auditoria;

    public function __construct()
    {
        $this->usuarios = new Usuario();
        $this->intentos = new IntentoLogin();
        $this->auditoria = new Auditoria();
    }

    /** @return 'dentro'|'codigo' */
    public function ingresar(string $usuario, string $clave): string
    {
        if ($this->intentos->bloqueado($usuario)) {
            $this->intentos->registrar($usuario, 'bloqueado');
            throw new ReglaNegocio(self::MENSAJE_BLOQUEO);
        }
        $fila = $this->usuarios->porUsuario($usuario);
        $hasheador = FabricaCriptografica::hasheador();
        // Se compara siempre contra un hash para que el tiempo no delate si el usuario existe
        $correcta = $hasheador->verificar($clave, $fila['clave_hash'] ?? $hasheador->proteger('relleno'));

        if (!$fila || !$correcta || !$fila['activo']) {
            $this->intentos->registrar($usuario, 'clave_fallo');
            $this->auditoria->registrar('usuarios', (int) ($fila['id'] ?? 0), 'LOGIN_FAIL', null,
                ['usuario_escrito' => $usuario], ['id' => 0, 'usuario' => 'anónimo']);
            throw new ReglaNegocio('Usuario o contraseña incorrectos.');
        }
        $this->intentos->registrar($usuario, 'clave_ok');
        $nuevoHash = $hasheador->necesitaActualizar($fila['clave_hash']) ? $hasheador->proteger($clave) : null;
        if ($fila['dosfa_activo']) {
            if ($nuevoHash) {
                $this->usuarios->marcarAcceso((int) $fila['id'], $nuevoHash);
            }
            Sesion::iniciarFase1((int) $fila['id']);
            return 'codigo';
        }
        $this->completar($fila, $nuevoHash);
        return 'dentro';
    }

    public function confirmarCodigo(string $codigo): void
    {
        $fase = Sesion::fase1() ?? throw new ReglaNegocio('El tiempo para escribir el código venció.');
        $fila = $this->usuarios->exigir($fase['id']);
        if (!$fila['activo'] || $this->intentos->bloqueado($fila['usuario'])) {
            unset($_SESSION['fase1']);
            throw new ReglaNegocio(self::MENSAJE_BLOQUEO);
        }
        if (!(new Autenticador2FA())->verificar((string) $fila['secreto_2fa'], $codigo)) {
            $this->intentos->registrar($fila['usuario'], 'codigo_fallo');
            throw new ReglaNegocio('El código no es correcto.');
        }
        $this->completar($fila);
    }

    public function salir(): void
    {
        if ($u = Sesion::usuario()) {
            $this->auditoria->registrar('usuarios', (int) $u['id'], 'LOGOUT');
            (new Presencia())->cerrar((int) $u['id']);
        }
        Sesion::cerrar();
    }

    private function completar(array $fila, ?string $nuevoHash = null): void
    {
        $this->intentos->registrar($fila['usuario'], 'codigo_ok'); // reinicia la cuenta de fallos
        $this->usuarios->marcarAcceso((int) $fila['id'], $nuevoHash);
        $this->auditoria->registrar('usuarios', (int) $fila['id'], 'LOGIN', null, null, $fila);
        Sesion::completarAcceso((int) $fila['id']);
        ProteccionCSRF::regenerar();
    }
}
