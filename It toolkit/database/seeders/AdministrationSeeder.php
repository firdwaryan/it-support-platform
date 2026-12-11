<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Department;
use App\Models\Location;
use Illuminate\Database\Seeder;

class AdministrationSeeder extends Seeder
{
    /**
     * Seed master data bersama (Perusahaan, Departemen & Lokasi) secara idempoten.
     * Menggunakan tabel bersama `companies`, `departments`, dan `locations` di `it_platform`.
     */
    public function run(): void
    {
        if (! Company::query()->exists()) {
            Company::query()->create(['name' => 'PT. Bali Maya Permai']);
        }

        $departments = [
            ['name' => 'Gudang / Warehouse', 'notes' => 'Pengelolaan stok, penerimaan, dan distribusi barang.'],
            ['name' => 'Marketing', 'notes' => 'Pemasaran, promosi, dan pengembangan merek.'],
            ['name' => 'Sales', 'notes' => 'Penjualan dan pengelolaan pelanggan.'],
            ['name' => 'Information Technology (IT)', 'notes' => 'Dukungan teknis, infrastruktur, dan pengelolaan sistem informasi.'],
            ['name' => 'Purchasing', 'notes' => 'Pengadaan barang, jasa, dan manajemen vendor.'],
            ['name' => 'Export & Import (EXIM)', 'notes' => 'Ekspor, impor, dan kepabeanan.'],
            ['name' => 'Food Service', 'notes' => 'Layanan dan operasional Food Service.'],
            ['name' => 'Tax', 'notes' => 'Perpajakan dan kepatuhan fiskal.'],
            ['name' => 'Cost Control', 'notes' => 'Pengendalian biaya dan efisiensi anggaran.'],
            ['name' => 'Finance', 'notes' => 'Pengelolaan keuangan, kas, dan pembayaran.'],
            ['name' => 'Collector', 'notes' => 'Penagihan dan pengelolaan piutang.'],
            ['name' => 'Accounting', 'notes' => 'Pembukuan dan pelaporan akuntansi.'],
            ['name' => 'New Product Development (NPD)', 'notes' => 'New Product Development dan riset produk.'],
            ['name' => 'Human Resources (HR)', 'notes' => 'Pengelolaan SDM, onboarding, dan offboarding karyawan.'],
            ['name' => 'General Affairs (GA)', 'notes' => 'General Affairs, fasilitas kantor, dan aset umum.'],
            ['name' => 'Direktur', 'notes' => 'Jajaran direksi dan pimpinan perusahaan.'],
            ['name' => 'Sekretaris', 'notes' => 'Kesekretariatan dan dukungan administrasi direksi.'],
            ['name' => 'Analyst', 'notes' => 'Analisis data dan pelaporan bisnis.'],
        ];

        foreach ($departments as $department) {
            Department::query()->firstOrCreate(
                ['name' => $department['name']],
                ['notes' => $department['notes']]
            );
        }

        $locations = [
            ['name' => 'Lantai 1', 'notes' => null],
            ['name' => 'Lantai 2', 'notes' => null],
            ['name' => 'Lantai 3', 'notes' => null],
            ['name' => 'Lantai 4', 'notes' => null],
            ['name' => 'Gudang Lantai 1', 'notes' => null],
            ['name' => 'Gudang Lantai 2', 'notes' => null],
            ['name' => 'Gudang Lantai 3', 'notes' => null],
            ['name' => 'Warehouse', 'notes' => null],
            ['name' => 'Gudang IT', 'notes' => null],
            ['name' => 'Ruang Server', 'notes' => 'Lokasi utama perangkat jaringan dan server.'],
            ['name' => 'Pos / Area Luar', 'notes' => null],
        ];

        foreach ($locations as $location) {
            Location::query()->firstOrCreate(
                ['name' => $location['name']],
                ['notes' => $location['notes']]
            );
        }
    }
}
