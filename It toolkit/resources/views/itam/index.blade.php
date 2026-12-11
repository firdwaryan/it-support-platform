@extends('layouts.app', ['title' => 'IT Asset Management (ITAM)'])

@section('content')
    @php
        $hasActiveFilter = $q !== '' || $selectedStatus !== null || $selectedDepartment !== null || $selectedLocation !== null;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>IT Asset Management</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    IT Asset Management (ITAM)
                </h1>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                    Inventaris perangkat terintegrasi langsung melalui database bersama <span class="font-mono">it_platform</span>.
                </p>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                <x-ui.export-menu
                    :xlsx-url="route('itam.export-xlsx', request()->only(['q', 'status', 'department', 'location']))"
                    :docx-url="route('itam.export-docx', request()->only(['q', 'status', 'department', 'location']))"
                    :csv-url="route('itam.export-csv', request()->only(['q', 'status', 'department', 'location']))"
                />

                @if ($itamStatus['is_connected'])
                    <x-ui.button variant="primary" size="sm" :href="$itamStatus['launch_url'] ?? $itamStatus['url']" target="_blank" rel="noopener noreferrer">
                        <span>Buka Aplikasi ITAM</span>
                        <x-ui.icon name="external-link" :size="14" />
                    </x-ui.button>
                @endif
            </div>
        </div>

        {{-- Ringkasan Aset --}}
        <section class="ui-section" aria-label="Ringkasan aset ITAM">
            <div class="grid grid-cols-2 divide-y sm:grid-cols-4 sm:divide-x sm:divide-y-0" style="border-color: var(--border-subtle);">
                <div class="p-4 sm:p-5">
                    <p class="text-xs" style="color: var(--text-muted);">Total Aset</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $summary['total'] }}
                    </p>
                    <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Terdaftar di ITAM</p>
                </div>

                <div class="p-4 sm:p-5" style="border-color: var(--border-subtle);">
                    <p class="text-xs" style="color: var(--text-muted);">Siap Digunakan</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $summary['deployable'] }}
                    </p>
                    <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Status deployable</p>
                </div>

                <div class="p-4 sm:p-5" style="border-color: var(--border-subtle);">
                    <p class="text-xs" style="color: var(--text-muted);">Sedang Dipakai</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $summary['assigned'] }}
                    </p>
                    <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Sudah check-out ke pemakai</p>
                </div>

                <div class="p-4 sm:p-5" style="border-color: var(--border-subtle);">
                    <p class="text-xs" style="color: var(--text-muted);">Perbaikan / Rusak</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $summary['issues'] }}
                    </p>
                    <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Perlu perhatian teknis</p>
                </div>
            </div>
        </section>

        {{-- Pencarian & Filter --}}
        <form method="GET" action="{{ route('itam.index') }}" class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
            <div class="min-w-0 flex-1">
                <x-ui.input
                    type="search"
                    name="q"
                    icon="search"
                    placeholder="Cari asset tag, serial number, hostname, IP, model, atau departemen..."
                    :value="$q"
                    aria-label="Cari aset ITAM"
                />
            </div>

            <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-center">
                <select name="status" class="ui-select w-full sm:w-44" aria-label="Filter status aset" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->id }}" @selected($selectedStatus === $st->id)>{{ $st->name }}</option>
                    @endforeach
                </select>

                <select name="department" class="ui-select w-full sm:w-52" aria-label="Filter departemen" onchange="this.form.submit()">
                    <option value="">Semua Departemen</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected($selectedDepartment === $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>

                <select name="location" class="ui-select w-full sm:w-48" aria-label="Filter lokasi" onchange="this.form.submit()">
                    <option value="">Semua Lokasi</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected($selectedLocation === $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                    @if ($hasActiveFilter)
                        <x-ui.button variant="ghost" size="sm" :href="route('itam.index')">Reset</x-ui.button>
                    @endif
                </div>
            </div>
        </form>

        {{-- Daftar Aset --}}
        @if ($assets->isEmpty())
            <div class="ui-section px-6 py-12 text-center">
                <p class="text-sm font-medium" style="color: var(--text-primary);">
                    {{ $hasActiveFilter ? 'Tidak ada aset yang cocok dengan filter.' : 'Belum ada data aset di inventaris ITAM.' }}
                </p>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    {{ $hasActiveFilter ? 'Coba ubah kata kunci pencarian atau pilih status lain.' : 'Tambahkan perangkat melalui aplikasi ITAM; datanya akan otomatis muncul di sini karena memakai database bersama.' }}
                </p>
                @if ($itamStatus['is_connected'] && ! $hasActiveFilter)
                    <div class="mt-4">
                        <x-ui.button variant="secondary" size="sm" :href="$itamStatus['url']" target="_blank" rel="noopener noreferrer">
                            <span>Buka Aplikasi ITAM</span>
                            <x-ui.icon name="external-link" :size="13" />
                        </x-ui.button>
                    </div>
                @endif
            </div>
        @else
            <div class="script-list">
                @foreach ($assets as $asset)
                    <div class="script-row">
                        <a href="{{ route('itam.show', $asset) }}" class="script-row-link">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($asset->asset_tag)
                                        <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">
                                            {{ $asset->asset_tag }}
                                        </span>
                                    @endif
                                    @if ($asset->statusLabel)
                                        <x-ui.badge :tone="$asset->statusLabel->tone()">{{ $asset->statusLabel->name }}</x-ui.badge>
                                    @endif
                                    @if ($asset->model?->category)
                                        <span class="text-[11px]" style="color: var(--text-muted);">&middot; {{ $asset->model->category->name }}</span>
                                    @endif
                                </div>

                                <p class="mt-1 truncate text-sm font-semibold" style="color: var(--text-primary);">
                                    {{ $asset->displayName() }}
                                </p>

                                <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs" style="color: var(--text-secondary);">
                                    @if ($asset->serial)
                                        <span class="font-mono">S/N: {{ $asset->serial }}</span>
                                    @endif
                                    @if ($asset->model)
                                        <span>&middot; {{ $asset->model->name }}</span>
                                    @endif
                                    @if ($asset->assignee)
                                        <span>&middot; Pemakai: {{ $asset->assignee->name }}</span>
                                    @endif
                                    @if ($asset->department)
                                        <span>&middot; {{ $asset->department->name }}</span>
                                    @endif
                                    @if ($asset->location)
                                        <span>&middot; {{ $asset->location->name }}</span>
                                    @endif
                                </p>
                            </div>
                        </a>

                        <div class="flex shrink-0 items-center gap-2 pl-2">
                            <span class="script-row-chevron flex h-7 w-5 items-center justify-center" aria-hidden="true">
                                <x-ui.icon name="chevron-right" :size="16" />
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $assets->links() }}
            </div>
        @endif
    </div>
@endsection
