@extends('layouts.app', ['title' => 'Procurement Management'])

@section('content')
    @php
        $canCreate = auth()->user()?->hasPermission('procurement.create') ?? false;
        $selectedYear = $filters['year'] ?? null;
        $perPage = (int) ($filters['per_page'] ?? 20);
        $hasActiveFilter = filled($filters['status'])
            || filled($filters['category'])
            || filled($filters['priority'])
            || filled($filters['department_id'])
            || filled($filters['q'])
            || filled($selectedYear);
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="no-print mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Procurement Management</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Procurement Management
                </h1>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                <x-ui.export-menu
                    :xlsx-url="route('procurement.export-xlsx', request()->only(['status', 'category', 'priority', 'department', 'year', 'q']))"
                    :docx-url="route('procurement.export-docx', request()->only(['status', 'category', 'priority', 'department', 'year', 'q']))"
                    :csv-url="route('procurement.export-csv', request()->only(['status', 'category', 'priority', 'department', 'year', 'q']))"
                />

                @if ($canCreate)
                    <x-ui.import-button :action="route('procurement.import')" label="Impor" />

                    <x-ui.button variant="primary" size="sm" :href="route('procurement.requests.create')">
                        <x-ui.icon name="plus" :size="14" />
                        <span>Buat PR</span>
                    </x-ui.button>
                @endif
            </div>
        </div>

        <x-procurement.nav />

        @if (session('status'))
            <x-ui.alert tone="success" class="no-print">{{ session('status') }}</x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert tone="warning" class="no-print">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- Ringkasan Status Interaktif (1-klik untuk menyaring daftar PR) --}}
        @php
            $activeStatus = (string) ($filters['status'] ?? '');
            $scopeParams = array_filter(['year' => $selectedYear]);
        @endphp
        <section class="ui-section" aria-label="Ringkasan pengadaan">
            <div class="grid grid-cols-2 divide-y sm:grid-cols-4 sm:divide-x sm:divide-y-0" style="border-color: var(--border-subtle);">
                <a
                    href="{{ route('procurement.index', $scopeParams) }}"
                    class="block px-4 py-3.5 transition-colors hover:bg-[var(--bg-surface-hover)]"
                    @if ($activeStatus === '' && ! $hasActiveFilter) style="background-color: var(--bg-subtle);" @endif
                >
                    <p class="text-xs" style="color: var(--text-muted);">Total PR</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $summary['total'] }}
                    </p>
                </a>

                <a
                    href="{{ route('procurement.index', array_merge($scopeParams, ['status' => 'submitted'])) }}"
                    class="block px-4 py-3.5 transition-colors hover:bg-[var(--bg-surface-hover)]"
                    style="border-color: var(--border-subtle); {{ $activeStatus === 'submitted' ? 'background-color: var(--bg-subtle);' : '' }}"
                >
                    <p class="text-xs" style="color: var(--text-muted);">Menunggu Persetujuan</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $summary['pending'] }}
                    </p>
                </a>

                <a
                    href="{{ route('procurement.index', array_merge($scopeParams, ['status' => 'ordered'])) }}"
                    class="block px-4 py-3.5 transition-colors hover:bg-[var(--bg-surface-hover)]"
                    style="border-color: var(--border-subtle); {{ $activeStatus === 'ordered' ? 'background-color: var(--bg-subtle);' : '' }}"
                >
                    <p class="text-xs" style="color: var(--text-muted);">Proses Purchasing</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $summary['in_progress'] }}
                    </p>
                </a>

                <a
                    href="{{ route('procurement.index', array_merge($scopeParams, ['status' => 'completed'])) }}"
                    class="block px-4 py-3.5 transition-colors hover:bg-[var(--bg-surface-hover)]"
                    style="border-color: var(--border-subtle); {{ $activeStatus === 'completed' ? 'background-color: var(--bg-subtle);' : '' }}"
                >
                    <p class="text-xs" style="color: var(--text-muted);">Diterima / Selesai</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $summary['completed'] }}
                    </p>
                </a>
            </div>
        </section>

        {{-- Pencarian & Filter --}}
        <form method="GET" action="{{ route('procurement.index') }}" class="no-print space-y-2.5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <div class="min-w-0 flex-1">
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        placeholder="Cari nomor PR, item, pemohon, supplier, atau nomor PO..."
                        :value="$filters['q']"
                        aria-label="Cari Purchase Request"
                    />
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <x-ui.button type="submit" variant="secondary" size="sm">Terapkan</x-ui.button>

                    @if ($hasActiveFilter)
                        <x-ui.button variant="ghost" size="sm" :href="route('procurement.index')">Reset</x-ui.button>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                <select name="year" class="ui-select w-full" aria-label="Filter periode tahun" onchange="this.form.submit()">
                    <option value="">Semua Tahun</option>
                    @foreach ($availableYears as $yr)
                        <option value="{{ $yr }}" @selected((int) $selectedYear === $yr)>{{ $yr }}</option>
                    @endforeach
                </select>

                <select name="status" class="ui-select w-full" aria-label="Filter status" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>
                            {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
                        </option>
                    @endforeach
                </select>

                <select name="category" class="ui-select w-full" aria-label="Filter kategori" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>

                <select name="department" class="ui-select w-full" aria-label="Filter departemen" onchange="this.form.submit()">
                    <option value="">Semua Departemen</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((int) $filters['department_id'] === $dept->id)>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs" style="color: var(--text-muted);">
                <span>{{ $requests->total() }} PR ditemukan</span>
                <div class="inline-flex items-center gap-2">
                    <span>Tampilkan</span>
                    <select name="per_page" class="ui-select" style="width: 96px; height: 32px; padding: 0 2rem 0 0.75rem;" aria-label="Jumlah per halaman" onchange="this.form.submit()">
                        @foreach ([10, 20, 50] as $opt)
                            <option value="{{ $opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                    <span>per halaman</span>
                </div>
            </div>
        </form>

        {{-- Tabel Daftar PR --}}
        @if ($requests->isEmpty())
            <div class="ui-section px-6 py-12 text-center">
                <p class="text-sm font-medium" style="color: var(--text-primary);">
                    {{ $hasActiveFilter ? 'Tidak ada Purchase Request yang cocok dengan filter.' : 'Belum ada Purchase Request.' }}
                </p>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    {{ $hasActiveFilter ? 'Coba ubah kata kunci pencarian atau pilih status lain.' : 'Buat Purchase Request pertama untuk memulai alur pengadaan IT.' }}
                </p>
                @if ($canCreate && ! $hasActiveFilter)
                    <div class="mt-4">
                        <x-ui.button variant="primary" size="md" :href="route('procurement.requests.create')">
                            <x-ui.icon name="plus" :size="15" />
                            <span>Buat PR Pertama</span>
                        </x-ui.button>
                    </div>
                @endif
            </div>
        @else
            <div class="ui-section overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b text-[11px] uppercase tracking-wider" style="border-color: var(--border-subtle); background-color: var(--bg-subtle); color: var(--text-muted);">
                            <th class="px-4 py-2.5 font-semibold">No. PR</th>
                            <th class="px-3 py-2.5 font-semibold">Tahun</th>
                            <th class="px-4 py-2.5 font-semibold">Item &amp; Pemohon</th>
                            <th class="px-4 py-2.5 font-semibold">Divisi &middot; Prioritas</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Grand Total</th>
                            <th class="px-4 py-2.5 font-semibold">Status</th>
                            <th class="px-4 py-2.5 font-semibold text-right">Diperbarui</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-subtle);">
                        @foreach ($requests as $pr)
                            <tr class="transition hover:bg-[var(--bg-surface-hover)]" style="border-color: var(--border-subtle);">
                                <td class="whitespace-nowrap px-4 py-3 align-top font-mono text-xs font-medium">
                                    <a href="{{ route('procurement.requests.show', $pr) }}" class="hover:underline" style="color: var(--text-primary);">
                                        {{ $pr->pr_number }}
                                    </a>
                                    @if ($pr->po_number)
                                        <div class="mt-0.5 text-[11px]" style="color: var(--text-muted);">PO {{ $pr->po_number }}</div>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3 py-3 align-top text-xs tabular-nums" style="color: var(--text-secondary);">
                                    {{ $pr->created_at?->format('Y') }}
                                </td>

                                <td class="px-4 py-3 align-top">
                                    <a href="{{ route('procurement.requests.show', $pr) }}" class="font-semibold hover:underline" style="color: var(--text-primary);">
                                        {{ $pr->title }}
                                    </a>
                                    <div class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                        {{ $pr->requesterDisplayName() }}
                                        &middot; {{ $pr->items_count }} item
                                        @if ($pr->vendor_name)
                                            &middot; {{ $pr->vendor_name }}
                                        @endif
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 align-top text-xs" style="color: var(--text-secondary);">
                                    {{ $pr->department?->name ?? 'Umum' }}
                                    @if ($pr->priority !== 'normal')
                                        &middot; {{ $pr->priorityLabel() }}
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 align-top text-right font-mono text-xs font-medium tabular-nums" style="color: var(--text-primary);">
                                    {{ $pr->formatMoney($pr->actual_total ?: $pr->estimated_total) }}
                                    <div class="text-[10px] font-normal" style="color: var(--text-muted);">
                                        {{ $pr->actual_total ? 'Realisasi PO' : 'Estimasi' }}
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 align-top">
                                    <x-ui.badge :tone="$pr->statusTone()">{{ $pr->statusLabel() }}</x-ui.badge>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3 align-top text-right font-mono text-xs tabular-nums" style="color: var(--text-muted);">
                                    {{ $pr->updated_at?->format('d-m-Y') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($requests->hasPages())
                <div class="no-print pt-2">
                    {{ $requests->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
