<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\ProcurementActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __invoke(Request $request): View
    {
        $action = $request->query('action');
        $q = $request->query('q');

        $query = ProcurementActivity::query()
            ->with(['purchaseRequest', 'actor'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (is_string($action) && array_key_exists($action, ProcurementActivity::ACTIONS)) {
            $query->where('action', $action);
        }

        if (is_string($q) && trim($q) !== '') {
            $term = '%'.trim($q).'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('actor_name', 'like', $term)
                    ->orWhere('summary', 'like', $term)
                    ->orWhere('notes', 'like', $term)
                    ->orWhereHas('purchaseRequest', function (Builder $prQuery) use ($term): void {
                        $prQuery->where('pr_number', 'like', $term)
                            ->orWhere('title', 'like', $term);
                    });
            });
        }

        return view('procurement.activities', [
            'activities' => $query->limit(150)->get(),
            'actions' => ProcurementActivity::ACTIONS,
            'filters' => [
                'action' => $action,
                'q' => $q,
            ],
        ]);
    }

    public function exportCsv(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\CsvExporter::download(
            'log-aktivitas-pengadaan-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\XlsxExporter::download(
            'log-aktivitas-pengadaan-'.now()->format('Ymd').'.xlsx',
            'Log Aktivitas Pengadaan',
            'LOG AKTIVITAS PENGADAAN — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\DocxExporter::download(
            'log-aktivitas-pengadaan-'.now()->format('Ymd').'.docx',
            'Log Aktivitas Pengadaan',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<mixed>>}
     */
    private function buildExportData(Request $request): array
    {
        $action = $request->query('action');
        $q = $request->query('q');

        $query = ProcurementActivity::query()
            ->with(['purchaseRequest', 'actor'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (is_string($action) && array_key_exists($action, ProcurementActivity::ACTIONS)) {
            $query->where('action', $action);
        }

        if (is_string($q) && trim($q) !== '') {
            $term = '%'.trim($q).'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('actor_name', 'like', $term)
                    ->orWhere('summary', 'like', $term)
                    ->orWhere('notes', 'like', $term)
                    ->orWhereHas('purchaseRequest', function (Builder $prQuery) use ($term): void {
                        $prQuery->where('pr_number', 'like', $term)
                            ->orWhere('title', 'like', $term);
                    });
            });
        }

        $headers = ['Waktu', 'Nomor PR', 'Judul PR', 'Aktor', 'Aksi', 'Ringkasan', 'Catatan'];
        $rows = $query->limit(500)->get()->map(static fn (ProcurementActivity $act): array => [
            $act->created_at?->format('Y-m-d H:i'),
            $act->purchaseRequest?->pr_number ?? '-',
            $act->purchaseRequest?->title ?? '-',
            $act->actor_name,
            ProcurementActivity::ACTIONS[$act->action] ?? $act->action,
            $act->summary,
            $act->notes,
        ]);

        return [$headers, $rows];
    }
}
