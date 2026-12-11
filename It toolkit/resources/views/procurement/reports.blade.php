@extends('layouts.app', ['title' => 'Laporan Pengadaan — ' . $periodLabel])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div class="min-w-0">
                <div class="no-print mb-2 flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('procurement.index') }}" class="hover:underline" style="color: var(--text-secondary);">Procurement Management</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Laporan</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Laporan Pengadaan IT — {{ $periodLabel }}
                </h1>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                    {{ $companyProfile['company_name'] ?: $companyProfile['app_name'] }}
                    @if ($companyProfile['it_department_name'])
                        &middot; {{ $companyProfile['it_department_name'] }}
                    @endif
                </p>
                @if (! empty($companyProfile['company_address']))
                    <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                        {{ $companyProfile['company_address'] }}
                    </p>
                @endif
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                <x-ui.export-menu
                    :xlsx-url="route('procurement.reports.export-xlsx', ['year' => $year, 'month' => $month ?? 'all', 'q' => $search])"
                    :docx-url="route('procurement.reports.export-docx', ['year' => $year, 'month' => $month ?? 'all', 'q' => $search])"
                    :csv-url="route('procurement.reports.export-csv', ['year' => $year, 'month' => $month ?? 'all', 'q' => $search])"
                />

                <x-ui.button variant="secondary" size="sm" :href="route('procurement.activities')">
                    <x-ui.icon name="history" :size="14" />
                    <span>Log Aktivitas</span>
                </x-ui.button>
            </div>
        </div>

        <x-procurement.nav />

        {{-- Pencarian & Filter Periode (Sejajar Penuh) --}}
        <form method="GET" action="{{ route('procurement.reports') }}" class="no-print flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="min-w-0 flex-1">
                <x-ui.input
                    type="search"
                    name="q"
                    icon="search"
                    placeholder="Cari nomor NK/PR, item, pemohon, vendor, atau divisi..."
                    :value="$search"
                    aria-label="Cari laporan pengadaan"
                />
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <select name="month" class="ui-select w-44" aria-label="Pilih bulan" onchange="this.form.submit()">
                    <option value="all" @selected($month === null)>Semua Bulan</option>
                    @foreach ($months as $num => $name)
                        <option value="{{ $num }}" @selected($month === $num)>{{ $name }}</option>
                    @endforeach
                </select>

                <select name="year" class="ui-select w-28" aria-label="Pilih tahun" onchange="this.form.submit()">
                    @for ($y = (int) now()->format('Y') + 1; $y >= (int) now()->format('Y') - 3; $y--)
                        <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                    @endfor
                </select>

                <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                @if ($search !== '' || $month !== null)
                    <x-ui.button variant="ghost" size="sm" :href="route('procurement.reports', ['year' => $year])">Reset</x-ui.button>
                @endif
            </div>
        </form>

        {{-- Ringkasan Angka (4 Kartu Sejajar) --}}
        <section class="grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Ringkasan laporan pengadaan">
            <div class="ui-section p-4 sm:p-5">
                <p class="text-xs" style="color: var(--text-muted);">Total PR / NK</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                    {{ $summary['total_pr'] }}
                </p>
                <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">
                    {{ $summary['approved_or_beyond'] }} disetujui / diproses
                </p>
            </div>

            <div class="ui-section p-4 sm:p-5">
                <p class="text-xs" style="color: var(--text-muted);">Diterima / Selesai</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                    {{ $summary['completed'] }}
                </p>
                <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Pengadaan tuntas</p>
            </div>

            <div class="ui-section p-4 sm:p-5">
                <p class="text-xs" style="color: var(--text-muted);">Total Estimasi (Aktif)</p>
                <p class="mt-1 text-lg font-semibold tabular-nums sm:text-xl" style="color: var(--text-primary);">
                    {{ $formatter->formatMoney($summary['estimated_total']) }}
                </p>
                <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Di luar PR ditolak/batal</p>
            </div>

            <div class="ui-section p-4 sm:p-5">
                <p class="text-xs" style="color: var(--text-muted);">Total Realisasi PO</p>
                <p class="mt-1 text-lg font-semibold tabular-nums sm:text-xl" style="color: var(--text-primary);">
                    {{ $formatter->formatMoney($summary['actual_total']) }}
                </p>
                <p class="mt-0.5 text-[11px]" style="color: var(--text-secondary);">Tercatat di Purchasing</p>
            </div>
        </section>

        @if ($requests->isNotEmpty())
            @php
                $catCollection = collect($byCategory);
                $topCategories = $catCollection->take(4);
                $moreCategories = $catCollection->slice(4);

                $deptCollection = collect($byDepartment);
                $topDepartments = $deptCollection->take(4);
                $moreDepartments = $deptCollection->slice(4);
            @endphp

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 md:items-stretch">
                <section aria-labelledby="rep-cat-heading" class="flex flex-col">
                    <div class="mb-2.5 flex items-center justify-between">
                        <h2 id="rep-cat-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                            Top Spending per Kategori
                        </h2>
                        <span class="text-[11px]" style="color: var(--text-muted);">{{ $catCollection->count() }} kategori</span>
                    </div>
                    <div class="ui-section flex flex-1 flex-col">
                        @foreach ($topCategories as $row)
                            <div class="ui-section-row">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-medium" style="color: var(--text-primary);">{{ $row['label'] }}</p>
                                    <p class="text-[11px]" style="color: var(--text-muted);">{{ $row['count'] }} PR</p>
                                </div>
                                <div class="shrink-0 text-right text-xs tabular-nums">
                                    <p class="font-medium" style="color: var(--text-primary);">{{ $formatter->formatMoney($row['actual'] > 0 ? $row['actual'] : $row['estimated']) }}</p>
                                    @if ($row['actual'] > 0 && abs($row['actual'] - $row['estimated']) >= 1)
                                        <p class="text-[11px]" style="color: var(--text-muted);">Estimasi {{ $formatter->formatMoney($row['estimated']) }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        @if ($moreCategories->isNotEmpty())
                            <details class="mt-auto border-t" style="border-color: var(--border-subtle);">
                                <summary class="cursor-pointer select-none px-4 py-2.5 text-xs font-medium transition-colors hover:bg-[var(--bg-surface-hover)]" style="color: var(--text-secondary);">
                                    Lihat {{ $moreCategories->count() }} kategori lainnya
                                </summary>
                                <div class="divide-y border-t" style="border-color: var(--border-subtle);">
                                    @foreach ($moreCategories as $row)
                                        <div class="ui-section-row">
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-medium" style="color: var(--text-primary);">{{ $row['label'] }}</p>
                                                <p class="text-[11px]" style="color: var(--text-muted);">{{ $row['count'] }} PR</p>
                                            </div>
                                            <div class="shrink-0 text-right text-xs tabular-nums">
                                                <p class="font-medium" style="color: var(--text-primary);">{{ $formatter->formatMoney($row['actual'] > 0 ? $row['actual'] : $row['estimated']) }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>
                </section>

                <section aria-labelledby="rep-dept-heading" class="flex flex-col">
                    <div class="mb-2.5 flex items-center justify-between">
                        <h2 id="rep-dept-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                            Top Spending per Departemen
                        </h2>
                        <span class="text-[11px]" style="color: var(--text-muted);">{{ $deptCollection->count() }} departemen</span>
                    </div>
                    <div class="ui-section flex flex-1 flex-col">
                        @foreach ($topDepartments as $row)
                            <div class="ui-section-row">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-medium" style="color: var(--text-primary);">{{ $row['name'] }}</p>
                                    <p class="text-[11px]" style="color: var(--text-muted);">{{ $row['count'] }} PR</p>
                                </div>
                                <div class="shrink-0 text-right text-xs tabular-nums">
                                    <p class="font-medium" style="color: var(--text-primary);">{{ $formatter->formatMoney($row['actual'] > 0 ? $row['actual'] : $row['estimated']) }}</p>
                                    @if ($row['actual'] > 0 && abs($row['actual'] - $row['estimated']) >= 1)
                                        <p class="text-[11px]" style="color: var(--text-muted);">Estimasi {{ $formatter->formatMoney($row['estimated']) }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        @if ($moreDepartments->isNotEmpty())
                            <details class="mt-auto border-t" style="border-color: var(--border-subtle);">
                                <summary class="cursor-pointer select-none px-4 py-2.5 text-xs font-medium transition-colors hover:bg-[var(--bg-surface-hover)]" style="color: var(--text-secondary);">
                                    Lihat {{ $moreDepartments->count() }} departemen lainnya
                                </summary>
                                <div class="divide-y border-t" style="border-color: var(--border-subtle);">
                                    @foreach ($moreDepartments as $row)
                                        <div class="ui-section-row">
                                            <div class="min-w-0">
                                                <p class="truncate text-xs font-medium" style="color: var(--text-primary);">{{ $row['name'] }}</p>
                                                <p class="text-[11px]" style="color: var(--text-muted);">{{ $row['count'] }} PR</p>
                                            </div>
                                            <div class="shrink-0 text-right text-xs tabular-nums">
                                                <p class="font-medium" style="color: var(--text-primary);">{{ $formatter->formatMoney($row['actual'] > 0 ? $row['actual'] : $row['estimated']) }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>
                </section>
            </div>

            <section aria-labelledby="rep-list-heading">
                <h2 id="rep-list-heading" class="mb-2.5 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Daftar Purchase Request Periode {{ $periodLabel }} ({{ $requests->count() }})
                </h2>
                <div class="ui-section overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs sm:text-sm">
                        <thead>
                            <tr class="border-b text-[11px] uppercase tracking-wider" style="border-color: var(--border-subtle); background-color: var(--bg-subtle); color: var(--text-muted);">
                                <th class="px-4 py-2.5 font-semibold">No. PR / NK</th>
                                <th class="px-4 py-2.5 font-semibold">Item &amp; Pemohon</th>
                                <th class="px-4 py-2.5 font-semibold">Divisi</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Nilai</th>
                                <th class="px-4 py-2.5 text-right font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-subtle);">
                            @foreach ($requests as $pr)
                                <tr
                                    class="cursor-pointer transition-colors hover:bg-[var(--bg-surface-hover)]"
                                    style="border-color: var(--border-subtle);"
                                    onclick="window.location='{{ route('procurement.requests.show', $pr) }}'"
                                >
                                    <td class="whitespace-nowrap px-4 py-3 align-top font-mono text-xs font-medium" style="color: var(--text-primary);">
                                        <a href="{{ route('procurement.requests.show', $pr) }}" class="hover:underline">
                                            {{ $pr->pr_number }}
                                        </a>
                                        <div class="mt-0.5 text-[11px] font-normal" style="color: var(--text-muted);">
                                            {{ $pr->created_at?->format('d/m/Y') }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <p class="font-medium" style="color: var(--text-primary);">{{ $pr->title }}</p>
                                        <p class="mt-0.5 text-[11px]" style="color: var(--text-muted);">
                                            {{ $pr->requesterDisplayName() }}
                                            @if ($pr->vendor_name)
                                                &middot; Vendor: {{ $pr->vendor_name }}
                                            @endif
                                            @if (($pr->handovers_count ?? 0) > 0)
                                                &middot; {{ $pr->handovers_count }} BAST Serah Terima
                                            @endif
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 align-top text-xs" style="color: var(--text-secondary);">
                                        {{ $pr->department?->name ?? 'Umum' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right align-top font-mono text-xs font-medium tabular-nums" style="color: var(--text-primary);">
                                        {{ $pr->formatMoney($pr->actual_total ?: $pr->estimated_total) }}
                                        <div class="text-[10px] font-normal" style="color: var(--text-muted);">
                                            {{ $pr->actual_total ? 'Realisasi PO' : 'Estimasi' }}
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right align-top">
                                        <x-ui.badge :tone="$pr->statusTone()">{{ $pr->statusLabel() }}</x-ui.badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <div class="ui-section px-6 py-12 text-center">
                <p class="text-sm font-medium" style="color: var(--text-primary);">
                    Belum ada data pengadaan pada periode {{ $periodLabel }}.
                </p>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    Pilih bulan lain atau ubah filter ke &ldquo;Semua Bulan&rdquo; untuk melihat rekap tahunan.
                </p>
            </div>
        @endif
    </div>
@endsection
