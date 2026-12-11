<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', [
            'roles' => $roles,
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.create', [
            'permissionGroups' => Permission::query()->orderBy('module')->orderBy('id')->get()->groupBy('module'),
            'moduleLabels' => Permission::MODULES,
        ]);
    }

    public function store(RoleRequest $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validated();

        $role = Role::query()->create([
            'slug' => Role::generateUniqueSlug($validated['name']),
            'name' => $validated['name'],
            'description' => $validated['description'],
            'is_system' => false,
        ]);

        $role->permissions()->sync($validated['permissions']);

        $audit->record(
            action: 'created',
            entityType: 'role',
            entityId: $role->id,
            entityLabel: $role->name,
            summary: "Menambahkan role {$role->name} dengan ".count($validated['permissions']).' hak akses.',
        );

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "Role \"{$role->name}\" berhasil ditambahkan.");
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.edit', [
            'role' => $role->load('permissions'),
            'permissionGroups' => Permission::query()->orderBy('module')->orderBy('id')->get()->groupBy('module'),
            'moduleLabels' => Permission::MODULES,
        ]);
    }

    public function update(RoleRequest $request, Role $role, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validated();
        $beforePerms = $role->permissions()->pluck('name')->sort()->values()->all();
        $changes = [];

        if ($role->name !== $validated['name']) {
            $changes['Nama Role'] = ['from' => $role->name, 'to' => $validated['name']];
        }

        if ($role->description !== $validated['description']) {
            $changes['Deskripsi'] = ['from' => $role->description ?? '(kosong)', 'to' => $validated['description'] ?? '(kosong)'];
        }

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'],
        ]);

        // Role Administrator selalu mempertahankan seluruh hak akses
        if ($role->slug === Role::ADMIN_SLUG) {
            $allPermissionIds = Permission::query()->pluck('id')->all();
            $role->permissions()->sync($allPermissionIds);
        } else {
            $role->permissions()->sync($validated['permissions']);
            $afterPerms = $role->permissions()->pluck('name')->sort()->values()->all();

            if ($beforePerms !== $afterPerms) {
                $changes['Hak Akses'] = [
                    'from' => count($beforePerms).' izin',
                    'to' => count($afterPerms).' izin',
                ];
            }
        }

        if ($changes !== []) {
            $audit->record(
                action: 'updated',
                entityType: 'role',
                entityId: $role->id,
                entityLabel: $role->name,
                summary: "Memperbarui role {$role->name}.",
                changes: $changes,
            );
        }

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "Role \"{$role->name}\" berhasil diperbarui.");
    }

    public function destroy(Role $role, AuditLogger $audit): RedirectResponse
    {
        if ($role->is_system) {
            return back()->with('error', 'Role bawaan sistem tidak dapat dihapus.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Role masih digunakan oleh pengguna. Pindahkan pengguna ke role lain terlebih dahulu.');
        }

        $id = $role->id;
        $name = $role->name;
        $role->delete();

        $audit->record(
            action: 'deleted',
            entityType: 'role',
            entityId: $id,
            entityLabel: $name,
            summary: "Menghapus role {$name}.",
        );

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "Role \"{$name}\" berhasil dihapus.");
    }
}
