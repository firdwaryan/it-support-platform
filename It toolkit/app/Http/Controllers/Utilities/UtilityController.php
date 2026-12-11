<?php

namespace App\Http\Controllers\Utilities;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\ItamAsset;
use App\Models\Location;
use App\Models\Script;
use App\Support\ToolkitRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class UtilityController extends Controller
{
    /**
     * Halaman utama IT Utilities: Kalkulator Jaringan (Subnet/CIDR), Storage & RAID,
     * Hostname Generator (mengikuti standar perusahaan), dan Password Generator.
     */
    public function calculators(ToolkitRegistry $registry): View
    {
        $profile = $registry->companyProfile();
        $itamIpEntries = [];

        if (Schema::hasTable('assets') && Schema::hasColumn('assets', '_snipeit_ip_address_2')) {
            $hasHolderCol = Schema::hasColumn('assets', '_snipeit_user_pemegang_23');
            $cols = ['id', 'name', '_snipeit_ip_address_2', '_snipeit_hostname_3'];
            if ($hasHolderCol) {
                $cols[] = '_snipeit_user_pemegang_23';
            }

            $itamIpEntries = ItamAsset::query()
                ->whereNull('deleted_at')
                ->whereNotNull('_snipeit_ip_address_2')
                ->where('_snipeit_ip_address_2', '!=', '')
                ->get($cols)
                ->map(fn (ItamAsset $a): array => [
                    'ip' => trim((string) $a->_snipeit_ip_address_2),
                    'label' => trim((string) ($a->_snipeit_user_pemegang_23 ?: $a->name ?: $a->_snipeit_hostname_3 ?: "Aset #{$a->id}")),
                    'hostname' => trim((string) ($a->_snipeit_hostname_3 ?: $a->name ?: '-')),
                ])
                ->values()
                ->all();
        }

        return view('utilities.index', [
            'profile' => $profile,
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
            'itamIpEntries' => $itamIpEntries,
        ]);
    }

    /**
     * Referensi Cepat IT Support: Port Jaringan, Shortcut Windows Run, dan Standar Hardware.
     */
    public function reference(Request $request): View
    {
        $portTestScript = $request->user()?->hasPermission('scripts.view')
            ? Script::query()->where('filename', 'uji-server-dan-port-tcp.bat')->first(['id', 'title', 'slug', 'filename'])
            : null;
        $ports = [
            ['port' => '22', 'proto' => 'TCP', 'service' => 'SSH / SFTP', 'notes' => 'Akses remote terminal Linux, switch, router, dan WinSCP.'],
            ['port' => '53', 'proto' => 'TCP/UDP', 'service' => 'DNS', 'notes' => 'Resolusi nama domain (internal Active Directory maupun publik).'],
            ['port' => '80 / 443', 'proto' => 'TCP', 'service' => 'HTTP / HTTPS', 'notes' => 'Web aplikasi internal, portal kantor, dan ITAM.'],
            ['port' => '123', 'proto' => 'UDP', 'service' => 'NTP', 'notes' => 'Sinkronisasi jam Windows (w32time) & server.'],
            ['port' => '389 / 636', 'proto' => 'TCP/UDP', 'service' => 'LDAP / LDAPS', 'notes' => 'Autentikasi & direktori Active Directory.'],
            ['port' => '445', 'proto' => 'TCP', 'service' => 'SMB', 'notes' => 'File sharing Windows, NAS, dan Mapped Network Drive.'],
            ['port' => '587 / 993', 'proto' => 'TCP', 'service' => 'SMTP / IMAPS', 'notes' => 'Pengiriman dan penerimaan email terenkripsi.'],
            ['port' => '1433 / 3306 / 5432', 'proto' => 'TCP', 'service' => 'SQL Server / MySQL / PostgreSQL', 'notes' => 'Koneksi database server internal.'],
            ['port' => '3389', 'proto' => 'TCP/UDP', 'service' => 'RDP', 'notes' => 'Remote Desktop Windows (mstsc).'],
            ['port' => '9100', 'proto' => 'TCP', 'service' => 'JetDirect / Raw Print', 'notes' => 'Port standar cetak langsung ke printer jaringan.'],
        ];

        $shortcuts = [
            ['cmd' => 'ncpa.cpl', 'name' => 'Network Connections', 'notes' => 'Buka langsung daftar adapter LAN/Wi-Fi & konfigurasi IP/DNS.'],
            ['cmd' => 'devmgmt.msc', 'name' => 'Device Manager', 'notes' => 'Cek driver tanda seru kuning (kamera, audio, USB, NIC).'],
            ['cmd' => 'services.msc', 'name' => 'Windows Services', 'notes' => 'Kelola layanan seperti Print Spooler, Windows Update, w32time.'],
            ['cmd' => 'eventvwr.msc', 'name' => 'Event Viewer', 'notes' => 'Periksa log error System & Application saat PC crash/BSOD.'],
            ['cmd' => 'diskmgmt.msc', 'name' => 'Disk Management', 'notes' => 'Kelola partisi, drive letter, dan cek disk baru.'],
            ['cmd' => 'appwiz.cpl', 'name' => 'Programs & Features', 'notes' => 'Daftar aplikasi terpasang untuk uninstall cepat.'],
            ['cmd' => 'sysdm.cpl', 'name' => 'System Properties', 'notes' => 'Ganti Hostname, Domain Join / Workgroup, dan Environment Variables.'],
            ['cmd' => 'msinfo32', 'name' => 'System Information', 'notes' => 'Ringkasan BIOS, motherboard, model perangkat, dan driver.'],
            ['cmd' => 'winver', 'name' => 'Windows Version', 'notes' => 'Cek cepat edisi & build Windows (mis. 23H2 / 24H2).'],
            ['cmd' => 'mstsc', 'name' => 'Remote Desktop', 'notes' => 'Buka klien RDP Windows bawaan.'],
            ['cmd' => 'control /name Microsoft.CredentialManager', 'name' => 'Credential Manager', 'notes' => 'Perbarui/hapus kredensial Windows Share yang tersimpan.'],
            ['cmd' => 'fsmgmt.msc', 'name' => 'Shared Folders', 'notes' => 'Lihat folder yang di-share, sesi aktif, dan file yang sedang terkunci user.'],
            ['cmd' => 'wf.msc', 'name' => 'Firewall Advanced', 'notes' => 'Kelola Inbound/Outbound Rules untuk port aplikasi internal & printer.'],
            ['cmd' => 'inetcpl.cpl', 'name' => 'Internet Properties', 'notes' => 'Atur Proxy LAN, SSL/TLS 1.2/1.3, dan sertifikat browser/ERP.'],
            ['cmd' => 'certmgr.msc', 'name' => 'Certificate Manager', 'notes' => 'Kelola sertifikat keamanan user (pajak, SSL lokal, VPN).'],
            ['cmd' => 'control printers', 'name' => 'Devices & Printers', 'notes' => 'Buka antrean cetak, Print Server Properties, dan properti printer klasik.'],
            ['cmd' => 'printmanagement.msc', 'name' => 'Print Management', 'notes' => 'Kelola driver cetak, port IP printer, dan spooler (Windows Pro/Enterprise).'],
            ['cmd' => 'dxdiag', 'name' => 'DirectX Diagnostic', 'notes' => 'Cek System Model, BIOS, CPU, RAM, dan driver grafis untuk pendataan aset.'],
            ['cmd' => 'resmon', 'name' => 'Resource Monitor', 'notes' => 'Pantau pemakaian CPU, Disk I/O, RAM, dan koneksi jaringan per proses.'],
            ['cmd' => 'compmgmt.msc', 'name' => 'Computer Management', 'notes' => 'Konsol terpadu: Task Scheduler, Event Viewer, Shared Folders, Device & Disk.'],
            ['cmd' => 'lusrmgr.msc', 'name' => 'Local Users & Groups', 'notes' => 'Kelola akun lokal, reset password, dan grup Administrators (syarat RDP).'],
            ['cmd' => 'control userpasswords2', 'name' => 'User Accounts (netplwiz)', 'notes' => 'Atur profil pengguna Windows dan opsi login otomatis/manual.'],
            ['cmd' => 'gpedit.msc', 'name' => 'Group Policy Editor', 'notes' => 'Atur kebijakan Windows Pro/Enterprise (RDP, Windows Update, akses USB).'],
            ['cmd' => 'taskschd.msc', 'name' => 'Task Scheduler', 'notes' => 'Kelola atau picu tugas otomatis terjadwal di Windows.'],
            ['cmd' => 'msconfig', 'name' => 'System Configuration', 'notes' => 'Atur booting Safe Mode, startup, dan layanan sistem bermasalah.'],
            ['cmd' => 'control sysdm.cpl,,5', 'name' => 'System Restore Point', 'notes' => 'Buka tab System Protection untuk membuat/memulihkan Restore Point.'],
            ['cmd' => 'odbcad32', 'name' => 'ODBC Data Source', 'notes' => 'Kelola koneksi DSN & driver ODBC untuk aplikasi database lokal/ERP.'],
            ['cmd' => 'psr', 'name' => 'Steps Recorder', 'notes' => 'Rekam langkah error user dalam screenshot otomatis untuk dokumentasi tiket.'],
            ['cmd' => 'shell:startup', 'name' => 'Folder Startup User', 'notes' => 'Buka folder aplikasi yang otomatis berjalan saat user login.'],
            ['cmd' => 'shell:common startup', 'name' => 'Folder Startup All Users', 'notes' => 'Buka folder startup untuk seluruh akun pengguna di PC tersebut.'],
            ['cmd' => 'Win + Ctrl + Shift + B', 'name' => 'Reset Driver GPU', 'notes' => 'Restart driver layar saat laptop hitam/freeze tanpa perlu restart PC.'],
            ['cmd' => 'Win + Shift + S', 'name' => 'Snipping Tool Area', 'notes' => 'Tangkap area layar tertentu langsung ke clipboard untuk dokumentasi.'],
            ['cmd' => 'Win + V', 'name' => 'Clipboard History', 'notes' => 'Lihat riwayat teks/gambar yang baru disalin (Ctrl+C).'],
        ];

        $winSettings = [
            ['uri' => 'ms-settings:network-advancedsettings', 'name' => 'Advanced Network & Network Reset', 'notes' => 'Reset jaringan dan kelola adapter LAN/Wi-Fi di Windows 11.'],
            ['uri' => 'ms-settings:network-wifi', 'name' => 'Wi-Fi & Hardware Properties', 'notes' => 'Cek MAC address fisik, matikan Random Hardware Address, & kelola profil Wi-Fi.'],
            ['uri' => 'ms-settings:network-ethernet', 'name' => 'Ethernet / Kabel LAN', 'notes' => 'Cek status kabel LAN, IPv4, dan ubah Network Profile ke Private.'],
            ['uri' => 'ms-settings:network-proxy', 'name' => 'Proxy Jaringan', 'notes' => 'Periksa atau matikan Manual/Auto Proxy yang membuat browser gagal konek.'],
            ['uri' => 'ms-settings:remotedesktop', 'name' => 'Remote Desktop (RDP)', 'notes' => 'Aktifkan/nonaktifkan izin Remote Desktop pada Windows Pro.'],
            ['uri' => 'ms-settings:printers', 'name' => 'Printers & Scanners', 'notes' => 'Tambah, hapus, dan lakukan test print printer jaringan/USB.'],
            ['uri' => 'ms-settings:appsfeatures', 'name' => 'Installed Apps / Uninstall', 'notes' => 'Uninstall atau repair aplikasi & antivirus yang rusak.'],
            ['uri' => 'ms-settings:defaultapps', 'name' => 'Default Apps', 'notes' => 'Atur aplikasi bawaan untuk PDF, browser web, dan klien email.'],
            ['uri' => 'ms-settings:windowsupdate', 'name' => 'Windows Update', 'notes' => 'Cek pembaruan, Optional Updates (driver), atau jeda update sementara.'],
            ['uri' => 'ms-settings:windowsdefender', 'name' => 'Windows Security & Firewall', 'notes' => 'Cek proteksi Defender, izinkan aplikasi/RDP lewat Firewall.'],
            ['uri' => 'ms-settings:storagesense', 'name' => 'Storage & Storage Sense', 'notes' => 'Pantau ruang Drive C: dan bersihkan file sementara.'],
            ['uri' => 'ms-settings:recovery', 'name' => 'Recovery & Safe Mode', 'notes' => 'Masuk ke Advanced Startup (Safe Mode / UEFI BIOS) atau Reset PC.'],
            ['uri' => 'ms-settings:about', 'name' => 'About PC & Rename', 'notes' => 'Lihat spesifikasi RAM/CPU/OS build dan ganti nama komputer (hostname).'],
            ['uri' => 'ms-settings:dateandtime', 'name' => 'Date, Time & Timezone', 'notes' => 'Sinkronisasi jam NTP & zona waktu (penting untuk SSL & login domain).'],
        ];

        $hardware = [
            ['spec' => 'Cat5e', 'value' => '1 Gbps (100 MHz)', 'notes' => 'Maksimal 100 meter; standar minimum kantor.'],
            ['spec' => 'Cat6', 'value' => '1 Gbps (100 m) / 10 Gbps (55 m)', 'notes' => 'Direkomendasikan untuk instalasi jaringan kantor baru.'],
            ['spec' => 'Cat6a', 'value' => '10 Gbps (100 m, 500 MHz)', 'notes' => 'Ideal untuk uplink switch, AP Wi-Fi 6/7, dan ruang server.'],
            ['spec' => 'USB 2.0 / 3.0 (3.2 Gen 1)', 'value' => '480 Mbps / 5 Gbps', 'notes' => 'Port biru umumnya USB 3.x; gunakan untuk backup data cepat.'],
            ['spec' => 'SATA III vs NVMe Gen3/4', 'value' => '~550 MB/s vs 3.500–7.000 MB/s', 'notes' => 'Upgrade HDD ke SSD/NVMe memberi lonjakan performa terbesar pada PC lama.'],
        ];

        return view('utilities.reference', [
            'ports' => $ports,
            'shortcuts' => $shortcuts,
            'winSettings' => $winSettings,
            'hardware' => $hardware,
            'portTestScript' => $portTestScript,
        ]);
    }
}
