<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    /**
     * Role ID sementara saat create/update sebelum disinkronkan ke tk_user_roles.
     */
    protected ?int $pendingRoleId = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'username',
        'email',
        'password',
        'role_id',
        'department_id',
        'location_id',
        'job_title',
        'jobtitle',
        'is_active',
        'activated',
        'last_login_at',
        'last_login',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activated' => 'boolean',
            'last_login' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            // Pastikan kolom NOT NULL bawaan Snipe-IT terisi nilai aman
            $defaults = [
                'activated' => true,
                'ldap_import' => false,
                'show_in_list' => true,
                'two_factor_enrolled' => false,
                'two_factor_optin' => false,
                'autoassign_licenses' => true,
                'enable_sounds' => false,
                'enable_confetti' => false,
            ];

            foreach ($defaults as $column => $defaultValue) {
                if (! array_key_exists($column, $user->attributes)) {
                    $user->attributes[$column] = $defaultValue;
                }
            }
        });

        static::saved(function (User $user): void {
            if ($user->pendingRoleId !== null) {
                $roleId = $user->pendingRoleId;
                $user->pendingRoleId = null;
                $user->assignRole($roleId);
            }
        });
    }

    /**
     * Nama lengkap terhubung ke kolom first_name + last_name milik tabel bersama users.
     *
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $full = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));

                return $full !== '' ? $full : (string) ($this->username ?: 'Pengguna');
            },
            set: function (?string $value): array {
                $clean = trim((string) $value);
                if ($clean === '') {
                    return ['first_name' => null, 'last_name' => null];
                }

                $parts = preg_split('/\s+/', $clean) ?: [$clean];
                if (count($parts) === 1) {
                    return ['first_name' => $parts[0], 'last_name' => null];
                }

                $last = array_pop($parts);

                return [
                    'first_name' => implode(' ', $parts),
                    'last_name' => $last,
                ];
            }
        );
    }

    /**
     * Status aktif terhubung langsung ke kolom `activated` (dan `deleted_at`) Snipe-IT.
     *
     * @return Attribute<bool, bool>
     */
    protected function isActive(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => (bool) ($this->attributes['activated'] ?? false) && ($this->attributes['deleted_at'] ?? null) === null,
            set: fn (mixed $value): array => [
                'activated' => (bool) $value,
                'deleted_at' => (bool) $value ? null : ($this->attributes['deleted_at'] ?? null),
            ]
        );
    }

    /**
     * Jabatan terhubung ke kolom `jobtitle` milik tabel bersama users.
     *
     * @return Attribute<?string, ?string>
     */
    protected function jobTitle(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->attributes['jobtitle'] ?? null,
            set: fn (?string $value): array => ['jobtitle' => $value]
        );
    }

    /**
     * Waktu login terakhir terhubung ke kolom `last_login` milik tabel bersama users.
     *
     * @return Attribute<mixed, mixed>
     */
    protected function lastLoginAt(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->last_login,
            set: fn (mixed $value): array => ['last_login' => $value]
        );
    }

    /**
     * Role ID Toolkit disimpan pada tabel penghubung tk_user_roles.
     *
     * @return Attribute<?int, ?int>
     */
    protected function roleId(): Attribute
    {
        return Attribute::make(
            get: function (): ?int {
                if ($this->pendingRoleId !== null) {
                    return $this->pendingRoleId;
                }

                if ($this->relationLoaded('userRole')) {
                    return $this->userRole?->role_id;
                }

                if ($this->relationLoaded('role')) {
                    return $this->role?->id;
                }

                return $this->userRole()->value('role_id');
            },
            set: function (mixed $value): array {
                $this->pendingRoleId = $value !== null && $value !== '' ? (int) $value : null;

                return [];
            }
        );
    }

    /**
     * @return HasOne<UserRole, $this>
     */
    public function userRole(): HasOne
    {
        return $this->hasOne(UserRole::class, 'user_id');
    }

    /**
     * @return HasOneThrough<Role, UserRole, $this>
     */
    public function role(): HasOneThrough
    {
        return $this->hasOneThrough(
            Role::class,
            UserRole::class,
            'user_id',
            'id',
            'id',
            'role_id'
        );
    }

    public function assignRole(int|Role $role): void
    {
        $roleModel = $role instanceof Role ? $role : Role::query()->find($role);
        $roleId = $roleModel?->id ?? ($role instanceof Role ? $role->id : $role);

        UserRole::query()->updateOrCreate(
            ['user_id' => $this->id],
            ['role_id' => $roleId]
        );

        $this->unsetRelation('userRole');
        $this->unsetRelation('role');

        if ($roleModel) {
            $this->syncItamPermissions($roleModel);
        }
    }

    public function syncItamPermissions(Role $role): void
    {
        try {
            if (! Schema::hasColumn('users', 'permissions')) {
                return;
            }

            if ($role->slug === Role::ADMIN_SLUG) {
                $perms = ['superuser' => 1];
            } elseif ($role->hasPermission('itam.view')) {
                $perms = [
                    'admin' => 1,
                    'assets.view' => 1,
                    'assets.create' => 1,
                    'assets.edit' => 1,
                    'assets.checkin' => 1,
                    'assets.checkout' => 1,
                    'assets.audit' => 1,
                    'licenses.view' => 1,
                    'accessories.view' => 1,
                    'consumables.view' => 1,
                    'components.view' => 1,
                    'maintenances.view' => 1,
                ];
            } else {
                $perms = [];
            }

            DB::table('users')
                ->where('id', $this->id)
                ->update(['permissions' => json_encode($perms, JSON_THROW_ON_ERROR)]);
        } catch (\Throwable) {
            // Abaikan bila kolom permissions tidak ada
        }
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

    public function isAdministrator(): bool
    {
        return $this->role?->slug === Role::ADMIN_SLUG;
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->is_active || ! $this->role) {
            return false;
        }

        return $this->role->hasPermission($permissionSlug);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part !== '') {
                $letters .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }

        return $letters !== '' ? $letters : 'U';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('activated', true)->whereNull('deleted_at');
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('activated', false)->orWhereNotNull('deleted_at');
        });
    }

    public function scopeFilter(
        Builder $query,
        ?string $search = null,
        ?string $status = null,
        ?int $roleId = null
    ): Builder {
        $query->whereNull('deleted_at');

        if ($status === 'active') {
            $query->where('activated', true);
        } elseif ($status === 'inactive') {
            $query->where('activated', false);
        }

        if ($roleId !== null && $roleId > 0) {
            $query->whereHas('userRole', fn (Builder $q) => $q->where('role_id', $roleId));
        }

        $cleanSearch = is_string($search) ? trim($search) : '';
        if ($cleanSearch !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanSearch).'%';

            $query->where(function (Builder $subQuery) use ($like): void {
                $subQuery
                    ->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('username', 'like', $like)
                    ->orWhere('jobtitle', 'like', $like);
            });
        }

        return $query;
    }
}
