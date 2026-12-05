<?php
namespace App\Servicios;

use App\Core\Sesion;
use App\Excepciones\AccesoDenegado;
use App\Excepciones\ErrorValidacion;
use App\Excepciones\ReglaNegocio;
use App\Modelos\Auditoria;
use App\Modelos\Certificado;
use App\Modelos\Cierre;
use App\Modelos\Conexion;
use App\Modelos\Informe;
use App\Seguridad\FabricaCriptografica;
use App\Seguridad\Validador;

// Cierre de operaciones:
//   1. Solicitud     el operador marca el período como listo (se toma una foto de los datos)
//   2. Autorización  el Gerente Financiero revisa y firma los tres informes con su llave privada
//   3. Registro      se guardan firma y PDF, y queda constancia en la bitácora
//   4. Verificación  en cada consulta se compara lo firmado con los datos actuales
final class ServicioCierre
{
    private Conexion $db;
    private Cierre $cierres;
    private Informe $informes;
    private Auditoria $auditoria;

    public function __construct()
    {
        $this->db = Conexion::instancia();
        $this->cierres = new Cierre($this->db);
        $this->informes = new Informe($this->db);
        $this->auditoria = new Auditoria($this->db);
    }

    public function solicitar(string $desde, string $hasta): int
    {
        $v = (new Validador())->fecha('desde', $desde)->fecha('hasta', $hasta);
        $v->exigir();
        $v->noFutura('hasta', $hasta)->si($desde <= $hasta, 'desde', 'El inicio no puede ser posterior al final.')->exigir();

        return $this->db->transaccion(function () use ($desde, $hasta) {
            if ($this->cierres->hayPendienteEntre($desde, $hasta)) {
                throw new ReglaNegocio('Ya hay una solicitud pendiente que cubre parte de ese período.');
            }
            $documentos = $this->documentos($desde, $hasta);
            if ($documentos['diario']['datos']['asientos'] === []) {
                throw new ErrorValidacion(['desde' => 'No hay transacciones en ese período.']);
            }
            if (!$documentos['balance']['datos']['cuadra']) {
                throw new ReglaNegocio('El balance no cuadra. Revisa el diario antes de cerrar.');
            }
            $resumen = InformeFinanciero::canonico($documentos);
            $id = $this->cierres->crear([
                'periodo_inicio' => $desde, 'periodo_fin' => $hasta, 'resumen_json' => $resumen,
                'hash_resumen' => hash('sha256', $resumen), 'solicitado_por' => Sesion::id(), 'solicitado_en' => ahora(),
            ]);
            $this->auditoria->registrar('cierres', $id, 'REQUEST', null,
                ['periodo' => "$desde a $hasta", 'hash' => hash('sha256', $resumen)]);
            return $id;
        });
    }

    public function autorizar(int $id, string $claveFirma, string $observacion, string $urlBase): void
    {
        $this->exigirGerente();
        $gerente = Sesion::usuario();
        $certificado = (new Certificado($this->db))->vigenteDe((int) $gerente['id'])
            ?? throw new ReglaNegocio('Primero crea tu certificado de firma en «Mi cuenta».');
        $firmante = FabricaCriptografica::firmante($certificado['certificado'], $certificado['llave_privada'], $claveFirma);
        try {
            $firmante->proteger('comprobación de la clave');
        } catch (ReglaNegocio $e) {
            throw new ErrorValidacion(['clave_firma' => $e->getMessage()]);
        }

        $this->db->transaccion(function () use ($id, $observacion, $urlBase, $gerente, $certificado, $firmante, $claveFirma) {
            $cierre = $this->exigirPendiente($id);
            if (!$this->sinCambiosDesdeSolicitud($cierre)) {
                throw new ReglaNegocio('Los datos cambiaron desde la solicitud. Recházala y pide una nueva.');
            }
            $momento = ahora();
            $firmados = [];
            foreach (CatalogoInformes::todos() as $informe) {
                $documento = $informe->documento($cierre['periodo_inicio'], $cierre['periodo_fin']);
                $json = InformeFinanciero::canonico($documento);
                $fila = [
                    'cierre_id' => $id, 'tipo' => $informe->tipo(),
                    'codigo_verificacion' => bin2hex(random_bytes(12)),
                    'datos_json' => $json, 'hash_datos' => hash('sha256', $json),
                    'algoritmo' => $firmante->algoritmo(), 'firma' => $firmante->proteger($json),
                    'certificado_id' => (int) $certificado['id'], 'firmado_en' => $momento,
                ];
                $fila['pdf'] = (new GeneradorPDF())->firmado($documento, $fila, $gerente, $certificado, $claveFirma,
                    $urlBase . $fila['codigo_verificacion']);
                $fila['hash_pdf'] = hash('sha256', $fila['pdf']);
                $fila['sello'] = FabricaCriptografica::sello()->proteger($this->huellaRegistro($fila, $certificado['certificado']));
                $informeId = $this->informes->guardar($fila);
                $this->auditoria->registrar('informes', $informeId, 'AUTHORIZE', null,
                    ['informe' => $informe->titulo(), 'cierre' => $id, 'hash_datos' => $fila['hash_datos'],
                     'hash_pdf' => $fila['hash_pdf'], 'huella_certificado' => $certificado['huella']]);
                $firmados[] = $informe->titulo();
            }
            $this->cierres->resolver($id, 'autorizado', (int) $gerente['id'], $observacion);
            $this->auditoria->registrar('cierres', $id, 'AUTHORIZE', ['estado' => 'solicitado'],
                ['estado' => 'autorizado', 'informes' => $firmados, 'observacion' => $observacion]);
        });
    }

    public function rechazar(int $id, string $observacion): void
    {
        $this->exigirGerente();
        (new Validador())->longitud('observacion', $observacion, 5, 200, 'El motivo')->exigir();
        $this->db->transaccion(function () use ($id, $observacion) {
            $this->exigirPendiente($id);
            $this->cierres->resolver($id, 'rechazado', Sesion::id(), $observacion);
            $this->auditoria->registrar('cierres', $id, 'UPDATE', ['estado' => 'solicitado'],
                ['estado' => 'rechazado', 'observacion' => $observacion]);
        });
    }

    public function sinCambiosDesdeSolicitud(array $cierre): bool
    {
        $actual = InformeFinanciero::canonico($this->documentos($cierre['periodo_inicio'], $cierre['periodo_fin']));
        return hash_equals($cierre['hash_resumen'], hash('sha256', $actual));
    }

    /**
     * Cuatro comprobaciones independientes sobre un informe firmado.
     * @return array{confiable:bool, pruebas:array<string,bool>, cambios:string[]}
     */
    public function verificar(array $fila): array
    {
        $informe = CatalogoInformes::crear($fila['tipo']);
        $actual = $informe->documento($fila['periodo_inicio'], $fila['periodo_fin']);
        $pruebas = [
            'firma'    => FabricaCriptografica::verificadorFirma($fila['certificado'])->verificar($fila['datos_json'], $fila['firma']),
            'registro' => hash_equals($fila['hash_datos'], hash('sha256', $fila['datos_json']))
                          && FabricaCriptografica::sello()->verificar($this->huellaRegistro($fila, $fila['certificado']), $fila['sello']),
            'archivo'  => hash_equals($fila['hash_pdf'], hash('sha256', $fila['pdf'])),
            'datos'    => hash_equals($fila['hash_datos'], hash('sha256', InformeFinanciero::canonico($actual))),
        ];
        $cambios = [];
        if (!$pruebas['datos']) {
            $firmado = json_decode($fila['datos_json'], true);
            $cambios = $informe->cambios($firmado['datos'] ?? $actual['datos'], $actual['datos'])
                ?: ['Cambió la información de encabezado del informe.'];
        }
        return ['confiable' => !in_array(false, $pruebas, true), 'pruebas' => $pruebas, 'cambios' => $cambios];
    }

    /** @return array<array> informes del cierre, cada uno con su verificación */
    public function informesVerificados(int $cierreId): array
    {
        return array_map(fn($i) => $i + ['verificacion' => $this->verificar($i)], $this->informes->delCierre($cierreId));
    }

    // Todos los cierres con su semáforo: null si aún no hay firma
    public function listado(): array
    {
        return array_map(function (array $c) {
            $c['confiable'] = null;
            if ($c['estado'] === 'autorizado') {
                $informes = $this->informesVerificados((int) $c['id']);
                $c['confiable'] = count($informes) === 3
                    && !in_array(false, array_map(fn($i) => $i['verificacion']['confiable'], $informes), true);
            }
            return $c;
        }, $this->cierres->todos());
    }

    private function documentos(string $desde, string $hasta): array
    {
        $docs = [];
        foreach (CatalogoInformes::todos() as $informe) {
            $docs[$informe->tipo()] = $informe->documento($desde, $hasta);
        }
        return $docs;
    }

    private function huellaRegistro(array $f, string $certificado): string
    {
        return implode('|', [$f['cierre_id'], $f['tipo'], $f['codigo_verificacion'], $f['hash_datos'], $f['firma'],
            $f['hash_pdf'], hash('sha256', $certificado), $f['firmado_en']]);
    }

    private function exigirPendiente(int $id): array
    {
        $cierre = $this->cierres->bloquear($id);
        if ($cierre['estado'] !== 'solicitado') {
            throw new ReglaNegocio('Esa solicitud ya fue resuelta.');
        }
        return $cierre;
    }

    private function exigirGerente(): void
    {
        if (!Sesion::tieneRol('gerente') || !Sesion::puede('cierres.autorizar')) {
            throw new AccesoDenegado('Solo el Gerente Financiero puede resolver un cierre.');
        }
    }
}
