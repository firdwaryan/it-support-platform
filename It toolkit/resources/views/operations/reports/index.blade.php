@extends('layouts.app', ['title' => 'Diagnostic Reports'])

@section('content')
    @php
        $isFiltering = $search !== '' || $selectedVerdict !== '' || $selectedDepartment !== null;
        $canManageScripts = auth()->user()?->hasPermission('scripts.manage') ?? false;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('operations.index') }}" class="hover:underline" style="color: var(--text-secondary);">IT Operations</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Diagnostic Reports</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Diagnostic Reports
                </h1>
            </div>

            <div class="no-print flex shrink-0 items-center gap-2">
                <x-ui.export-menu
                    :xlsx-url="route('operations.reports.export-xlsx', request()->only(['q', 'verdict', 'department']))"
                    :docx-url="route('operations.reports.export-docx', request()->only(['q', 'verdict', 'department']))"
                    :csv-url="route('operations.reports.export-csv', request()->only(['q', 'verdict', 'department']))"
                />

                @if ($canManageScripts)
                    <x-ui.import-button :action="route('operations.reports.import')" label="Impor" />

                    <x-ui.button variant="primary" size="sm" :href="route('operations.reports.create')" class="shrink-0">
                        <x-ui.icon name="plus" :size="14" />
                        <span>Catat Laporan</span>
                    </x-ui.button>
                @endif
            </div>
        </div>

        <x-operations.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Pencarian & Filter --}}
        <section aria-label="Pencarian dan filter laporan diagnostik">
            <form method="GET" action="{{ route('operations.reports.index') }}" class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
                <div class="min-w-0 flex-1">
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        class="ui-input-field"
                        :value="$search"
                        placeholder="Cari kode laporan, hostname, serial number, keluhan, atau kesimpulan..."
                        aria-label="Cari laporan diagnostik"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select name="verdict" class="ui-select w-full sm:w-48" aria-label="Filter status kesimpulan" onchange="this.form.submit()">
                        <option value="">Semua Status ({{ $matchingTotal }})</option>
                        @foreach ($verdicts as $key => $label)
                            <option value="{{ $key }}" @selected($selectedVerdict === $key)>
                                {{ $label }} ({{ $verdictCounts[$key] ?? 0 }})
                            </option>
                        @endforeach
                    </select>

                    <select name="department" class="ui-select w-full sm:w-44" aria-label="Filter departemen" onchange="this.form.submit()">
                        <option value="">Semua Departemen</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected($selectedDepartment === $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>

                    <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                    @if ($isFiltering)
                        <x-ui.button variant="ghost" size="sm" :href="route('operations.reports.index')">
                            <x-ui.icon name="x" :size="13" />
                            <span>Reset</span>
                        </x-ui.button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Laporan --}}
        <section aria-label="Daftar laporan diagnostik">
            @if ($reports->isEmpty())
                <div class="py-14 text-center">
                    <div
                        class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-lg border"
                        style="background-color: var(--bg-subtle); border-color: var(--border-default); color: var(--text-muted);"
                    >
                        <x-ui.icon name="file-text" :size="18" />
                    </div>

                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        {{ $isFiltering ? 'Tidak ada laporan diagnostik yang cocok.' : 'Belum ada laporan diagnostik tersimpan.' }}
                    </p>
                    <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                        {{ $isFiltering ? 'Coba ubah kata kunci pencarian atau pilih status lain.' : 'Simpan hasil pemeriksaan dari script .bat atau muat file Laporan-IT (.txt) di sini.' }}
                    </p>

                    @if (! $isFiltering && $canManageScripts)
                        <div class="mt-4">
                            <x-ui.button variant="primary" size="sm" :href="route('operations.reports.create')">
                                <x-ui.icon name="plus" :size="14" />
                                <span>Catat Laporan Pertama</span>
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            @else
                <div class="script-list">
                    @foreach ($reports as $report)
                        <article class="script-row" data-report-code="{{ $report->report_code }}">
                            <div class="flex min-w-0 flex-1 items-start gap-3.5">
                                <span
                                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md border"
                                    style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                    aria-hidden="true"
                                >
                                    <x-ui.icon name="file-text" :size="15" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a
                                            href="{{ route('operations.reports.show', $report) }}"
                                            class="script-row-link text-sm font-medium leading-snug"
                                            style="color: var(--text-primary);"
                                        >
                                            {{ $report->hostname }} — {{ $report->symptom }}
                                        </a>

                                        <span class="font-mono text-[11px]" style="color: var(--text-muted);">
                                            {{ $report->report_code }}
                                        </span>
                                    </div>

                                    <p class="mt-0.5 line-clamp-1 text-xs" style="color: var(--text-secondary);">
                                        {{ $report->summary }}
                                    </p>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px]" style="color: var(--text-muted);">
                                        @if ($report->serial_number)
                                            <span class="font-mono">SN: {{ $report->serial_number }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                        @endif
                                        @if ($report->department)
                                            <span>{{ $report->department->name }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                        @endif
                                        <span>{{ $report->checked_at?->format('d M Y, H:i') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <x-ui.badge :tone="$report->verdictTone()">
                                    {{ $report->verdictLabel() }}
                                </x-ui.badge>

                                <span class="script-row-chevron flex h-7 w-5 items-center justify-center" aria-hidden="true">
                                    <x-ui.icon name="chevron-right" :size="15" />
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($reports->hasPages())
                    <div class="pt-4">
                        {{ $reports->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
