# IT Support Toolkit

Aplikasi web internal terpadu untuk operasional harian tim **IT Support**, dibangun dengan **Laravel 12**, **PHP 8.3**, **MySQL 8**, **Blade Components**, **Tailwind CSS v4**, dan **Vanilla JavaScript** tanpa dependensi pihak ketiga tambahan.

Aplikasi dirancang **portable antar perusahaan**: profil organisasi, zona waktu, mata uang, prefix dokumen, standar jaringan/hostname, koleksi script `.bat`, template KB/SOP, serta katalog aplikasi dapat disesuaikan atau dipindahkan tanpa mengubah source code.

---

## Modul Utama

1. **IT Operations & Diagnostic Tools (`/operations`)**
   - **Script Library (.bat):** 23 script diagnostik & pemulihan Windows dengan evaluasi `IF` / `INCONCLUSIVE` & langkah pemeriksaan lanjutan, ekspor `.bat` (CRLF) & `.zip`, serta fitur Pin.
   - **Diagnostic Reports:** Pencatatan hasil pemeriksaan perangkat (termasuk impor `.txt`), cetak laporan, ekspor CSV, serta pintasan 1-klik ke Activity Report atau Purchase Request.
   - **Panduan Gejala:** Referensi troubleshooting cepat terhubung ke script terkait & standar jaringan perusahaan.

2. **Documentation & Reporting (`/documentation`)**
   - **Knowledge Base & SOP:** Dokumentasi teknis dengan prefix perusahaan (`prefix_sop`), versi, cetak PDF, dan pembuatan artikel KB langsung dari Activity Report.
   - **Activity Report & Monthly Report:** Log pekerjaan harian (ekspor CSV) yang otomatis dirangkum ke laporan bulanan siap cetak dengan kop perusahaan.

3. **IT Utilities (`/utilities`)**
   - **Kalkulator & Generator (client-side):** IPv4 Subnet/CIDR, Kapasitas RAID (0/1/5/6/10), Estimasi Transfer & Konversi GiB, Generator Hostname perusahaan, dan Generator Password aman (`crypto.getRandomValues`).
   - **Referensi Cepat IT:** Perintah `Win+R` (salin 1-klik), port jaringan umum, standar kabel/storage.
   - **Katalog Aplikasi Eksternal:** Daftar utilitas tepercaya IT Support + tautan portal internal perusahaan.

4. **Procurement Management (`/procurement`)**
   - **Purchase Request (PR):** Penomoran otomatis sesuai `prefix_pr`, item dinamis real-time, simpan Draft atau Ajukan ke Supervisor IT, cetak PR, dan ekspor CSV.
   - **Persetujuan Supervisor IT:** Antrean khusus dengan keputusan Setujui, Minta Revisi, atau Tolak.
   - **Proses Purchasing, Notifikasi, Laporan & Log Aktivitas:** Pencatatan vendor/PO/realisasi biaya, notifikasi in-app (dengan indikator lonceng di header), laporan bulanan/tahunan siap cetak, serta log aktivitas khusus Procurement.

5. **System Configuration & Administration (`/admin`)**
   - **Konfigurasi Perusahaan Portable, Master Departemen & Lokasi, Manajemen Pengguna (login khusus Username), Role & Hak Akses (RBAC), Audit Log administrasi, serta Ekspor/Impor Paket Portable JSON.**

6. **Pencarian Global (`/search`, pintasan `Ctrl + K`)**
   - Pencarian terpadu lintas modul dengan menghormati hak akses RBAC pengguna.

7. **IT Asset Management (ITAM)**
   - Berjalan sebagai aplikasi terpisah dan tidak diubah oleh Toolkit; tautan dapat diatur di `/admin/settings`.

---

## Persyaratan & Instalasi (Laragon / Windows)

- **PHP:** `8.3+`
- **Database:** MySQL `8.0+` (database terpisah `it_support_toolkit`, charset `utf8mb4` / `utf8mb4_unicode_ci`)
- **Node.js & npm:** untuk kompilasi aset Vite

```bash
# 1. Salin konfigurasi lingkungan & sesuaikan koneksi MySQL di .env
cp .env.example .env
php artisan key:generate

# 2. Jalankan migrasi & seeder awal
php artisan migrate
php artisan db:seed

# 3. Kompilasi aset produksi Vite
npm install
npm run build

# 4. Jalankan server pengembangan
php artisan serve
```

### Akun Awal (Seeder)
- **Username:** `admin`
- **Password:** `password` *(segera ubah melalui halaman `/settings` setelah login pertama)*

---

## Pengujian Otomatis

```bash
php artisan test
```

## Status Pengembangan

Lihat dokumen acuan status dan roadmap lengkap di [`docs/PROJECT_STATUS.md`](docs/PROJECT_STATUS.md).
