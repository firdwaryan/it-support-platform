@php
    $user = auth()->user();

    $tabs = array_values(array_filter([
        [
            'label' => 'Ringkasan',
            'route' => 'admin.index',
            'active' => request()->routeIs('admin.index'),
            'visible' => $user?->hasPermission('admin.access') ?? false,
        ],
        [
            'label' => 'Aplikasi & Perusahaan',
            'route' => 'admin.settings.edit',
            'active' => request()->routeIs('admin.settings.*'),
            'visible' => $user?->hasPermission('settings.manage') ?? false,
        ],
        [
            'label' => 'Portabilitas',
            'route' => 'admin.portability.index',
            'active' => request()->routeIs('admin.portability.*'),
            'visible' => $user?->hasPermission('settings.manage') ?? false,
        ],
        [
            'label' => 'Departemen',
            'route' => 'admin.departments.index',
            'active' => request()->routeIs('admin.departments.*'),
            'visible' => $user?->hasPermission('master_data.manage') ?? false,
        ],
        [
            'label' => 'Lokasi',
            'route' => 'admin.locations.index',
            'active' => request()->routeIs('admin.locations.*'),
            'visible' => $user?->hasPermission('master_data.manage') ?? false,
        ],
        [
            'label' => 'Pemasok',
            'route' => 'admin.suppliers.index',
            'active' => request()->routeIs('admin.suppliers.*'),
            'visible' => $user?->hasPermission('master_data.manage') ?? false,
        ],
        [
            'label' => 'Pengguna',
            'route' => 'admin.users.index',
            'active' => request()->routeIs('admin.users.*'),
            'visible' => $user?->hasPermission('users.manage') ?? false,
        ],
        [
            'label' => 'Role & Akses',
            'route' => 'admin.roles.index',
            'active' => request()->routeIs('admin.roles.*'),
            'visible' => $user?->hasPermission('roles.manage') ?? false,
        ],
        [
            'label' => 'Audit Log',
            'route' => 'admin.audit-logs.index',
            'active' => request()->routeIs('admin.audit-logs.*'),
            'visible' => $user?->hasPermission('audit_logs.view') ?? false,
        ],
    ], static fn (array $tab): bool => $tab['visible']));
@endphp

<nav class="ui-filter-tabs" aria-label="Navigasi System Configuration & Administration">
    @foreach ($tabs as $tab)
        <a
            href="{{ route($tab['route']) }}"
            class="ui-filter-tab"
            data-active="{{ $tab['active'] ? 'true' : 'false' }}"
            @if ($tab['active']) aria-current="page" @endif
        >
            <span>{{ $tab['label'] }}</span>
        </a>
    @endforeach
</nav>
