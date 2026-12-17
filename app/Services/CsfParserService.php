<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

class CsfParserService
{
    public function parse(string $filePath): array
    {
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        $text = preg_replace('/\s+/', ' ', $pdf->getText());

        $rfc = $this->match('/RFC:\s*([A-Z&Ñ]{3,4}\d{6}[A-Z0-9]{3})/i', $text);
        $legalName = $this->match('/Denominaci[oó]n\/Raz[oó]n Social:\s*(.+?)\s*(?:R[eé]gimen Capital:|Nombre Comercial:|Fecha inicio)/i', $text);
        $capitalRegime = $this->match('/R[eé]gimen Capital:\s*(.+?)\s*(?:Nombre Comercial:|Fecha inicio)/i', $text);
        $idCif = $this->match('/idCIF:\s*(\d+)/i', $text);
        $postalCode = $this->match('/C[oó]digo Postal:\s*(\d{5})/i', $text);

        // Componentes de dirección
        $vialidadTipo = $this->match('/Tipo de Vialidad:\s*(.+?)\s*Nombre de Vialidad:/i', $text);
        $vialidadNombre = $this->match('/Nombre de Vialidad:\s*(.+?)\s*N[uú]mero Exterior:/i', $text);
        $numExt = $this->match('/N[uú]mero Exterior:\s*(.+?)\s*(?:N[uú]mero Interior:|Nombre de la Colonia:)/i', $text);
        $numInt = $this->match('/N[uú]mero Interior:\s*(.+?)\s*Nombre de la Colonia:/i', $text);
        $colonia = $this->match('/Nombre de la Colonia:\s*(.+?)\s*Nombre de la Localidad:/i', $text);
        $localidad = $this->match('/Nombre de la Localidad:\s*(.+?)\s*Nombre del Municipio/i', $text);
        $municipio = $this->match('/Nombre del Municipio o Demarcaci[oó]n Territorial:\s*(.+?)\s*Nombre de la Entidad/i', $text);
        $estado = $this->match('/Nombre de la Entidad Federativa:\s*(.+?)\s*(?:Entre Calle:|Actividades Econ[oó]micas:)/i', $text);

        $addressParts = array_filter([
            trim("$vialidadTipo $vialidadNombre"),
            $numExt ? "Ext. $numExt" : null,
            $numInt ? "Int. $numInt" : null,
            $colonia ? "Col. $colonia" : null,
            $localidad,
            $municipio,
            $estado,
            $postalCode ? "C.P. $postalCode" : null,
        ]);

        // Régimen Fiscal
        $taxRegime = $this->match('/Reg[ií]menes:\s*R[eé]gimen\s*Fecha Inicio\s*Fecha Fin\s*(.+?)\s*\d{2}\/\d{2}\/\d{4}/i', $text);

        return [
            'rfc' => $rfc ? strtoupper($rfc) : null,
            'legal_name' => $legalName,
            'capital_regime' => $capitalRegime,
            'id_cif' => $idCif,
            'postal_code' => $postalCode,
            'fiscal_address' => implode(', ', $addressParts),
            'tax_regime' => $taxRegime,
        ];
    }

    private function match(string $pattern, string $text): ?string
    {
        return preg_match($pattern, $text, $matches) ? trim($matches[1]) : null;
    }
}