<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\HandoverRequest;
use App\Models\ActivityReport;
use App\Models\Department;
use App\Models\Location;
use App\Models\ProcurementHandover;
use App\Models\PurchaseRequest;
use App\Support\CsvExporter;
use App\Support\ProcurementWorkflow;
use App\Support\ToolkitRegistry;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HandoverController extends Controller
{
    public function __construct(
        private readonly ProcurementWorkflow $workflow,
    ) {}

    public function index(Request $request): View
    {
        $rawMonth = is_string($request->query('month')) ? trim($request->query('month')) : '';
        $filters = [
            'department_id' => $request->integer('department') ?: null,
            'month' => preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : '',
            'q' => is_string($request->query('q')) ? trim($request->query('q')) : '',
        ];

        $handovers = ProcurementHandover::query()
            ->with(['purchaseRequest', 'department', 'location', 'handedOverBy'])
            ->filter($filters)
            ->orderByDesc('handover_date')
            ->orderByDesc('id')
            ->get();

        return view('procurement.handovers.index', [
            'handovers' => $handovers,
            'filters' => $filters,
            'departments' => Department::query()->orderBy('name')->get(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return CsvExporter::download(
            'serah-terima-pengadaan-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\XlsxExporter::download(
            'serah-terima-pengadaan-'.now()->format('Ymd').'.xlsx',
            'Serah Terima (BAST)',
            'DAFTAR SERAH TERIMA BARANG (BAST) — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\DocxExporter::download(
            'serah-terima-pengadaan-'.now()->format('Ymd').'.docx',
            'Daftar Serah Terima Barang (BAST)',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<mixed>>}
     */
    private function buildExportData(Request $request): array
    {
        $rawMonth = is_string($request->query('month')) ? trim($request->query('month')) : '';
        $filters = [
            'department_id' => $request->integer('department') ?: null,
            'month' => preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : '',
            'q' => is_string($request->query('q')) ? trim($request->query('q')) : '',
        ];

        $handovers = ProcurementHandover::query()
            ->with(['purchaseRequest', 'department', 'location', 'handedOverBy'])
            ->filter($filters)
            ->orderByDesc('handover_date')
            ->orderByDesc('id')
            ->get();

        $headers = ['Kode BAST', 'Tanggal Serah Terima', 'Nomor PR', 'Judul Pengadaan', 'Nama Penerima', 'Jabatan Penerima', 'Departemen', 'Lokasi', 'Diserahkan Oleh', 'Rincian Barang', 'Kondisi & Catatan'];

        $rows = $handovers->map(static fn (ProcurementHandover $h): array => [
            $h->handover_code,
            $h->handover_date?->format('Y-m-d'),
            $h->purchaseRequest?->pr_number,
            $h->purchaseRequest?->title,
            $h->recipient_name,
            $h->recipient_title,
            $h->department?->name,
            $h->location?->name,
            $h->handedOverByDisplayName(),
            $h->items_summary,
            $h->condition_notes,
        ]);

        return [$headers, $rows];
    }

    public function create(Request $request): View
    {
        $selectedPr = null;
        $prId = $request->integer('purchase_request');
        if ($prId > 0) {
            $selectedPr = PurchaseRequest::query()
                ->with(['items', 'requester'])
                ->whereIn('status', ProcurementHandover::ELIGIBLE_PR_STATUSES)
                ->find($prId);
        }

        $defaults = [
            'purchase_request_id' => $selectedPr?->id,
            'handover_date' => now()->toDateString(),
            'recipient_name' => $selectedPr?->requesterDisplayName() ?? '',
            'department_id' => $selectedPr?->department_id,
            'location_id' => $selectedPr?->location_id,
            'items_summary' => $selectedPr
                ? $selectedPr->items->map(fn ($item): string => "- {$item->item_name} ({$item->quantity} {$item->unit})")->implode("\n")
                : '',
            'condition_notes' => 'Barang diterima dalam kondisi baik dan lengkap.',
        ];

        return view('procurement.handovers.create', [
            'handover' => new ProcurementHandover($defaults),
            'eligibleRequests' => PurchaseRequest::query()
                ->whereIn('status', ProcurementHandover::ELIGIBLE_PR_STATUSES)
                ->orderByDesc('created_at')
                ->get(['id', 'pr_number', 'title', 'status']),
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(HandoverRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $handoverDate = Carbon::parse($data['handover_date']);

        $handover = ProcurementHandover::query()->create([
            'handover_code' => ProcurementHandover::generateCode($handoverDate),
            'purchase_request_id' => $data['purchase_request_id'],
            'handover_date' => $handoverDate->toDateString(),
            'recipient_name' => trim($data['recipient_name']),
            'recipient_title' => isset($data['recipient_title']) && trim((string) $data['recipient_title']) !== ''
                ? trim((string) $data['recipient_title'])
                : null,
            'department_id' => $data['department_id'] ?? null,
            'location_id' => $data['location_id'] ?? null,
            'handed_over_by' => $user?->id,
            'handed_over_by_name' => $user?->name ?? 'IT Support',
            'items_summary' => trim($data['items_summary']),
            'condition_notes' => isset($data['condition_notes']) && trim((string) $data['condition_notes']) !== ''
                ? trim((string) $data['condition_notes'])
                : null,
        ]);

        $handover->load(['purchaseRequest', 'department']);
        $deptSuffix = $handover->department ? " ({$handover->department->name})" : '';

        if ($handover->purchaseRequest) {
            $this->workflow->recordActivity(
                $handover->purchaseRequest,
                $user,
                'handover',
                "Mencatat serah terima {$handover->handover_code} kepada {$handover->recipient_name}{$deptSuffix}.",
                $handover->purchaseRequest->status,
                $handover->purchaseRequest->status,
                $handover->condition_notes,
            );
        }

        // Otomatis catat ke Activity Report agar langsung masuk rekap Monthly Report
        $prRef = $handover->purchaseRequest?->pr_number ? " ({$handover->purchaseRequest->pr_number})" : '';
        ActivityReport::query()->create([
            'activity_code' => ActivityReport::generateCode($handoverDate),
            'activity_date' => $handoverDate->toDateString(),
            'title' => "Serah Terima {$handover->handover_code} — {$handover->recipient_name}{$prRef}",
            'category' => 'hardware',
            'status' => 'completed',
            'department_id' => $handover->department_id,
            'location_id' => $handover->location_id,
            'requester_name' => $handover->recipient_name,
            'technician_id' => $user?->id,
            'description' => $handover->items_summary,
            'resolution' => $handover->condition_notes ?: 'Serah terima perangkat selesai dan tercatat.',
        ]);

        return redirect()
            ->route('procurement.handovers.show', $handover)
            ->with('status', "Serah terima {$handover->handover_code} berhasil dicatat dan otomatis masuk ke Activity Report.");
    }

    public function show(ProcurementHandover $handover, ToolkitRegistry $registry): View
    {
        $handover->load(['purchaseRequest.department', 'department', 'location', 'handedOverBy']);

        return view('procurement.handovers.show', [
            'handover' => $handover,
            'companyProfile' => $registry->companyProfile(),
            'itamStatus' => $registry->itamStatus(),
        ]);
    }

    public function edit(ProcurementHandover $handover): View
    {
        return view('procurement.handovers.edit', [
            'handover' => $handover,
            'eligibleRequests' => PurchaseRequest::query()
                ->where(fn ($q) => $q->whereIn('status', ProcurementHandover::ELIGIBLE_PR_STATUSES)->orWhere('id', $handover->purchase_request_id))
                ->orderByDesc('created_at')
                ->get(['id', 'pr_number', 'title', 'status']),
            'departments' => Department::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $handover->department_id))
                ->orderBy('name')
                ->get(),
            'locations' => Location::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $handover->location_id))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(HandoverRequest $request, ProcurementHandover $handover): RedirectResponse
    {
        $data = $request->validated();

        $handover->update([
            'purchase_request_id' => $data['purchase_request_id'],
            'handover_date' => $data['handover_date'],
            'recipient_name' => trim($data['recipient_name']),
            'recipient_title' => isset($data['recipient_title']) && trim((string) $data['recipient_title']) !== ''
                ? trim((string) $data['recipient_title'])
                : null,
            'department_id' => $data['department_id'] ?? null,
            'location_id' => $data['location_id'] ?? null,
            'items_summary' => trim($data['items_summary']),
            'condition_notes' => isset($data['condition_notes']) && trim((string) $data['condition_notes']) !== ''
                ? trim((string) $data['condition_notes'])
                : null,
        ]);

        return redirect()
            ->route('procurement.handovers.show', $handover)
            ->with('status', "Data serah terima {$handover->handover_code} berhasil diperbarui.");
    }

    public function destroy(ProcurementHandover $handover): RedirectResponse
    {
        $code = $handover->handover_code;
        $handover->delete();

        return redirect()
            ->route('procurement.handovers.index')
            ->with('status', "Catatan serah terima {$code} berhasil dihapus.");
    }
}
