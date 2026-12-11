<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterCsvHelper
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    public static function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, array_map(static function ($value): string {
                    $str = (string) ($value ?? '');
                    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                        return "'".$str;
                    }

                    return $str;
                }, $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public static function parseUploadedFile(string $path, string $extension): array
    {
        return match (strtolower($extension)) {
            'xlsx' => self::parseXlsx($path),
            'docx' => self::parseDocx($path),
            default => self::parseCsv($path),
        };
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    private static function parseXlsx(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            return ['headers' => [], 'rows' => []];
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return ['headers' => [], 'rows' => []];
        }

        $shared = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if (is_string($ssXml) && $ssXml !== '') {
            $dom = new \DOMDocument();
            if (@$dom->loadXML($ssXml)) {
                foreach ($dom->getElementsByTagName('si') as $si) {
                    $tText = '';
                    foreach ($si->getElementsByTagName('t') as $t) {
                        $tText .= $t->textContent;
                    }
                    $shared[] = trim($tText);
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if (! is_string($sheetXml) || $sheetXml === '') {
            return ['headers' => [], 'rows' => []];
        }

        $dom = new \DOMDocument();
        if (! @$dom->loadXML($sheetXml)) {
            return ['headers' => [], 'rows' => []];
        }

        $rows = [];
        $maxCols = 0;
        foreach ($dom->getElementsByTagName('row') as $rowNode) {
            $cells = [];
            foreach ($rowNode->getElementsByTagName('c') as $c) {
                $colIdx = count($cells);
                if (preg_match('/^([A-Za-z]+)/', (string) $c->getAttribute('r'), $m)) {
                    $letters = strtoupper($m[1]);
                    $num = 0;
                    for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
                        $num = $num * 26 + (ord($letters[$i]) - ord('A') + 1);
                    }
                    $colIdx = $num - 1;
                }
                $type = (string) $c->getAttribute('t');
                $val = '';
                if ($type === 'inlineStr') {
                    foreach ($c->getElementsByTagName('t') as $t) {
                        $val .= $t->textContent;
                    }
                } else {
                    $vNode = $c->getElementsByTagName('v')->item(0);
                    if ($vNode) {
                        $raw = $vNode->textContent;
                        $val = $type === 's' ? ($shared[(int) $raw] ?? '') : $raw;
                    }
                }
                $cells[$colIdx] = trim($val);
                $maxCols = max($maxCols, $colIdx + 1);
            }
            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        $normalized = [];
        foreach ($rows as $rc) {
            $line = [];
            for ($i = 0; $i < $maxCols; $i++) {
                $line[] = $rc[$i] ?? '';
            }
            if (implode('', $line) !== '') {
                $normalized[] = $line;
            }
        }

        if (count($normalized) < 2) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_shift($normalized);

        return ['headers' => $headers, 'rows' => $normalized];
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    private static function parseDocx(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            return ['headers' => [], 'rows' => []];
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return ['headers' => [], 'rows' => []];
        }
        $docXml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (! is_string($docXml) || $docXml === '') {
            return ['headers' => [], 'rows' => []];
        }

        $dom = new \DOMDocument();
        if (! @$dom->loadXML($docXml)) {
            return ['headers' => [], 'rows' => []];
        }
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $best = [];
        foreach ($xpath->query('//w:tbl') as $tbl) {
            $tableRows = [];
            foreach ($xpath->query('./w:tr', $tbl) as $tr) {
                $cells = [];
                foreach ($xpath->query('./w:tc', $tr) as $tc) {
                    $cells[] = trim(preg_replace('/\s+/', ' ', $tc->textContent) ?? '');
                }
                if (implode('', $cells) !== '') {
                    $tableRows[] = $cells;
                }
            }
            if (count($tableRows) > count($best) && count($tableRows) >= 2 && count($tableRows[0]) >= 2) {
                $best = $tableRows;
            }
        }

        if (count($best) < 2) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_shift($best);

        return ['headers' => $headers, 'rows' => $best];
    }

    /**
     * @return array{headers: list<string>, rows: list<list<string>>}
     */
    public static function parseCsv(string $path): array
    {
        $raw = file_get_contents($path);
        if ($raw === false) {
            return ['headers' => [], 'rows' => []];
        }

        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
        $firstNonEmpty = '';
        foreach ($lines as $line) {
            if (trim($line) !== '') {
                $firstNonEmpty = $line;
                break;
            }
        }

        $delimiter = ',';
        $counts = [
            ',' => substr_count($firstNonEmpty, ','),
            ';' => substr_count($firstNonEmpty, ';'),
            "\t" => substr_count($firstNonEmpty, "\t"),
        ];
        arsort($counts);
        $top = (string) array_key_first($counts);
        if (($counts[$top] ?? 0) > 0) {
            $delimiter = $top;
        }

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return ['headers' => [], 'rows' => []];
        }
        fwrite($handle, $raw);
        rewind($handle);

        $headers = [];
        $rows = [];
        $first = true;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $cells = array_map(fn ($v): string => trim((string) $v), $row);
            if ($first) {
                $first = false;
                $headers = $cells;
                continue;
            }
            if (implode('', $cells) === '') {
                continue;
            }
            $rows[] = $cells;
        }

        fclose($handle);

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * @param  list<string>  $headers
     * @param  list<string>  $row
     * @param  array<string, list<string>>  $fieldAliases
     * @return array<string, string>
     */
    public static function mapRow(array $headers, array $row, array $fieldAliases): array
    {
        $mapped = [];
        foreach ($headers as $idx => $header) {
            $norm = mb_strtolower(trim($header));
            $val = trim((string) ($row[$idx] ?? ''));
            if ($val === '') {
                continue;
            }
            foreach ($fieldAliases as $target => $aliases) {
                if (in_array($norm, $aliases, true) && ! isset($mapped[$target])) {
                    $mapped[$target] = $val;
                    break;
                }
            }
        }

        return $mapped;
    }
}
