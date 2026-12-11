<?php

namespace Database\Seeders;

use App\Models\ExternalTool;
use Illuminate\Database\Seeder;

class UtilityCatalogSeeder extends Seeder
{
    /**
     * Seed katalog alat bantu online tepercaya yang langsung dipakai di browser IT Support.
     */
    public function run(): void
    {
        $tools = [
            [
                'name' => 'MXToolbox (DNS, MX & Blacklist)',
                'category' => 'network',
                'platform' => 'Web',
                'url' => 'https://mxtoolbox.com/',
                'description' => 'Cek DNS propagation, MX record email perusahaan, SPF/DKIM, serta status blacklist IP/domain.',
                'is_free' => true,
                'notes' => 'Dipakai saat troubleshooting email kantor gagal kirim atau masuk spam.',
            ],
            [
                'name' => 'Cloudflare Speedtest',
                'category' => 'network',
                'platform' => 'Web',
                'url' => 'https://speed.cloudflare.com/',
                'description' => 'Uji kecepatan download/upload, latency, jitter, dan packet loss langsung di browser.',
                'is_free' => true,
                'notes' => 'Akurat untuk memverifikasi keluhan koneksi internet lambat di cabang/ruangan.',
            ],
            [
                'name' => 'SSL Labs Server Test',
                'category' => 'network',
                'platform' => 'Web',
                'url' => 'https://www.ssllabs.com/ssltest/',
                'description' => 'Audit sertifikat SSL/TLS dan konfigurasi HTTPS server atau portal publik perusahaan.',
                'is_free' => true,
                'notes' => 'Berguna saat memeriksa sertifikat web expired atau error keamanan browser.',
            ],
            [
                'name' => 'BGP.he.net (IP & ASN Lookup)',
                'category' => 'network',
                'platform' => 'Web',
                'url' => 'https://bgp.he.net/',
                'description' => 'Cek informasi IP publik, pemilik blok IP (ISP), dan jalur routing ASN.',
                'is_free' => true,
                'notes' => 'Membantu saat memverifikasi IP WAN atau whitelist firewall.',
            ],
            [
                'name' => 'CyberChef',
                'category' => 'system',
                'platform' => 'Web',
                'url' => 'https://gchq.github.io/CyberChef/',
                'description' => 'Alat serbaguna untuk decode Base64, JWT, Hex, Hash, dan konversi format log/teks di browser.',
                'is_free' => true,
                'notes' => 'Berjalan sisi klien di browser tanpa mengirim data sensitif ke server luar.',
            ],
            [
                'name' => 'VirusTotal',
                'category' => 'system',
                'platform' => 'Web',
                'url' => 'https://www.virustotal.com/',
                'description' => 'Pindai file, hash, atau tautan mencurigakan menggunakan puluhan engine antivirus secara online.',
                'is_free' => true,
                'notes' => 'Gunakan untuk memeriksa lampiran email atau link mencurigakan dari pengguna.',
            ],
            [
                'name' => 'Downdetector Indonesia',
                'category' => 'system',
                'platform' => 'Web',
                'url' => 'https://downdetector.id/',
                'description' => 'Pantau status gangguan layanan ISP, cloud, email, dan aplikasi pihak ketiga secara real-time.',
                'is_free' => true,
                'notes' => 'Cek cepat apakah gangguan berasal dari jaringan kantor atau provider global.',
            ],
            [
                'name' => 'Crontab Guru',
                'category' => 'system',
                'platform' => 'Web',
                'url' => 'https://crontab.guru/',
                'description' => 'Editor interaktif untuk memvalidasi jadwal cron job server Linux agar tepat waktu.',
                'is_free' => true,
                'notes' => 'Praktis sebelum memasang jadwal backup atau script otomatis di server.',
            ],
            [
                'name' => 'Have I Been Pwned',
                'category' => 'system',
                'platform' => 'Web',
                'url' => 'https://haveibeenpwned.com/',
                'description' => 'Periksa apakah alamat email atau domain perusahaan pernah muncul dalam kebocoran data publik.',
                'is_free' => true,
                'notes' => 'Membantu audit keamanan akun karyawan yang terindikasi kompromi.',
            ],
            [
                'name' => 'Ninite',
                'category' => 'system',
                'platform' => 'Web',
                'url' => 'https://ninite.com/',
                'description' => 'Buat paket installer gabungan aplikasi dasar (Chrome, 7-Zip, VLC, dll.) secara online tanpa bloatware.',
                'is_free' => true,
                'notes' => 'Mempercepat penyiapan laptop atau PC karyawan baru.',
            ],
        ];

        foreach ($tools as $tool) {
            ExternalTool::query()->updateOrCreate(
                ['name' => $tool['name']],
                $tool
            );
        }
    }
}
