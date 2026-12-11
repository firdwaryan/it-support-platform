@extends('layouts.app', ['title' => 'Manajemen Pengguna'])

@section('content')
    @php
        $isFiltering = $search !== '' || $status !== '' || $selectedRole !== null;
        $currentUserId = auth()->id();
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('admin.index') }}" class="hover:underline" style="color: var(--text-secondary);">Administration</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Pengguna</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Manajemen Pengguna
                </h1>
            </div>

            <x-ui.button variant="primary" size="sm" :href="route('admin.users.create')" class="shrink-0">
                <x-ui.icon name="plus" :size="14" />
                <span>Tambah Pengguna</span>
            </x-ui.button>
        </div>

        <x-admin.nav />

        @if (session('status'))
            <div class="ui-alert ui-alert-success" role="status">
                <x-ui.icon name="check" :size="16" style="flex-shrink: 0; margin-top: 1px;" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="ui-alert ui-alert-warning" role="alert">
                <x-ui.icon name="shield-alert" :size="16" style="flex-shrink: 0; margin-top: 1px;" />
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Pencarian & Filter --}}
        <section class="space-y-3" aria-label="Pencarian dan filter pengguna">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}" />
                @endif

                <div class="flex-1">
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        class="ui-input-field"
                        :value="$search"
                        placeholder="Cari nama, email, username, atau jabatan..."
                        aria-label="Cari pengguna"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <div class="w-44">
                        <x-ui.select name="role" aria-label="Filter role" onchange="this.form.submit()">
                            <option value="">Semua Role</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected($selectedRole === $role->id)>
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    @if ($isFiltering)
                        <x-ui.button variant="ghost" size="sm" :href="route('admin.users.index')">
                            <x-ui.icon name="x" :size="13" />
                            <span>Reset</span>
                        </x-ui.button>
                    @endif
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-4 text-xs" style="color: var(--text-muted);">
                <a
                    href="{{ route('admin.users.index', array_filter(['q' => $search !== '' ? $search : null, 'role' => $selectedRole])) }}"
                    class="{{ $status === '' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $status === '' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Semua ({{ $counts['all'] }})
                </a>
                <a
                    href="{{ route('admin.users.index', array_filter(['status' => 'active', 'q' => $search !== '' ? $search : null, 'role' => $selectedRole])) }}"
                    class="{{ $status === 'active' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $status === 'active' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Aktif ({{ $counts['active'] }})
                </a>
                <a
                    href="{{ route('admin.users.index', array_filter(['status' => 'inactive', 'q' => $search !== '' ? $search : null, 'role' => $selectedRole])) }}"
                    class="{{ $status === 'inactive' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $status === 'inactive' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Nonaktif ({{ $counts['inactive'] }})
                </a>
            </div>
        </section>

        {{-- Daftar Pengguna --}}
        <section aria-label="Daftar pengguna">
            @if ($users->isEmpty())
                <div class="py-12 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        Tidak ada pengguna yang cocok.
                    </p>
                </div>
            @else
                <div class="script-list">
                    @foreach ($users as $managedUser)
                        <article class="script-row" data-user-email="{{ $managedUser->email }}">
                            <div class="flex min-w-0 flex-1 items-start gap-3.5">
                                <span
                                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md border text-xs font-semibold"
                                    style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                >
                                    {{ $managedUser->initials() }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a
                                            href="{{ route('admin.users.edit', $managedUser) }}"
                                            class="script-row-link text-sm font-medium leading-snug"
                                            style="color: var(--text-primary);"
                                        >
                                            {{ $managedUser->name }}
                                        </a>

                                        @if ($managedUser->role)
                                            <x-ui.badge tone="neutral" :dot="false">
                                                {{ $managedUser->role->name }}
                                            </x-ui.badge>
                                        @endif

                                        @if (! $managedUser->is_active)
                                            <x-ui.badge tone="unconfigured">Nonaktif</x-ui.badge>
                                        @endif
                                    </div>

                                    <p class="mt-0.5 truncate text-xs" style="color: var(--text-secondary);">
                                        <span class="font-mono">@{{ $managedUser->username }}</span>
                                        @if ($managedUser->email)
                                            &middot; {{ $managedUser->email }}
                                        @endif
                                    </p>

                                    <p class="mt-1 text-[11px]" style="color: var(--text-muted);">
                                        {{ $managedUser->department?->name ?? 'Tanpa departemen' }}
                                        &middot; {{ $managedUser->location?->name ?? 'Tanpa lokasi' }}
                                        @if ($managedUser->last_login_at)
                                            &middot; Login terakhir {{ $managedUser->last_login_at->format('d M Y, H:i') }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1">
                                @if ($managedUser->id !== $currentUserId)
                                    <form
                                        method="POST"
                                        action="{{ route('admin.users.toggle', $managedUser) }}"
                                        class="script-row-action"
                                    >
                                        @csrf
                                        <x-ui.button type="submit" variant="ghost" size="sm">
                                            <span>{{ $managedUser->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                        </x-ui.button>
                                    </form>
                                @endif

                                <x-ui.button
                                    variant="ghost"
                                    size="icon"
                                    :href="route('admin.users.edit', $managedUser)"
                                    title="Edit {{ $managedUser->name }}"
                                    aria-label="Edit {{ $managedUser->name }}"
                                    class="script-row-action"
                                >
                                    <x-ui.icon name="pencil" :size="14" />
                                </x-ui.button>

                                @if ($managedUser->id !== $currentUserId)
                                    <form
                                        method="POST"
                                        action="{{ route('admin.users.destroy', $managedUser) }}"
                                        data-confirm-delete="Hapus akun pengguna '{{ $managedUser->name }}'?"
                                        class="script-row-action"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button
                                            type="submit"
                                            variant="ghost"
                                            size="icon"
                                            title="Hapus {{ $managedUser->name }}"
                                            aria-label="Hapus {{ $managedUser->name }}"
                                        >
                                            <x-ui.icon name="trash" :size="14" />
                                        </x-ui.button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
