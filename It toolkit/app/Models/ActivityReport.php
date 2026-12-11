<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityReport extends Model
{
    protected $table = 'tk_activity_reports';
    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'troubleshooting' => 'Troubleshooting',
        'network' => 'Jaringan & Wi-Fi',
        'maintenance' => 'Pemeliharaan Rutin',
        'installation' => 'Instalasi & Setup',
        'onboarding' => 'Onboarding / Offboarding',
        'procurement_support' => 'Dukungan Pengadaan',
        'other' => 'Lainnya',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        'completed' => 'Selesai',
        'in_progress' => 'Proses',
        'pending' => 'Tertunda',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'activity_code',
        'activity_date',
        'title',
        'category',
        'department_id',
        'location_id',
        'requester_name',
        'technician_id',
        'asset_id',
        'status',
        'duration_minutes',
        'description',
        'resolution',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'duration_minutes' => 'integer',
        ];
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
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /**
     * @return BelongsTo<ItamAsset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(ItamAsset::class, 'asset_id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusTone(): string
    {
        return match ($this->status) {
            'completed' => 'available',
            'pending' => 'unconfigured',
            default => 'neutral',
        };
    }

    public function formattedDuration(): string
    {
        if (! $this->duration_minutes || $this->duration_minutes <= 0) {
            return '-';
        }

        if ($this->duration_minutes < 60) {
            return "{$this->duration_minutes} menit";
        }

        $hours = intdiv($this->duration_minutes, 60);
        $mins = $this->duration_minutes % 60;

        return $mins > 0 ? "{$hours} jam {$mins} menit" : "{$hours} jam";
    }

    /**
     * Buat kode laporan aktivitas sesuai prefix perusahaan (default ACT-YYYYMMDD-001).
     */
    public static function generateCode(?CarbonInterface $date = null): string
    {
        $prefix = AppSetting::getValue('prefix_report', 'ACT-') ?? 'ACT-';
        $datePart = ($date ?? now())->format('Ymd');
        $fullPrefix = "{$prefix}{$datePart}-";

        $latest = static::query()
            ->where('activity_code', 'like', $fullPrefix.'%')
            ->orderByDesc('activity_code')
            ->value('activity_code');

        $next = 1;
        if (is_string($latest)) {
            $suffix = (int) substr($latest, strlen($fullPrefix));
            $next = $suffix + 1;
        }

        do {
            $candidate = $fullPrefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            $next++;
        } while (static::query()->where('activity_code', $candidate)->exists());

        return $candidate;
    }

    public function scopeFilter(
        Builder $query,
        ?string $search = null,
        ?string $status = null,
        ?string $category = null,
        ?int $departmentId = null,
        ?string $month = null
    ): Builder {
        if (is_string($status) && array_key_exists($status, self::STATUSES)) {
            $query->where('status', $status);
        }

        if (is_string($category) && array_key_exists($category, self::CATEGORIES)) {
            $query->where('category', $category);
        }

        if ($departmentId !== null && $departmentId > 0) {
            $query->where('department_id', $departmentId);
        }

        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$year, $monthNum] = explode('-', $month);
            $query->whereYear('activity_date', (int) $year)
                ->whereMonth('activity_date', (int) $monthNum);
        }

        $cleanSearch = is_string($search) ? trim($search) : '';
        if ($cleanSearch !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanSearch).'%';

            $query->where(function (Builder $subQuery) use ($like): void {
                $subQuery
                    ->where('activity_code', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('requester_name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('resolution', 'like', $like);
            });
        }

        return $query;
    }
}
