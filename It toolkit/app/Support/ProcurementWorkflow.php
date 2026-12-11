<?php

namespace App\Support;

use App\Models\ProcurementActivity;
use App\Models\ProcurementNotification;
use App\Models\PurchaseRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;

class ProcurementWorkflow
{
    /**
     * Sinkronkan daftar item PR dan hitung ulang total estimasi.
     *
     * @param  array<int, array{item_name: string, specification?: ?string, quantity: int|string, unit: string, estimated_unit_price: float|int|string}>  $items
     */
    public function syncItems(PurchaseRequest $purchaseRequest, array $items): float
    {
        $purchaseRequest->items()->delete();

        $itemsTotal = 0.0;
        $shippingTotal = 0.0;
        foreach ($items as $item) {
            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $unitPrice = max(0, (float) ($item['estimated_unit_price'] ?? 0));
            $itemShipping = max(0, (float) ($item['shipping_cost'] ?? 0));
            $subtotal = round($quantity * $unitPrice, 2);
            $itemsTotal += $subtotal;
            $shippingTotal += $itemShipping;

            $purchaseRequest->items()->create([
                'item_name' => trim((string) $item['item_name']),
                'specification' => isset($item['specification']) && trim((string) $item['specification']) !== ''
                    ? trim((string) $item['specification'])
                    : null,
                'platform_name' => isset($item['platform_name']) && trim((string) $item['platform_name']) !== ''
                    ? trim((string) $item['platform_name'])
                    : null,
                'quantity' => $quantity,
                'unit' => trim((string) ($item['unit'] ?: 'unit')),
                'estimated_unit_price' => $unitPrice,
                'shipping_cost' => round($itemShipping, 2),
                'subtotal' => $subtotal,
            ]);
        }

        $shippingTotal = round($shippingTotal, 2);
        $otherFees = max(0, (float) ($purchaseRequest->other_fees ?? 0));
        $discount = max(0, (float) ($purchaseRequest->discount_amount ?? 0));
        $grandTotal = max(0, round($itemsTotal + $shippingTotal + $otherFees - $discount, 2));

        $purchaseRequest->forceFill([
            'shipping_cost' => $shippingTotal,
            'estimated_total' => $grandTotal,
        ])->save();

        return $grandTotal;
    }

    /**
     * Catat log aktivitas khusus modul Procurement (terpisah dari audit_logs sistem).
     */
    public function recordActivity(
        PurchaseRequest $purchaseRequest,
        ?User $actor,
        string $action,
        string $summary,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?string $notes = null,
    ): ProcurementActivity {
        return ProcurementActivity::query()->create([
            'purchase_request_id' => $purchaseRequest->id,
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'Sistem',
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'summary' => $summary,
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Kirim notifikasi ke seluruh pengguna aktif yang memiliki izin tertentu.
     */
    public function notifyPermissionHolders(
        PurchaseRequest $purchaseRequest,
        string $permissionSlug,
        string $type,
        string $title,
        string $message,
        ?int $excludeUserId = null,
    ): void {
        $recipients = $this->activeUsersWithPermission($permissionSlug);

        // Jika excludeUserId membuat daftar kosong (mis. Admin menguji alur sendiri),
        // tetap kirim ke pemegang izin agar alur persetujuan/notifikasi dapat diuji.
        $filtered = $excludeUserId !== null
            ? $recipients->reject(fn (User $u): bool => (int) $u->id === $excludeUserId)
            : $recipients;

        $targets = $filtered->isNotEmpty() ? $filtered : $recipients;

        foreach ($targets as $recipient) {
            $this->notifyUser($recipient->id, $purchaseRequest, $type, $title, $message);
        }
    }

    /**
     * Kirim notifikasi ke satu pengguna tertentu (misalnya pemohon PR).
     */
    public function notifyUser(
        ?int $userId,
        PurchaseRequest $purchaseRequest,
        string $type,
        string $title,
        string $message,
    ): void {
        if (! $userId) {
            return;
        }

        ProcurementNotification::query()->create([
            'user_id' => $userId,
            'purchase_request_id' => $purchaseRequest->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'created_at' => now(),
        ]);
    }

    /**
     * @return Collection<int, User>
     */
    private function activeUsersWithPermission(string $permissionSlug): Collection
    {
        return User::query()
            ->active()
            ->whereHas('role', function ($roleQuery) use ($permissionSlug): void {
                $roleQuery->where('slug', Role::ADMIN_SLUG)
                    ->orWhereHas('permissions', function ($permQuery) use ($permissionSlug): void {
                        $permQuery->where('slug', $permissionSlug);
                    });
            })
            ->get();
    }
}
