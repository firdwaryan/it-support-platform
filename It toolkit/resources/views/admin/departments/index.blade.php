@extends('layouts.app', ['title' => 'Master Departemen'])

@section('content')
    @php
        $isFiltering = $search !== '' || $status !== '';
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('admin.index') }}" class="hover:underline" style="color: var(--text-secondary);">Administration</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Departemen</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Master Departemen
                </h1>
            </div>

            <x-admin.csv-actions
                exportRoute="admin.departments.export-csv"
                importRoute="admin.departments.import-csv"
                addRoute="admin.departments.create"
                addLabel="Tambah Departemen"
            />
        </div>

        <x-admin.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert tone="warning">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- Pencarian & Filter Status --}}
        <section class="space-y-3" aria-label="Pencarian dan filter departemen">
            <form method="GET" action="{{ route('admin.departments.index') }}" class="flex items-center gap-2">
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
                        placeholder="Cari kode, nama departemen, atau keterangan..."
                        aria-label="Cari departemen"
                    />
                </div>

                <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                @if ($isFiltering)
                    <x-ui.button variant="ghost" size="sm" :href="route('admin.departments.index')">
                        <x-ui.icon name="x" :size="13" />
                        <span>Reset</span>
                    </x-ui.button>
                @endif
            </form>

            <div class="flex flex-wrap items-center gap-4 text-xs" style="color: var(--text-muted);">
                <a
                    href="{{ route('admin.departments.index', array_filter(['q' => $search !== '' ? $search : null])) }}"
                    class="{{ $status === '' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $status === '' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Semua ({{ $counts['all'] }})
                </a>
                <a
                    href="{{ route('admin.departments.index', array_filter(['status' => 'active', 'q' => $search !== '' ? $search : null])) }}"
                    class="{{ $status === 'active' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $status === 'active' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Aktif ({{ $counts['active'] }})
                </a>
                <a
                    href="{{ route('admin.departments.index', array_filter(['status' => 'inactive', 'q' => $search !== '' ? $search : null])) }}"
                    class="{{ $status === 'inactive' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $status === 'inactive' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Nonaktif ({{ $counts['inactive'] }})
                </a>
            </div>
        </section>

        {{-- Daftar Departemen --}}
        <section aria-label="Daftar departemen">
            @if ($departments->isEmpty())
                <div class="py-12 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        {{ $isFiltering ? 'Tidak ada departemen yang cocok.' : 'Belum ada data departemen.' }}
                    </p>
                    <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                        {{ $isFiltering ? 'Ubah kata kunci pencarian atau tampilkan semua status.' : 'Tambahkan departemen pertama untuk melengkapi master data.' }}
                    </p>
                </div>
            @else
                <div class="script-list">
                    @foreach ($departments as $department)
                        <article class="script-row" data-department-code="{{ $department->code }}">
                            <div class="flex min-w-0 flex-1 items-start gap-3.5">
                                <span
                                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md border font-mono text-[11px] font-semibold"
                                    style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                >
                                    {{ \Illuminate\Support\Str::limit($department->code, 4, '') }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a
                                            href="{{ route('admin.departments.edit', $department) }}"
                                            class="script-row-link text-sm font-medium leading-snug"
                                            style="color: var(--text-primary);"
                                        >
                                            {{ $department->name }}
                                        </a>

                                        <span class="font-mono text-[11px]" style="color: var(--text-muted);">
                                            {{ $department->code }}
                                        </span>

                                        @if (! $department->is_active)
                                            <x-ui.badge tone="neutral" :dot="false">Nonaktif</x-ui.badge>
                                        @endif
                                    </div>

                                    @if ($department->description)
                                        <p class="mt-0.5 line-clamp-1 text-xs" style="color: var(--text-secondary);">
                                            {{ $department->description }}
                                        </p>
                                    @endif

                                    @php
                                        $usageParts = array_filter([
                                            $department->users_count > 0 ? "{$department->users_count} pengguna" : null,
                                            $department->purchase_requests_count > 0 ? "{$department->purchase_requests_count} PR" : null,
                                            $department->procurement_handovers_count > 0 ? "{$department->procurement_handovers_count} BAST" : null,
                                            $department->activity_reports_count > 0 ? "{$department->activity_reports_count} aktivitas" : null,
                                            $department->diagnostic_reports_count > 0 ? "{$department->diagnostic_reports_count} diagnostik" : null,
                                        ]);
                                    @endphp
                                    @if ($usageParts !== [])
                                        <p class="mt-0.5 text-[11px]" style="color: var(--text-muted);">
                                            Terhubung: {{ implode(' · ', $usageParts) }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1">
                                <form
                                    method="POST"
                                    action="{{ route('admin.departments.toggle', $department) }}"
                                    class="script-row-action"
                                >
                                    @csrf
                                    <x-ui.button
                                        type="submit"
                                        variant="ghost"
                                        size="sm"
                                        title="{{ $department->is_active ? 'Nonaktifkan departemen' : 'Aktifkan departemen' }}"
                                    >
                                        <span>{{ $department->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                    </x-ui.button>
                                </form>

                                <x-ui.button
                                    variant="ghost"
                                    size="icon"
                                    :href="route('admin.departments.edit', $department)"
                                    title="Edit {{ $department->name }}"
                                    aria-label="Edit {{ $department->name }}"
                                    class="script-row-action"
                                >
                                    <x-ui.icon name="pencil" :size="14" />
                                </x-ui.button>

                                <form
                                    method="POST"
                                    action="{{ route('admin.departments.destroy', $department) }}"
                                    data-confirm-delete="Hapus departemen '{{ $department->name }}'?"
                                    class="script-row-action"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button
                                        type="submit"
                                        variant="ghost"
                                        size="icon"
                                        title="Hapus {{ $department->name }}"
                                        aria-label="Hapus {{ $department->name }}"
                                    >
                                        <x-ui.icon name="trash" :size="14" />
                                    </x-ui.button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
