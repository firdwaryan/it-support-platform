<?php

namespace App\Http\Controllers\Documentation;

use App\Http\Controllers\Controller;
use App\Models\ActivityReport;
use App\Models\AppSetting;
use App\Models\DiagnosticReport;
use App\Models\ProcurementHandover;
use App\Models\PurchaseRequest;
use App\Support\ToolkitRegistry;
use App\Support\XlsxExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonthlyReportController extends Controller
{
    /**
     * Ringkasan Laporan Bulanan (Monthly Report) otomatis dari Activity Report & Diagnostic Report.
     */
    public function __invoke(Request $request, ToolkitRegistry $registry): View
    {
        $rawMonth = is_string($request->query('month')) ? trim($request->query('month')) : '';
        $month = preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : now()->format('Y-m');

        [$year, $monthNum] = array_map('intval', explode('-', $month));
        $period = Carbon::createFromDate($year, $monthNum, 1);

        $activities = ActivityReport::query()
            ->with(['department', 'location', 'technician'])
            ->whereYear('activity_date', $year)
            ->whereMonth('activity_date', $monthNum)
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get();

        $diagnostics = DiagnosticReport::query()
            ->with(['department', 'technician'])
            ->whereYear('checked_at', $year)
            ->whereMonth('checked_at', $monthNum)
            ->orderByDesc('checked_at')
            ->get();

        $procurements = PurchaseRequest::query()
            ->with(['department', 'requester'])
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $monthNum)
            ->orderByDesc('created_at')
            ->get();

        $activeProcurements = $procurements->reject(fn (PurchaseRequest $pr): bool => in_array($pr->status, [
            PurchaseRequest::STATUS_REJECTED,
            PurchaseRequest::STATUS_CANCELLED,
        ], true));

        $currency = AppSetting::getValue('currency', 'IDR') ?? 'IDR';
        $moneyFormatter = new PurchaseRequest(['currency' => $currency]);

        $totalActivities = $activities->count();
        $completedCount = $activities->where('status', 'completed')->count();
        $inProgressCount = $activities->where('status', 'in_progress')->count();
        $pendingCount = $activities->where('status', 'pending')->count();
        $completionRate = $totalActivities > 0 ? (int) round(($completedCount / $totalActivities) * 100) : 0;
        $totalMinutes = (int) $activities->sum('duration_minutes');

        $byCategory = $activities
            ->groupBy('category')
            ->map(fn ($items, $key) => [
                'label' => ActivityReport::CATEGORIES[$key] ?? ucfirst((string) $key),
                'count' => $items->count(),
                'minutes' => (int) $items->sum('duration_minutes'),
                'pct' => $totalActivities > 0 ? (int) round(($items->count() / $totalActivities) * 100) : 0,
            ])
            ->sortByDesc('count')
            ->values();

        $byDepartment = $activities
            ->groupBy(fn (ActivityReport $item) => $item->department?->name ?? 'Tanpa Departemen')
            ->map(fn ($items, $name) => [
                'label' => $name,
                'count' => $items->count(),
                'pct' => $totalActivities > 0 ? (int) round(($items->count() / $totalActivities) * 100) : 0,
            ])
            ->sortByDesc('count')
            ->values();

        $byTechnician = $activities
            ->groupBy(fn (ActivityReport $item) => $item->technician?->name ?? 'Belum Ditugaskan')
            ->map(fn ($items, $name) => [
                'label' => $name,
                'count' => $items->count(),
                'hours' => round(((int) $items->sum('duration_minutes')) / 60, 1),
            ])
            ->sortByDesc('count')
            ->values();

        $openActivities = $activities
            ->whereIn('status', ['in_progress', 'pending'])
            ->values();

        $handoversCount = ProcurementHandover::query()
            ->whereYear('handover_date', $year)
            ->whereMonth('handover_date', $monthNum)
            ->count();

        return view('documentation.monthly-report', [
            'month' => $month,
            'prevMonth' => $period->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $period->copy()->addMonth()->format('Y-m'),
            'periodLabel' => $period->translatedFormat('F Y'),
            'profile' => $registry->companyProfile(),
            'activities' => $activities,
            'openActivities' => $openActivities,
            'diagnostics' => $diagnostics,
            'procurements' => $procurements,
            'procurementStats' => [
                'total' => $procurements->count(),
                'pending' => $procurements->where('status', PurchaseRequest::STATUS_SUBMITTED)->count(),
                'in_progress' => $procurements->whereIn('status', [PurchaseRequest::STATUS_APPROVED, PurchaseRequest::STATUS_ORDERED])->count(),
                'completed' => $procurements->whereIn('status', [PurchaseRequest::STATUS_RECEIVED, PurchaseRequest::STATUS_COMPLETED])->count(),
                'handovers' => $handoversCount,
                'estimated_formatted' => $moneyFormatter->formatMoney((float) $activeProcurements->sum('estimated_total')),
                'actual_formatted' => $moneyFormatter->formatMoney((float) $activeProcurements->sum(fn (PurchaseRequest $pr): float => (float) ($pr->actual_total ?? 0))),
            ],
            'stats' => [
                'total' => $totalActivities,
                'completed' => $completedCount,
                'in_progress' => $inProgressCount,
                'pending' => $pendingCount,
                'completion_rate' => $completionRate,
                'total_hours' => round($totalMinutes / 60, 1),
                'diagnostics_total' => $diagnostics->count(),
                'diagnostics_issues' => $diagnostics->where('verdict', 'issue_found')->count(),
            ],
            'byCategory' => $byCategory,
            'byDepartment' => $byDepartment,
            'byTechnician' => $byTechnician,
        ]);
    }

    public function exportXlsx(Request $request): StreamedResponse
    {
        [$month, $sheetName, $bannerTitle, $headers, $rows] = $this->buildMonthlyExportData($request);

        return XlsxExporter::download(
            'monthly-report-it-support-'.$month.'.xlsx',
            $sheetName,
            $bannerTitle,
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): StreamedResponse
    {
        [$month, , $bannerTitle, $headers, $rows] = $this->buildMonthlyExportData($request);

        return \App\Support\DocxExporter::download(
            'monthly-report-it-support-'.$month.'.docx',
            $bannerTitle,
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: list<string>, 4: list<list<mixed>>}
     */
    private function buildMonthlyExportData(Request $request): array
    {
        $rawMonth = is_string($request->query('month')) ? trim($request->query('month')) : '';
        $month = preg_match('/^\d{4}-\d{2}$/', $rawMonth) ? $rawMonth : now()->format('Y-m');
        [$year, $monthNum] = array_map('intval', explode('-', $month));
        $period = Carbon::createFromDate($year, $monthNum, 1);

        $activities = ActivityReport::query()
            ->with(['department', 'location', 'technician'])
            ->whereYear('activity_date', $year)
            ->whereMonth('activity_date', $monthNum)
            ->orderBy('activity_date')
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($activities as $idx => $activity) {
            $lokasi = $activity->location?->name ?: ($activity->department?->name ?: '-');
            $namaUser = $activity->requester_name ?: ($activity->department?->name ?: ($activity->technician?->name ?: 'IT'));
            $kendala = trim($activity->title.($activity->description ? ' — '.$activity->description : ''));
            $solusi = trim((string) ($activity->resolution ?? '')) ?: '-';

            $rows[] = [
                $idx + 1,
                $activity->categoryLabel(),
                $activity->activity_date ? $activity->activity_date->translatedFormat('d F Y') : '-',
                $lokasi,
                $namaUser,
                $kendala,
                $solusi,
                $activity->statusLabel(),
            ];
        }

        $sheetName = strtoupper($period->translatedFormat('F'));
        $bannerTitle = 'DATA IT SUPPORT — '.strtoupper($period->translatedFormat('F Y'));
        $headers = ['No', 'Jenis Masalah', 'Tanggal Pekerjaan', 'Lokasi', 'Nama User', 'Kendala', 'Solusi / Penyelesaian', 'Progress'];

        return [$month, $sheetName, $bannerTitle, $headers, $rows];
    }
}
