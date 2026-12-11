# Project Development Status & Roadmap — IT Support Toolkit

Dokumen ini menjadi acuan utama (*single source of truth*) kondisi proyek **IT Support Toolkit** agar pengembangan tetap terarah dan tidak terjadi kebingungan fase antar sesi.

- **Terakhir diperbarui:** 10 Desember 2026
- **Lokasi Proyek:** `C:\laragon\www\It toolkit`
- **Siklus Kerja Wajib Setiap Fase:** `Rencana → Implementasi → Pengujian → Audit → Persetujuan → Fase berikutnya`

---

## 1. Ringkasan Status Fase Saat Ini

| Area / Fase | Status | Keterangan |
| :--- | :--- | :--- |
| **Phase 1 — Dashboard & Application Shell** | **Selesai & Disetujui** | Shell, header + placeholder Search, Light/Dark Mode, Settings dasar, dan pemisahan status ITAM. |
| **Phase 2 — System Configuration & Administration (2A & 2B)** | **Selesai & Disetujui** | Konfigurasi portable perusahaan (`app_settings`), Master Departemen & Lokasi, Login khusus Username, User Management, Roles & Permissions (RBAC), dan Audit Log administrasi. |
| **Phase 3 — IT Operations & Diagnostic Tools** | **Selesai & Disetujui** | Script Library (23 `.bat` dengan evaluasi `IF` & `INCONCLUSIVE`, `.zip`, Pin), Diagnostic Reports (`diagnostic_reports` + impor `.txt` + cetak), dan Panduan Gejala. |
| **Phase 4 — Documentation & Reporting** | **Selesai & Disetujui** | Knowledge Base, SOP (prefix perusahaan + versi + cetak), Activity Report, dan Monthly Report otomatis siap cetak. |
| **Phase 5 — IT Utilities** | **Selesai & Disetujui** | Kalkulator IPv4 Subnet/CIDR, RAID & Estimasi Transfer, Generator Hostname & Password, Referensi Cepat IT, dan Katalog Aplikasi Eksternal (`external_tools`). |
| **Phase 6 — Procurement Management** | **Selesai & Disetujui** | Purchase Request (prefix perusahaan + item dinamis), Persetujuan Supervisor IT, Proses Procurement/Purchasing (Vendor, PO, Penerimaan), Notifikasi, Laporan siap cetak, dan Log Aktivitas Procurement (`purchase_requests`, `purchase_request_items`, `procurement_activities`, `procurement_notifications`). |
| **Phase 6B — Cross-Module Polish, Global Search, Exports & Portability** | **Selesai & Disetujui** | Pencarian Global (`Ctrl+K`) lintas modul ber-RBAC, pintasan antar-modul, Export CSV siap Excel, Ekspor/Impor Paket Portable JSON (`/admin/portability`), dan indikator notifikasi di header. |
| **Phase 7 — ITAM Integration (Single DB `it_platform`)** | **Implementasi & Pengujian Otomatis Selesai — Menunggu Audit & Persetujuan** | Penyatuan database `it_platform` (64 tabel Snipe-IT + 16 tabel `tk_*` + `tk_migrations`), 5 tabel bersama (`companies`, `departments`, `locations`, `users`, `suppliers`), modul Inventaris ITAM native (`/itam`, `/itam/{id}`), auto-lookup aset di Diagnostik, dropdown Supplier di Procurement, dan Pencarian Global aset. |

---

## 2. Inventaris Detail Status Fitur

### A. Sudah Selesai & Teruji Secara Otomatis (PHPUnit + Vite Build)
- **Phase 1–4:** Shell, Konfigurasi Perusahaan Portable, Master Data, Login Username + RBAC, Script Library (23 `.bat`), Diagnostic Reports, Panduan Gejala, Knowledge Base, SOP, Activity Report, dan Monthly Report.
- **Phase 5 — IT Utilities (`/utilities`):** Kalkulator & Generator, Referensi Cepat IT, dan Katalog Aplikasi Eksternal (`external_tools`).
- **Phase 6 — Procurement Management (`/procurement`):**
  - **Purchase Request (`/procurement`, `/procurement/requests/*`):** Pembuatan PR dengan prefix otomatis dari konfigurasi perusahaan (`prefix_pr`), rincian item dinamis dengan perhitungan subtotal/total real-time (`procurement.js`), dukungan simpan Draft atau langsung Ajukan ke Supervisor IT.
  - **Persetujuan Supervisor IT (`/procurement/approvals`):** Antrean khusus PR berstatus `Menunggu Persetujuan` dengan aksi Setujui, Minta Revisi (wajib catatan), atau Tolak (wajib catatan) serta pemisahan hak akses RBAC (`procurement.view`, `procurement.create`, `procurement.approve`, `procurement.process`).
  - **Proses Procurement / Purchasing:** Pembaruan vendor, kontak, nomor PO, realisasi biaya, tanggal PO/estimasi tiba/penerimaan, serta pengingat opsional pencatatan aset ke ITAM bila URL ITAM sudah dikonfigurasi.
  - **Notifikasi (`/procurement/notifications`), Laporan (`/procurement/reports`), & Log Aktivitas (`/procurement/activities`):** Notifikasi in-app otomatis lintas peran, laporan pengadaan bulanan/tahunan siap cetak dengan kop perusahaan portable, dan log aktivitas khusus Procurement terpisah dari `audit_logs` sistem.
- **Phase 6B — Cross-Module Polish, Global Search, Exports & Portability:**
  - **Pencarian Global (`/search` + `Ctrl+K`):** Pencarian aktif dari header lintas modul (Script Library, Diagnostic Reports, KB/SOP, Activity Report, Katalog Aplikasi, dan Purchase Request) yang memfilter hasil sesuai izin RBAC pengguna.
  - **Pintasan Antar-Modul:** Tindak lanjut 1-klik dari *Diagnostic Report* ke *Activity Report* atau *Purchase Request*, serta dari *Activity Report* menjadi draf artikel *Knowledge Base*.
  - **Export CSV & Portabilitas Pindah Perusahaan (`/admin/portability`):** Unduhan CSV UTF-8 BOM (siap Excel + proteksi formula injection) pada Diagnostic Report, Activity Report, dan Purchase Request; serta Ekspor/Impor paket portable JSON (Script, KB/SOP, Katalog Aplikasi, dan standar penomoran tanpa membawa data operasional kantor lama).
  - **Indikator Notifikasi Header & Pembersihan Proyek:** Ikon lonceng dengan titik halus bila ada notifikasi belum dibaca di header, penghapusan `welcome.blade.php`, `bootstrap.js`, dan `axios` yang tidak dipakai, serta pembaruan `README.md`.

### B. Masih Parsial / Perlu Verifikasi Tambahan
- **Pengujian Browser Riil untuk Phase 7:** Verifikasi manual di browser untuk modul `/itam`, auto-lookup aset di Diagnostic Report, dropdown Supplier di Procurement, dan login menggunakan akun Snipe-IT (`Firdwiar`).
- **Penyatuan Folder Repository (Opsional):** Jika diinginkan, kedua folder (`It toolkit` dan `snipe-it`) dapat diletakkan ke dalam 1 folder induk untuk manajemen GitHub bersama.

### C. Belum Dikembangkan
- Tidak ada fase yang tertunda; seluruh Phase 1–7 sudah diimplementasikan dan terverifikasi via PHPUnit (`57 passed`).

---

## 3. Teknologi & Database yang Digunakan Saat Ini

| Komponen | Kondisi Aktual |
| :--- | :--- |
| **PHP** | `8.3.36` (Laragon) |
| **Framework** | `Laravel 12.75.0` |
| **Frontend** | Blade Components, Vite (`v7.3.8`), Tailwind CSS v4, CSS Design Tokens (`tokens.css`), Vanilla JS ringan |
| **Dependensi Tambahan** | Tidak ada |
| **Database** | MySQL `8.4.3` — database tunggal terpadu `it_platform` (`utf8mb4` / `utf8mb4_unicode_ci`) |
| **Tabel Aktif Toolkit (`tk_*`)** | `tk_migrations`, `tk_app_settings`, `tk_roles`, `tk_permissions`, `tk_role_permission`, `tk_user_roles`, `tk_audit_logs`, `tk_scripts`, `tk_diagnostic_reports`, `tk_documents`, `tk_activity_reports`, `tk_external_tools`, `tk_purchase_requests`, `tk_purchase_request_items`, `tk_procurement_activities`, `tk_procurement_notifications`, `tk_procurement_handovers` |
| **Tabel Bersama & ITAM (Snipe-IT)** | `companies`, `departments`, `locations`, `users`, `suppliers` (dipakai bersama); `assets`, `models`, `categories`, `status_labels` (dibaca langsung oleh `/itam`), plus seluruh tabel Snipe-IT lainnya tanpa perubahan skema |
| **Aplikasi Snipe-IT** | `c:\laragon\www\snipe-it` terhubung ke `DB_DATABASE=it_platform` |

---

## 4. Roadmap Pengembangan Selanjutnya

1. **Phase 1 — Dashboard & Application Shell** *(Selesai & Disetujui)*
2. **Phase 2 — System Configuration & Administration (2A & 2B)** *(Selesai & Disetujui)*
3. **Phase 3 — IT Operations & Diagnostic Tools** *(Selesai & Disetujui)*
4. **Phase 4 — Documentation & Reporting** *(Selesai & Disetujui)*
5. **Phase 5 — IT Utilities** *(Selesai & Disetujui)*
6. **Phase 6 — Procurement Management** *(Selesai & Disetujui)*
7. **Phase 6B — Cross-Module Polish, Global Search, Exports & Portability** *(Implementasi selesai — menunggu audit & persetujuan)*
8. **Phase 7 — ITAM Integration** *(Ditunda sampai aplikasi ITAM selesai dikembangkan)*
