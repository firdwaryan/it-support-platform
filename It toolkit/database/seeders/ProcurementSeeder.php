<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Location;
use App\Models\ProcurementActivity;
use App\Models\ProcurementHandover;
use App\Models\ProcurementNotification;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProcurementSeeder extends Seeder
{
    /**
     * Seed contoh data Purchase Request yang realistis dan idempoten.
     */
    public function run(): void
    {
        $admin = User::query()->whereNull('deleted_at')->orderBy('id')->first();
        $itDept = Department::query()->where('name', 'like', '%(IT)%')->first();
        $finDept = Department::query()->where('name', 'Finance')->first() ?? $itDept;
        $hqLocation = Location::query()->where('name', 'Ruang Server')->first() ?? Location::query()->first();

        $samples = [
            [
                'pr_number' => 'PR-IT-202612-001',
                'title' => 'Upgrade SSD NVMe 1TB untuk Workstation Operasional',
                'category' => 'hardware',
                'priority' => 'normal',
                'status' => PurchaseRequest::STATUS_COMPLETED,
                'requester_id' => $admin?->id,
                'requester_name' => $admin?->name ?? 'Administrator',
                'department_id' => $itDept?->id,
                'location_id' => $hqLocation?->id,
                'needed_by' => '2026-12-05',
                'justification' => 'Mengganti HDD lama yang lambat pada 2 workstation layanan operasional agar waktu booting dan respon aplikasi stabil.',
                'currency' => 'IDR',
                'approved_by' => $admin?->id,
                'approved_by_name' => $admin?->name ?? 'Supervisor IT',
                'approved_at' => now()->subDays(6),
                'approval_notes' => 'Disetujui sesuai anggaran pemeliharaan perangkat Q4.',
                'vendor_name' => 'PT Mitra Solusi Komputasi',
                'vendor_contact' => 'sales@mitrasolusi.local / 021-5550192',
                'po_number' => 'PO-2026-1204',
                'actual_total' => 2350000,
                'ordered_at' => '2026-12-03',
                'expected_delivery_date' => '2026-12-05',
                'received_at' => '2026-12-05',
                'purchasing_notes' => 'Barang diterima lengkap dengan garansi resmi 3 tahun, unit sudah diserahkan ke tim IT Support.',
                'items' => [
                    [
                        'item_name' => 'SSD NVMe M.2 1TB Gen4',
                        'specification' => 'Form factor 2280, garansi resmi 3 tahun',
                        'quantity' => 2,
                        'unit' => 'unit',
                        'estimated_unit_price' => 1150000,
                    ],
                    [
                        'item_name' => 'USB-to-NVMe Cloning Enclosure',
                        'specification' => 'USB 3.2 Gen2 Type-C untuk migrasi data',
                        'quantity' => 1,
                        'unit' => 'unit',
                        'estimated_unit_price' => 150000,
                    ],
                ],
                'activities' => [
                    ['action' => 'created', 'from_status' => null, 'to_status' => 'draft', 'summary' => 'Membuat Purchase Request PR-IT-202612-001.', 'days_ago' => 7],
                    ['action' => 'submitted', 'from_status' => 'draft', 'to_status' => 'submitted', 'summary' => 'Mengajukan PR-IT-202612-001 untuk persetujuan Supervisor IT.', 'days_ago' => 7],
                    ['action' => 'approved', 'from_status' => 'submitted', 'to_status' => 'approved', 'summary' => 'Menyetujui Purchase Request PR-IT-202612-001.', 'notes' => 'Disetujui sesuai anggaran pemeliharaan perangkat Q4.', 'days_ago' => 6],
                    ['action' => 'po_updated', 'from_status' => 'approved', 'to_status' => 'ordered', 'summary' => 'Memproses PO-2026-1204 ke PT Mitra Solusi Komputasi.', 'days_ago' => 5],
                    ['action' => 'completed', 'from_status' => 'ordered', 'to_status' => 'completed', 'summary' => 'Barang diterima dan pengadaan PR-IT-202612-001 selesai.', 'days_ago' => 3],
                ],
            ],
            [
                'pr_number' => 'PR-IT-202612-002',
                'title' => 'Pengadaan Switch Managed 24-Port & Patch Cord Cat6a',
                'category' => 'network',
                'priority' => 'high',
                'status' => PurchaseRequest::STATUS_ORDERED,
                'requester_id' => $admin?->id,
                'requester_name' => $admin?->name ?? 'Administrator',
                'department_id' => $itDept?->id,
                'location_id' => $hqLocation?->id,
                'needed_by' => '2026-12-15',
                'justification' => 'Penggantian switch lantai 2 yang mulai mengalami port flapping dan penambahan jalur jaringan area kerja baru.',
                'currency' => 'IDR',
                'approved_by' => $admin?->id,
                'approved_by_name' => $admin?->name ?? 'Supervisor IT',
                'approved_at' => now()->subDays(2),
                'approval_notes' => 'Prioritaskan vendor dengan ketersediaan ready stock.',
                'vendor_name' => 'CV Jaringan Nusantara',
                'vendor_contact' => '0812-8000-4411',
                'po_number' => 'PO-2026-1211',
                'actual_total' => 4750000,
                'ordered_at' => '2026-12-08',
                'expected_delivery_date' => '2026-12-12',
                'received_at' => null,
                'purchasing_notes' => 'PO sudah dikirim ke vendor, estimasi pengiriman 3 hari kerja.',
                'items' => [
                    [
                        'item_name' => 'Switch Gigabit Managed 24-Port + 4 SFP',
                        'specification' => 'Rackmount 1U, mendukung VLAN & SNMP',
                        'quantity' => 1,
                        'unit' => 'unit',
                        'estimated_unit_price' => 4200000,
                    ],
                    [
                        'item_name' => 'Patch Cord UTP Cat6a 2 Meter',
                        'specification' => 'Factory molded, warna abu-abu',
                        'quantity' => 12,
                        'unit' => 'pcs',
                        'estimated_unit_price' => 50000,
                    ],
                ],
                'activities' => [
                    ['action' => 'created', 'from_status' => null, 'to_status' => 'draft', 'summary' => 'Membuat Purchase Request PR-IT-202612-002.', 'days_ago' => 3],
                    ['action' => 'submitted', 'from_status' => 'draft', 'to_status' => 'submitted', 'summary' => 'Mengajukan PR-IT-202612-002 untuk persetujuan Supervisor IT.', 'days_ago' => 3],
                    ['action' => 'approved', 'from_status' => 'submitted', 'to_status' => 'approved', 'summary' => 'Menyetujui Purchase Request PR-IT-202612-002.', 'days_ago' => 2],
                    ['action' => 'po_updated', 'from_status' => 'approved', 'to_status' => 'ordered', 'summary' => 'Memproses PO-2026-1211 ke CV Jaringan Nusantara.', 'days_ago' => 1],
                ],
            ],
            [
                'pr_number' => 'PR-IT-202612-003',
                'title' => 'Pengadaan 1 Unit Laptop Operasional & Lisensi Office Staf Finance',
                'category' => 'hardware',
                'priority' => 'high',
                'status' => PurchaseRequest::STATUS_SUBMITTED,
                'requester_id' => $admin?->id,
                'requester_name' => $admin?->name ?? 'Administrator',
                'department_id' => $finDept?->id,
                'location_id' => $hqLocation?->id,
                'needed_by' => '2026-12-20',
                'justification' => 'Kebutuhan perangkat kerja untuk karyawan baru bagian Finance yang mulai bergabung minggu depan.',
                'currency' => 'IDR',
                'approved_by' => null,
                'approved_by_name' => null,
                'approved_at' => null,
                'approval_notes' => null,
                'vendor_name' => null,
                'vendor_contact' => null,
                'po_number' => null,
                'actual_total' => null,
                'ordered_at' => null,
                'expected_delivery_date' => null,
                'received_at' => null,
                'purchasing_notes' => null,
                'items' => [
                    [
                        'item_name' => 'Laptop Bisnis 14" Core i5 / 16GB / 512GB SSD',
                        'specification' => 'Windows 11 Pro OEM, garansi onsite 3 tahun',
                        'quantity' => 1,
                        'unit' => 'unit',
                        'estimated_unit_price' => 12500000,
                    ],
                    [
                        'item_name' => 'Lisensi Microsoft Office Business Standard (1 Tahun)',
                        'specification' => 'Lisensi resmi komersial',
                        'quantity' => 1,
                        'unit' => 'lisensi',
                        'estimated_unit_price' => 1850000,
                    ],
                ],
                'activities' => [
                    ['action' => 'created', 'from_status' => null, 'to_status' => 'draft', 'summary' => 'Membuat Purchase Request PR-IT-202612-003.', 'days_ago' => 0],
                    ['action' => 'submitted', 'from_status' => 'draft', 'to_status' => 'submitted', 'summary' => 'Mengajukan PR-IT-202612-003 untuk persetujuan Supervisor IT.', 'days_ago' => 0],
                ],
                'seed_notification' => true,
            ],
        ];

        foreach ($samples as $sample) {
            if (PurchaseRequest::query()->where('pr_number', $sample['pr_number'])->exists()) {
                continue;
            }

            $items = $sample['items'];
            $activities = $sample['activities'];
            $seedNotif = (bool) ($sample['seed_notification'] ?? false);
            unset($sample['items'], $sample['activities'], $sample['seed_notification']);

            $estimatedTotal = 0.0;
            foreach ($items as $item) {
                $estimatedTotal += ((int) $item['quantity']) * ((float) $item['estimated_unit_price']);
            }
            $sample['estimated_total'] = round($estimatedTotal, 2);

            $pr = PurchaseRequest::query()->create($sample);

            foreach ($items as $item) {
                $qty = (int) $item['quantity'];
                $price = (float) $item['estimated_unit_price'];
                $pr->items()->create([
                    'item_name' => $item['item_name'],
                    'specification' => $item['specification'],
                    'quantity' => $qty,
                    'unit' => $item['unit'],
                    'estimated_unit_price' => $price,
                    'subtotal' => round($qty * $price, 2),
                ]);
            }

            foreach ($activities as $act) {
                ProcurementActivity::query()->create([
                    'purchase_request_id' => $pr->id,
                    'actor_id' => $admin?->id,
                    'actor_name' => $admin?->name ?? 'Administrator',
                    'action' => $act['action'],
                    'from_status' => $act['from_status'],
                    'to_status' => $act['to_status'],
                    'summary' => $act['summary'],
                    'notes' => $act['notes'] ?? null,
                    'created_at' => now()->subDays((int) $act['days_ago']),
                ]);
            }

            if ($seedNotif && $admin) {
                ProcurementNotification::query()->create([
                    'user_id' => $admin->id,
                    'purchase_request_id' => $pr->id,
                    'title' => "PR Baru Menunggu Persetujuan ({$pr->pr_number})",
                    'message' => "{$pr->requester_name} mengajukan \"{$pr->title}\" senilai {$pr->formatMoney($pr->estimated_total)}.",
                    'type' => 'approval_needed',
                    'created_at' => now(),
                ]);
            }
        }

        // Seed 1 contoh BAST Serah Terima idempoten untuk PR yang sudah selesai (PR-IT-202612-001)
        $completedPr = PurchaseRequest::query()->where('pr_number', 'PR-IT-202612-001')->first();
        if ($completedPr && ! ProcurementHandover::query()->where('handover_code', 'BAST-202612-001')->exists()) {
            ProcurementHandover::query()->create([
                'handover_code' => 'BAST-202612-001',
                'purchase_request_id' => $completedPr->id,
                'handover_date' => '2026-12-06',
                'recipient_name' => 'Tim Operasional IT',
                'recipient_title' => 'IT Support Engineer',
                'department_id' => $itDept?->id,
                'location_id' => $hqLocation?->id,
                'handed_over_by' => $admin?->id,
                'handed_over_by_name' => $admin?->name ?? 'Administrator',
                'items_summary' => "- SSD NVMe M.2 1TB Gen4 (2 unit)\n- USB-to-NVMe Cloning Enclosure (1 unit)",
                'condition_notes' => 'Barang baru tersegel, garansi resmi 3 tahun, lengkap beserta invoice.',
            ]);
        }
    }
}
