<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class AppSetting extends Model
{
    protected $table = 'tk_app_settings';
    /**
     * Kunci pengaturan portable perusahaan & sistem (Phase 2A).
     *
     * @var array<string, string>
     */
    public const LABELS = [
        // 1. Profil Perusahaan & Layanan IT
        'app_name' => 'Nama Aplikasi',
        'company_name' => 'Nama Perusahaan / Organisasi',
        'company_code' => 'Kode Perusahaan',
        'company_address' => 'Alamat Kantor Pusat',
        'it_department_name' => 'Nama Unit / Departemen IT',
        'support_email' => 'Email Helpdesk IT',
        'support_phone' => 'Kontak / Ekstensi Helpdesk',
        'service_hours' => 'Jam Layanan IT',

        // 2. Regional & Standar Penomoran Dokumen
        'timezone' => 'Zona Waktu',
        'currency' => 'Mata Uang Default',
        'date_format' => 'Format Tanggal',
        'prefix_pr' => 'Prefix Purchase Request (PR)',
        'prefix_report' => 'Prefix Laporan Aktivitas',
        'prefix_sop' => 'Prefix SOP / Dokumen',

        // 3. Standar Lingkungan IT Perusahaan
        'ad_domain' => 'Domain / Active Directory',
        'internal_dns' => 'DNS Server Internal',
        'network_gateway' => 'Gateway / Subnet Utama',
        'proxy_or_ntp' => 'Server Proxy / NTP Kantor',
        'hostname_standard' => 'Standar Penamaan Hostname',

        // 4. Tautan Aplikasi Internal
        'itam_url' => 'URL Aplikasi ITAM',
        'ticketing_url' => 'URL Sistem Ticketing / Helpdesk',
        'monitoring_url' => 'URL Portal Monitoring / Intranet',
    ];

    /**
     * Pilihan standar regional.
     *
     * @var array<string, string>
     */
    public const TIMEZONES = [
        'Asia/Jakarta' => 'Asia/Jakarta (WIB, UTC+7)',
        'Asia/Makassar' => 'Asia/Makassar (WITA, UTC+8)',
        'Asia/Jayapura' => 'Asia/Jayapura (WIT, UTC+9)',
        'Asia/Singapore' => 'Asia/Singapore (SGT, UTC+8)',
        'UTC' => 'UTC (UTC+0)',
    ];

    /**
     * @var array<string, string>
     */
    public const CURRENCIES = [
        'IDR' => 'IDR — Rupiah Indonesia (Rp)',
        'USD' => 'USD — US Dollar ($)',
        'SGD' => 'SGD — Singapore Dollar (S$)',
        'MYR' => 'MYR — Malaysian Ringgit (RM)',
        'EUR' => 'EUR — Euro (€)',
    ];

    /**
     * @var array<string, string>
     */
    public const DATE_FORMATS = [
        'd/m/Y' => 'DD/MM/YYYY (09/12/2026)',
        'd M Y' => 'DD MMM YYYY (09 Dec 2026)',
        'Y-m-d' => 'YYYY-MM-DD (2026-12-09)',
    ];

    /**
     * Cache ringan per-request agar tidak berulang kali query ke tabel app_settings.
     *
     * @var ?array<string, ?string>
     */
    private static ?array $memoryCache = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Ambil seluruh pengaturan dari database dengan fallback aman
     * jika tabel belum dimigrasi (misalnya saat pengujian terisolasi).
     *
     * @return array<string, ?string>
     */
    public static function allKeyed(): array
    {
        if (self::$memoryCache !== null) {
            return self::$memoryCache;
        }

        try {
            $rows = static::query()->pluck('value', 'key')->all();
            self::$memoryCache = $rows;

            return $rows;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Ambil satu nilai pengaturan dengan fallback default.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = self::allKeyed();

        if (! array_key_exists($key, $all)) {
            return $default;
        }

        $value = $all[$key];
        if (! is_string($value) || trim($value) === '') {
            return $default;
        }

        return trim($value);
    }

    /**
     * Simpan atau perbarui pasangan key-value pengaturan.
     */
    public static function setValue(string $key, ?string $value): void
    {
        $normalized = is_string($value) && trim($value) !== '' ? trim($value) : null;

        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $normalized]
        );

        self::clearCache();

        if ($key === 'timezone' && $normalized !== null && array_key_exists($normalized, self::TIMEZONES)) {
            config()->set('app.timezone', $normalized);
            date_default_timezone_set($normalized);
        }
    }

    /**
     * Format tanggal/waktu sesuai pengaturan timezone & date_format perusahaan.
     */
    public static function formatDate(?CarbonInterface $date, bool $withTime = false): string
    {
        if (! $date) {
            return '—';
        }

        $tz = self::getValue('timezone', 'Asia/Jakarta');
        if (! is_string($tz) || ! array_key_exists($tz, self::TIMEZONES)) {
            $tz = 'Asia/Jakarta';
        }

        $format = self::getValue('date_format', 'd/m/Y');
        if (! is_string($format) || ! array_key_exists($format, self::DATE_FORMATS)) {
            $format = 'd/m/Y';
        }

        $localized = $date->copy()->timezone($tz);

        return $withTime
            ? $localized->format($format.', H:i')
            : $localized->format($format);
    }

    /**
     * Reset cache memori setelah ada pembaruan pengaturan.
     */
    public static function clearCache(): void
    {
        self::$memoryCache = null;
    }
}
