<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\PurchaseRequest;
use App\Support\ToolkitRegistry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Laporan Pengadaan per periode bulan/tahun yang siap cetak / simpan PDF.
     */
    public function __invoke(Request $request, ToolkitRegistry $registry): View
    {
        $now = now();
        $year = (int) $request->query('year', (int) $now->format('Y'));
        $monthParam = $request->query('month', 'all');
        $month = $monthParam === 'all' ? null : max(1, min(12, (int) $monthParam));
        $search = trim((string) $request->query('q', ''));

        $query = PurchaseRequest::query()
            ->with(['department', 'location', 'requester', 'approver'])
            ->withCount('handovers')
            ->whereYear('created_at', $year)
            ->orderByDesc('created_at');

        if ($month !== null) {
            $query->whereMonth('created_at', $month);
        }

        if ($search !== '') {
            $query->filter(['q' => $search]);
        }

        $requests = $query->get();

        $currency = AppSetting::getValue('currency', 'IDR') ?? 'IDR';
        $formatter = new PurchaseRequest(['currency' => $currency]);

        $byStatus = [];
        foreach (PurchaseRequest::STATUSES as $key => $label) {
            $count = $requests->where('status', $key)->count();
            if ($count > 0) {
                $byStatus[$key] = ['label' => $label, 'count' => $count];
            }
        }

        $byCategory = [];
        foreach (PurchaseRequest::CATEGORIES as $key => $label) {
            $group = $requests->where('category', $key);
            if ($group->isNotEmpty()) {
                $byCategory[$key] = [
                    'label' => $label,
                    'count' => $group->count(),
                    'estimated' => (float) $group->sum('estimated_total'),
                    'actual' => (float) $group->sum(fn (PurchaseRequest $pr): float => (float) ($pr->actual_total ?? 0)),
                ];
            }
        }

        $byCategory = collect($byCategory)
            ->sortByDesc(fn (array $row): float => max($row['actual'], $row['estimated']))
            ->values()
            ->all();

        $byDepartment = $requests
            ->groupBy(fn (PurchaseRequest $pr): string => $pr->department?->name ?? 'Tanpa Departemen')
            ->map(fn ($group, string $name): array => [
                'name' => $name,
                'count' => $group->count(),
                'estimated' => (float) $group->sum('estimated_total'),
                'actual' => (float) $group->sum(fn (PurchaseRequest $pr): float => (float) ($pr->actual_total ?? 0)),
            ])
            ->sortByDesc(fn (array $row): float => max($row['actual'], $row['estimated']))
            ->values();

        $activeRequests = $requests->reject(fn (PurchaseRequest $pr): bool => in_array($pr->status, [
            PurchaseRequest::STATUS_REJECTED,
            PurchaseRequest::STATUS_CANCELLED,
        ], true));

        $summary = [
            'total_pr' => $requests->count(),
            'approved_or_beyond' => $requests->whereIn('status', [
                PurchaseRequest::STATUS_APPROVED,
                PurchaseRequest::STATUS_ORDERED,
                PurchaseRequest::STATUS_RECEIVED,
                PurchaseRequest::STATUS_COMPLETED,
            ])->count(),
            'completed' => $requests->whereIn('status', [
                PurchaseRequest::STATUS_RECEIVED,
                PurchaseRequest::STATUS_COMPLETED,
            ])->count(),
            'estimated_total' => (float) $activeRequests->sum('estimated_total'),
            'actual_total' => (float) $activeRequests->sum(fn (PurchaseRequest $pr): float => (float) ($pr->actual_total ?? 0)),
        ];

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $periodLabel = $month !== null
            ? ($months[$month] ?? $month).' '.$year
            : 'Sepanjang Tahun '.$year;

        return view('procurement.reports', [
            'requests' => $requests,
            'year' => $year,
            'month' => $month,
            'months' => $months,
            'search' => $search,
            'periodLabel' => $periodLabel,
            'summary' => $summary,
            'byStatus' => $byStatus,
            'byCategory' => $byCategory,
            'byDepartment' => $byDepartment,
            'formatter' => $formatter,
            'companyProfile' => $registry->companyProfile(),
        ]);
    }

    public function exportXlsx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$filenameBase, $periodLabel, $headers, $rows] = $this->buildReportExportData($request);

        return \App\Support\XlsxExporter::download(
            $filenameBase.'.xlsx',
            'Laporan Pengadaan',
            'LAPORAN PENGADAAN IT — '.$periodLabel,
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$filenameBase, $periodLabel, $headers, $rows] = $this->buildReportExportData($request);

        return \App\Support\DocxExporter::download(
            $filenameBase.'.docx',
            'Laporan Pengadaan IT — '.$periodLabel,
            $headers,
            $rows
        );
    }

    public function exportCsv(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$filenameBase, , $headers, $rows] = $this->buildReportExportData($request);

        return \App\Support\CsvExporter::download(
            $filenameBase.'.csv',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: string, 1: string, 2: list<string>, 3: list<list<mixed>>}
     */
    private function buildReportExportData(Request $request): array
    {
        $year = (int) $request->integer('year', (int) now()->year);
        $monthParam = $request->query('month');
        $month = ($monthParam === 'all' || $monthParam === null || $monthParam === '')
            ? null
            : max(1, min(12, (int) $monthParam));
        $search = trim((string) $request->query('q', ''));

        $query = PurchaseRequest::with(['department', 'items', 'handovers'])
            ->whereYear('created_at', $year)
            ->orderBy('created_at')
            ->orderBy('id');

        if ($month !== null) {
            $query->whereMonth('created_at', $month);
        }

        if ($search !== '') {
            $query->filter(['q' => $search]);
        }

        $requests = $query->get();

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $periodLabel = $month !== null
            ? ($months[$month] ?? $month).' '.$year
            : 'Sepanjang Tahun '.$year;

        $headers = [
            'NO',
            'NOMOR NK',
            'TANGGAL PEMBUATAN',
            'DIVISI',
            'PERMINTAAN',
            'JUMLAH',
            'HARGA',
            'ONGKIR',
            'STATUS',
            'PENERIMA',
            'TANGGAL TERIMA',
            'KETERANGAN',
            'BULAN',
        ];

        $rows = [];
        $no = 1;
        $totalQty = 0;
        $totalHarga = 0.0;
        $totalOngkir = 0.0;

        foreach ($requests as $pr) {
            $handover = $pr->handovers->sortByDesc('handover_date')->first();
            $divisi = $pr->department?->name ?? '-';
            $statusLabel = PurchaseRequest::STATUSES[$pr->status] ?? $pr->status;
            $penerima = $handover?->recipient_name ?? $pr->requester_name ?? '-';
            $tglTerima = $handover?->handover_date?->format('d/m/Y')
                ?? $pr->received_at?->format('d/m/Y')
                ?? '-';
            $tglBuat = $pr->created_at?->format('d/m/Y') ?? '-';
            $bulan = $pr->created_at ? ($months[(int) $pr->created_at->month] ?? '-') : '-';

            if ($pr->items->isEmpty()) {
                $harga = (float) ($pr->actual_total ?? $pr->estimated_total ?? 0);
                $totalQty += 1;
                $totalHarga += $harga;

                $rows[] = [
                    $no++,
                    $pr->pr_number,
                    $tglBuat,
                    $divisi,
                    $pr->title,
                    1,
                    $harga,
                    0,
                    $statusLabel,
                    $penerima,
                    $tglTerima,
                    $pr->purchasing_notes ?? $pr->approval_notes ?? $pr->justification ?? '-',
                    $bulan,
                ];
                continue;
            }

            foreach ($pr->items as $item) {
                $noteText = (string) ($item->specification ?? '');
                $ongkir = (float) ($item->shipping_cost ?? 0);
                if ($ongkir <= 0 && preg_match('/Ongkir:\s*Rp?\s*([0-9.,]+)/i', $noteText, $m)) {
                    $ongkir = (float) str_replace(['.', ','], ['', '.'], $m[1]);
                }

                $harga = (float) ($item->estimated_unit_price ?? 0);
                $qty = (int) $item->quantity;
                $ket = trim(preg_replace('/\|?\s*Ongkir:\s*Rp?\s*[0-9.,]+/i', '', $noteText));
                if ($ket === '') {
                    $ket = $pr->purchasing_notes ?? $pr->approval_notes ?? '-';
                }

                $totalQty += $qty;
                $totalHarga += $harga;
                $totalOngkir += $ongkir;

                $rows[] = [
                    $no++,
                    $pr->pr_number,
                    $tglBuat,
                    $divisi,
                    $item->item_name,
                    $qty,
                    $harga,
                    $ongkir,
                    $statusLabel,
                    $penerima,
                    $tglTerima,
                    $ket,
                    $bulan,
                ];
            }
        }

        if ($rows !== []) {
            $rows[] = [
                null,
                'TOTAL',
                '',
                '',
                '',
                $totalQty,
                $totalHarga,
                $totalOngkir,
                '',
                '',
                '',
                '',
                '',
            ];
        }

        $filenameBase = sprintf('laporan-pengadaan-%s-%s', $year, $month !== null ? str_pad((string) $month, 2, '0', STR_PAD_LEFT) : 'all');

        return [$filenameBase, $periodLabel, $headers, $rows];
    }
}
