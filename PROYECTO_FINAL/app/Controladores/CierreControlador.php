<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Core\Sesion;
use App\Excepciones\ErrorValidacion;
use App\Excepciones\NoEncontrado;
use App\Excepciones\ReglaNegocio;
use App\Modelos\Auditoria;
use App\Modelos\Certificado;
use App\Modelos\Cierre;
use App\Modelos\Informe;
use App\Seguridad\Sanitizador;
use App\Servicios\CatalogoInformes;
use App\Servicios\GeneradorPDF;
use App\Servicios\ServicioCierre;

// Cierre de operaciones, firma y verificación de informes
final class CierreControlador extends Controlador
{
    public function index(): void
    {
        $this->vista('cierres/index', ['titulo' => 'Cierres y firmas', 'cierres' => (new ServicioCierre())->listado()]);
    }

    public function ver(): void
    {
        $id = Peticion::id();
        $cierre = (new Cierre())->completo($id);
        $servicio = new ServicioCierre();
        $informes = $cierre['estado'] === 'autorizado' ? $servicio->informesVerificados($id) : [];
        $this->vista('cierres/ver', [
            'titulo' => 'Cierre N.º ' . $id, 'c' => $cierre, 'informes' => $informes,
            'resumen' => json_decode($cierre['resumen_json'], true),
            'vigente' => $cierre['estado'] === 'solicitado' && $servicio->sinCambiosDesdeSolicitud($cierre),
            'esGerente' => Sesion::tieneRol('gerente') && puede('cierres.autorizar'),
            'certificado' => (new Certificado())->vigenteDe(Sesion::id()),
            'historial' => puede('auditoria.ver') ? (new Auditoria())->historial('cierres', $id) : [],
        ]);
    }

    public function solicitar(): void
    {
        try {
            $id = (new ServicioCierre())->solicitar(Sanitizador::fecha(Peticion::post('desde')), Sanitizador::fecha(Peticion::post('hasta')));
            $this->avisar('exito', 'Período marcado como listo para cierre. El Gerente Financiero debe revisarlo.');
            $this->redirigir('cierres.ver', ['id' => $id]);
        } catch (ErrorValidacion $e) {
            $this->avisar('error', implode(' ', $e->errores()));
        } catch (ReglaNegocio $e) {
            $this->avisar('error', $e->getMessage());
        }
        $this->redirigir('cierres');
    }

    public function autorizar(): void
    {
        $id = Peticion::id();
        try {
            if (Peticion::post('confirmo') !== '1') {
                throw new ReglaNegocio('Marca la casilla de revisión antes de firmar.');
            }
            (new ServicioCierre())->autorizar($id, Peticion::post('clave_firma'),
                Sanitizador::texto(Peticion::post('observacion'), 200), $this->urlVerificacion());
            $this->avisar('exito', 'Los tres informes quedaron autorizados y firmados.');
        } catch (ErrorValidacion $e) {
            $this->avisar('error', implode(' ', $e->errores()));
        } catch (ReglaNegocio $e) {
            $this->avisar('error', $e->getMessage());
        }
        $this->redirigir('cierres.ver', ['id' => $id]);
    }

    public function rechazar(): void
    {
        $id = Peticion::id();
        try {
            (new ServicioCierre())->rechazar($id, Sanitizador::texto(Peticion::post('observacion'), 200));
            $this->avisar('info', 'Solicitud rechazada.');
        } catch (ErrorValidacion $e) {
            $this->avisar('error', implode(' ', $e->errores()));
        } catch (ReglaNegocio $e) {
            $this->avisar('error', $e->getMessage());
        }
        $this->redirigir('cierres.ver', ['id' => $id]);
    }

    // Si el informe sigue siendo confiable entrega el PDF firmado; si no, una copia marcada
    public function pdf(): void
    {
        $fila = (new Informe())->completo(Peticion::id());
        $nombre = $fila['tipo'] . '_' . $fila['periodo_inicio'] . '_' . $fila['periodo_fin'];
        $verificacion = (new ServicioCierre())->verificar($fila);

        $original = Peticion::get('original') === '1' && puede('auditoria.ver');
        if ($verificacion['confiable'] || $original) {
            $this->descargar($fila['pdf'], "{$nombre}_firmado.pdf", 'application/pdf');
        }
        $documento = json_decode($fila['datos_json'], true)
            ?? CatalogoInformes::crear($fila['tipo'])->documento($fila['periodo_inicio'], $fila['periodo_fin']);
        $this->descargar((new GeneradorPDF())->copiaNoConfiable($documento, $verificacion['cambios']),
            "{$nombre}_NO_CONFIABLE.pdf", 'application/pdf');
    }

    // Certificado público del firmante, para comprobar la firma fuera del sistema
    public function certificado(): void
    {
        $informes = (new Informe())->delCierre(Peticion::id());
        if (!$informes) {
            throw new NoEncontrado();
        }
        $this->descargar($informes[0]['certificado'], 'certificado_gerente.crt', 'application/x-x509-ca-cert');
    }

    private function urlVerificacion(): string
    {
        $esquema = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
        $host = preg_replace('/[^a-zA-Z0-9.:\-\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        return "$esquema://$host" . ($_SERVER['SCRIPT_NAME'] ?? '/index.php') . '?r=verificar&codigo=';
    }
}
