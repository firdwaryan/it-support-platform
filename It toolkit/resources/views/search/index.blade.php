@extends('layouts.app', ['title' => $q !== '' ? "Pencarian: {$q}" : 'Pencarian Global'])

@section('content')
    @php
        $scopeLabels = [
            'all' => 'Semua Modul',
            'operations' => 'IT Operations',
            'documentation' => 'Dokumentasi & Laporan',
            'utilities' => 'IT Utilities',
            'procurement' => 'Procurement',
            'itam' => 'ITAM (Aset)',
        ];
    @endphp

    <div class="space-y-6">
        <div>
            <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>Pencarian Global</span>
            </div>

            <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                Pencarian Global
            </h1>
            <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                Cari script .bat, diagnostic report, knowledge base, SOP, aktivitas, katalog aplikasi, dan Purchase Request dari satu tempat.
            </p>
        </div>

        {{-- Form Pencarian --}}
        <form method="GET" action="{{ route('search.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            @if ($scope !== 'all')
                <input type="hidden" name="scope" value="{{ $scope }}" />
            @endif
            <div class="min-w-0 flex-1">
                <x-ui.input
                    type="search"
                    name="q"
                    icon="search"
                    placeholder="Ketik kata kunci (kode PR, hostname, nama script, judul SOP, vendor...)"
                    :value="$q"
                    autofocus
                    aria-label="Kata kunci pencarian global"
                />
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="primary" size="md">Cari</x-ui.button>
                @if ($q !== '')
                    <x-ui.button variant="ghost" size="md" :href="route('search.index')">Reset</x-ui.button>
                @endif
            </div>
        </form>

        {{-- Filter Modul --}}
        <nav class="ui-filter-tabs" aria-label="Filter modul pencarian">
            @foreach ($allowedScopes as $itemScope)
                <a
                    href="{{ route('search.index', array_filter(['q' => $q, 'scope' => $itemScope === 'all' ? null : $itemScope])) }}"
                    class="ui-filter-tab"
                    data-active="{{ $scope === $itemScope ? 'true' : 'false' }}"
                >
                    <span>{{ $scopeLabels[$itemScope] ?? ucfirst($itemScope) }}</span>
                </a>
            @endforeach
        </nav>

        @if ($q === '')
            <div class="ui-section px-6 py-12 text-center">
                <p class="text-sm font-medium" style="color: var(--text-primary);">
                    Ketik kata kunci untuk mulai mencari.
                </p>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    Tips: tekan <kbd class="rounded border px-1.5 py-0.5 font-mono text-[11px]" style="border-color: var(--border-default);">Ctrl</kbd> + <kbd class="rounded border px-1.5 py-0.5 font-mono text-[11px]" style="border-color: var(--border-default);">K</kbd> dari halaman mana saja untuk langsung mengetik di kotak pencarian header.
                </p>
            </div>
        @elseif ($totalResults === 0)
            <div class="ui-section px-6 py-12 text-center">
                <p class="text-sm font-medium" style="color: var(--text-primary);">
                    Tidak ditemukan hasil untuk &ldquo;{{ $q }}&rdquo;.
                </p>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    Coba gunakan kata kunci yang lebih singkat atau ubah filter ke Semua Modul.
                </p>
            </div>
        @else
            <p class="text-xs" style="color: var(--text-muted);">
                Menampilkan {{ $totalResults }} hasil untuk &ldquo;<strong style="color: var(--text-primary);">{{ $q }}</strong>&rdquo;.
            </p>

            {{-- Script Library --}}
            @if ($results['scripts']->isNotEmpty())
                <section aria-labelledby="res-scripts">
                    <h2 id="res-scripts" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Script Library ({{ $results['scripts']->count() }})
                    </h2>
                    <div class="script-list">
                        @foreach ($results['scripts'] as $script)
                            <div class="script-row">
                                <a href="{{ route('operations.scripts.show', $script) }}" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium" style="color: var(--text-primary);">{{ $script->title }}</p>
                                        <p class="mt-0.5 truncate text-xs" style="color: var(--text-secondary);">
                                            <span class="font-mono">{{ $script->filename }}</span> &middot; {{ $script->description }}
                                        </p>
                                    </div>
                                </a>
                                <span class="script-row-chevron"><x-ui.icon name="chevron-right" :size="15" /></span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Diagnostic Reports --}}
            @if ($results['diagnostics']->isNotEmpty())
                <section aria-labelledby="res-diag">
                    <h2 id="res-diag" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Diagnostic Reports ({{ $results['diagnostics']->count() }})
                    </h2>
                    <div class="script-list">
                        @foreach ($results['diagnostics'] as $report)
                            <div class="script-row">
                                <a href="{{ route('operations.reports.show', $report) }}" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs" style="color: var(--text-muted);">{{ $report->report_code }}</span>
                                            <x-ui.badge :tone="$report->verdictTone()">{{ $report->verdictLabel() }}</x-ui.badge>
                                        </div>
                                        <p class="mt-0.5 truncate text-sm font-medium" style="color: var(--text-primary);">
                                            {{ $report->hostname }} — {{ $report->symptom }}
                                        </p>
                                    </div>
                                </a>
                                <span class="script-row-chevron"><x-ui.icon name="chevron-right" :size="15" /></span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Knowledge Base & SOP --}}
            @if ($results['documents']->isNotEmpty())
                <section aria-labelledby="res-docs">
                    <h2 id="res-docs" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Knowledge Base &amp; SOP ({{ $results['documents']->count() }})
                    </h2>
                    <div class="script-list">
                        @foreach ($results['documents'] as $doc)
                            <div class="script-row">
                                <a href="{{ route('documentation.documents.show', $doc) }}" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs" style="color: var(--text-muted);">{{ $doc->doc_code }}</span>
                                            <x-ui.badge tone="neutral" :dot="false">{{ $doc->typeLabel() }}</x-ui.badge>
                                        </div>
                                        <p class="mt-0.5 truncate text-sm font-medium" style="color: var(--text-primary);">{{ $doc->title }}</p>
                                        <p class="mt-0.5 truncate text-xs" style="color: var(--text-secondary);">{{ $doc->summary }}</p>
                                    </div>
                                </a>
                                <span class="script-row-chevron"><x-ui.icon name="chevron-right" :size="15" /></span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Activity Reports --}}
            @if ($results['activities']->isNotEmpty())
                <section aria-labelledby="res-act">
                    <h2 id="res-act" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Activity Report ({{ $results['activities']->count() }})
                    </h2>
                    <div class="script-list">
                        @foreach ($results['activities'] as $act)
                            <div class="script-row">
                                <a href="{{ route('documentation.activities.show', $act) }}" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs" style="color: var(--text-muted);">{{ $act->activity_code }}</span>
                                            <x-ui.badge :tone="$act->statusTone()">{{ $act->statusLabel() }}</x-ui.badge>
                                        </div>
                                        <p class="mt-0.5 truncate text-sm font-medium" style="color: var(--text-primary);">{{ $act->title }}</p>
                                    </div>
                                </a>
                                <span class="script-row-chevron"><x-ui.icon name="chevron-right" :size="15" /></span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- IT Utilities (Kalkulator, Generator & Referensi Cepat) --}}
            @if (isset($results['utility_features']) && $results['utility_features']->isNotEmpty())
                <section aria-labelledby="res-util-features">
                    <h2 id="res-util-features" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        IT Utilities — Alat &amp; Referensi Cepat ({{ $results['utility_features']->count() }})
                    </h2>
                    <div class="script-list">
                        @foreach ($results['utility_features'] as $util)
                            <div class="script-row">
                                <a href="{{ route($util['route']) }}" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium" style="color: var(--text-primary);">{{ $util['title'] }}</p>
                                        <p class="mt-0.5 truncate text-xs" style="color: var(--text-secondary);">{{ $util['summary'] }}</p>
                                    </div>
                                </a>
                                <span class="script-row-chevron"><x-ui.icon name="chevron-right" :size="15" /></span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Katalog Aplikasi Eksternal --}}
            @if ($results['tools']->isNotEmpty())
                <section aria-labelledby="res-tools">
                    <h2 id="res-tools" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Katalog Aplikasi Eksternal ({{ $results['tools']->count() }})
                    </h2>
                    <div class="script-list">
                        @foreach ($results['tools'] as $tool)
                            <div class="script-row">
                                <a href="{{ $tool->url }}" target="_blank" rel="noopener noreferrer" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium" style="color: var(--text-primary);">{{ $tool->name }}</p>
                                        <p class="mt-0.5 truncate text-xs" style="color: var(--text-secondary);">
                                            {{ $tool->platform }} &middot; {{ $tool->description }}
                                        </p>
                                    </div>
                                </a>
                                <span class="script-row-chevron"><x-ui.icon name="external-link" :size="14" /></span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Purchase Requests --}}
            @if ($results['procurements']->isNotEmpty())
                <section aria-labelledby="res-pr">
                    <h2 id="res-pr" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Procurement / Purchase Request ({{ $results['procurements']->count() }})
                    </h2>
                    <div class="script-list">
                        @foreach ($results['procurements'] as $pr)
                            <div class="script-row">
                                <a href="{{ route('procurement.requests.show', $pr) }}" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs" style="color: var(--text-muted);">{{ $pr->pr_number }}</span>
                                            <x-ui.badge :tone="$pr->statusTone()">{{ $pr->statusLabel() }}</x-ui.badge>
                                        </div>
                                        <p class="mt-0.5 truncate text-sm font-medium" style="color: var(--text-primary);">{{ $pr->title }}</p>
                                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                            {{ $pr->requester_name }} &middot; {{ $pr->formatMoney($pr->estimated_total) }}
                                            @if ($pr->po_number)
                                                &middot; PO {{ $pr->po_number }}
                                            @endif
                                        </p>
                                    </div>
                                </a>
                                <span class="script-row-chevron"><x-ui.icon name="chevron-right" :size="15" /></span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Serah Terima Barang (BAST) --}}
            @if (isset($results['handovers']) && $results['handovers']->isNotEmpty())
                <section aria-labelledby="res-handovers">
                    <h2 id="res-handovers" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Serah Terima Barang / BAST ({{ $results['handovers']->count() }})
                    </h2>
                    <div class="script-list">
                        @foreach ($results['handovers'] as $handover)
                            <div class="script-row">
                                <a href="{{ route('procurement.handovers.show', $handover) }}" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs" style="color: var(--text-muted);">{{ $handover->handover_code }}</span>
                                            @if ($handover->purchaseRequest)
                                                <x-ui.badge tone="neutral" :dot="false">{{ $handover->purchaseRequest->pr_number }}</x-ui.badge>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 truncate text-sm font-medium" style="color: var(--text-primary);">
                                            Penerima: {{ $handover->recipient_name }}
                                            @if ($handover->department)
                                                &mdash; {{ $handover->department->name }}
                                            @endif
                                        </p>
                                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                            Tanggal {{ \App\Models\AppSetting::formatDate($handover->handover_date) }}
                                        </p>
                                    </div>
                                </a>
                                <span class="script-row-chevron"><x-ui.icon name="chevron-right" :size="15" /></span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Aset ITAM --}}
            @if (isset($results['itam_assets']) && $results['itam_assets']->isNotEmpty())
                <section aria-labelledby="res-itam">
                    <h2 id="res-itam" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        IT Asset Management / Aset ({{ $results['itam_assets']->count() }})
                    </h2>
                    <div class="script-list">
                        @foreach ($results['itam_assets'] as $asset)
                            <div class="script-row">
                                <a href="{{ route('itam.show', $asset) }}" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($asset->asset_tag)
                                                <span class="font-mono text-xs" style="color: var(--text-muted);">{{ $asset->asset_tag }}</span>
                                            @endif
                                            @if ($asset->statusLabel)
                                                <x-ui.badge :tone="$asset->statusLabel->tone()">{{ $asset->statusLabel->name }}</x-ui.badge>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 truncate text-sm font-medium" style="color: var(--text-primary);">{{ $asset->displayName() }}</p>
                                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                            @if ($asset->serial) S/N: {{ $asset->serial }} @endif
                                            @if ($asset->department) &middot; {{ $asset->department->name }} @endif
                                        </p>
                                    </div>
                                </a>
                                <span class="script-row-chevron"><x-ui.icon name="chevron-right" :size="15" /></span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    </div>
@endsection
