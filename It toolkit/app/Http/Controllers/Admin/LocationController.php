<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationRequest;
use App\Models\Location;
use App\Support\AuditLogger;
use App\Support\MasterCsvHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawStatus = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $status = in_array($rawStatus, ['active', 'inactive'], true) ? $rawStatus : '';

        $baseQuery = Location::query()->filter($search, null);

        $locations = (clone $baseQuery)
            ->filter(null, $status)
            ->withCount(['users', 'diagnosticReports', 'activityReports', 'purchaseRequests', 'procurementHandovers'])
            ->orderByRaw('deleted_at IS NOT NULL')
            ->orderBy('name')
            ->get();

        return view('admin.locations.index', [
            'locations' => $locations,
            'search' => $search,
            'status' => $status,
            'counts' => [
                'all' => (clone $baseQuery)->count(),
                'active' => (clone $baseQuery)->active()->count(),
                'inactive' => (clone $baseQuery)->inactive()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.locations.create');
    }

    public function store(LocationRequest $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validated();

        $location = Location::query()->create($validated);

        $audit->record(
            action: 'created',
            entityType: 'location',
            entityId: $location->id,
            entityLabel: "{$location->code} — {$location->name}",
            summary: "Menambahkan lokasi {$location->name} ({$location->code}).",
        );

        return redirect()
            ->route('admin.locations.index')
            ->with('status', "Lokasi \"{$location->name}\" berhasil ditambahkan.");
    }

    public function edit(Location $location): View
    {
        return view('admin.locations.edit', [
            'location' => $location,
        ]);
    }

    public function update(LocationRequest $request, Location $location, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validated();
        $changes = [];

        foreach (['name' => 'Nama', 'address' => 'Alamat', 'city' => 'Kota', 'notes' => 'Catatan'] as $field => $label) {
            if ($location->{$field} !== ($validated[$field] ?? null)) {
                $changes[$label] = [
                    'from' => $location->{$field} ?? '(kosong)',
                    'to' => $validated[$field] ?? '(kosong)',
                ];
            }
        }

        if ($location->is_active !== (bool) $validated['is_active']) {
            $changes['Status'] = [
                'from' => $location->is_active ? 'Aktif' : 'Nonaktif',
                'to' => $validated['is_active'] ? 'Aktif' : 'Nonaktif',
            ];
        }

        $location->update($validated);

        if ($changes !== []) {
            $audit->record(
                action: 'updated',
                entityType: 'location',
                entityId: $location->id,
                entityLabel: "{$location->code} — {$location->name}",
                summary: "Memperbarui lokasi {$location->name} ({$location->code}).",
                changes: $changes,
            );
        }

        return redirect()
            ->route('admin.locations.index')
            ->with('status', "Lokasi \"{$location->name}\" berhasil diperbarui.");
    }

    public function toggle(Location $location, AuditLogger $audit): RedirectResponse
    {
        $wasActive = $location->is_active;
        $location->update(['is_active' => ! $wasActive]);

        $newLabel = $location->is_active ? 'Aktif' : 'Nonaktif';

        $audit->record(
            action: 'toggled',
            entityType: 'location',
            entityId: $location->id,
            entityLabel: "{$location->code} — {$location->name}",
            summary: "Mengubah status lokasi {$location->name} menjadi {$newLabel}.",
            changes: [
                'Status' => [
                    'from' => $wasActive ? 'Aktif' : 'Nonaktif',
                    'to' => $newLabel,
                ],
            ],
        );

        return back()->with('status', "Status lokasi \"{$location->name}\" diubah menjadi {$newLabel}.");
    }

    public function destroy(Location $location, AuditLogger $audit): RedirectResponse
    {
        $usageCount = $location->usageCount();
        if ($usageCount > 0) {
            return back()->with(
                'error',
                "Lokasi \"{$location->name}\" tidak dapat dihapus karena masih terhubung dengan {$usageCount} data (pengguna, laporan, atau PR). Nonaktifkan saja agar riwayat tetap utuh."
            );
        }

        $id = $location->id;
        $code = $location->code;
        $name = $location->name;
        $location->delete();

        $audit->record(
            action: 'deleted',
            entityType: 'location',
            entityId: $id,
            entityLabel: "{$code} — {$name}",
            summary: "Menghapus lokasi {$name} ({$code}).",
        );

        return redirect()
            ->route('admin.locations.index')
            ->with('status', "Lokasi \"{$name}\" berhasil dihapus.");
    }

    public function exportCsv(): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData();

        return MasterCsvHelper::streamCsv(
            'master-lokasi-'.now()->format('Ymd-His').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData();

        return \App\Support\XlsxExporter::download(
            'master-lokasi-'.now()->format('Ymd-His').'.xlsx',
            'Master Lokasi',
            'DAFTAR MASTER LOKASI — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData();

        return \App\Support\DocxExporter::download(
            'master-lokasi-'.now()->format('Ymd-His').'.docx',
            'Daftar Master Lokasi',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<string>>}
     */
    private function buildExportData(): array
    {
        $rows = Location::query()->orderBy('name')->get()->map(fn (Location $l): array => [
            $l->code,
            $l->name,
            $l->notes ?? '',
            $l->is_active ? 'Aktif' : 'Nonaktif',
        ]);

        return [['Kode', 'Nama Lokasi', 'Catatan', 'Status'], $rows];
    }

    public function importCsv(Request $request, AuditLogger $audit): View|RedirectResponse
    {
        $request->validate(['csv_file' => 'required|file|extensions:csv,txt,xlsx,docx|max:5120']);
        $file = $request->file('csv_file');
        $parsed = MasterCsvHelper::parseUploadedFile($file->getRealPath(), (string) $file->getClientOriginalExtension());
        if (empty($parsed['headers']) || empty($parsed['rows'])) {
            return back()->with('error', 'File CSV lokasi kosong atau tidak valid.');
        }

        $aliases = [
            'code' => ['kode', 'code', 'kode lokasi'],
            'name' => ['nama', 'name', 'nama lokasi', 'lokasi', 'ruangan', 'lantai'],
            'notes' => ['catatan', 'notes', 'keterangan'],
        ];

        $allExisting = Location::query()->get();
        $newRows = [];
        $conflicts = [];
        $missingFieldsSummary = [];
        $knownHeaders = array_merge(...array_values($aliases));
        $unmappedColumns = [];
        foreach ($parsed['headers'] as $origHeader) {
            $hClean = trim((string) $origHeader);
            if ($hClean !== '' && ! in_array(mb_strtolower($hClean), $knownHeaders, true)) {
                $unmappedColumns[] = $hClean;
            }
        }

        foreach ($parsed['rows'] as $row) {
            $data = MasterCsvHelper::mapRow($parsed['headers'], $row, $aliases);
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $notes = trim((string) ($data['notes'] ?? ''));
            $rowMissing = [];
            if ($notes === '' && collect($parsed['headers'])->contains(fn ($h) => in_array(mb_strtolower(trim((string) $h)), $aliases['notes'], true))) {
                $rowMissing[] = 'Catatan';
                $missingFieldsSummary['Catatan'] = ($missingFieldsSummary['Catatan'] ?? 0) + 1;
            }
            $payload = [
                'name' => $name,
                'notes' => $notes !== '' ? $notes : null,
                'preview_title' => $name,
                'preview_meta' => $notes !== '' ? $notes : 'Lokasi baru',
                'missing_fields' => $rowMissing,
            ];

            $matched = null;
            $reason = '';
            foreach ($allExisting as $cand) {
                if (mb_strtolower($cand->name) === mb_strtolower($name)) {
                    $matched = $cand;
                    $reason = 'Sama Persis';
                    break;
                }
                similar_text(mb_strtolower($cand->name), mb_strtolower($name), $pct);
                if ($pct >= 78.0) {
                    $matched = $cand;
                    $reason = 'Mirip ('.round($pct).'%)';
                    break;
                }
            }

            if ($matched) {
                $conflicts[] = [
                    'existing_id' => $matched->id,
                    'reason' => $reason,
                    'incoming_title' => $name,
                    'incoming_meta' => $notes !== '' ? $notes : 'Tidak ada catatan',
                    'existing_title' => $matched->name,
                    'existing_meta' => ($matched->notes ?: 'Tidak ada catatan').' · '.($matched->is_active ? 'Aktif' : 'Nonaktif'),
                    'payload' => $payload,
                ];
            } else {
                $newRows[] = $payload;
            }
        }

        if ($conflicts === [] && $unmappedColumns === [] && $missingFieldsSummary === []) {
            $created = 0;
            foreach ($newRows as $item) {
                Location::query()->create([
                    'name' => $item['name'],
                    'notes' => $item['notes'],
                    'is_active' => true,
                ]);
                $created++;
            }

            $audit->record(
                action: 'imported',
                entityType: 'location',
                entityId: 0,
                entityLabel: 'Impor Lokasi',
                summary: "Impor Lokasi: {$created} baru dibuat.",
            );

            return redirect()->route('admin.locations.index')
                ->with('status', "Berhasil mengimpor {$created} lokasi baru.");
        }

        $token = Str::random(24);
        $request->session()->put("import_preview_{$token}", [
            'new_rows' => $newRows,
            'conflicts' => $conflicts,
        ]);

        return view('shared.import-preview', [
            'pageTitle' => 'Konfirmasi Impor Master Lokasi',
            'moduleLabel' => 'Master Lokasi',
            'backUrl' => route('admin.locations.index'),
            'confirmUrl' => route('admin.locations.import-confirm'),
            'token' => $token,
            'newRows' => $newRows,
            'conflicts' => $conflicts,
            'unmappedColumns' => $unmappedColumns,
            'missingFieldsSummary' => $missingFieldsSummary,
        ]);
    }

    public function confirmImport(Request $request, AuditLogger $audit): RedirectResponse
    {
        $token = (string) $request->input('token', '');
        $data = $request->session()->pull("import_preview_{$token}");
        if (! is_array($data)) {
            return redirect()->route('admin.locations.index')->with('error', 'Sesi pratinjau impor sudah kedaluwarsa. Silakan unggah ulang file.');
        }

        $decisions = (array) $request->input('decisions', []);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($data['new_rows'] ?? [] as $item) {
            Location::query()->create([
                'name' => $item['name'],
                'notes' => $item['notes'],
                'is_active' => true,
            ]);
            $created++;
        }

        foreach ($data['conflicts'] ?? [] as $idx => $conflict) {
            $decision = $decisions[$idx] ?? 'update';
            $item = $conflict['payload'];

            if ($decision === 'skip') {
                $skipped++;
                continue;
            }

            if ($decision === 'duplicate') {
                Location::query()->create([
                    'name' => $item['name'],
                    'notes' => $item['notes'],
                    'is_active' => true,
                ]);
                $created++;
                continue;
            }

            $existing = Location::query()->find($conflict['existing_id']);
            if ($existing) {
                $existing->update([
                    'name' => $item['name'],
                    'notes' => $item['notes'] ?? $existing->notes,
                ]);
                $updated++;
            }
        }

        $audit->record(
            action: 'imported',
            entityType: 'location',
            entityId: 0,
            entityLabel: 'Impor Lokasi',
            summary: "Impor Lokasi: {$created} dibuat, {$updated} diperbarui, {$skipped} dilewati.",
        );

        return redirect()->route('admin.locations.index')
            ->with('status', "Impor selesai: {$created} baru ditambahkan, {$updated} diperbarui, {$skipped} dilewati.");
    }
}
