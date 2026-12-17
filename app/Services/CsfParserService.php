<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

class CsfParserService
{
    public static function satTaxRegimes(): array
    {
        return [
            '601' => '601 - General de Ley Personas Morales',
            '603' => '603 - Personas Morales con Fines no Lucrativos',
            '605' => '605 - Sueldos y Salarios e Ingresos Asimilados a Salarios',
            '606' => '606 - Arrendamiento',
            '607' => '607 - Régimen de Enajenación o Adquisición de Bienes',
            '608' => '608 - Demás ingresos',
            '610' => '610 - Residentes en el Extranjero sin Establecimiento Permanente en México',
            '611' => '611 - Ingresos por Dividendos (socios y accionistas)',
            '612' => '612 - Personas Físicas con Actividades Empresariales y Profesionales',
            '614' => '614 - Ingresos por intereses',
            '615' => '615 - Régimen de los ingresos por obtención de premios',
            '616' => '616 - Sin obligaciones fiscales',
            '620' => '620 - Sociedades Cooperativas de Producción que optan por diferir sus ingresos',
            '621' => '621 - Incorporación Fiscal',
            '622' => '622 - Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras',
            '623' => '623 - Opcional para Grupos de Sociedades',
            '624' => '624 - Coordinados',
            '625' => '625 - Actividades Empresariales con ingresos a través de Plataformas Tecnológicas',
            '626' => '626 - Régimen Simplificado de Confianza',
        ];
    }

    public function parse(string $filePath): array
    {
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        $rawText = $pdf->getText();

        $text = trim(preg_replace('/\s+/u', ' ', $rawText));

        $rfc = $this->match('/\bRFC\s*:?\s*([A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3})\b/iu', $text);
        $idCif = $this->match('/\bidCIF\s*:?\s*(\d{8,15})\b/iu', $text);

        // Estatus en el padrón (ACTIVO, SUSPENDIDO, CANCELADO, etc.)
        $padronStatus = $this->match(
            '/Estatus\s*en\s*el\s*padr[oó]n\s*:?\s*([A-ZÁÉÍÓÚÑ\s]+?)\s*(?=Fecha\s*de\s*[uú]ltimo|Datos\s*del\s*domicilio)/iu',
            $text
        );
        $padronStatus = $padronStatus ? strtoupper(trim($padronStatus)) : null;

        // Persona Moral
        $legalName = $this->match(
            '/Denominaci[oó]n\s*\/\s*Raz[oó]n\s*Social\s*:?\s*(.+?)\s*(?=R[eé]gimen\s*Capital|Nombre\s*Comercial|Fecha\s*inicio)/iu',
            $text
        );

        // Persona Física
        if (!$legalName) {
            $nombre = $this->match('/Nombre\s*\(s\)\s*:?\s*(.+?)\s*(?=Primer\s*Apellido)/iu', $text);
            $ap1 = $this->match('/Primer\s*Apellido\s*:?\s*(.+?)\s*(?=Segundo\s*Apellido)/iu', $text);
            $ap2 = $this->match('/Segundo\s*Apellido\s*:?\s*(.+?)\s*(?=Fecha\s*inicio|Estatus\s*en\s*el\s*padr[oó]n)/iu', $text);
            $fullName = trim(implode(' ', array_filter([$nombre, $ap1, $ap2])));
            $legalName = $fullName !== '' ? $fullName : null;
        }

        // Código Postal
        $postalCode = $this->match('/C[oó]digo\s*Postal\s*:?\s*(\d{5})\b/iu', $text);

        // Extraer TODOS los regímenes activos de la tabla Regímenes
        $detectedRegimes = $this->extractActiveRegimes($text);

        // Priorizar un régimen facturable sobre 605 (Sueldos y Salarios) y 616 (Sin obligaciones)
        $preferredRegime = null;
        foreach ($detectedRegimes as $code) {
            if (!in_array($code, ['605', '616'], true)) {
                $preferredRegime = $code;
                break;
            }
        }
        $taxRegimeCode = $preferredRegime ?? ($detectedRegimes[0] ?? null);

        // Domicilio Fiscal
        $tipoVialidad = $this->match('/Tipo\s*de\s*Vialidad\s*:?\s*(.+?)\s*(?=Nombre\s*de\s*Vialidad)/iu', $text);
        $vialidad = $this->match('/Nombre\s*de\s*Vialidad\s*:?\s*(.+?)\s*(?=N[uú]mero\s*Exterior)/iu', $text);
        $numExt = $this->match('/N[uú]mero\s*Exterior\s*:?\s*(.+?)\s*(?=N[uú]mero\s*Interior|Nombre\s*de\s*la\s*Colonia)/iu', $text);
        $numInt = $this->match('/N[uú]mero\s*Interior\s*:?\s*(.+?)\s*(?=Nombre\s*de\s*la\s*Colonia)/iu', $text);
        $colonia = $this->match('/Nombre\s*de\s*la\s*Colonia\s*:?\s*(.+?)\s*(?=Nombre\s*de\s*la\s*Localidad|Nombre\s*del\s*Municipio)/iu', $text);
        $municipio = $this->match('/Nombre\s*del\s*Municipio\s*o\s*Demarcaci[oó]n\s*Territorial\s*:?\s*(.+?)\s*(?=Nombre\s*de\s*la\s*Entidad\s*Federativa)/iu', $text);
        $entidad = $this->match('/Nombre\s*de\s*la\s*Entidad\s*Federativa\s*:?\s*(.+?)\s*(?=Entre\s*Calle|Actividades\s*Econ[oó]micas|Reg[ií]menes)/iu', $text);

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
            'padron_status' => $padronStatus,
            'is_padron_active' => $padronStatus === 'ACTIVO',
            'legal_name' => $legalName,
            'tax_regime' => $taxRegimeCode,
            'detected_regimes' => $detectedRegimes,
            'postal_code' => $postalCode,
            'fiscal_address' => !empty($addressParts) ? implode(', ', $addressParts) : null,
        ];
    }

    private function extractActiveRegimes(string $text): array
    {
        $block = $this->match(
            '/Reg[ií]menes\s*:?\s*R[eé]gimen\s*Fecha\s*Inicio\s*Fecha\s*Fin\s*(.+?)(?=Obligaciones\s*:|Sus\s*datos\s*personales|$)/iu',
            $text
        );

        if (!$block) {
            return [];
        }

        $codes = [];
        if (preg_match_all('/([^\d]+?)\s+(\d{2}\/\d{2}\/\d{4})(?:\s+(\d{2}\/\d{2}\/\d{4}))?/u', $block, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $row) {
                // Si tiene Fecha Fin, el régimen ya no está vigente
                if (!empty($row[3])) {
                    continue;
                }

                $code = $this->mapRegimeToSatCode(trim($row[1]));
                if ($code && !in_array($code, $codes, true)) {
                    $codes[] = $code;
                }
            }
        }

        return $codes;
    }

    private function mapRegimeToSatCode(?string $rawRegime): ?string
    {
        if (!$rawRegime) {
            return null;
        }

        $normalized = $this->normalizeText($rawRegime);

        foreach (self::satTaxRegimes() as $code => $label) {
            $labelText = preg_replace('/^\d{3}\s*-\s*/', '', $label);
            $normalizedLabel = $this->normalizeText($labelText);

            if (str_contains($normalized, $normalizedLabel) || str_contains($normalizedLabel, $normalized)) {
                return (string) $code;
            }
        }

        return null;
    }

    private function normalizeText(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $value);
        return preg_replace('/[^a-z0-9]/', '', $value);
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