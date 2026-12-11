<?php

namespace Database\Seeders;

use App\Models\ActivityReport;
use App\Models\Department;
use App\Models\Location;
use App\Models\ProcurementHandover;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ImportRealCompanyDataSeeder extends Seeder
{
    public function run(): void
    {
        $defaultUser = User::query()->orderBy('id')->first();
        $defaultUserId = $defaultUser?->id;
        $defaultUserName = $defaultUser?->name ?? 'IT Support';

        $departments = Department::query()->get();
        $locations = Location::query()->get();

        $nkCount = $this->seedProcurementNk($defaultUserId, $defaultUserName, $departments, $locations);
        $actCount = $this->seedActivityReports2026($defaultUserId, $departments, $locations);

        $this->command?->info("ImportRealCompanyDataSeeder selesai: {$nkCount['prs']} NK ({$nkCount['items']} item, {$nkCount['handovers']} BAST), {$actCount} laporan aktivitas 2026.");
    }

    /**
     * @return array{prs: int, items: int, handovers: int}
     */
    private function seedProcurementNk(?int $defaultUserId, string $defaultUserName, $departments, $locations): array
    {
        $path = database_path('seeders/data/real_procurement_nk.json');
        if (! File::exists($path)) {
            return ['prs' => 0, 'items' => 0, 'handovers' => 0];
        }

        $rows = json_decode(File::get($path), true) ?? [];
        $grouped = [];
        foreach ($rows as $row) {
            $nk = trim((string) ($row['nomor_nk'] ?? ''));
            if ($nk === '') {
                continue;
            }
            $grouped[$nk][] = $row;
        }

        $prCount = 0;
        $itemCount = 0;
        $handoverCount = 0;
        $nkIndex = 0;

        foreach ($grouped as $nkNumber => $items) {
            $nkIndex++;
            $first = $items[0];
            $createdDate = $this->parseDate($first['tanggal_pembuatan'] ?? null) ?? Carbon::create(2025, 1, 1);
            $receivedDate = $this->parseDate($first['tanggal_terima'] ?? null) ?? $createdDate->copy()->addDays(5);

            $divisiRaw = trim((string) ($first['divisi'] ?? 'IT'));
            $department = $this->resolveDepartment($divisiRaw, $departments);
            $location = $this->resolveLocation($divisiRaw, $locations);

            $totalHarga = 0.0;
            $totalOngkir = 0.0;
            $allItemNames = [];
            $allNotes = [];

            foreach ($items as $item) {
                $qty = max(1, (int) round((float) ($item['jumlah'] ?? 1)));
                $harga = (float) ($item['harga'] ?? 0);
                $ongkir = (float) ($item['ongkir'] ?? 0);
                // Di sheet NK perusahaan, kolom HARGA adalah total harga baris; hitung harga satuan untuk tabel item.
                $totalHarga += $harga;
                $totalOngkir += $ongkir;
                $allItemNames[] = trim((string) ($item['permintaan'] ?? 'Item Pengadaan'));
                if (! empty($item['keterangan'])) {
                    $allNotes[] = trim((string) $item['keterangan']);
                }
            }

            $grandTotal = $totalHarga + $totalOngkir;
            $title = count($allItemNames) === 1
                ? Str::limit($allItemNames[0], 180)
                : Str::limit($allItemNames[0].' (+'.(count($allItemNames) - 1).' item lainnya)', 180);

            $penerima = trim((string) ($first['penerima'] ?? '')) ?: $defaultUserName;
            $category = $this->inferProcurementCategory(implode(' ', $allItemNames));

            $pr = PurchaseRequest::updateOrCreate(
                ['pr_number' => $nkNumber],
                [
                    'title' => $title,
                    'category' => $category,
                    'priority' => 'normal',
                    'status' => PurchaseRequest::STATUS_COMPLETED,
                    'requester_id' => $defaultUserId,
                    'requester_name' => $penerima,
                    'department_id' => $department?->id,
                    'location_id' => $location?->id,
                    'needed_by' => $createdDate->toDateString(),
                    'justification' => implode('; ', array_unique($allNotes)) ?: ('Pengadaan '.$divisiRaw.' ('.$nkNumber.')'),
                    'currency' => 'IDR',
                    'estimated_total' => $grandTotal,
                    'actual_total' => $grandTotal,
                    'approved_by' => $defaultUserId,
                    'approved_by_name' => $defaultUserName,
                    'approved_at' => $createdDate,
                    'approval_notes' => 'Disetujui (Import Nota Konsep)',
                    'po_number' => $nkNumber,
                    'ordered_at' => $createdDate,
                    'expected_delivery_date' => $receivedDate->toDateString(),
                    'received_at' => $receivedDate,
                    'purchasing_notes' => implode('; ', array_unique($allNotes)) ?: null,
                ]
            );

            $pr->timestamps = false;
            $pr->created_at = $createdDate;
            $pr->updated_at = $receivedDate;
            $pr->saveQuietly();
            $prCount++;

            // Rebuild line items idempotently for this NK
            $pr->items()->delete();
            foreach ($items as $item) {
                $qty = max(1, (int) round((float) ($item['jumlah'] ?? 1)));
                $lineTotal = (float) ($item['harga'] ?? 0);
                $ongkir = (float) ($item['ongkir'] ?? 0);
                $unitPrice = $qty > 0 ? round($lineTotal / $qty, 2) : $lineTotal;

                $specParts = [];
                if (! empty($item['keterangan'])) {
                    $specParts[] = trim((string) $item['keterangan']);
                }
                if ($ongkir > 0) {
                    $specParts[] = 'Ongkir: Rp '.number_format($ongkir, 0, ',', '.');
                }

                PurchaseRequestItem::create([
                    'purchase_request_id' => $pr->id,
                    'item_name' => Str::limit(trim((string) ($item['permintaan'] ?? 'Item')), 250),
                    'specification' => $specParts !== [] ? implode(' | ', $specParts) : null,
                    'quantity' => $qty,
                    'unit' => 'unit',
                    'estimated_unit_price' => $unitPrice,
                    'subtotal' => $lineTotal,
                ]);
                $itemCount++;
            }

            $handoverCode = 'BAST-NK-'.str_pad((string) $nkIndex, 3, '0', STR_PAD_LEFT);
            $summaryLines = collect($items)->map(function (array $item): string {
                $qty = max(1, (int) round((float) ($item['jumlah'] ?? 1)));
                return $qty.'x '.trim((string) ($item['permintaan'] ?? 'Item'));
            })->implode('; ');

            $handover = ProcurementHandover::updateOrCreate(
                ['handover_code' => $handoverCode],
                [
                    'purchase_request_id' => $pr->id,
                    'handover_date' => $receivedDate->toDateString(),
                    'recipient_name' => $penerima,
                    'recipient_title' => $divisiRaw,
                    'department_id' => $department?->id,
                    'location_id' => $location?->id,
                    'handed_over_by' => $defaultUserId,
                    'handed_over_by_name' => $defaultUserName,
                    'items_summary' => $summaryLines,
                    'condition_notes' => implode('; ', array_unique($allNotes)) ?: 'Diterima lengkap sesuai Nota Konsep '.$nkNumber,
                ]
            );
            $handover->timestamps = false;
            $handover->created_at = $receivedDate;
            $handover->updated_at = $receivedDate;
            $handover->saveQuietly();
            $handoverCount++;
        }

        return ['prs' => $prCount, 'items' => $itemCount, 'handovers' => $handoverCount];
    }

    private function seedActivityReports2026(?int $defaultUserId, $departments, $locations): int
    {
        $path = database_path('seeders/data/real_activity_2026.json');
        if (! File::exists($path)) {
            return 0;
        }

        $rows = json_decode(File::get($path), true) ?? [];
        $sheetMonthMap = [
            'FEBRUARY' => 2,
            'MARCH' => 3,
            'APRIL' => 4,
            'MEI' => 5,
            'JUNI' => 6,
            'JULI' => 7,
            'AGUSTUS' => 8,
            'SEPTEMBER' => 9,
            'OKTOBER' => 10,
            'NOVEMBER' => 11,
            'DESEMBER' => 12,
        ];

        $count = 0;
        $perMonthSeq = [];

        foreach ($rows as $row) {
            $sheet = strtoupper(trim((string) ($row['sheet'] ?? 'FEBRUARY')));
            $monthNum = $sheetMonthMap[$sheet] ?? 2;
            $perMonthSeq[$monthNum] = ($perMonthSeq[$monthNum] ?? 0) + 1;

            $code = sprintf('ACT-2026-%02d-%04d', $monthNum, $perMonthSeq[$monthNum]);
            $fallbackDate = Carbon::create(2026, $monthNum, 1);
            $activityDate = $this->parseDate($row['tanggal'] ?? null) ?? $fallbackDate;

            $jenis = trim((string) ($row['jenis_masalah'] ?? ''));
            $kendala = trim((string) ($row['kendala'] ?? ''));
            $solusi = trim((string) ($row['solusi'] ?? ''));
            $lokasiRaw = trim((string) ($row['lokasi'] ?? ''));
            $userRaw = trim((string) ($row['nama_user'] ?? ''));
            $progressRaw = trim((string) ($row['progress'] ?? ''));

            $category = $this->inferActivityCategory($jenis, $kendala, $solusi);
            $status = $this->inferActivityStatus($progressRaw);
            $department = $this->resolveDepartment($lokasiRaw.' '.$userRaw, $departments);
            $location = $this->resolveLocation($lokasiRaw, $locations);

            $title = $kendala !== '' ? Str::limit($kendala, 160) : ($jenis !== '' ? $jenis : 'Aktivitas IT Support');
            $descParts = [];
            if ($jenis !== '') {
                $descParts[] = 'Kategori Asal: '.$jenis;
            }
            if ($lokasiRaw !== '') {
                $descParts[] = 'Lokasi/Area: '.$lokasiRaw;
            }
            if ($kendala !== '') {
                $descParts[] = $kendala;
            }

            $resolutionText = $solusi !== '' ? $solusi : null;
            if ($status !== 'completed' && $progressRaw !== '') {
                $resolutionText = trim(($resolutionText ? $resolutionText.' — ' : '').'Status lapangan: '.$progressRaw);
            }

            $report = ActivityReport::updateOrCreate(
                ['activity_code' => $code],
                [
                    'activity_date' => $activityDate->toDateString(),
                    'title' => $title,
                    'category' => $category,
                    'department_id' => $department?->id,
                    'location_id' => $location?->id,
                    'requester_name' => $userRaw !== '' ? Str::limit($userRaw, 120) : '-',
                    'technician_id' => $defaultUserId,
                    'status' => $status,
                    'description' => implode(' | ', $descParts),
                    'resolution' => $resolutionText,
                ]
            );

            $report->timestamps = false;
            $report->created_at = $activityDate;
            $report->updated_at = $activityDate;
            $report->saveQuietly();
            $count++;
        }

        return $count;
    }

    private function parseDate(?string $raw): ?Carbon
    {
        if ($raw === null) {
            return null;
        }
        $clean = trim($raw);
        if ($clean === '' || $clean === '-') {
            return null;
        }

        $indoMonths = [
            'januari' => 'January', 'februari' => 'February', 'maret' => 'March',
            'april' => 'April', 'mei' => 'May', 'juni' => 'June',
            'juli' => 'July', 'agustus' => 'August', 'september' => 'September',
            'oktober' => 'October', 'november' => 'November', 'desember' => 'December',
        ];
        $cleanLower = strtr(strtolower($clean), $indoMonths);

        try {
            $parsed = Carbon::parse($cleanLower);
            if ($parsed->year >= 2020 && $parsed->year <= 2030) {
                return $parsed;
            }
        } catch (\Throwable) {
            // ignore unparseable strings
        }

        return null;
    }

    private function resolveDepartment(string $raw, $departments): ?Department
    {
        $upper = strtoupper(trim($raw));
        $aliases = [
            'ACC' => 'Accounting',
            'NSM' => 'Sales',
            'IT BALI' => 'Information Technology (IT)',
            'QUALITY ( BALI )' => 'Information Technology (IT)',
            'NAGA MAS' => 'Gudang / Warehouse',
            'HRGA' => 'Human Resources (HR)',
            'EXIM' => 'Export & Import (EXIM)',
            'COST CONTROL' => 'Cost Control',
            'COLLECTOR' => 'Collector',
            'DIREKTUR' => 'Direktur',
            'SEKRETARIS' => 'Sekretaris',
            'ANALYST' => 'Analyst',
            'PURCHASING' => 'Purchasing',
            'MARKETING' => 'Marketing',
            'FINANCE' => 'Finance',
            'SALES' => 'Sales',
            'TAX' => 'Tax',
            'IT' => 'Information Technology (IT)',
        ];

        $targetName = $aliases[$upper] ?? null;
        if ($targetName !== null) {
            $found = $departments->first(fn (Department $d): bool => strcasecmp($d->name, $targetName) === 0);
            if ($found) {
                return $found;
            }
        }

        return $departments->first(function (Department $d) use ($upper): bool {
            return $upper !== '' && (str_contains(strtoupper($d->name), $upper) || str_contains($upper, strtoupper($d->name)));
        });
    }

    private function resolveLocation(string $raw, $locations): ?Location
    {
        $lower = strtolower(trim($raw));
        if ($lower === '') {
            return null;
        }

        if (preg_match('/(?:lt|lantai)\s*([1-4])/i', $lower, $m)) {
            $target = 'Lantai '.$m[1];
            return $locations->first(fn (Location $l): bool => strcasecmp($l->name, $target) === 0);
        }

        if (str_contains($lower, 'server')) {
            return $locations->first(fn (Location $l): bool => stripos($l->name, 'Server') !== false);
        }

        if (str_contains($lower, 'gudang') || str_contains($lower, 'naga mas') || str_contains($lower, 'warehouse')) {
            return $locations->first(fn (Location $l): bool => stripos($l->name, 'Warehouse') !== false || stripos($l->name, 'Gudang') !== false);
        }

        return $locations->first(fn (Location $l): bool => str_contains($lower, strtolower($l->name)));
    }

    private function inferProcurementCategory(string $text): string
    {
        $lower = strtolower($text);
        if (preg_match('/(mikrotik|router|switch|unifi|access point|kabel lan|rj45|utp|wifi)/', $lower)) {
            return 'network';
        }
        if (preg_match('/(windows|office|eset|antivirus|lisensi|license|nitro|software)/', $lower)) {
            return 'software';
        }
        if (preg_match('/(tinta|toner|cartridge|catridge|ribbon|kertas|baterai|thermal)/', $lower)) {
            return 'consumable';
        }
        if (preg_match('/(mouse|keyboard|webcam|headset|converter|adapter|usb|flashdisk|tas|speaker|cable|kabel)/', $lower)) {
            return 'peripheral';
        }
        if (preg_match('/(jasa|service|perbaikan|pasang|instalasi)/', $lower)) {
            return 'service';
        }

        return 'hardware';
    }

    private function inferActivityCategory(string $jenis, string $kendala, string $solusi): string
    {
        $combined = strtolower($jenis.' '.$kendala.' '.$solusi);
        if (preg_match('/(network|internet|wifi|nas|lan|ip|mikrotik|router|ping|vlan)/', strtolower($jenis).' '.$combined)) {
            return 'network';
        }
        if (preg_match('/(install|instalasi|setup|migrasi|email|outlook|thunderbird)/', $combined)) {
            return 'installation';
        }
        if (preg_match('/(maintenance|perawatan|pembersihan|cek rutin|backup)/', $combined)) {
            return 'maintenance';
        }
        if (preg_match('/(onboarding|offboarding|karyawan baru|resign)/', $combined)) {
            return 'onboarding';
        }

        return 'troubleshooting';
    }

    private function inferActivityStatus(string $progress): string
    {
        $lower = strtolower(trim($progress));
        if ($lower === '' || str_contains($lower, 'pending') || str_contains($lower, 'belum') || str_contains($lower, 'hold') || str_contains($lower, 'menungu') || str_contains($lower, 'menunggu')) {
            return 'pending';
        }
        if (str_contains($lower, 'proses')) {
            return 'in_progress';
        }
        if (str_contains($lower, 'selesai') || str_contains($lower, 'selesal')) {
            return 'completed';
        }

        return 'completed';
    }
}
