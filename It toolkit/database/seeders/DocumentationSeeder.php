<?php

namespace Database\Seeders;

use App\Models\ActivityReport;
use App\Models\Department;
use App\Models\Document;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;

class DocumentationSeeder extends Seeder
{
    /**
     * Seed contoh awal Knowledge Base, SOP, dan Activity Report secara idempoten.
     */
    public function run(): void
    {
        $admin = User::query()->where('username', 'admin')->first();

        $documents = [
            // Knowledge Base
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-001',
                'slug' => 'penanganan-cepat-wifi-connected-tanpa-internet',
                'title' => 'Penanganan Cepat Wi-Fi Connected Tanpa Internet',
                'category' => 'network',
                'summary' => 'Langkah sistematis mengisolasi masalah DHCP, DNS, dan sisa konfigurasi proxy VPN pada laptop Windows.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Identifikasi Awal
   - Jalankan diagnostik-jaringan-dasar.bat untuk memeriksa 4 indikator: Gateway, Ping Gateway, Ping 8.8.8.8, dan DNS.
   - Pastikan indikator Airplane Mode mati dan SSID sesuai jaringan kantor.

2. Jika Ping 8.8.8.8 Berhasil Namun Browser Gagal
   - Jalankan cek-proxy-dan-hosts.bat untuk mendeteksi sisa Manual Proxy dari VPN atau entri hosts lama.
   - Bersihkan cache DNS melalui pemulihan-jaringan-windows.bat (Run as administrator).

3. Jika Tidak Mendapat IP / APIPA (169.254.x.x)
   - Lakukan Forget Network pada SSID kantor lalu sambungkan ulang.
   - Jika memakai kabel LAN, uji pindah ke port switch lain dan konfirmasi status DHCP Server.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-002',
                'slug' => 'penanganan-mapped-network-drive-terputus-smb',
                'title' => 'Penanganan Mapped Network Drive Terputus & Error SMB (Port 445)',
                'category' => 'network',
                'summary' => 'Langkah cepat memulihkan drive jaringan (file server / NAS) yang berstatus Disconnected, meminta password berulang, atau gagal diakses.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Cek Status Drive & Koneksi File Server
   - Jalankan cek-mapped-network-drive.bat untuk melihat daftar drive jaringan dan status Unavailable/Disconnected.
   - Uji konektivitas ke IP file server pada port 445 menggunakan uji-server-dan-port-tcp.bat (daftar port lengkap tersedia di IT Utilities > Referensi Cepat).

2. Jika Server Dapat Di-Ping Tetapi Akses Ditolak / Minta Password Berulang
   - Buka Credential Manager (Win+R lalu ketik control /name Microsoft.CredentialManager).
   - Hapus kredensial Windows Credentials lama yang mengarah ke IP/hostname file server, lalu sambungkan ulang dengan akun terbaru.

3. Jika Drive Baru Hilang Setelah Restart
   - Pastikan opsi "Reconnect at sign-in" dicentang saat Map Network Drive.
   - Untuk perangkat domain kantor, jalankan refresh-group-policy.bat bila pemetaan drive diatur lewat GPO.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-003',
                'slug' => 'checklist-pemindahan-data-ganti-laptop',
                'title' => 'Checklist Pemindahan Data Saat Penggantian Laptop',
                'category' => 'hardware',
                'summary' => 'Daftar folder dan konfigurasi yang wajib diamankan sebelum serah terima laptop pengganti ke pengguna.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Data Pengguna
   - Desktop, Documents, Downloads, Pictures, dan folder kerja khusus di drive D:.
   - Bookmark browser (Chrome/Edge) dan tanda tangan email (Outlook Signatures).
   - File arsip email lokal (.pst) jika menggunakan POP3 atau arsip offline.

2. Konfigurasi Kerja
   - Daftar printer terpasang (cek via daftar-printer-terpasang.bat).
   - Daftar mapped network drive (cek via cek-mapped-network-drive.bat).
   - Lisensi aplikasi khusus dan profil VPN.

3. Verifikasi Akhir
   - Minta pengguna mengecek langsung kelengkapan file sebelum laptop lama di-wipe.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-004',
                'slug' => 'cara-install-ulang-windows-pakai-flashdisk',
                'title' => 'Cara Install Ulang Windows Menggunakan Flashdisk Bootable',
                'category' => 'software',
                'summary' => 'Panduan lengkap persiapan media bootable (Rufus/Ventoy), backup Drive C, pengaturan BIOS, dan clean install Windows.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Persiapan Media & Backup Data
   - Siapkan flashdisk kosong (karena seluruh isi flashdisk akan terhapus saat dibuat bootable).
   - Siapkan file ISO Windows dan aplikasi pembuat bootable USB:
     * Ventoy: bisa menampung lebih dari 1 OS (Windows & Linux sekaligus).
     * Rufus / Microsoft Media Creation Tool: khusus installer Windows.
     * balenaEtcher: kurang cocok untuk Windows karena tidak mengatur skema partisi Windows.
   - Pindahkan seluruh data pribadi di Drive C (Desktop, Documents, Downloads) ke drive D atau media eksternal, lalu catat ukuran kapasitas Drive C agar tidak salah memilih partisi saat instalasi.

2. Mengatur BIOS / Boot Priority
   - Tancapkan flashdisk bootable ke komputer/laptop target.
   - Nyalakan perangkat dan tekan tombol masuk BIOS berulang kali (F2, Delete, F10, atau Esc sesuai merek motherboard).
   - Masuk ke menu Boot / Boot Priority, ubah 1st Boot Priority menjadi USB Flash Drive / Removable Device.
   - Tekan F10 (Save and Exit) untuk menyimpan dan restart.

3. Proses Instalasi Windows (Clean Install)
   - Pada layar setup Windows, pilih bahasa, format waktu, dan keyboard lalu klik Next > Install Now.
   - Masukkan product key atau pilih "I don't have a product key" untuk aktivasi menyusul.
   - Pilih tipe instalasi Custom: Install Windows only (advanced).
   - Hapus partisi sistem lama (Drive C), pilih Unallocated Space hasil penghapusan (atau buat New Space, pilih partisi Primary yang paling besar, biarkan partisi kecil sistem terbentuk otomatis), lalu klik Next.
   - Tunggu proses penyalinan file dan restart otomatis hingga masuk ke pengaturan wilayah, akun pengguna, dan desktop Windows baru.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-005',
                'slug' => 'instalasi-driver-device-manager-dan-info-perangkat',
                'title' => 'Instalasi Driver Setelah Install Ulang, Device Manager & Cek Info Laptop',
                'category' => 'software',
                'summary' => 'Cara memeriksa spesifikasi laptop (dxdiag, winver), membaca status error Device Manager, dan menginstal driver resmi.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Cek Spesifikasi & Informasi Laptop
   - Nama device (hostname): ketik hostname di CMD, Settings > System > About, atau dxdiag (Computer Name).
   - Model & merek laptop: dxdiag (System Manufacturer / System Model), msinfo32, stiker bawah laptop, atau BIOS.
   - Prosesor & RAM: Task Manager > Performance atau dxdiag.
   - Versi & build Windows (mis. 22H2 / 25H2): ketik winver di Run (Win+R).
   - Layanan Windows (Print Spooler, Windows Update, dll.): services.msc.

2. Memeriksa Status Driver di Device Manager
   - Klik kanan Start > Device Manager, cari perangkat dengan tanda seru kuning atau Unknown Device.
   - Kode error umum di Properties:
     * Code 10: perangkat gagal dijalankan.
     * Code 22: adapter / perangkat dinonaktifkan (Enable kembali).
     * Code 28: driver belum terinstal.
     * Code 43: Windows menghentikan perangkat karena melaporkan masalah hardware.

3. Instalasi Driver Resmi
   - Identifikasi merek & model laptop/motherboard, unduh driver (Wi-Fi, LAN, Audio, VGA, Bluetooth, Chipset) langsung dari situs resmi produsen (Lenovo, Dell, HP, ASUS) sesuai versi Windows.
   - Bisa juga dilengkapi melalui Windows Update > Optional Updates. Hindari mengunduh driver dari situs tidak resmi.
   - Catatan: Semua perintah CMD diagnostik dapat dijadikan file .bat (tutup aplikasi sebelum dijalankan, hindari menjalankan saat Windows Update berlangsung).
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-006',
                'slug' => 'partisi-disk-c-dan-d-serta-dasar-data-recovery',
                'title' => 'Pengelolaan Partisi Disk (Perbesar C dari D) & Dasar Data Recovery',
                'category' => 'hardware',
                'summary' => 'Cara memperbesar Drive C dari D via Disk Management, aturan Unallocated Space, serta prinsip recovery HDD vs SSD.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Memperbesar Drive C dengan Mengambil Ruang Drive D
   - Klik kanan Start > Disk Management untuk melihat urutan partisi pada Disk 0 (umumnya C lalu D).
   - Windows hanya bisa Extend Volume C jika ada ruang Unallocated tepat di sebelah kanan C.
   - Jika data D sudah dibackup dan D boleh dihapus:
     * Klik kanan D > Delete Volume (seluruh isi D terhapus) sehingga muncul Unallocated tepat di sebelah kanan C.
     * Klik kanan C > Extend Volume > Next > Finish. Sisa ruang dibuat partisi D baru lewat New Simple Volume.
   - Jika D tidak boleh dihapus: Shrink Volume dari D menghasilkan Unallocated di sebelah kanan D (Extend C tetap abu-abu). Gunakan software partisi seperti MiniTool Partition Wizard Free atau AOMEI Partition Assistant untuk menggeser ruang tanpa menghapus data.
   - Jika C hampir penuh, bersihkan dulu dengan Storage Sense, Disk Cleanup, pindahkan Downloads/Documents ke D, atau analisa folder besar memakai WinDirStat / TreeSize.

2. Pemulihan Data (Data Recovery) & Restore Point
   - Restore Point hanya memulihkan sistem Windows, TIDAK melindungi file pribadi pengguna.
   - Saat file terhapus, data masih bertahan hingga tertimpa data baru (overwrite). Pada SSD, fitur TRIM membuat data jauh lebih sulit dipulihkan dibanding HDD piringan magnetik.
   - Langkah awal saat file terhapus: hentikan penggunaan drive tersebut, cek Recycle Bin, jalankan aplikasi recovery (Recuva, PhotoRec, atau R-Studio) dari drive/PC lain, dan simpan hasil pemulihan ke media berbeda.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-007',
                'slug' => 'dasar-jaringan-ip-address-subnet-dan-admin-router',
                'title' => 'Dasar Jaringan, Konfigurasi IP Address Static & Akses Admin Router',
                'category' => 'network',
                'summary' => 'Penjelasan IPv4, Subnet Mask, Gateway, DHCP, DNS, cara mengatur IP manual (ncpa.cpl), dan login halaman admin router.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Konsep Dasar Jaringan
   - IPv4 Address: alamat perangkat di jaringan lokal (rentang privat: 192.168.x.x, 10.x.x.x, 172.16.x.x–172.31.x.x).
   - Default Gateway: alamat router sekaligus pintu keluar menuju internet.
   - Subnet Mask: memisahkan porsi jaringan dan host (mis. 255.255.255.0 pada 192.168.1.8 berarti jaringan 192.168.1 dan perangkat .8).
   - DHCP (pembagi IP otomatis), DNS (penerjemah nama domain ke IP), LAN (jaringan lokal), WAN (sisi internet/CGNAT ISP).

2. Mengatur IP Address Static (Manual) di Windows
   - Tekan Win+R, ketik ncpa.cpl lalu Enter.
   - Klik kanan Ethernet > Properties > klik dua kali Internet Protocol Version 4 (TCP/IPv4).
   - Pilih "Use the following IP address", isi IP Address, Subnet Mask, Default Gateway, serta Preferred/Alternate DNS Server, lalu klik OK.

3. Masuk ke Halaman Admin Router
   - Buka CMD dan jalankan ipconfig | findstr "Gateway" untuk melihat IP Default Gateway (mis. 192.168.1.1 atau 192.168.1.251).
   - Buka alamat http://<IP-Gateway> di browser dan login dengan akun admin router (cek stiker bawah router bila default).
   - Menu penting di router: Wireless (SSID, band, channel, keamanan) dan Connected Devices / DHCP Client List (daftar perangkat & IP aktif).
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-008',
                'slug' => 'dasar-wifi-mac-filtering-dan-gateway-cadangan',
                'title' => 'Dasar Wi-Fi, Pembatasan Akses (MAC Filtering) & Gateway Cadangan',
                'category' => 'network',
                'summary' => 'Band 2.4/5 GHz, kualitas sinyal RSSI, cara cek & matikan Random MAC Address, Whitelist/QoS router, serta failover gateway 192.168.1.2.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Penanganan Wi-Fi Bermasalah & Failover Gateway Kantor
   - Cek indikator lampu router dan packet loss terlebih dahulu (atau jalankan diagnostik-jaringan-dasar.bat).
   - Karena tersedia Wi-Fi cadangan, Default Gateway sementara dapat dialihkan dari 192.168.1.251 ke 192.168.1.2:
     * Untuk Wi-Fi: login ke IP admin router dan ubah gateway-nya.
     * Untuk kabel LAN: catat nama user & perubahan, lalu ubah Default Gateway di Control Panel > Network and Sharing Center > Change adapter settings > Ethernet > TCP/IPv4.
   - Setelah koneksi utama normal kembali, kembalikan Default Gateway ke 192.168.1.251.

2. Dasar Wi-Fi & Kualitas Sinyal (RSSI)
   - Band 2.4 GHz (jangkauan jauh, lebih ramai) vs 5 GHz (lebih cepat/stabil, jangkauan lebih pendek). Cek detail koneksi laptop lewat perintah: netsh wlan show interfaces.
   - Kualitas RSSI: -30 s/d -50 dBm (Sangat kuat), -50 s/d -60 dBm (Bagus), -60 s/d -70 dBm (Cukup), di bawah -70 dBm (Lemah). Gunakan keamanan WPA2/WPA3 dan matikan WPS.

3. Cek MAC Address & Matikan Random/Private MAC Sebelum Whitelist
   - Cek MAC Address: Windows (ipconfig /all atau Settings > Wi-Fi > Hardware properties), Android (About phone > Status > Wi-Fi MAC), iPhone (General > About > Wi-Fi Address), Mac (System Settings > Network > Details > Hardware).
   - Wajib matikan Random/Private MAC agar cocok dengan Whitelist/Blacklist (MAC Filtering) & Bandwidth Control (QoS) di router:
     * Windows 11: Settings > Network & internet > Wi-Fi > pilih jaringan > Random hardware addresses = Off.
     * Android: Settings > Wi-Fi > ikon roda gigi > Privacy / MAC address type > Use device MAC.
     * iPhone: Settings > Wi-Fi > ikon (i) > matikan Private Wi-Fi Address.
     * macOS: System Settings > Wi-Fi > Details > Private Wi-Fi address = Off.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-009',
                'slug' => 'troubleshooting-lan-scanner-dan-reset-network-windows',
                'title' => 'Troubleshooting LAN, Scanner Jaringan & Reset Network Windows',
                'category' => 'network',
                'summary' => 'Langkah urut diagnosa kabel LAN, APIPA 169.254.x.x, uji ping berjenjang, perbaikan scanner Ethernet, hingga reset stack jaringan.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Cek Fisik Kabel & Status Adapter
   - Pastikan kabel LAN terpasang rapat dan lampu port berkedip hijau. Jika "Network Cable Unplugged", periksa kabel, port switch, atau cek adapter di Device Manager > Network adapters.
   - Buka ncpa.cpl untuk memantau status Ethernet (Connected, Unidentified network, No internet).

2. Cek Konfigurasi IP & Uji Ping Berjenjang
   - Jalankan ipconfig /all di CMD. Jika IP diawali 169.254.x.x (APIPA), PC gagal mendapat IP dari DHCP server.
   - Uji ping berjenjang:
     1) ping 127.0.0.1 (cek TCP/IP lokal)
     2) ping <IP PC sendiri> (cek adapter)
     3) ping <Default Gateway> (cek kabel/port/router)
     4) ping 8.8.8.8 (cek koneksi internet ISP)
     5) ping google.com (cek DNS)
   - Perbarui IP dengan ipconfig /release lalu ipconfig /renew, atau pastikan Obtain an IP address automatically aktif.

3. Perbaikan Scanner Jaringan & Reset Network Lanjutan
   - Untuk scanner jaringan yang tidak terdeteksi lewat Ethernet: cek status koneksi & lakukan ping ke IP tujuan; bila tetap gagal, lakukan Network Reset lalu isi ulang IP static & DNS sesuai konfigurasi kantor.
   - Reset jaringan via CMD (Run as administrator) atau jalankan pemulihan-jaringan-windows.bat:
     * netsh winsock reset
     * netsh int ip reset
     * ipconfig /flushdns
   - Opsional: Disable/Enable adapter, matikan "Allow the computer to turn off this device to save power" di Power Management adapter, set Speed & Duplex ke Auto Negotiation, atau gunakan Settings > Network & Internet > Advanced network settings > Network reset.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-010',
                'slug' => 'mapping-network-drive-net-use-dan-credential-manager',
                'title' => 'Mapping Network Drive, Cek Asal Server (net use) & Credential Manager',
                'category' => 'network',
                'summary' => 'Cara membuat mapped drive folder bersama, melacak IP server via net use, dan mengecek kredensial login jaringan di Credential Manager.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Cara Map Network Drive
   - Buka File Explorer, klik kanan "This PC" > "Map network drive...".
   - Pada kolom Folder ketik jalur UNC lengkap (contoh: \\Alamat-IP-Server\NamaFolder) atau gunakan Browse.
   - Centang "Reconnect at sign-in" agar otomatis tersambung saat komputer dinyalakan ulang, lalu klik Finish.

2. Mengecek Asal IP Address & Path Folder yang Sudah Terpasang
   - Jalankan CMD dan ketik: net use (atau jalankan cek-mapped-network-drive.bat).
   - Perhatikan kolom Remote (mis. \\192.168.1.50\DataSharing atau \\NamaServer\Folder).
   - Jika yang tampil adalah nama server, ketik ping NamaServer untuk melihat alamat IP server tersebut.

3. Mengecek Kredensial Jaringan Tersimpan (Credential Manager)
   - Buka menu Start, ketik Credential Manager, lalu pilih tab Windows Credentials.
   - Cari alamat IP atau nama server mapping drive untuk melihat username yang dipakai, atau hapus kredensial lama bila login ditolak / password berubah.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-011',
                'slug' => 'konfigurasi-remote-desktop-rdp-anydesk-dan-ip-scanner',
                'title' => 'Konfigurasi Remote Desktop (RDP), Perbandingan AnyDesk & Scan Perangkat',
                'category' => 'software',
                'summary' => 'Syarat dan langkah mengaktifkan RDP Windows, izin Firewall, uji port 3389, perbandingan dengan AnyDesk, serta tools scan IP lokal.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Mengaktifkan PC Target agar Bisa Di-Remote (RDP Bawaan Windows)
   - Syarat: PC target wajib Windows Pro/Enterprise/Education (Windows Home tidak bisa menjadi host RDP), akun Windows harus memiliki password (tidak boleh kosong), dan berada di jaringan yang sama.
   - Aktifkan Remote Desktop: Settings > System > Remote Desktop > On (Confirm) lalu catat PC Name.
   - Ubah Network Profile jaringan (Ethernet/Wi-Fi) menjadi Private agar perangkat dapat ditemukan.
   - Pastikan Windows Security > Firewall & Network Protection > Allow an app through firewall mengizinkan Remote Desktop pada profil Private.

2. Menghubungkan & Menguji Koneksi RDP
   - Tekan Win+R, ketik mstsc, isi IP Address atau PC Name tujuan, lalu login menggunakan username akun Windows (bukan hostname).
   - Jika muncul error "can't find the computer", gunakan IP langsung. Uji port RDP lewat PowerShell: Test-NetConnection <IP> -Port 3389 (harus TcpTestSucceeded : True).

3. RDP vs AnyDesk & Mencari Perangkat Sekitar
   - RDP: gratis bawaan Windows, tidak butuh internet (cukup 1 LAN/Wi-Fi), namun target harus Windows Pro (lintas lokasi butuh VPN).
   - AnyDesk: perlu install aplikasi & umumnya butuh internet, tetapi bisa langsung lintas lokasi dan mendukung Windows Home.
   - Cek perangkat & IP sekitar: arp -a di CMD, Connected Devices di halaman admin router, Advanced IP Scanner (PC), atau Fing (HP) hanya pada jaringan milik kantor.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-012',
                'slug' => 'migrasi-data-email-outlook-pst-ost-dan-thunderbird-profile',
                'title' => 'Migrasi Data Email Outlook (PST/OST) & Thunderbird Profile ke Device Baru',
                'category' => 'software',
                'summary' => 'Perbedaan file PST vs OST di Outlook, akun IMAP vs POP, serta panduan menyalin folder Profile Mozilla Thunderbird.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Pemindahan Data Microsoft Outlook
   - PST (Personal Storage Table): file arsip email, kontak, dan kalender lokal yang dapat diekspor dan dipindahkan ke perangkat baru.
   - OST (Offline Storage Table): cache salinan lokal untuk akun yang tersinkronisasi ke server (IMAP / Microsoft 365 / Exchange). Jangan memindahkan file OST secara manual; cukup login ulang agar tersinkronisasi otomatis.
   - Untuk file PST: salin file .pst dari PC lama, lalu buka Outlook di PC baru melalui Import/Export atau Open Outlook Data File.

2. Pemindahan Data Mozilla Thunderbird (Folder Profile)
   - Tutup aplikasi Thunderbird di PC lama. Sebelum menutup, buka menu Help > Troubleshooting Information > Profile Folder > Open Folder untuk menyalin seluruh folder Profile ke flashdisk.
   - Instal Thunderbird di PC baru, pastikan aplikasi dalam kondisi tertutup, lalu salin/gantikan isi folder Profile dengan backup dari PC lama sebelum menjalankan Thunderbird kembali.
   - Catatan: Pada akun POP, email tersimpan lokal sehingga wajib dibackup sebelum PC lama dihapus; pada akun IMAP, email tersimpan di server dan otomatis turun ulang setelah login.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-013',
                'slug' => 'pengisian-tinta-cartridge-multitester-dan-lan-cable-tester',
                'title' => 'Pengisian Tinta Cartridge & Panduan Multitester + LAN Cable Tester',
                'category' => 'hardware',
                'summary' => 'Prosedur isi ulang tinta suntik cartridge printer serta panduan teknis penggunaan Multitester (AC/DC/Ω/Continuity) dan LAN Cable Tester (T568A/B).',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Pengisian Tinta Cartridge Menggunakan Suntikan
   - Lepaskan label cartridge, pastikan warna tinta sesuai lubang slot masing-masing (jangan sampai tercampur).
   - Suntikkan tinta sedikit demi sedikit agar tidak muncrat; lap tumpahan searah agar warna tidak bercampur.
   - Segel kembali penutup di bawah label secara rapat di sisi kanan dan kiri agar kedap udara dan tidak bocor. Jika berlebih, sedot dengan alat penyedot, lalu uji dengan test print hingga menghasilkan garis warna lurus. Jika belum langsung dipakai, tutup lubang keluar dengan lakban agar tidak mengering.

2. Panduan Multitester (Multimeter)
   - Terminal: Probe hitam ke COM; probe merah ke VΩ (untuk tegangan, hambatan, kontinuitas).
   - Tegangan DC (V⎓) untuk baterai/adaptor dan Tegangan AC (V~) untuk stopkontak PLN (~220-230V) — jangan pernah mengukur hambatan (Ω) atau kontinuitas pada rangkaian yang masih bertegangan listrik!
   - Mode NCV mendeteksi medan listrik AC tanpa kontak langsung (hanya pemeriksaan awal).

3. Panduan LAN Cable Tester & Susunan Kabel UTP
   - Standar T568B (Pin 1-8): Putih-Oranye, Oranye, Putih-Hijau, Biru, Putih-Biru, Hijau, Putih-Cokelat, Cokelat.
   - Kabel Straight: T568B–T568B (atau T568A–T568A) untuk PC ke switch/router. Normalnya lampu menyala berurutan 1→2→3→4→5→6→7→8.
   - Open (putus): salah satu lampu tidak menyala (crimping ulang). Miswire (tertukar): urutan lampu meloncat. Short: dua jalur bersentuhan. Indikator G hanya menyala untuk kabel shielded (STP), wajar mati pada UTP biasa.
TXT,
            ],
            [
                'type' => Document::TYPE_KB,
                'doc_code' => 'KB-014',
                'slug' => 'antivirus-firewall-network-profile-dan-manajemen-lisensi-sam',
                'title' => 'Antivirus (ESET/Avira), Firewall, Network Profile & Manajemen Lisensi (SAM)',
                'category' => 'security',
                'summary' => 'Pemulihan instalasi antivirus, aturan Firewall exception, Network Profile Private vs Public, Software Deployment (ESET PROTECT), dan lisensi.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Pemeriksaan & Pemulihan Antivirus (ESET / Avira)
   - Periksa secara berkala: Update database virus, Computer Scan, Protection Status, masa aktif License, dan konfigurasi Network (pada ESET: Setup > Network).
   - Jika instalasi rusak, uninstall lewat Windows Settings > Apps > Installed Apps, restart bila perlu, lalu jalankan installer resmi dan aktivasi dengan lisensi perusahaan.

2. Firewall & Network Profile (Private vs Public)
   - Jangan mematikan Firewall secara permanen jika aplikasi internal/printer/file sharing terblokir; identifikasi koneksi di log firewall lalu buat Firewall Exception / Rule untuk aplikasi aman.
   - Pastikan jaringan internal kantor diset ke profil Private (di Windows maupun ESET Setup > Network) agar Network Discovery dan File/Printer Sharing berjalan normal. Gunakan profil Public untuk Wi-Fi umum.

3. Software Licensing (SAM) & Deployment Massal
   - Bedakan 3 istilah: Deployment (distribusi installer ke banyak PC via Shared Drive, Silent Install, GPO, atau ESET PROTECT + Management Agent), Installation (pemasangan program), dan Activation (pengaktifan dengan License Key / Seat sesuai kuota resmi).
   - Keberadaan installer di Shared Drive (mis. ESET, WinRAR, Nitro PDF) bukan berarti bebas lisensi; tetap patuhi jumlah License Seat yang dimiliki perusahaan.
TXT,
            ],

            // SOP
            [
                'type' => Document::TYPE_SOP,
                'doc_code' => 'SOP-IT-001',
                'slug' => 'sop-onboarding-perangkat-karyawan-baru',
                'title' => 'SOP Onboarding Perangkat Karyawan Baru',
                'category' => 'onboarding',
                'summary' => 'Prosedur standar penyiapan laptop/PC, penamaan hostname, instalasi aplikasi standar, dan pencatatan aset sebelum serah terima.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
TUJUAN:
Memastikan setiap perangkat karyawan baru siap pakai, aman, dan tercatat rapi di sistem ITAM.

LANGKAH KERJA:
1. Pemeriksaan Fisik & Spesifikasi
   - Jalankan info-spesifikasi-sistem.bat untuk mencatat Serial Number BIOS, RAM, dan versi Windows.
   - Jalankan cek-kesehatan-smart-disk.bat dan laporan-baterai-laptop.bat (untuk laptop).

2. Standarisasi Sistem
   - Buat & atur Hostname sesuai standar perusahaan melalui Generator Hostname di IT Utilities (/utilities).
   - Pasang Windows Update terbaru, antivirus perusahaan, browser, Office, dan aplikasi departemen.
   - Verifikasi aktivasi lisensi, Firewall, dan Defender dengan cek-keamanan-dan-lisensi.bat.

3. Pencatatan & Serah Terima
   - Daftarkan perangkat dan Serial Number pada aplikasi ITAM (Snipe-IT).
   - Catat aktivitas penyiapan pada menu Activity Report di IT Support Toolkit.
TXT,
            ],
            [
                'type' => Document::TYPE_SOP,
                'doc_code' => 'SOP-IT-002',
                'slug' => 'sop-penanganan-insiden-dan-eskalasi',
                'title' => 'SOP Penanganan Insiden & Eskalasi IT Support',
                'category' => 'general',
                'summary' => 'Alur penerimaan keluhan, diagnosa awal L1, dokumentasi hasil, dan kriteria eskalasi ke Supervisor IT.',
                'version' => '1.0',
                'status' => 'published',
                'content' => <<<'TXT'
1. Penerimaan Keluhan
   - Catat nama pelapor, departemen, lokasi, dan gejala spesifik kendala.

2. Diagnosa Awal (L1)
   - Gunakan Panduan Gejala (/operations/troubleshoot) dan jalankan script .bat yang relevan.
   - Simpan temuan penting ke Diagnostic Reports bila menyangkut kerusakan hardware atau gangguan berulang.

3. Kriteria Eskalasi ke Supervisor IT
   - Gangguan berdampak pada lebih dari 1 departemen (jaringan utama, server, email kantor).
   - Indikasi kerusakan hardware permanen (SSD Unhealthy, baterai <60%) yang membutuhkan pengadaan.
   - Insiden keamanan (indikasi malware, akses mencurigakan).

4. Penutupan
   - Konfirmasi fungsi kembali normal kepada pelapor dan catat penyelesaian di Activity Report.
TXT,
            ],
        ];

        foreach ($documents as $doc) {
            Document::query()->updateOrCreate(
                ['slug' => $doc['slug']],
                array_merge($doc, [
                    'author_id' => $admin?->id,
                    'updated_by_id' => $admin?->id,
                ])
            );
        }

        // Seed 3 contoh Activity Report bulan berjalan (hanya jika tabel masih kosong agar tidak duplikat)
        if (! ActivityReport::query()->exists()) {
            $itDept = Department::query()->where('name', 'like', '%(IT)%')->first();
            $finDept = Department::query()->where('name', 'Finance')->first();
            $hrDept = Department::query()->where('name', 'like', '%(HR)%')->first();
            $hq = Location::query()->where('name', 'Lantai 1')->first();

            $today = now();
            $activities = [
                [
                    'activity_code' => ActivityReport::generateCode($today),
                    'activity_date' => $today->toDateString(),
                    'title' => 'Perbaikan antrean printer jaringan ruang Finance',
                    'category' => 'troubleshooting',
                    'department_id' => $finDept?->id,
                    'location_id' => $hq?->id,
                    'requester_name' => 'Tim Finance',
                    'technician_id' => $admin?->id,
                    'status' => 'completed',
                    'duration_minutes' => 20,
                    'description' => 'Printer jaringan tidak merespons cetakan dari 2 PC klien akibat antrean spooler tersangkut.',
                    'resolution' => 'Menjalankan restart-print-spooler.bat dan menguji cetak test page berhasil.',
                ],
                [
                    'activity_code' => 'ACT-'.$today->format('Ymd').'-002',
                    'activity_date' => $today->toDateString(),
                    'title' => 'Penyiapan laptop karyawan baru departemen HR',
                    'category' => 'onboarding',
                    'department_id' => $hrDept?->id,
                    'location_id' => $hq?->id,
                    'requester_name' => 'HR Onboarding',
                    'technician_id' => $admin?->id,
                    'status' => 'completed',
                    'duration_minutes' => 60,
                    'description' => 'Instalasi aplikasi standar kantor, pengecekan lisensi/Defender, dan penyesuaian hostname.',
                    'resolution' => 'Perangkat lolos audit awal dan siap diserahterimakan.',
                ],
                [
                    'activity_code' => 'ACT-'.$today->format('Ymd').'-003',
                    'activity_date' => $today->toDateString(),
                    'title' => 'Pengecekan stabilitas Wi-Fi lantai operasional',
                    'category' => 'network',
                    'department_id' => $itDept?->id,
                    'location_id' => $hq?->id,
                    'requester_name' => 'Internal IT',
                    'technician_id' => $admin?->id,
                    'status' => 'in_progress',
                    'duration_minutes' => 35,
                    'description' => 'Audit kekuatan sinyal Access Point dan verifikasi DNS internal pada beberapa perangkat klien.',
                    'resolution' => 'Pemantauan lanjutan jadwal jam sibuk siang.',
                ],
            ];

            foreach ($activities as $activity) {
                ActivityReport::query()->create($activity);
            }
        }
    }
}
