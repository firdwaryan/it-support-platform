<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AccessControlSeeder extends Seeder
{
    /**
     * Seed permission dasar, 3 role sistem (Administrator, Supervisor IT, IT Support),
     * dan akun Administrator awal secara idempoten.
     */
    public function run(): void
    {
        $permissions = [
            // Administration
            [
                'slug' => 'admin.access',
                'name' => 'Akses Modul Administrasi',
                'module' => 'administration',
                'description' => 'Membuka halaman System Configuration & Administration.',
            ],
            [
                'slug' => 'settings.manage',
                'name' => 'Kelola Konfigurasi Perusahaan',
                'module' => 'administration',
                'description' => 'Mengubah profil perusahaan, regional, standar IT, dan tautan internal.',
            ],
            [
                'slug' => 'master_data.manage',
                'name' => 'Kelola Master Data',
                'module' => 'administration',
                'description' => 'Menambah, mengubah, menonaktifkan, dan menghapus Departemen & Lokasi.',
            ],
            [
                'slug' => 'users.manage',
                'name' => 'Kelola Pengguna',
                'module' => 'administration',
                'description' => 'Membuat, memperbarui, menonaktifkan, dan menghapus akun pengguna.',
            ],
            [
                'slug' => 'roles.manage',
                'name' => 'Kelola Role & Hak Akses',
                'module' => 'administration',
                'description' => 'Mengatur role dan pembagian permission antar modul.',
            ],
            [
                'slug' => 'audit_logs.view',
                'name' => 'Lihat Audit Log',
                'module' => 'administration',
                'description' => 'Membaca riwayat perubahan konfigurasi, master data, pengguna, dan login.',
            ],

            // IT Operations
            [
                'slug' => 'scripts.view',
                'name' => 'Lihat & Unduh Script Library',
                'module' => 'operations',
                'description' => 'Melihat daftar, pratinjau kode, menyalin, dan mengunduh file .bat.',
            ],
            [
                'slug' => 'scripts.manage',
                'name' => 'Kelola Script Library',
                'module' => 'operations',
                'description' => 'Menambah, mengedit, menyematkan (pin), dan menghapus script .bat.',
            ],

            // Documentation & Reporting
            [
                'slug' => 'docs.view',
                'name' => 'Lihat Dokumentasi & Laporan',
                'module' => 'documentation',
                'description' => 'Membaca Knowledge Base, SOP, Activity Report, dan Monthly Report.',
            ],
            [
                'slug' => 'docs.manage',
                'name' => 'Kelola Dokumentasi & Laporan',
                'module' => 'documentation',
                'description' => 'Menambah, mengubah, dan menghapus Knowledge Base, SOP, serta Activity Report.',
            ],

            // IT Utilities
            [
                'slug' => 'utilities.view',
                'name' => 'Akses IT Utilities',
                'module' => 'utilities',
                'description' => 'Menggunakan kalkulator IT, referensi cepat, dan melihat katalog aplikasi eksternal.',
            ],
            [
                'slug' => 'utilities.manage',
                'name' => 'Kelola Katalog Aplikasi Eksternal',
                'module' => 'utilities',
                'description' => 'Menambah, mengedit, dan menghapus daftar aplikasi di katalog IT Utilities.',
            ],

            // Procurement Management (Phase 6)
            [
                'slug' => 'procurement.view',
                'name' => 'Lihat Pengadaan (PR) & Laporan',
                'module' => 'procurement',
                'description' => 'Melihat daftar Purchase Request, status pembelian, laporan pengadaan, dan log aktivitas.',
            ],
            [
                'slug' => 'procurement.create',
                'name' => 'Buat & Ajukan Purchase Request',
                'module' => 'procurement',
                'description' => 'Membuat draft PR, mengubah saat draft/revisi, dan mengajukan ke Supervisor IT.',
            ],
            [
                'slug' => 'procurement.approve',
                'name' => 'Persetujuan Pengadaan (Supervisor IT)',
                'module' => 'procurement',
                'description' => 'Menyetujui, meminta revisi, atau menolak Purchase Request yang diajukan.',
            ],
            [
                'slug' => 'procurement.process',
                'name' => 'Proses Procurement & Purchasing',
                'module' => 'procurement',
                'description' => 'Mencatat vendor, nomor PO, realisasi biaya, penerimaan barang, dan penyelesaian pengadaan.',
            ],

            // IT Asset Management (Phase 7)
            [
                'slug' => 'itam.view',
                'name' => 'Lihat Inventaris Aset ITAM',
                'module' => 'itam',
                'description' => 'Melihat daftar aset, detail hardware, status, dan keterhubungan aset ITAM di it_platform.',
            ],
        ];

        $permissionMap = [];
        foreach ($permissions as $item) {
            $perm = Permission::query()->updateOrCreate(
                ['slug' => $item['slug']],
                $item
            );
            $permissionMap[$perm->slug] = $perm->id;
        }

        $roles = [
            [
                'slug' => Role::ADMIN_SLUG,
                'name' => 'Administrator',
                'description' => 'Akses penuh ke seluruh konfigurasi sistem, pengguna, role, dan modul Toolkit.',
                'is_system' => true,
                'permissions' => array_keys($permissionMap),
            ],
            [
                'slug' => Role::SUPERVISOR_SLUG,
                'name' => 'Supervisor IT',
                'description' => 'Mengawasi operasional, master data, audit log, dan persetujuan pengadaan IT.',
                'is_system' => true,
                'permissions' => [
                    'admin.access',
                    'master_data.manage',
                    'audit_logs.view',
                    'scripts.view',
                    'scripts.manage',
                    'docs.view',
                    'docs.manage',
                    'utilities.view',
                    'utilities.manage',
                    'procurement.view',
                    'procurement.create',
                    'procurement.approve',
                    'procurement.process',
                    'itam.view',
                ],
            ],
            [
                'slug' => Role::SUPPORT_SLUG,
                'name' => 'IT Support',
                'description' => 'Pengguna operasional harian untuk alat diagnostik, dokumentasi, utilitas, dan pengajuan PR.',
                'is_system' => true,
                'permissions' => [
                    'scripts.view',
                    'scripts.manage',
                    'docs.view',
                    'docs.manage',
                    'utilities.view',
                    'utilities.manage',
                    'procurement.view',
                    'procurement.create',
                    'itam.view',
                ],
            ],
        ];

        $adminRole = null;

        foreach ($roles as $roleData) {
            $permSlugs = $roleData['permissions'];
            unset($roleData['permissions']);

            $existing = Role::query()->where('slug', $roleData['slug'])->first();
            $role = $existing
                ? tap($existing)->update($roleData)
                : Role::query()->create($roleData);

            $targetIds = array_values(array_intersect_key($permissionMap, array_flip($permSlugs)));

            if (! $existing || $role->slug === Role::ADMIN_SLUG) {
                $role->permissions()->sync($targetIds);
            } else {
                // Tambahkan permission modul baru pada role bawaan tanpa menghapus penyesuaian manual
                $role->permissions()->syncWithoutDetaching($targetIds);
            }

            if ($role->slug === Role::ADMIN_SLUG) {
                $adminRole = $role;
            }
        }

        // Beri role Administrator pada akun Snipe-IT yang sudah ada (mis. Firdwiar) bila belum punya role Toolkit
        if ($adminRole) {
            $snipeAdmin = User::query()
                ->whereNull('deleted_at')
                ->whereRaw('LOWER(username) = ?', ['firdwiar'])
                ->first();

            if ($snipeAdmin && ! $snipeAdmin->userRole()->exists()) {
                $snipeAdmin->assignRole($adminRole);
            }
        }

        // Buat akun Administrator awal hanya jika belum ada satupun pengguna aktif di tabel bersama users
        if ($adminRole && ! User::query()->whereNull('deleted_at')->exists()) {
            $itDept = Department::query()->where('name', 'like', '%(IT)%')->first();
            $serverLoc = Location::query()->where('name', 'Ruang Server')->first();

            User::query()->create([
                'name' => 'Administrator',
                'username' => 'admin',
                'email' => null,
                'password' => 'password',
                'role_id' => $adminRole->id,
                'department_id' => $itDept?->id,
                'location_id' => $serverLoc?->id,
                'job_title' => 'System Administrator',
                'is_active' => true,
            ]);
        }
    }
}
