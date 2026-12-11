<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiagnosticReport extends Model
{
    protected $table = 'tk_diagnostic_reports';
    /**
     * Status hasil evaluasi diagnostik.
     *
     * @var array<string, string>
     */
    public const VERDICTS = [
        'issue_found' => 'Perlu Tindakan',
        'inconclusive' => 'Inconclusive',
        'resolved' => 'Teratasi',
        'normal' => 'Normal',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'report_code',
        'hostname',
        'serial_number',
        'device_user',
        'department_id',
        'location_id',
        'script_id',
        'technician_id',
        'asset_id',
        'symptom',
        'verdict',
        'summary',
        'raw_output',
        'checked_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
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
     * @return BelongsTo<Script, $this>
     */
    public function script(): BelongsTo
    {
        return $this->belongsTo(Script::class);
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

    public function verdictLabel(): string
    {
        return self::VERDICTS[$this->verdict] ?? ucfirst($this->verdict);
    }

    public function verdictTone(): string
    {
        return match ($this->verdict) {
            'normal', 'resolved' => 'available',
            'issue_found' => 'unconfigured',
            default => 'neutral',
        };
    }

    /**
     * Buat kode laporan diagnostik unik harian (contoh: DIAG-20261209-001).
     */
    public static function generateCode(): string
    {
        $prefix = 'DIAG-'.now()->format('Ymd').'-';

        $latest = static::query()
            ->where('report_code', 'like', $prefix.'%')
            ->orderByDesc('report_code')
            ->value('report_code');

        $nextNumber = 1;
        if (is_string($latest)) {
            $suffix = (int) substr($latest, strlen($prefix));
            $nextNumber = $suffix + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (static::query()->where('report_code', $candidate)->exists());

        return $candidate;
    }

    public function scopeFilter(
        Builder $query,
        ?string $search = null,
        ?string $verdict = null,
        ?int $departmentId = null
    ): Builder {
        if (is_string($verdict) && array_key_exists($verdict, self::VERDICTS)) {
            $query->where('verdict', $verdict);
        }

        if ($departmentId !== null && $departmentId > 0) {
            $query->where('department_id', $departmentId);
        }

        $cleanSearch = is_string($search) ? trim($search) : '';
        if ($cleanSearch !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanSearch).'%';

            $query->where(function (Builder $subQuery) use ($like): void {
                $subQuery
                    ->where('report_code', 'like', $like)
                    ->orWhere('hostname', 'like', $like)
                    ->orWhere('serial_number', 'like', $like)
                    ->orWhere('device_user', 'like', $like)
                    ->orWhere('symptom', 'like', $like)
                    ->orWhere('summary', 'like', $like);
            });
        }

        return $query;
    }
}
