@extends('layouts.app', ['title' => 'Master Pemasok & Vendor'])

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
                    <span>Pemasok</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Master Pemasok &amp; Vendor
                </h1>
            </div>

            <x-admin.csv-actions
                exportRoute="admin.suppliers.export-csv"
                importRoute="admin.suppliers.import-csv"
                addRoute="admin.suppliers.create"
                addLabel="Tambah Pemasok"
            />
        </div>

        <x-admin.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert tone="warning">{{ session('error') }}</x-ui.alert>
        @endif

        <section aria-label="Pencarian dan filter pemasok">
            <form method="GET" action="{{ route('admin.suppliers.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                <div class="min-w-0 flex-1">
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        class="ui-input-field"
                        :value="$search"
                        placeholder="Cari nama vendor, PIC, kota, telepon, atau email..."
                        aria-label="Cari pemasok"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select name="status" class="ui-select w-full sm:w-44" aria-label="Filter status pemasok" onchange="this.form.submit()">
                        <option value="">Semua Status ({{ $counts['all'] }})</option>
                        <option value="active" @selected($status === 'active')>Aktif ({{ $counts['active'] }})</option>
                        <option value="inactive" @selected($status === 'inactive')>Nonaktif ({{ $counts['inactive'] }})</option>
                    </select>

                    <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                    @if ($isFiltering)
                        <x-ui.button variant="ghost" size="sm" :href="route('admin.suppliers.index')">
                            <x-ui.icon name="x" :size="13" />
                            <span>Reset</span>
                        </x-ui.button>
                    @endif
                </div>
            </form>
        </section>

        <section aria-label="Daftar pemasok">
            @if ($suppliers->isEmpty())
                <div class="py-12 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        {{ $isFiltering ? 'Tidak ada pemasok yang cocok.' : 'Belum ada data pemasok.' }}
                    </p>
                </div>
            @else
                <div class="script-list">
                    @foreach ($suppliers as $supplier)
                        <article class="script-row">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a
                                        href="{{ route('admin.suppliers.edit', $supplier) }}"
                                        class="script-row-link text-sm font-medium leading-snug"
                                        style="color: var(--text-primary);"
                                    >
                                        {{ $supplier->name }}
                                    </a>

                                    @if ($supplier->city)
                                        <span class="text-xs" style="color: var(--text-muted);">{{ $supplier->city }}</span>
                                    @endif

                                    <x-ui.badge :tone="$supplier->trashed() ? 'neutral' : 'available'">
                                        {{ $supplier->trashed() ? 'Nonaktif' : 'Aktif' }}
                                    </x-ui.badge>
                                </div>

                                <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                    {{ collect([$supplier->contact, $supplier->phone, $supplier->email])->filter()->implode(' · ') ?: 'Belum ada kontak tercatat.' }}
                                    @if ((int) ($supplier->purchase_requests_count ?? 0) > 0)
                                        <span style="color: var(--text-muted);">
                                            &middot; Terhubung: {{ $supplier->purchase_requests_count }} PR
                                        </span>
                                    @endif
                                </p>
                            </div>

                            <div class="script-row-action flex shrink-0 items-center gap-1">
                                <form method="POST" action="{{ route('admin.suppliers.toggle', $supplier) }}" class="inline-flex">
                                    @csrf
                                    <x-ui.button type="submit" variant="ghost" size="sm">
                                        <span>{{ $supplier->trashed() ? 'Aktifkan' : 'Nonaktifkan' }}</span>
                                    </x-ui.button>
                                </form>

                                <x-ui.button
                                    variant="ghost"
                                    size="icon"
                                    :href="route('admin.suppliers.edit', $supplier)"
                                    title="Edit pemasok"
                                    aria-label="Edit {{ $supplier->name }}"
                                >
                                    <x-ui.icon name="edit" :size="14" />
                                </x-ui.button>

                                <form
                                    method="POST"
                                    action="{{ route('admin.suppliers.destroy', $supplier) }}"
                                    class="inline-flex"
                                    onsubmit="return confirm('Hapus permanen pemasok {{ addslashes($supplier->name) }}?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button
                                        type="submit"
                                        variant="ghost"
                                        size="icon"
                                        title="Hapus permanen"
                                        aria-label="Hapus {{ $supplier->name }}"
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
