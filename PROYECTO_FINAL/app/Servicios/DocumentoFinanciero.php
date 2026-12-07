<?php
namespace App\Servicios;

// Plantilla de página sobre TCPDF (herencia): mismo encabezado y pie en todos los documentos.
// El último parámetro del constructor de TCPDF activa el modo PDF/A.
final class DocumentoFinanciero extends \TCPDF
{
    public string $encabezado = '';
    public string $periodo = '';
    public string $pie = '';
    private int $objetoApariencia = 0;

    public function __construct()
    {
        parent::__construct('P', 'mm', 'LETTER', true, 'UTF-8', false, 1);
        $this->SetCreator(APP_NOMBRE);
        $this->SetMargins(15, 36, 15);
        $this->SetHeaderMargin(8);
        $this->SetFooterMargin(14);
        $this->SetAutoPageBreak(true, 20);
        $this->SetFont('helvetica', '', 9);
    }

    public function Header(): void
    {
        $this->SetFillColor(33, 37, 41);
        $this->Rect(0, 0, $this->getPageWidth(), 28, 'F');
        $this->SetFillColor(251, 84, 43);
        $this->Rect(0, 28, $this->getPageWidth(), 1.6, 'F');
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('helvetica', 'B', 15);
        $this->SetXY(15, 7);
        $this->Cell(120, 7, $this->encabezado, 0, 2, 'L');
        $this->SetFont('helvetica', '', 9);
        $this->Cell(120, 5, APP_EMPRESA . '  ·  ' . $this->periodo, 0, 0, 'L');
        $this->ImageSVG(RAIZ . '/assets/img/marca.svg', $this->getPageWidth() - 57, 7.5, 12, 12);
        $this->SetFont('helvetica', 'B', 18);
        $this->SetTextColor(251, 84, 43);
        $this->SetXY(-75, 9);
        $this->Cell(60, 9, APP_NOMBRE, 0, 0, 'R');
        $this->SetTextColor(63, 63, 63);
    }

    public function Footer(): void
    {
        $this->SetY(-13);
        $this->SetFont('helvetica', '', 7.5);
        $this->SetTextColor(110, 110, 110);
        $this->Cell(140, 5, $this->pie, 0, 0, 'L');
        $this->Cell(0, 5, 'Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, 0, 'R');
    }

    // PDF/A exige que todo campo de formulario tenga un "diccionario de apariencia", y TCPDF no lo
    // pone en el campo de firma. Se agrega un formulario vacío (deja ver el recuadro dibujado en la
    // página) y se enlaza al campo mientras se escribe el archivo, antes de calcular la firma.
    protected function _putresources()
    {
        if ($this->sign) {
            $this->_newobj();
            $this->objetoApariencia = $this->n;
            parent::_out("<< /Type /XObject /Subtype /Form /BBox [0 0 1 1] /Resources << >> /Length 0 >>\nstream\n\nendstream\nendobj");
        }
        parent::_putresources();
    }

    protected function _out($s)
    {
        if ($this->objetoApariencia && is_string($s) && str_contains($s, '/Subtype /Widget') && str_contains($s, '/FT /Sig')) {
            $s = str_replace('/FT /Sig', "/AP << /N {$this->objetoApariencia} 0 R >> /FT /Sig", $s);
        }
        parent::_out($s);
    }
}
