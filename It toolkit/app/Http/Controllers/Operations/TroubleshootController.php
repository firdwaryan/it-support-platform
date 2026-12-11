<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Script;
use App\Support\ToolkitRegistry;
use Illuminate\View\View;

class TroubleshootController extends Controller
{
    /**
     * Panduan troubleshooting cepat berbasis gejala keluhan pengguna,
     * terhubung langsung ke script .bat terkait dan standar jaringan perusahaan.
     */
    public function __invoke(ToolkitRegistry $registry): View
    {
        $scriptsBySlug = Script::query()->get()->keyBy('slug');

        $guides = [
            [
                'key' => 'network',
                'title' => 'Internet Mati, Wi-Fi Lemah, atau Situs Tertentu Tidak Bisa Dibuka',
                'symptom_prefill' => 'Koneksi internet / Wi-Fi bermasalah',
                'steps' => [
                    'Mulai dari pengecekan 4 lapis (Gateway, Ping Lokal, Internet 8.8.8.8, DNS) untuk menemukan titik putusnya.',
                    'Jika memakai Wi-Fi, cek kekuatan sinyal (<50% sering menyebabkan putus-nyambung).',
                    'Jika ping normal tetapi browser gagal membuka web, cek sisa proxy VPN atau entri file hosts.',
                    'Jika hanya 1 server/aplikasi internal yang gagal, uji langsung port TCP dan traceroute ke server tujuan.',
                    'Jika adapter/DNS/VPN bermasalah, jalankan pemulihan jaringan (perlu Run as administrator + restart).',
                ],
                'script_slugs' => [
                    'diagnostik-jaringan-dasar',
                    'cek-profil-wifi-dan-sinyal',
                    'cek-proxy-dan-hosts',
                    'uji-server-dan-port-tcp',
                    'pemulihan-jaringan-windows',
                ],
            ],
            [
                'key' => 'slow-pc',
                'title' => 'Komputer atau Laptop Terasa Lambat / Hang',
                'symptom_prefill' => 'Perangkat terasa lambat saat digunakan',
                'steps' => [
                    'Cek pemakaian CPU & RAM saat ini serta 5 proses terberat untuk membedakan bottleneck.',
                    'Periksa sisa ruang drive C: (di bawah 10% membuat Windows melambat drastis) lalu bersihkan file Temp.',
                    'Periksa kesehatan fisik SSD/HDD — jika bukan Healthy, segera backup data pengguna.',
                    'Cek jumlah aplikasi Startup & log error sistem 48 jam terakhir, serta cek uptime perangkat.',
                ],
                'script_slugs' => [
                    'cek-beban-cpu-ram',
                    'cek-ruang-penyimpanan-disk',
                    'bersihkan-file-temp',
                    'cek-kesehatan-smart-disk',
                    'cek-startup-dan-event-error',
                ],
            ],
            [
                'key' => 'printer',
                'title' => 'Printer Tidak Mencetak, Offline, atau Antrean Macet',
                'symptom_prefill' => 'Printer tidak mencetak / antrean macet',
                'steps' => [
                    'Cek daftar printer terpasang, driver, status Offline/Error, dan nama port/IP-nya.',
                    'Jalankan pemulihan Print Spooler untuk membersihkan antrean cetak yang tersangkut.',
                    'Untuk printer jaringan (port IP), uji konektivitas ke IP printer pada port 9100.',
                ],
                'script_slugs' => [
                    'daftar-printer-terpasang',
                    'restart-layanan-print-spooler',
                    'uji-server-dan-port-tcp',
                ],
            ],
            [
                'key' => 'hardware-peripheral',
                'title' => 'Kamera Zoom, Audio/Mic, USB, Bluetooth, atau Baterai Bermasalah',
                'symptom_prefill' => 'Perangkat periferal / baterai laptop bermasalah',
                'steps' => [
                    'Pindai seluruh perangkat PnP yang bertanda error di Device Manager.',
                    'Untuk keluhan baterai laptop cepat habis, buat laporan kesehatan baterai (bandingkan kapasitas penuh vs desain).',
                    'Cek log error sistem terbaru bila perangkat tiba-tiba terputus sendiri.',
                ],
                'script_slugs' => [
                    'cek-driver-bermasalah',
                    'laporan-kesehatan-baterai-laptop',
                    'cek-startup-dan-event-error',
                ],
            ],
            [
                'key' => 'windows-os',
                'title' => 'Taskbar Membeku, Windows Update Macet, atau Error Sertifikat SSL',
                'symptom_prefill' => 'Windows error / Taskbar macet / Update gagal',
                'steps' => [
                    'Jika Taskbar atau Start Menu membeku, restart Windows Explorer dulu tanpa me-restart seluruh PC.',
                    'Jika browser sering error sertifikat HTTPS atau gagal login domain, sinkronkan jam Windows (NTP).',
                    'Jika Windows Update macet, pulihkan layanan wuauserv & BITS.',
                    'Jika sering BSOD atau komponen Windows korup, jalankan DISM & SFC (perlu Run as administrator).',
                ],
                'script_slugs' => [
                    'restart-windows-explorer',
                    'cek-sinkronisasi-waktu',
                    'reset-layanan-windows-update',
                    'perbaikan-file-sistem-windows-sfc-dism',
                ],
            ],
            [
                'key' => 'domain-onboarding',
                'title' => 'Folder Share Hilang, Policy Domain, atau Audit / Onboarding Perangkat',
                'symptom_prefill' => 'Folder share hilang / audit perangkat',
                'steps' => [
                    'Cek status mapped network drive (Unavailable/Disconnected) lalu uji port 445 ke file server bila terputus.',
                    'Refresh Group Policy pada PC yang tergabung Active Directory.',
                    'Ambil spesifikasi & Serial Number BIOS untuk pencocokan aset ITAM, serta cek lisensi/Firewall/Defender.',
                    'Untuk pengguna remote, kirim script Bundel Laporan Diagnostik lalu unggah file .txt ke Diagnostic Reports.',
                ],
                'script_slugs' => [
                    'cek-mapped-network-drive',
                    'refresh-group-policy-domain',
                    'informasi-spesifikasi-sistem',
                    'cek-keamanan-dan-lisensi',
                    'ekspor-laporan-diagnostik-desktop',
                ],
            ],
        ];

        // Cocokkan slug script ke model Script aktual dari database
        $resolvedGuides = array_map(function (array $guide) use ($scriptsBySlug): array {
            $guide['scripts'] = collect($guide['script_slugs'])
                ->map(static fn (string $slug): ?Script => $scriptsBySlug->get($slug))
                ->filter()
                ->values();

            return $guide;
        }, $guides);

        $profile = $registry->companyProfile();
        $infraReference = array_filter([
            'Domain / AD' => $profile['ad_domain'] ?? null,
            'DNS Internal' => $profile['internal_dns'] ?? null,
            'Gateway / Subnet' => $profile['network_gateway'] ?? null,
            'Standar Hostname' => $profile['hostname_standard'] ?? null,
            'Proxy / NTP' => $profile['proxy_or_ntp'] ?? null,
        ]);

        return view('operations.troubleshoot', [
            'guides' => $resolvedGuides,
            'infraReference' => $infraReference,
        ]);
    }
}
