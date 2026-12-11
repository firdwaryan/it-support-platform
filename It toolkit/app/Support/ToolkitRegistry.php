<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ToolkitRegistry
{
    /**
     * Ambil nama aplikasi Toolkit dari pengaturan database (fallback ke konfigurasi .env).
     */
    public function appName(): string
    {
        $configured = AppSetting::getValue('app_name');

        return $configured ?? (string) config('toolkit.app_name', 'IT Support Toolkit');
    }

    /**
     * Ambil nama pengguna yang sedang login (fallback ke placeholder .env bila belum login).
     */
    public function userName(): string
    {
        $authenticated = auth()->user()?->name;
        if (is_string($authenticated) && trim($authenticated) !== '') {
            return trim($authenticated);
        }

        $name = trim((string) config('toolkit.user_name', 'Pengguna'));

        return $name !== '' ? $name : 'Pengguna';
    }

    /**
     * Ambil seluruh konfigurasi perusahaan & lingkungan IT (portable saat pindah perusahaan).
     *
     * @return array<string, ?string>
     */
    public function companyProfile(): array
    {
        $sharedCompany = null;
        try {
            $sharedCompany = Company::query()->first();
        } catch (Throwable) {
            $sharedCompany = null;
        }

        $companyName = AppSetting::getValue('company_name');
        if ($sharedCompany && is_string($sharedCompany->name) && trim($sharedCompany->name) !== '') {
            $companyName = $companyName ?? trim($sharedCompany->name);
        }

        $supportEmail = AppSetting::getValue('support_email')
            ?? ($sharedCompany && is_string($sharedCompany->email) && trim($sharedCompany->email) !== '' ? trim($sharedCompany->email) : null);
        $supportPhone = AppSetting::getValue('support_phone')
            ?? ($sharedCompany && is_string($sharedCompany->phone) && trim($sharedCompany->phone) !== '' ? trim($sharedCompany->phone) : null);

        return [
            // 1. Profil Perusahaan & Layanan IT
            'app_name' => $this->appName(),
            'company_name' => $companyName,
            'company_code' => AppSetting::getValue('company_code'),
            'company_address' => AppSetting::getValue('company_address'),
            'company_logo_url' => $this->resolveCompanyLogoUrl($sharedCompany),
            'it_department_name' => AppSetting::getValue('it_department_name'),
            'support_email' => $supportEmail,
            'support_phone' => $supportPhone,
            'service_hours' => AppSetting::getValue('service_hours'),

            // 2. Regional & Standar Penomoran Dokumen
            'timezone' => AppSetting::getValue('timezone', 'Asia/Jakarta'),
            'currency' => AppSetting::getValue('currency', 'IDR'),
            'date_format' => AppSetting::getValue('date_format', 'd/m/Y'),
            'prefix_pr' => AppSetting::getValue('prefix_pr', 'PR-IT-'),
            'prefix_report' => AppSetting::getValue('prefix_report', 'ACT-'),
            'prefix_sop' => AppSetting::getValue('prefix_sop', 'SOP-IT-'),

            // 3. Standar Lingkungan IT Perusahaan
            'ad_domain' => AppSetting::getValue('ad_domain'),
            'internal_dns' => AppSetting::getValue('internal_dns'),
            'network_gateway' => AppSetting::getValue('network_gateway'),
            'proxy_or_ntp' => AppSetting::getValue('proxy_or_ntp'),
            'hostname_standard' => AppSetting::getValue('hostname_standard'),

            // 4. Tautan Aplikasi Internal Tambahan
            'ticketing_url' => AppSetting::getValue('ticketing_url'),
            'monitoring_url' => AppSetting::getValue('monitoring_url'),
        ];
    }

    private function resolveCompanyLogoUrl(?Company $sharedCompany): ?string
    {
        $toolkitLogo = AppSetting::getValue('company_logo');
        if (is_string($toolkitLogo) && trim($toolkitLogo) !== '') {
            $clean = ltrim(trim($toolkitLogo), '/');
            if (is_file(public_path('uploads/'.$clean))) {
                return asset('uploads/'.$clean);
            }
        }

        try {
            if (Schema::hasTable('settings')) {
                $snipeLogo = DB::table('settings')->value('logo');
                if (is_string($snipeLogo) && trim($snipeLogo) !== '') {
                    $clean = ltrim(trim($snipeLogo), '/');
                    if (is_file(public_path('uploads/'.$clean))) {
                        return asset('uploads/'.$clean);
                    }
                    $itam = $this->itamStatus();
                    if ($itam['is_connected'] && is_string($itam['url'])) {
                        return rtrim($itam['url'], '/').'/uploads/'.$clean;
                    }
                }
            }
        } catch (Throwable) {
            // Abaikan bila tabel settings Snipe-IT tidak ada (mis. SQLite test)
        }

        if ($sharedCompany && is_string($sharedCompany->image) && trim($sharedCompany->image) !== '') {
            $clean = ltrim(trim($sharedCompany->image), '/');
            if (is_file(public_path('uploads/companies/'.$clean))) {
                return asset('uploads/companies/'.$clean);
            }
            $itam = $this->itamStatus();
            if ($itam['is_connected'] && is_string($itam['url'])) {
                return rtrim($itam['url'], '/').'/uploads/companies/'.$clean;
            }
        }

        return null;
    }

    /**
     * Ambil ringkasan status ITAM dengan memisahkan:
     * 1. Status ketersediaan aplikasi ITAM (sudah tersedia secara terpisah).
     * 2. Status koneksi/integrasi dari Toolkit ke ITAM (tergantung konfigurasi URL).
     *
     * @return array{url: ?string, is_connected: bool, app_status_label: string, connection_status_label: string, source: string}
     */
    public function itamStatus(): array
    {
        $dbUrl = AppSetting::getValue('itam_url');
        $envUrl = config('toolkit.itam.url');
        $cleanEnvUrl = is_string($envUrl) && trim($envUrl) !== '' ? trim($envUrl) : null;

        $url = $dbUrl ?? $cleanEnvUrl;
        $source = $dbUrl !== null ? 'database' : ($cleanEnvUrl !== null ? 'env' : 'none');
        $isConnected = $url !== null;

        return [
            'url' => $url,
            'launch_url' => $isConnected && filled(config('toolkit.itam.sso_secret')) ? route('itam.sso') : $url,
            'is_connected' => $isConnected,
            'app_status_label' => 'Tersedia (aplikasi terpisah)',
            'connection_status_label' => $isConnected ? 'Terkonfigurasi' : 'Belum dikonfigurasi',
            'source' => $source,
        ];
    }

    /**
     * Ambil daftar modul untuk Dashboard Application Launcher beserta
     * perilaku klik dan pesan notifikasi masing-masing.
     *
     * @return array<int, array{
     *     key: string,
     *     name: string,
     *     icon: string,
     *     app_status: string,
     *     status_label: ?string,
     *     is_external: bool,
     *     is_available: bool,
     *     is_connected: bool,
     *     url: ?string,
     *     notice: ?string,
     *     notice_tone: string
     * }>
     */
    public function modules(): array
    {
        $itam = $this->itamStatus();
        $modules = config('toolkit.modules', []);

        return array_values(array_filter(array_map(function (array $module) use ($itam): ?array {
            $user = auth()->user();
            $isItam = ($module['key'] ?? '') === 'itam';
            $isAvailable = ($module['app_status'] ?? '') === 'available';

            if ($isItam) {
                // Sembunyikan ikon ITAM dari layar untuk role yang tidak memiliki izin (mis. Purchasing / Viewer)
                if ($user && ! $user->hasPermission('itam.view')) {
                    return null;
                }

                if ($itam['is_connected'] && is_string($itam['url'])) {
                    return [
                        'key' => $module['key'],
                        'name' => $module['name'],
                        'icon' => $module['icon'],
                        'app_status' => $module['app_status'],
                        'status_label' => $itam['connection_status_label'],
                        'is_external' => true,
                        'is_available' => true,
                        'is_connected' => true,
                        'url' => $itam['launch_url'] ?? $itam['url'],
                        'notice' => null,
                        'notice_tone' => 'neutral',
                    ];
                }

                return [
                    'key' => $module['key'],
                    'name' => $module['name'],
                    'icon' => $module['icon'],
                    'app_status' => $module['app_status'],
                    'status_label' => 'Tersedia (terintegrasi)',
                    'is_external' => false,
                    'is_available' => true,
                    'is_connected' => false,
                    'url' => route('itam.index'),
                    'notice' => null,
                    'notice_tone' => 'neutral',
                ];
            }

            $routeName = $module['route'] ?? null;
            $requiredPermission = $module['permission'] ?? null;

            if ($isAvailable && is_string($routeName) && $routeName !== '') {
                if ($user && is_string($requiredPermission) && $requiredPermission !== '' && ! $user->hasPermission($requiredPermission)) {
                    return [
                        'key' => $module['key'],
                        'name' => $module['name'],
                        'icon' => $module['icon'],
                        'app_status' => $module['app_status'],
                        'status_label' => 'Akses dibatasi',
                        'is_external' => false,
                        'is_available' => false,
                        'is_connected' => false,
                        'url' => null,
                        'notice' => 'Akses modul ini dibatasi oleh role akun Anda. Hubungi Administrator jika memerlukan izin.',
                        'notice_tone' => 'neutral',
                    ];
                }

                return [
                    'key' => $module['key'],
                    'name' => $module['name'],
                    'icon' => $module['icon'],
                    'app_status' => $module['app_status'],
                    'status_label' => 'Tersedia',
                    'is_external' => false,
                    'is_available' => true,
                    'is_connected' => true,
                    'url' => route($routeName),
                    'notice' => null,
                    'notice_tone' => 'neutral',
                ];
            }

            return [
                'key' => $module['key'],
                'name' => $module['name'],
                'icon' => $module['icon'],
                'app_status' => $module['app_status'],
                'status_label' => null,
                'is_external' => (bool) ($module['is_external'] ?? false),
                'is_available' => $isAvailable,
                'is_connected' => false,
                'url' => null,
                'notice' => 'Belum tersedia — sedang dalam pengembangan.',
                'notice_tone' => 'neutral',
            ];
        }, $modules)));
    }
}
