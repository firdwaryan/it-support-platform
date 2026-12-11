@extends('layouts.app', ['title' => 'Monthly Report — ' . $periodLabel])

@section('content')
    @php
        $viewMode = request()->query('view') === 'list' ? 'list' : 'full';
    @endphp

    <div class="space-y-6">
        {{-- Header (Lebar Penuh, 1 Baris Rapi) --}}
        <div>
            <div class="no-print mb-2 flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('documentation.index') }}" class="hover:underline" style="color: var(--text-secondary);">Documentation &amp; Reporting</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>Monthly Report</span>
            </div>

            <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                Laporan Bulanan IT Support &mdash; {{ $periodLabel }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm" style="color: var(--text-secondary);">
                {{ $profile['company_name'] ?: $profile['app_name'] }}
                @if ($profile['it_department_name'])
                    &middot; {{ $profile['it_department_name'] }}
                @endif
            </p>
        </div>

        <x-documentation.nav />

        {{-- Toolbar Kontrol di Bawah Judul & Tab Navigasi --}}
        <div class="no-print flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Switcher Cepat: Laporan Lengkap vs Daftar Saja --}}
                <div class="inline-flex items-center gap-1 rounded-lg border p-1 text-xs" style="border-color: var(--border-default); background-color: var(--bg-surface);">
                    <a
                        href="{{ route('documentation.monthly-report', ['month' => $month]) }}"
                        class="whitespace-nowrap rounded-md px-3 py-1 font-medium transition"
                        style="{{ $viewMode === 'full' ? 'background-color: var(--bg-subtle); color: var(--text-primary);' : 'color: var(--text-secondary);' }}"
                    >
                        Laporan Lengkap
                    </a>
                    <a
                        href="{{ route('documentation.monthly-report', ['month' => $month, 'view' => 'list']) }}"
                        class="whitespace-nowrap rounded-md px-3 py-1 font-medium transition"
                        style="{{ $viewMode === 'list' ? 'background-color: var(--bg-subtle); color: var(--text-primary);' : 'color: var(--text-secondary);' }}"
                    >
                        Daftar Saja
                    </a>
                </div>

                <div class="inline-flex items-center gap-1">
                    <x-ui.button
                        variant="secondary"
                        size="sm"
                        :href="route('documentation.monthly-report', array_filter(['month' => $prevMonth, 'view' => $viewMode === 'list' ? 'list' : null]))"
                        title="Bulan sebelumnya"
                        aria-label="Bulan sebelumnya"
                    >
                        <x-ui.icon name="chevron-left" :size="14" />
                    </x-ui.button>

                    <form method="GET" action="{{ route('documentation.monthly-report') }}" class="inline-flex">
                        @if ($viewMode === 'list')
                            <input type="hidden" name="view" value="list" />
                        @endif
                        <x-ui.input
                            type="month"
                            name="month"
                            class="ui-input-field sm:w-44"
                            :value="$month"
                            aria-label="Pilih bulan laporan"
                            onchange="this.form.submit()"
                        />
                    </form>

                    <x-ui.button
                        variant="secondary"
                        size="sm"
                        :href="route('documentation.monthly-report', array_filter(['month' => $nextMonth, 'view' => $viewMode === 'list' ? 'list' : null]))"
                        title="Bulan berikutnya"
                        aria-label="Bulan berikutnya"
                    >
                        <x-ui.icon name="chevron-right" :size="14" />
                    </x-ui.button>
                </div>
            </div>

            <div class="shrink-0">
                <x-ui.export-menu
                    :xlsx-url="route('documentation.monthly-report.export-xlsx', ['month' => $month])"
                    :docx-url="route('documentation.monthly-report.export-docx', ['month' => $month])"
                    :csv-url="route('documentation.activities.export-csv', ['month' => $month])"
                />
            </div>
        </div>

        @if ($viewMode === 'full')
            {{-- Ringkasan Angka 1 Baris (Ringkas, bukan gaya dashboard) --}}
            <section class="ui-section" aria-label="Ringkasan periode">
                <div class="grid grid-cols-2 divide-y sm:grid-cols-4 sm:divide-x sm:divide-y-0" style="border-color: var(--border-subtle);">
                    <div class="px-4 py-3">
                        <p class="text-[11px]" style="color: var(--text-muted);">Total Aktivitas</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums" style="color: var(--text-primary);">
                            {{ $stats['total'] }}
                            <span class="text-xs font-normal" style="color: var(--text-secondary);">({{ $stats['total_hours'] }} jam)</span>
                        </p>
                    </div>

                    <div class="px-4 py-3" style="border-color: var(--border-subtle);">
                        <p class="text-[11px]" style="color: var(--text-muted);">Penyelesaian</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums" style="color: var(--text-primary);">
                            {{ $stats['completed'] }}/{{ $stats['total'] }}
                            <span class="text-xs font-normal" style="color: var(--text-secondary);">({{ $stats['completion_rate'] }}% tingkat selesai)</span>
                        </p>
                    </div>

                    <div class="px-4 py-3" style="border-color: var(--border-subtle);">
                        <p class="text-[11px]" style="color: var(--text-muted);">Belum Tuntas</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums" style="color: var(--text-primary);">
                            {{ $stats['in_progress'] + $stats['pending'] }}
                            <span class="text-xs font-normal" style="color: var(--text-secondary);">({{ $stats['in_progress'] }} proses, {{ $stats['pending'] }} tunda)</span>
                        </p>
                    </div>

                    <div class="px-4 py-3" style="border-color: var(--border-subtle);">
                        <p class="text-[11px]" style="color: var(--text-muted);">Diagnostik &amp; PR</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums" style="color: var(--text-primary);">
                            {{ $stats['diagnostics_total'] }} / {{ $procurementStats['total'] }}
                            <span class="text-xs font-normal" style="color: var(--text-secondary);">({{ $stats['diagnostics_issues'] }} perlu tindakan)</span>
                        </p>
                    </div>
                </div>
            </section>
        @endif

        {{-- Fokus Utama: Tabel Daftar Aktivitas Bulan Ini --}}
        <section aria-labelledby="activities-list-heading">
            <div class="mb-2.5 flex items-center justify-between gap-2">
                <h2 id="activities-list-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Daftar Aktivitas Periode {{ $periodLabel }} ({{ $activities->count() }})
                </h2>
                <a
                    href="{{ route('documentation.activities.index', ['month' => $month]) }}"
                    class="no-print text-xs hover:underline"
                    style="color: var(--text-secondary);"
                >
                    Filter di Activity Report &rarr;
                </a>
            </div>

            @if ($activities->isEmpty())
                <div class="ui-section px-5 py-10 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        Belum ada aktivitas tercatat untuk periode {{ $periodLabel }}.
                    </p>
                    <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                        Catat aktivitas harian di tab Activity Report agar daftar laporan bulanan ini terisi otomatis.
                    </p>
                </div>
            @else
                <div class="ui-section overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs sm:text-sm">
                        <thead>
                            <tr class="border-b text-[11px] uppercase tracking-wider" style="border-color: var(--border-subtle); background-color: var(--bg-subtle); color: var(--text-muted);">
                                <th class="px-3 py-2.5 font-semibold">No</th>
                                <th class="px-3 py-2.5 font-semibold">Jenis Masalah</th>
                                <th class="px-3 py-2.5 font-semibold">Tanggal</th>
                                <th class="px-3 py-2.5 font-semibold">Lokasi</th>
                                <th class="px-3 py-2.5 font-semibold">Nama User</th>
                                <th class="px-3 py-2.5 font-semibold">Kendala &amp; Solusi / Penyelesaian</th>
                                <th class="px-3 py-2.5 font-semibold text-right">Progress</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-subtle);">
                            @foreach ($activities as $idx => $activity)
                                <tr class="transition hover:opacity-95" style="border-color: var(--border-subtle);">
                                    <td class="whitespace-nowrap px-3 py-3 align-top font-mono text-xs tabular-nums" style="color: var(--text-muted);">
                                        {{ $idx + 1 }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 align-top text-xs font-medium" style="color: var(--text-secondary);">
                                        {{ $activity->categoryLabel() }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 align-top font-mono text-xs" style="color: var(--text-secondary);">
                                        {{ \App\Models\AppSetting::formatDate($activity->activity_date) }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 align-top text-xs" style="color: var(--text-secondary);">
                                        {{ $activity->location?->name ?: ($activity->department?->name ?: '-') }}
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 align-top text-xs" style="color: var(--text-primary);">
                                        {{ $activity->requester_name ?: ($activity->department?->name ?: '-') }}
                                    </td>

                                    <td class="px-3 py-3 align-top">
                                        <a
                                            href="{{ route('documentation.activities.show', $activity) }}"
                                            class="font-medium hover:underline"
                                            style="color: var(--text-primary);"
                                        >
                                            {{ $activity->title }}
                                        </a>
                                        @if ($activity->description)
                                            <p class="mt-0.5 line-clamp-1 text-xs" style="color: var(--text-secondary);">
                                                {{ $activity->description }}
                                            </p>
                                        @endif
                                        @if ($activity->resolution)
                                            <p class="mt-0.5 line-clamp-1 text-xs" style="color: var(--text-muted);">
                                                Solusi: {{ $activity->resolution }}
                                            </p>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3 align-top text-right">
                                        @if ($activity->status !== 'completed')
                                            <x-ui.badge :tone="$activity->statusTone()">
                                                {{ $activity->statusLabel() }}
                                            </x-ui.badge>
                                        @else
                                            <span class="text-xs font-medium" style="color: var(--text-muted);">Selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($viewMode === 'full')
            {{-- Rekap Ringkas per Kategori & Departemen (Di bawah daftar utama) --}}
            @if ($stats['total'] > 0)
                @php
                    $catCol = collect($byCategory);
                    $topCats = $catCol->take(5);
                    $moreCats = $catCol->slice(5);

                    $deptCol = collect($byDepartment);
                    $topDepts = $deptCol->take(5);
                    $moreDepts = $deptCol->slice(5);
                @endphp
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 md:items-stretch">
                    <section aria-labelledby="by-cat-heading" class="flex flex-col">
                        <h2 id="by-cat-heading" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                            Rekap per Kategori
                        </h2>
                        <div class="ui-section flex flex-1 flex-col">
                            @foreach ($topCats as $row)
                                <div class="ui-section-row">
                                    <span class="text-sm" style="color: var(--text-primary);">{{ $row['label'] }}</span>
                                    <span class="font-mono text-xs" style="color: var(--text-secondary);">
                                        {{ $row['count'] }} ({{ $row['pct'] }}%)
                                        @if ($row['minutes'] > 0)
                                            &middot; {{ $row['minutes'] }} mnt
                                        @endif
                                    </span>
                                </div>
                            @endforeach

                            @if ($moreCats->isNotEmpty())
                                <details class="mt-auto border-t" style="border-color: var(--border-subtle);">
                                    <summary class="cursor-pointer select-none px-4 py-2.5 text-xs font-medium transition-colors hover:bg-[var(--bg-surface-hover)]" style="color: var(--text-secondary);">
                                        Lihat {{ $moreCats->count() }} kategori lainnya
                                    </summary>
                                    <div class="divide-y border-t" style="border-color: var(--border-subtle);">
                                        @foreach ($moreCats as $row)
                                            <div class="ui-section-row">
                                                <span class="text-sm" style="color: var(--text-primary);">{{ $row['label'] }}</span>
                                                <span class="font-mono text-xs" style="color: var(--text-secondary);">
                                                    {{ $row['count'] }} ({{ $row['pct'] }}%)
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            @endif
                        </div>
                    </section>

                    <section aria-labelledby="by-dept-heading" class="flex flex-col">
                        <h2 id="by-dept-heading" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                            Rekap per Departemen
                        </h2>
                        <div class="ui-section flex flex-1 flex-col">
                            @foreach ($topDepts as $row)
                                <div class="ui-section-row">
                                    <span class="text-sm" style="color: var(--text-primary);">{{ $row['label'] }}</span>
                                    <span class="font-mono text-xs" style="color: var(--text-secondary);">
                                        {{ $row['count'] }} ({{ $row['pct'] }}%)
                                    </span>
                                </div>
                            @endforeach

                            @if ($moreDepts->isNotEmpty())
                                <details class="mt-auto border-t" style="border-color: var(--border-subtle);">
                                    <summary class="cursor-pointer select-none px-4 py-2.5 text-xs font-medium transition-colors hover:bg-[var(--bg-surface-hover)]" style="color: var(--text-secondary);">
                                        Lihat {{ $moreDepts->count() }} departemen lainnya
                                    </summary>
                                    <div class="divide-y border-t" style="border-color: var(--border-subtle);">
                                        @foreach ($moreDepts as $row)
                                            <div class="ui-section-row">
                                                <span class="text-sm" style="color: var(--text-primary);">{{ $row['label'] }}</span>
                                                <span class="font-mono text-xs" style="color: var(--text-secondary);">
                                                    {{ $row['count'] }} ({{ $row['pct'] }}%)
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            @endif
                        </div>
                    </section>
                </div>
            @endif

            {{-- Ringkasan Pengadaan IT Bulan Ini --}}
            <section aria-labelledby="monthly-procurement-heading">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <h2 id="monthly-procurement-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Ringkasan Pengadaan IT ({{ $periodLabel }})
                    </h2>
                    @if (auth()->user()?->hasPermission('procurement.view'))
                        <a
                            href="{{ route('procurement.reports', ['year' => substr($month, 0, 4), 'month' => (int) substr($month, 5, 2)]) }}"
                            class="no-print text-xs hover:underline"
                            style="color: var(--text-secondary);"
                        >
                            Buka Laporan Pengadaan &rarr;
                        </a>
                    @endif
                </div>

                <div class="ui-section">
                    <div class="grid grid-cols-2 divide-y sm:grid-cols-4 sm:divide-x sm:divide-y-0" style="border-color: var(--border-subtle);">
                        <div class="px-4 py-3">
                            <p class="text-[11px]" style="color: var(--text-muted);">Total PR</p>
                            <p class="mt-0.5 text-base font-semibold tabular-nums" style="color: var(--text-primary);">{{ $procurementStats['total'] }}</p>
                            <p class="text-[11px]" style="color: var(--text-secondary);">{{ $procurementStats['pending'] }} menunggu persetujuan</p>
                        </div>
                        <div class="px-4 py-3" style="border-color: var(--border-subtle);">
                            <p class="text-[11px]" style="color: var(--text-muted);">Proses / Selesai / BAST</p>
                            <p class="mt-0.5 text-base font-semibold tabular-nums" style="color: var(--text-primary);">{{ $procurementStats['in_progress'] + $procurementStats['completed'] }}</p>
                            <p class="text-[11px]" style="color: var(--text-secondary);">{{ $procurementStats['completed'] }} selesai &middot; {{ $procurementStats['handovers'] }} BAST</p>
                        </div>
                        <div class="px-4 py-3" style="border-color: var(--border-subtle);">
                            <p class="text-[11px]" style="color: var(--text-muted);">Total Estimasi</p>
                            <p class="mt-0.5 text-sm font-semibold tabular-nums" style="color: var(--text-primary);">{{ $procurementStats['estimated_formatted'] }}</p>
                            <p class="text-[11px]" style="color: var(--text-secondary);">PR aktif bulan ini</p>
                        </div>
                        <div class="px-4 py-3" style="border-color: var(--border-subtle);">
                            <p class="text-[11px]" style="color: var(--text-muted);">Realisasi PO</p>
                            <p class="mt-0.5 text-sm font-semibold tabular-nums" style="color: var(--text-primary);">{{ $procurementStats['actual_formatted'] }}</p>
                            <p class="text-[11px]" style="color: var(--text-secondary);">Tercatat di Purchasing</p>
                        </div>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection
