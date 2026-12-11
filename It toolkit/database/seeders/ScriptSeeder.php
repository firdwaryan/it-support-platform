<?php

namespace Database\Seeders;

use App\Models\Script;
use Illuminate\Database\Seeder;

class ScriptSeeder extends Seeder
{
    /**
     * Slug lama yang digabung agar tidak ada script yang tumpang tindih / terulang.
     * Script buatan pengguna sendiri tidak akan pernah dihapus.
     *
     * @var list<string>
     */
    private const DEPRECATED_SLUGS = [
        'reset-dns-cache-jaringan',
        'reset-winsock-tcpip',
        'uji-ping-traceroute-target',
        'uji-koneksi-port-tcp-server',
    ];

    /**
     * Isi Script Library dengan 47 script .bat IT Support yang tidak tumpang tindih.
     * Setiap script memiliki logika evaluasi (IF), kesimpulan (termasuk INCONCLUSIVE
     * bila hasil tidak pasti), serta rekomendasi langkah pemeriksaan selanjutnya.
     */
    public function run(): void
    {
        Script::query()->whereIn('slug', self::DEPRECATED_SLUGS)->delete();

        $defaultPinnedSlugs = [
            'diagnostik-jaringan-dasar',
            'restart-layanan-print-spooler',
        ];

        $scripts = [
            // =================================================================
            // 1. JARINGAN (6 script, fokus berbeda & tanpa tumpang tindih)
            // =================================================================
            [
                'title' => 'Diagnostik Koneksi Internet & DNS',
                'slug' => 'diagnostik-jaringan-dasar',
                'category' => 'network',
                'description' => 'Menguji 4 lapisan jaringan (IP/Gateway, Ping Gateway, Ping 8.8.8.8, dan DNS) lalu menyimpulkan titik gangguannya.',
                'filename' => 'diagnostik-jaringan-dasar.bat',
                'requires_admin' => false,
                'notes' => 'Menjalankan pemeriksaan bertahap dan menampilkan kesimpulan otomatis (IP/DHCP, Gateway, ISP/Internet, DNS, Normal, atau Inconclusive).',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Diagnostik Koneksi Internet dan DNS
echo ==========================================================
echo   IT SUPPORT TOOLKIT - DIAGNOSTIK INTERNET & DNS
echo ==========================================================
echo.

set GW_IP=
set HAS_GW=0
set PING_GW=0
set PING_INET=0
set DNS_OK=0

echo [1/4] Memeriksa IP dan Default Gateway...
for /f "usebackq delims=" %%G in (`powershell -NoProfile -Command "(Get-NetRoute -DestinationPrefix '0.0.0.0/0' -ErrorAction SilentlyContinue | Sort-Object RouteMetric | Select-Object -First 1 -ExpandProperty NextHop)"`) do (
    set GW_IP=%%G
)
if not "!GW_IP!"=="" (
    set HAS_GW=1
    echo   - Default Gateway terdeteksi: !GW_IP!
) else (
    echo   - Default Gateway TIDAK ditemukan.
)
echo.

echo [2/4] Uji Ping ke Default Gateway...
if "!HAS_GW!"=="1" (
    ping -n 2 -w 1500 !GW_IP! >nul 2>&1
    if !errorlevel! equ 0 (
        set PING_GW=1
        echo   - Ping Gateway (!GW_IP!): BERHASIL
    ) else (
        echo   - Ping Gateway (!GW_IP!): GAGAL
    )
) else (
    echo   - Dilewati karena Default Gateway kosong.
)
echo.

echo [3/4] Uji Ping ke Internet (8.8.8.8)...
ping -n 2 -w 1500 8.8.8.8 >nul 2>&1
if !errorlevel! equ 0 (
    set PING_INET=1
    echo   - Ping 8.8.8.8: BERHASIL
) else (
    echo   - Ping 8.8.8.8: GAGAL
)
echo.

echo [4/4] Uji Resolusi DNS (google.com)...
nslookup google.com >nul 2>&1
if !errorlevel! equ 0 (
    set DNS_OK=1
    echo   - Resolusi DNS: BERHASIL
) else (
    echo   - Resolusi DNS: GAGAL
)
echo.

echo ==========================================================
echo   RINGKASAN INDIKATOR
echo ==========================================================
echo   Gateway=%HAS_GW%  ^|  PingGateway=%PING_GW%  ^|  PingInternet=%PING_INET%  ^|  DNS=%DNS_OK%
echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!HAS_GW!"=="0" goto :CASE_NO_GW
if "!PING_GW!"=="0" if "!PING_INET!"=="0" goto :CASE_GW_FAIL
if "!PING_GW!"=="1" if "!PING_INET!"=="0" goto :CASE_ISP_FAIL
if "!PING_INET!"=="1" if "!DNS_OK!"=="0" goto :CASE_DNS_FAIL
if "!HAS_GW!"=="1" if "!PING_GW!"=="1" if "!PING_INET!"=="1" if "!DNS_OK!"=="1" goto :CASE_ALL_OK
goto :CASE_INCONCLUSIVE

:CASE_NO_GW
echo [HASIL] Tidak ada Default Gateway / IP valid (kemungkinan kabel lepas, Wi-Fi belum terhubung, atau DHCP gagal).
echo [LANGKAH SELANJUTNYA]
echo   1. Pastikan kabel LAN terpasang / Wi-Fi terhubung (jalankan cek-wifi-dan-sinyal.bat).
echo   2. Jalankan ipconfig /all untuk cek apakah IP 169.254.x.x (APIPA).
echo   3. Jalankan pemulihan-jaringan-windows.bat atau cek DHCP Server.
goto :END

:CASE_GW_FAIL
echo [HASIL] Adapter memiliki Gateway (!GW_IP!), tetapi koneksi ke router/gateway GAGAL.
echo [LANGKAH SELANJUTNYA]
echo   1. Cek lampu port switch/LAN atau ubah ke port jaringan lain.
echo   2. Pastikan tidak ada konfigurasi IP statis yang salah subnet di ncpa.cpl.
echo   3. Cek apakah VPN atau firewall lokal memblokir trafik lokal.
goto :END

:CASE_ISP_FAIL
echo [HASIL] Jaringan lokal (Gateway !GW_IP!) NORMAL, tetapi akses ke internet (8.8.8.8) GAGAL.
echo [LANGKAH SELANJUTNYA]
echo   1. Cek apakah perangkat lain di jaringan yang sama juga tidak bisa internet.
echo   2. Periksa status modem/router ISP atau aturan firewall/proxy kantor.
echo   3. Jika kantor memakai proxy/memblokir ICMP, uji port 443 lewat uji-server-dan-port-tcp.bat.
goto :END

:CASE_DNS_FAIL
echo [HASIL] Koneksi internet (IP 8.8.8.8) NORMAL, tetapi resolusi DNS GAGAL.
echo [LANGKAH SELANJUTNYA]
echo   1. Jalankan pemulihan-jaringan-windows.bat untuk flush dan register ulang DNS.
echo   2. Periksa pengaturan DNS adapter (pastikan DNS kantor aktif atau uji 8.8.8.8).
echo   3. Cek apakah layanan DNS Client di services.msc sedang berjalan.
goto :END

:CASE_ALL_OK
echo [HASIL] NORMAL - Gateway, akses internet, dan DNS berfungsi dengan baik.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika hanya 1 website/server tertentu yang bermasalah, gunakan uji-server-dan-port-tcp.bat.
echo   2. Jika masalah hanya terjadi di browser, cek pengaturan Proxy atau bersihkan cache browser.
goto :END

:CASE_INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Kombinasi hasil tidak konsisten (mis. ping gateway diblokir firewall tetapi internet tetap jalan).
echo [LANGKAH SELANJUTNYA]
echo   1. Cek detail adapter dengan perintah: ipconfig /all
echo   2. Uji akses langsung ke server tujuan menggunakan uji-server-dan-port-tcp.bat.
echo   3. Periksa apakah perangkat sedang memakai VPN atau firewall ketat.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Pemulihan Jaringan Windows (DNS, Winsock & TCP/IP)',
                'slug' => 'pemulihan-jaringan-windows',
                'category' => 'network',
                'description' => 'Reset terpadu DNS cache, ARP, IP lease, Winsock, dan TCP/IP stack dengan evaluasi keberhasilan tiap tahap.',
                'filename' => 'pemulihan-jaringan-windows.bat',
                'requires_admin' => true,
                'notes' => 'Menggabungkan reset DNS dan reset Winsock/TCP-IP dalam 1 script. Jalankan lewat klik kanan -> Run as administrator.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Pemulihan Jaringan Windows
echo ==========================================================
echo   IT SUPPORT TOOLKIT - PEMULIHAN JARINGAN WINDOWS
echo ==========================================================
echo.

net session >nul 2>&1
if !errorlevel! neq 0 (
    echo [PERLU HAK AKSES] Script ini harus dijalankan sebagai Administrator.
    echo [LANGKAH SELANJUTNYA]
    echo   Klik kanan file pemulihan-jaringan-windows.bat lalu pilih "Run as administrator".
    echo.
    endlocal
    pause
    exit /b 1
)

set OK_COUNT=0
set FAIL_COUNT=0

echo [1/4] Membersihkan DNS Cache dan ARP...
ipconfig /flushdns >nul 2>&1
if !errorlevel! equ 0 (
    set /a OK_COUNT+=1
    echo   - Flush DNS: BERHASIL
) else (
    set /a FAIL_COUNT+=1
    echo   - Flush DNS: GAGAL
)
arp -d * >nul 2>&1

echo [2/4] Memperbarui alamat IP (release/renew)...
ipconfig /release >nul 2>&1
ipconfig /renew >nul 2>&1
if !errorlevel! equ 0 (
    set /a OK_COUNT+=1
    echo   - Renew IP: BERHASIL
) else (
    set /a FAIL_COUNT+=1
    echo   - Renew IP: GAGAL atau memakai IP statis
)

echo [3/4] Reset katalog Winsock...
netsh winsock reset >nul 2>&1
if !errorlevel! equ 0 (
    set /a OK_COUNT+=1
    echo   - Reset Winsock: BERHASIL
) else (
    set /a FAIL_COUNT+=1
    echo   - Reset Winsock: GAGAL
)

echo [4/4] Reset TCP/IP stack...
netsh int ip reset >nul 2>&1
if !errorlevel! equ 0 (
    set /a OK_COUNT+=1
    echo   - Reset TCP/IP: BERHASIL
) else (
    set /a FAIL_COUNT+=1
    echo   - Reset TCP/IP: GAGAL
)
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!FAIL_COUNT!"=="0" goto :ALL_OK
if "!OK_COUNT!"=="0" goto :ALL_FAIL
goto :PARTIAL

:ALL_OK
echo [HASIL] BERHASIL - Seluruh 4 tahap pemulihan jaringan sukses dijalankan.
echo [LANGKAH SELANJUTNYA]
echo   1. Restart komputer agar reset Winsock dan TCP/IP berlaku penuh.
echo   2. Setelah restart, verifikasi koneksi dengan diagnostik-jaringan-dasar.bat.
goto :END

:PARTIAL
echo [HASIL] INCONCLUSIVE / SEBAGIAN BERHASIL (!OK_COUNT! sukses, !FAIL_COUNT! gagal).
echo [LANGKAH SELANJUTNYA]
echo   1. Jika Renew IP gagal karena memakai IP statis, itu hal wajar - lanjutkan restart PC.
echo   2. Jika Winsock/TCP-IP gagal, nonaktifkan VPN/antivirus sementara lalu ulangi.
echo   3. Cek status adapter jaringan di Device Manager (devmgmt.msc).
goto :END

:ALL_FAIL
echo [HASIL] GAGAL - Seluruh perintah pemulihan jaringan gagal dieksekusi.
echo [LANGKAH SELANJUTNYA]
echo   1. Pastikan layanan DHCP Client dan DNS Client aktif di services.msc.
echo   2. Periksa apakah driver kartu jaringan bermasalah atau disabled di ncpa.cpl.
echo   3. Jalankan cek-kesehatan-windows-sfc.bat untuk memeriksa kerusakan file sistem.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Uji Akses Server, Jalur & Port TCP',
                'slug' => 'uji-server-dan-port-tcp',
                'category' => 'network',
                'description' => 'Script interaktif menguji DNS, Ping ICMP, dan Port TCP ke server target, lalu menyimpulkan apakah server mati atau port diblokir.',
                'filename' => 'uji-server-dan-port-tcp.bat',
                'requires_admin' => false,
                'notes' => 'Menggabungkan ping, traceroute, dan uji port TCP. Contoh port: 443 (HTTPS), 445 (SMB Share), 3389 (RDP), 9100 (Printer).',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Uji Akses Server dan Port TCP
echo ==========================================================
echo   IT SUPPORT TOOLKIT - UJI SERVER & PORT TCP
echo ==========================================================
echo.

set /p TARGET=Masukkan IP atau Hostname server tujuan (mis. 192.168.1.10): 
if "!TARGET!"=="" (
    echo Target tidak boleh kosong.
    endlocal
    pause
    exit /b 1
)

set /p PORT=Masukkan Port TCP (kosongkan untuk default 443): 
if "!PORT!"=="" set PORT=443

set PING_OK=0
set PORT_OK=0

echo.
echo [1/2] Menguji Ping ICMP ke !TARGET!...
ping -n 3 -w 1500 !TARGET! >nul 2>&1
if !errorlevel! equ 0 (
    set PING_OK=1
    echo   - Ping ICMP: BERHASIL
) else (
    echo   - Ping ICMP: GAGAL / Tidak merespons
)

echo [2/2] Menguji koneksi Port TCP !PORT! ke !TARGET!...
powershell -NoProfile -Command "$r = Test-NetConnection -ComputerName '!TARGET!' -Port !PORT! -WarningAction SilentlyContinue; if ($r.TcpTestSucceeded) { exit 0 } else { exit 1 }" >nul 2>&1
if !errorlevel! equ 0 (
    set PORT_OK=1
    echo   - Port TCP !PORT!: TERBUKA
) else (
    echo   - Port TCP !PORT!: TERTUTUP / TERBLOKIR
)
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!PING_OK!"=="1" if "!PORT_OK!"=="1" goto :BOTH_OK
if "!PING_OK!"=="1" if "!PORT_OK!"=="0" goto :PORT_BLOCKED
if "!PING_OK!"=="0" if "!PORT_OK!"=="1" goto :ICMP_BLOCKED
goto :BOTH_FAIL

:BOTH_OK
echo [HASIL] NORMAL - Server !TARGET! aktif dan Port TCP !PORT! dapat diakses.
echo [LANGKAH SELANJUTNYA]
echo   1. Koneksi jaringan ke server tidak bermasalah.
echo   2. Jika aplikasi tetap error, periksa username/password, sertifikat SSL, atau log aplikasi.
goto :END

:PORT_BLOCKED
echo [HASIL] PORT TERTUTUP / TERBLOKIR - Server merespons Ping, tetapi Port !PORT! gagal dihubungi.
echo [LANGKAH SELANJUTNYA]
echo   1. Pastikan service pada server !TARGET! benar-benar sedang berjalan di port !PORT!.
echo   2. Cek aturan Firewall (Windows Firewall / firewall jaringan) untuk port !PORT!.
echo   3. Pastikan nomor port yang dimasukkan sudah sesuai dengan aplikasi target.
goto :END

:ICMP_BLOCKED
echo [HASIL] PORT TERBUKA (Ping ICMP diblokir) - Akses ke Port !PORT! BERHASIL.
echo [LANGKAH SELANJUTNYA]
echo   1. Ini kondisi normal pada server yang sengaja memblokir ping demi keamanan.
echo   2. Layanan pada port !PORT! siap digunakan.
goto :END

:BOTH_FAIL
echo [HASIL] TIDAK TERJANGKAU / INCONCLUSIVE - Ping dan Port !PORT! ke !TARGET! sama-sama gagal.
echo.
echo Menjalankan Traceroute singkat (maks 8 hop) untuk melihat titik putusnya...
echo ----------------------------------------------------------
tracert -d -h 8 -w 1000 !TARGET!
echo.
echo [LANGKAH SELANJUTNYA]
echo   1. Periksa hop terakhir yang merespons pada traceroute di atas untuk melihat titik putusnya.
echo   2. Pastikan nama host/IP benar dan VPN kantor sudah aktif (jika server internal).
echo   3. Jalankan diagnostik-jaringan-dasar.bat untuk memastikan koneksi lokal PC ini normal.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Diagnostik Wi-Fi & Kekuatan Sinyal',
                'slug' => 'cek-profil-wifi-dan-sinyal',
                'category' => 'network',
                'description' => 'Memeriksa status adapter Wi-Fi, SSID aktif, dan persentase kekuatan sinyal untuk mendiagnosis Wi-Fi lemah atau putus-nyambung.',
                'filename' => 'cek-wifi-dan-sinyal.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Mengevaluasi status koneksi Wi-Fi serta ambang kekuatan sinyal (<50% lemah, 50-74% cukup, >=75% kuat).',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Diagnostik Wi-Fi dan Kekuatan Sinyal
echo ==========================================================
echo   IT SUPPORT TOOLKIT - DIAGNOSTIK WI-FI & SINYAL
echo ==========================================================
echo.

netsh wlan show interfaces
echo.

set WIFI_STATE=UNKNOWN
set WIFI_SIG=-1

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$out = netsh wlan show interfaces 2>&1 | Out-String; if ($out -match 'no wireless interface|tidak ada antarmuka') { 'NO_ADAPTER|-1'; exit }; $st = if ($out -match 'State\s*:\s*(\S+)') { $Matches[1].ToLower() } else { 'unknown' }; $sg = if ($out -match 'Signal\s*:\s*(\d+)%') { $Matches[1] } else { '-1' }; Write-Output ($st + '|' + $sg)"`) do (
    set WIFI_STATE=%%A
    set WIFI_SIG=%%B
)

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if /i "!WIFI_STATE!"=="NO_ADAPTER" goto :NO_ADAPTER
if /i "!WIFI_STATE!"=="disconnected" goto :DISCONNECTED
if "!WIFI_SIG!"=="-1" goto :INCONCLUSIVE
if !WIFI_SIG! lss 50 goto :WEAK_SIGNAL
if !WIFI_SIG! lss 75 goto :MEDIUM_SIGNAL
goto :STRONG_SIGNAL

:NO_ADAPTER
echo [HASIL] Adapter Wi-Fi TIDAK terdeteksi pada perangkat ini.
echo [LANGKAH SELANJUTNYA]
echo   1. Pastikan perangkat memang memiliki Wi-Fi (bukan PC desktop LAN saja).
echo   2. Cek Device Manager (devmgmt.msc) apakah driver Wi-Fi disabled atau bertanda seru.
goto :END

:DISCONNECTED
echo [HASIL] Adapter Wi-Fi aktif tetapi BELUM terhubung ke SSID mana pun.
echo [LANGKAH SELANJUTNYA]
echo   1. Pastikan Airplane Mode mati dan sambungkan ke SSID kantor yang benar.
echo   2. Jika gagal konek terus-menerus, lakukan Forget Network lalu sambungkan ulang.
goto :END

:WEAK_SIGNAL
echo [HASIL] SINYAL WI-FI LEMAH (!WIFI_SIG!%%) - Berisiko tinggi lambat atau sering putus.
echo [LANGKAH SELANJUTNYA]
echo   1. Dekatkan perangkat ke Access Point atau cek apakah terhubung ke AP yang salah (jauh).
echo   2. Pertimbangkan sambungan kabel LAN atau evaluasi jangkauan Access Point di area tersebut.
goto :END

:MEDIUM_SIGNAL
echo [HASIL] SINYAL WI-FI CUKUP (!WIFI_SIG!%%).
echo [LANGKAH SELANJUTNYA]
echo   1. Sinyal cukup untuk kerja normal; jika tetap lambat, jalankan diagnostik-jaringan-dasar.bat.
echo   2. Cek apakah terlalu banyak pengguna di channel/AP yang sama.
goto :END

:STRONG_SIGNAL
echo [HASIL] SINYAL WI-FI KUAT (!WIFI_SIG!%%) - Koneksi nirkabel dalam kondisi baik.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika internet tetap bermasalah, penyebabnya bukan di sinyal Wi-Fi.
echo   2. Lanjutkan pemeriksaan dengan diagnostik-jaringan-dasar.bat.
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Status Wi-Fi atau persentase sinyal tidak terbaca otomatis.
echo [LANGKAH SELANJUTNYA]
echo   1. Baca manual output "netsh wlan show interfaces" di atas.
echo   2. Cek status adapter Wi-Fi di ncpa.cpl dan pastikan layanan WLAN AutoConfig aktif.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Diagnostik Mapped Network Drive (Folder Share)',
                'slug' => 'cek-mapped-network-drive',
                'category' => 'network',
                'description' => 'Memeriksa seluruh mapped network drive (net use) dan mendeteksi drive yang berstatus Unavailable atau Disconnected.',
                'filename' => 'cek-mapped-network-drive.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Membedakan kondisi belum ada mapping drive, ada drive terputus, atau seluruh drive sehat.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Diagnostik Mapped Network Drive
echo ==========================================================
echo   IT SUPPORT TOOLKIT - DIAGNOSTIK MAPPED DRIVE
echo ==========================================================
echo.

net use
echo.

set TOTAL_MAP=0
set BROKEN_MAP=0

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$lines = net use 2>&1 | Where-Object { $_ -match '\\\\' }; $tot = @($lines).Count; $brk = @($lines | Where-Object { $_ -match 'Unavailable|Disconnected' }).Count; Write-Output ($tot.ToString() + '|' + $brk.ToString())"`) do (
    set TOTAL_MAP=%%A
    set BROKEN_MAP=%%B
)

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!TOTAL_MAP!"=="0" goto :NO_DRIVE
if !BROKEN_MAP! gtr 0 goto :HAS_BROKEN
if !TOTAL_MAP! gtr 0 goto :ALL_OK
goto :INCONCLUSIVE

:NO_DRIVE
echo [HASIL] TIDAK ADA MAPPED DRIVE - Tidak ditemukan drive jaringan yang terpasang pada sesi user ini.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika mapping otomatis dari domain, jalankan refresh-group-policy.bat lalu login ulang.
echo   2. Jika manual, coba akses \\IP-Server\Share lewat File Explorer dan pasang Map Network Drive.
goto :END

:HAS_BROKEN
echo [HASIL] TERDETEKSI DRIVE TERPUTUS (!BROKEN_MAP! dari !TOTAL_MAP! drive berstatus Unavailable/Disconnected).
echo [LANGKAH SELANJUTNYA]
echo   1. Uji koneksi ke file server pada port 445 menggunakan uji-server-dan-port-tcp.bat.
echo   2. Cek Windows Credential Manager (control /name Microsoft.CredentialManager) barangkali password berubah.
echo   3. Pastikan VPN aktif jika mengakses file server dari luar kantor.
goto :END

:ALL_OK
echo [HASIL] NORMAL - Seluruh !TOTAL_MAP! mapped drive berstatus terhubung (OK).
echo [LANGKAH SELANJUTNYA]
echo   1. Jika folder tertentu tetap "Access is denied", cek hak akses NTFS/Share user di file server.
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Daftar mapped drive tidak dapat diparsing otomatis.
echo [LANGKAH SELANJUTNYA]
echo   1. Periksa manual hasil perintah "net use" di atas.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Audit Proxy Windows & File Hosts',
                'slug' => 'cek-proxy-dan-hosts',
                'category' => 'network',
                'description' => 'Mendeteksi pengaturan proxy aktif (sisa VPN/kantor) dan entri kustom pada file hosts yang sering memblokir akses website tertentu.',
                'filename' => 'cek-proxy-dan-hosts.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Berguna ketika ping/DNS normal tetapi browser gagal membuka situs tertentu atau selalu error proxy.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Audit Proxy Windows dan File Hosts
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AUDIT PROXY & FILE HOSTS
echo ==========================================================
echo.

set PROXY_ON=0
set PROXY_SRV=-
set HOSTS_CNT=-1

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$p = Get-ItemProperty 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Internet Settings' -ErrorAction SilentlyContinue; $en = if ($p.ProxyEnable -eq 1) { '1' } else { '0' }; $srv = if ($p.ProxyServer) { $p.ProxyServer } else { '-' }; Write-Output ($en + '|' + $srv)"`) do (
    set PROXY_ON=%%A
    set PROXY_SRV=%%B
)

for /f "usebackq delims=" %%H in (`powershell -NoProfile -Command "$f = \"$env:SystemRoot\System32\drivers\etc\hosts\"; if (Test-Path $f) { @(Get-Content $f | Where-Object { $_.Trim() -ne '' -and -not $_.Trim().StartsWith('#') }).Count } else { -1 }"`) do (
    set HOSTS_CNT=%%H
)

echo [1/2] Pengaturan Proxy Windows (User):
echo   - Proxy Aktif : !PROXY_ON! (1=Aktif, 0=Mati)
echo   - Proxy Server: !PROXY_SRV!
echo.

echo [2/2] Entri Kustom File Hosts (di luar komentar #):
echo   - Jumlah entri aktif: !HOSTS_CNT!
if !HOSTS_CNT! gtr 0 (
    echo ----------------------------------------------------------
    powershell -NoProfile -Command "Get-Content \"$env:SystemRoot\System32\drivers\etc\hosts\" | Where-Object { $_.Trim() -ne '' -and -not $_.Trim().StartsWith('#') }"
)
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!HOSTS_CNT!"=="-1" goto :INCONCLUSIVE
if "!PROXY_ON!"=="1" if !HOSTS_CNT! gtr 0 goto :BOTH_FOUND
if "!PROXY_ON!"=="1" goto :PROXY_FOUND
if !HOSTS_CNT! gtr 0 goto :HOSTS_FOUND
goto :ALL_CLEAN

:BOTH_FOUND
echo [HASIL] DITEMUKAN PROXY AKTIF (!PROXY_SRV!) DAN !HOSTS_CNT! ENTRI HOSTS KUSTOM.
echo [LANGKAH SELANJUTNYA]
echo   1. Pastikan alamat proxy !PROXY_SRV! memang masih dipakai di jaringan saat ini (Settings ^> Network ^> Proxy).
echo   2. Periksa entri hosts di atas apakah ada domain yang salah diarahkan ke IP lama/127.0.0.1.
goto :END

:PROXY_FOUND
echo [HASIL] PROXY WINDOWS AKTIF (!PROXY_SRV!), file hosts bersih.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika kantor tidak memakai proxy atau ini sisa VPN, matikan Manual Proxy di Settings ^> Network ^> Proxy.
echo   2. Jika memakai proxy kantor, uji koneksinya menggunakan uji-server-dan-port-tcp.bat.
goto :END

:HOSTS_FOUND
echo [HASIL] DITEMUKAN !HOSTS_CNT! ENTRI KUSTOM DI FILE HOSTS (Proxy nonaktif).
echo [LANGKAH SELANJUTNYA]
echo   1. Cek apakah domain aplikasi yang bermasalah tercatat pada daftar hosts di atas.
echo   2. Untuk mengedit hosts, buka Notepad dengan Run as administrator lalu buka C:\Windows\System32\drivers\etc\hosts.
goto :END

:ALL_CLEAN
echo [HASIL] BERSIH - Tidak ada proxy manual aktif dan tidak ada override di file hosts.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika web tertentu tetap gagal diakses, lanjutkan dengan diagnostik-jaringan-dasar.bat atau uji-server-dan-port-tcp.bat.
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - File hosts tidak dapat dibaca otomatis.
echo [LANGKAH SELANJUTNYA]
echo   1. Periksa manual Settings ^> Network ^> Proxy dan file C:\Windows\System32\drivers\etc\hosts.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],

            // =================================================================
            // 2. SISTEM & OS (8 script, masing-masing punya fokus & IF sendiri)
            // =================================================================
            [
                'title' => 'Audit Spesifikasi Perangkat & Serial Number',
                'slug' => 'informasi-spesifikasi-sistem',
                'category' => 'system',
                'description' => 'Membaca Hostname, Serial Number BIOS (untuk aset ITAM), RAM, OS, dan Uptime, lalu memberi peringatan RAM kecil atau uptime terlalu lama.',
                'filename' => 'info-spesifikasi-sistem.bat',
                'requires_admin' => false,
                'notes' => 'Cocok untuk verifikasi aset Snipe-IT sekaligus cek cepat apakah PC butuh restart (uptime >= 7 hari) atau upgrade RAM.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Audit Spesifikasi Perangkat dan Serial Number
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AUDIT SPESIFIKASI & SERIAL NUMBER
echo ==========================================================
echo.

set SERIAL=UNKNOWN
set RAM_GB=0
set UPTIME_DAYS=-1

for /f "usebackq tokens=1-5 delims=|" %%A in (`powershell -NoProfile -Command "$sn = ((Get-CimInstance Win32_BIOS).SerialNumber + '').Trim(); if (-not $sn) { $sn = 'KOSONG' }; $cs = Get-CimInstance Win32_ComputerSystem; $os = Get-CimInstance Win32_OperatingSystem; $ram = [math]::Round($cs.TotalPhysicalMemory / 1GB); $up = [math]::Floor(((Get-Date) - $os.LastBootUpTime).TotalDays); Write-Output ($sn + '|' + $ram + '|' + $up + '|' + $cs.Model + '|' + $os.Caption)"`) do (
    set SERIAL=%%A
    set RAM_GB=%%B
    set UPTIME_DAYS=%%C
    set MODEL=%%D
    set OS_NAME=%%E
)

echo   Hostname      : %COMPUTERNAME%
echo   Pengguna      : %USERNAME%
echo   Model         : !MODEL!
echo   Serial Number : !SERIAL!
echo   Sistem Operasi: !OS_NAME!
echo   Total RAM     : !RAM_GB! GB
echo   Uptime        : !UPTIME_DAYS! hari sejak restart terakhir
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

set FINDING=0

if /i "!SERIAL!"=="KOSONG" (
    set FINDING=1
    echo [PERHATIAN] Serial Number BIOS tidak terbaca / kosong.
    echo   - Cek stiker fisik di bawah laptop atau casing PC untuk pencocokan aset ITAM.
)
if /i "!SERIAL!"=="To be filled by O.E.M." (
    set FINDING=1
    echo [PERHATIAN] Serial Number berupa teks OEM generik (biasanya PC rakitan).
    echo   - Gunakan Asset Tag fisik pada sistem ITAM.
)

if !RAM_GB! gtr 0 if !RAM_GB! lss 8 (
    set FINDING=1
    echo [PERHATIAN] Kapasitas RAM terdeteksi !RAM_GB! GB (di bawah rekomendasi 8 GB untuk Windows modern).
    echo   - Jika user mengeluh lambat saat multitasking, pertimbangkan upgrade RAM.
)

if !UPTIME_DAYS! geq 7 (
    set FINDING=1
    echo [PERHATIAN] Perangkat belum di-restart selama !UPTIME_DAYS! hari (efek Windows Fast Startup).
    echo   - Lakukan Restart penuh (bukan Shutdown) untuk menyegarkan memori dan menerapkan update.
)

if "!RAM_GB!"=="0" if "!UPTIME_DAYS!"=="-1" (
    echo [HASIL] INCONCLUSIVE - Data WMI/CIM gagal dibaca.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Jalankan perintah manual "systeminfo" untuk melihat detail perangkat.
    echo   2. Pastikan layanan Windows Management Instrumentation (winmgmt) aktif.
    goto :END
)

if "!FINDING!"=="0" (
    echo [HASIL] NORMAL - Serial Number terbaca, RAM memadai (!RAM_GB! GB), dan uptime masih wajar (!UPTIME_DAYS! hari).
    echo [LANGKAH SELANJUTNYA]
    echo   1. Gunakan Serial Number di atas untuk verifikasi data di aplikasi ITAM.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Perbaikan File Sistem Windows (DISM & SFC)',
                'slug' => 'perbaikan-file-sistem-windows-sfc-dism',
                'category' => 'system',
                'description' => 'Menjalankan DISM RestoreHealth dan sfc /scannow, lalu menyimpulkan apakah perbaikan sukses, perlu restart, atau butuh investigasi log.',
                'filename' => 'cek-kesehatan-windows-sfc.bat',
                'requires_admin' => true,
                'notes' => 'Memerlukan Run as administrator. Proses memakan waktu 5-15 menit tergantung kecepatan disk.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Perbaikan File Sistem Windows (DISM + SFC)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - PERBAIKAN FILE SISTEM WINDOWS
echo ==========================================================
echo.

net session >nul 2>&1
if !errorlevel! neq 0 (
    echo [PERLU HAK AKSES] DISM dan SFC membutuhkan hak akses Administrator.
    echo [LANGKAH SELANJUTNYA]
    echo   Klik kanan file cek-kesehatan-windows-sfc.bat lalu pilih "Run as administrator".
    echo.
    endlocal
    pause
    exit /b 1
)

echo [1/2] Menjalankan DISM /Online /Cleanup-Image /RestoreHealth ...
DISM /Online /Cleanup-Image /RestoreHealth
set DISM_CODE=!errorlevel!
echo   - Kode keluar DISM: !DISM_CODE!
echo.

echo [2/2] Menjalankan System File Checker (sfc /scannow) ...
sfc /scannow
set SFC_CODE=!errorlevel!
echo   - Kode keluar SFC : !SFC_CODE!
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!DISM_CODE!"=="0" if "!SFC_CODE!"=="0" goto :BOTH_OK
if "!DISM_CODE!" neq "0" if "!SFC_CODE!"=="0" goto :DISM_ONLY_FAIL
if "!DISM_CODE!"=="0" if "!SFC_CODE!" neq "0" goto :SFC_ONLY_FAIL
goto :BOTH_FAIL

:BOTH_OK
echo [HASIL] BERHASIL - DISM dan SFC selesai tanpa error eksekusi.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika pesan SFC di atas menyebut "repaired corrupt files", segera restart komputer.
echo   2. Uji ulang aplikasi atau fitur Windows yang sebelumnya bermasalah.
goto :END

:DISM_ONLY_FAIL
echo [HASIL] INCONCLUSIVE (DISM gagal dengan kode !DISM_CODE!, tetapi SFC selesai).
echo [LANGKAH SELANJUTNYA]
echo   1. Pastikan perangkat terhubung ke internet dan layanan Windows Update aktif (reset-layanan-windows-update.bat).
echo   2. Jika offline, DISM membutuhkan parameter /Source dari ISO Windows yang sesuai.
goto :END

:SFC_ONLY_FAIL
echo [HASIL] PERLU TINDAK LANJUT - DISM berhasil, tetapi SFC selesai dengan kode !SFC_CODE!.
echo [LANGKAH SELANJUTNYA]
echo   1. Restart komputer lalu jalankan script ini sekali lagi.
echo   2. Periksa detail file yang gagal diperbaiki di C:\Windows\Logs\CBS\CBS.log.
goto :END

:BOTH_FAIL
echo [HASIL] GAGAL - DISM (!DISM_CODE!) dan SFC (!SFC_CODE!) sama-sama gagal.
echo [LANGKAH SELANJUTNYA]
echo   1. Periksa kesehatan fisik SSD/HDD terlebih dahulu dengan cek-kesehatan-smart-disk.bat.
echo   2. Periksa sisa ruang drive C: dengan cek-ruang-disk.bat.
echo   3. Jika disk sehat namun Windows tetap korup, pertimbangkan In-Place Upgrade Repair.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Diagnostik Kesehatan Baterai Laptop',
                'slug' => 'laporan-kesehatan-baterai-laptop',
                'category' => 'system',
                'description' => 'Menghitung persentase kesehatan baterai (Full Charge vs Design Capacity), membuat battery report HTML, dan memberi rekomendasi penggantian.',
                'filename' => 'laporan-baterai-laptop.bat',
                'requires_admin' => false,
                'notes' => 'Menyimpan laporan HTML di Desktop dan langsung menyimpulkan kondisi baterai: Sehat (>=80%), Menurun (60-79%), Perlu Ganti (<60%), atau Inconclusive.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Diagnostik Kesehatan Baterai Laptop
echo ==========================================================
echo   IT SUPPORT TOOLKIT - DIAGNOSTIK BATERAI LAPTOP
echo ==========================================================
echo.

set REPORT_PATH=%USERPROFILE%\Desktop\battery-report-%COMPUTERNAME%.html
set BAT_STATUS=NONE
set BAT_HEALTH=-1

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$b = Get-CimInstance Win32_Battery -ErrorAction SilentlyContinue; if (-not $b) { 'NO_BATTERY|-1'; exit }; $d = (Get-CimInstance -Namespace root\wmi -ClassName BatteryStaticData -ErrorAction SilentlyContinue | Select-Object -First 1).DesignedCapacity; $f = (Get-CimInstance -Namespace root\wmi -ClassName BatteryFullChargedCapacity -ErrorAction SilentlyContinue | Select-Object -First 1).FullChargedCapacity; if ($d -gt 0 -and $f -gt 0) { $pct = [math]::Round(($f / $d) * 100); Write-Output ('OK|' + $pct) } else { Write-Output 'UNKNOWN|-1' }"`) do (
    set BAT_STATUS=%%A
    set BAT_HEALTH=%%B
)

echo Membuat laporan detail powercfg /batteryreport ...
powercfg /batteryreport /output "%REPORT_PATH%" >nul 2>&1
set REPORT_ERR=!errorlevel!
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if /i "!BAT_STATUS!"=="NO_BATTERY" goto :NO_BAT
if "!BAT_HEALTH!"=="-1" goto :INCONCLUSIVE
if !BAT_HEALTH! lss 60 goto :REPLACE_BAT
if !BAT_HEALTH! lss 80 goto :DEGRADED_BAT
goto :HEALTHY_BAT

:NO_BAT
echo [HASIL] TIDAK ADA BATERAI TERDETEKSI - Perangkat ini PC Desktop atau baterai tidak terbaca oleh sistem.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika ini laptop, periksa konektor baterai atau status di Device Manager (Batteries).
goto :END

:REPLACE_BAT
echo [HASIL] PERLU PENGGANTIAN - Kesehatan baterai tinggal !BAT_HEALTH!%% dari kapasitas desain awal.
echo [LANGKAH SELANJUTNYA]
echo   1. Lampirkan file %REPORT_PATH% sebagai bukti teknis pengajuan penggantian baterai baru.
echo   2. Ingatkan pengguna untuk menyimpan pekerjaan rutin saat memakai baterai.
goto :OPEN_REPORT

:DEGRADED_BAT
echo [HASIL] MENURUN WAJAR - Kesehatan baterai berada di !BAT_HEALTH!%% (kisaran 60-79%%).
echo [LANGKAH SELANJUTNYA]
echo   1. Masih layak pakai namun daya tahan sudah berkurang.
echo   2. Cek Power Mode (Balanced/Best Power Efficiency) dan aplikasi boros daya di Task Manager.
goto :OPEN_REPORT

:HEALTHY_BAT
echo [HASIL] SEHAT - Kesehatan baterai masih sangat baik (!BAT_HEALTH!%%).
echo [LANGKAH SELANJUTNYA]
echo   1. Jika baterai tetap terasa cepat habis, penyebabnya kemungkinan aplikasi berat/kecerahan layar.
echo   2. Periksa riwayat pemakaian di file laporan HTML untuk melihat aplikasi penguras baterai.
goto :OPEN_REPORT

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Persentase kesehatan baterai tidak bisa dihitung otomatis via WMI.
echo [LANGKAH SELANJUTNYA]
echo   1. Buka file laporan HTML di Desktop lalu bandingkan manual "FULL CHARGE CAPACITY" vs "DESIGN CAPACITY".
goto :OPEN_REPORT

:OPEN_REPORT
if "!REPORT_ERR!"=="0" if exist "%REPORT_PATH%" (
    echo.
    echo Membuka laporan lengkap: %REPORT_PATH%
    start "" "%REPORT_PATH%"
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Pemulihan Layanan Windows Update',
                'slug' => 'reset-layanan-windows-update',
                'category' => 'system',
                'description' => 'Me-restart layanan wuauserv dan BITS lalu memverifikasi apakah keduanya benar-benar kembali berstatus RUNNING.',
                'filename' => 'reset-layanan-windows-update.bat',
                'requires_admin' => true,
                'notes' => 'Mengatasi Windows Update macet (stuck downloading/checking). Memerlukan Run as administrator.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Pemulihan Layanan Windows Update
echo ==========================================================
echo   IT SUPPORT TOOLKIT - PEMULIHAN WINDOWS UPDATE
echo ==========================================================
echo.

net session >nul 2>&1
if !errorlevel! neq 0 (
    echo [PERLU HAK AKSES] Restart layanan sistem memerlukan hak akses Administrator.
    echo [LANGKAH SELANJUTNYA]
    echo   Klik kanan file reset-layanan-windows-update.bat lalu pilih "Run as administrator".
    echo.
    endlocal
    pause
    exit /b 1
)

echo [1/3] Menghentikan layanan wuauserv dan BITS...
net stop wuauserv >nul 2>&1
net stop bits >nul 2>&1
timeout /t 2 /nobreak >nul

echo [2/3] Menjalankan kembali layanan BITS dan wuauserv...
net start bits >nul 2>&1
net start wuauserv >nul 2>&1

echo [3/3] Memverifikasi status kedua layanan...
set WUAU_RUN=0
set BITS_RUN=0
sc query wuauserv | findstr /I "RUNNING" >nul 2>&1 && set WUAU_RUN=1
sc query bits | findstr /I "RUNNING" >nul 2>&1 && set BITS_RUN=1

echo   - Status wuauserv RUNNING : !WUAU_RUN!
echo   - Status bits     RUNNING : !BITS_RUN!
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!WUAU_RUN!"=="1" if "!BITS_RUN!"=="1" goto :BOTH_RUN
if "!WUAU_RUN!"=="0" if "!BITS_RUN!"=="0" goto :BOTH_STOP
goto :PARTIAL_RUN

:BOTH_RUN
echo [HASIL] BERHASIL - Layanan Windows Update (wuauserv) dan BITS aktif kembali.
echo [LANGKAH SELANJUTNYA]
echo   1. Buka Settings ^> Windows Update lalu klik "Check for updates".
echo   2. Pastikan ruang kosong drive C: mencukupi (cek-ruang-disk.bat).
goto :END

:PARTIAL_RUN
echo [HASIL] INCONCLUSIVE / SEBAGIAN AKTIF - Salah satu layanan belum berstatus RUNNING.
echo [LANGKAH SELANJUTNYA]
echo   1. Buka services.msc dan cek Startup Type "Windows Update" dan "Background Intelligent Transfer Service".
echo   2. Pastikan keduanya tidak diatur ke Disabled oleh Group Policy.
goto :END

:BOTH_STOP
echo [HASIL] GAGAL - Kedua layanan gagal dijalankan kembali.
echo [LANGKAH SELANJUTNYA]
echo   1. Cek apakah ada kebijakan WSUS/GPO yang menonaktifkan Windows Update.
echo   2. Jalankan cek-kesehatan-windows-sfc.bat untuk memperbaiki komponen sistem Windows.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Refresh Group Policy & Status Domain',
                'slug' => 'refresh-group-policy-domain',
                'category' => 'system',
                'description' => 'Memeriksa apakah PC tergabung Active Directory (Domain) lalu menjalankan gpupdate /force dan mengevaluasi hasilnya.',
                'filename' => 'refresh-group-policy.bat',
                'requires_admin' => true,
                'notes' => 'Otomatis membedakan PC Workgroup vs Domain Active Directory agar teknisi tidak bingung saat gpupdate tidak mengambil policy kantor.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Refresh Group Policy dan Status Domain
echo ==========================================================
echo   IT SUPPORT TOOLKIT - REFRESH GROUP POLICY & DOMAIN
echo ==========================================================
echo.

set IN_DOMAIN=False
set DOMAIN_NAME=WORKGROUP

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$cs = Get-CimInstance Win32_ComputerSystem; Write-Output ($cs.PartOfDomain.ToString() + '|' + $cs.Domain)"`) do (
    set IN_DOMAIN=%%A
    set DOMAIN_NAME=%%B
)

echo   Status Domain : !IN_DOMAIN! (!DOMAIN_NAME!)
echo.
echo Menjalankan gpupdate /force ...
gpupdate /force
set GP_ERR=!errorlevel!
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if /i "!IN_DOMAIN!"=="False" goto :WORKGROUP
if "!GP_ERR!"=="0" goto :DOMAIN_OK
goto :DOMAIN_FAIL

:WORKGROUP
echo [HASIL] KOMPUTER WORKGROUP (BUKAN DOMAIN) - Perangkat tidak tergabung ke Active Directory.
echo [LANGKAH SELANJUTNYA]
echo   1. Pembaruan hanya berlaku untuk Local Group Policy.
echo   2. Jika PC ini seharusnya menerima policy kantor, lakukan Domain Join dan pastikan DNS mengarah ke Domain Controller.
goto :END

:DOMAIN_OK
echo [HASIL] BERHASIL - Group Policy domain (!DOMAIN_NAME!) berhasil diperbarui.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika perubahan berupa mapped drive atau policy user tertentu, minta pengguna Sign Out lalu Login ulang.
echo   2. Untuk melihat daftar policy yang diterapkan, jalankan perintah: gpresult /r
goto :END

:DOMAIN_FAIL
echo [HASIL] GAGAL / INCONCLUSIVE - Komputer tergabung domain (!DOMAIN_NAME!), tetapi gpupdate gagal (kode !GP_ERR!).
echo [LANGKAH SELANJUTNYA]
echo   1. Pastikan PC terhubung ke jaringan kantor / VPN dan bisa menjangkau Domain Controller.
echo   2. Uji port 389 (LDAP) atau 445 (SMB) ke Domain Controller dengan uji-server-dan-port-tcp.bat.
echo   3. Pastikan jam/tanggal Windows sinkron dengan server (selisih waktu menyebabkan gagal autentikasi AD).
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Audit Startup & Log Error Sistem (Event Viewer)',
                'slug' => 'cek-startup-dan-event-error',
                'category' => 'system',
                'description' => 'Menghitung beban aplikasi Startup dan jumlah Critical/Error sistem 48 jam terakhir untuk membedakan PC lambat vs indikasi crash.',
                'filename' => 'cek-startup-dan-event-error.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Membantu menentukan apakah masalah berasal dari kebanyakan aplikasi startup atau error sistem/hardware.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Audit Startup dan Error Sistem
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AUDIT STARTUP & EVENT ERROR
echo ==========================================================
echo.

echo [1/2] Program Startup Windows:
echo ----------------------------------------------------------
powershell -NoProfile -Command "Get-CimInstance Win32_StartupCommand | Select-Object Name, Location | Format-Table -AutoSize"

echo [2/2] Error / Critical Sistem (48 jam terakhir, maks 10):
echo ----------------------------------------------------------
powershell -NoProfile -Command "$since = (Get-Date).AddHours(-48); $ev = Get-WinEvent -FilterHashtable @{LogName='System'; Level=1,2; StartTime=$since} -MaxEvents 10 -ErrorAction SilentlyContinue; if ($ev) { $ev | Select-Object TimeCreated, Id, ProviderName | Format-Table -AutoSize } else { Write-Output 'Tidak ada Critical/Error sistem dalam 48 jam terakhir.' }"
echo.

set STARTUP_CNT=-1
set ERR_CNT=-1

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$st = @(Get-CimInstance Win32_StartupCommand -ErrorAction SilentlyContinue).Count; $since = (Get-Date).AddHours(-48); $er = @(Get-WinEvent -FilterHashtable @{LogName='System'; Level=1,2; StartTime=$since} -ErrorAction SilentlyContinue).Count; Write-Output ($st.ToString() + '|' + $er.ToString())"`) do (
    set STARTUP_CNT=%%A
    set ERR_CNT=%%B
)

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
echo   Jumlah Startup=!STARTUP_CNT!  ^|  Error Sistem 48 jam=!ERR_CNT!
echo.

if "!STARTUP_CNT!"=="-1" goto :INCONCLUSIVE
if !ERR_CNT! geq 5 goto :HIGH_ERR
if !STARTUP_CNT! geq 8 goto :HIGH_STARTUP
if "!ERR_CNT!"=="0" goto :ALL_CLEAN
goto :MODERATE_ERR

:HIGH_ERR
echo [HASIL] TERDETEKSI BANYAK ERROR SISTEM (!ERR_CNT! kejadian dalam 48 jam terakhir).
echo [LANGKAH SELANJUTNYA]
echo   1. Buka Event Viewer (eventvwr.msc ^> Windows Logs ^> System) dan cek detail Event ID di atas.
echo   2. Jika sumber error adalah Disk/Ntfs, segera jalankan cek-kesehatan-smart-disk.bat.
echo   3. Jika sumber error adalah Kernel-Power/OS, jalankan cek-kesehatan-windows-sfc.bat.
goto :END

:HIGH_STARTUP
echo [HASIL] BEBAN STARTUP TINGGI (!STARTUP_CNT! aplikasi), error sistem rendah (!ERR_CNT!).
echo [LANGKAH SELANJUTNYA]
echo   1. Penyebab utama PC lambat saat menyala kemungkinan aplikasi Startup yang terlalu banyak.
echo   2. Buka Task Manager (Ctrl+Shift+Esc) ^> Startup Apps lalu Disable aplikasi yang tidak wajib.
goto :END

:MODERATE_ERR
echo [HASIL] INCONCLUSIVE / PERLU PANTAUAN - Ditemukan !ERR_CNT! error ringan dalam 48 jam terakhir.
echo [LANGKAH SELANJUTNYA]
echo   1. Cocokkan jam kejadian Event ID di atas dengan waktu pengguna mengalami kendala.
echo   2. Jika keluhan berupa PC lambat, lanjutkan cek ruang disk (cek-ruang-disk.bat) dan RAM (info-spesifikasi-sistem.bat).
goto :END

:ALL_CLEAN
echo [HASIL] NORMAL - Tidak ada error sistem kritis 48 jam terakhir dan beban startup wajar.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika keluhan tetap muncul, periksa spesifik di aplikasi yang digunakan atau cek CPU/RAM di Task Manager.
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Gagal membaca data Startup atau Event Viewer.
echo [LANGKAH SELANJUTNYA]
echo   1. Periksa manual lewat Task Manager dan Event Viewer (eventvwr.msc).
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Deteksi Driver & Perangkat Bermasalah',
                'slug' => 'cek-driver-bermasalah',
                'category' => 'system',
                'description' => 'Memindai seluruh perangkat PnP (kamera, audio, Bluetooth, USB, jaringan) yang bertanda error di Device Manager.',
                'filename' => 'cek-driver-bermasalah.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Sangat cepat untuk kasus kamera Zoom tidak terdeteksi, suara hilang, USB tidak terbaca, atau Bluetooth error.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Deteksi Driver dan Perangkat Bermasalah
echo ==========================================================
echo   IT SUPPORT TOOLKIT - DETEKSI DRIVER BERMASALAH
echo ==========================================================
echo.

echo Memindai perangkat PnP (Device Manager)...
powershell -NoProfile -Command "$bad = @(Get-PnpDevice -PresentOnly -ErrorAction SilentlyContinue | Where-Object { $_.Status -ne 'OK' }); if ($bad.Count -gt 0) { $bad | Select-Object Class, FriendlyName, Status, Problem | Format-Table -AutoSize } else { Write-Output 'Tidak ditemukan perangkat bermasalah.' }"
echo.

set TOTAL_PNP=-1
set BAD_PNP=0

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$all = @(Get-PnpDevice -PresentOnly -ErrorAction SilentlyContinue); $bad = @($all | Where-Object { $_.Status -ne 'OK' }); Write-Output ($all.Count.ToString() + '|' + $bad.Count.ToString())"`) do (
    set TOTAL_PNP=%%A
    set BAD_PNP=%%B
)

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!TOTAL_PNP!"=="-1" goto :INCONCLUSIVE
if "!TOTAL_PNP!"=="0" goto :INCONCLUSIVE
if !BAD_PNP! gtr 0 goto :FOUND_BAD
goto :ALL_OK

:FOUND_BAD
echo [HASIL] TERDETEKSI !BAD_PNP! PERANGKAT / DRIVER BERMASALAH dari !TOTAL_PNP! perangkat aktif.
echo [LANGKAH SELANJUTNYA]
echo   1. Buka Device Manager (devmgmt.msc) dan cari nama perangkat pada daftar di atas.
echo   2. Lakukan Update Driver atau Uninstall Device lalu klik "Scan for hardware changes" / Restart PC.
echo   3. Jika masalah pada kamera/audio, cek juga Windows Privacy Settings (Microphone/Camera access).
goto :END

:ALL_OK
echo [HASIL] NORMAL - Seluruh !TOTAL_PNP! perangkat yang terpasang berstatus OK di Device Manager.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika kamera/mic/USB tetap tidak berfungsi, cek switch fisik privacy shutter, port USB lain, atau izin aplikasi.
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Daftar perangkat PnP gagal dibaca otomatis.
echo [LANGKAH SELANJUTNYA]
echo   1. Buka Device Manager secara manual (Win+R lalu ketik devmgmt.msc) dan cek ikon tanda seru kuning.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Audit Beban CPU, RAM & Proses Terberat',
                'slug' => 'cek-beban-cpu-ram',
                'category' => 'system',
                'description' => 'Mengukur persentase pemakaian CPU & RAM saat ini beserta 5 proses terberat untuk menyimpulkan sumber bottleneck PC lambat.',
                'filename' => 'cek-beban-cpu-ram.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Membedakan bottleneck CPU (>=85%), RAM penuh (>=85%), keduanya tinggi, atau normal/inconclusive.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Audit Beban CPU dan RAM
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AUDIT BEBAN CPU & RAM
echo ==========================================================
echo.

set CPU_PCT=-1
set RAM_PCT=-1

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$cpu = [math]::Round((Get-CimInstance Win32_Processor | Measure-Object -Property LoadPercentage -Average).Average); $os = Get-CimInstance Win32_OperatingSystem; $ram = if ($os.TotalVisibleMemorySize -gt 0) { [math]::Round((($os.TotalVisibleMemorySize - $os.FreePhysicalMemory) / $os.TotalVisibleMemorySize) * 100) } else { -1 }; Write-Output ($cpu.ToString() + '|' + $ram.ToString())"`) do (
    set CPU_PCT=%%A
    set RAM_PCT=%%B
)

echo   Pemakaian CPU saat ini : !CPU_PCT!%%
echo   Pemakaian RAM saat ini : !RAM_PCT!%%
echo.

echo Top 5 Proses Pemakan RAM Terbesar:
echo ----------------------------------------------------------
powershell -NoProfile -Command "Get-Process | Sort-Object WorkingSet64 -Descending | Select-Object -First 5 Name, Id, @{n='RAM(MB)';e={[math]::Round($_.WorkingSet64/1MB,1)}}, @{n='CPU(s)';e={[math]::Round($_.CPU,1)}} | Format-Table -AutoSize"

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!CPU_PCT!"=="-1" goto :INCONCLUSIVE
if "!RAM_PCT!"=="-1" goto :INCONCLUSIVE
if !CPU_PCT! geq 85 if !RAM_PCT! geq 85 goto :BOTH_HIGH
if !RAM_PCT! geq 85 goto :RAM_HIGH
if !CPU_PCT! geq 85 goto :CPU_HIGH
goto :NORMAL_LOAD

:BOTH_HIGH
echo [HASIL] BOTTLENECK GANDA - CPU (!CPU_PCT!%%) DAN RAM (!RAM_PCT!%%) sama-sama sangat tinggi!
echo [LANGKAH SELANJUTNYA]
echo   1. Tutup aplikasi berat di daftar Top 5 di atas (mis. tab browser berlebihan atau proses macet).
echo   2. Cek spesifikasi RAM perangkat lewat info-spesifikasi-sistem.bat dan startup di cek-startup-dan-event-error.bat.
goto :END

:RAM_HIGH
echo [HASIL] BOTTLENECK RAM - Pemakaian memori mencapai !RAM_PCT!%% (CPU masih !CPU_PCT!%%).
echo [LANGKAH SELANJUTNYA]
echo   1. Tutup aplikasi pemakan RAM terbesar pada daftar Top 5 di atas.
echo   2. Cek total kapasitas RAM lewat info-spesifikasi-sistem.bat; jika hanya 4-8 GB, pertimbangkan upgrade RAM.
goto :END

:CPU_HIGH
echo [HASIL] BOTTLENECK CPU - Beban prosesor tinggi (!CPU_PCT!%%), memori masih cukup (!RAM_PCT!%%).
echo [LANGKAH SELANJUTNYA]
echo   1. Buka Task Manager (Ctrl+Shift+Esc) dan urutkan berdasarkan kolom CPU untuk melihat proses aktif.
echo   2. Cek apakah Windows Update atau pemindaian antivirus sedang berjalan di latar belakang.
goto :END

:NORMAL_LOAD
echo [HASIL] NORMAL / INCONCLUSIVE - Beban CPU (!CPU_PCT!%%) dan RAM (!RAM_PCT!%%) saat ini masih wajar.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika PC tetap terasa lambat, kemungkinan bottleneck ada di penyimpanan (HDD penuh/rusak).
echo   2. Lanjutkan dengan cek-ruang-disk.bat dan cek-kesehatan-smart-disk.bat.
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Persentase CPU/RAM tidak terbaca otomatis.
echo [LANGKAH SELANJUTNYA]
echo   1. Pantau langsung melalui Task Manager (Ctrl+Shift+Esc ^> Performance).
goto :END

:END
echo.
endlocal
pause
BAT,
            ],

            // =================================================================
            // 3. PENYIMPANAN (3 script, masing-masing punya fokus & IF sendiri)
            // =================================================================
            [
                'title' => 'Audit Kapasitas & Sisa Ruang Disk',
                'slug' => 'cek-ruang-penyimpanan-disk',
                'category' => 'storage',
                'description' => 'Menampilkan seluruh partisi drive dan mengevaluasi persentase sisa ruang drive C: (Kritis <10%, Menipis 10-20%, Normal >20%).',
                'filename' => 'cek-ruang-disk.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Memberikan peringatan dini sebelum drive C: penuh total dan menyebabkan Windows gagal update atau sangat lambat.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Audit Kapasitas dan Sisa Ruang Disk
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AUDIT RUANG PENYIMPANAN
echo ==========================================================
echo.

powershell -NoProfile -Command "Get-PSDrive -PSProvider FileSystem | Select-Object Name, Root, @{n='Terpakai(GB)';e={[math]::Round($_.Used/1GB,2)}}, @{n='Tersedia(GB)';e={[math]::Round($_.Free/1GB,2)}}, @{n='Sisa(%)';e={if(($_.Used+$_.Free)-gt 0){[math]::Round(($_.Free/($_.Used+$_.Free))*100,1)}else{0}}} | Format-Table -AutoSize"

set C_FREE_PCT=-1
set C_FREE_GB=0

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$d = Get-PSDrive C -ErrorAction SilentlyContinue; if ($d -and ($d.Used + $d.Free) -gt 0) { $pct = [math]::Floor(($d.Free / ($d.Used + $d.Free)) * 100); $gb = [math]::Round($d.Free / 1GB, 1); Write-Output ($pct.ToString() + '|' + $gb.ToString()) } else { Write-Output '-1|0' }"`) do (
    set C_FREE_PCT=%%A
    set C_FREE_GB=%%B
)

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!C_FREE_PCT!"=="-1" goto :INCONCLUSIVE
if !C_FREE_PCT! lss 10 goto :CRITICAL
if !C_FREE_PCT! lss 20 goto :WARNING
goto :HEALTHY

:CRITICAL
echo [HASIL] KRITIS - Sisa ruang drive C: hanya !C_FREE_GB! GB (!C_FREE_PCT!%%).
echo [LANGKAH SELANJUTNYA]
echo   1. Segera jalankan bersihkan-file-temp.bat untuk melegakan ruang sementara.
echo   2. Periksa folder Downloads, Desktop, dan Recycle Bin untuk file besar yang bisa dipindahkan.
echo   3. Hindari menjalankan Windows Update sebelum ruang kosong minimal 15-20 GB.
goto :END

:WARNING
echo [HASIL] MENIPIS - Sisa ruang drive C: tinggal !C_FREE_GB! GB (!C_FREE_PCT!%%).
echo [LANGKAH SELANJUTNYA]
echo   1. Disarankan menjalankan bersihkan-file-temp.bat atau Storage Sense di Windows Settings.
echo   2. Arahkan pengguna memindahkan dokumen besar ke drive D: atau cloud/file server.
goto :END

:HEALTHY
echo [HASIL] NORMAL - Ruang kosong drive C: masih lega (!C_FREE_GB! GB / !C_FREE_PCT!%%).
echo [LANGKAH SELANJUTNYA]
echo   1. Penyimpanan bukan penyebab keluhan performa; lanjutkan cek kesehatan disk di cek-kesehatan-smart-disk.bat.
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Kapasitas drive C: tidak dapat dihitung otomatis.
echo [LANGKAH SELANJUTNYA]
echo   1. Periksa manual lewat File Explorer (This PC) atau Disk Management (diskmgmt.msc).
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Pembersihan File Sementara (Temp Cleanup)',
                'slug' => 'bersihkan-file-temp',
                'category' => 'storage',
                'description' => 'Membersihkan %TEMP% dan C:\Windows\Temp lalu menghitung berapa MB ruang drive C: yang berhasil dibebaskan.',
                'filename' => 'bersihkan-file-temp.bat',
                'requires_admin' => true,
                'notes' => 'Aman dan tidak menyentuh dokumen pengguna. Menampilkan selisih ruang kosong sebelum dan sesudah pembersihan.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Pembersihan File Sementara (Temp Cleanup)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - PEMBERSIHAN FILE TEMP
echo ==========================================================
echo.

set BEFORE_MB=-1
set AFTER_MB=-1

for /f "usebackq delims=" %%M in (`powershell -NoProfile -Command "[math]::Floor((Get-PSDrive C).Free / 1MB)"`) do set BEFORE_MB=%%M

echo [1/2] Membersihkan folder Temp pengguna (%TEMP%)...
del /f /s /q "%TEMP%\*" >nul 2>&1
for /d %%D in ("%TEMP%\*") do rd /s /q "%%D" >nul 2>&1

echo [2/2] Membersihkan folder C:\Windows\Temp...
del /f /s /q "C:\Windows\Temp\*" >nul 2>&1
for /d %%D in ("C:\Windows\Temp\*") do rd /s /q "%%D" >nul 2>&1

for /f "usebackq delims=" %%M in (`powershell -NoProfile -Command "[math]::Floor((Get-PSDrive C).Free / 1MB)"`) do set AFTER_MB=%%M

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!BEFORE_MB!"=="-1" goto :INCONCLUSIVE
if "!AFTER_MB!"=="-1" goto :INCONCLUSIVE

set /a GAIN_MB=!AFTER_MB!-!BEFORE_MB!
echo   Ruang bebas bertambah: !GAIN_MB! MB
echo.

if !GAIN_MB! gtr 100 goto :BIG_GAIN
if !GAIN_MB! gtr 0 goto :SMALL_GAIN
goto :NO_GAIN

:BIG_GAIN
echo [HASIL] BERHASIL - Pembersihan membebaskan ruang signifikan sebesar !GAIN_MB! MB.
echo [LANGKAH SELANJUTNYA]
echo   1. Verifikasi sisa ruang terbaru menggunakan cek-ruang-disk.bat.
goto :END

:SMALL_GAIN
echo [HASIL] SELESAI (Dampak Kecil) - Hanya !GAIN_MB! MB file temp yang terhapus.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika drive C: masih penuh, penyebabnya bukan di folder Temp.
echo   2. Jalankan Disk Cleanup (cleanmgr) atau periksa folder Downloads dan profil browser.
goto :END

:NO_GAIN
echo [HASIL] INCONCLUSIVE / TIDAK BERUBAH - Ruang kosong tidak bertambah (!GAIN_MB! MB).
echo [LANGKAH SELANJUTNYA]
echo   1. File temp mungkin sedang dipakai aplikasi aktif (tutup browser/Office lalu jalankan ulang).
echo   2. Jika dijalankan tanpa Administrator, C:\Windows\Temp tidak ikut dibersihkan.
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Pembersihan berjalan tetapi ukuran ruang kosong gagal dibandingkan.
echo [LANGKAH SELANJUTNYA]
echo   1. Cek sisa ruang drive C: secara manual lewat cek-ruang-disk.bat.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Diagnostik Kesehatan Fisik Disk (SSD / HDD)',
                'slug' => 'cek-kesehatan-smart-disk',
                'category' => 'storage',
                'description' => 'Memeriksa HealthStatus seluruh drive fisik (SSD/HDD) dan memberi peringatan segera backup bila ada drive Warning/Unhealthy.',
                'filename' => 'cek-kesehatan-smart-disk.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Otomatis membedakan drive sehat, drive bermasalah, atau kondisi controller/VM yang tidak mengekspos SMART (Inconclusive).',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Diagnostik Kesehatan Fisik Disk
echo ==========================================================
echo   IT SUPPORT TOOLKIT - KESEHATAN FISIK DISK (SSD / HDD)
echo ==========================================================
echo.

powershell -NoProfile -Command "Get-PhysicalDisk -ErrorAction SilentlyContinue | Select-Object FriendlyName, MediaType, HealthStatus, OperationalStatus, @{n='Ukuran(GB)';e={[math]::Round($_.Size/1GB,1)}} | Format-Table -AutoSize"

set TOTAL_DISK=0
set BAD_DISK=0

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$d = @(Get-PhysicalDisk -ErrorAction SilentlyContinue); $tot = $d.Count; $bad = @($d | Where-Object { $_.HealthStatus -ne 'Healthy' }).Count; Write-Output ($tot.ToString() + '|' + $bad.ToString())"`) do (
    set TOTAL_DISK=%%A
    set BAD_DISK=%%B
)

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!TOTAL_DISK!"=="0" goto :INCONCLUSIVE
if !BAD_DISK! gtr 0 goto :UNHEALTHY
goto :HEALTHY

:UNHEALTHY
echo [HASIL] PERINGATAN KERUSAKAN DISK - Terdeteksi !BAD_DISK! dari !TOTAL_DISK! drive TIDAK Healthy!
echo [LANGKAH SELANJUTNYA]
echo   1. SEGERA backup seluruh data penting pengguna ke drive eksternal / server.
echo   2. Catat nama/model drive di atas dan ajukan penggantian SSD/HDD baru.
echo   3. Hindari menjalankan proses berat (seperti defrag/chkdsk agresif) sebelum backup selesai.
goto :END

:HEALTHY
echo [HASIL] SEHAT - Seluruh !TOTAL_DISK! drive fisik berstatus Healthy.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika PC tetap terasa lambat, cek sisa ruang (cek-ruang-disk.bat) atau aplikasi startup (cek-startup-dan-event-error.bat).
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Status SMART/PhysicalDisk tidak terbaca oleh Windows (umum terjadi pada RAID controller atau VM).
echo [LANGKAH SELANJUTNYA]
echo   1. Periksa kesehatan disk lewat BIOS/UEFI Diagnostics vendor (Dell/HP/Lenovo) atau utilitas seperti CrystalDiskInfo.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],

            // =================================================================
            // 4. PRINTER & PERIFERAL (2 script, fokus berbeda & punya IF)
            // =================================================================
            [
                'title' => 'Pemulihan Print Spooler & Bersihkan Antrean Macet',
                'slug' => 'restart-layanan-print-spooler',
                'category' => 'printer',
                'description' => 'Mengecek jumlah antrean cetak tersangkut, membersihkan spooler, merestart layanan, dan mengevaluasi apakah masalah memang dari antrean.',
                'filename' => 'restart-print-spooler.bat',
                'requires_admin' => true,
                'notes' => 'Memerlukan Run as administrator. Otomatis membedakan apakah ada antrean yang tersangkut atau antrean memang sudah kosong.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Pemulihan Print Spooler
echo ==========================================================
echo   IT SUPPORT TOOLKIT - PEMULIHAN PRINT SPOOLER
echo ==========================================================
echo.

net session >nul 2>&1
if !errorlevel! neq 0 (
    echo [PERLU HAK AKSES] Restart Print Spooler memerlukan hak akses Administrator.
    echo [LANGKAH SELANJUTNYA]
    echo   Klik kanan file restart-print-spooler.bat lalu pilih "Run as administrator".
    echo.
    endlocal
    pause
    exit /b 1
)

set STUCK_CNT=0
for /f "usebackq delims=" %%C in (`powershell -NoProfile -Command "@(Get-ChildItem -Path \"$env:SystemRoot\System32\spool\PRINTERS\" -File -ErrorAction SilentlyContinue).Count"`) do set STUCK_CNT=%%C

echo [1/3] Menghentikan layanan Print Spooler (antrean ditemukan: !STUCK_CNT! file)...
net stop spooler >nul 2>&1

echo [2/3] Membersihkan folder antrean spooler...
del /q /f /s "%systemroot%\System32\spool\PRINTERS\*.*" >nul 2>&1

echo [3/3] Menjalankan kembali layanan Print Spooler...
net start spooler >nul 2>&1

set SPOOL_RUN=0
sc query spooler | findstr /I "RUNNING" >nul 2>&1 && set SPOOL_RUN=1
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!SPOOL_RUN!"=="0" goto :SPOOL_FAIL
if !STUCK_CNT! gtr 0 goto :FIXED_STUCK
goto :INCONCLUSIVE_EMPTY

:FIXED_STUCK
echo [HASIL] BERHASIL - Ditemukan dan dibersihkan !STUCK_CNT! file antrean macet; Print Spooler kembali aktif.
echo [LANGKAH SELANJUTNYA]
echo   1. Coba cetak ulang dokumen atau Test Page.
goto :END

:INCONCLUSIVE_EMPTY
echo [HASIL] INCONCLUSIVE - Print Spooler aktif kembali, tetapi antrean cetak memang kosong (0 file).
echo [LANGKAH SELANJUTNYA]
echo   1. Masalah kemungkinan bukan di antrean Windows.
echo   2. Jalankan daftar-printer-terpasang.bat untuk cek status Offline/Error dan IP printer.
echo   3. Periksa kondisi fisik printer (kertas habis, paper jam, kabel USB/LAN).
goto :END

:SPOOL_FAIL
echo [HASIL] GAGAL - Layanan Print Spooler gagal dijalankan kembali.
echo [LANGKAH SELANJUTNYA]
echo   1. Kemungkinan ada driver printer yang korup atau layanan RPC bermasalah.
echo   2. Cek log error terbaru menggunakan cek-startup-dan-event-error.bat.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Audit Printer, Driver & Status Port',
                'slug' => 'daftar-printer-terpasang',
                'category' => 'printer',
                'description' => 'Menampilkan daftar printer, driver, dan port/IP, lalu mendeteksi printer yang berstatus Error atau Offline.',
                'filename' => 'daftar-printer-terpasang.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Membantu mengidentifikasi IP printer jaringan dan mendeteksi printer yang offline/error.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Audit Printer dan Status Port
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AUDIT PRINTER & PORT
echo ==========================================================
echo.

powershell -NoProfile -Command "Get-Printer -ErrorAction SilentlyContinue | Select-Object Name, DriverName, PortName, PrinterStatus | Format-Table -AutoSize"

set PRN_TOTAL=-1
set PRN_ERR=0

for /f "usebackq tokens=1,2 delims=|" %%A in (`powershell -NoProfile -Command "$p = @(Get-Printer -ErrorAction SilentlyContinue); $tot = $p.Count; $err = @($p | Where-Object { $_.PrinterStatus -ne 'Normal' -and $_.PrinterStatus -ne 'Idle' }).Count; Write-Output ($tot.ToString() + '|' + $err.ToString())"`) do (
    set PRN_TOTAL=%%A
    set PRN_ERR=%%B
)

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!PRN_TOTAL!"=="-1" goto :INCONCLUSIVE
if "!PRN_TOTAL!"=="0" goto :NO_PRINTER
if !PRN_ERR! gtr 0 goto :HAS_ERR
goto :ALL_OK

:NO_PRINTER
echo [HASIL] TIDAK ADA PRINTER TERPASANG pada perangkat ini.
echo [LANGKAH SELANJUTNYA]
echo   1. Tambahkan printer lewat Settings ^> Bluetooth & devices ^> Printers & scanners.
echo   2. Pastikan layanan Print Spooler aktif (restart-print-spooler.bat).
goto :END

:HAS_ERR
echo [HASIL] TERDETEKSI PRINTER BERMASALAH (!PRN_ERR! dari !PRN_TOTAL! printer tidak berstatus Normal).
echo [LANGKAH SELANJUTNYA]
echo   1. Jika printer memakai port IP/jaringan, uji koneksinya di port 9100 dengan uji-server-dan-port-tcp.bat.
echo   2. Jika antrean macet, jalankan restart-print-spooler.bat.
echo   3. Pastikan opsi "Use Printer Offline" tidak tercentang di Printer Queue.
goto :END

:ALL_OK
echo [HASIL] NORMAL - Seluruh !PRN_TOTAL! printer berstatus Normal.
echo [LANGKAH SELANJUTNYA]
echo   1. Jika tetap tidak mencetak, pastikan pengguna memilih printer tujuan yang benar (Default Printer).
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Daftar printer gagal dibaca (kemungkinan layanan Print Spooler sedang mati).
echo [LANGKAH SELANJUTNYA]
echo   1. Jalankan restart-print-spooler.bat lalu ulangi pemeriksaan ini.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],

            // =================================================================
            // 5. PEMELIHARAAN (4 script, fokus berbeda & punya IF)
            // =================================================================
            [
                'title' => 'Pemulihan Taskbar & Windows Explorer',
                'slug' => 'restart-windows-explorer',
                'category' => 'maintenance',
                'description' => 'Me-restart proses explorer.exe saat Taskbar atau Start Menu macet, lalu memverifikasi apakah Explorer kembali aktif.',
                'filename' => 'restart-windows-explorer.bat',
                'requires_admin' => false,
                'notes' => 'Aman dijalankan tanpa restart PC. Otomatis memverifikasi apakah proses explorer.exe berhasil menyala kembali.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Pemulihan Windows Explorer
echo ==========================================================
echo   IT SUPPORT TOOLKIT - PEMULIHAN WINDOWS EXPLORER
echo ==========================================================
echo.

echo [1/3] Menghentikan proses explorer.exe...
taskkill /f /im explorer.exe >nul 2>&1
timeout /t 2 /nobreak >nul

echo [2/3] Menjalankan ulang Windows Explorer...
start explorer.exe
timeout /t 2 /nobreak >nul

echo [3/3] Memverifikasi proses explorer.exe...
set EXP_OK=0
tasklist /FI "IMAGENAME eq explorer.exe" 2>nul | findstr /I "explorer.exe" >nul 2>&1 && set EXP_OK=1
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!EXP_OK!"=="1" goto :EXP_RUNNING
goto :EXP_FAIL

:EXP_RUNNING
echo [HASIL] BERHASIL - Proses explorer.exe kembali berjalan normal.
echo [LANGKAH SELANJUTNYA]
echo   1. Uji klik Start Menu, Taskbar, dan File Explorer.
echo   2. Jika masalah macet sering berulang, jalankan cek-kesehatan-windows-sfc.bat.
goto :END

:EXP_FAIL
echo [HASIL] GAGAL / INCONCLUSIVE - Proses explorer.exe belum terdeteksi berjalan.
echo [LANGKAH SELANJUTNYA]
echo   1. Tekan Ctrl+Shift+Esc ^> Run new task ^> ketik "explorer.exe" lalu Enter.
echo   2. Jika tetap tidak muncul, lakukan Restart komputer dan cek Event Viewer.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Bundel Laporan Diagnostik ke Desktop',
                'slug' => 'ekspor-laporan-diagnostik-desktop',
                'category' => 'maintenance',
                'description' => 'Mengumpulkan ringkasan identitas perangkat, disk, dan jaringan ke 1 file .txt di Desktop lalu memverifikasi file siap dikirim ke Helpdesk.',
                'filename' => 'ekspor-laporan-diagnostik.bat',
                'requires_admin' => false,
                'notes' => 'Sangat praktis untuk pengguna remote: cukup klik 2x lalu kirim file Laporan-IT di Desktop ke tim IT Support.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Bundel Laporan Diagnostik ke Desktop
echo ==========================================================
echo   IT SUPPORT TOOLKIT - EKSPOR LAPORAN DIAGNOSTIK
echo ==========================================================
echo.

set OUTFILE=%USERPROFILE%\Desktop\Laporan-IT-%COMPUTERNAME%.txt
set NET_OK=0
set FILE_OK=0

echo Mengumpulkan data ke: %OUTFILE%
echo.

ping -n 2 -w 1500 8.8.8.8 >nul 2>&1 && set NET_OK=1

(
    echo ==========================================================
    echo   LAPORAN DIAGNOSTIK PERANGKAT - IT SUPPORT TOOLKIT
    echo ==========================================================
    echo Tanggal   : %DATE% %TIME%
    echo Komputer  : %COMPUTERNAME%
    echo Pengguna  : %USERNAME%
    echo Internet  : Ping 8.8.8.8 = !NET_OK! (1=Online, 0=Offline)
    echo.
    echo --- SERIAL NUMBER BIOS ---
    powershell -NoProfile -Command "(Get-CimInstance Win32_BIOS).SerialNumber"
    echo.
    echo --- SPESIFIKASI SISTEM ---
    systeminfo | findstr /B /C:"OS Name" /C:"OS Version" /C:"System Manufacturer" /C:"System Model" /C:"Total Physical Memory" /C:"System Boot Time"
    echo.
    echo --- RUANG DISK ---
    powershell -NoProfile -Command "Get-PSDrive -PSProvider FileSystem | Select-Object Name, @{n='Terpakai(GB)';e={[math]::Round($_.Used/1GB,2)}}, @{n='Tersedia(GB)';e={[math]::Round($_.Free/1GB,2)}} | Format-Table -AutoSize"
    echo.
    echo --- KONFIGURASI JARINGAN ---
    ipconfig /all
) > "%OUTFILE%" 2>&1

if exist "%OUTFILE%" (
    for %%F in ("%OUTFILE%") do (
        if %%~zF gtr 100 set FILE_OK=1
    )
)

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!FILE_OK!"=="1" if "!NET_OK!"=="1" goto :OK_ONLINE
if "!FILE_OK!"=="1" if "!NET_OK!"=="0" goto :OK_OFFLINE
goto :FILE_FAIL

:OK_ONLINE
echo [HASIL] BERHASIL - File laporan siap dikirim dan perangkat terdeteksi ONLINE.
echo   Lokasi file: %OUTFILE%
echo [LANGKAH SELANJUTNYA]
echo   1. Kirimkan file tersebut ke tim IT Support melalui email atau chat internal.
goto :END

:OK_OFFLINE
echo [HASIL] BERHASIL (Perangkat OFFLINE) - File laporan berhasil dibuat, tetapi koneksi internet tidak terdeteksi.
echo   Lokasi file: %OUTFILE%
echo [LANGKAH SELANJUTNYA]
echo   1. Salin file laporan ke flashdisk atau foto isi ringkasannya untuk tim IT Support.
echo   2. Jalankan diagnostik-jaringan-dasar.bat untuk mengetahui titik putus jaringan.
goto :END

:FILE_FAIL
echo [HASIL] GAGAL / INCONCLUSIVE - File laporan gagal ditulis atau berukuran kosong di Desktop.
echo [LANGKAH SELANJUTNYA]
echo   1. Periksa apakah folder Desktop diblokir oleh Controlled Folder Access / OneDrive sync.
echo   2. Coba jalankan pemeriksaan satuan seperti info-spesifikasi-sistem.bat.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Cek & Sinkronisasi Waktu Windows (NTP)',
                'slug' => 'cek-sinkronisasi-waktu',
                'category' => 'maintenance',
                'description' => 'Memeriksa layanan Windows Time (w32time) dan sumber jam sistem untuk mengatasi error sertifikat HTTPS/SSL atau gagal login domain.',
                'filename' => 'cek-sinkronisasi-waktu.bat',
                'requires_admin' => true,
                'notes' => 'Jam Windows yang meleset menyebabkan error SSL di browser, gagal autentikasi Active Directory, dan error OTP/email.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Cek dan Sinkronisasi Waktu Windows
echo ==========================================================
echo   IT SUPPORT TOOLKIT - SINKRONISASI WAKTU WINDOWS (NTP)
echo ==========================================================
echo.

echo   Waktu Lokal Sekarang : %DATE% %TIME%
echo.

set SVC_RUN=0
set IS_ADMIN=0
set RESYNC_OK=0
set SRC_CMOS=0

sc query w32time | findstr /I "RUNNING" >nul 2>&1 && set SVC_RUN=1
net session >nul 2>&1 && set IS_ADMIN=1

if "!SVC_RUN!"=="0" if "!IS_ADMIN!"=="1" (
    echo Layanan Windows Time mati. Mencoba menyalakan w32time...
    net start w32time >nul 2>&1
    sc query w32time | findstr /I "RUNNING" >nul 2>&1 && set SVC_RUN=1
)

if "!SVC_RUN!"=="1" (
    echo Status Sumber Waktu (w32tm /query /status):
    echo ----------------------------------------------------------
    w32tm /query /status
    w32tm /query /source 2>&1 | findstr /I "CMOS Free-running" >nul 2>&1 && set SRC_CMOS=1
    echo.

    if "!IS_ADMIN!"=="1" (
        echo Mencoba sinkronisasi ulang waktu (w32tm /resync)...
        w32tm /resync >nul 2>&1 && set RESYNC_OK=1
    )
)
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

if "!SVC_RUN!"=="0" goto :SVC_OFF
if "!IS_ADMIN!"=="1" if "!RESYNC_OK!"=="1" goto :SYNC_OK
if "!IS_ADMIN!"=="0" if "!SRC_CMOS!"=="0" goto :READONLY_OK
if "!SRC_CMOS!"=="1" goto :CMOS_ONLY
goto :INCONCLUSIVE

:SVC_OFF
echo [HASIL] LAYANAN WINDOWS TIME MATI (w32time tidak aktif).
echo [LANGKAH SELANJUTNYA]
echo   1. Jalankan ulang script ini dengan klik kanan ^> Run as administrator agar w32time dinyalakan otomatis.
echo   2. Pastikan Startup Type layanan "Windows Time" di services.msc tidak Disabled.
goto :END

:SYNC_OK
echo [HASIL] BERHASIL - Layanan w32time aktif dan sinkronisasi waktu berhasil dijalankan.
echo [LANGKAH SELANJUTNYA]
echo   1. Cocokkan jam Windows di pojok kanan bawah lalu uji kembali browser HTTPS / login domain.
goto :END

:READONLY_OK
echo [HASIL] TERDETEKSI SUMBER NTP AKTIF (mode baca saja, tanpa Administrator).
echo [LANGKAH SELANJUTNYA]
echo   1. Jika jam masih meleset, jalankan ulang file ini dengan "Run as administrator" untuk memaksa resync.
goto :END

:CMOS_ONLY
echo [HASIL] BELUM TERSINKRON KE SERVER NTP (masih memakai Local CMOS Clock).
echo [LANGKAH SELANJUTNYA]
echo   1. Pastikan koneksi internet/jaringan ke server NTP (port UDP 123) tidak diblokir firewall.
echo   2. Buka Settings ^> Time ^& language ^> Date ^& time lalu klik "Sync now" dan cek Zona Waktu (WIB/WITA/WIT).
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Layanan aktif tetapi w32tm /resync gagal menyinkronkan waktu.
echo [LANGKAH SELANJUTNYA]
echo   1. Jalankan diagnostik-jaringan-dasar.bat untuk memastikan koneksi jaringan stabil.
echo   2. Cek pengaturan server NTP di Settings ^> Date ^& time atau hubungi admin Domain Controller.
goto :END

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Audit Lisensi Windows, Firewall & Defender',
                'slug' => 'cek-keamanan-dan-lisensi',
                'category' => 'maintenance',
                'description' => 'Memeriksa status aktivasi lisensi Windows, status Windows Firewall, dan Real-Time Protection Defender dalam satu pemeriksaan.',
                'filename' => 'cek-keamanan-dan-lisensi.bat',
                'requires_admin' => false,
                'notes' => 'Read-only. Sangat berguna saat persiapan laptop karyawan baru (onboarding) atau audit kepatuhan keamanan dasar.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Audit Lisensi Windows, Firewall dan Defender
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AUDIT LISENSI & KEAMANAN DASAR
echo ==========================================================
echo.

set LIC_OK=-1
set FW_OFF=-1
set DEF_OK=-1

for /f "usebackq tokens=1-3 delims=|" %%A in (`powershell -NoProfile -Command "$lic = @(Get-CimInstance SoftwareLicensingProduct -Filter 'PartialProductKey IS NOT NULL' -ErrorAction SilentlyContinue | Where-Object { $_.Name -like 'Windows*' -and $_.LicenseStatus -eq 1 }).Count; $licFlag = if ($lic -gt 0) { 1 } else { 0 }; $fw = @(Get-NetFirewallProfile -ErrorAction SilentlyContinue | Where-Object { -not $_.Enabled }).Count; $defObj = Get-MpComputerStatus -ErrorAction SilentlyContinue; $defFlag = if ($null -eq $defObj) { -1 } elseif ($defObj.RealTimeProtectionEnabled) { 1 } else { 0 }; Write-Output ($licFlag.ToString() + '|' + $fw.ToString() + '|' + $defFlag.ToString())"`) do (
    set LIC_OK=%%A
    set FW_OFF=%%B
    set DEF_OK=%%C
)

echo   [1/3] Aktivasi Windows              : !LIC_OK! (1=Teraktivasi, 0=Belum)
echo   [2/3] Profil Firewall Mati          : !FW_OFF! (0=Semua profil aktif)
echo   [3/3] Defender Real-Time Protection : !DEF_OK! (1=Aktif, 0=Mati, -1=AV pihak ketiga/tidak terbaca)
echo.

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================

set ISSUE=0

if "!LIC_OK!"=="0" (
    set ISSUE=1
    echo [PERHATIAN] Lisensi Windows terdeteksi BELUM teraktivasi.
    echo   - Cek Settings ^> System ^> Activation atau hubungi admin lisensi / KMS kantor.
)

if !FW_OFF! gtr 0 (
    set ISSUE=1
    echo [PERHATIAN] Terdapat !FW_OFF! profil Windows Firewall dalam kondisi MATI.
    echo   - Periksa Windows Security ^> Firewall ^& network protection (kecuali dikelola firewall pihak ketiga).
)

if "!DEF_OK!"=="0" (
    set ISSUE=1
    echo [PERHATIAN] Windows Defender Real-Time Protection dalam kondisi MATI.
    echo   - Aktifkan kembali di Windows Security ^> Virus ^& threat protection atau pastikan antivirus kantor aktif.
)

if "!LIC_OK!"=="-1" (
    echo [HASIL] INCONCLUSIVE - Status lisensi dan keamanan gagal dibaca dari WMI/PowerShell.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Cek manual lewat Settings ^> Activation dan aplikasi Windows Security.
    goto :END
)

if "!DEF_OK!"=="-1" if "!ISSUE!"=="0" (
    echo [HASIL] INCONCLUSIVE (SEBAGIAN) - Lisensi aktif dan Firewall aktif, tetapi status Defender tidak terbaca (kemungkinan memakai antivirus pihak ketiga).
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan antivirus perusahaan (ESET/CrowdStrike/Sophos/dll.) berjalan normal dan ter-update.
    goto :END
)

if "!ISSUE!"=="0" (
    echo [HASIL] AMAN & TERAKTIVASI - Lisensi Windows, Firewall, dan Defender Real-Time Protection semuanya aktif.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Perangkat siap digunakan sesuai standar keamanan dasar.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Audit Identitas Perangkat, Wi-Fi SSID, Hardware & Antivirus (ITAM)',
                'slug' => 'audit-identitas-perangkat-itam',
                'filename' => 'audit-identitas-perangkat-itam.bat',
                'category' => 'system',
                'description' => 'Mengambil Hostname, Serial, OS, CPU, RAM (GB & Tipe), Battery Health, MAC, IP, Gateway, Wi-Fi SSID, dan status Antivirus untuk dicatat ke ITAM.',
                'requires_admin' => false,
                'notes' => 'Jalankan langsung di PC/laptop pengguna. Hasilnya siap disalin ke data aset ITAM dan menyimpulkan kelengkapan antivirus/baterai.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Audit Identitas Perangkat & Antivirus (ITAM)

echo ==========================================================
echo   AUDIT IDENTITAS PERANGKAT, JARINGAN & ANTIVIRUS (ITAM)
echo ==========================================================
echo.

set AV_COUNT=0
set BAT_HEALTH=-1
set WIFI_SSID=-

powershell -NoProfile -Command ^
  "$cs = Get-CimInstance Win32_ComputerSystem; " ^
  "$bios = Get-CimInstance Win32_BIOS; " ^
  "$os = Get-CimInstance Win32_OperatingSystem; " ^
  "$cpu = Get-CimInstance Win32_Processor | Select-Object -First 1; " ^
  "$rams = Get-CimInstance Win32_PhysicalMemory; " ^
  "$ramGB = [math]::Round(($cs.TotalPhysicalMemory / 1GB), 1); " ^
  "$ramTypeMap = @{20='DDR';21='DDR2';24='DDR3';26='DDR4';34='DDR5'}; " ^
  "$ramCode = ($rams | Select-Object -First 1).SMBIOSMemoryType; " ^
  "$ramType = if ($ramTypeMap.ContainsKey([int]$ramCode)) { $ramTypeMap[[int]$ramCode] } else { 'Lainnya/Onboard' }; " ^
  "$net = Get-NetIPConfiguration | Where-Object { $_.IPv4DefaultGateway -ne $null } | Select-Object -First 1; " ^
  "$ip = if ($net) { ($net.IPv4Address | Select-Object -First 1).IPAddress } else { '-' }; " ^
  "$gw = if ($net) { $net.IPv4DefaultGateway.NextHop } else { '-' }; " ^
  "$mac = if ($net) { $net.NetAdapter.MacAddress } else { '-' }; " ^
  "Write-Output ('Hostname      : ' + $env:COMPUTERNAME); " ^
  "Write-Output ('User Aktif    : ' + $env:USERNAME); " ^
  "Write-Output ('Model         : ' + $cs.Manufacturer + ' ' + $cs.Model); " ^
  "Write-Output ('Serial Number : ' + $bios.SerialNumber); " ^
  "Write-Output ('OS            : ' + $os.Caption + ' (' + $os.OSArchitecture + ')'); " ^
  "Write-Output ('CPU           : ' + $cpu.Name.Trim()); " ^
  "Write-Output ('RAM           : ' + $ramGB + ' GB (' + $ramType + ')'); " ^
  "Write-Output ('IP Address    : ' + $ip); " ^
  "Write-Output ('Gateway       : ' + $gw); " ^
  "Write-Output ('MAC Address   : ' + $mac)"

for /f "tokens=2 delims=:" %%A in ('netsh wlan show interfaces 2^>nul ^| findstr /R /C:"^ *SSID "') do (
    set "WIFI_SSID=%%A"
    set "WIFI_SSID=!WIFI_SSID:~1!"
)
echo Wi-Fi SSID    : !WIFI_SSID!

for /f "usebackq delims=" %%A in (`powershell -NoProfile -Command "$d = (Get-CimInstance -Namespace root\wmi -ClassName BatteryStaticData -ErrorAction SilentlyContinue | Select-Object -First 1).DesignedCapacity; $f = (Get-CimInstance -Namespace root\wmi -ClassName BatteryFullChargedCapacity -ErrorAction SilentlyContinue | Select-Object -First 1).FullChargedCapacity; if ($d -gt 0 -and $f -gt 0) { [math]::Round(($f / $d) * 100) } else { -1 }"`) do set BAT_HEALTH=%%A
if "!BAT_HEALTH!"=="-1" (
    echo Battery Health: Tidak ada baterai / PC Desktop
) else (
    echo Battery Health: !BAT_HEALTH!%%
)

echo.
echo Antivirus Terdaftar:
for /f "usebackq delims=" %%A in (`powershell -NoProfile -Command "$avs = Get-CimInstance -Namespace root/SecurityCenter2 -ClassName AntiVirusProduct -ErrorAction SilentlyContinue; if ($avs) { $avs | ForEach-Object { $_.displayName } } else { 'NONE' }"`) do (
    if /i "%%A"=="NONE" (
        set AV_COUNT=0
    ) else (
        set /a AV_COUNT+=1
        echo   - %%A
    )
)

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if !AV_COUNT! equ 0 if not "!BAT_HEALTH!"=="-1" if !BAT_HEALTH! lss 60 (
    echo [HASIL] PERLU TINDAKAN - Antivirus belum terdeteksi DAN Battery Health rendah ^(!BAT_HEALTH!%%^).
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pasang antivirus standar perusahaan dan perbarui statusnya di ITAM.
    echo   2. Catat kondisi baterai di ITAM / ajukan penggantian baterai bila dibutuhkan.
    goto :END
)
if !AV_COUNT! equ 0 (
    echo [HASIL] PERLU TINDAKAN - Tidak ada Antivirus terdaftar di Windows Security Center.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pasang antivirus standar perusahaan atau aktifkan Windows Defender.
    echo   2. Tandai status Antivirus = Belum Terpasang di ITAM hingga selesai ditangani.
    goto :END
)
if not "!BAT_HEALTH!"=="-1" if !BAT_HEALTH! lss 60 (
    echo [HASIL] PERLU PERHATIAN - Antivirus terpasang, namun Battery Health turun ^(!BAT_HEALTH!%%^).
    echo [LANGKAH SELANJUTNYA]
    echo   1. Salin spesifikasi di atas ke aset ITAM dan jadwalkan pengecekan baterai.
    goto :END
)
if !AV_COUNT! geq 1 (
    echo [HASIL] LENGKAP - Identitas perangkat, jaringan, dan Antivirus terbaca normal.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Salin data di atas ke form aset ITAM (Snipe-IT).
    goto :END
)
echo [HASIL] INCONCLUSIVE - Sebagian atribut tidak terbaca otomatis oleh sistem.
echo [LANGKAH SELANJUTNYA]
echo   1. Periksa manual lewat msinfo32 dan Windows Security.

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Cek Status Online Massal Perangkat (Ping Sweep)',
                'slug' => 'cek-online-massal-perangkat',
                'filename' => 'cek-online-massal-perangkat.bat',
                'category' => 'network',
                'description' => 'Memeriksa daftar IP atau Hostname dari file daftar-ip.txt (atau input manual) secara berurutan untuk melihat mana yang ONLINE atau OFFLINE.',
                'requires_admin' => false,
                'notes' => 'Buat file daftar-ip.txt di folder yang sama (1 IP/Hostname per baris), lalu jalankan script ini untuk mengecek perangkat yang menyala vs mati.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Cek Status Online Massal Perangkat

echo ==========================================================
echo   CEK STATUS ONLINE MASSAL PERANGKAT (PING SWEEP)
echo ==========================================================
echo.

set LIST_FILE=%~dp0daftar-ip.txt
set TOTAL=0
set ONLINE=0
set OFFLINE=0

if not exist "%LIST_FILE%" (
    echo File daftar-ip.txt tidak ditemukan di folder script.
    echo Masukkan 1 atau beberapa IP/Hostname dipisah spasi ^(contoh: 192.168.1.1 192.168.1.10^):
    set /p MANUAL_LIST="Target: "
    if "!MANUAL_LIST!"=="" goto :INCONCLUSIVE
    for %%H in (!MANUAL_LIST!) do (
        set /a TOTAL+=1
        ping -n 1 -w 600 %%H >nul 2>&1
        if !errorlevel! equ 0 (
            set /a ONLINE+=1
            echo [ONLINE ] %%H
        ) else (
            set /a OFFLINE+=1
            echo [OFFLINE] %%H
        )
    )
    goto :SUMMARY
)

echo Membaca target dari: %LIST_FILE%
echo.
for /f "usebackq tokens=* delims=" %%H in ("%LIST_FILE%") do (
    set "TARGET=%%H"
    if not "!TARGET!"=="" if not "!TARGET:~0,1!"=="#" (
        set /a TOTAL+=1
        ping -n 1 -w 600 !TARGET! >nul 2>&1
        if !errorlevel! equ 0 (
            set /a ONLINE+=1
            echo [ONLINE ] !TARGET!
        ) else (
            set /a OFFLINE+=1
            echo [OFFLINE] !TARGET!
        )
    )
)

:SUMMARY
echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if !TOTAL! equ 0 goto :INCONCLUSIVE
echo Total diperiksa: !TOTAL! ^| ONLINE: !ONLINE! ^| OFFLINE: !OFFLINE!
echo.
if !OFFLINE! equ 0 (
    echo [HASIL] SEMUA ONLINE - Seluruh target merespons ping.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Perangkat siap diakses / diremote.
    goto :END
)
if !ONLINE! equ 0 (
    echo [HASIL] SEMUA OFFLINE - Tidak ada target yang merespons ping.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan PC Anda terhubung ke jaringan/VLAN kantor yang sama.
    echo   2. Periksa apakah ICMP/Ping diblokir oleh Windows Firewall target.
    goto :END
)
echo [HASIL] SEBAGIAN OFFLINE - !ONLINE! perangkat online dan !OFFLINE! perangkat tidak merespons.
echo [LANGKAH SELANJUTNYA]
echo   1. Perangkat [OFFLINE] kemungkinan mati/sleep, pindah Wi-Fi, atau memblokir ICMP Firewall.
echo   2. Cek tabel DHCP/ARP atau Wi-Fi Controller untuk memastikan status pastinya.
goto :END

:INCONCLUSIVE
echo [HASIL] INCONCLUSIVE - Tidak ada target IP/Hostname yang dimasukkan.
echo [LANGKAH SELANJUTNYA]
echo   1. Buat file daftar-ip.txt berisi 1 IP/Hostname per baris lalu jalankan ulang.

:END
echo.
endlocal
pause
BAT,
            ],

            // =================================================================
            // 6. TAMBAHAN: PRINTER SHARING, NAS & ANYDESK
            // =================================================================
            [
                'title' => 'Fix Printer Sharing Error (0x0000011b / 0x00000709 / 0x00000bcb)',
                'slug' => 'fix-printer-sharing-error',
                'category' => 'printer',
                'description' => 'Mengatasi gagal konek printer sharing akibat patch keamanan Windows (0x0000011b, 0x00000709, 0x00000bcb) melalui konfigurasi RPC Registry dan restart Spooler.',
                'filename' => 'fix-printer-sharing-error.bat',
                'requires_admin' => true,
                'notes' => 'Jalankan sebagai Administrator di PC server printer maupun PC klien yang gagal konek printer sharing.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Fix Printer Sharing Error (0x0000011b / 0x00000709 / 0x00000bcb)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - FIX PRINTER SHARING ERROR
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    echo Klik kanan file .bat lalu pilih "Run as administrator".
    goto :END
)

echo [1/4] Mengatur RpcAuthnLevelPrivacyEnabled = 0 (Fix 0x0000011b)...
reg add "HKLM\System\CurrentControlSet\Control\Print" /v RpcAuthnLevelPrivacyEnabled /t REG_DWORD /d 0 /f >nul 2>&1
set ERR1=%errorlevel%

echo [2/4] Mengatur kebijakan RPC over Named Pipes / TCP (Fix 0x00000709 / 0x00000bcb)...
reg add "HKLM\SOFTWARE\Policies\Microsoft\Windows NT\Printers\RPC" /v RpcUseNamedPipeProtocol /t REG_DWORD /d 1 /f >nul 2>&1
reg add "HKLM\SOFTWARE\Policies\Microsoft\Windows NT\Printers\RPC" /v RpcAuthentication /t REG_DWORD /d 0 /f >nul 2>&1
reg add "HKLM\SOFTWARE\Policies\Microsoft\Windows NT\Printers\PointAndPrint" /v RestrictDriverInstallationToAdministrators /t REG_DWORD /d 0 /f >nul 2>&1
set ERR2=%errorlevel%

echo [3/4] Me-restart layanan Print Spooler...
net stop spooler >nul 2>&1
net start spooler >nul 2>&1
set ERR3=%errorlevel%

echo [4/4] Memverifikasi nilai Registry...
reg query "HKLM\System\CurrentControlSet\Control\Print" /v RpcAuthnLevelPrivacyEnabled | findstr "0x0" >nul 2>&1
set VERIFY_OK=%errorlevel%

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %ERR1% equ 0 if %VERIFY_OK% equ 0 if %ERR3% equ 0 (
    echo [HASIL] BERHASIL - Pengaturan RPC Printer Sharing telah diterapkan.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Coba sambungkan ulang printer sharing melalui Run: \\IP-PC-Printer
    echo   2. Jika masih gagal, jalankan script ini juga di PC yang menjadi host/server printer.
) else (
    echo [HASIL] INCONCLUSIVE - Sebagian konfigurasi gagal atau tidak dapat diverifikasi.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan Anda menjalankan script sebagai Administrator penuh.
    echo   2. Restart PC lalu uji kembali koneksi printer sharing.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Backup & Export Semua Printer & Driver (PrintBRM)',
                'slug' => 'backup-printer-dan-driver',
                'category' => 'printer',
                'description' => 'Mem-backup seluruh konfigurasi printer terinstal, port TCP/IP printer, dan drivernya ke satu file arsip .printerExport sebelum install ulang.',
                'filename' => 'backup-printer-dan-driver.bat',
                'requires_admin' => true,
                'notes' => 'Menyimpan file arsip ke C:\Printer_Backup dengan stempel tanggal dan jam.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Backup Semua Printer dan Driver (PrintBRM)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - BACKUP PRINTER & DRIVER (PRINTBRM)
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

set "PRINTBRM=%windir%\System32\spool\tools\PrintBrm.exe"
if not exist "%PRINTBRM%" (
    echo [ERROR] Utilitas PrintBrm.exe tidak ditemukan pada sistem ini.
    goto :END
)

for /f "usebackq delims=" %%T in (`powershell -NoProfile -Command "Get-Date -Format 'yyyyMMdd-HHmm'"`) do set "STAMP=%%T"
set "OUT_DIR=C:\Printer_Backup"
if not exist "%OUT_DIR%" mkdir "%OUT_DIR%"
set "OUT_FILE=%OUT_DIR%\Backup-Printer-%COMPUTERNAME%-%STAMP%.printerExport"

echo [1/2] Mengekspor seluruh printer, port, dan driver...
echo       Tujuan: %OUT_FILE%
"%PRINTBRM%" -B -F "%OUT_FILE%" -O FORCE
set RC=%errorlevel%

echo.
echo [2/2] Memeriksa file hasil backup...
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %RC% equ 0 if exist "%OUT_FILE%" (
    echo [HASIL] BERHASIL - Backup printer & driver selesai dibuat.
    echo   File: %OUT_FILE%
    echo [LANGKAH SELANJUTNYA]
    echo   1. Salin file .printerExport ke flashdisk / server sebelum install ulang PC.
    echo   2. Untuk restore setelah install ulang: PrintBrm.exe -R -F "namafile.printerExport"
) else (
    echo [HASIL] GAGAL / INCONCLUSIVE - Proses PrintBRM mengembalikan kode %RC%.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan layanan Print Spooler sedang berjalan.
    echo   2. Catat daftar printer secara manual dengan script daftar-printer-terpasang.bat.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Enable SMB1 & Insecure Guest Auth (NAS / Folder Sharing)',
                'slug' => 'aktifkan-smb1-guest-auth',
                'category' => 'network',
                'description' => 'Mengaktifkan AllowInsecureGuestAuth di Registry dan fitur SMB1 Client agar Windows 10/11 dapat mengakses folder sharing lama atau NAS kantor tanpa blokir.',
                'filename' => 'aktifkan-smb1-guest-auth.bat',
                'requires_admin' => true,
                'notes' => 'Berguna saat muncul error "You can\'t access this shared folder because your organization\'s security policies block unauthenticated guest access".',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Enable SMB1 dan Insecure Guest Auth
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AKTIFKAN SMB1 & GUEST AUTH
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/3] Mengaktifkan AllowInsecureGuestAuth di LanmanWorkstation...
reg add "HKLM\SYSTEM\CurrentControlSet\Services\LanmanWorkstation\Parameters" /v AllowInsecureGuestAuth /t REG_DWORD /d 1 /f >nul 2>&1
set ERR1=%errorlevel%

echo [2/3] Mengaktifkan fitur SMB1 Client (jika tersedia di Windows)...
dism /online /Enable-Feature /FeatureName:SMB1Protocol-Client /All /NoRestart >nul 2>&1
set ERR2=%errorlevel%

echo [3/3] Me-restart layanan Workstation (LanmanWorkstation)...
net stop workstation /y >nul 2>&1
net start workstation >nul 2>&1

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %ERR1% equ 0 (
    echo [HASIL] BERHASIL - Guest Auth SMB telah diaktifkan (kode SMB1: %ERR2%).
    echo [LANGKAH SELANJUTNYA]
    echo   1. Coba akses kembali folder sharing / NAS melalui File Explorer (\\IP-NAS).
    echo   2. Jika fitur SMB1 baru diaktifkan, restart PC agar berlaku penuh.
) else (
    echo [HASIL] INCONCLUSIVE - Tidak dapat menulis Registry LanmanWorkstation.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan dijalankan sebagai Administrator.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Reset AnyDesk ID & Cache Configuration',
                'slug' => 'reset-anydesk-id-cache',
                'category' => 'network',
                'description' => 'Menghentikan service AnyDesk, mem-backup konfigurasi lama, menghapus file service.conf/cache sesi agar mendapat ID baru yang bersih (solusi PC hasil cloning).',
                'filename' => 'reset-anydesk-id-cache.bat',
                'requires_admin' => true,
                'notes' => 'Perhatian: AnyDesk ID PC ini akan berubah setelah direset. Catat ID baru ke ITAM.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Reset AnyDesk ID dan Cache
echo ==========================================================
echo   IT SUPPORT TOOLKIT - RESET ANYDESK ID & CACHE
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/4] Menghentikan proses dan layanan AnyDesk...
net stop AnyDesk >nul 2>&1
taskkill /F /IM AnyDesk.exe >nul 2>&1
timeout /t 2 /nobreak >nul

set "AD_SYS=%ProgramData%\AnyDesk"
set "AD_USR=%AppData%\AnyDesk"
set "FOUND=0"

echo [2/4] Mem-backup dan membersihkan konfigurasi AnyDesk...
if exist "%AD_SYS%\service.conf" (
    set FOUND=1
    copy /Y "%AD_SYS%\service.conf" "%AD_SYS%\service.conf.bak" >nul 2>&1
    del /F /Q "%AD_SYS%\service.conf" >nul 2>&1
)
if exist "%AD_USR%\service.conf" (
    set FOUND=1
    copy /Y "%AD_USR%\service.conf" "%AD_USR%\service.conf.bak" >nul 2>&1
    del /F /Q "%AD_USR%\service.conf" >nul 2>&1
)
if exist "%AD_USR%\user.conf" del /F /Q "%AD_USR%\user.conf" >nul 2>&1

echo [3/4] Menyalakan kembali layanan AnyDesk...
net start AnyDesk >nul 2>&1

echo [4/4] Menjalankan ulang aplikasi AnyDesk...
if exist "%ProgramFiles(x86)%\AnyDesk\AnyDesk.exe" (
    start "" "%ProgramFiles(x86)%\AnyDesk\AnyDesk.exe"
) else if exist "%ProgramFiles%\AnyDesk\AnyDesk.exe" (
    start "" "%ProgramFiles%\AnyDesk\AnyDesk.exe"
)

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %FOUND% equ 1 (
    echo [HASIL] BERHASIL - Konfigurasi AnyDesk telah direset dan backup (.bak) dibuat.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Tunggu 5-10 detik hingga AnyDesk mendapat ID baru.
    echo   2. Catat AnyDesk ID terbaru ke data aset ITAM dan atur ulang Unattended Access jika perlu.
) else (
    echo [HASIL] INCONCLUSIVE - File service.conf AnyDesk tidak ditemukan di lokasi standar.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan AnyDesk terinstal (bukan sekadar versi portable tanpa install).
)

:END
echo.
endlocal
pause
BAT,
            ],

            // =================================================================
            // 7. TAMBAHAN: PERSIAPAN INSTALL ULANG, BACKUP & AUDIT CEPAT
            // =================================================================
            [
                'title' => 'Backup Installed Drivers ke Folder (DISM Driver Export)',
                'slug' => 'backup-driver-dism',
                'category' => 'system',
                'description' => 'Mengekspor seluruh driver pihak ketiga yang terinstal di PC (VGA, Wi-Fi, LAN, Printer, Audio) ke folder C:\Driver_Backup untuk persiapan install ulang.',
                'filename' => 'backup-driver-dism.bat',
                'requires_admin' => true,
                'notes' => 'Sesuai SOP sebelum install ulang Windows agar tidak kesulitan mencari driver setelah format.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Backup Installed Drivers (DISM)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - BACKUP DRIVER PERANGKAT (DISM)
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

set "OUT_DIR=C:\Driver_Backup\%COMPUTERNAME%"
if not exist "%OUT_DIR%" mkdir "%OUT_DIR%"

echo [1/2] Mengekspor driver pihak ketiga ke: %OUT_DIR%
echo       Proses ini membutuhkan waktu 1-3 menit...
dism /online /export-driver /destination:"%OUT_DIR%"
set RC=%errorlevel%

echo.
echo [2/2] Memeriksa hasil ekspor...
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %RC% equ 0 (
    echo [HASIL] BERHASIL - Semua driver berhasil diekspor ke %OUT_DIR%
    echo [LANGKAH SELANJUTNYA]
    echo   1. Salin folder C:\Driver_Backup ke flashdisk/drive D: sebelum install ulang.
    echo   2. Setelah install ulang, arahkan Device Manager ^> Update Driver ke folder tersebut.
) else (
    echo [HASIL] INCONCLUSIVE - DISM mengembalikan kode error %RC%.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan ruang kosong drive C: mencukupi (minimal 2 GB).
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Export Semua Profil & Password Wi-Fi ke Folder XML',
                'slug' => 'ekspor-profil-wifi-xml',
                'category' => 'network',
                'description' => 'Mengekspor seluruh profil jaringan Wi-Fi yang pernah tersimpan beserta password plaintext-nya ke file XML di folder C:\WiFi_Backup.',
                'filename' => 'ekspor-profil-wifi-xml.bat',
                'requires_admin' => true,
                'notes' => 'Memudahkan impor kembali profil Wi-Fi kantor (Delta/Alpha/Omega/BMP Live) setelah install ulang.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Export Profil dan Password Wi-Fi (XML)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - EXPORT PROFIL WI-FI (XML)
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

set "OUT_DIR=C:\WiFi_Backup\%COMPUTERNAME%"
if not exist "%OUT_DIR%" mkdir "%OUT_DIR%"

echo [1/2] Mengekspor seluruh profil Wi-Fi (key=clear)...
netsh wlan export profile key=clear folder="%OUT_DIR%"
set RC=%errorlevel%

echo.
echo [2/2] Ringkasan file XML yang tersimpan...
dir /b "%OUT_DIR%\*.xml" 2>nul

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %RC% equ 0 (
    echo [HASIL] BERHASIL - Profil Wi-Fi disimpan ke %OUT_DIR%
    echo [LANGKAH SELANJUTNYA]
    echo   1. Simpan folder backup ini di tempat aman (berisi password Wi-Fi plaintext).
    echo   2. Untuk impor kembali: netsh wlan add profile filename="file.xml"
) else (
    echo [HASIL] INCONCLUSIVE - Tidak ada profil Wi-Fi atau adapter Wi-Fi tidak aktif (kode %RC%).
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan perangkat memiliki adapter Wi-Fi yang aktif.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Quick User Profile & Browser Bookmark Backup',
                'slug' => 'backup-profil-user-dan-bookmark',
                'category' => 'maintenance',
                'description' => 'Otomatis mendeteksi user Windows aktif dan mem-backup Desktop, Documents, Downloads, Pictures, serta bookmark Chrome/Edge ke folder tujuan.',
                'filename' => 'backup-profil-user-dan-bookmark.bat',
                'requires_admin' => false,
                'notes' => 'Cocok dijalankan sebelum install ulang atau mutasi/serah terima perangkat (BAST).',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Quick User Profile & Bookmark Backup
echo ==========================================================
echo   IT SUPPORT TOOLKIT - BACKUP PROFIL USER & BOOKMARK
echo ==========================================================
echo.

set "DEFAULT_DEST=D:\Backup_User_%USERNAME%_%COMPUTERNAME%"
set /p DEST="Masukkan folder tujuan backup [Enter = %DEFAULT_DEST%]: "
if "%DEST%"=="" set "DEST=%DEFAULT_DEST%"

if not exist "%DEST%" mkdir "%DEST%" 2>nul
if not exist "%DEST%" (
    echo [ERROR] Tidak dapat membuat folder tujuan: %DEST%
    echo Pastikan drive tujuan tersedia (misal D:\ atau flashdisk E:\).
    goto :END
)

echo [1/5] Backup Desktop...
robocopy "%USERPROFILE%\Desktop" "%DEST%\Desktop" /E /R:1 /W:1 /NP /NFL /NDL >nul
echo [2/5] Backup Documents...
robocopy "%USERPROFILE%\Documents" "%DEST%\Documents" /E /R:1 /W:1 /NP /NFL /NDL >nul
echo [3/5] Backup Downloads...
robocopy "%USERPROFILE%\Downloads" "%DEST%\Downloads" /E /R:1 /W:1 /NP /NFL /NDL >nul
echo [4/5] Backup Pictures...
robocopy "%USERPROFILE%\Pictures" "%DEST%\Pictures" /E /R:1 /W:1 /NP /NFL /NDL >nul

echo [5/5] Backup Bookmark Chrome & Edge...
if not exist "%DEST%\Browser_Bookmarks" mkdir "%DEST%\Browser_Bookmarks"
if exist "%LOCALAPPDATA%\Google\Chrome\User Data\Default\Bookmarks" (
    copy /Y "%LOCALAPPDATA%\Google\Chrome\User Data\Default\Bookmarks" "%DEST%\Browser_Bookmarks\Chrome_Bookmarks.json" >nul
)
if exist "%LOCALAPPDATA%\Microsoft\Edge\User Data\Default\Bookmarks" (
    copy /Y "%LOCALAPPDATA%\Microsoft\Edge\User Data\Default\Bookmarks" "%DEST%\Browser_Bookmarks\Edge_Bookmarks.json" >nul
)

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
echo [HASIL] SELESAI - Data profil user "%USERNAME%" telah disalin ke:
echo   %DEST%
if not exist "%DEST%\Desktop" echo [CATATAN] INCONCLUSIVE pada sebagian folder jika akses dibatasi atau folder kosong.
echo [LANGKAH SELANJUTNYA]
echo   1. Verifikasi ukuran folder tujuan sudah sesuai sebelum memformat drive C:.
echo   2. Pastikan file di luar folder standar (misal C:\Data atau file PST Outlook) dicek terpisah.

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Export Installed Software List (Audit Aplikasi)',
                'slug' => 'ekspor-daftar-aplikasi-terinstal',
                'category' => 'system',
                'description' => 'Mengekspor daftar lengkap seluruh program yang terinstal beserta versi dan publisher-nya ke file TXT di Desktop untuk audit aplikasi/ITAM.',
                'filename' => 'ekspor-daftar-aplikasi-terinstal.bat',
                'requires_admin' => false,
                'notes' => 'Membaca langsung Registry Uninstall 64-bit dan 32-bit tanpa membebani WMI.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Export Installed Software List
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AUDIT DAFTAR APLIKASI TERINSTAL
echo ==========================================================
echo.

set "OUT_FILE=%USERPROFILE%\Desktop\Audit-Software-%COMPUTERNAME%.txt"

echo [1/2] Mengumpulkan daftar aplikasi terinstal dari Registry...
powershell -NoProfile -Command ^
  "$paths = @('HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall\*','HKLM:\SOFTWARE\WOW6432Node\Microsoft\Windows\CurrentVersion\Uninstall\*','HKCU:\SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall\*'); ^
   $apps = Get-ItemProperty $paths -ErrorAction SilentlyContinue | Where-Object { $_.DisplayName } | Select-Object DisplayName, DisplayVersion, Publisher, InstallDate | Sort-Object DisplayName -Unique; ^
   $apps | Format-Table -AutoSize | Out-String -Width 220 | Set-Content -Path '%OUT_FILE%' -Encoding UTF8; ^
   Write-Host ('Total aplikasi terdeteksi: ' + $apps.Count)"

echo.
echo [2/2] Memeriksa file hasil ekspor...
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if exist "%OUT_FILE%" (
    echo [HASIL] BERHASIL - Daftar aplikasi disimpan ke:
    echo   %OUT_FILE%
    echo [LANGKAH SELANJUTNYA]
    echo   1. Buka file TXT tersebut untuk mengecek versi Office, Antivirus, Browser, dan aplikasi kantor.
    echo   2. Gunakan hasilnya untuk melengkapi data Software di ITAM.
) else (
    echo [HASIL] INCONCLUSIVE - File output tidak terbentuk.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan PowerShell tidak diblokir dan Desktop dapat ditulis.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Cek & Salin Windows OEM Product Key dari BIOS ke Clipboard',
                'slug' => 'salin-oem-product-key-bios',
                'category' => 'system',
                'description' => 'Membaca kunci lisensi Windows asli yang tertanam di firmware BIOS/UEFI motherboard dan otomatis menyalinnya ke Clipboard.',
                'filename' => 'salin-oem-product-key-bios.bat',
                'requires_admin' => true,
                'notes' => 'Berguna untuk audit lisensi di ITAM atau aktivasi ulang setelah ganti SSD.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Cek & Salin Windows OEM Product Key (BIOS)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - CEK OEM PRODUCT KEY DARI BIOS
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

set "OEM_KEY="
for /f "usebackq delims=" %%K in (`powershell -NoProfile -Command "(Get-CimInstance -Query 'select * from SoftwareLicensingService').OA3xOriginalProductKey"`) do (
    set "OEM_KEY=%%K"
)

echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if not "%OEM_KEY%"=="" (
    echo %OEM_KEY%| clip
    echo [HASIL] DITEMUKAN - OEM Product Key: %OEM_KEY%
    echo         Key sudah otomatis disalin ke Clipboard ^(tinggal Ctrl+V^).
    echo [LANGKAH SELANJUTNYA]
    echo   1. Catat key ini pada field catatan lisensi di ITAM jika diperlukan.
) else (
    echo [HASIL] INCONCLUSIVE - Tidak ada OEM key yang tertanam di BIOS/UEFI.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Perangkat kemungkinan menggunakan lisensi Retail, Volume (MAK/KMS), atau Digital License.
    echo   2. Jalankan cek-keamanan-dan-lisensi.bat untuk melihat status aktivasi saat ini.
)

:END
echo.
endlocal
pause
BAT,
            ],

            // =================================================================
            // 8. TAMBAHAN: REMOTE DESKTOP (RDP) & KREDENSIAL
            // =================================================================
            [
                'title' => 'Enable Remote Desktop (RDP), NLA & Firewall Rule',
                'slug' => 'aktifkan-rdp-dan-firewall',
                'category' => 'network',
                'description' => 'Mengaktifkan Remote Desktop (fDenyTSConnections=0), menyalakan service TermService, membuka port TCP/UDP 3389 di Windows Firewall, dan mengaktifkan NLA.',
                'filename' => 'aktifkan-rdp-dan-firewall.bat',
                'requires_admin' => true,
                'notes' => 'Hanya berfungsi untuk menerima RDP pada Windows edisi Pro/Enterprise/Education (Windows Home tidak mendukung host RDP).',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Enable Remote Desktop (RDP), NLA & Firewall
echo ==========================================================
echo   IT SUPPORT TOOLKIT - AKTIFKAN REMOTE DESKTOP (RDP)
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/4] Mengaktifkan Remote Desktop di Registry...
reg add "HKLM\SYSTEM\CurrentControlSet\Control\Terminal Server" /v fDenyTSConnections /t REG_DWORD /d 0 /f >nul 2>&1
reg add "HKLM\SYSTEM\CurrentControlSet\Control\Terminal Server\WinStations\RDP-Tcp" /v UserAuthentication /t REG_DWORD /d 1 /f >nul 2>&1

echo [2/4] Menyalakan layanan Remote Desktop (TermService)...
sc config TermService start= auto >nul 2>&1
net start TermService >nul 2>&1

echo [3/4] Membuka aturan Windows Firewall untuk Remote Desktop...
netsh advfirewall firewall set rule group="remote desktop" new enable=Yes >nul 2>&1

echo [4/4] Memeriksa port 3389 listening...
netstat -ano | findstr ":3389 " >nul 2>&1
set PORT_OK=%errorlevel%

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %PORT_OK% equ 0 (
    echo [HASIL] BERHASIL - Remote Desktop aktif dan port 3389 sudah LISTENING.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan akun Windows tujuan memiliki password ^(tidak kosong^).
    echo   2. Catat IP/Hostname PC ini ke Direktori Remote ITAM.
) else (
    echo [HASIL] INCONCLUSIVE - Port 3389 belum terdeteksi LISTENING.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan edisi Windows adalah Pro/Enterprise ^(Windows Home tidak mendukung host RDP^).
    echo   2. Restart PC lalu cek ulang.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Fix RDP CredSSP & Credential Delegation',
                'slug' => 'perbaiki-rdp-credssp-delegation',
                'category' => 'network',
                'description' => 'Mengatasi error autentikasi CredSSP Encryption Oracle Remediation dan mengizinkan Saved Credentials saat meremote PC/server dengan versi patch Windows berbeda.',
                'filename' => 'perbaiki-rdp-credssp-delegation.bat',
                'requires_admin' => true,
                'notes' => 'Jalankan pada PC klien (yang meremote) ketika muncul error CredSSP atau "saved credentials not allowed".',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Fix RDP CredSSP & Credential Delegation
echo ==========================================================
echo   IT SUPPORT TOOLKIT - FIX RDP CREDSSP & DELEGATION
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/2] Mengatur CredSSP AllowEncryptionOracle = 2 (Mitigated)...
reg add "HKLM\SOFTWARE\Microsoft\Windows\CurrentVersion\Policies\System\CredSSP\Parameters" /v AllowEncryptionOracle /t REG_DWORD /d 2 /f >nul 2>&1
set ERR1=%errorlevel%

echo [2/2] Mengaktifkan AllowDelegSavedCredentials...
reg add "HKLM\SOFTWARE\Policies\Microsoft\Windows\CredentialsDelegation" /v AllowDelegSavedCredentials /t REG_DWORD /d 1 /f >nul 2>&1
reg add "HKLM\SOFTWARE\Policies\Microsoft\Windows\CredentialsDelegation\AllowDelegSavedCredentials" /v 1 /t REG_SZ /d "TERMSRV/*" /f >nul 2>&1
set ERR2=%errorlevel%

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %ERR1% equ 0 if %ERR2% equ 0 (
    echo [HASIL] BERHASIL - Kebijakan CredSSP dan Credential Delegation telah diperbarui.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Coba sambungkan ulang Remote Desktop ^(mstsc.exe^).
    echo   2. Disarankan tetap memperbarui patch Windows pada server/PC tujuan bila memungkinkan.
) else (
    echo [HASIL] INCONCLUSIVE - Sebagian pengaturan Registry gagal ditulis.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan script dijalankan sebagai Administrator.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Flush & Clear Stored Windows Credentials (cmdkey)',
                'slug' => 'hapus-kredensial-windows-cmdkey',
                'category' => 'network',
                'description' => 'Menampilkan dan membersihkan kredensial jaringan/RDP/SMB yang tersimpan di Windows Credential Manager agar user bisa login ulang dengan akun baru.',
                'filename' => 'hapus-kredensial-windows-cmdkey.bat',
                'requires_admin' => false,
                'notes' => 'Menghapus kredensial tersimpan milik user yang sedang login (tidak menghapus kredensial browser).',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Flush Stored Windows Credentials (cmdkey)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - BERSIHKAN CREDENTIAL MANAGER
echo ==========================================================
echo.

echo [1/2] Daftar kredensial tersimpan saat ini:
cmdkey /list
echo.

set /p CONFIRM="Hapus SEMUA kredensial target jaringan/RDP tersimpan? (Y/N): "
if /I not "%CONFIRM%"=="Y" (
    echo Dibatalkan oleh pengguna.
    goto :END
)

echo.
echo [2/2] Menghapus kredensial tersimpan...
set COUNT=0
for /f "tokens=1,* delims=:" %%A in ('cmdkey /list ^| findstr /C:"Target:"') do (
    set "TGT=%%B"
    for /f "tokens=* delims= " %%T in ("!TGT!") do (
        cmdkey /delete:"%%T" >nul 2>&1
        if !errorlevel! equ 0 (
            set /a COUNT+=1
            echo   [DIHAPUS] %%T
        )
    )
)

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if !COUNT! equ 0 (
    echo [HASIL] INCONCLUSIVE - Tidak ada kredensial yang dihapus.
) else (
    echo [HASIL] SELESAI - !COUNT! entri kredensial telah dihapus.
)
echo [LANGKAH SELANJUTNYA]
echo   1. Akses ulang folder sharing atau RDP untuk memasukkan username & password baru.

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Active RDP & SMB Sharing Session Monitor',
                'slug' => 'monitor-sesi-rdp-dan-smb',
                'category' => 'network',
                'description' => 'Menampilkan user yang sedang terhubung via Remote Desktop (qwinsta) dan koneksi folder sharing aktif (net session / net file).',
                'filename' => 'monitor-sesi-rdp-dan-smb.bat',
                'requires_admin' => true,
                'notes' => 'Sangat membantu saat ada file di server/PC sharing yang terkunci ("file in use") oleh user lain.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Active RDP & SMB Session Monitor
echo ==========================================================
echo   IT SUPPORT TOOLKIT - MONITOR SESI RDP & FOLDER SHARING
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/3] Sesi Remote Desktop (qwinsta):
qwinsta 2>nul
echo.

echo [2/3] Koneksi Folder Sharing Aktif (net session):
net session 2>nul
echo.

echo [3/3] File Sharing yang Sedang Dibuka / Dikunci (net file):
net file 2>nul

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
echo [HASIL] SELESAI - Daftar sesi aktif telah ditampilkan di atas (jika kosong, status INCONCLUSIVE / tidak ada sesi aktif).
echo [LANGKAH SELANJUTNYA]
echo   1. Jika ada file yang terkunci, cek ID file pada bagian [3/3].
echo   2. Untuk memutus file terkunci secara paksa: net file ^<ID^> /close

:END
echo.
endlocal
pause
BAT,
            ],

            // =================================================================
            // 9. TAMBAHAN: PEMBERSIHAN AMAN, UPDATE & PERBAIKAN HARIAN
            // =================================================================
            [
                'title' => 'Browser Cache Cleaner (Chrome, Edge & Firefox — Aman Login)',
                'slug' => 'bersihkan-cache-browser-aman',
                'category' => 'storage',
                'description' => 'Membersihkan folder Cache, Code Cache, dan GPUCache Google Chrome, Microsoft Edge, dan Firefox tanpa menghapus Bookmark, History, maupun Password login.',
                'filename' => 'bersihkan-cache-browser-aman.bat',
                'requires_admin' => false,
                'notes' => 'Tutup browser terlebih dahulu atau izinkan script menutup proses browser sebelum pembersihan.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Browser Cache Cleaner (Aman Login)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - BERSIHKAN CACHE BROWSER (AMAN)
echo ==========================================================
echo.

set /p CLOSE_B="Tutup Chrome, Edge, dan Firefox sekarang agar cache bersih maksimal? (Y/N): "
if /I "%CLOSE_B%"=="Y" (
    taskkill /F /IM chrome.exe >nul 2>&1
    taskkill /F /IM msedge.exe >nul 2>&1
    taskkill /F /IM firefox.exe >nul 2>&1
    timeout /t 2 /nobreak >nul
)

echo [1/3] Membersihkan Cache Google Chrome...
for %%D in ("Cache" "Code Cache" "GPUCache") do (
    if exist "%LOCALAPPDATA%\Google\Chrome\User Data\Default\%%~D" (
        rmdir /S /Q "%LOCALAPPDATA%\Google\Chrome\User Data\Default\%%~D" >nul 2>&1
    )
)

echo [2/3] Membersihkan Cache Microsoft Edge...
for %%D in ("Cache" "Code Cache" "GPUCache") do (
    if exist "%LOCALAPPDATA%\Microsoft\Edge\User Data\Default\%%~D" (
        rmdir /S /Q "%LOCALAPPDATA%\Microsoft\Edge\User Data\Default\%%~D" >nul 2>&1
    )
)

echo [3/3] Membersihkan Cache Mozilla Firefox...
if exist "%LOCALAPPDATA%\Mozilla\Firefox\Profiles" (
    for /D %%P in ("%LOCALAPPDATA%\Mozilla\Firefox\Profiles\*") do (
        if exist "%%P\cache2" rmdir /S /Q "%%P\cache2" >nul 2>&1
    )
)

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if /I "%CLOSE_B%"=="Y" (
    echo [HASIL] BERHASIL - Cache browser dibersihkan. Bookmark & password tersimpan tetap aman.
) else (
    echo [HASIL] INCONCLUSIVE - Browser tidak ditutup paksa; file cache yang sedang dipakai mungkin dilewati.
)
echo [LANGKAH SELANJUTNYA]
echo   1. Buka kembali browser dan uji loading halaman web yang sebelumnya bermasalah.

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Microsoft Teams & Outlook Cache Cleaner',
                'slug' => 'bersihkan-cache-teams-outlook',
                'category' => 'maintenance',
                'description' => 'Menutup Microsoft Teams & Outlook lalu membersihkan folder cache (Classic & New Teams serta RoamCache Outlook) agar aplikasi kembali ringan dan sinkron.',
                'filename' => 'bersihkan-cache-teams-outlook.bat',
                'requires_admin' => false,
                'notes' => 'Tidak menghapus file email (.pst/.ost) maupun data login utama.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Microsoft Teams & Outlook Cache Cleaner
echo ==========================================================
echo   IT SUPPORT TOOLKIT - BERSIHKAN CACHE TEAMS & OUTLOOK
echo ==========================================================
echo.

echo [1/3] Menutup proses Microsoft Teams dan Outlook...
taskkill /F /IM Teams.exe >nul 2>&1
taskkill /F /IM ms-teams.exe >nul 2>&1
taskkill /F /IM OUTLOOK.EXE >nul 2>&1
timeout /t 2 /nobreak >nul

echo [2/3] Membersihkan cache Microsoft Teams (Classic & New)...
if exist "%APPDATA%\Microsoft\Teams\Cache" rmdir /S /Q "%APPDATA%\Microsoft\Teams\Cache" >nul 2>&1
if exist "%APPDATA%\Microsoft\Teams\GPUCache" rmdir /S /Q "%APPDATA%\Microsoft\Teams\GPUCache" >nul 2>&1
if exist "%APPDATA%\Microsoft\Teams\Code Cache" rmdir /S /Q "%APPDATA%\Microsoft\Teams\Code Cache" >nul 2>&1
if exist "%LOCALAPPDATA%\Packages\MSTeams_8wekyb3d8bbwe\LocalCache" (
    rmdir /S /Q "%LOCALAPPDATA%\Packages\MSTeams_8wekyb3d8bbwe\LocalCache" >nul 2>&1
)

echo [3/3] Membersihkan RoamCache Microsoft Outlook...
if exist "%LOCALAPPDATA%\Microsoft\Outlook\RoamCache" (
    del /F /Q "%LOCALAPPDATA%\Microsoft\Outlook\RoamCache\*" >nul 2>&1
)

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if exist "%APPDATA%\Microsoft\Teams" (
    echo [HASIL] BERHASIL - Cache Teams & Outlook telah dibersihkan.
) else (
    echo [HASIL] SELESAI / INCONCLUSIVE - Folder Teams Classic tidak ditemukan; cache Outlook/New Teams telah diproses.
)
echo [LANGKAH SELANJUTNYA]
echo   1. Buka kembali Outlook atau Teams; startup pertama mungkin sedikit lebih lama untuk membangun cache baru.

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'WinSxS Component Store Cleanup (DISM StartComponentCleanup)',
                'slug' => 'bersihkan-winsxs-component-store',
                'category' => 'storage',
                'description' => 'Membersihkan file sisa pembaruan Windows lama di folder WinSxS secara aman menggunakan DISM /StartComponentCleanup tanpa merusak sistem.',
                'filename' => 'bersihkan-winsxs-component-store.bat',
                'requires_admin' => true,
                'notes' => 'Aman dijalankan saat drive C: hampir penuh. Tidak menghapus opsi rollback update terbaru seperti /ResetBase.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title WinSxS Component Store Cleanup (DISM)
echo ==========================================================
echo   IT SUPPORT TOOLKIT - BERSIHKAN WINSXS (DISM CLEANUP)
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/2] Menganalisa ukuran Component Store (WinSxS)...
dism /online /Cleanup-Image /AnalyzeComponentStore

echo.
echo [2/2] Menjalankan pembersihan aman (/StartComponentCleanup)...
dism /online /Cleanup-Image /StartComponentCleanup
set RC=%errorlevel%

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %RC% equ 0 (
    echo [HASIL] BERHASIL - Pembersihan WinSxS selesai.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Periksa kembali sisa ruang kosong drive C: di File Explorer.
) else (
    echo [HASIL] INCONCLUSIVE - DISM mengembalikan kode %RC%.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Prevent Windows Update Auto-Restart During Work Hours',
                'slug' => 'cegah-auto-restart-windows-update',
                'category' => 'system',
                'description' => 'Mencegah Windows 10/11 melakukan restart otomatis setelah update saat user masih login bekerja (NoAutoRebootWithLoggedOnUsers = 1).',
                'filename' => 'cegah-auto-restart-windows-update.bat',
                'requires_admin' => true,
                'notes' => 'Mengatur kebijakan Registry WindowsUpdate\AU agar PC tidak restart mendadak saat dipakai kerja.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Prevent Windows Update Auto-Restart
echo ==========================================================
echo   IT SUPPORT TOOLKIT - CEGAH AUTO-RESTART WINDOWS UPDATE
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/2] Mengatur NoAutoRebootWithLoggedOnUsers = 1...
reg add "HKLM\SOFTWARE\Policies\Microsoft\Windows\WindowsUpdate\AU" /v NoAutoRebootWithLoggedOnUsers /t REG_DWORD /d 1 /f >nul 2>&1
set ERR1=%errorlevel%

echo [2/2] Mengatur Active Hours (08:00 - 18:00)...
reg add "HKLM\SOFTWARE\Microsoft\WindowsUpdate\UX\Settings" /v ActiveHoursStart /t REG_DWORD /d 8 /f >nul 2>&1
reg add "HKLM\SOFTWARE\Microsoft\WindowsUpdate\UX\Settings" /v ActiveHoursEnd /t REG_DWORD /d 18 /f >nul 2>&1

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %ERR1% equ 0 (
    echo [HASIL] BERHASIL - Auto-restart saat user login telah dinonaktifkan.
    echo [LANGKAH SELANJUTNYA]
    echo   1. User tetap disarankan melakukan Restart manual di akhir hari kerja bila ada pending update.
) else (
    echo [HASIL] INCONCLUSIVE - Tidak dapat menulis Registry WindowsUpdate.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Fix Kolom Search Start Menu Tidak Bisa Diketik',
                'slug' => 'perbaiki-search-start-menu',
                'category' => 'system',
                'description' => 'Me-restart proses SearchHost/SearchApp, layanan Windows Search (WSearch), dan menjalankan ulang ctfmon.exe untuk memulihkan input keyboard di Start Menu.',
                'filename' => 'perbaiki-search-start-menu.bat',
                'requires_admin' => true,
                'notes' => 'Solusi cepat untuk bug klasik Windows 10/11 saat kolom pencarian Start Menu tidak merespons ketikan.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Fix Kolom Search Start Menu
echo ==========================================================
echo   IT SUPPORT TOOLKIT - FIX SEARCH START MENU WINDOWS
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/3] Me-restart proses SearchHost / SearchApp...
taskkill /F /IM SearchHost.exe >nul 2>&1
taskkill /F /IM SearchApp.exe >nul 2>&1
taskkill /F /IM SearchUI.exe >nul 2>&1

echo [2/3] Me-restart layanan Windows Search (WSearch)...
net stop WSearch >nul 2>&1
sc config WSearch start= delayed-auto >nul 2>&1
net start WSearch >nul 2>&1

echo [3/3] Menjalankan ulang Text Services Framework (ctfmon.exe)...
start "" "%windir%\System32\ctfmon.exe"

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %errorlevel% equ 0 (
    echo [HASIL] SELESAI - Layanan Search dan ctfmon.exe telah dijalankan ulang.
) else (
    echo [HASIL] INCONCLUSIVE - Sebagian proses Search tidak merespons restart.
)
echo [LANGKAH SELANJUTNYA]
echo   1. Tekan tombol Windows lalu coba ketik di kolom Search.
echo   2. Jika masih tidak bisa mengetik, jalankan restart-windows-explorer.bat.

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'BSOD & Minidump Crash Analyzer',
                'slug' => 'analisa-bsod-minidump',
                'category' => 'system',
                'description' => 'Memeriksa file crash dump terbaru di C:\Windows\Minidump serta log BugCheck (Event ID 1001) untuk melacak penyebab Blue Screen.',
                'filename' => 'analisa-bsod-minidump.bat',
                'requires_admin' => true,
                'notes' => 'Menampilkan daftar file .dmp terbaru dan ringkasan Event Log BugCheck tanpa perlu install BlueScreenView.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title BSOD & Minidump Crash Analyzer
echo ==========================================================
echo   IT SUPPORT TOOLKIT - ANALISA BSOD & MINIDUMP
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/2] Memeriksa folder C:\Windows\Minidump...
if exist "C:\Windows\Minidump\*.dmp" (
    dir /O-D "C:\Windows\Minidump\*.dmp"
) else (
    echo   Tidak ada file .dmp di C:\Windows\Minidump.
)

echo.
echo [2/2] Membaca 5 log BugCheck / Kernel-Power terbaru dari Event Viewer...
powershell -NoProfile -Command ^
  "Get-WinEvent -FilterHashtable @{LogName='System'; Id=1001,41} -MaxEvents 5 -ErrorAction SilentlyContinue | ^
   Format-Table TimeCreated, Id, ProviderName, Message -Wrap"

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if exist "C:\Windows\Minidump\*.dmp" (
    echo [HASIL] SELESAI - Riwayat crash BSOD/restart mendadak telah ditampilkan.
) else (
    echo [HASIL] INCONCLUSIVE - File minidump tidak ditemukan; periksa Event Viewer di atas.
)
echo [LANGKAH SELANJUTNYA]
echo   1. Jika muncul Event ID 1001, catat kode BugCheck (misal 0x000000ef / DRIVER_IRQL).
echo   2. Jalankan cek-kesehatan-windows-sfc.bat dan cek-driver-bermasalah.bat untuk tindak lanjut.

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Create System Restore Point Instantly',
                'slug' => 'buat-system-restore-point',
                'category' => 'maintenance',
                'description' => 'Mengaktifkan System Protection pada drive sistem, melewati batas interval 24 jam Windows, dan langsung membuat System Restore Point baru.',
                'filename' => 'buat-system-restore-point.bat',
                'requires_admin' => true,
                'notes' => 'Disarankan dijalankan sebelum melakukan perubahan Registry, update driver besar, atau perbaikan sistem.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Create System Restore Point Instantly
echo ==========================================================
echo   IT SUPPORT TOOLKIT - BUAT SYSTEM RESTORE POINT
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

echo [1/3] Mengaktifkan System Protection pada drive %SystemDrive%...
powershell -NoProfile -Command "Enable-ComputerRestore -Drive '%SystemDrive%\' -ErrorAction SilentlyContinue"

echo [2/3] Melewati batas interval 24 jam System Restore...
reg add "HKLM\SOFTWARE\Microsoft\Windows NT\CurrentVersion\SystemRestore" /v SystemRestorePointCreationFrequency /t REG_DWORD /d 0 /f >nul 2>&1

echo [3/3] Membuat Restore Point baru...
powershell -NoProfile -Command "Checkpoint-Computer -Description 'IT Support Toolkit Restore Point' -RestorePointType 'MODIFY_SETTINGS'"
set RC=%errorlevel%

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %RC% equ 0 (
    echo [HASIL] BERHASIL - System Restore Point berhasil dibuat.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Anda sekarang aman melanjutkan perbaikan sistem atau update driver.
    echo   2. Untuk mengembalikan kondisi, jalankan rstrui.exe dari kotak Run ^(Win+R^).
) else (
    echo [HASIL] INCONCLUSIVE - Gagal membuat Restore Point ^(kode %RC%^).
    echo [LANGKAH SELANJUTNYA]
    echo   1. Pastikan layanan Volume Shadow Copy ^(VSS^) tidak diblokir dan ruang disk C: cukup.
)

:END
echo.
endlocal
pause
BAT,
            ],

            // =================================================================
            // 10. PAUSE & RESUME WINDOWS UPDATE HINGGA 2035
            // =================================================================
            [
                'title' => 'Pause Windows Update Hingga 2035',
                'slug' => 'pause-windows-update-2035',
                'category' => 'system',
                'description' => 'Menunda (Pause) Windows Feature & Quality Updates hingga 31 Desember 2035 melalui Registry UX Settings (FlightSettingsMaxPauseDays) tanpa mematikan service permanen.',
                'filename' => 'pause-windows-update-2035.bat',
                'requires_admin' => true,
                'notes' => 'Cocok untuk PC operasional/POS/server lokal yang tidak boleh berubah versi OS mendadak. Bisa dibatalkan kapan saja dengan resume-windows-update.bat.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Pause Windows Update Hingga 2035
echo ==========================================================
echo   IT SUPPORT TOOLKIT - PAUSE WINDOWS UPDATE HINGGA 2035
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    echo Klik kanan file .bat lalu pilih "Run as administrator".
    goto :END
)

set "UX_KEY=HKLM\SOFTWARE\Microsoft\WindowsUpdate\UX\Settings"
for /f "usebackq delims=" %%T in (`powershell -NoProfile -Command "(Get-Date).ToUniversalTime().ToString('yyyy-MM-ddTHH:mm:ssZ')"`) do set "START_UTC=%%T"
set "END_UTC=2035-12-31T23:59:59Z"

echo [1/3] Mengatur batas maksimal hari pause (FlightSettingsMaxPauseDays = 4000)...
reg add "%UX_KEY%" /v FlightSettingsMaxPauseDays /t REG_DWORD /d 4000 /f >nul 2>&1
set ERR1=%errorlevel%

echo [2/3] Menyetel jadwal Pause Feature & Quality Updates hingga %END_UTC%...
reg add "%UX_KEY%" /v PauseFeatureUpdatesStartTime /t REG_SZ /d "%START_UTC%" /f >nul 2>&1
reg add "%UX_KEY%" /v PauseFeatureUpdatesEndTime /t REG_SZ /d "%END_UTC%" /f >nul 2>&1
reg add "%UX_KEY%" /v PauseQualityUpdatesStartTime /t REG_SZ /d "%START_UTC%" /f >nul 2>&1
reg add "%UX_KEY%" /v PauseQualityUpdatesEndTime /t REG_SZ /d "%END_UTC%" /f >nul 2>&1
reg add "%UX_KEY%" /v PauseUpdatesStartTime /t REG_SZ /d "%START_UTC%" /f >nul 2>&1
reg add "%UX_KEY%" /v PauseUpdatesExpiryTime /t REG_SZ /d "%END_UTC%" /f >nul 2>&1
set ERR2=%errorlevel%

echo [3/3] Memverifikasi nilai Registry...
reg query "%UX_KEY%" /v PauseUpdatesExpiryTime

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
if %ERR1% equ 0 if %ERR2% equ 0 (
    echo [HASIL] BERHASIL - Windows Update dipause hingga 31 Desember 2035.
    echo [LANGKAH SELANJUTNYA]
    echo   1. Buka Settings ^> Windows Update untuk memastikan status "Updates paused" sudah tampil.
    echo   2. Untuk mengaktifkan update kembali kapan saja, jalankan resume-windows-update.bat.
) else (
    echo [HASIL] INCONCLUSIVE - Sebagian Registry tidak berhasil ditulis.
)

:END
echo.
endlocal
pause
BAT,
            ],
            [
                'title' => 'Resume / Batalkan Pause Windows Update',
                'slug' => 'resume-windows-update',
                'category' => 'system',
                'description' => 'Menghapus pengaturan Pause Windows Update (termasuk batas pause 2035) dan memicu Windows Update agar kembali normal memeriksa pembaruan.',
                'filename' => 'resume-windows-update.bat',
                'requires_admin' => true,
                'notes' => 'Pasangan dari pause-windows-update-2035.bat untuk mengembalikan Windows Update ke mode normal.',
                'content' => <<<'BAT'
@echo off
setlocal enabledelayedexpansion
title Resume / Batalkan Pause Windows Update
echo ==========================================================
echo   IT SUPPORT TOOLKIT - RESUME WINDOWS UPDATE
echo ==========================================================
echo.

net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Script ini harus dijalankan sebagai Administrator!
    goto :END
)

set "UX_KEY=HKLM\SOFTWARE\Microsoft\WindowsUpdate\UX\Settings"

echo [1/3] Menghapus pengaturan Pause Windows Update dari Registry...
for %%V in (
    FlightSettingsMaxPauseDays
    PauseFeatureUpdatesStartTime
    PauseFeatureUpdatesEndTime
    PauseQualityUpdatesStartTime
    PauseQualityUpdatesEndTime
    PauseUpdatesStartTime
    PauseUpdatesExpiryTime
) do (
    reg delete "%UX_KEY%" /v %%V /f >nul 2>&1
)

echo [2/3] Memastikan layanan Windows Update (wuauserv) aktif...
sc config wuauserv start= demand >nul 2>&1
net start wuauserv >nul 2>&1

echo [3/3] Memicu pemeriksaan update (UsoClient StartScan)...
if exist "%windir%\System32\UsoClient.exe" (
    "%windir%\System32\UsoClient.exe" StartScan >nul 2>&1
)

echo.
echo ==========================================================
echo   KESIMPULAN & LANGKAH SELANJUTNYA
echo ==========================================================
reg query "%UX_KEY%" /v PauseUpdatesExpiryTime >nul 2>&1
if %errorlevel% neq 0 (
    echo [HASIL] BERHASIL - Pause Windows Update telah dibatalkan.
) else (
    echo [HASIL] INCONCLUSIVE - Sebagian kunci Pause masih tersisa di Registry.
)
echo [LANGKAH SELANJUTNYA]
echo   1. Buka Settings ^> Windows Update lalu klik "Check for updates" bila ingin langsung update.
echo   2. Jika ingin menunda update lagi hingga 2035, jalankan pause-windows-update-2035.bat.

:END
echo.
endlocal
pause
BAT,
            ],
        ];

        foreach ($scripts as $script) {
            $existing = Script::query()->where('slug', $script['slug'])->first();

            if ($existing) {
                $existing->update($script);
            } else {
                Script::query()->create(array_merge($script, [
                    'is_pinned' => in_array($script['slug'], $defaultPinnedSlugs, true),
                ]));
            }
        }
    }
}
