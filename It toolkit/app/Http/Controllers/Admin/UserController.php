<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Department;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $rawStatus = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $status = in_array($rawStatus, ['active', 'inactive'], true) ? $rawStatus : '';
        $roleId = $request->integer('role') ?: null;

        $baseQuery = User::query()->filter($search, null, $roleId);

        $users = (clone $baseQuery)
            ->filter(null, $status, null)
            ->with(['role', 'department', 'location'])
            ->orderByDesc('activated')
            ->orderBy('first_name')
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('name')->get(),
            'search' => $search,
            'status' => $status,
            'selectedRole' => $roleId,
            'counts' => [
                'all' => (clone $baseQuery)->count(),
                'active' => (clone $baseQuery)->where('activated', true)->count(),
                'inactive' => (clone $baseQuery)->where('activated', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => Role::query()->orderBy('name')->get(),
            'departments' => Department::query()->active()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(UserRequest $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::query()->create($validated);
        $user->load(['role', 'department', 'location']);

        $audit->record(
            action: 'created',
            entityType: 'user',
            entityId: $user->id,
            entityLabel: "{$user->name} (@{$user->username})",
            summary: "Menambahkan pengguna {$user->name} (@{$user->username}) dengan role {$user->role?->name}.",
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Pengguna \"{$user->name}\" berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'managedUser' => $user->load(['role', 'department', 'location']),
            'roles' => Role::query()->orderBy('name')->get(),
            'departments' => Department::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $user->department_id))
                ->orderBy('name')
                ->get(),
            'locations' => Location::query()
                ->where(fn ($q) => $q->active()->orWhere('id', $user->location_id))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(UserRequest $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validated();
        $actingUser = $request->user();

        // Lindungi akun sendiri agar tidak ter-nonaktifkan tidak sengaja
        if ($actingUser && $actingUser->id === $user->id && ! $validated['is_active']) {
            return back()
                ->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'])
                ->withInput();
        }

        // Lindungi Administrator aktif terakhir
        $adminRoleId = Role::query()->where('slug', Role::ADMIN_SLUG)->value('id');
        $wasActiveAdmin = $user->is_active && $user->role_id === $adminRoleId;
        $willBeActiveAdmin = (bool) $validated['is_active'] && (int) $validated['role_id'] === (int) $adminRoleId;

        if ($wasActiveAdmin && ! $willBeActiveAdmin && $this->activeAdminCount($adminRoleId) <= 1) {
            return back()
                ->withErrors(['role_id' => 'Minimal harus ada satu Administrator aktif di sistem.'])
                ->withInput();
        }

        $user->load(['role', 'department', 'location']);
        $changes = [];

        if ($user->name !== $validated['name']) {
            $changes['Nama'] = ['from' => $user->name, 'to' => $validated['name']];
        }
        if ($user->email !== $validated['email']) {
            $changes['Email'] = ['from' => $user->email, 'to' => $validated['email']];
        }
        if ($user->username !== $validated['username']) {
            $changes['Username'] = ['from' => $user->username ?? '(kosong)', 'to' => $validated['username'] ?? '(kosong)'];
        }
        if ((int) $user->role_id !== (int) $validated['role_id']) {
            $newRoleName = Role::query()->whereKey($validated['role_id'])->value('name') ?? '-';
            $changes['Role'] = ['from' => $user->role?->name ?? '(kosong)', 'to' => $newRoleName];
        }
        if ((int) $user->department_id !== (int) ($validated['department_id'] ?? 0)) {
            $newDeptName = $validated['department_id']
                ? (Department::query()->whereKey($validated['department_id'])->value('name') ?? '-')
                : '(kosong)';
            $changes['Departemen'] = ['from' => $user->department?->name ?? '(kosong)', 'to' => $newDeptName];
        }
        if ((int) $user->location_id !== (int) ($validated['location_id'] ?? 0)) {
            $newLocName = $validated['location_id']
                ? (Location::query()->whereKey($validated['location_id'])->value('name') ?? '-')
                : '(kosong)';
            $changes['Lokasi'] = ['from' => $user->location?->name ?? '(kosong)', 'to' => $newLocName];
        }
        if ($user->is_active !== (bool) $validated['is_active']) {
            $changes['Status'] = [
                'from' => $user->is_active ? 'Aktif' : 'Nonaktif',
                'to' => $validated['is_active'] ? 'Aktif' : 'Nonaktif',
            ];
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        } else {
            $changes['Password'] = ['from' => '••••••', 'to' => '(diperbarui)'];
        }

        $user->update($validated);

        if ($changes !== []) {
            $audit->record(
                action: 'updated',
                entityType: 'user',
                entityId: $user->id,
                entityLabel: "{$user->name} (@{$user->username})",
                summary: "Memperbarui data pengguna {$user->name}.",
                changes: $changes,
            );
        }

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Data pengguna \"{$user->name}\" berhasil diperbarui.");
    }

    public function toggle(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $adminRoleId = Role::query()->where('slug', Role::ADMIN_SLUG)->value('id');
        if ($user->is_active && $user->role_id === $adminRoleId && $this->activeAdminCount($adminRoleId) <= 1) {
            return back()->with('error', 'Tidak dapat menonaktifkan Administrator aktif terakhir.');
        }

        $wasActive = $user->is_active;
        $user->update(['is_active' => ! $wasActive]);

        $newLabel = $user->is_active ? 'Aktif' : 'Nonaktif';

        $audit->record(
            action: 'toggled',
            entityType: 'user',
            entityId: $user->id,
            entityLabel: "{$user->name} (@{$user->username})",
            summary: "Mengubah status pengguna {$user->name} menjadi {$newLabel}.",
            changes: [
                'Status' => [
                    'from' => $wasActive ? 'Aktif' : 'Nonaktif',
                    'to' => $newLabel,
                ],
            ],
        );

        return back()->with('status', "Status pengguna \"{$user->name}\" diubah menjadi {$newLabel}.");
    }

    public function destroy(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang Anda gunakan.');
        }

        $adminRoleId = Role::query()->where('slug', Role::ADMIN_SLUG)->value('id');
        if ($user->is_active && $user->role_id === $adminRoleId && $this->activeAdminCount($adminRoleId) <= 1) {
            return back()->with('error', 'Tidak dapat menghapus Administrator aktif terakhir.');
        }

        $id = $user->id;
        $name = $user->name;
        $username = $user->username;
        $user->delete();

        $audit->record(
            action: 'deleted',
            entityType: 'user',
            entityId: $id,
            entityLabel: "{$name} (@{$username})",
            summary: "Menghapus akun pengguna {$name} (@{$username}).",
        );

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Pengguna \"{$name}\" berhasil dihapus.");
    }

    private function activeAdminCount(?int $adminRoleId): int
    {
        if (! $adminRoleId) {
            return 0;
        }

        return User::query()
            ->active()
            ->whereHas('userRole', fn ($q) => $q->where('role_id', $adminRoleId))
            ->count();
    }
}
