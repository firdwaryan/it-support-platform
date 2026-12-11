<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operations\DiagnosticReportRequest;
use App\Models\Department;
use App\Models\DiagnosticReport;
use App\Models\ItamAsset;
use App\Models\Location;
use App\Models\Script;
use App\Support\CsvExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DiagnosticReportController extends Controller
{
    public function index(Request $request): View
    {
        $verdicts = DiagnosticReport::VERDICTS;
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawVerdict = is_string($request->query('verdict')) ? trim($request->query('verdict')) : '';
        $selectedVerdict = array_key_exists($rawVerdict, $verdicts) ? $rawVerdict : '';
        $departmentId = $request->integer('department') ?: null;

        $baseQuery = DiagnosticReport::query()->filter($search, null, $departmentId);

        $reports = (clone $baseQuery)
            ->filter(null, $selectedVerdict, null)
            ->with(['department', 'location', 'script', 'technician'])
            ->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $verdictCounts = (clone $baseQuery)
            ->selectRaw('verdict, COUNT(*) as total')
            ->groupBy('verdict')
            ->pluck('total', 'verdict')
            ->all();

        return view('operations.reports.index', [
            'reports' => $reports,
            'verdicts' => $verdicts,
            'selectedVerdict' => $selectedVerdict,
            'search' => $search,
            'departments' => Department::query()->orderBy('name')->get(),
            'selectedDepartment' => $departmentId,
            'matchingTotal' => (clone $baseQuery)->count(),
            'verdictCounts' => $verdictCounts,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return CsvExporter::download(
            'diagnostic-reports-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\XlsxExporter::download(
            'diagnostic-reports-'.now()->format('Ymd').'.xlsx',
            'Diagnostic Reports',
            'LAPORAN DIAGNOSTIK PERANGKAT IT — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\DocxExporter::download(
            'diagnostic-reports-'.now()->format('Ymd').'.docx',
            'Laporan Diagnostik Perangkat IT',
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
            return back()->with('error', 'File impor diagnostik kosong atau format tabel tidak terbaca.');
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

        $colHost = $findCol(['hostname', 'host', 'perangkat', 'computer']);
        $colSn = $findCol(['serial', 's/n', 'sn']);
        $colUser = $findCol(['pengguna', 'user']);
        $colSymptom = $findCol(['keluhan', 'gejala', 'symptom', 'masalah']);
        $colVerdict = $findCol(['kesimpulan', 'status', 'verdict']);
        $colSummary = $findCol(['ringkasan', 'tindak lanjut', 'summary', 'solusi']);
        $colDate = $findCol(['waktu', 'tanggal', 'date']);

        $mappedCols = array_filter([
            'Hostname' => $colHost,
            'Serial Number' => $colSn,
            'Pengguna' => $colUser,
            'Keluhan' => $colSymptom,
            'Kesimpulan' => $colVerdict,
            'Ringkasan' => $colSummary,
            'Waktu' => $colDate,
        ], fn ($v) => $v !== null);

        $mappedIndices = array_values($mappedCols);
        $unmappedColumns = [];
        foreach ($parsed['headers'] as $idx => $origHeader) {
            $hClean = trim((string) $origHeader);
            if ($hClean !== '' && ! in_array(strtolower($hClean), ['no', '#', 'nomor'], true) && ! in_array($idx, $mappedIndices, true)) {
                $unmappedColumns[] = $hClean;
            }
        }

        $newRows = [];
        $conflicts = [];
        $missingFieldsSummary = [];
        foreach ($parsed['rows'] as $row) {
            $hostname = trim((string) ($colHost !== null ? ($row[$colHost] ?? '') : ($row[0] ?? '')));
            $symptom = trim((string) ($colSymptom !== null ? ($row[$colSymptom] ?? '') : ($row[1] ?? '')));
            if ($hostname === '' && $symptom === '') {
                continue;
            }

            $verdictRaw = strtolower($colVerdict !== null ? trim((string) ($row[$colVerdict] ?? '')) : '');
            $verdict = match (true) {
                str_contains($verdictRaw, 'sehat') || str_contains($verdictRaw, 'healthy') || str_contains($verdictRaw, 'normal') => 'healthy',
                str_contains($verdictRaw, 'masalah') || str_contains($verdictRaw, 'issue') || str_contains($verdictRaw, 'rusak') => 'issue_found',
                default => 'inconclusive',
            };

            $rawDate = $colDate !== null ? trim((string) ($row[$colDate] ?? '')) : '';
            try {
                $checkedAt = $rawDate !== '' ? \Carbon\Carbon::parse($rawDate) : now();
            } catch (\Throwable) {
                $checkedAt = now();
            }

            $cleanHost = \Illuminate\Support\Str::limit($hostname ?: 'UNKNOWN', 100);
            $cleanSymptom = \Illuminate\Support\Str::limit($symptom ?: 'Pemeriksaan perangkat', 200);
            $summary = \Illuminate\Support\Str::limit($colSummary !== null ? (trim((string) ($row[$colSummary] ?? '')) ?: 'Diimpor dari file.') : 'Diimpor dari file.', 500);

            $rowMissing = [];
            foreach ($mappedCols as $fieldLabel => $colIdx) {
                if (trim((string) ($row[$colIdx] ?? '')) === '') {
                    $rowMissing[] = $fieldLabel;
                    $missingFieldsSummary[$fieldLabel] = ($missingFieldsSummary[$fieldLabel] ?? 0) + 1;
                }
            }

            $payload = [
                'hostname' => $cleanHost,
                'serial_number' => $colSn !== null ? (trim((string) ($row[$colSn] ?? '')) ?: null) : null,
                'device_user' => $colUser !== null ? (trim((string) ($row[$colUser] ?? '')) ?: null) : null,
                'symptom' => $cleanSymptom,
                'verdict' => $verdict,
                'summary' => $summary,
                'checked_at' => $checkedAt->toDateTimeString(),
                'preview_title' => "{$cleanHost} — {$cleanSymptom}",
                'preview_meta' => $checkedAt->format('Y-m-d').' · '.(DiagnosticReport::VERDICTS[$verdict] ?? $verdict),
                'missing_fields' => $rowMissing,
            ];

            $candidates = DiagnosticReport::query()
                ->whereRaw('LOWER(hostname) = ?', [strtolower($cleanHost)])
                ->whereDate('checked_at', $checkedAt->toDateString())
                ->get();

            $matched = null;
            $reason = '';
            foreach ($candidates as $cand) {
                if (strtolower($cand->symptom) === strtolower($cleanSymptom)) {
                    $matched = $cand;
                    $reason = 'Sama Persis';
                    break;
                }
                similar_text(strtolower($cand->symptom), strtolower($cleanSymptom), $pct);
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
                    'incoming_title' => $payload['preview_title'],
                    'incoming_meta' => $payload['preview_meta'].' · '.\Illuminate\Support\Str::limit($summary, 80),
                    'existing_title' => "{$matched->hostname} — {$matched->symptom}",
                    'existing_meta' => ($matched->checked_at?->format('Y-m-d') ?? '-').' · '.$matched->verdictLabel().' · '.\Illuminate\Support\Str::limit($matched->summary, 80),
                    'payload' => $payload,
                ];
            } else {
                $newRows[] = $payload;
            }
        }

        if ($conflicts === [] && $unmappedColumns === [] && $missingFieldsSummary === []) {
            foreach ($newRows as $item) {
                unset($item['preview_title'], $item['preview_meta'], $item['missing_fields']);
                DiagnosticReport::query()->create(array_merge($item, [
                    'report_code' => DiagnosticReport::generateCode(),
                    'technician_id' => $request->user()?->id,
                ]));
            }

            return back()->with('status', 'Berhasil mengimpor '.count($newRows).' laporan diagnostik baru.');
        }

        $token = \Illuminate\Support\Str::random(24);
        $request->session()->put("import_preview_{$token}", [
            'new_rows' => $newRows,
            'conflicts' => $conflicts,
        ]);

        return view('shared.import-preview', [
            'pageTitle' => 'Konfirmasi Impor Diagnostic Report',
            'moduleLabel' => 'Diagnostic Reports',
            'backUrl' => route('operations.reports.index'),
            'confirmUrl' => route('operations.reports.import.confirm'),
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
            return redirect()->route('operations.reports.index')->with('error', 'Sesi pratinjau impor sudah kedaluwarsa. Silakan unggah ulang file.');
        }

        $decisions = (array) $request->input('decisions', []);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($data['new_rows'] ?? [] as $item) {
            unset($item['preview_title'], $item['preview_meta'], $item['missing_fields']);
            DiagnosticReport::query()->create(array_merge($item, [
                'report_code' => DiagnosticReport::generateCode(),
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
                DiagnosticReport::query()->create(array_merge($item, [
                    'report_code' => DiagnosticReport::generateCode(),
                    'technician_id' => $request->user()?->id,
                ]));
                $created++;
                continue;
            }

            $existing = DiagnosticReport::query()->find($conflict['existing_id']);
            if ($existing) {
                $existing->update(array_merge($item, ['technician_id' => $request->user()?->id]));
                $updated++;
            }
        }

        return redirect()
            ->route('operations.reports.index')
            ->with('status', "Impor selesai: {$created} baru ditambahkan, {$updated} diperbarui, {$skipped} dilewati.");
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<mixed>>}
     */
    private function buildExportData(Request $request): array
    {
        $verdicts = DiagnosticReport::VERDICTS;
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawVerdict = is_string($request->query('verdict')) ? trim($request->query('verdict')) : '';
        $selectedVerdict = array_key_exists($rawVerdict, $verdicts) ? $rawVerdict : '';
        $departmentId = $request->integer('department') ?: null;

        $reports = DiagnosticReport::query()
            ->filter($search, $selectedVerdict, $departmentId)
            ->with(['department', 'location', 'script', 'technician'])
            ->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->get();

        $headers = ['Kode Laporan', 'Waktu Pemeriksaan', 'Hostname', 'Serial Number', 'Pengguna Perangkat', 'Departemen', 'Lokasi', 'Keluhan', 'Kesimpulan Status', 'Script', 'Teknisi', 'Ringkasan & Tindak Lanjut'];

        $rows = $reports->map(static fn (DiagnosticReport $r): array => [
            $r->report_code,
            $r->checked_at?->format('Y-m-d H:i'),
            $r->hostname,
            $r->serial_number,
            $r->device_user,
            $r->department?->name,
            $r->location?->name,
            $r->symptom,
            $r->verdictLabel(),
            $r->script?->filename,
            $r->technician?->name,
            $r->summary,
        ]);

        return [$headers, $rows];
    }

    public function create(Request $request): View
    {
        $prefillSymptom = is_string($request->query('symptom')) ? trim($request->query('symptom')) : '';
        $prefillScriptSlug = is_string($request->query('script')) ? trim($request->query('script')) : '';
        $prefillScriptId = $prefillScriptSlug !== ''
            ? Script::query()->where('slug', $prefillScriptSlug)->value('id')
            : null;

        return view('operations.reports.create', [
            'verdicts' => DiagnosticReport::VERDICTS,
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
            'scripts' => Script::query()->orderBy('title')->get(['id', 'title', 'filename']),
            'prefillSymptom' => $prefillSymptom,
            'prefillScriptId' => $prefillScriptId,
        ]);
    }

    public function store(DiagnosticReportRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $report = DiagnosticReport::query()->create(array_merge($validated, [
            'report_code' => DiagnosticReport::generateCode(),
            'technician_id' => $request->user()?->id,
            'checked_at' => $validated['checked_at'] ?? now(),
        ]));

        $notice = "Laporan diagnostik {$report->report_code} berhasil disimpan.";

        if ($request->boolean('also_create_activity') && ($request->user()?->hasPermission('docs.manage') ?? false)) {
            $activityStatus = match ($report->verdict) {
                'healthy' => 'completed',
                'inconclusive' => 'in_progress',
                default => 'pending',
            };

            $activity = \App\Models\ActivityReport::query()->create([
                'activity_code' => \App\Models\ActivityReport::generateCode(),
                'activity_date' => $report->checked_at->toDateString(),
                'title' => mb_substr("{$report->hostname} — {$report->symptom}", 0, 160),
                'category' => 'troubleshooting',
                'department_id' => $report->department_id,
                'location_id' => $report->location_id,
                'requester_name' => $report->device_user ?: ($request->user()?->name ?? 'IT Support'),
                'technician_id' => $request->user()?->id,
                'status' => $activityStatus,
                'description' => "Berdasarkan Diagnostic Report {$report->report_code}: {$report->symptom}",
                'resolution' => $report->summary,
            ]);

            $notice = "Laporan diagnostik {$report->report_code} berhasil disimpan dan dicatat ke Activity Report ({$activity->activity_code}).";
        }

        return redirect()
            ->route('operations.reports.show', $report)
            ->with('status', $notice);
    }

    public function show(DiagnosticReport $report): View
    {
        $report->load(['department', 'location', 'script', 'technician', 'asset.model', 'asset.statusLabel', 'asset.assignee']);

        $matchedAsset = $report->asset;
        if (! $matchedAsset && (filled($report->serial_number) || filled($report->hostname))) {
            $matchedAsset = ItamAsset::query()
                ->with(['model', 'statusLabel', 'assignee'])
                ->where(function ($q) use ($report): void {
                    if (filled($report->serial_number)) {
                        $q->where('serial', $report->serial_number);
                    }
                    if (filled($report->hostname)) {
                        $q->orWhere('_snipeit_hostname_3', $report->hostname)
                            ->orWhere('name', $report->hostname);
                    }
                })
                ->first();
        }

        return view('operations.reports.show', [
            'report' => $report,
            'matchedAsset' => $matchedAsset,
        ]);
    }

    public function edit(DiagnosticReport $report): View
    {
        return view('operations.reports.edit', [
            'report' => $report,
            'verdicts' => DiagnosticReport::VERDICTS,
            'departments' => Department::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $report->department_id))
                ->orderBy('name')
                ->get(),
            'locations' => Location::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $report->location_id))
                ->orderBy('name')
                ->get(),
            'scripts' => Script::query()->orderBy('title')->get(['id', 'title', 'filename']),
        ]);
    }

    public function update(DiagnosticReportRequest $request, DiagnosticReport $report): RedirectResponse
    {
        $validated = $request->validated();

        $report->update([
            'hostname' => $validated['hostname'],
            'serial_number' => $validated['serial_number'],
            'device_user' => $validated['device_user'],
            'department_id' => $validated['department_id'],
            'location_id' => $validated['location_id'],
            'script_id' => $validated['script_id'],
            'symptom' => $validated['symptom'],
            'verdict' => $validated['verdict'],
            'summary' => $validated['summary'],
            'raw_output' => $validated['raw_output'],
            'checked_at' => $validated['checked_at'] ?? $report->checked_at,
        ]);

        return redirect()
            ->route('operations.reports.show', $report)
            ->with('status', "Laporan diagnostik {$report->report_code} berhasil diperbarui.");
    }

    public function destroy(DiagnosticReport $report): RedirectResponse
    {
        $code = $report->report_code;
        $report->delete();

        return redirect()
            ->route('operations.reports.index')
            ->with('status', "Laporan diagnostik {$code} berhasil dihapus.");
    }
}
