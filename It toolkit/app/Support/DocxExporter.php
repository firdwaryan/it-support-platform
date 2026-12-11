<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class DocxExporter
{
    /**
     * Generate a clean, styled .docx Word document offline using PHP ZipArchive.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    public static function download(
        string $filename,
        string $title,
        array $headers,
        iterable $rows,
    ): StreamedResponse {
        $tmpPath = tempnam(sys_get_temp_dir(), 'docx_');
        if ($tmpPath === false) {
            abort(500, 'Tidak dapat membuat file sementara Word.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            abort(500, 'Tidak dapat membuat dokumen Word (.docx).');
        }

        $colCount = max(1, count($headers));
        // Landscape A4 usable width in twips: 16838 - (2 * 720) = 15398
        $usableWidth = $colCount > 5 ? 15398 : 10466;
        $colWidth = (int) floor($usableWidth / $colCount);

        $tblGrid = '';
        for ($i = 0; $i < $colCount; $i++) {
            $tblGrid .= '<w:gridCol w:w="'.$colWidth.'"/>';
        }

        // Header row
        $rowsXml = '<w:tr><w:trPr><w:tblHeader/><w:cantSplit/></w:trPr>';
        foreach ($headers as $header) {
            $rowsXml .= '<w:tc>'
                .'<w:tcPr><w:tcW w:w="'.$colWidth.'" w:type="dxa"/>'
                .'<w:shd w:val="clear" w:color="auto" w:fill="1E293B"/>'
                .'<w:tcMar><w:top w:w="100" w:type="dxa"/><w:bottom w:w="100" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tcMar>'
                .'</w:tcPr>'
                .'<w:p><w:pPr><w:spacing w:before="0" w:after="0"/></w:pPr>'
                .'<w:r><w:rPr><w:b/><w:color w:val="FFFFFF"/><w:sz w:val="18"/></w:rPr><w:t>'.self::xml((string) $header).'</w:t></w:r>'
                .'</w:p></w:tc>';
        }
        $rowsXml .= '</w:tr>';

        // Data rows
        $rowIdx = 0;
        foreach ($rows as $row) {
            $fill = ($rowIdx % 2) === 1 ? 'F8FAFC' : 'FFFFFF';
            $rowsXml .= '<w:tr><w:trPr><w:cantSplit/></w:trPr>';
            for ($cIdx = 0; $cIdx < $colCount; $cIdx++) {
                $raw = $row[$cIdx] ?? '';
                if (is_float($raw) || (is_int($raw) && $cIdx > 0 && abs($raw) >= 1000)) {
                    $text = number_format((float) $raw, 0, ',', '.');
                } else {
                    $text = (string) $raw;
                }
                $rowsXml .= '<w:tc>'
                    .'<w:tcPr><w:tcW w:w="'.$colWidth.'" w:type="dxa"/>'
                    .'<w:shd w:val="clear" w:color="auto" w:fill="'.$fill.'"/>'
                    .'<w:tcMar><w:top w:w="80" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tcMar>'
                    .'</w:tcPr>'
                    .'<w:p><w:pPr><w:spacing w:before="0" w:after="0"/></w:pPr>'
                    .'<w:r><w:rPr><w:sz w:val="18"/><w:color w:val="111827"/></w:rPr><w:t xml:space="preserve">'.self::xml($text).'</w:t></w:r>'
                    .'</w:p></w:tc>';
            }
            $rowsXml .= '</w:tr>';
            $rowIdx++;
        }

        $pgSz = $colCount > 5
            ? '<w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/>'
            : '<w:pgSz w:w="11906" w:h="16838"/>';

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'
            .'<w:p><w:pPr><w:spacing w:before="0" w:after="80"/></w:pPr>'
            .'<w:r><w:rPr><w:b/><w:sz w:val="28"/><w:color w:val="111827"/></w:rPr><w:t>'.self::xml($title).'</w:t></w:r>'
            .'</w:p>'
            .'<w:p><w:pPr><w:spacing w:before="0" w:after="160"/></w:pPr>'
            .'<w:r><w:rPr><w:sz w:val="18"/><w:color w:val="6B7280"/></w:rPr><w:t>Diekspor pada '.now()->format('d/m/Y H:i').'</w:t></w:r>'
            .'</w:p>'
            .'<w:tbl>'
            .'<w:tblPr>'
            .'<w:tblW w:w="'.$usableWidth.'" w:type="dxa"/>'
            .'<w:tblBorders>'
            .'<w:top w:val="single" w:sz="4" w:space="0" w:color="D1D5DB"/>'
            .'<w:left w:val="single" w:sz="4" w:space="0" w:color="D1D5DB"/>'
            .'<w:bottom w:val="single" w:sz="4" w:space="0" w:color="D1D5DB"/>'
            .'<w:right w:val="single" w:sz="4" w:space="0" w:color="D1D5DB"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="E5E7EB"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="E5E7EB"/>'
            .'</w:tblBorders>'
            .'</w:tblPr>'
            .'<w:tblGrid>'.$tblGrid.'</w:tblGrid>'
            .$rowsXml
            .'</w:tbl>'
            .'<w:sectPr>'.$pgSz.'<w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720"/></w:sectPr>'
            .'</w:body>'
            .'</w:document>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        return response()->streamDownload(function () use ($tmpPath): void {
            readfile($tmpPath);
            @unlink($tmpPath);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
