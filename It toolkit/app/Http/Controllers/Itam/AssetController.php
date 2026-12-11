<?php

namespace App\Http\Controllers\Itam;

use App\Http\Controllers\Controller;
use App\Models\ActivityReport;
use App\Models\Department;
use App\Models\DiagnosticReport;
use App\Models\ItamAsset;
use App\Models\ItamStatusLabel;
use App\Models\Location;
use App\Support\ToolkitRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request, ToolkitRegistry $registry): View
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $statusId = $request->integer('status') ?: null;
        $departmentId = $request->integer('department') ?: null;
        $locationId = $request->integer('location') ?: null;

        $query = ItamAsset::query()
            ->with(['model.category', 'statusLabel', 'department', 'location', 'assignee'])
            ->search($q);

        if ($statusId) {
            $query->where('status_id', $statusId);
        }
        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }
        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $assets = $query->orderByDesc('updated_at')->orderBy('id')->paginate(20)->withQueryString();

        $totalAssets = ItamAsset::query()->count();
        $deployableCount = ItamAsset::query()
            ->whereHas('statusLabel', fn ($s) => $s->where('deployable', true))
            ->count();
        $assignedCount = ItamAsset::query()->whereNotNull('assigned_to')->count();
        $issueCount = ItamAsset::query()
            ->whereHas('statusLabel', fn ($s) => $s->where('deployable', false)->where('pending', false)->where('archived', false))
            ->count();

        return view('itam.index', [
            'assets' => $assets,
            'q' => $q,
            'selectedStatus' => $statusId,
            'selectedDepartment' => $departmentId,
            'selectedLocation' => $locationId,
            'statuses' => ItamStatusLabel::query()->orderBy('name')->get(),
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
            'itamStatus' => $registry->itamStatus(),
            'summary' => [
                'total' => $totalAssets,
                'deployable' => $deployableCount,
                'assigned' => $assignedCount,
                'issues' => $issueCount,
            ],
        ]);
    }

    public function show(ItamAsset $asset, ToolkitRegistry $registry): View
    {
        $asset->load(['model.category', 'statusLabel', 'department', 'location', 'assignee']);

        $diagnostics = DiagnosticReport::query()
            ->where('asset_id', $asset->id)
            ->when(
                filled($asset->serial) || filled($asset->hostnameValue()),
                function ($q) use ($asset): void {
                    $q->orWhere(function ($sub) use ($asset): void {
                        if (filled($asset->serial)) {
                            $sub->where('serial_number', $asset->serial);
                        }
                        if (filled($asset->hostnameValue())) {
                            $sub->orWhere('hostname', $asset->hostnameValue());
                        }
                    });
                }
            )
            ->orderByDesc('checked_at')
            ->limit(10)
            ->get();

        $activities = ActivityReport::query()
            ->where('asset_id', $asset->id)
            ->orderByDesc('activity_date')
            ->limit(10)
            ->get();

        return view('itam.show', [
            'asset' => $asset,
            'diagnostics' => $diagnostics,
            'activities' => $activities,
            'itamStatus' => $registry->itamStatus(),
        ]);
    }

    public function sso(Request $request, ToolkitRegistry $registry): RedirectResponse
    {
        $itam = $registry->itamStatus();
        if (! $itam['is_connected'] || ! is_string($itam['url'])) {
            return redirect()->route('itam.index');
        }

        $secret = (string) config('toolkit.itam.sso_secret', '');
        $user = $request->user();

        if ($secret === '' || ! $user) {
            return redirect()->away($itam['url']);
        }

        $next = $request->query('next');
        $safeNext = is_string($next) && str_starts_with($next, '/') && ! str_starts_with($next, '//')
            ? $next
            : null;

        $payload = json_encode(array_filter([
            'uid' => $user->id,
            'exp' => now()->addSeconds(60)->timestamp,
            'nonce' => bin2hex(random_bytes(8)),
            'next' => $safeNext,
        ], fn ($v) => $v !== null), JSON_THROW_ON_ERROR);

        $encoded = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $encoded, $secret);
        $token = $encoded.'.'.$signature;

        return redirect()->away(rtrim($itam['url'], '/').'/toolkit-sso?token='.urlencode($token));
    }

    public function exportCsv(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\CsvExporter::download(
            'inventaris-itam-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\XlsxExporter::download(
            'inventaris-itam-'.now()->format('Ymd').'.xlsx',
            'Inventaris Aset ITAM',
            'DAFTAR INVENTARIS ASET IT (ITAM) — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\DocxExporter::download(
            'inventaris-itam-'.now()->format('Ymd').'.docx',
            'Daftar Inventaris Aset IT (ITAM)',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: \Illuminate\Support\Collection<int, list<mixed>>}
     */
    private function buildExportData(Request $request): array
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $statusId = $request->integer('status') ?: null;
        $departmentId = $request->integer('department') ?: null;
        $locationId = $request->integer('location') ?: null;

        $query = ItamAsset::query()
            ->with(['model.category', 'statusLabel', 'department', 'location', 'assignee'])
            ->search($q);

        if ($statusId) {
            $query->where('status_id', $statusId);
        }
        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }
        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $headers = ['Tag Aset', 'Nama Perangkat', 'Model', 'Serial Number', 'Status', 'Pemakai', 'Departemen', 'Lokasi', 'IP Address', 'Hostname'];
        $rows = $query->orderBy('asset_tag')->get()->map(static fn (ItamAsset $a): array => [
            $a->asset_tag,
            $a->displayName(),
            $a->model?->name ?? '-',
            $a->serial ?? '-',
            $a->statusLabel?->name ?? '-',
            $a->assignee?->name ?? '-',
            $a->department?->name ?? '-',
            $a->location?->name ?? '-',
            $a->customField('_snipeit_ip_address_2') ?? '-',
            $a->hostnameValue() ?? '-',
        ]);

        return [$headers, $rows];
    }
}
