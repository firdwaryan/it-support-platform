<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Document extends Model
{
    protected $table = 'tk_documents';
    public const TYPE_KB = 'kb';

    public const TYPE_SOP = 'sop';

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        self::TYPE_KB => 'Knowledge Base',
        self::TYPE_SOP => 'SOP',
    ];

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'network' => 'Jaringan',
        'hardware' => 'Perangkat Keras',
        'software' => 'Software & OS',
        'security' => 'Keamanan & Akses',
        'onboarding' => 'Onboarding / Offboarding',
        'general' => 'Umum',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        'published' => 'Aktif',
        'draft' => 'Draft',
        'archived' => 'Arsip',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'doc_code',
        'slug',
        'title',
        'category',
        'summary',
        'content',
        'version',
        'status',
        'author_id',
        'updated_by_id',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? strtoupper($this->type);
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
            'published' => 'available',
            'draft' => 'unconfigured',
            default => 'neutral',
        };
    }

    /**
     * Buat kode dokumen unik sesuai tipe (KB-001 atau prefix SOP dari pengaturan perusahaan).
     */
    public static function generateCode(string $type): string
    {
        $prefix = $type === self::TYPE_SOP
            ? (AppSetting::getValue('prefix_sop', 'SOP-IT-') ?? 'SOP-IT-')
            : 'KB-';

        $latest = static::query()
            ->where('type', $type)
            ->where('doc_code', 'like', $prefix.'%')
            ->orderByDesc('doc_code')
            ->value('doc_code');

        $next = 1;
        if (is_string($latest)) {
            $suffix = (int) preg_replace('/\D+/', '', substr($latest, strlen($prefix)));
            $next = $suffix + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            $next++;
        } while (static::query()->where('doc_code', $candidate)->exists());

        return $candidate;
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'dokumen';
        $base = Str::limit($base, 160, '');
        $slug = $base;
        $counter = 2;

        while (
            static::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function scopeFilter(
        Builder $query,
        ?string $search = null,
        ?string $category = null,
        ?string $status = null
    ): Builder {
        if (is_string($category) && array_key_exists($category, self::CATEGORIES)) {
            $query->where('category', $category);
        }

        if (is_string($status) && array_key_exists($status, self::STATUSES)) {
            $query->where('status', $status);
        }

        $cleanSearch = is_string($search) ? trim($search) : '';
        if ($cleanSearch !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanSearch).'%';

            $query->where(function (Builder $subQuery) use ($like): void {
                $subQuery
                    ->where('doc_code', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('summary', 'like', $like)
                    ->orWhere('content', 'like', $like);
            });
        }

        return $query;
    }
}
