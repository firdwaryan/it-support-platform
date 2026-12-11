<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PurchaseRequest extends Model
{
    protected $table = 'tk_purchase_requests';
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_REVISION = 'revision';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_ORDERED = 'ordered';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Label status pengadaan (Bahasa Indonesia yang ringkas & mudah dipahami).
     *
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_SUBMITTED => 'Menunggu Persetujuan',
        self::STATUS_REVISION => 'Perlu Revisi',
        self::STATUS_APPROVED => 'Disetujui Supervisor',
        self::STATUS_REJECTED => 'Ditolak',
        self::STATUS_ORDERED => 'Proses Pembelian (PO)',
        self::STATUS_RECEIVED => 'Barang Diterima',
        self::STATUS_COMPLETED => 'Selesai',
        self::STATUS_CANCELLED => 'Dibatalkan',
    ];

    /**
     * Kategori pengadaan IT.
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'hardware' => 'Perangkat Keras (PC / Laptop / Server)',
        'peripheral' => 'Periferal & Aksesoris',
        'network' => 'Perangkat Jaringan',
        'software' => 'Lisensi & Software',
        'consumable' => 'Habis Pakai (Toner / Kabel / Baterai)',
        'service' => 'Jasa & Pemeliharaan IT',
    ];

    /**
     * Tingkat prioritas kebutuhan.
     *
     * @var array<string, string>
     */
    public const PRIORITIES = [
        'low' => 'Rendah',
        'normal' => 'Standar',
        'high' => 'Tinggi',
        'urgent' => 'Mendesak',
    ];

    /**
     * Metode pembayaran yang didukung bagian Finance.
     *
     * @var array<string, string>
     */
    public const PAYMENT_METHODS = [
        'transfer' => 'Transfer Bank Perusahaan',
        'invoice_termin' => 'Termin / Invoice Vendor',
        'credit_card' => 'Kartu Kredit / Virtual Card Kantor',
        'petty_cash' => 'Petty Cash / Tunai',
        'reimburse' => 'Reimburse Karyawan',
        'cod' => 'COD (Bayar di Tempat)',
    ];

    /**
     * Simbol mata uang untuk tampilan ringkas.
     *
     * @var array<string, string>
     */
    public const CURRENCY_SYMBOLS = [
        'IDR' => 'Rp',
        'USD' => '$',
        'SGD' => 'S$',
        'MYR' => 'RM',
        'EUR' => '€',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'pr_number',
        'title',
        'category',
        'priority',
        'status',
        'requester_id',
        'requester_name',
        'department_id',
        'location_id',
        'needed_by',
        'justification',
        'currency',
        'payment_method',
        'estimated_total',
        'shipping_cost',
        'other_fees',
        'discount_amount',
        'approved_by',
        'approved_by_name',
        'approved_at',
        'approval_notes',
        'supplier_id',
        'vendor_name',
        'vendor_contact',
        'po_number',
        'actual_total',
        'ordered_at',
        'expected_delivery_date',
        'received_at',
        'purchasing_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'needed_by' => 'date',
            'estimated_total' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'other_fees' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'actual_total' => 'decimal:2',
            'approved_at' => 'datetime',
            'ordered_at' => 'date',
            'expected_delivery_date' => 'date',
            'received_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return HasMany<PurchaseRequestItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<ProcurementActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(ProcurementActivity::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @return HasMany<ProcurementNotification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(ProcurementNotification::class);
    }

    /**
     * @return HasMany<ProcurementHandover, $this>
     */
    public function handovers(): HasMany
    {
        return $this->hasMany(ProcurementHandover::class)->orderByDesc('handover_date')->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            self::STATUS_COMPLETED, self::STATUS_RECEIVED, self::STATUS_APPROVED => 'available',
            self::STATUS_SUBMITTED, self::STATUS_REVISION, self::STATUS_ORDERED => 'unconfigured',
            self::STATUS_REJECTED => 'danger',
            default => 'neutral',
        };
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? ucfirst($this->priority);
    }

    /**
     * Prioritaskan nama akun pengguna terbaru bila masih ada; fallback ke snapshot saat PR dibuat.
     */
    public function requesterDisplayName(): string
    {
        return $this->requester?->name ?: $this->requester_name;
    }

    public function approverDisplayName(): string
    {
        return $this->approver?->name ?: ($this->approved_by_name ?? 'Supervisor IT');
    }

    public function canBeEditedBy(?User $user): bool
    {
        if (! $user || ! in_array($this->status, [self::STATUS_DRAFT, self::STATUS_REVISION], true)) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        return $user->hasPermission('procurement.create') && (int) $this->requester_id === (int) $user->id;
    }

    public function canBeSubmittedBy(?User $user): bool
    {
        return $this->canBeEditedBy($user);
    }

    public function canBeDeletedBy(?User $user): bool
    {
        if (! $user || $this->status !== self::STATUS_DRAFT) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        return $user->hasPermission('procurement.create') && (int) $this->requester_id === (int) $user->id;
    }

    public function canBeCancelledBy(?User $user): bool
    {
        if (! $user || ! in_array($this->status, [self::STATUS_DRAFT, self::STATUS_SUBMITTED, self::STATUS_REVISION], true)) {
            return false;
        }

        if ($user->isAdministrator() || $user->hasPermission('procurement.approve')) {
            return true;
        }

        return $user->hasPermission('procurement.create') && (int) $this->requester_id === (int) $user->id;
    }

    public function canBeReviewedBy(?User $user): bool
    {
        return $user !== null
            && $this->status === self::STATUS_SUBMITTED
            && $user->hasPermission('procurement.approve');
    }

    public function canBeProcessedBy(?User $user): bool
    {
        return $user !== null
            && in_array($this->status, [self::STATUS_APPROVED, self::STATUS_ORDERED, self::STATUS_RECEIVED], true)
            && $user->hasPermission('procurement.process');
    }

    public function formatMoney(float|string|null $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        $currency = $this->currency ?: 'IDR';
        $symbol = self::CURRENCY_SYMBOLS[$currency] ?? $currency;
        $value = (float) $amount;

        if ($currency === 'IDR') {
            return $symbol.' '.number_format($value, 0, ',', '.');
        }

        return $symbol.' '.number_format($value, 2, '.', ',');
    }

    /**
     * Buat nomor PR unik menggunakan prefix dari konfigurasi perusahaan (prefix_pr).
     */
    public static function generateNumber(?Carbon $date = null): string
    {
        $prefix = AppSetting::getValue('prefix_pr', 'PR-IT-') ?? 'PR-IT-';
        $prefix = trim($prefix);
        if ($prefix === '') {
            $prefix = 'PR-IT-';
        }
        if (! str_ends_with($prefix, '-')) {
            $prefix .= '-';
        }

        $period = ($date ?? now())->format('Ym');
        $base = $prefix.$period.'-';

        $latest = static::query()
            ->where('pr_number', 'like', $base.'%')
            ->orderByDesc('pr_number')
            ->value('pr_number');

        $nextSequence = 1;
        if (is_string($latest)) {
            $suffix = substr($latest, strlen($base));
            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        $candidate = $base.str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
        while (static::query()->where('pr_number', $candidate)->exists()) {
            $nextSequence++;
            $candidate = $base.str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * @param  Builder<PurchaseRequest>  $query
     * @param  array{status?: ?string, category?: ?string, priority?: ?string, department_id?: int|string|null, q?: ?string}  $filters
     * @return Builder<PurchaseRequest>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['status']) && array_key_exists($filters['status'], self::STATUSES)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['category']) && array_key_exists($filters['category'], self::CATEGORIES)) {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['priority']) && array_key_exists($filters['priority'], self::PRIORITIES)) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['department_id']) && (int) $filters['department_id'] > 0) {
            $query->where('department_id', (int) $filters['department_id']);
        }

        if (! empty($filters['q'])) {
            $term = '%'.trim((string) $filters['q']).'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('pr_number', 'like', $term)
                    ->orWhere('title', 'like', $term)
                    ->orWhere('requester_name', 'like', $term)
                    ->orWhere('vendor_name', 'like', $term)
                    ->orWhere('po_number', 'like', $term)
                    ->orWhere('justification', 'like', $term)
                    ->orWhereHas('requester', fn (Builder $u) => $u->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)->orWhere('username', 'like', $term))
                    ->orWhereHas('department', fn (Builder $d) => $d->where('name', 'like', $term))
                    ->orWhereHas('location', fn (Builder $l) => $l->where('name', 'like', $term));
            });
        }

        return $query;
    }
}
