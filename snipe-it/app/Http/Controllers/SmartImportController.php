<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Category;
use App\Models\CustomField;
use App\Models\Department;
use App\Models\Location;
use App\Models\Statuslabel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SmartImportController extends Controller
{
    private const SESSION_KEY = 'smart_import_payload';

    public function index(): View
    {
        $this->authorize('create', Asset::class);

        return view('tools.smart-import', [
            'step' => 'upload',
        ]);
    }

    public function template(): StreamedResponse
    {
        $this->authorize('index', Asset::class);

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Nama Pemegang',
                'Asset Tag',
                'Hostname',
                'Model',
                'Kategori',
                'Status',
                'Departemen',
                'Lokasi',
                'IP Address',
                'MAC Address',
                'AnyDesk ID',
                'Ekstensi IP Phone',
                'Type Storage',
                'Size Storage',
                'Size RAM',
                'CPU',
                'Status Antivirus',
            ]);
            fputcsv($handle, [
                'Dewi HRGA',
                'IT-MPC-001',
                'BMP-RESEPSIONIS',
                'Mini PC N3050',
                'Mini PC',
                'Sedang Dipakai',
                'HRGA',
                'Lantai 1',
                '192.168.1.109',
                'AA:BB:CC:11:22:33',
                '987654321',
                '104',
                'SSD',
                '256 GB',
                '8 GB',
                'Intel Core i3',
                'Active',
            ]);
            fclose($handle);
        }, 'template-impor-aset-itam.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function analyze(Request $request): View|RedirectResponse
    {
        $this->authorize('create', Asset::class);

        $request->validate([
            'csv_file' => 'required_without:pasted_text|nullable|file|extensions:csv,txt,xlsx,docx|max:10240',
            'pasted_text' => 'required_without:csv_file|nullable|string|max:500000',
        ]);

        $pastedText = is_string($request->input('pasted_text')) ? trim($request->input('pasted_text')) : '';

        if ($pastedText !== '') {
            $parsed = $this->parseRawTextTable($pastedText);
            $sourceLabel = 'Tempel Tabel (Copy-Paste)';
        } else {
            $file = $request->file('csv_file');
            $ext = strtolower((string) $file->getClientOriginalExtension());
            $sourceLabel = $file->getClientOriginalName();

            $parsed = match ($ext) {
                'xlsx' => $this->parseXlsxFile($file->getRealPath()),
                'docx' => $this->parseDocxFile($file->getRealPath()),
                default => $this->parseRawTextTable((string) file_get_contents($file->getRealPath())),
            };
        }

        if (empty($parsed['headers']) || empty($parsed['rows'])) {
            return redirect()->route('tools.smart-import.index')
                ->with('error', 'Data tabel tidak terbaca atau kosong. Pastikan baris pertama berisi judul kolom (untuk Word, pastikan data berada di dalam Tabel).');
        }

        $fieldCatalog = $this->buildFieldCatalog();
        $mapping = [];
        $unmatchedHeaders = [];

        foreach ($parsed['headers'] as $idx => $header) {
            $matchedKey = $this->guessFieldKey($header, $fieldCatalog);
            if ($matchedKey !== null) {
                $mapping[$idx] = $matchedKey;
            } else {
                $mapping[$idx] = '__notes__';
                $unmatchedHeaders[] = ['index' => $idx, 'header' => $header];
            }
        }

        $payload = [
            'filename' => $sourceLabel,
            'delimiter' => $parsed['delimiter'],
            'headers' => $parsed['headers'],
            'rows' => $parsed['rows'],
        ];
        session([self::SESSION_KEY => $payload]);

        $mappedKeys = array_values(array_filter($mapping, fn (string $v): bool => ! str_starts_with($v, '__')));
        $missingImportantFields = $this->computeMissingImportantFields($mappedKeys, $fieldCatalog);

        return view('tools.smart-import', [
            'step' => 'mapping',
            'payload' => $payload,
            'fieldCatalog' => $fieldCatalog,
            'mapping' => $mapping,
            'unmatchedHeaders' => $unmatchedHeaders,
            'missingImportantFields' => $missingImportantFields,
            'statuses' => Statuslabel::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->where('category_type', 'asset')->orderBy('name')->get(['id', 'name']),
            'models' => AssetModel::query()->orderBy('name')->get(['id', 'name']),
            'locations' => Location::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $this->authorize('create', Asset::class);

        $payload = session(self::SESSION_KEY);
        if (! is_array($payload) || empty($payload['rows'])) {
            return redirect()->route('tools.smart-import.index')
                ->with('error', 'Sesi impor sudah habis. Silakan unggah ulang file CSV.');
        }

        $fieldCatalog = $this->buildFieldCatalog();
        $mapping = (array) $request->input('mapping', []);
        $defaults = [
            'default_status_id' => $request->integer('default_status_id') ?: null,
            'default_category_id' => $request->integer('default_category_id') ?: null,
            'default_model_id' => $request->integer('default_model_id') ?: null,
            'default_location_id' => $request->integer('default_location_id') ?: null,
            'missing_asset_mode' => $request->input('missing_asset_mode', 'create'),
            'multi_asset_mode' => $request->input('multi_asset_mode', 'ask'),
        ];

        $evaluation = $this->evaluateRows($payload['headers'], $payload['rows'], $mapping, $defaults, $fieldCatalog);

        $payload['mapping'] = $mapping;
        $payload['defaults'] = $defaults;
        session([self::SESSION_KEY => $payload]);

        $mappedKeys = array_values(array_filter($mapping, fn ($v): bool => is_string($v) && ! str_starts_with($v, '__')));
        $missingImportantFields = $this->computeMissingImportantFields($mappedKeys, $fieldCatalog);

        return view('tools.smart-import', [
            'step' => 'preview',
            'payload' => $payload,
            'fieldCatalog' => $fieldCatalog,
            'mapping' => $mapping,
            'defaults' => $defaults,
            'missingImportantFields' => $missingImportantFields,
            'evaluation' => $evaluation,
            'defaultLabels' => [
                'status' => $defaults['default_status_id'] ? Statuslabel::where('id', $defaults['default_status_id'])->value('name') : null,
                'category' => $defaults['default_category_id'] ? Category::where('id', $defaults['default_category_id'])->value('name') : null,
                'model' => $defaults['default_model_id'] ? AssetModel::where('id', $defaults['default_model_id'])->value('name') : null,
                'location' => $defaults['default_location_id'] ? Location::where('id', $defaults['default_location_id'])->value('name') : null,
            ],
        ]);
    }

    public function commit(Request $request): RedirectResponse
    {
        $this->authorize('create', Asset::class);

        $payload = session(self::SESSION_KEY);
        if (! is_array($payload) || empty($payload['rows']) || empty($payload['mapping'])) {
            return redirect()->route('tools.smart-import.index')
                ->with('error', 'Sesi impor tidak ditemukan. Silakan unggah ulang file CSV.');
        }

        $selectedRows = array_flip(array_map('intval', (array) $request->input('include_rows', [])));
        $targetAssets = (array) $request->input('target_asset', []);
        $mapping = (array) $payload['mapping'];
        $defaults = (array) ($payload['defaults'] ?? []);
        $headers = (array) $payload['headers'];

        $createdCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $createdFieldsCount = 0;

        DB::transaction(function () use (
            $payload,
            $headers,
            $mapping,
            $defaults,
            $selectedRows,
            $targetAssets,
            &$createdCount,
            &$updatedCount,
            &$skippedCount,
            &$createdFieldsCount
        ): void {
            // 1. Create any requested new custom fields first
            foreach ($mapping as $colIdx => $targetKey) {
                if ($targetKey === '__create_custom__') {
                    $headerName = trim((string) ($headers[$colIdx] ?? 'Kolom Tambahan'));
                    if ($headerName === '') {
                        $mapping[$colIdx] = '__ignore__';
                        continue;
                    }

                    $field = CustomField::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($headerName)])->first();
                    if (! $field) {
                        $field = new CustomField();
                        $field->name = $headerName;
                        $field->element = 'text';
                        $field->format = '';
                        $field->user_id = auth()->id();
                        $field->save();
                        $createdFieldsCount++;
                    }

                    $dbCol = $field->db_column_name();
                    if ($dbCol && ! Schema::hasColumn('assets', $dbCol)) {
                        Schema::table('assets', function ($table) use ($dbCol): void {
                            $table->text($dbCol)->nullable();
                        });
                    }

                    $mapping[$colIdx] = $dbCol ?: '__notes__';
                }
            }

            $fieldCatalog = $this->buildFieldCatalog();
            $evaluation = $this->evaluateRows($headers, $payload['rows'], $mapping, $defaults, $fieldCatalog);

            foreach ($evaluation['rows'] as $rowEval) {
                $rowIndex = $rowEval['index'];
                if (! isset($selectedRows[$rowIndex])) {
                    $skippedCount++;
                    continue;
                }

                $action = $rowEval['action'];
                $targetAssetId = $rowEval['matched_asset_id'];

                if ($action === 'ambiguous') {
                    $chosen = isset($targetAssets[$rowIndex]) ? (int) $targetAssets[$rowIndex] : 0;
                    if ($chosen <= 0) {
                        $skippedCount++;
                        continue;
                    }
                    $action = 'update';
                    $targetAssetId = $chosen;
                }

                if ($action === 'skip') {
                    $skippedCount++;
                    continue;
                }

                $extracted = $rowEval['extracted'];

                if ($action === 'update' && $targetAssetId) {
                    $asset = Asset::find($targetAssetId);
                    if (! $asset) {
                        $skippedCount++;
                        continue;
                    }

                    $this->applyExtractedValuesToAsset($asset, $extracted, $defaults, false);
                    $asset->save();
                    $updatedCount++;
                    continue;
                }

                if ($action === 'create') {
                    $asset = new Asset();
                    $asset->created_by = auth()->id();
                    $asset->asset_tag = ! empty($extracted['asset_tag'])
                        ? $extracted['asset_tag']
                        : $this->generateNextAssetTag();
                    $asset->status_id = $this->resolveStatusId($extracted['status_name'] ?? null, $defaults['default_status_id'] ?? null);
                    $asset->model_id = $this->resolveModelId($extracted['model_name'] ?? null, $extracted['category_name'] ?? null, $defaults);

                    $this->applyExtractedValuesToAsset($asset, $extracted, $defaults, true);
                    $asset->save();
                    $createdCount++;
                }
            }
        });

        session()->forget(self::SESSION_KEY);

        $msg = "Impor selesai: {$updatedCount} aset diperbarui sebagian, {$createdCount} aset baru ditambahkan, {$skippedCount} baris dilewati.";
        if ($createdFieldsCount > 0) {
            $msg .= " ({$createdFieldsCount} Custom Field baru dibuat otomatis).";
        }

        return redirect()->route('tools.smart-import.index')->with('success', $msg);
    }

    /**
     * @return array{delimiter: string, headers: list<string>, rows: list<list<string>>}
     */
    private function parseRawTextTable(string $raw): array
    {
        if ($raw === '') {
            return ['delimiter' => ',', 'headers' => [], 'rows' => []];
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
            "\t" => substr_count($firstNonEmpty, "\t"),
            ';' => substr_count($firstNonEmpty, ';'),
            ',' => substr_count($firstNonEmpty, ','),
            '|' => substr_count($firstNonEmpty, '|'),
        ];
        arsort($counts);
        $topDelim = (string) array_key_first($counts);
        if (($counts[$topDelim] ?? 0) > 0) {
            $delimiter = $topDelim;
        } elseif (preg_match('/\s{2,}/', $firstNonEmpty)) {
            $delimiter = 'spaces';
        }

        $headers = [];
        $rows = [];
        $isFirst = true;

        if ($delimiter === 'spaces') {
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $cells = array_map('trim', preg_split('/\s{2,}/', $line) ?: []);
                if ($isFirst) {
                    $isFirst = false;
                    $headers = $cells;
                    continue;
                }
                $rows[] = $cells;
            }

            return ['delimiter' => 'Spasi Ganda', 'headers' => $headers, 'rows' => $rows];
        }

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return ['delimiter' => $delimiter, 'headers' => [], 'rows' => []];
        }
        fwrite($handle, $raw);
        rewind($handle);

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($isFirst) {
                $isFirst = false;
                $headers = array_map(fn ($v): string => trim((string) $v), $row);
                continue;
            }

            $trimmed = array_map(fn ($v): string => trim((string) $v), $row);
            $hasAny = false;
            foreach ($trimmed as $cell) {
                if ($cell !== '') {
                    $hasAny = true;
                    break;
                }
            }
            if (! $hasAny) {
                continue;
            }

            $rows[] = $trimmed;
        }
        fclose($handle);

        return [
            'delimiter' => $delimiter,
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    /**
     * Parse native Excel .xlsx (first worksheet) using PHP ZipArchive + DOMDocument (100% offline).
     *
     * @return array{delimiter: string, headers: list<string>, rows: list<list<string>>}
     */
    private function parseXlsxFile(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            return ['delimiter' => 'XLSX', 'headers' => [], 'rows' => []];
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return ['delimiter' => 'XLSX', 'headers' => [], 'rows' => []];
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if (is_string($ssXml) && $ssXml !== '') {
            $dom = new \DOMDocument();
            if (@$dom->loadXML($ssXml)) {
                foreach ($dom->getElementsByTagName('si') as $si) {
                    $text = '';
                    foreach ($si->getElementsByTagName('t') as $t) {
                        $text .= $t->textContent;
                    }
                    $sharedStrings[] = trim($text);
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if (! is_string($sheetXml) || $sheetXml === '') {
            return ['delimiter' => 'XLSX', 'headers' => [], 'rows' => []];
        }

        $dom = new \DOMDocument();
        if (! @$dom->loadXML($sheetXml)) {
            return ['delimiter' => 'XLSX', 'headers' => [], 'rows' => []];
        }

        $rawRows = [];
        $maxCols = 0;

        foreach ($dom->getElementsByTagName('row') as $rowNode) {
            $rowCells = [];
            foreach ($rowNode->getElementsByTagName('c') as $cellNode) {
                $ref = (string) $cellNode->getAttribute('r');
                $colIdx = $this->xlsxRefToColIndex($ref);
                if ($colIdx < 0) {
                    $colIdx = count($rowCells);
                }

                $type = (string) $cellNode->getAttribute('t');
                $val = '';
                if ($type === 'inlineStr') {
                    foreach ($cellNode->getElementsByTagName('t') as $t) {
                        $val .= $t->textContent;
                    }
                } else {
                    $vNode = $cellNode->getElementsByTagName('v')->item(0);
                    if ($vNode) {
                        $rawVal = $vNode->textContent;
                        $val = $type === 's' ? ($sharedStrings[(int) $rawVal] ?? '') : $rawVal;
                    }
                }

                $rowCells[$colIdx] = trim($val);
                if ($colIdx + 1 > $maxCols) {
                    $maxCols = $colIdx + 1;
                }
            }

            if ($rowCells !== []) {
                $rawRows[] = $rowCells;
            }
        }

        if ($rawRows === [] || $maxCols === 0) {
            return ['delimiter' => 'XLSX', 'headers' => [], 'rows' => []];
        }

        $normalized = [];
        foreach ($rawRows as $rc) {
            $line = [];
            $hasAny = false;
            for ($i = 0; $i < $maxCols; $i++) {
                $v = $rc[$i] ?? '';
                if ($v !== '') {
                    $hasAny = true;
                }
                $line[] = $v;
            }
            if ($hasAny) {
                $normalized[] = $line;
            }
        }

        if (count($normalized) < 2) {
            return ['delimiter' => 'XLSX', 'headers' => [], 'rows' => []];
        }

        $headers = array_shift($normalized);

        return ['delimiter' => 'Excel (.xlsx)', 'headers' => $headers, 'rows' => $normalized];
    }

    private function xlsxRefToColIndex(string $ref): int
    {
        if (! preg_match('/^([A-Za-z]+)/', $ref, $m)) {
            return -1;
        }
        $letters = strtoupper($m[1]);
        $num = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $num = $num * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $num - 1;
    }

    /**
     * Parse native Word .docx tables using PHP ZipArchive + DOMDocument (100% offline).
     *
     * @return array{delimiter: string, headers: list<string>, rows: list<list<string>>}
     */
    private function parseDocxFile(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            return ['delimiter' => 'DOCX', 'headers' => [], 'rows' => []];
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return ['delimiter' => 'DOCX', 'headers' => [], 'rows' => []];
        }

        $docXml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! is_string($docXml) || $docXml === '') {
            return ['delimiter' => 'DOCX', 'headers' => [], 'rows' => []];
        }

        $dom = new \DOMDocument();
        if (! @$dom->loadXML($docXml)) {
            return ['delimiter' => 'DOCX', 'headers' => [], 'rows' => []];
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $bestRows = [];
        foreach ($xpath->query('//w:tbl') as $tbl) {
            $tableRows = [];
            foreach ($xpath->query('./w:tr', $tbl) as $tr) {
                $cells = [];
                foreach ($xpath->query('./w:tc', $tr) as $tc) {
                    $paras = [];
                    foreach ($xpath->query('.//w:p', $tc) as $p) {
                        $txt = trim(preg_replace('/\s+/', ' ', $p->textContent) ?? '');
                        if ($txt !== '') {
                            $paras[] = $txt;
                        }
                    }
                    $cells[] = implode(' ', $paras);
                }
                if (implode('', $cells) !== '') {
                    $tableRows[] = $cells;
                }
            }

            if (count($tableRows) > count($bestRows) && count($tableRows) >= 2 && count($tableRows[0]) >= 2) {
                $bestRows = $tableRows;
            }
        }

        if (count($bestRows) < 2) {
            return ['delimiter' => 'Word (.docx)', 'headers' => [], 'rows' => []];
        }

        $headers = array_shift($bestRows);

        return ['delimiter' => 'Word (.docx)', 'headers' => $headers, 'rows' => $bestRows];
    }

    /**
     * @return array<string, array{label: string, group: string, aliases: list<string>}>
     */
    private function buildFieldCatalog(): array
    {
        $catalog = [
            'holder_name' => ['label' => 'Nama Pemegang / User', 'group' => 'Identitas', 'aliases' => ['nama', 'nama pemegang', 'pemegang', 'user', 'karyawan', 'pengguna', 'nama karyawan', 'assignee']],
            'asset_tag' => ['label' => 'Asset Tag / Kode Aset', 'group' => 'Identitas', 'aliases' => ['asset tag', 'kode aset', 'tag', 'no aset', 'kode']],
            'asset_name' => ['label' => 'Nama Aset', 'group' => 'Identitas', 'aliases' => ['nama aset', 'asset name', 'perangkat']],
            'serial' => ['label' => 'Serial Number', 'group' => 'Identitas', 'aliases' => ['serial', 'serial number', 'sn', 'no seri']],
            'model_name' => ['label' => 'Model Perangkat', 'group' => 'Katalog', 'aliases' => ['model', 'tipe', 'type device', 'model perangkat']],
            'category_name' => ['label' => 'Kategori', 'group' => 'Katalog', 'aliases' => ['kategori', 'category', 'jenis perangkat', 'jenis']],
            'status_name' => ['label' => 'Label Status', 'group' => 'Status', 'aliases' => ['status', 'status label', 'kondisi']],
            'department_name' => ['label' => 'Departemen / Divisi', 'group' => 'Penempatan', 'aliases' => ['departemen', 'department', 'divisi', 'bagian']],
            'location_name' => ['label' => 'Lokasi', 'group' => 'Penempatan', 'aliases' => ['lokasi', 'location', 'lantai', 'ruangan', 'gedung']],
            'notes' => ['label' => 'Catatan (Notes)', 'group' => 'Lainnya', 'aliases' => ['catatan', 'notes', 'keterangan', 'note']],
        ];

        $customFields = CustomField::query()->orderBy('id')->get();
        foreach ($customFields as $cf) {
            $col = $cf->db_column_name();
            if (! $col || ! Schema::hasColumn('assets', $col)) {
                continue;
            }
            $nameLower = mb_strtolower($cf->name);
            $aliases = [$nameLower, str_replace(['/', '-', '_'], ' ', $nameLower)];
            if (str_contains($nameLower, 'storage') && str_contains($nameLower, 'type')) {
                $aliases = array_merge($aliases, ['jenis hdd', 'jenis storage', 'tipe hdd', 'hdd/ssd', 'storage type', 'jenis penyimpanan']);
            }
            if (str_contains($nameLower, 'storage') && str_contains($nameLower, 'size')) {
                $aliases = array_merge($aliases, ['ukuran storage', 'kapasitas hdd', 'kapasitas ssd', 'size hdd', 'storage size']);
            }
            if (str_contains($nameLower, 'ip address')) {
                $aliases = array_merge($aliases, ['ip', 'alamat ip', 'ip address']);
            }
            if (str_contains($nameLower, 'mac')) {
                $aliases = array_merge($aliases, ['mac', 'mac address']);
            }
            if (str_contains($nameLower, 'anydesk')) {
                $aliases = array_merge($aliases, ['anydesk', 'anydesk id', 'id anydesk']);
            }
            if (str_contains($nameLower, 'ekstensi')) {
                $aliases = array_merge($aliases, ['ext', 'ekstensi', 'extension', 'ip phone']);
            }

            $catalog[$col] = [
                'label' => $cf->name,
                'group' => 'Atribut Khusus ITAM',
                'aliases' => array_values(array_unique($aliases)),
            ];
        }

        return $catalog;
    }

    /**
     * @param  array<string, array{label: string, group: string, aliases: list<string>}>  $catalog
     */
    private function guessFieldKey(string $header, array $catalog): ?string
    {
        $norm = mb_strtolower(trim(preg_replace('/\s+/', ' ', $header) ?? $header));
        if ($norm === '') {
            return null;
        }

        foreach ($catalog as $key => $meta) {
            if ($norm === mb_strtolower($meta['label']) || in_array($norm, $meta['aliases'], true)) {
                return $key;
            }
        }

        foreach ($catalog as $key => $meta) {
            foreach ($meta['aliases'] as $alias) {
                if (strlen($alias) >= 4 && str_contains($norm, $alias)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $mappedKeys
     * @param  array<string, array{label: string, group: string, aliases: list<string>}>  $catalog
     * @return list<array{key: string, label: string, note: string}>
     */
    private function computeMissingImportantFields(array $mappedKeys, array $catalog): array
    {
        $check = [
            'asset_tag' => 'Otomatis dibuat (jika aset baru)',
            'category_name' => 'Pakai kategori default / kosong',
            'model_name' => 'Pakai model default',
            'status_name' => 'Pakai status default',
            'location_name' => 'Pakai lokasi default / kosong',
            'department_name' => 'Kosong / tidak diubah',
        ];

        $missing = [];
        foreach ($check as $key => $note) {
            if (! in_array($key, $mappedKeys, true) && isset($catalog[$key])) {
                $missing[] = [
                    'key' => $key,
                    'label' => $catalog[$key]['label'],
                    'note' => $note,
                ];
            }
        }

        return $missing;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @param  array<int|string, string>  $mapping
     * @param  array<string, mixed>  $defaults
     * @param  array<string, array{label: string, group: string, aliases: list<string>}>  $catalog
     * @return array{summary: array<string, int>, rows: list<array<string, mixed>>}
     */
    private function evaluateRows(array $headers, array $rows, array $mapping, array $defaults, array $catalog): array
    {
        $summary = ['total' => count($rows), 'update' => 0, 'create' => 0, 'ambiguous' => 0, 'skip' => 0];
        $evaluated = [];

        foreach ($rows as $idx => $row) {
            $extracted = [];
            $noteChunks = [];
            $customLabels = [];

            foreach ($headers as $colIdx => $headerName) {
                $target = $mapping[$colIdx] ?? '__ignore__';
                $val = trim((string) ($row[$colIdx] ?? ''));
                if ($val === '' || $target === '__ignore__') {
                    continue;
                }

                if ($target === '__notes__') {
                    $noteChunks[] = "{$headerName}: {$val}";
                } elseif ($target === '__create_custom__') {
                    $customLabels[] = "{$headerName}: {$val}";
                } elseif ($target === 'notes') {
                    $noteChunks[] = $val;
                } else {
                    $extracted[$target] = $val;
                }
            }

            if ($noteChunks !== []) {
                $extracted['notes_append'] = implode(' | ', $noteChunks);
            }
            if ($customLabels !== []) {
                $extracted['custom_preview'] = $customLabels;
            }

            $assetTag = $extracted['asset_tag'] ?? null;
            $serial = $extracted['serial'] ?? null;
            $hostname = $extracted['_snipeit_hostname_3'] ?? ($extracted['asset_name'] ?? null);
            $holderName = $extracted['holder_name'] ?? null;

            $matchedAssets = collect();
            if ($assetTag) {
                $matchedAssets = Asset::query()->where('asset_tag', $assetTag)->get();
            }
            if ($matchedAssets->isEmpty() && $serial) {
                $matchedAssets = Asset::query()->where('serial', $serial)->get();
            }
            if ($matchedAssets->isEmpty() && $hostname) {
                $q = Asset::query()->where('name', $hostname);
                if (Schema::hasColumn('assets', '_snipeit_hostname_3')) {
                    $q->orWhere('_snipeit_hostname_3', $hostname);
                }
                $matchedAssets = $q->get();
            }
            if ($matchedAssets->isEmpty() && $holderName) {
                $userIds = User::query()
                    ->whereRaw("LOWER(TRIM(CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')))) = ?", [mb_strtolower($holderName)])
                    ->orWhereRaw('LOWER(username) = ?', [mb_strtolower($holderName)])
                    ->pluck('id');

                if ($userIds->isNotEmpty()) {
                    $matchedAssets = Asset::query()
                        ->with(['model.category'])
                        ->where('assigned_type', User::class)
                        ->whereIn('assigned_to', $userIds)
                        ->get();
                }

                if ($matchedAssets->count() > 1 && ($defaults['multi_asset_mode'] ?? 'ask') === 'pc_only') {
                    $pcOnly = $matchedAssets->filter(function (Asset $a): bool {
                        $cat = mb_strtolower($a->model?->category?->name ?? '');
                        return str_contains($cat, 'pc') || str_contains($cat, 'laptop') || str_contains($cat, 'komputer');
                    });
                    if ($pcOnly->count() === 1) {
                        $matchedAssets = $pcOnly->values();
                    }
                }
            }

            $action = 'create';
            $reason = 'Belum ada di ITAM — akan dibuat aset baru';
            $matchedAssetId = null;
            $ambiguousCandidates = [];

            if (empty($extracted)) {
                $action = 'skip';
                $reason = 'Baris tidak memiliki kolom yang dipetakan';
            } elseif ($matchedAssets->count() === 1) {
                $a = $matchedAssets->first();
                $action = 'update';
                $matchedAssetId = $a->id;
                $reason = "Cocok dengan aset {$a->asset_tag} — hanya update kolom terisi";
            } elseif ($matchedAssets->count() > 1) {
                $action = 'ambiguous';
                $reason = "Pemegang '{$holderName}' punya {$matchedAssets->count()} aset — pilih target";
                foreach ($matchedAssets as $cand) {
                    $ambiguousCandidates[] = [
                        'id' => $cand->id,
                        'label' => trim(($cand->asset_tag ?: '#'.$cand->id).' · '.($cand->model?->name ?? $cand->name ?? 'Aset')),
                    ];
                }
            } elseif (($defaults['missing_asset_mode'] ?? 'create') === 'skip') {
                $action = 'skip';
                $reason = 'Aset belum ditemukan dan opsi disetel ke Lewati';
            }

            $summary[$action]++;

            $changesPreview = [];
            foreach ($extracted as $k => $v) {
                if ($k === 'notes_append') {
                    $changesPreview[] = 'Catatan: + '.$v;
                } elseif ($k === 'custom_preview') {
                    foreach ($v as $cv) {
                        $changesPreview[] = 'Field Baru: '.$cv;
                    }
                } else {
                    $label = $catalog[$k]['label'] ?? $k;
                    $changesPreview[] = "{$label}: {$v}";
                }
            }

            $evaluated[] = [
                'index' => $idx,
                'line_number' => $idx + 2,
                'display_name' => $holderName ?: ($hostname ?: ($assetTag ?: 'Baris #'.($idx + 2))),
                'action' => $action,
                'reason' => $reason,
                'matched_asset_id' => $matchedAssetId,
                'ambiguous_candidates' => $ambiguousCandidates,
                'changes_preview' => $changesPreview,
                'extracted' => $extracted,
            ];
        }

        return ['summary' => $summary, 'rows' => $evaluated];
    }

    /**
     * @param  array<string, mixed>  $extracted
     * @param  array<string, mixed>  $defaults
     */
    private function applyExtractedValuesToAsset(Asset $asset, array $extracted, array $defaults, bool $isNew): void
    {
        if (! empty($extracted['asset_name'])) {
            $asset->name = $extracted['asset_name'];
        } elseif ($isNew && ! empty($extracted['_snipeit_hostname_3'])) {
            $asset->name = $extracted['_snipeit_hostname_3'];
        } elseif ($isNew && ! empty($extracted['holder_name'])) {
            $asset->name = 'Perangkat '.$extracted['holder_name'];
        }

        if (! empty($extracted['serial'])) {
            $asset->serial = $extracted['serial'];
        }

        if (! empty($extracted['department_name'])) {
            $dept = Department::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($extracted['department_name'])])->first();
            if ($dept) {
                $asset->department_id = $dept->id;
            }
        }

        if (! empty($extracted['location_name'])) {
            $loc = Location::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($extracted['location_name'])])->first();
            if ($loc) {
                $asset->location_id = $loc->id;
            }
        } elseif ($isNew && ! empty($defaults['default_location_id'])) {
            $asset->location_id = (int) $defaults['default_location_id'];
        }

        if (! empty($extracted['holder_name']) && ! $asset->assigned_to) {
            $user = User::query()
                ->whereRaw("LOWER(TRIM(CONCAT(COALESCE(first_name, ''), ' ', COALESCE(last_name, '')))) = ?", [mb_strtolower($extracted['holder_name'])])
                ->orWhereRaw('LOWER(username) = ?', [mb_strtolower($extracted['holder_name'])])
                ->first();
            if ($user) {
                $asset->assigned_to = $user->id;
                $asset->assigned_type = User::class;
            }
        }

        if (! empty($extracted['notes_append'])) {
            $existingNotes = trim((string) $asset->notes);
            $asset->notes = $existingNotes !== ''
                ? $existingNotes."\n".$extracted['notes_append']
                : $extracted['notes_append'];
        }

        foreach ($extracted as $key => $val) {
            if (str_starts_with($key, '_snipeit_') && Schema::hasColumn('assets', $key) && $val !== '') {
                $asset->{$key} = $val;
            }
        }
    }

    private function resolveStatusId(?string $statusName, ?int $defaultStatusId): ?int
    {
        if ($statusName) {
            $found = Statuslabel::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($statusName)])->value('id');
            if ($found) {
                return (int) $found;
            }
        }

        if ($defaultStatusId) {
            return $defaultStatusId;
        }

        return Statuslabel::query()->where('deployable', 1)->orderBy('id')->value('id')
            ?: Statuslabel::query()->orderBy('id')->value('id');
    }

    /**
     * @param  array<string, mixed>  $defaults
     */
    private function resolveModelId(?string $modelName, ?string $categoryName, array $defaults): ?int
    {
        if ($modelName) {
            $found = AssetModel::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($modelName)])->value('id');
            if ($found) {
                return (int) $found;
            }

            $catId = null;
            if ($categoryName) {
                $catId = Category::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($categoryName)])->value('id');
            }
            $catId = $catId ?: ($defaults['default_category_id'] ?? null) ?: Category::query()->where('category_type', 'asset')->orderBy('id')->value('id');

            $model = new AssetModel();
            $model->name = $modelName;
            $model->category_id = $catId;
            $model->created_by = auth()->id();
            $model->save();

            return $model->id;
        }

        if (! empty($defaults['default_model_id'])) {
            return (int) $defaults['default_model_id'];
        }

        if (! empty($defaults['default_category_id'])) {
            $byCat = AssetModel::query()->where('category_id', (int) $defaults['default_category_id'])->orderBy('id')->value('id');
            if ($byCat) {
                return (int) $byCat;
            }
        }

        $existing = AssetModel::query()->orderBy('id')->value('id');
        if ($existing) {
            return (int) $existing;
        }

        $catId = ($defaults['default_category_id'] ?? null)
            ?: Category::query()->where('category_type', 'asset')->orderBy('id')->value('id');

        if (! $catId) {
            $cat = new Category();
            $cat->name = 'Perangkat IT';
            $cat->category_type = 'asset';
            $cat->created_by = auth()->id();
            $cat->save();
            $catId = $cat->id;
        }

        $fallbackModel = new AssetModel();
        $fallbackModel->name = 'Perangkat IT Umum';
        $fallbackModel->category_id = $catId;
        $fallbackModel->created_by = auth()->id();
        $fallbackModel->save();

        return $fallbackModel->id;
    }

    private function generateNextAssetTag(): string
    {
        $prefix = 'IMP-'.now()->format('Ymd').'-';
        $seq = Asset::query()->where('asset_tag', 'like', $prefix.'%')->count() + 1;

        do {
            $candidate = $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $seq++;
        } while (Asset::query()->where('asset_tag', $candidate)->exists());

        return $candidate;
    }
}
