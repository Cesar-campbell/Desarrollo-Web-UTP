<?php
namespace App\Controladores;

use App\Core\Controlador;
use App\Core\Peticion;
use App\Modelos\Informe;
use App\Servicios\CatalogoInformes;
use App\Servicios\ServicioCierre;

// Páginas abiertas al público
final class PublicoControlador extends Controlador
{
    public function inicio(): void
    {
        $this->vista('publico/inicio', ['titulo' => 'Cada cifra con nombre, fecha y firma'], 'plantillas/publica');
    }

    // Comprobación de un informe por su código (QR) o subiendo el archivo PDF
    public function verificar(): void
    {
        $informes = new Informe();
        $fila = null;
        $buscado = false;
        $error = '';

        if (Peticion::esPost()) {
            $archivo = $_FILES['documento'] ?? null;
            if (!$archivo || $archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
                $error = 'Elige un archivo PDF (máximo 2 MB).';
            } elseif ($archivo['size'] > 2 * 1024 * 1024 || file_get_contents($archivo['tmp_name'], false, null, 0, 5) !== '%PDF-') {
                $error = 'El archivo no es un PDF válido o supera 2 MB.';
            } else {
                $buscado = true;
                $fila = $informes->porHashPdf(hash_file('sha256', $archivo['tmp_name']));
            }
        } elseif (($codigo = Peticion::get('codigo')) !== '') {
            $buscado = true;
            $fila = preg_match('/^[a-f0-9]{24}$/', $codigo) ? $informes->porCodigo($codigo) : null;
        }

        $resultado = null;
        if ($fila) {
            $informe = CatalogoInformes::crear($fila['tipo']);
            $resultado = [
                'titulo'    => $informe->titulo(),
                'periodo'   => $informe->periodoTexto($fila['periodo_inicio'], $fila['periodo_fin']),
                'firmante'  => $fila['firmante_nombre'] . ' ' . $fila['firmante_apellido'],
                'fecha'     => $fila['firmado_en'],
                'confiable' => (new ServicioCierre())->verificar($fila)['confiable'],
            ];
        }
        $this->vista('publico/verificar', ['titulo' => 'Verificar un informe', 'buscado' => $buscado,
            'resultado' => $resultado, 'error' => $error], 'plantillas/publica');
    }
}
