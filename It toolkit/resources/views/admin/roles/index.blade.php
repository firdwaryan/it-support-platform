@extends('layouts.app', ['title' => 'Role & Hak Akses'])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('admin.index') }}" class="hover:underline" style="color: var(--text-secondary);">Administration</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Role &amp; Akses</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Role &amp; Hak Akses
                </h1>
            </div>

            <x-ui.button variant="primary" size="sm" :href="route('admin.roles.create')" class="shrink-0">
                <x-ui.icon name="plus" :size="14" />
                <span>Tambah Role</span>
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

        <section aria-label="Daftar role">
            <div class="script-list">
                @foreach ($roles as $role)
                    <article class="script-row" data-role-slug="{{ $role->slug }}">
                        <div class="flex min-w-0 flex-1 items-start gap-3.5">
                            <span
                                class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="shield" :size="15" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a
                                        href="{{ route('admin.roles.edit', $role) }}"
                                        class="script-row-link text-sm font-medium leading-snug"
                                        style="color: var(--text-primary);"
                                    >
                                        {{ $role->name }}
                                    </a>

                                    @if ($role->is_system)
                                        <x-ui.badge tone="neutral" :dot="false">Bawaan</x-ui.badge>
                                    @endif
                                </div>

                                @if ($role->description)
                                    <p class="mt-0.5 line-clamp-1 text-xs" style="color: var(--text-secondary);">
                                        {{ $role->description }}
                                    </p>
                                @endif

                                <p class="mt-1 text-[11px]" style="color: var(--text-muted);">
                                    {{ $role->permissions_count }} hak akses &middot; {{ $role->users_count }} pengguna
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <x-ui.button
                                variant="ghost"
                                size="icon"
                                :href="route('admin.roles.edit', $role)"
                                title="Edit {{ $role->name }}"
                                aria-label="Edit {{ $role->name }}"
                                class="script-row-action"
                            >
                                <x-ui.icon name="pencil" :size="14" />
                            </x-ui.button>

                            @if (! $role->is_system)
                                <form
                                    method="POST"
                                    action="{{ route('admin.roles.destroy', $role) }}"
                                    data-confirm-delete="Hapus role '{{ $role->name }}'?"
                                    class="script-row-action"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button
                                        type="submit"
                                        variant="ghost"
                                        size="icon"
                                        title="Hapus {{ $role->name }}"
                                        aria-label="Hapus {{ $role->name }}"
                                    >
                                        <x-ui.icon name="trash" :size="14" />
                                    </x-ui.button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
@endsection
