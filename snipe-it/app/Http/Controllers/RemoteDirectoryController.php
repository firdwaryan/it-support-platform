<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RemoteDirectoryController extends Controller
{
    /**
     * Display the native ITAM Remote, Network & Extension Directory.
     */
    public function index(Request $request): View
    {
        $this->authorize('index', Asset::class);

        [$query, $q, $departmentId, $locationId, $focus] = $this->buildDirectoryQuery($request);

        $assets = $query->orderBy('name')->orderBy('id')->paginate(25)->appends($request->query());

        $deptQuery = Department::query()->orderBy('name');
        if (Schema::hasColumn('departments', 'is_active')) {
            $deptQuery->where('is_active', true);
        }

        $locQuery = Location::query()->orderBy('name');
        if (Schema::hasColumn('locations', 'is_active')) {
            $locQuery->where('is_active', true);
        }

        return view('hardware.directory', [
            'assets' => $assets,
            'q' => $q,
            'selectedDepartment' => $departmentId,
            'selectedLocation' => $locationId,
            'focus' => $focus,
            'departments' => $deptQuery->get(),
            'locations' => $locQuery->get(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('index', Asset::class);

        [$query] = $this->buildDirectoryQuery($request);
        $assets = $query->orderBy('name')->orderBy('id')->get();
        $filename = 'direktori-remote-ext-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($assets): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Pemegang', 'Departemen', 'Lokasi', 'Asset Tag', 'Model', 'Hostname',
                'User Logon', 'IP Address', 'MAC Address', 'AnyDesk ID', 'Remote IP / RustDesk',
                'Ekstensi IP Phone', 'Jaringan / Koneksi', 'Akses Internet', 'Status Antivirus',
            ]);

            foreach ($assets as $asset) {
                $holderName = $asset->assignedTo instanceof User
                    ? trim($asset->assignedTo->first_name.' '.$asset->assignedTo->last_name)
                    : ($asset->assignedTo?->name ?? '');
                $displayName = $holderName ?: ($asset->name ?: ($asset->asset_tag ?: 'Aset #'.$asset->id));

                fputcsv($handle, array_map(
                    fn ($v): string => $this->csvSafe((string) ($v ?? '')),
                    [
                        $displayName,
                        $asset->effectiveDepartment()?->name ?? '',
                        $asset->location?->name ?? '',
                        $asset->asset_tag ?? '',
                        $asset->model?->name ?? '',
                        $asset->_snipeit_hostname_3 ?: ($asset->name ?? ''),
                        $asset->_snipeit_user_logon_7 ?? '',
                        $asset->_snipeit_ip_address_2 ?? '',
                        $asset->_snipeit_mac_address_1 ?? '',
                        $asset->_snipeit_anydesk_id_8 ?? '',
                        $asset->_snipeit_remote_ip_rustdesk_22 ?? '',
                        $asset->_snipeit_ekstensi_ip_phone_9 ?? '',
                        $asset->_snipeit_jaringan_koneksi_10 ?? '',
                        $asset->_snipeit_akses_internet_11 ?? '',
                        $asset->_snipeit_status_antivirus_20 ?? '',
                    ]
                ));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportXlsx(Request $request): StreamedResponse
    {
        $this->authorize('index', Asset::class);
        [$headers, $rows] = $this->buildDirectoryExportData($request);

        return \App\Support\XlsxExporter::download(
            'direktori-remote-ext-'.now()->format('Ymd-His').'.xlsx',
            'Direktori Remote ITAM',
            'DIREKTORI REMOTE, IP & EKSTENSI ITAM — '.now()->format('d/m/Y'),
            $headers,
            $rows
        );
    }

    public function exportDocx(Request $request): StreamedResponse
    {
        $this->authorize('index', Asset::class);
        [$headers, $rows] = $this->buildDirectoryExportData($request);

        return \App\Support\DocxExporter::download(
            'direktori-remote-ext-'.now()->format('Ymd-His').'.docx',
            'Direktori Remote, IP & Ekstensi ITAM',
            $headers,
            $rows
        );
    }

    /**
     * @return array{0: list<string>, 1: list<list<string>>}
     */
    private function buildDirectoryExportData(Request $request): array
    {
        [$query] = $this->buildDirectoryQuery($request);
        $assets = $query->orderBy('name')->orderBy('id')->get();

        $headers = [
            'Pemegang', 'Departemen', 'Lokasi', 'Asset Tag', 'Model', 'Hostname',
            'User Logon', 'IP Address', 'MAC Address', 'AnyDesk ID', 'Remote IP / RustDesk',
            'Ekstensi IP Phone', 'Jaringan / Koneksi', 'Akses Internet', 'Status Antivirus',
        ];

        $rows = [];
        foreach ($assets as $asset) {
            $holderName = $asset->assignedTo instanceof User
                ? trim($asset->assignedTo->first_name.' '.$asset->assignedTo->last_name)
                : ($asset->assignedTo?->name ?? '');
            $displayName = $holderName ?: ($asset->name ?: ($asset->asset_tag ?: 'Aset #'.$asset->id));

            $rows[] = [
                $displayName,
                $asset->effectiveDepartment()?->name ?? '',
                $asset->location?->name ?? '',
                $asset->asset_tag ?? '',
                $asset->model?->name ?? '',
                $asset->_snipeit_hostname_3 ?: ($asset->name ?? ''),
                $asset->_snipeit_user_logon_7 ?? '',
                $asset->_snipeit_ip_address_2 ?? '',
                $asset->_snipeit_mac_address_1 ?? '',
                $asset->_snipeit_anydesk_id_8 ?? '',
                $asset->_snipeit_remote_ip_rustdesk_22 ?? '',
                $asset->_snipeit_ekstensi_ip_phone_9 ?? '',
                $asset->_snipeit_jaringan_koneksi_10 ?? '',
                $asset->_snipeit_akses_internet_11 ?? '',
                $asset->_snipeit_status_antivirus_20 ?? '',
            ];
        }

        return [$headers, $rows];
    }

    /**
     * @return array{0: Builder<Asset>, 1: string, 2: int|null, 3: int|null, 4: string}
     */
    private function buildDirectoryQuery(Request $request): array
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $departmentId = $request->integer('department') ?: null;
        $locationId = $request->integer('location') ?: null;
        $focus = is_string($request->query('focus')) ? trim($request->query('focus')) : '';

        $customColumns = [
            '_snipeit_mac_address_1',
            '_snipeit_ip_address_2',
            '_snipeit_hostname_3',
            '_snipeit_user_logon_7',
            '_snipeit_anydesk_id_8',
            '_snipeit_ekstensi_ip_phone_9',
            '_snipeit_jaringan_koneksi_10',
            '_snipeit_akses_internet_11',
            '_snipeit_status_antivirus_20',
            '_snipeit_remote_ip_rustdesk_22',
        ];
        $existingCols = array_flip(array_filter(
            $customColumns,
            fn (string $col): bool => Schema::hasColumn('assets', $col)
        ));

        $query = Asset::query()
            ->with(['model.category', 'department', 'location', 'assignedTo', 'assetstatus']);

        if ($q !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';

            $query->where(function (Builder $sub) use ($like, $existingCols): void {
                $sub->where('name', 'like', $like)
                    ->orWhere('asset_tag', 'like', $like)
                    ->orWhere('serial', 'like', $like)
                    ->orWhere('order_number', 'like', $like)
                    ->orWhereHas('model', fn (Builder $m) => $m->where('name', 'like', $like))
                    ->orWhereHas('department', fn (Builder $d) => $d->where('name', 'like', $like))
                    ->orWhereHas('location', fn (Builder $l) => $l->where('name', 'like', $like))
                    ->orWhere(function (Builder $userMatch) use ($like): void {
                        $userMatch->where('assigned_type', User::class)
                            ->whereIn('assigned_to', User::query()
                                ->where('first_name', 'like', $like)
                                ->orWhere('last_name', 'like', $like)
                                ->orWhere('username', 'like', $like)
                                ->select('id'));
                    });

                foreach ([
                    '_snipeit_hostname_3',
                    '_snipeit_ip_address_2',
                    '_snipeit_mac_address_1',
                    '_snipeit_user_logon_7',
                    '_snipeit_anydesk_id_8',
                    '_snipeit_ekstensi_ip_phone_9',
                    '_snipeit_remote_ip_rustdesk_22',
                ] as $col) {
                    if (isset($existingCols[$col])) {
                        $sub->orWhere($col, 'like', $like);
                    }
                }
            });
        }

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        if ($focus === 'remote') {
            $query->where(function (Builder $sub) use ($existingCols): void {
                $hasCondition = false;
                foreach (['_snipeit_ip_address_2', '_snipeit_anydesk_id_8', '_snipeit_remote_ip_rustdesk_22'] as $col) {
                    if (isset($existingCols[$col])) {
                        $method = $hasCondition ? 'orWhere' : 'where';
                        $sub->{$method}(fn (Builder $c) => $c->whereNotNull($col)->where($col, '!=', ''));
                        $hasCondition = true;
                    }
                }
                if (! $hasCondition) {
                    $sub->whereRaw('1 = 0');
                }
            });
        } elseif ($focus === 'phone') {
            if (isset($existingCols['_snipeit_ekstensi_ip_phone_9'])) {
                $query->whereNotNull('_snipeit_ekstensi_ip_phone_9')
                    ->where('_snipeit_ekstensi_ip_phone_9', '!=', '');
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return [$query, $q, $departmentId, $locationId, $focus];
    }

    private function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
