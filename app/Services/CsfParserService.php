<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

class CsfParserService
{
    public function parse(string $filePath): array
    {
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        $rawText = $pdf->getText();

        // Normalizar saltos de línea, tabulaciones y espacios múltiples
        $text = trim(preg_replace('/\s+/u', ' ', $rawText));

        $rfc = $this->match('/\bRFC\s*:?\s*([A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3})\b/iu', $text);
        $idCif = $this->match('/\bidCIF\s*:?\s*(\d{8,15})\b/iu', $text);

        // Persona Moral: Denominación / Razón Social y Régimen Capital
        $legalName = $this->match(
            '/Denominaci[oó]n\s*\/\s*Raz[oó]n\s+Social\s*:?\s*(.+?)\s*(?=R[eé]gimen\s+Capital|Nombre\s+Comercial|Fecha\s+inicio)/iu',
            $text
        );

        $capitalRegime = $this->match(
            '/R[eé]gimen\s+Capital\s*:?\s*(.+?)\s*(?=Nombre\s+Comercial|Fecha\s+inicio|Estatus\s+en\s+el\s+padr[oó]n)/iu',
            $text
        );

        // Persona Física (si no encontró Denominación/Razón Social)
        if (!$legalName) {
            $nombre = $this->match('/Nombre\s*\(s\)\s*:?\s*(.+?)\s*(?=Primer\s+Apellido)/iu', $text);
            $ap1 = $this->match('/Primer\s+Apellido\s*:?\s*(.+?)\s*(?=Segundo\s+Apellido)/iu', $text);
            $ap2 = $this->match('/Segundo\s+Apellido\s*:?\s*(.+?)\s*(?=Fecha\s+inicio|Estatus\s+en\s+el\s+padr[oó]n)/iu', $text);
            $fullName = trim(implode(' ', array_filter([$nombre, $ap1, $ap2])));
            $legalName = $fullName !== '' ? $fullName : null;
        }

        // Código Postal
        $postalCode = $this->match('/C[oó]digo\s+Postal\s*:?\s*(\d{5})\b/iu', $text);

        // Régimen Fiscal (primera fila de la tabla Regímenes)
        $taxRegime = $this->match(
            '/Reg[ií]menes\s*:?\s*R[eé]gimen\s+Fecha\s+Inicio\s+Fecha\s+Fin\s+(.+?)\s+\d{2}\/\d{2}\/\d{4}/iu',
            $text
        );

        // Domicilio Fiscal (armado con los campos oficiales del SAT)
        $tipoVialidad = $this->match('/Tipo\s+de\s+Vialidad\s*:?\s*(.+?)\s*(?=Nombre\s+de\s+Vialidad)/iu', $text);
        $vialidad = $this->match('/Nombre\s+de\s+Vialidad\s*:?\s*(.+?)\s*(?=N[uú]mero\s+Exterior)/iu', $text);
        $numExt = $this->match('/N[uú]mero\s+Exterior\s*:?\s*(.+?)\s*(?=N[uú]mero\s+Interior|Nombre\s+de\s+la\s+Colonia)/iu', $text);
        $numInt = $this->match('/N[uú]mero\s+Interior\s*:?\s*(.+?)\s*(?=Nombre\s+de\s+la\s+Colonia)/iu', $text);
        $colonia = $this->match('/Nombre\s+de\s+la\s+Colonia\s*:?\s*(.+?)\s*(?=Nombre\s+de\s+la\s+Localidad|Nombre\s+del\s+Municipio)/iu', $text);
        $municipio = $this->match('/Nombre\s+del\s+Municipio\s+o\s+Demarcaci[oó]n\s+Territorial\s*:?\s*(.+?)\s*(?=Nombre\s+de\s+la\s+Entidad\s+Federativa)/iu', $text);
        $entidad = $this->match('/Nombre\s+de\s+la\s+Entidad\s+Federativa\s*:?\s*(.+?)\s*(?=Entre\s+Calle|Actividades\s+Econ[oó]micas|Reg[ií]menes)/iu', $text);

        $calle = trim(implode(' ', array_filter([$tipoVialidad, $vialidad])));
        if ($numExt) {
            $calle .= ' #' . $numExt;
        }
        if ($numInt && strtoupper($numInt) !== 'SIN NUMERO') {
            $calle .= ' Int. ' . $numInt;
        }

        $addressParts = array_filter([
            $calle !== '' ? $calle : null,
            $colonia ? 'Col. ' . $colonia : null,
            $municipio,
            $entidad,
            $postalCode ? 'C.P. ' . $postalCode : null,
        ]);

        return [
            'rfc' => $rfc ? strtoupper($rfc) : null,
            'id_cif' => $idCif,
            'legal_name' => $legalName,
            'capital_regime' => $capitalRegime,
            'tax_regime' => $taxRegime,
            'postal_code' => $postalCode,
            'fiscal_address' => !empty($addressParts) ? implode(', ', $addressParts) : null,
        ];
    }

    private function match(string $pattern, string $text): ?string
    {
        if (preg_match($pattern, $text, $matches) && isset($matches[1])) {
            $value = trim($matches[1]);
            return $value !== '' ? $value : null;
        }

        return null;
    }
}