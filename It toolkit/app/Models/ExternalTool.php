<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ExternalTool extends Model
{
    protected $table = 'tk_external_tools';
    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'network' => 'Jaringan',
        'hardware' => 'Hardware',
        'system' => 'Sistem & OS',
        'storage' => 'Storage & Bootable',
        'remote' => 'Remote Support',
        'portal' => 'Portal Internal',
    ];

    /**
     * @var array<string, string>
     */
    public const PLATFORMS = [
        'Windows' => 'Windows',
        'Web' => 'Web',
        'Cross-Platform' => 'Cross-Platform',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'category',
        'platform',
        'url',
        'description',
        'is_free',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_free' => 'boolean',
        ];
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function scopeFilter(Builder $query, ?string $search = null, ?string $category = null): Builder
    {
        if (is_string($category) && array_key_exists($category, self::CATEGORIES)) {
            $query->where('category', $category);
        }

        $cleanSearch = is_string($search) ? trim($search) : '';
        if ($cleanSearch !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanSearch).'%';

            $query->where(function (Builder $subQuery) use ($like): void {
                $subQuery
                    ->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('url', 'like', $like)
                    ->orWhere('notes', 'like', $like);
            });
        }

        return $query;
    }
}
