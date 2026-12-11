<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    protected $table = 'tk_permissions';
    /**
     * Label modul pengelompokan hak akses.
     *
     * @var array<string, string>
     */
    public const MODULES = [
        'administration' => 'System Configuration & Administration',
        'operations' => 'IT Operations & Diagnostic Tools',
        'documentation' => 'Documentation & Reporting',
        'utilities' => 'IT Utilities',
        'procurement' => 'Procurement Management',
        'itam' => 'IT Asset Management (ITAM)',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'module',
        'description',
    ];

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'tk_role_permission', 'permission_id', 'role_id');
    }

    public function moduleLabel(): string
    {
        return self::MODULES[$this->module] ?? ucfirst($this->module);
    }
}
