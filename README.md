# IT Support Platform (Toolkit + ITAM)

Repositori gabungan (monorepo) untuk:
1. **`It toolkit/`** — IT Support Toolkit (Script Library `.bat`, Diagnostik, Knowledge Base, Activity & Monthly Report, Procurement & BAST, IT Utilities, Direktori Remote & Ekstensi, Administrasi).
2. **`snipe-it/`** — IT Asset Management (ITAM / Snipe-IT) yang terintegrasi melalui database bersama `it_platform` dan SSO.

> **Catatan Keamanan:** Database operasional (`it_platform`), file `.env`, key OAuth, log, dan file upload perusahaan **tidak** disimpan di GitHub. Simpan repositori ini sebagai **Private** dan lakukan backup database MySQL (`mysqldump`) secara berkala ke NAS / Google Drive.

---

## Panduan Restore / Setup Ulang di Laragon Baru

1. **Clone repositori** ke `C:\laragon\www`:
   ```bash
   git clone <URL_REPO_GITHUB_PRIVATE> .
   ```
2. **Siapkan database MySQL `it_platform`** di Laragon (HeidiSQL / phpMyAdmin / CLI):
   - Jika punya backup data kantor: import `backup_it_platform.sql` ke database `it_platform`.
   - Jika install bersih dari nol: buat database kosong `it_platform`.
3. **Setup `It toolkit`**:
   ```bash
   cd "It toolkit"
   copy .env.example .env
   composer install
   php artisan key:generate
   php artisan migrate --seed
   ```
4. **Setup `snipe-it`**:
   ```bash
   cd ..\snipe-it
   copy .env.example .env
   composer install
   php artisan key:generate
   php artisan migrate
   ```
5. **Konfigurasi Virtual Host Laragon**:
   - `http://toolkit.test` -> `C:\laragon\www\It toolkit\public`
   - `http://itam.test` -> `C:\laragon\www\snipe-it\public`
   - Pastikan `TOOLKIT_ITAM_URL=http://itam.test` di `It toolkit/.env`.
