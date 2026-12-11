<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'tk_audit_logs';
    /**
     * Audit log bersifat append-only (hanya memiliki created_at).
     */
    public const UPDATED_AT = null;

    /**
     * @var array<string, string>
     */
    public const ACTIONS = [
        'created' => 'Ditambahkan',
        'updated' => 'Diperbarui',
        'toggled' => 'Status Diubah',
        'deleted' => 'Dihapus',
        'login' => 'Login',
        'logout' => 'Logout',
    ];

    /**
     * @var array<string, string>
     */
    public const ENTITY_TYPES = [
        'app_setting' => 'Konfigurasi Aplikasi',
        'department' => 'Departemen',
        'location' => 'Lokasi',
        'user' => 'Pengguna',
        'role' => 'Role & Akses',
        'auth' => 'Autentikasi',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'actor_name',
        'action',
        'entity_type',
        'entity_id',
        'entity_label',
        'summary',
        'changes',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? ucfirst($this->action);
    }

    public function entityTypeLabel(): string
    {
        return self::ENTITY_TYPES[$this->entity_type] ?? ucfirst($this->entity_type);
    }

    public function actionTone(): string
    {
        return match ($this->action) {
            'created' => 'available',
            'deleted' => 'unconfigured',
            default => 'neutral',
        };
    }

    /**
     * Scope filter audit log berdasarkan kata kunci, jenis entitas, dan aksi.
     */
    public function scopeFilter(
        Builder $query,
        ?string $search = null,
        ?string $entityType = null,
        ?string $action = null
    ): Builder {
        if (is_string($entityType) && array_key_exists($entityType, self::ENTITY_TYPES)) {
            $query->where('entity_type', $entityType);
        }

        if (is_string($action) && array_key_exists($action, self::ACTIONS)) {
            $query->where('action', $action);
        }

        $cleanSearch = is_string($search) ? trim($search) : '';
        if ($cleanSearch !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanSearch).'%';

            $query->where(function (Builder $subQuery) use ($like): void {
                $subQuery
                    ->where('actor_name', 'like', $like)
                    ->orWhere('entity_label', 'like', $like)
                    ->orWhere('summary', 'like', $like);
            });
        }

        return $query;
    }
}
