@extends('layouts.app', ['title' => 'Master Lokasi'])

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
                    <span>Lokasi</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Master Lokasi &amp; Cabang
                </h1>
            </div>

            <x-admin.csv-actions
                exportRoute="admin.locations.export-csv"
                importRoute="admin.locations.import-csv"
                addRoute="admin.locations.create"
                addLabel="Tambah Lokasi"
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
        <section class="space-y-3" aria-label="Pencarian dan filter lokasi">
            <form method="GET" action="{{ route('admin.locations.index') }}" class="flex items-center gap-2">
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
                        placeholder="Cari kode, nama lokasi, alamat, atau catatan..."
                        aria-label="Cari lokasi"
                    />
                </div>

                @if ($isFiltering)
                    <x-ui.button variant="ghost" size="sm" :href="route('admin.locations.index')">
                        <x-ui.icon name="x" :size="13" />
                        <span>Reset</span>
                    </x-ui.button>
                @endif
            </form>

            <div class="flex flex-wrap items-center gap-4 text-xs" style="color: var(--text-muted);">
                <a
                    href="{{ route('admin.locations.index', array_filter(['q' => $search !== '' ? $search : null])) }}"
                    class="{{ $status === '' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $status === '' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Semua ({{ $counts['all'] }})
                </a>
                <a
                    href="{{ route('admin.locations.index', array_filter(['status' => 'active', 'q' => $search !== '' ? $search : null])) }}"
                    class="{{ $status === 'active' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $status === 'active' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Aktif ({{ $counts['active'] }})
                </a>
                <a
                    href="{{ route('admin.locations.index', array_filter(['status' => 'inactive', 'q' => $search !== '' ? $search : null])) }}"
                    class="{{ $status === 'inactive' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $status === 'inactive' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Nonaktif ({{ $counts['inactive'] }})
                </a>
            </div>
        </section>

        {{-- Daftar Lokasi --}}
        <section aria-label="Daftar lokasi">
            @if ($locations->isEmpty())
                <div class="py-12 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        {{ $isFiltering ? 'Tidak ada lokasi yang cocok.' : 'Belum ada data lokasi.' }}
                    </p>
                    <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                        {{ $isFiltering ? 'Ubah kata kunci pencarian atau tampilkan semua status.' : 'Tambahkan lokasi pertama untuk melengkapi master data.' }}
                    </p>
                </div>
            @else
                <div class="script-list">
                    @foreach ($locations as $location)
                        <article class="script-row" data-location-code="{{ $location->code }}">
                            <div class="flex min-w-0 flex-1 items-start gap-3.5">
                                <span
                                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md border"
                                    style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                    aria-hidden="true"
                                >
                                    <x-ui.icon name="map-pin" :size="15" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a
                                            href="{{ route('admin.locations.edit', $location) }}"
                                            class="script-row-link text-sm font-medium leading-snug"
                                            style="color: var(--text-primary);"
                                        >
                                            {{ $location->name }}
                                        </a>

                                        <span class="font-mono text-[11px]" style="color: var(--text-muted);">
                                            {{ $location->code }}
                                        </span>

                                        @if (! $location->is_active)
                                            <x-ui.badge tone="neutral" :dot="false">Nonaktif</x-ui.badge>
                                        @endif
                                    </div>

                                    @if ($location->address || $location->notes)
                                        <p class="mt-0.5 line-clamp-1 text-xs" style="color: var(--text-secondary);">
                                            {{ $location->address ?: $location->notes }}
                                        </p>
                                    @endif

                                    @php
                                        $usageParts = array_filter([
                                            $location->users_count > 0 ? "{$location->users_count} pengguna" : null,
                                            $location->purchase_requests_count > 0 ? "{$location->purchase_requests_count} PR" : null,
                                            $location->procurement_handovers_count > 0 ? "{$location->procurement_handovers_count} BAST" : null,
                                            $location->activity_reports_count > 0 ? "{$location->activity_reports_count} aktivitas" : null,
                                            $location->diagnostic_reports_count > 0 ? "{$location->diagnostic_reports_count} diagnostik" : null,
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
                                    action="{{ route('admin.locations.toggle', $location) }}"
                                    class="script-row-action"
                                >
                                    @csrf
                                    <x-ui.button
                                        type="submit"
                                        variant="ghost"
                                        size="sm"
                                        title="{{ $location->is_active ? 'Nonaktifkan lokasi' : 'Aktifkan lokasi' }}"
                                    >
                                        <span>{{ $location->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
                                    </x-ui.button>
                                </form>

                                <x-ui.button
                                    variant="ghost"
                                    size="icon"
                                    :href="route('admin.locations.edit', $location)"
                                    title="Edit {{ $location->name }}"
                                    aria-label="Edit {{ $location->name }}"
                                    class="script-row-action"
                                >
                                    <x-ui.icon name="pencil" :size="14" />
                                </x-ui.button>

                                <form
                                    method="POST"
                                    action="{{ route('admin.locations.destroy', $location) }}"
                                    data-confirm-delete="Hapus lokasi '{{ $location->name }}'?"
                                    class="script-row-action"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button
                                        type="submit"
                                        variant="ghost"
                                        size="icon"
                                        title="Hapus {{ $location->name }}"
                                        aria-label="Hapus {{ $location->name }}"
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
