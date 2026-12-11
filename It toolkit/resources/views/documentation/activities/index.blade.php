@extends('layouts.app', ['title' => 'Activity Report'])

@section('content')
    @php
        $isFiltering = $search !== '' || $selectedStatus !== '' || $selectedCategory !== '' || $selectedDepartment !== null || $month !== '';
        $canManageDocs = auth()->user()?->hasPermission('docs.manage') ?? false;
        $baseFilterParams = array_filter([
            'q' => $search ?: null,
            'category' => $selectedCategory ?: null,
            'department' => $selectedDepartment,
            'month' => $month ?: null,
        ]);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="no-print mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('documentation.index') }}" class="hover:underline" style="color: var(--text-secondary);">Documentation &amp; Reporting</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Activity Report</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Activity Report
                </h1>
                <p class="mt-1 text-xs sm:text-sm" style="color: var(--text-secondary);">
                    Catatan pekerjaan harian tim IT yang otomatis direkap ke Monthly Report.
                </p>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                <x-ui.export-menu
                    :xlsx-url="route('documentation.activities.export-xlsx', request()->only(['q', 'status', 'category', 'department', 'month']))"
                    :docx-url="route('documentation.activities.export-docx', request()->only(['q', 'status', 'category', 'department', 'month']))"
                    :csv-url="route('documentation.activities.export-csv', request()->only(['q', 'status', 'category', 'department', 'month']))"
                />

                @if ($canManageDocs)
                    <x-ui.import-button :action="route('documentation.activities.import')" label="Impor" />

                    <x-ui.button variant="primary" size="sm" :href="route('documentation.activities.create')" class="shrink-0">
                        <x-ui.icon name="plus" :size="14" />
                        <span>Catat Aktivitas</span>
                    </x-ui.button>
                @endif
            </div>
        </div>

        <x-documentation.nav />

        @if (session('status'))
            <x-ui.alert tone="success" class="no-print">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Strip Ringkasan Klikable (Filter cepat sesuai prioritas teknisi) --}}
        <section class="no-print ui-section" aria-label="Ringkasan status aktivitas">
            <div class="grid grid-cols-2 divide-y sm:grid-cols-4 sm:divide-x sm:divide-y-0" style="border-color: var(--border-subtle);">
                <a
                    href="{{ route('documentation.activities.index', $baseFilterParams) }}"
                    class="block p-4 transition hover:opacity-90"
                    style="{{ $selectedStatus === '' ? 'background-color: var(--bg-subtle);' : '' }}"
                >
                    <p class="text-xs" style="color: var(--text-muted);">Semua Aktivitas</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums" style="color: var(--text-primary);">{{ $matchingTotal }}</p>
                    <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Tampilkan semua</p>
                </a>

                <a
                    href="{{ route('documentation.activities.index', array_merge($baseFilterParams, ['status' => 'in_progress'])) }}"
                    class="block p-4 transition hover:opacity-90"
                    style="border-color: var(--border-subtle); {{ $selectedStatus === 'in_progress' ? 'background-color: var(--bg-subtle);' : '' }}"
                >
                    <p class="text-xs" style="color: var(--text-muted);">Sedang Proses</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums" style="color: var(--text-primary);">{{ $statusCounts['in_progress'] ?? 0 }}</p>
                    <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Butuh diselesaikan</p>
                </a>

                <a
                    href="{{ route('documentation.activities.index', array_merge($baseFilterParams, ['status' => 'pending'])) }}"
                    class="block p-4 transition hover:opacity-90"
                    style="border-color: var(--border-subtle); {{ $selectedStatus === 'pending' ? 'background-color: var(--bg-subtle);' : '' }}"
                >
                    <p class="text-xs" style="color: var(--text-muted);">Tertunda</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums" style="color: var(--text-primary);">{{ $statusCounts['pending'] ?? 0 }}</p>
                    <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Menunggu konfirmasi/barang</p>
                </a>

                <a
                    href="{{ route('documentation.activities.index', array_merge($baseFilterParams, ['status' => 'completed'])) }}"
                    class="block p-4 transition hover:opacity-90"
                    style="border-color: var(--border-subtle); {{ $selectedStatus === 'completed' ? 'background-color: var(--bg-subtle);' : '' }}"
                >
                    <p class="text-xs" style="color: var(--text-muted);">Selesai</p>
                    <p class="mt-1 text-xl font-semibold tabular-nums" style="color: var(--text-primary);">{{ $statusCounts['completed'] ?? 0 }}</p>
                    <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Masuk rekap bulanan</p>
                </a>
            </div>
        </section>

        {{-- Pencarian & Filter --}}
        <section class="no-print space-y-2.5" aria-label="Pencarian dan filter aktivitas">
            <form method="GET" action="{{ route('documentation.activities.index') }}" class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                @if ($selectedStatus !== '')
                    <input type="hidden" name="status" value="{{ $selectedStatus }}" />
                @endif

                <div class="sm:col-span-4">
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        class="ui-input-field"
                        :value="$search"
                        placeholder="Cari kode, judul, pemohon, atau uraian..."
                        aria-label="Cari aktivitas"
                    />
                </div>

                <div class="sm:col-span-3">
                    <x-ui.select name="category" aria-label="Filter kategori" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected($selectedCategory === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="sm:col-span-3">
                    <x-ui.select name="department" aria-label="Filter departemen" onchange="this.form.submit()">
                        <option value="">Semua Departemen</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected($selectedDepartment === $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <x-ui.input
                        type="month"
                        name="month"
                        class="ui-input-field"
                        :value="$month"
                        aria-label="Filter bulan"
                        onchange="this.form.submit()"
                    />
                </div>
            </form>

            @if ($isFiltering)
                <div class="flex justify-end text-xs">
                    <a href="{{ route('documentation.activities.index') }}" class="hover:underline" style="color: var(--text-secondary);">
                        Reset semua filter
                    </a>
                </div>
            @endif
        </section>

        {{-- Daftar Aktivitas --}}
        <section aria-label="Daftar aktivitas">
            @if ($activities->isEmpty())
                <div class="py-14 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        {{ $isFiltering ? 'Tidak ada aktivitas yang cocok.' : 'Belum ada Activity Report tercatat.' }}
                    </p>
                    <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                        {{ $isFiltering ? 'Coba ubah filter status, kategori, atau periode bulan.' : 'Mulai catat pekerjaan harian agar Monthly Report terisi otomatis.' }}
                    </p>
                </div>
            @else
                <div class="script-list">
                    @foreach ($activities as $activity)
                        <article class="script-row" data-activity-code="{{ $activity->activity_code }}">
                            <a href="{{ route('documentation.activities.show', $activity) }}" class="script-row-link gap-3.5">
                                <span
                                    class="flex h-9 w-9 shrink-0 flex-col items-center justify-center rounded-md border font-mono leading-tight"
                                    style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                >
                                    <span class="text-xs font-semibold">{{ $activity->activity_date?->format('d') }}</span>
                                    <span class="text-[9px] uppercase">{{ $activity->activity_date?->format('M') }}</span>
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <p class="truncate text-sm font-medium" style="color: var(--text-primary);">
                                            {{ $activity->title }}
                                        </p>
                                        <span class="shrink-0 font-mono text-[11px]" style="color: var(--text-muted);">
                                            {{ $activity->activity_code }}
                                        </span>
                                    </div>

                                    <p class="mt-0.5 truncate text-xs" style="color: var(--text-secondary);">
                                        {{ $activity->description }}
                                    </p>

                                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px]" style="color: var(--text-muted);">
                                        <span>{{ $activity->categoryLabel() }}</span>
                                        @if ($activity->department)
                                            <span aria-hidden="true">&middot;</span>
                                            <span>{{ $activity->department->name }}</span>
                                        @endif
                                        @if ($activity->requester_name)
                                            <span aria-hidden="true">&middot;</span>
                                            <span>Pemohon: {{ $activity->requester_name }}</span>
                                        @endif
                                        @if ($activity->technician)
                                            <span aria-hidden="true">&middot;</span>
                                            <span>{{ $activity->technician->name }}</span>
                                        @endif
                                        @if ($activity->duration_minutes)
                                            <span aria-hidden="true">&middot;</span>
                                            <span>{{ $activity->formattedDuration() }}</span>
                                        @endif
                                    </div>
                                </div>
                            </a>

                            <div class="flex shrink-0 items-center gap-2">
                                @if ($activity->status !== 'completed')
                                    <x-ui.badge :tone="$activity->statusTone()">
                                        {{ $activity->statusLabel() }}
                                    </x-ui.badge>
                                @else
                                    <span class="text-xs font-medium" style="color: var(--text-muted);">Selesai</span>
                                @endif

                                <span class="script-row-chevron flex h-7 w-5 items-center justify-center" aria-hidden="true">
                                    <x-ui.icon name="chevron-right" :size="15" />
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($activities->hasPages())
                    <div class="no-print pt-4">
                        {{ $activities->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
