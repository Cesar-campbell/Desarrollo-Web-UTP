<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Core\Sesion;
use App\Excepciones\AccesoDenegado;
use App\Excepciones\ErrorValidacion;
use App\Modelos\Certificado;
use App\Modelos\Usuario;
use App\Seguridad\Autenticador2FA;
use App\Seguridad\FabricaCriptografica;
use App\Seguridad\GeneradorCertificado;
use App\Seguridad\Sanitizador;
use App\Seguridad\Validador;

// Mi cuenta: contraseña, verificación en dos pasos y certificado de firma
final class PerfilControlador extends Controlador
{
    public function index(): void
    {
        $this->mostrar();
    }

    public function clave(): void
    {
        $u = Sesion::usuario();
        try {
            $nueva = Peticion::post('nueva');
            (new Validador())
                ->si(FabricaCriptografica::hasheador()->verificar(Peticion::post('actual'), $u['clave_hash']), 'actual', 'La contraseña actual no es correcta.')
                ->claveSegura('nueva', $nueva)
                ->iguales('repetir', $nueva, Peticion::post('repetir'), 'Las contraseñas no coinciden.')
                ->si($nueva !== Peticion::post('actual'), 'nueva', 'La nueva debe ser distinta de la actual.')
                ->exigir();
            (new Usuario())->cambiarClave((int) $u['id'], $nueva, false);
            session_regenerate_id(true);
            $this->avisar('exito', 'Contraseña actualizada.');
            $this->redirigir('perfil');
        } catch (ErrorValidacion $e) {
            $this->mostrar($e->errores());
        }
    }

    public function segundoPaso(): void
    {
        $u = Sesion::usuario();
        $modelo = new Usuario();
        $google = new Autenticador2FA();
        $error = '';

        if (Peticion::esPost() && Peticion::post('accion') === 'desactivar') {
            if ($google->verificar((string) $u['secreto_2fa'], Sanitizador::codigo2fa(Peticion::post('codigo')))) {
                $modelo->guardarSegundoPaso((int) $u['id'], null);
                $this->avisar('info', 'Verificación en dos pasos desactivada.');
            } else {
                $this->avisar('error', 'El código no es correcto.');
            }
            $this->redirigir('perfil');
        }
        if ($u['dosfa_activo']) {
            $this->redirigir('perfil');
        }
        $secreto = $_SESSION['secreto_nuevo'] ??= $google->generarSecreto();
        if (Peticion::esPost()) {
            if ($google->verificar($secreto, Sanitizador::codigo2fa(Peticion::post('codigo')))) {
                $modelo->guardarSegundoPaso((int) $u['id'], $secreto);
                unset($_SESSION['secreto_nuevo']);
                $this->avisar('exito', 'Listo: desde ahora se pedirá un código al ingresar.');
                $this->redirigir('perfil');
            }
            $error = 'El código no es correcto. Revisa que tu teléfono tenga la hora automática.';
        }
        $this->vista('perfil/segundo_paso', ['titulo' => 'Verificación en dos pasos', 'secreto' => $secreto,
            'uri' => $google->uri($u['correo'], $secreto), 'error' => $error]);
    }

    public function firma(): void
    {
        $u = Sesion::usuario();
        if (!Sesion::tieneRol('gerente')) {
            throw new AccesoDenegado('Solo el Gerente Financiero tiene certificado de firma.');
        }
        try {
            $clave = Peticion::post('clave_firma');
            (new Validador())
                ->claveSegura('clave_firma', $clave)
                ->iguales('repetir_firma', $clave, Peticion::post('repetir_firma'), 'Las claves de firma no coinciden.')
                ->si(!FabricaCriptografica::hasheador()->verificar($clave, $u['clave_hash']), 'clave_firma', 'Usa una clave distinta de tu contraseña de ingreso.')
                ->si(FabricaCriptografica::hasheador()->verificar(Peticion::post('actual'), $u['clave_hash']), 'actual_firma', 'La contraseña de ingreso no es correcta.')
                ->exigir();
            $datos = (new GeneradorCertificado())->generar($u['nombre'] . ' ' . $u['apellido'], $u['correo'], APP_EMPRESA, $clave);
            (new Certificado())->emitir((int) $u['id'], $datos);
            $this->avisar('exito', 'Certificado de firma creado. Guarda tu clave de firma: no se puede recuperar.');
            $this->redirigir('perfil');
        } catch (ErrorValidacion $e) {
            $this->mostrar($e->errores());
        }
    }

    private function mostrar(array $errores = []): void
    {
        $this->vista('perfil/index', ['titulo' => 'Mi cuenta', 'u' => Sesion::usuario(), 'errores' => $errores,
            'esGerente' => Sesion::tieneRol('gerente') && puede('cierres.autorizar'),
            'certificado' => (new Certificado())->vigenteDe(Sesion::id())]);
    }
}
