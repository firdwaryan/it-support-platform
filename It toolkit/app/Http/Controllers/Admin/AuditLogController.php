<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Tampilkan riwayat Audit Log administrasi (read-only) dengan filter sinkron.
     */
    public function index(Request $request): View
    {
        $entityTypes = AuditLog::ENTITY_TYPES;
        $actions = AuditLog::ACTIONS;

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawEntity = is_string($request->query('entity')) ? trim($request->query('entity')) : '';
        $selectedEntity = array_key_exists($rawEntity, $entityTypes) ? $rawEntity : '';

        $rawAction = is_string($request->query('action')) ? trim($request->query('action')) : '';
        $selectedAction = array_key_exists($rawAction, $actions) ? $rawAction : '';

        $baseQuery = AuditLog::query()->filter($search, null, $selectedAction);

        $logs = (clone $baseQuery)
            ->filter(null, $selectedEntity, null)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $entityCounts = (clone $baseQuery)
            ->selectRaw('entity_type, COUNT(*) as total')
            ->groupBy('entity_type')
            ->pluck('total', 'entity_type')
            ->all();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'search' => $search,
            'entityTypes' => $entityTypes,
            'selectedEntity' => $selectedEntity,
            'actions' => $actions,
            'selectedAction' => $selectedAction,
            'matchingTotal' => (clone $baseQuery)->count(),
            'entityCounts' => $entityCounts,
        ]);
    }

    public function exportCsv(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\CsvExporter::download(
            'audit-logs-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\XlsxExporter::download(
            'audit-logs-'.now()->format('Ymd').'.xlsx',
            'Audit Log Sistem',
            'AUDIT LOG SISTEM — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\DocxExporter::download(
            'audit-logs-'.now()->format('Ymd').'.docx',
            'Audit Log Sistem',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<mixed>>}
     */
    private function buildExportData(Request $request): array
    {
        $logs = AuditLog::query()
            ->filter(
                is_string($request->query('q')) ? trim($request->query('q')) : '',
                is_string($request->query('entity')) ? trim($request->query('entity')) : '',
                is_string($request->query('action')) ? trim($request->query('action')) : '',
            )
            ->orderByDesc('created_at')
            ->limit(1000)
            ->get();

        $headers = ['Waktu', 'Aktor', 'Entitas', 'Aksi', 'Ringkasan', 'IP Address'];
        $rows = $logs->map(static fn (AuditLog $log): array => [
            $log->created_at?->format('Y-m-d H:i:s'),
            $log->actor_name ?? 'Sistem',
            AuditLog::ENTITY_TYPES[$log->entity_type] ?? $log->entity_type,
            AuditLog::ACTIONS[$log->action] ?? $log->action,
            $log->summary,
            $log->ip_address,
        ]);

        return [$headers, $rows];
    }
}
