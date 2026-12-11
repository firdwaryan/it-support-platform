<?php

namespace App\Http\Controllers\Documentation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documentation\ActivityReportRequest;
use App\Models\ActivityReport;
use App\Models\Department;
use App\Models\DiagnosticReport;
use App\Models\Location;
use App\Models\PurchaseRequest;
use App\Support\CsvExporter;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityReportController extends Controller
{
    public function index(Request $request): View
    {
        $statuses = ActivityReport::STATUSES;
        $categories = ActivityReport::CATEGORIES;

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawStatus = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $selectedStatus = array_key_exists($rawStatus, $statuses) ? $rawStatus : '';

        $rawCategory = is_string($request->query('category')) ? trim($request->query('category')) : '';
        $selectedCategory = array_key_exists($rawCategory, $categories) ? $rawCategory : '';

        $departmentId = $request->integer('department') ?: null;
        $rawMonth = is_string($request->query('month')) ? trim($request->query('month')) : '';
        $month = preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : '';

        $baseQuery = ActivityReport::query()->filter($search, null, $selectedCategory, $departmentId, $month);

        $activities = (clone $baseQuery)
            ->filter(null, $selectedStatus, null, null, null)
            ->with(['department', 'location', 'technician'])
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('documentation.activities.index', [
            'activities' => $activities,
            'statuses' => $statuses,
            'categories' => $categories,
            'departments' => Department::query()->orderBy('name')->get(),
            'search' => $search,
            'selectedStatus' => $selectedStatus,
            'selectedCategory' => $selectedCategory,
            'selectedDepartment' => $departmentId,
            'month' => $month,
            'matchingTotal' => (clone $baseQuery)->count(),
            'statusCounts' => $statusCounts,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return CsvExporter::download(
            'activity-reports-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\XlsxExporter::download(
            'activity-reports-'.now()->format('Ymd').'.xlsx',
            'Laporan Aktivitas IT',
            'LAPORAN AKTIVITAS IT SUPPORT — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\DocxExporter::download(
            'activity-reports-'.now()->format('Ymd').'.docx',
            'Laporan Aktivitas IT Support',
            $headers,
            $rows
        );
    }

    public function import(Request $request): View|RedirectResponse
    {
        $request->validate(['import_file' => 'required|file|extensions:csv,txt,xlsx,docx|max:10240']);
        $file = $request->file('import_file');
        $parsed = \App\Support\MasterCsvHelper::parseUploadedFile($file->getRealPath(), (string) $file->getClientOriginalExtension());
        if (empty($parsed['headers']) || empty($parsed['rows'])) {
            return back()->with('error', 'File impor aktivitas kosong atau format tabel tidak terbaca.');
        }

        $headers = array_map(fn (string $h): string => strtolower(trim($h)), $parsed['headers']);
        $findCol = static function (array $candidates) use ($headers): ?int {
            foreach ($headers as $idx => $h) {
                foreach ($candidates as $cand) {
                    if (str_contains($h, $cand)) {
                        return $idx;
                    }
                }
            }

            return null;
        };

        $colDate = $findCol(['tanggal', 'date']);
        $colTitle = $findCol(['judul', 'kendala', 'title', 'masalah']);
        $colCat = $findCol(['kategori', 'jenis', 'category']);
        $colStatus = $findCol(['status', 'progress']);
        $colDept = $findCol(['departemen', 'divisi', 'department']);
        $colLoc = $findCol(['lokasi', 'location']);
        $colReq = $findCol(['pelapor', 'nama user', 'user', 'requester']);
        $colDesc = $findCol(['uraian', 'deskripsi', 'description']);
        $colRes = $findCol(['solusi', 'hasil', 'penyelesaian', 'resolution']);

        $mappedCols = array_filter([
            'Tanggal' => $colDate,
            'Judul' => $colTitle,
            'Kategori' => $colCat,
            'Status' => $colStatus,
            'Departemen' => $colDept,
            'Lokasi' => $colLoc,
            'Pelapor' => $colReq,
            'Uraian' => $colDesc,
            'Solusi' => $colRes,
        ], fn ($v) => $v !== null);

        $mappedIndices = array_values($mappedCols);
        $unmappedColumns = [];
        foreach ($parsed['headers'] as $idx => $origHeader) {
            $hClean = trim((string) $origHeader);
            if ($hClean !== '' && ! in_array(strtolower($hClean), ['no', '#', 'nomor'], true) && ! in_array($idx, $mappedIndices, true)) {
                $unmappedColumns[] = $hClean;
            }
        }

        $departments = Department::query()->get();
        $locations = Location::query()->get();
        $newRows = [];
        $conflicts = [];
        $missingFieldsSummary = [];

        foreach ($parsed['rows'] as $row) {
            $title = trim((string) ($colTitle !== null ? ($row[$colTitle] ?? '') : ($row[0] ?? '')));
            if ($title === '' || strtoupper($title) === 'TOTAL') {
                continue;
            }

            $rawDate = $colDate !== null ? trim((string) ($row[$colDate] ?? '')) : '';
            try {
                $actDate = $rawDate !== '' ? \Carbon\Carbon::parse($rawDate)->toDateString() : now()->toDateString();
            } catch (\Throwable) {
                $actDate = now()->toDateString();
            }

            $catRaw = strtolower($colCat !== null ? trim((string) ($row[$colCat] ?? '')) : '');
            $category = match (true) {
                str_contains($catRaw, 'net') || str_contains($catRaw, 'wifi') || str_contains($catRaw, 'internet') || str_contains($catRaw, 'nas') => 'network',
                str_contains($catRaw, 'instal') || str_contains($catRaw, 'setup') => 'installation',
                str_contains($catRaw, 'maint') || str_contains($catRaw, 'pemeliharaan') => 'maintenance',
                str_contains($catRaw, 'onboard') => 'onboarding',
                default => 'troubleshooting',
            };

            $statRaw = strtolower($colStatus !== null ? trim((string) ($row[$colStatus] ?? '')) : '');
            $status = match (true) {
                str_contains($statRaw, 'proses') => 'in_progress',
                str_contains($statRaw, 'tunda') || str_contains($statRaw, 'pending') || str_contains($statRaw, 'belum') => 'pending',
                default => 'completed',
            };

            $deptName = $colDept !== null ? trim((string) ($row[$colDept] ?? '')) : '';
            $locName = $colLoc !== null ? trim((string) ($row[$colLoc] ?? '')) : '';
            $dept = $deptName !== '' ? $departments->first(fn ($d) => stripos($d->name, $deptName) !== false || stripos($deptName, $d->name) !== false) : null;
            $loc = $locName !== '' ? $locations->first(fn ($l) => stripos($l->name, $locName) !== false || stripos($locName, $l->name) !== false) : null;
            $reqName = $colReq !== null ? (trim((string) ($row[$colReq] ?? '')) ?: '-') : '-';
            $cleanTitle = \Illuminate\Support\Str::limit($title, 160);

            $rowMissing = [];
            foreach ($mappedCols as $fieldLabel => $colIdx) {
                if (trim((string) ($row[$colIdx] ?? '')) === '') {
                    $rowMissing[] = $fieldLabel;
                    $missingFieldsSummary[$fieldLabel] = ($missingFieldsSummary[$fieldLabel] ?? 0) + 1;
                }
            }

            $payload = [
                'activity_date' => $actDate,
                'title' => $cleanTitle,
                'category' => $category,
                'status' => $status,
                'department_id' => $dept?->id,
                'location_id' => $loc?->id,
                'requester_name' => $reqName,
                'description' => $colDesc !== null ? (trim((string) ($row[$colDesc] ?? '')) ?: $title) : $title,
                'resolution' => $colRes !== null ? (trim((string) ($row[$colRes] ?? '')) ?: null) : null,
                'preview_title' => $cleanTitle,
                'preview_meta' => "{$actDate} · {$reqName} · ".(ActivityReport::STATUSES[$status] ?? $status),
                'missing_fields' => $rowMissing,
            ];

            // Cek sama persis ATAU mirip pada tanggal yang sama
            $sameDateCandidates = ActivityReport::query()->whereDate('activity_date', $actDate)->get();
            $matched = null;
            $reason = '';

            foreach ($sameDateCandidates as $cand) {
                if (strtolower($cand->title) === strtolower($cleanTitle) && strtolower($cand->requester_name) === strtolower($reqName)) {
                    $matched = $cand;
                    $reason = 'Sama Persis';
                    break;
                }
                similar_text(strtolower($cand->title), strtolower($cleanTitle), $pct);
                if ($pct >= 75.0) {
                    $matched = $cand;
                    $reason = 'Mirip ('.round($pct).'%)';
                    break;
                }
            }

            if ($matched) {
                $conflicts[] = [
                    'existing_id' => $matched->id,
                    'reason' => $reason,
                    'incoming_title' => $cleanTitle,
                    'incoming_meta' => $payload['preview_meta'].($payload['resolution'] ? ' · Solusi: '.\Illuminate\Support\Str::limit($payload['resolution'], 80) : ''),
                    'existing_title' => $matched->title,
                    'existing_meta' => ($matched->activity_date?->format('Y-m-d') ?? '-')." · {$matched->requester_name} · ".$matched->statusLabel().($matched->resolution ? ' · Solusi: '.\Illuminate\Support\Str::limit($matched->resolution, 80) : ''),
                    'payload' => $payload,
                ];
            } else {
                $newRows[] = $payload;
            }
        }

        if ($conflicts === [] && $unmappedColumns === [] && $missingFieldsSummary === []) {
            foreach ($newRows as $item) {
                unset($item['preview_title'], $item['preview_meta'], $item['missing_fields']);
                ActivityReport::query()->create(array_merge($item, [
                    'activity_code' => ActivityReport::generateCode(),
                    'technician_id' => $request->user()?->id,
                ]));
            }

            return back()->with('status', 'Berhasil mengimpor '.count($newRows).' laporan aktivitas baru.');
        }

        $token = \Illuminate\Support\Str::random(24);
        $request->session()->put("import_preview_{$token}", [
            'new_rows' => $newRows,
            'conflicts' => $conflicts,
        ]);

        return view('shared.import-preview', [
            'pageTitle' => 'Konfirmasi Impor Activity Report',
            'moduleLabel' => 'Activity Report',
            'backUrl' => route('documentation.activities.index'),
            'confirmUrl' => route('documentation.activities.import.confirm'),
            'token' => $token,
            'newRows' => $newRows,
            'conflicts' => $conflicts,
            'unmappedColumns' => $unmappedColumns,
            'missingFieldsSummary' => $missingFieldsSummary,
        ]);
    }

    public function confirmImport(Request $request): RedirectResponse
    {
        $token = (string) $request->input('token', '');
        $data = $request->session()->pull("import_preview_{$token}");
        if (! is_array($data)) {
            return redirect()->route('documentation.activities.index')->with('error', 'Sesi pratinjau impor sudah kedaluwarsa. Silakan unggah ulang file.');
        }

        $decisions = (array) $request->input('decisions', []);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($data['new_rows'] ?? [] as $item) {
            unset($item['preview_title'], $item['preview_meta'], $item['missing_fields']);
            ActivityReport::query()->create(array_merge($item, [
                'activity_code' => ActivityReport::generateCode(),
                'technician_id' => $request->user()?->id,
            ]));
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
                ActivityReport::query()->create(array_merge($item, [
                    'activity_code' => ActivityReport::generateCode(),
                    'technician_id' => $request->user()?->id,
                ]));
                $created++;
                continue;
            }

            $existing = ActivityReport::query()->find($conflict['existing_id']);
            if ($existing) {
                $existing->update(array_merge($item, ['technician_id' => $request->user()?->id]));
                $updated++;
            }
        }

        return redirect()
            ->route('documentation.activities.index')
            ->with('status', "Impor selesai: {$created} baru ditambahkan, {$updated} diperbarui, {$skipped} dilewati.");
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<mixed>>}
     */
    private function buildExportData(Request $request): array
    {
        $statuses = ActivityReport::STATUSES;
        $categories = ActivityReport::CATEGORIES;

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawStatus = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $selectedStatus = array_key_exists($rawStatus, $statuses) ? $rawStatus : '';
        $rawCategory = is_string($request->query('category')) ? trim($request->query('category')) : '';
        $selectedCategory = array_key_exists($rawCategory, $categories) ? $rawCategory : '';
        $departmentId = $request->integer('department') ?: null;
        $rawMonth = is_string($request->query('month')) ? trim($request->query('month')) : '';
        $month = preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : '';

        $activities = ActivityReport::query()
            ->filter($search, $selectedStatus, $selectedCategory, $departmentId, $month)
            ->with(['department', 'location', 'technician'])
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get();

        $headers = ['Kode', 'Tanggal', 'Judul Aktivitas', 'Kategori', 'Status', 'Departemen', 'Lokasi', 'Pelapor', 'Teknisi', 'Durasi (Menit)', 'Uraian Pekerjaan', 'Hasil / Penyelesaian'];

        $rows = $activities->map(static fn (ActivityReport $a): array => [
            $a->activity_code,
            $a->activity_date?->format('Y-m-d'),
            $a->title,
            $a->categoryLabel(),
            $a->statusLabel(),
            $a->department?->name,
            $a->location?->name,
            $a->requester_name,
            $a->technician?->name,
            $a->duration_minutes,
            $a->description,
            $a->resolution,
        ]);

        return [$headers, $rows];
    }

    public function create(Request $request): View
    {
        $prefill = null;
        $diagnosticId = $request->integer('from_diagnostic');
        $procurementId = $request->integer('from_procurement');

        if ($diagnosticId > 0) {
            $diagnostic = DiagnosticReport::query()->find($diagnosticId);
            if ($diagnostic) {
                $prefill = new ActivityReport([
                    'activity_date' => $diagnostic->checked_at?->toDateString() ?? now()->toDateString(),
                    'category' => 'troubleshooting',
                    'status' => in_array($diagnostic->verdict, ['normal', 'resolved'], true) ? 'completed' : 'in_progress',
                    'title' => mb_substr("Penanganan {$diagnostic->hostname}: {$diagnostic->symptom}", 0, 180),
                    'department_id' => $diagnostic->department_id,
                    'location_id' => $diagnostic->location_id,
                    'requester_name' => $diagnostic->device_user,
                    'description' => "Tindak lanjut dari Diagnostic Report {$diagnostic->report_code} pada perangkat {$diagnostic->hostname}.\n\nKeluhan: {$diagnostic->symptom}",
                    'resolution' => $diagnostic->summary,
                ]);
            }
        } elseif ($procurementId > 0) {
            $pr = PurchaseRequest::query()->with(['items', 'requester'])->find($procurementId);
            if ($pr) {
                $itemLines = $pr->items
                    ->map(fn ($item): string => "- {$item->item_name} ({$item->quantity} {$item->unit})")
                    ->implode("\n");
                $poInfo = $pr->po_number ? " | PO: {$pr->po_number}" : '';
                $vendorInfo = $pr->vendor_name ? "Vendor: {$pr->vendor_name}{$poInfo}\n" : '';

                $prefill = new ActivityReport([
                    'activity_date' => $pr->received_at?->toDateString() ?? now()->toDateString(),
                    'category' => 'procurement_support',
                    'status' => 'completed',
                    'title' => mb_substr("Serah Terima & Instalasi {$pr->pr_number}: {$pr->title}", 0, 180),
                    'department_id' => $pr->department_id,
                    'location_id' => $pr->location_id,
                    'requester_name' => $pr->requesterDisplayName(),
                    'description' => "Penerimaan, pengecekan, dan serah terima pengadaan {$pr->pr_number}.\n{$vendorInfo}Rincian item:\n{$itemLines}",
                    'resolution' => $pr->purchasing_notes ?: 'Barang diterima dalam kondisi baik dan diserahkan ke pengguna/unit terkait.',
                ]);
            }
        }

        return view('documentation.activities.create', [
            'activity' => $prefill,
            'categories' => ActivityReport::CATEGORIES,
            'statuses' => ActivityReport::STATUSES,
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(ActivityReportRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $date = Carbon::parse($validated['activity_date']);

        $activity = ActivityReport::query()->create(array_merge($validated, [
            'activity_code' => ActivityReport::generateCode($date),
            'technician_id' => $request->user()?->id,
        ]));

        return redirect()
            ->route('documentation.activities.show', $activity)
            ->with('status', "Activity Report {$activity->activity_code} berhasil disimpan.");
    }

    public function show(ActivityReport $activity): View
    {
        $activity->load(['department', 'location', 'technician']);

        return view('documentation.activities.show', [
            'activity' => $activity,
        ]);
    }

    public function edit(ActivityReport $activity): View
    {
        return view('documentation.activities.edit', [
            'activity' => $activity,
            'categories' => ActivityReport::CATEGORIES,
            'statuses' => ActivityReport::STATUSES,
            'departments' => Department::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $activity->department_id))
                ->orderBy('name')
                ->get(),
            'locations' => Location::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $activity->location_id))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(ActivityReportRequest $request, ActivityReport $activity): RedirectResponse
    {
        $activity->update($request->validated());

        return redirect()
            ->route('documentation.activities.show', $activity)
            ->with('status', "Activity Report {$activity->activity_code} berhasil diperbarui.");
    }

    public function destroy(ActivityReport $activity): RedirectResponse
    {
        $code = $activity->activity_code;
        $activity->delete();

        return redirect()
            ->route('documentation.activities.index')
            ->with('status', "Activity Report {$code} berhasil dihapus.");
    }
}
