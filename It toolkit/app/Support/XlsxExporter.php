<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class XlsxExporter
{
    /**
     * Generate a clean, styled .xlsx Excel workbook offline using PHP ZipArchive.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    public static function download(
        string $filename,
        string $sheetTitle,
        string $bannerTitle,
        array $headers,
        iterable $rows,
    ): StreamedResponse {
        $safeSheetTitle = preg_replace('/[\\\\\/\?\*\[\]:]/', '', $sheetTitle) ?: 'Laporan';
        $safeSheetTitle = mb_substr($safeSheetTitle, 0, 31);

        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tmpPath === false) {
            abort(500, 'Tidak dapat membuat file sementara Excel.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            abort(500, 'Tidak dapat membuat arsip Excel (.xlsx).');
        }

        $colCount = max(1, count($headers));
        $lastCol = self::colLetter($colCount - 1);

        // Materialize rows once so we can compute accurate column widths
        $allRows = [];
        $maxLens = array_map(fn (string $h): int => mb_strlen($h), $headers);

        foreach ($rows as $row) {
            $allRows[] = $row;
            for ($cIdx = 0; $cIdx < $colCount; $cIdx++) {
                $cell = $row[$cIdx] ?? '';
                if (is_int($cell) || is_float($cell)) {
                    $len = strlen(number_format((float) $cell, 0, ',', '.')) + 2;
                } else {
                    $len = mb_strlen((string) $cell);
                }
                if ($len > ($maxLens[$cIdx] ?? 0)) {
                    $maxLens[$cIdx] = $len;
                }
            }
        }

        $sheetRowsXml = '';
        // Row 1: Banner title (merged across table width)
        $sheetRowsXml .= '<row r="1" ht="28" customHeight="1">'
            .'<c r="A1" t="inlineStr" s="1"><is><t>'.self::xml($bannerTitle).'</t></is></c>'
            .'</row>';

        // Row 2: Blank spacer
        $sheetRowsXml .= '<row r="2" ht="8" customHeight="1"/>';

        // Row 3: Table headers (dark slate #1E293B, bold white text, centered)
        $sheetRowsXml .= '<row r="3" ht="26" customHeight="1">';
        foreach ($headers as $cIdx => $header) {
            $ref = self::colLetter($cIdx).'3';
            $sheetRowsXml .= '<c r="'.$ref.'" t="inlineStr" s="2"><is><t>'.self::xml((string) $header).'</t></is></c>';
        }
        $sheetRowsXml .= '</row>';

        // Data rows starting at row 4
        $rNum = 4;
        $totalRows = count($allRows);
        foreach ($allRows as $idx => $row) {
            $isZebra = ($idx % 2) === 1;
            $sheetRowsXml .= '<row r="'.$rNum.'">';
            for ($cIdx = 0; $cIdx < $colCount; $cIdx++) {
                $ref = self::colLetter($cIdx).$rNum;
                $raw = $row[$cIdx] ?? '';
                if (is_int($raw) || is_float($raw)) {
                    // Col 0 (NO) centered integer; other numbers formatted with thousand separator #,##0
                    $styleId = $cIdx === 0
                        ? ($isZebra ? '8' : '6')
                        : ($isZebra ? '7' : '4');
                    $sheetRowsXml .= '<c r="'.$ref.'" s="'.$styleId.'"><v>'.(string) $raw.'</v></c>';
                } else {
                    $styleId = $isZebra ? '5' : '3';
                    $sheetRowsXml .= '<c r="'.$ref.'" t="inlineStr" s="'.$styleId.'"><is><t>'.self::xml((string) $raw).'</t></is></c>';
                }
            }
            $sheetRowsXml .= '</row>';
            $rNum++;
        }

        $colsXml = '<cols>';
        for ($cIdx = 0; $cIdx < $colCount; $cIdx++) {
            $headerUpper = strtoupper((string) ($headers[$cIdx] ?? ''));
            $computed = ($maxLens[$cIdx] ?? 10) + 4;
            if ($headerUpper === 'NO') {
                $width = 6;
            } elseif (str_contains($headerUpper, 'PERMINTAAN') || str_contains($headerUpper, 'KETERANGAN') || str_contains($headerUpper, 'KENDALA') || str_contains($headerUpper, 'SOLUSI')) {
                $width = min(44, max(22, $computed));
            } else {
                $width = min(30, max(12, $computed));
            }
            $idx1 = $cIdx + 1;
            $colsXml .= '<col min="'.$idx1.'" max="'.$idx1.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $mergeXml = $colCount > 1
            ? '<mergeCells count="1"><mergeCell ref="A1:'.$lastCol.'1"/></mergeCells>'
            : '';

        $worksheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .$colsXml
            .'<sheetData>'.$sheetRowsXml.'</sheetData>'
            .$mergeXml
            .'</worksheet>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="4">'
            .'<font><sz val="10"/><name val="Calibri"/><color rgb="FF111827"/></font>'
            .'<font><b/><sz val="13"/><name val="Calibri"/><color rgb="FF111827"/></font>'
            .'<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>'
            .'<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF111827"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFD1D5DB"/></left>'
            .'<right style="thin"><color rgb="FFD1D5DB"/></right>'
            .'<top style="thin"><color rgb="FFD1D5DB"/></top>'
            .'<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="9">'
            // 0: default
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: banner title
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            // 2: header (dark slate + white bold)
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 3: text normal
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            // 4: number #,##0 right-aligned
            .'<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            // 5: text zebra
            .'<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            // 6: integer centered
            .'<xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'
            // 7: number #,##0 zebra right-aligned
            .'<xf numFmtId="3" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            // 8: integer zebra centered
            .'<xf numFmtId="1" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::xml($safeSheetTitle).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheetXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->close();

        return response()->streamDownload(function () use ($tmpPath): void {
            readfile($tmpPath);
            @unlink($tmpPath);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        $n = $index;
        while ($n >= 0) {
            $letter = chr(65 + ($n % 26)).$letter;
            $n = intdiv($n, 26) - 1;
        }

        return $letter;
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
