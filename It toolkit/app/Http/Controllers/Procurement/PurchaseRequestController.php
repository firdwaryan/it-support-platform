<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\ApprovalDecisionRequest;
use App\Http\Requests\Procurement\PurchaseRequestFormRequest;
use App\Http\Requests\Procurement\PurchasingUpdateRequest;
use App\Models\AppSetting;
use App\Models\Department;
use App\Models\DiagnosticReport;
use App\Models\Location;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Support\CsvExporter;
use App\Support\ProcurementWorkflow;
use App\Support\ToolkitRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseRequestController extends Controller
{
    public function __construct(
        private readonly ProcurementWorkflow $workflow,
    ) {}

    public function index(Request $request): View
    {
        $year = $request->integer('year') ?: null;
        $mine = $request->boolean('mine');
        $perPage = in_array($request->integer('per_page'), [10, 20, 50], true) ? $request->integer('per_page') : 20;

        $filters = [
            'status' => $request->query('status'),
            'category' => $request->query('category'),
            'priority' => $request->query('priority'),
            'department_id' => $request->integer('department') ?: null,
            'q' => $request->query('q'),
            'year' => $year,
            'mine' => $mine,
            'per_page' => $perPage,
        ];

        $scopedBase = PurchaseRequest::query()
            ->when($year, fn ($q) => $q->whereYear('created_at', $year))
            ->when($mine && $request->user(), fn ($q) => $q->where('requester_id', $request->user()->id));

        $requests = (clone $scopedBase)
            ->with(['department', 'location', 'requester', 'approver', 'items'])
            ->withCount('items')
            ->filter($filters)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $allCounts = (clone $scopedBase)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $summary = [
            'total' => array_sum($allCounts),
            'pending' => (int) ($allCounts[PurchaseRequest::STATUS_SUBMITTED] ?? 0),
            'in_progress' => (int) (($allCounts[PurchaseRequest::STATUS_APPROVED] ?? 0) + ($allCounts[PurchaseRequest::STATUS_ORDERED] ?? 0)),
            'completed' => (int) (($allCounts[PurchaseRequest::STATUS_RECEIVED] ?? 0) + ($allCounts[PurchaseRequest::STATUS_COMPLETED] ?? 0)),
        ];

        $availableYears = PurchaseRequest::query()
            ->pluck('created_at')
            ->filter()
            ->map(fn ($dt): int => (int) \Carbon\Carbon::parse($dt)->format('Y'))
            ->push((int) now()->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        return view('procurement.index', [
            'requests' => $requests,
            'filters' => $filters,
            'statuses' => PurchaseRequest::STATUSES,
            'categories' => PurchaseRequest::CATEGORIES,
            'priorities' => PurchaseRequest::PRIORITIES,
            'departments' => Department::query()->orderBy('name')->get(),
            'availableYears' => $availableYears,
            'statusCounts' => $allCounts,
            'summary' => $summary,
        ]);
    }

    public function approvals(): View
    {
        $pendingRequests = PurchaseRequest::query()
            ->with(['department', 'location', 'requester', 'items'])
            ->where('status', PurchaseRequest::STATUS_SUBMITTED)
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->orderBy('created_at')
            ->get();

        $recentDecisions = PurchaseRequest::query()
            ->with(['requester', 'approver'])
            ->whereIn('status', [
                PurchaseRequest::STATUS_APPROVED,
                PurchaseRequest::STATUS_REVISION,
                PurchaseRequest::STATUS_REJECTED,
            ])
            ->whereNotNull('approved_at')
            ->orderByDesc('approved_at')
            ->limit(8)
            ->get();

        return view('procurement.approvals', [
            'pendingRequests' => $pendingRequests,
            'recentDecisions' => $recentDecisions,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return CsvExporter::download(
            'purchase-requests-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request, true);

        return \App\Support\XlsxExporter::download(
            'purchase-requests-'.now()->format('Ymd').'.xlsx',
            'Daftar Purchase Request',
            'DAFTAR PURCHASE REQUEST (PR) — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request, true);

        return \App\Support\DocxExporter::download(
            'purchase-requests-'.now()->format('Ymd').'.docx',
            'Daftar Purchase Request (PR)',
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
            return back()->with('error', 'File impor PR kosong atau format tabel tidak terbaca.');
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

        $colNk = $findCol(['nomor nk', 'nomor pr', 'no. pr', 'pr']);
        $colItem = $findCol(['permintaan', 'judul', 'item', 'nama barang']);
        $colQty = $findCol(['jumlah', 'qty']);
        $colPrice = $findCol(['harga', 'estimasi', 'total']);
        $colShip = $findCol(['ongkir', 'pengiriman']);
        $colDiv = $findCol(['divisi', 'departemen']);
        $colReq = $findCol(['penerima', 'pemohon', 'requester']);
        $colNote = $findCol(['keterangan', 'catatan', 'notes']);

        $mappedCols = array_filter([
            'Nomor NK/PR' => $colNk,
            'Permintaan' => $colItem,
            'Jumlah' => $colQty,
            'Harga' => $colPrice,
            'Ongkir' => $colShip,
            'Divisi' => $colDiv,
            'Pemohon/Penerima' => $colReq,
            'Keterangan' => $colNote,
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
        $currency = AppSetting::getValue('currency', 'IDR') ?? 'IDR';
        $newRows = [];
        $conflicts = [];
        $missingFieldsSummary = [];

        foreach ($parsed['rows'] as $row) {
            $itemName = trim((string) ($colItem !== null ? ($row[$colItem] ?? '') : ($row[0] ?? '')));
            $nkNumber = trim((string) ($colNk !== null ? ($row[$colNk] ?? '') : ''));
            if ($itemName === '' || strtoupper($nkNumber) === 'TOTAL') {
                continue;
            }

            $qty = max(1, (int) preg_replace('/[^\d]/', '', (string) ($colQty !== null ? ($row[$colQty] ?? '1') : '1')) ?: 1);
            $price = (float) preg_replace('/[^\d.]/', '', str_replace(',', '', (string) ($colPrice !== null ? ($row[$colPrice] ?? '0') : '0')));
            $ship = (float) preg_replace('/[^\d.]/', '', str_replace(',', '', (string) ($colShip !== null ? ($row[$colShip] ?? '0') : '0')));

            $divName = $colDiv !== null ? trim((string) ($row[$colDiv] ?? '')) : '';
            $dept = $divName !== '' ? $departments->first(fn ($d) => stripos($d->name, $divName) !== false || stripos($divName, $d->name) !== false) : null;
            $reqName = $colReq !== null ? (trim((string) ($row[$colReq] ?? '')) ?: ($request->user()?->name ?? 'Pengguna')) : ($request->user()?->name ?? 'Pengguna');
            $note = $colNote !== null ? trim((string) ($row[$colNote] ?? '')) : '';
            $cleanTitle = \Illuminate\Support\Str::limit($itemName, 180);

            $rowMissing = [];
            foreach ($mappedCols as $fieldLabel => $colIdx) {
                if (trim((string) ($row[$colIdx] ?? '')) === '') {
                    $rowMissing[] = $fieldLabel;
                    $missingFieldsSummary[$fieldLabel] = ($missingFieldsSummary[$fieldLabel] ?? 0) + 1;
                }
            }

            $payload = [
                'nk_number' => $nkNumber,
                'title' => $cleanTitle,
                'item_name' => $itemName,
                'qty' => $qty,
                'price' => $price,
                'ship' => $ship,
                'department_id' => $dept?->id,
                'department_name' => $dept?->name ?? ($divName ?: 'Umum'),
                'requester_name' => $reqName,
                'note' => $note,
                'preview_title' => ($nkNumber !== '' ? "[{$nkNumber}] " : '').$cleanTitle,
                'preview_meta' => "{$qty} unit · {$reqName} · ".($dept?->name ?? 'Umum'),
                'missing_fields' => $rowMissing,
            ];

            $existing = $nkNumber !== ''
                ? PurchaseRequest::query()->where('pr_number', $nkNumber)->first()
                : PurchaseRequest::query()
                    ->whereRaw('LOWER(title) = ?', [strtolower($cleanTitle)])
                    ->whereRaw('LOWER(requester_name) = ?', [strtolower($reqName)])
                    ->first();

            if ($existing) {
                $conflicts[] = [
                    'existing_id' => $existing->id,
                    'reason' => $nkNumber !== '' ? 'Nomor PR/NK Sama' : 'Judul & Pemohon Sama',
                    'incoming_title' => $payload['preview_title'],
                    'incoming_meta' => $payload['preview_meta'],
                    'existing_title' => "[{$existing->pr_number}] {$existing->title}",
                    'existing_meta' => "{$existing->requester_name} · ".$existing->statusLabel().' · '.$existing->formatMoney($existing->estimated_total),
                    'payload' => $payload,
                ];
            } else {
                $newRows[] = $payload;
            }
        }

        if ($conflicts === [] && $unmappedColumns === [] && $missingFieldsSummary === []) {
            foreach ($newRows as $item) {
                $this->createPrFromImport($item, $request->user(), $currency);
            }

            return back()->with('status', 'Berhasil mengimpor '.count($newRows).' Purchase Request baru.');
        }

        $token = \Illuminate\Support\Str::random(24);
        $request->session()->put("import_preview_{$token}", [
            'new_rows' => $newRows,
            'conflicts' => $conflicts,
        ]);

        return view('shared.import-preview', [
            'pageTitle' => 'Konfirmasi Impor Purchase Request',
            'moduleLabel' => 'Procurement Management',
            'backUrl' => route('procurement.index'),
            'confirmUrl' => route('procurement.import.confirm'),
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
            return redirect()->route('procurement.index')->with('error', 'Sesi pratinjau impor sudah kedaluwarsa. Silakan unggah ulang file.');
        }

        $decisions = (array) $request->input('decisions', []);
        $currency = AppSetting::getValue('currency', 'IDR') ?? 'IDR';
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($data['new_rows'] ?? [] as $item) {
            $this->createPrFromImport($item, $request->user(), $currency);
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
                $item['nk_number'] = '';
                $this->createPrFromImport($item, $request->user(), $currency);
                $created++;
                continue;
            }

            $existing = PurchaseRequest::query()->find($conflict['existing_id']);
            if ($existing) {
                $existing->update([
                    'title' => $item['title'],
                    'requester_name' => $item['requester_name'],
                    'department_id' => $item['department_id'],
                    'justification' => $item['note'] !== '' ? $item['note'] : $existing->justification,
                ]);
                $this->workflow->syncItems($existing, [[
                    'item_name' => $item['item_name'],
                    'specification' => $item['note'] ?: null,
                    'quantity' => $item['qty'],
                    'unit' => 'unit',
                    'estimated_unit_price' => $item['price'],
                    'shipping_cost' => $item['ship'],
                ]]);
                $updated++;
            }
        }

        return redirect()
            ->route('procurement.index')
            ->with('status', "Impor selesai: {$created} baru ditambahkan, {$updated} diperbarui, {$skipped} dilewati.");
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function createPrFromImport(array $item, ?\App\Models\User $user, string $currency): void
    {
        $nk = trim((string) ($item['nk_number'] ?? ''));
        $prNumber = $nk !== '' && ! PurchaseRequest::query()->where('pr_number', $nk)->exists()
            ? $nk
            : PurchaseRequest::generateNumber();

        $pr = PurchaseRequest::query()->create([
            'pr_number' => $prNumber,
            'title' => $item['title'],
            'category' => 'hardware',
            'priority' => 'normal',
            'status' => PurchaseRequest::STATUS_DRAFT,
            'requester_id' => $user?->id,
            'requester_name' => $item['requester_name'],
            'department_id' => $item['department_id'],
            'justification' => $item['note'] !== '' ? $item['note'] : 'Diimpor dari file pengadaan.',
            'currency' => $currency,
            'payment_method' => 'transfer',
        ]);

        $this->workflow->syncItems($pr, [[
            'item_name' => $item['item_name'],
            'specification' => $item['note'] ?: null,
            'quantity' => $item['qty'],
            'unit' => 'unit',
            'estimated_unit_price' => $item['price'],
            'shipping_cost' => $item['ship'],
        ]]);
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<mixed>>}
     */
    private function buildExportData(Request $request, bool $numericValues = false): array
    {
        $filters = [
            'status' => $request->query('status'),
            'category' => $request->query('category'),
            'priority' => $request->query('priority'),
            'department_id' => $request->integer('department') ?: null,
            'year' => $request->integer('year') ?: null,
            'q' => $request->query('q'),
        ];

        $requests = PurchaseRequest::query()
            ->with(['department', 'location', 'requester', 'approver'])
            ->withCount('items')
            ->when($filters['year'], fn ($q, $yr) => $q->whereYear('created_at', $yr))
            ->filter($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $headers = ['Nomor PR', 'Tanggal Dibuat', 'Judul Pengadaan', 'Kategori', 'Prioritas', 'Status', 'Pemohon', 'Departemen', 'Lokasi', 'Jumlah Item', 'Mata Uang', 'Total Estimasi', 'Disetujui Oleh', 'Vendor', 'Nomor PO', 'Realisasi Biaya', 'Tanggal PO', 'Tanggal Diterima'];

        $rows = $requests->map(static fn (PurchaseRequest $pr): array => [
            $pr->pr_number,
            $pr->created_at?->format('Y-m-d'),
            $pr->title,
            $pr->categoryLabel(),
            $pr->priorityLabel(),
            $pr->statusLabel(),
            $pr->requesterDisplayName(),
            $pr->department?->name,
            $pr->location?->name,
            (int) $pr->items_count,
            $pr->currency,
            $numericValues ? (float) $pr->estimated_total : $pr->estimated_total,
            $pr->approved_at ? $pr->approverDisplayName() : null,
            $pr->vendor_name,
            $pr->po_number,
            $numericValues && $pr->actual_total !== null ? (float) $pr->actual_total : $pr->actual_total,
            $pr->ordered_at?->format('Y-m-d'),
            $pr->received_at?->format('Y-m-d'),
        ]);

        return [$headers, $rows];
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $currency = AppSetting::getValue('currency', 'IDR') ?? 'IDR';

        $defaults = [
            'category' => 'hardware',
            'priority' => 'normal',
            'department_id' => $user?->department_id,
            'location_id' => $user?->location_id,
            'currency' => $currency,
        ];

        $diagnosticId = $request->integer('from_diagnostic');
        if ($diagnosticId > 0) {
            $diagnostic = DiagnosticReport::query()->find($diagnosticId);
            if ($diagnostic) {
                $snText = $diagnostic->serial_number ? " (S/N: {$diagnostic->serial_number})" : '';
                $defaults['title'] = mb_substr("Penggantian Perangkat {$diagnostic->hostname} ({$diagnostic->report_code})", 0, 180);
                $defaults['priority'] = $diagnostic->verdict === 'issue_found' ? 'high' : 'normal';
                $defaults['department_id'] = $diagnostic->department_id ?? $defaults['department_id'];
                $defaults['location_id'] = $diagnostic->location_id ?? $defaults['location_id'];
                $defaults['justification'] = "Pengajuan berdasarkan Diagnostic Report {$diagnostic->report_code} untuk perangkat {$diagnostic->hostname}{$snText}.\nKeluhan: {$diagnostic->symptom}\nKesimpulan diagnostik: {$diagnostic->summary}";
            }
        }

        return view('procurement.create', [
            'purchaseRequest' => new PurchaseRequest($defaults),
            'categories' => PurchaseRequest::CATEGORIES,
            'priorities' => PurchaseRequest::PRIORITIES,
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
            'currency' => $currency,
            'currencySymbol' => PurchaseRequest::CURRENCY_SYMBOLS[$currency] ?? $currency,
        ]);
    }

    public function store(PurchaseRequestFormRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $shouldSubmit = ($data['submit_action'] ?? 'draft') === 'submit';
        $currency = AppSetting::getValue('currency', 'IDR') ?? 'IDR';

        $purchaseRequest = PurchaseRequest::query()->create([
            'pr_number' => PurchaseRequest::generateNumber(),
            'title' => trim($data['title']),
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => $shouldSubmit ? PurchaseRequest::STATUS_SUBMITTED : PurchaseRequest::STATUS_DRAFT,
            'requester_id' => $user?->id,
            'requester_name' => $user?->name ?? 'Pengguna',
            'department_id' => $data['department_id'] ?? null,
            'location_id' => $data['location_id'] ?? null,
            'needed_by' => $data['needed_by'] ?? null,
            'justification' => trim($data['justification']),
            'currency' => $currency,
            'payment_method' => $data['payment_method'] ?? 'transfer',
            'other_fees' => max(0, (float) ($data['other_fees'] ?? 0)),
            'discount_amount' => max(0, (float) ($data['discount_amount'] ?? 0)),
        ]);

        $this->workflow->syncItems($purchaseRequest, $data['items']);

        $this->workflow->recordActivity(
            $purchaseRequest,
            $user,
            'created',
            "Membuat Purchase Request {$purchaseRequest->pr_number}: {$purchaseRequest->title}",
            null,
            PurchaseRequest::STATUS_DRAFT,
        );

        if ($shouldSubmit) {
            $this->workflow->recordActivity(
                $purchaseRequest,
                $user,
                'submitted',
                "Mengajukan {$purchaseRequest->pr_number} untuk persetujuan Supervisor IT.",
                PurchaseRequest::STATUS_DRAFT,
                PurchaseRequest::STATUS_SUBMITTED,
            );

            $this->workflow->notifyPermissionHolders(
                $purchaseRequest,
                'procurement.approve',
                'approval_needed',
                "PR Baru Menunggu Persetujuan ({$purchaseRequest->pr_number})",
                "{$purchaseRequest->requester_name} mengajukan \"{$purchaseRequest->title}\" senilai {$purchaseRequest->formatMoney($purchaseRequest->estimated_total)}.",
                $user?->id,
            );
        }

        $notice = $shouldSubmit
            ? "Purchase Request {$purchaseRequest->pr_number} berhasil dibuat dan diajukan ke Supervisor IT."
            : "Draft Purchase Request {$purchaseRequest->pr_number} berhasil disimpan.";

        return redirect()
            ->route('procurement.requests.show', $purchaseRequest)
            ->with('status', $notice);
    }

    public function show(PurchaseRequest $purchaseRequest, ToolkitRegistry $registry): View
    {
        $purchaseRequest->load(['items', 'department', 'location', 'requester', 'approver', 'supplier', 'activities.actor', 'handovers.department', 'handovers.location', 'handovers.handedOverBy']);

        return view('procurement.show', [
            'purchaseRequest' => $purchaseRequest,
            'suppliers' => Supplier::query()->active()->orderBy('name')->get(),
            'companyProfile' => $registry->companyProfile(),
            'itamStatus' => $registry->itamStatus(),
        ]);
    }

    public function edit(Request $request, PurchaseRequest $purchaseRequest): View
    {
        abort_unless($purchaseRequest->canBeEditedBy($request->user()), 403);

        $purchaseRequest->load('items');
        $currency = $purchaseRequest->currency ?: (AppSetting::getValue('currency', 'IDR') ?? 'IDR');

        return view('procurement.edit', [
            'purchaseRequest' => $purchaseRequest,
            'categories' => PurchaseRequest::CATEGORIES,
            'priorities' => PurchaseRequest::PRIORITIES,
            'departments' => Department::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $purchaseRequest->department_id))
                ->orderBy('name')
                ->get(),
            'locations' => Location::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $purchaseRequest->location_id))
                ->orderBy('name')
                ->get(),
            'currency' => $currency,
            'currencySymbol' => PurchaseRequest::CURRENCY_SYMBOLS[$currency] ?? $currency,
        ]);
    }

    public function update(PurchaseRequestFormRequest $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($purchaseRequest->canBeEditedBy($user), 403);

        $data = $request->validated();
        $oldStatus = $purchaseRequest->status;
        $shouldSubmit = ($data['submit_action'] ?? 'draft') === 'submit';
        $nextStatus = $shouldSubmit ? PurchaseRequest::STATUS_SUBMITTED : $oldStatus;

        $purchaseRequest->update([
            'title' => trim($data['title']),
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => $nextStatus,
            'department_id' => $data['department_id'] ?? null,
            'location_id' => $data['location_id'] ?? null,
            'needed_by' => $data['needed_by'] ?? null,
            'justification' => trim($data['justification']),
            'payment_method' => $data['payment_method'] ?? ($purchaseRequest->payment_method ?? 'transfer'),
            'other_fees' => max(0, (float) ($data['other_fees'] ?? 0)),
            'discount_amount' => max(0, (float) ($data['discount_amount'] ?? 0)),
        ]);

        $this->workflow->syncItems($purchaseRequest, $data['items']);

        $this->workflow->recordActivity(
            $purchaseRequest,
            $user,
            'updated',
            "Memperbarui rincian Purchase Request {$purchaseRequest->pr_number}.",
            $oldStatus,
            $nextStatus,
        );

        if ($shouldSubmit && $oldStatus !== PurchaseRequest::STATUS_SUBMITTED) {
            $this->workflow->recordActivity(
                $purchaseRequest,
                $user,
                'submitted',
                "Mengajukan {$purchaseRequest->pr_number} kembali untuk persetujuan Supervisor IT.",
                $oldStatus,
                PurchaseRequest::STATUS_SUBMITTED,
            );

            $this->workflow->notifyPermissionHolders(
                $purchaseRequest,
                'procurement.approve',
                'approval_needed',
                "PR Menunggu Persetujuan ({$purchaseRequest->pr_number})",
                "{$purchaseRequest->requester_name} mengajukan \"{$purchaseRequest->title}\" untuk ditinjau Supervisor IT.",
                $user?->id,
            );
        }

        $notice = $shouldSubmit
            ? "Purchase Request {$purchaseRequest->pr_number} diperbarui dan diajukan ke Supervisor IT."
            : "Perubahan Purchase Request {$purchaseRequest->pr_number} berhasil disimpan.";

        return redirect()
            ->route('procurement.requests.show', $purchaseRequest)
            ->with('status', $notice);
    }

    public function submit(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($purchaseRequest->canBeSubmittedBy($user), 403);

        if ($purchaseRequest->items()->count() === 0) {
            return back()->with('error', 'PR belum memiliki item barang/jasa. Tambahkan minimal 1 item sebelum mengajukan.');
        }

        $oldStatus = $purchaseRequest->status;
        $purchaseRequest->update(['status' => PurchaseRequest::STATUS_SUBMITTED]);

        $this->workflow->recordActivity(
            $purchaseRequest,
            $user,
            'submitted',
            "Mengajukan {$purchaseRequest->pr_number} untuk persetujuan Supervisor IT.",
            $oldStatus,
            PurchaseRequest::STATUS_SUBMITTED,
        );

        $this->workflow->notifyPermissionHolders(
            $purchaseRequest,
            'procurement.approve',
            'approval_needed',
            "PR Baru Menunggu Persetujuan ({$purchaseRequest->pr_number})",
            "{$purchaseRequest->requester_name} mengajukan \"{$purchaseRequest->title}\" senilai {$purchaseRequest->formatMoney($purchaseRequest->estimated_total)}.",
            $user?->id,
        );

        return redirect()
            ->route('procurement.requests.show', $purchaseRequest)
            ->with('status', "Purchase Request {$purchaseRequest->pr_number} berhasil diajukan ke Supervisor IT.");
    }

    public function decide(ApprovalDecisionRequest $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($purchaseRequest->canBeReviewedBy($user), 403);

        $data = $request->validated();
        $decision = $data['decision'];
        $notes = isset($data['approval_notes']) ? trim((string) $data['approval_notes']) : null;
        $oldStatus = $purchaseRequest->status;

        $map = [
            'approve' => [
                'status' => PurchaseRequest::STATUS_APPROVED,
                'action' => 'approved',
                'type' => 'approved',
                'summary' => "Menyetujui Purchase Request {$purchaseRequest->pr_number}.",
                'notif_title' => "PR Disetujui ({$purchaseRequest->pr_number})",
                'notif_message' => "Supervisor IT ({$user?->name}) menyetujui \"{$purchaseRequest->title}\". Siap diproses Procurement.",
                'flash' => "Purchase Request {$purchaseRequest->pr_number} disetujui dan siap diproses Procurement.",
            ],
            'revision' => [
                'status' => PurchaseRequest::STATUS_REVISION,
                'action' => 'revision_requested',
                'type' => 'revision',
                'summary' => "Meminta revisi untuk Purchase Request {$purchaseRequest->pr_number}.",
                'notif_title' => "PR Perlu Revisi ({$purchaseRequest->pr_number})",
                'notif_message' => "{$user?->name} meminta revisi pada \"{$purchaseRequest->title}\": {$notes}",
                'flash' => "Purchase Request {$purchaseRequest->pr_number} dikembalikan ke pemohon untuk revisi.",
            ],
            'reject' => [
                'status' => PurchaseRequest::STATUS_REJECTED,
                'action' => 'rejected',
                'type' => 'rejected',
                'summary' => "Menolak Purchase Request {$purchaseRequest->pr_number}.",
                'notif_title' => "PR Ditolak ({$purchaseRequest->pr_number})",
                'notif_message' => "{$user?->name} menolak \"{$purchaseRequest->title}\": {$notes}",
                'flash' => "Purchase Request {$purchaseRequest->pr_number} ditolak.",
            ],
        ];

        $cfg = $map[$decision];

        $purchaseRequest->update([
            'status' => $cfg['status'],
            'approved_by' => $user?->id,
            'approved_by_name' => $user?->name,
            'approved_at' => now(),
            'approval_notes' => $notes !== '' ? $notes : null,
        ]);

        $this->workflow->recordActivity(
            $purchaseRequest,
            $user,
            $cfg['action'],
            $cfg['summary'],
            $oldStatus,
            $cfg['status'],
            $notes,
        );

        // Notifikasi ke pemohon PR
        $this->workflow->notifyUser(
            $purchaseRequest->requester_id,
            $purchaseRequest,
            $cfg['type'],
            $cfg['notif_title'],
            $cfg['notif_message'],
        );

        // Bila disetujui, kirim juga notifikasi ke tim Procurement / Purchasing
        if ($decision === 'approve') {
            $this->workflow->notifyPermissionHolders(
                $purchaseRequest,
                'procurement.process',
                'purchasing_update',
                "PR Siap Diproses Purchasing ({$purchaseRequest->pr_number})",
                "\"{$purchaseRequest->title}\" telah disetujui Supervisor IT dan siap dibuatkan PO.",
                $user?->id,
            );
        }

        return redirect()
            ->route('procurement.requests.show', $purchaseRequest)
            ->with('status', $cfg['flash']);
    }

    public function updatePurchasing(PurchasingUpdateRequest $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($purchaseRequest->canBeProcessedBy($user), 403);

        $data = $request->validated();
        $oldStatus = $purchaseRequest->status;
        $newStatus = $data['status'];

        $orderedAt = $data['ordered_at'] ?? $purchaseRequest->ordered_at?->format('Y-m-d') ?? now()->format('Y-m-d');
        $receivedAt = $data['received_at'] ?? $purchaseRequest->received_at?->format('Y-m-d');
        if (in_array($newStatus, [PurchaseRequest::STATUS_RECEIVED, PurchaseRequest::STATUS_COMPLETED], true) && ! $receivedAt) {
            $receivedAt = now()->format('Y-m-d');
        }

        $supplier = ! empty($data['supplier_id']) ? Supplier::query()->find($data['supplier_id']) : null;
        $vendorName = $supplier?->name ?? trim((string) ($data['vendor_name'] ?? ''));
        $vendorContact = isset($data['vendor_contact']) && trim((string) $data['vendor_contact']) !== ''
            ? trim((string) $data['vendor_contact'])
            : ($supplier ? trim(implode(' / ', array_filter([$supplier->contact, $supplier->phone, $supplier->email]))) : null);

        $actualTotal = $data['actual_total'] ?? null;

        $purchaseRequest->update([
            'status' => $newStatus,
            'supplier_id' => $supplier?->id,
            'vendor_name' => $vendorName,
            'vendor_contact' => $vendorContact !== '' ? $vendorContact : null,
            'po_number' => isset($data['po_number']) && trim((string) $data['po_number']) !== ''
                ? trim((string) $data['po_number'])
                : null,
            'actual_total' => $actualTotal !== null && $actualTotal !== ''
                ? round((float) $actualTotal, 2)
                : $purchaseRequest->actual_total,
            'ordered_at' => $orderedAt,
            'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
            'received_at' => $receivedAt,
            'purchasing_notes' => isset($data['purchasing_notes']) && trim((string) $data['purchasing_notes']) !== ''
                ? trim((string) $data['purchasing_notes'])
                : null,
        ]);

        $action = match ($newStatus) {
            PurchaseRequest::STATUS_RECEIVED => 'received',
            PurchaseRequest::STATUS_COMPLETED => 'completed',
            default => 'po_updated',
        };

        $poText = $purchaseRequest->po_number ? " (PO: {$purchaseRequest->po_number})" : '';
        $summary = match ($newStatus) {
            PurchaseRequest::STATUS_RECEIVED => "Mencatat barang diterima dari {$purchaseRequest->vendor_name}{$poText}.",
            PurchaseRequest::STATUS_COMPLETED => "Menyelesaikan pengadaan {$purchaseRequest->pr_number}{$poText}.",
            default => "Memperbarui proses pembelian ke vendor {$purchaseRequest->vendor_name}{$poText}.",
        };

        $this->workflow->recordActivity(
            $purchaseRequest,
            $user,
            $action,
            $summary,
            $oldStatus,
            $newStatus,
            $purchaseRequest->purchasing_notes,
        );

        $notifType = match ($newStatus) {
            PurchaseRequest::STATUS_RECEIVED => 'received',
            PurchaseRequest::STATUS_COMPLETED => 'completed',
            default => 'purchasing_update',
        };

        $notifTitle = match ($newStatus) {
            PurchaseRequest::STATUS_RECEIVED => "Barang Diterima ({$purchaseRequest->pr_number})",
            PurchaseRequest::STATUS_COMPLETED => "Pengadaan Selesai ({$purchaseRequest->pr_number})",
            default => "Proses Pembelian Diperbarui ({$purchaseRequest->pr_number})",
        };

        $this->workflow->notifyUser(
            $purchaseRequest->requester_id,
            $purchaseRequest,
            $notifType,
            $notifTitle,
            $summary,
        );

        return redirect()
            ->route('procurement.requests.show', $purchaseRequest)
            ->with('status', 'Status proses Procurement / Purchasing berhasil diperbarui.');
    }

    public function cancel(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($purchaseRequest->canBeCancelledBy($user), 403);

        $oldStatus = $purchaseRequest->status;
        $purchaseRequest->update(['status' => PurchaseRequest::STATUS_CANCELLED]);

        $this->workflow->recordActivity(
            $purchaseRequest,
            $user,
            'cancelled',
            "Membatalkan Purchase Request {$purchaseRequest->pr_number}.",
            $oldStatus,
            PurchaseRequest::STATUS_CANCELLED,
        );

        return redirect()
            ->route('procurement.requests.show', $purchaseRequest)
            ->with('status', "Purchase Request {$purchaseRequest->pr_number} telah dibatalkan.");
    }

    public function destroy(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        abort_unless($purchaseRequest->canBeDeletedBy($request->user()), 403);

        $number = $purchaseRequest->pr_number;
        $purchaseRequest->delete();

        return redirect()
            ->route('procurement.index')
            ->with('status', "Draft Purchase Request {$number} berhasil dihapus.");
    }
}
