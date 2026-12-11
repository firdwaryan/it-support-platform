<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ItamAsset;
use App\Models\Location;
use App\Support\ToolkitRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class RemoteDirectoryController extends Controller
{
    public function __invoke(Request $request, ToolkitRegistry $registry): View
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $departmentId = $request->integer('department') ?: null;
        $locationId = $request->integer('location') ?: null;
        $focus = is_string($request->query('focus')) ? trim($request->query('focus')) : '';

        $hasAnydeskCol = Schema::hasColumn('assets', '_snipeit_anydesk_id_8');
        $hasExtCol = Schema::hasColumn('assets', '_snipeit_ekstensi_ip_phone_9');
        $hasRemoteCol = Schema::hasColumn('assets', '_snipeit_remote_ip_rustdesk_22');

        $query = ItamAsset::query()
            ->with(['model.category', 'department', 'location', 'assignee'])
            ->search($q);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        if ($focus === 'remote') {
            $query->where(function ($sub) use ($hasAnydeskCol, $hasRemoteCol): void {
                $sub->whereNotNull('_snipeit_ip_address_2')->where('_snipeit_ip_address_2', '!=', '');
                if ($hasAnydeskCol) {
                    $sub->orWhere(fn ($q2) => $q2->whereNotNull('_snipeit_anydesk_id_8')->where('_snipeit_anydesk_id_8', '!=', ''));
                }
                if ($hasRemoteCol) {
                    $sub->orWhere(fn ($q2) => $q2->whereNotNull('_snipeit_remote_ip_rustdesk_22')->where('_snipeit_remote_ip_rustdesk_22', '!=', ''));
                }
            });
        } elseif ($focus === 'phone' && $hasExtCol) {
            $query->whereNotNull('_snipeit_ekstensi_ip_phone_9')->where('_snipeit_ekstensi_ip_phone_9', '!=', '');
        }

        $assets = $query->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();

        return view('operations.directory', [
            'assets' => $assets,
            'q' => $q,
            'selectedDepartment' => $departmentId,
            'selectedLocation' => $locationId,
            'focus' => $focus,
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
            'itamStatus' => $registry->itamStatus(),
        ]);
    }

    public function exportCsv(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\CsvExporter::download(
            'direktori-remote-'.now()->format('Ymd').'.csv',
            $headers,
            $rows
        );
    }

    public function exportXlsx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\XlsxExporter::download(
            'direktori-remote-'.now()->format('Ymd').'.xlsx',
            'Direktori Remote IT',
            'DIREKTORI REMOTE, IP & EKSTENSI — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$headers, $rows] = $this->buildExportData($request);

        return \App\Support\DocxExporter::download(
            'direktori-remote-'.now()->format('Ymd').'.docx',
            'Direktori Remote, IP & Ekstensi',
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
        $departmentId = $request->integer('department') ?: null;
        $locationId = $request->integer('location') ?: null;

        $query = ItamAsset::query()
            ->with(['model.category', 'department', 'location', 'assignee'])
            ->search($q);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }
        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        $headers = ['Tag Aset', 'Pengguna', 'Departemen', 'Lokasi', 'Hostname', 'IP Address', 'MAC Address', 'AnyDesk ID', 'Remote IP', 'Ekstensi Telp'];
        $rows = $query->orderBy('name')->get()->map(static fn (ItamAsset $a): array => [
            $a->asset_tag,
            $a->assignee?->name ?? $a->displayName(),
            $a->department?->name ?? '-',
            $a->location?->name ?? '-',
            $a->hostnameValue() ?? '-',
            $a->customField('_snipeit_ip_address_2') ?? '-',
            $a->customField('_snipeit_mac_address_1') ?? '-',
            $a->customField('_snipeit_anydesk_id_8') ?? '-',
            $a->customField('_snipeit_remote_ip_rustdesk_22') ?? '-',
            $a->customField('_snipeit_ekstensi_ip_phone_9') ?? '-',
        ]);

        return [$headers, $rows];
    }
}
