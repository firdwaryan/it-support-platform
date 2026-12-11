<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementHandover extends Model
{
    protected $table = 'tk_procurement_handovers';
    /**
     * Status PR yang diperbolehkan untuk dicatat serah terimanya.
     *
     * @var list<string>
     */
    public const ELIGIBLE_PR_STATUSES = [
        PurchaseRequest::STATUS_ORDERED,
        PurchaseRequest::STATUS_RECEIVED,
        PurchaseRequest::STATUS_COMPLETED,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'handover_code',
        'purchase_request_id',
        'handover_date',
        'recipient_name',
        'recipient_title',
        'department_id',
        'location_id',
        'handed_over_by',
        'handed_over_by_name',
        'items_summary',
        'condition_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'handover_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<PurchaseRequest, $this>
     */
    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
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
     * @return BelongsTo<User, $this>
     */
    public function handedOverBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    public function handedOverByDisplayName(): string
    {
        return $this->handedOverBy?->name ?: $this->handed_over_by_name;
    }

    /**
     * Buat kode BAST unik bulanan (contoh: BAST-202612-001).
     */
    public static function generateCode(?CarbonInterface $date = null): string
    {
        $period = ($date ?? now())->format('Ym');
        $prefix = "BAST-{$period}-";

        $latest = static::query()
            ->where('handover_code', 'like', $prefix.'%')
            ->orderByDesc('handover_code')
            ->value('handover_code');

        $next = 1;
        if (is_string($latest)) {
            $suffix = substr($latest, strlen($prefix));
            if (ctype_digit($suffix)) {
                $next = ((int) $suffix) + 1;
            }
        }

        do {
            $candidate = $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            $next++;
        } while (static::query()->where('handover_code', $candidate)->exists());

        return $candidate;
    }

    /**
     * @param  Builder<ProcurementHandover>  $query
     * @param  array{department_id?: int|string|null, month?: ?string, purchase_request_id?: int|string|null, q?: ?string}  $filters
     * @return Builder<ProcurementHandover>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['department_id']) && (int) $filters['department_id'] > 0) {
            $query->where('department_id', (int) $filters['department_id']);
        }

        if (! empty($filters['purchase_request_id']) && (int) $filters['purchase_request_id'] > 0) {
            $query->where('purchase_request_id', (int) $filters['purchase_request_id']);
        }

        if (! empty($filters['month']) && preg_match('/^\d{4}-\d{2}$/', (string) $filters['month'])) {
            [$year, $monthNum] = explode('-', (string) $filters['month']);
            $query->whereYear('handover_date', (int) $year)
                ->whereMonth('handover_date', (int) $monthNum);
        }

        if (! empty($filters['q'])) {
            $term = '%'.trim((string) $filters['q']).'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('handover_code', 'like', $term)
                    ->orWhere('recipient_name', 'like', $term)
                    ->orWhere('recipient_title', 'like', $term)
                    ->orWhere('items_summary', 'like', $term)
                    ->orWhere('condition_notes', 'like', $term)
                    ->orWhereHas('purchaseRequest', fn (Builder $pr) => $pr->where('pr_number', 'like', $term)->orWhere('title', 'like', $term))
                    ->orWhereHas('department', fn (Builder $d) => $d->where('name', 'like', $term))
                    ->orWhereHas('location', fn (Builder $l) => $l->where('name', 'like', $term));
            });
        }

        return $query;
    }
}
