<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Department extends Model
{
    protected $table = 'departments';

    /**
     * Peta kode singkat departemen untuk Generator Hostname & tampilan ringkas.
     *
     * @var array<string, string>
     */
    private const KNOWN_CODES = [
        'gudang' => 'GDG',
        'marketing' => 'MKT',
        'sales' => 'SLS',
        'purchasing' => 'PRC',
        'food service' => 'FSV',
        'tax' => 'TAX',
        'cost control' => 'CC',
        'finance' => 'FIN',
        'collector' => 'COL',
        'accounting' => 'ACC',
        'human resources' => 'HR',
        'general affairs' => 'GA',
        'direktur' => 'DIR',
        'sekretaris' => 'SEK',
        'analyst' => 'ANL',
        'hrga' => 'HRGA',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'notes',
        'description',
        'is_active',
        'deleted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Status aktif terhubung ke kolom `deleted_at` Snipe-IT (null = aktif).
     *
     * @return Attribute<bool, bool>
     */
    protected function isActive(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => ($this->attributes['deleted_at'] ?? null) === null,
            set: fn (mixed $value): array => [
                'deleted_at' => (bool) $value ? null : now(),
            ]
        );
    }

    /**
     * Keterangan terhubung ke kolom `notes` Snipe-IT.
     *
     * @return Attribute<?string, ?string>
     */
    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->attributes['notes'] ?? null,
            set: fn (?string $value): array => ['notes' => $value]
        );
    }

    /**
     * Kode singkatan departemen otomatis dari nama (mis. "Information Technology (IT)" -> "IT").
     *
     * @return Attribute<string, never>
     */
    protected function code(): Attribute
    {
        return Attribute::get(function (): string {
            $name = trim((string) ($this->attributes['name'] ?? ''));
            if ($name === '') {
                return 'DEPT';
            }

            if (preg_match('/\(([A-Za-z0-9._-]{2,12})\)/', $name, $m)) {
                return strtoupper($m[1]);
            }

            $lower = mb_strtolower($name);
            foreach (self::KNOWN_CODES as $keyword => $code) {
                if (str_contains($lower, $keyword)) {
                    return $code;
                }
            }

            $words = preg_split('/[\s\/&-]+/', strtoupper(Str::ascii($name))) ?: [];
            $words = array_values(array_filter($words, static fn (string $w): bool => $w !== ''));

            if (count($words) === 1) {
                return substr(preg_replace('/[^A-Z0-9]/', '', $words[0]) ?: 'DEPT', 0, 5);
            }

            $initials = '';
            foreach ($words as $w) {
                $initials .= $w[0] ?? '';
            }

            return substr($initials ?: 'DEPT', 0, 6);
        });
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class)->whereNull('deleted_at');
    }

    /** @return HasMany<DiagnosticReport, $this> */
    public function diagnosticReports(): HasMany
    {
        return $this->hasMany(DiagnosticReport::class);
    }

    /** @return HasMany<ActivityReport, $this> */
    public function activityReports(): HasMany
    {
        return $this->hasMany(ActivityReport::class);
    }

    /** @return HasMany<PurchaseRequest, $this> */
    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class);
    }

    /** @return HasMany<ProcurementHandover, $this> */
    public function procurementHandovers(): HasMany
    {
        return $this->hasMany(ProcurementHandover::class);
    }

    public function usageCount(): int
    {
        return $this->users()->count()
            + $this->diagnosticReports()->count()
            + $this->activityReports()->count()
            + $this->purchaseRequests()->count()
            + $this->procurementHandovers()->count();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('deleted_at');
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->whereNotNull('deleted_at');
    }

    public function scopeFilter(Builder $query, ?string $search = null, ?string $status = null): Builder
    {
        if ($status === 'active') {
            $query->whereNull('deleted_at');
        } elseif ($status === 'inactive') {
            $query->whereNotNull('deleted_at');
        }

        $cleanSearch = is_string($search) ? trim($search) : '';
        if ($cleanSearch !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanSearch).'%';

            $query->where(function (Builder $subQuery) use ($like): void {
                $subQuery
                    ->where('name', 'like', $like)
                    ->orWhere('notes', 'like', $like);
            });
        }

        return $query;
    }
}
