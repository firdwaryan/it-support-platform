<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SupplierRequest;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Support\AuditLogger;
use App\Support\MasterCsvHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawStatus = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $status = in_array($rawStatus, ['active', 'inactive'], true) ? $rawStatus : '';

        $baseQuery = Supplier::withTrashed()
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('contact', 'like', $like)
                        ->orWhere('city', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            });

        $suppliers = (clone $baseQuery)
            ->when($status === 'active', fn ($q) => $q->whereNull('deleted_at'))
            ->when($status === 'inactive', fn ($q) => $q->whereNotNull('deleted_at'))
            ->orderByRaw('CASE WHEN deleted_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->get();

        $prCounts = PurchaseRequest::query()
            ->whereNotNull('supplier_id')
            ->selectRaw('supplier_id, COUNT(*) as total')
            ->groupBy('supplier_id')
            ->pluck('total', 'supplier_id');

        $suppliers->each(function (Supplier $supplier) use ($prCounts): void {
            $supplier->setAttribute('purchase_requests_count', (int) ($prCounts[$supplier->id] ?? 0));
        });

        return view('admin.suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
            'status' => $status,
            'counts' => [
                'all' => (clone $baseQuery)->count(),
                'active' => (clone $baseQuery)->whereNull('deleted_at')->count(),
                'inactive' => (clone $baseQuery)->whereNotNull('deleted_at')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.suppliers.create');
    }

    public function store(SupplierRequest $request, AuditLogger $audit): RedirectResponse
    {
        $supplier = Supplier::query()->create($request->validated());

        $audit->record(
            action: 'created',
            entityType: 'supplier',
            entityId: $supplier->id,
            entityLabel: $supplier->name,
            summary: "Menambahkan pemasok {$supplier->name}.",
        );

        return redirect()
            ->route('admin.suppliers.index')
            ->with('status', "Pemasok \"{$supplier->name}\" berhasil ditambahkan.");
    }

    public function edit(int $supplier): View
    {
        $model = Supplier::withTrashed()->findOrFail($supplier);

        return view('admin.suppliers.edit', [
            'supplier' => $model,
        ]);
    }

    public function update(SupplierRequest $request, int $supplier, AuditLogger $audit): RedirectResponse
    {
        $model = Supplier::withTrashed()->findOrFail($supplier);
        $before = $model->only(['name', 'contact', 'phone', 'email', 'city']);

        $model->update($request->validated());

        $changes = [];
        foreach (['name' => 'Nama', 'contact' => 'PIC', 'phone' => 'Telepon', 'email' => 'Email', 'city' => 'Kota'] as $field => $label) {
            if ($before[$field] !== $model->{$field}) {
                $changes[$label] = [
                    'from' => $before[$field] ?? '(kosong)',
                    'to' => $model->{$field} ?? '(kosong)',
                ];
            }
        }

        if ($changes !== []) {
            $audit->record(
                action: 'updated',
                entityType: 'supplier',
                entityId: $model->id,
                entityLabel: $model->name,
                summary: "Memperbarui pemasok {$model->name}.",
                changes: $changes,
            );
        }

        return redirect()
            ->route('admin.suppliers.index')
            ->with('status', "Pemasok \"{$model->name}\" berhasil diperbarui.");
    }

    public function toggle(int $supplier, AuditLogger $audit): RedirectResponse
    {
        $model = Supplier::withTrashed()->findOrFail($supplier);

        if ($model->trashed()) {
            $model->restore();
            $action = 'activated';
            $label = 'diaktifkan';
        } else {
            $model->delete();
            $action = 'deactivated';
            $label = 'dinonaktifkan';
        }

        $audit->record(
            action: $action,
            entityType: 'supplier',
            entityId: $model->id,
            entityLabel: $model->name,
            summary: "Pemasok {$model->name} {$label}.",
        );

        return redirect()
            ->route('admin.suppliers.index')
            ->with('status', "Pemasok \"{$model->name}\" berhasil {$label}.");
    }

    public function destroy(int $supplier, AuditLogger $audit): RedirectResponse
    {
        $model = Supplier::withTrashed()->findOrFail($supplier);

        $inUse = PurchaseRequest::query()->where('supplier_id', $model->id)->exists();
        if ($inUse) {
            return redirect()
                ->route('admin.suppliers.index')
                ->with('error', "Pemasok \"{$model->name}\" tidak dapat dihapus permanen karena sudah terhubung ke Purchase Request. Gunakan Nonaktifkan jika tidak lagi dipakai.");
        }

        $name = $model->name;
        $id = $model->id;
        $model->forceDelete();

        $audit->record(
            action: 'deleted',
            entityType: 'supplier',
            entityId: $id,
            entityLabel: $name,
            summary: "Menghapus permanen pemasok {$name}.",
        );

        return redirect()
            ->route('admin.suppliers.index')
            ->with('status', "Pemasok \"{$name}\" berhasil dihapus.");
    }

    public function exportCsv(): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData();

        return MasterCsvHelper::streamCsv(
            'master-supplier-'.now()->format('Ymd-His').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData();

        return \App\Support\XlsxExporter::download(
            'master-supplier-'.now()->format('Ymd-His').'.xlsx',
            'Master Supplier',
            'DAFTAR MASTER VENDOR & SUPPLIER — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData();

        return \App\Support\DocxExporter::download(
            'master-supplier-'.now()->format('Ymd-His').'.docx',
            'Daftar Master Vendor & Supplier',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<string>>}
     */
    private function buildExportData(): array
    {
        $rows = Supplier::withTrashed()->orderBy('name')->get()->map(fn (Supplier $s): array => [
            $s->name,
            $s->contact ?? '',
            $s->phone ?? '',
            $s->email ?? '',
            $s->address ?? '',
            $s->notes ?? '',
            $s->trashed() ? 'Nonaktif' : 'Aktif',
        ]);

        return [['Nama Vendor', 'Kontak PIC', 'Telepon', 'Email', 'Alamat', 'Catatan', 'Status'], $rows];
    }

    public function importCsv(Request $request, AuditLogger $audit): View|RedirectResponse
    {
        $request->validate(['csv_file' => 'required|file|extensions:csv,txt,xlsx,docx|max:5120']);
        $file = $request->file('csv_file');
        $parsed = MasterCsvHelper::parseUploadedFile($file->getRealPath(), (string) $file->getClientOriginalExtension());
        if (empty($parsed['headers']) || empty($parsed['rows'])) {
            return back()->with('error', 'File CSV pemasok kosong atau tidak valid.');
        }

        $aliases = [
            'name' => ['nama', 'name', 'nama vendor', 'vendor', 'supplier', 'pemasok'],
            'contact' => ['kontak', 'contact', 'pic', 'kontak pic'],
            'phone' => ['telepon', 'phone', 'hp', 'no hp', 'telp', 'wa'],
            'email' => ['email', 'surel'],
            'address' => ['alamat', 'address'],
            'notes' => ['catatan', 'notes', 'keterangan'],
        ];

        $allExisting = Supplier::withTrashed()->get();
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
            $rowMissing = [];
            foreach (['contact' => 'Kontak PIC', 'phone' => 'Telepon'] as $fKey => $fLabel) {
                if (trim((string) ($data[$fKey] ?? '')) === '' && collect($parsed['headers'])->contains(fn ($h) => in_array(mb_strtolower(trim((string) $h)), $aliases[$fKey], true))) {
                    $rowMissing[] = $fLabel;
                    $missingFieldsSummary[$fLabel] = ($missingFieldsSummary[$fLabel] ?? 0) + 1;
                }
            }
            $payload = [
                'name' => $name,
                'contact' => ($data['contact'] ?? '') !== '' ? trim((string) $data['contact']) : null,
                'phone' => ($data['phone'] ?? '') !== '' ? trim((string) $data['phone']) : null,
                'email' => ($data['email'] ?? '') !== '' ? trim((string) $data['email']) : null,
                'address' => ($data['address'] ?? '') !== '' ? trim((string) $data['address']) : null,
                'notes' => ($data['notes'] ?? '') !== '' ? trim((string) $data['notes']) : null,
                'preview_title' => $name,
                'preview_meta' => trim(implode(' · ', array_filter([$data['contact'] ?? '', $data['phone'] ?? '', $data['email'] ?? '']))) ?: 'Pemasok baru',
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
                    'incoming_meta' => $payload['preview_meta'],
                    'existing_title' => $matched->name,
                    'existing_meta' => trim(implode(' · ', array_filter([$matched->contact, $matched->phone, $matched->email]))) ?: 'Belum ada kontak',
                    'payload' => $payload,
                ];
            } else {
                $newRows[] = $payload;
            }
        }

        if ($conflicts === [] && $unmappedColumns === [] && $missingFieldsSummary === []) {
            $created = 0;
            foreach ($newRows as $item) {
                unset($item['preview_title'], $item['preview_meta']);
                Supplier::query()->create($item);
                $created++;
            }

            $audit->record(
                action: 'imported',
                entityType: 'supplier',
                entityId: 0,
                entityLabel: 'Impor Pemasok',
                summary: "Impor Pemasok: {$created} baru dibuat.",
            );

            return redirect()->route('admin.suppliers.index')
                ->with('status', "Berhasil mengimpor {$created} pemasok baru.");
        }

        $token = \Illuminate\Support\Str::random(24);
        $request->session()->put("import_preview_{$token}", [
            'new_rows' => $newRows,
            'conflicts' => $conflicts,
        ]);

        return view('shared.import-preview', [
            'pageTitle' => 'Konfirmasi Impor Master Pemasok',
            'moduleLabel' => 'Master Pemasok',
            'backUrl' => route('admin.suppliers.index'),
            'confirmUrl' => route('admin.suppliers.import-confirm'),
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
            return redirect()->route('admin.suppliers.index')->with('error', 'Sesi pratinjau impor sudah kedaluwarsa. Silakan unggah ulang file.');
        }

        $decisions = (array) $request->input('decisions', []);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($data['new_rows'] ?? [] as $item) {
            unset($item['preview_title'], $item['preview_meta'], $item['missing_fields']);
            Supplier::query()->create($item);
            $created++;
        }

        foreach ($data['conflicts'] ?? [] as $idx => $conflict) {
            $decision = $decisions[$idx] ?? 'update';
            $item = $conflict['payload'];
            unset($item['preview_title'], $item['preview_meta'], $item['missing_fields']);

            if ($decision === 'skip') {
                $skipped++;
                continue;
            }

            if ($decision === 'duplicate') {
                Supplier::query()->create($item);
                $created++;
                continue;
            }

            $existing = Supplier::withTrashed()->find($conflict['existing_id']);
            if ($existing) {
                $existing->update(array_filter($item, fn ($v) => $v !== null));
                $updated++;
            }
        }

        $audit->record(
            action: 'imported',
            entityType: 'supplier',
            entityId: 0,
            entityLabel: 'Impor Pemasok',
            summary: "Impor Pemasok: {$created} dibuat, {$updated} diperbarui, {$skipped} dilewati.",
        );

        return redirect()->route('admin.suppliers.index')
            ->with('status', "Impor selesai: {$created} baru ditambahkan, {$updated} diperbarui, {$skipped} dilewati.");
    }
}
