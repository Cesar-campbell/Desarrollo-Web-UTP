<?php
namespace App\Servicios;

use App\Excepciones\ReglaNegocio;
use App\Modelos\Usuario;
use App\Seguridad\Autenticador2FA;
use App\Seguridad\FabricaCriptografica;
use App\Seguridad\ProteccionCSRF;
use App\Seguridad\Validador;

// Alta hecha por la propia persona, en dos pasos: datos y después verificación con el teléfono.
// La cuenta no se guarda hasta que el código es correcto, y nace sin roles.
final class ServicioRegistro
{
    private const TIEMPO = 900;      // segundos para terminar el registro
    private const MAX_CODIGOS = 5;

    public function preparar(array $datos, string $clave, string $repetir): void
    {
        (new Validador())
            ->longitud('nombre', $datos['nombre'], 2, 50, 'El nombre')
            ->longitud('apellido', $datos['apellido'], 2, 50, 'El apellido')
            ->usuario('usuario', $datos['usuario'])
            ->correo('correo', $datos['correo'])
            ->claveSegura('clave', $clave)
            ->iguales('repetir', $clave, $repetir, 'Las contraseñas no coinciden.')
            ->si(!Usuario::enUso('usuario', $datos['usuario']), 'usuario', 'Ese usuario ya existe.')
            ->si(!Usuario::enUso('correo', $datos['correo']), 'correo', 'Ese correo ya está registrado.')
            ->exigir();
        $this->exigirCupo();
        session_regenerate_id(true);
        // En la sesión se guarda el hash, nunca la contraseña
        $_SESSION['registro'] = [
            'datos' => $datos, 'hash' => FabricaCriptografica::hasheador()->proteger($clave),
            'secreto' => (new Autenticador2FA())->generarSecreto(), 'hora' => time(), 'intentos' => 0,
        ];
    }

    public function pendiente(): ?array
    {
        $r = $_SESSION['registro'] ?? null;
        if (!$r || time() - $r['hora'] > self::TIEMPO) {
            $this->cancelar();
            return null;
        }
        return $r;
    }

    public function confirmar(string $codigo): void
    {
        $r = $this->pendiente() ?? throw new ReglaNegocio('El tiempo para terminar el registro venció.');
        if (!(new Autenticador2FA())->verificar($r['secreto'], $codigo)) {
            if (++$_SESSION['registro']['intentos'] >= self::MAX_CODIGOS) {
                $this->cancelar();
                throw new ReglaNegocio('Demasiados códigos incorrectos. Empieza de nuevo.');
            }
            throw new ReglaNegocio('El código no es correcto. Revisa que tu teléfono tenga la hora automática.');
        }
        $datos = $r['datos'];
        if (Usuario::enUso('usuario', $datos['usuario']) || Usuario::enUso('correo', $datos['correo'])) {
            $this->cancelar();
            throw new ReglaNegocio('Ese usuario o correo se acaba de registrar. Empieza de nuevo.');
        }
        $this->exigirCupo();
        (new Usuario())->registrarPropia($datos, $r['hash'], $r['secreto']);
        $this->cancelar();
        ProteccionCSRF::regenerar();
    }

    public function cancelar(): void
    {
        unset($_SESSION['registro']);
    }

    // Freno contra el llenado automático del formulario
    private function exigirCupo(): void
    {
        $usuarios = new Usuario();
        if ($usuarios->cuentasEnEspera() >= MAX_CUENTAS_EN_ESPERA || $usuarios->registrosRecientes(ipCliente()) >= MAX_REGISTROS_HORA) {
            throw new ReglaNegocio('No se pueden crear más cuentas en este momento. Avisa al administrador.');
        }
    }
}
