<?php

namespace App\Http\Controllers;

use App\Models\ActivityReport;
use App\Models\DiagnosticReport;
use App\Models\Document;
use App\Models\ExternalTool;
use App\Models\ItamAsset;
use App\Models\ProcurementHandover;
use App\Models\PurchaseRequest;
use App\Models\Script;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    /**
     * Daftar alat bawaan & referensi cepat pada IT Utilities agar ikut terindeks Pencarian Global.
     *
     * @var list<array{title: string, summary: string, route: string, keywords: string}>
     */
    private const UTILITY_ENTRIES = [
        [
            'title' => 'Kalkulator IPv4 Subnet & CIDR',
            'summary' => 'Hitung network address, broadcast, subnet mask, wildcard, dan rentang IP host aktif.',
            'route' => 'utilities.index',
            'keywords' => 'subnet cidr ipv4 ip mask broadcast gateway jaringan network',
        ],
        [
            'title' => 'Kalkulator Kapasitas RAID (0 / 1 / 5 / 6 / 10)',
            'summary' => 'Hitung kapasitas bersih storage dan toleransi kegagalan disk untuk server/NAS.',
            'route' => 'utilities.index',
            'keywords' => 'raid storage disk nas server kapasitas tb gb raid0 raid1 raid5 raid6 raid10',
        ],
        [
            'title' => 'Estimasi Waktu Transfer & Konversi GiB',
            'summary' => 'Hitung durasi copy/backup data berdasarkan kecepatan link dan konversi GB ke GiB.',
            'route' => 'utilities.index',
            'keywords' => 'transfer backup copy bandwidth mbps gbps gib gb estimasi waktu',
        ],
        [
            'title' => 'Generator Hostname Perangkat Perusahaan',
            'summary' => 'Buat nama perangkat otomatis mengikuti standar pola perusahaan, departemen, dan lokasi.',
            'route' => 'utilities.index',
            'keywords' => 'hostname nama perangkat pc laptop onboarding penamaan standar',
        ],
        [
            'title' => 'Generator Password Sementara Aman',
            'summary' => 'Buat password acak aman lokal di browser tanpa karakter ambigu.',
            'route' => 'utilities.index',
            'keywords' => 'password sandi acak generator akun reset onboarding',
        ],
        [
            'title' => 'Referensi Cepat: Perintah Windows Run (Win + R)',
            'summary' => 'Pintasan ncpa.cpl, devmgmt.msc, services.msc, eventvwr.msc, diskmgmt.msc, sysdm.cpl, mstsc.',
            'route' => 'utilities.reference',
            'keywords' => 'win+r run ncpa.cpl devmgmt.msc services.msc eventvwr.msc diskmgmt.msc appwiz.cpl sysdm.cpl msinfo32 winver mstsc credential',
        ],
        [
            'title' => 'Referensi Cepat: Port Jaringan Umum & Standar Kabel',
            'summary' => 'Port 22 SSH, 53 DNS, 80/443 HTTP/HTTPS, 123 NTP, 389/636 LDAP, 445 SMB, 587/993 Email, 3389 RDP, 9100 Printer, Cat5e/Cat6/Cat6a.',
            'route' => 'utilities.reference',
            'keywords' => 'port firewall tcp udp 22 ssh 53 dns 80 443 https 123 ntp 389 636 ldap 445 smb 587 993 smtp imap 1433 3306 5432 3389 rdp 9100 printer cat5e cat6 cat6a usb nvme sata',
        ],
    ];

    /**
     * Pencarian global lintas modul dengan menghormati hak akses RBAC pengguna.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $scope = is_string($request->query('scope')) ? trim($request->query('scope')) : 'all';

        $allowedScopes = ['all'];
        if ($user?->hasPermission('scripts.view')) {
            $allowedScopes[] = 'operations';
        }
        if ($user?->hasPermission('docs.view')) {
            $allowedScopes[] = 'documentation';
        }
        if ($user?->hasPermission('utilities.view')) {
            $allowedScopes[] = 'utilities';
        }
        if ($user?->hasPermission('procurement.view')) {
            $allowedScopes[] = 'procurement';
        }
        if ($user?->hasPermission('itam.view')) {
            $allowedScopes[] = 'itam';
        }

        if (! in_array($scope, $allowedScopes, true)) {
            $scope = 'all';
        }

        $results = [
            'scripts' => collect(),
            'diagnostics' => collect(),
            'documents' => collect(),
            'activities' => collect(),
            'utility_features' => collect(),
            'tools' => collect(),
            'procurements' => collect(),
            'handovers' => collect(),
            'itam_assets' => collect(),
        ];

        if ($q !== '') {
            if (($scope === 'all' || $scope === 'operations') && $user?->hasPermission('scripts.view')) {
                $results['scripts'] = Script::query()
                    ->filter($q, null)
                    ->orderByDesc('is_pinned')
                    ->orderBy('title')
                    ->limit(8)
                    ->get();

                $results['diagnostics'] = DiagnosticReport::query()
                    ->filter($q, null, null)
                    ->orderByDesc('checked_at')
                    ->limit(8)
                    ->get();
            }

            if (($scope === 'all' || $scope === 'documentation') && $user?->hasPermission('docs.view')) {
                $results['documents'] = Document::query()
                    ->filter($q, null, null)
                    ->orderByDesc('updated_at')
                    ->limit(8)
                    ->get();

                $results['activities'] = ActivityReport::query()
                    ->filter($q, null, null, null, null)
                    ->orderByDesc('activity_date')
                    ->limit(8)
                    ->get();
            }

            if (($scope === 'all' || $scope === 'utilities') && $user?->hasPermission('utilities.view')) {
                $needle = mb_strtolower($q);
                $results['utility_features'] = collect(self::UTILITY_ENTRIES)
                    ->filter(static function (array $entry) use ($needle): bool {
                        $haystack = mb_strtolower($entry['title'].' '.$entry['summary'].' '.$entry['keywords']);

                        return str_contains($haystack, $needle);
                    })
                    ->values();

                $results['tools'] = ExternalTool::query()
                    ->filter($q, null)
                    ->orderBy('name')
                    ->limit(8)
                    ->get();
            }

            if (($scope === 'all' || $scope === 'procurement') && $user?->hasPermission('procurement.view')) {
                $results['procurements'] = PurchaseRequest::query()
                    ->filter(['q' => $q])
                    ->orderByDesc('created_at')
                    ->limit(8)
                    ->get();

                $results['handovers'] = ProcurementHandover::query()
                    ->with(['purchaseRequest', 'department'])
                    ->filter(['q' => $q])
                    ->orderByDesc('handover_date')
                    ->limit(8)
                    ->get();
            }

            if (($scope === 'all' || $scope === 'itam') && $user?->hasPermission('itam.view')) {
                $results['itam_assets'] = ItamAsset::query()
                    ->with(['model', 'statusLabel', 'department'])
                    ->search($q)
                    ->orderByDesc('updated_at')
                    ->limit(8)
                    ->get();
            }
        }

        $totalResults = array_sum(array_map(static fn ($c): int => $c->count(), $results));

        return view('search.index', [
            'q' => $q,
            'scope' => $scope,
            'allowedScopes' => $allowedScopes,
            'results' => $results,
            'totalResults' => $totalResults,
        ]);
    }
}
