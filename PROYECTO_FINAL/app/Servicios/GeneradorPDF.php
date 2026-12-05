<?php
namespace App\Servicios;

use App\Core\Vista;

// Informes en PDF/A con TCPDF. El archivo oficial lleva firma digital (patrón del ejemplo 052 de
// TCPDF: setSignature + setSignatureAppearance). La copia de un informe alterado no se firma y
// lleva la imagen de "NO CONFIABLE".
final class GeneradorPDF
{
    public function firmado(array $documento, array $fila, array $firmante, array $certificado, string $claveFirma, string $urlVerificacion): string
    {
        $pdf = $this->preparar($documento, 'Código de verificación: ' . $fila['codigo_verificacion']);
        $nombre = $firmante['nombre'] . ' ' . $firmante['apellido'];

        $pdf->setSignature($certificado['certificado'], $certificado['llave_privada'], $claveFirma, '', 1, [
            'Name'        => $nombre,
            'Location'    => 'Panamá',
            'Reason'      => 'Autorización de ' . $documento['titulo'] . ' como informe veraz',
            'ContactInfo' => $firmante['correo'],
        ]);
        $this->cuerpo($pdf, $documento);

        // Recuadro de firma
        if ($pdf->GetY() > $pdf->getPageHeight() - 75) {
            $pdf->AddPage();
        }
        $y = $pdf->GetY() + 6;
        $pdf->SetDrawColor(91, 45, 144);
        $pdf->SetLineWidth(0.6);
        $pdf->Rect(15, $y, 186, 42);
        $pdf->ImageSVG(RAIZ . '/assets/img/sello-firmado.svg', 18, $y + 4, 34, 34);
        $pdf->SetTextColor(91, 45, 144);
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetXY(56, $y + 4);
        $pdf->Cell(100, 5, 'Autorizado y firmado digitalmente', 0, 2);
        $pdf->SetTextColor(63, 63, 63);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->MultiCell(108, 4,
            $nombre . " — Gerente Financiero\nFecha de firma: " . fechaHora($fila['firmado_en'])
            . "\nCertificado (SHA-256): " . substr($certificado['huella'], 0, 32) . '…'
            . "\nResumen de los datos: " . substr($fila['hash_datos'], 0, 32) . '…'
            . "\nEscanea el código para saber si sigue siendo confiable.", 0, 'L');
        $pdf->write2DBarcode($urlVerificacion, 'QRCODE,M', 166, $y + 4.5, 32, 32,
            ['fgcolor' => [33, 37, 41], 'bgcolor' => false, 'border' => false, 'padding' => 0]);
        $pdf->setSignatureAppearance(15, $y, 186, 42);

        return $pdf->Output('informe.pdf', 'S');
    }

    public function copiaNoConfiable(array $documento, array $cambios): string
    {
        $pdf = $this->preparar($documento, 'Copia informativa sin validez: los datos no coinciden con lo firmado');
        $pdf->ImageSVG(RAIZ . '/assets/img/sello-no-confiable.svg', 58, $pdf->GetY(), 100, 50);
        $pdf->SetY($pdf->GetY() + 54);
        $pdf->SetTextColor(180, 20, 20);
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 6, 'Este informe fue alterado después de su autorización', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 8);
        $detalle = $cambios ? array_slice($cambios, 0, 12) : ['La firma o el archivo guardado no superan la comprobación.'];
        $pdf->MultiCell(0, 4, '• ' . implode("\n• ", $detalle), 0, 'L');
        $pdf->Ln(4);
        $pdf->SetTextColor(63, 63, 63);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(0, 5, 'Contenido que se había firmado:', 0, 1);
        $this->cuerpo($pdf, $documento);

        // Franja roja sobre cada página
        for ($p = 1, $total = $pdf->getNumPages(); $p <= $total; $p++) {
            $pdf->setPage($p);
            $pdf->SetAutoPageBreak(false);
            $pdf->ImageSVG(RAIZ . '/assets/img/franja-no-confiable.svg', 0, 29.8, $pdf->getPageWidth(), 6);
        }
        return $pdf->Output('copia.pdf', 'S');
    }

    private function preparar(array $documento, string $pie): DocumentoFinanciero
    {
        $informe = CatalogoInformes::crear($documento['tipo']);
        $pdf = new DocumentoFinanciero();
        $pdf->encabezado = $documento['titulo'];
        $pdf->periodo = $informe->periodoTexto($documento['periodo']['desde'], $documento['periodo']['hasta']);
        $pdf->pie = $pie;
        $pdf->SetTitle($documento['titulo'] . ' - ' . APP_EMPRESA);
        $pdf->SetAuthor(APP_EMPRESA);
        $pdf->SetSubject($pdf->periodo);
        $pdf->AddPage();
        return $pdf;
    }

    private function cuerpo(DocumentoFinanciero $pdf, array $documento): void
    {
        $pdf->SetFont('helvetica', '', 8.5);
        $pdf->SetTextColor(63, 63, 63);
        $pdf->SetLineWidth(0.1);
        $pdf->writeHTML(Vista::generar('pdf/' . $documento['tipo'], ['d' => $documento['datos']], null), true, false, true, false, '');
    }
}
