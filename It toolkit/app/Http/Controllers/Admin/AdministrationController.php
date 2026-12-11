<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Location;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Support\ToolkitRegistry;
use Illuminate\View\View;

class AdministrationController extends Controller
{
    /**
     * Ringkasan modul System Configuration & Administration (Phase 2A + 2B).
     */
    public function __invoke(ToolkitRegistry $registry): View
    {
        return view('admin.index', [
            'profile' => $registry->companyProfile(),
            'itam' => $registry->itamStatus(),
            'counts' => [
                'departments_total' => Department::query()->count(),
                'departments_active' => Department::query()->active()->count(),
                'locations_total' => Location::query()->count(),
                'locations_active' => Location::query()->active()->count(),
                'suppliers_total' => Supplier::withTrashed()->count(),
                'suppliers_active' => Supplier::query()->active()->count(),
                'users_total' => User::query()->whereNull('deleted_at')->count(),
                'users_active' => User::query()->active()->count(),
                'roles_total' => Role::query()->count(),
                'audit_logs_total' => AuditLog::query()->count(),
            ],
            'recentLogs' => AuditLog::query()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
