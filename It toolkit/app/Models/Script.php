<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Script extends Model
{
    protected $table = 'tk_scripts';
    /**
     * Daftar kategori standar untuk Script Library (.bat).
     *
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'network' => 'Jaringan',
        'system' => 'Sistem & OS',
        'storage' => 'Penyimpanan',
        'printer' => 'Printer & Periferal',
        'maintenance' => 'Pemeliharaan',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'category',
        'description',
        'filename',
        'content',
        'requires_admin',
        'is_pinned',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_admin' => 'boolean',
            'is_pinned' => 'boolean',
        ];
    }

    /**
     * Pastikan setiap script yang disimpan selalu memiliki ekstensi .bat yang valid.
     */
    protected static function booted(): void
    {
        static::saving(function (Script $script): void {
            $script->filename = self::sanitizeFilename(
                (string) $script->filename,
                (string) ($script->title ?: $script->slug ?: 'script')
            );
        });
    }

    /**
     * Gunakan slug untuk route model binding agar URL lebih mudah dibaca.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Daftar kategori yang tersedia untuk filter & form.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return self::CATEGORIES;
    }

    /**
     * Label kategori yang ramah pengguna.
     */
    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    /**
     * Hitung jumlah baris script untuk metadata pratinjau.
     */
    public function lineCount(): int
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", (string) $this->content);

        return substr_count($normalized, "\n") + 1;
    }

    /**
     * Kembalikan isi script dengan line ending Windows (CRLF) siap unduh.
     */
    public function contentWithCrlf(): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", (string) $this->content);

        return str_replace("\n", "\r\n", $normalized);
    }

    /**
     * Pastikan nama file selalu aman untuk diunduh sebagai file .bat di Windows.
     */
    public static function sanitizeFilename(string $rawFilename, string $fallback = 'script'): string
    {
        $base = basename(str_replace('\\', '/', trim($rawFilename)));
        $base = preg_replace('/(\.(bat|cmd|txt))+$/i', '', $base) ?? '';
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', $base) ?? '';
        $base = trim($base, '.-_');

        if ($base === '') {
            $base = Str::slug($fallback) ?: 'script';
        }

        $base = Str::limit($base, 110, '');

        return strtolower($base).'.bat';
    }

    /**
     * Bangun slug unik berdasarkan judul script.
     */
    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($title);
        if ($baseSlug === '') {
            $baseSlug = 'script';
        }

        $baseSlug = Str::limit($baseSlug, 160, '');
        $slug = $baseSlug;
        $counter = 2;

        while (
            static::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Scope pencarian & filter khusus modul Script Library.
     */
    public function scopeFilter(Builder $query, ?string $search = null, ?string $category = null): Builder
    {
        $cleanCategory = is_string($category) ? trim($category) : '';
        if ($cleanCategory !== '' && array_key_exists($cleanCategory, self::CATEGORIES)) {
            $query->where('category', $cleanCategory);
        }

        $cleanSearch = is_string($search) ? trim($search) : '';
        if ($cleanSearch !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanSearch).'%';

            $query->where(function (Builder $subQuery) use ($like): void {
                $subQuery
                    ->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('filename', 'like', $like)
                    ->orWhere('content', 'like', $like);
            });
        }

        return $query;
    }
}
