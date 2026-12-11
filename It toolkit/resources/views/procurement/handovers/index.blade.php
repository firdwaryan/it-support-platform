@extends('layouts.app', ['title' => 'Serah Terima Barang (BAST)'])

@section('content')
    @php
        $canProcess = auth()->user()?->hasPermission('procurement.process') ?? false;
        $hasActiveFilter = filled($filters['department_id']) || filled($filters['month']) || filled($filters['q']);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('procurement.index') }}" class="hover:underline" style="color: var(--text-secondary);">Procurement Management</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Serah Terima</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Serah Terima Barang (BAST)
                </h1>
                @php
                    $itamInfo = app(\App\Support\ToolkitRegistry::class)->itamStatus();
                @endphp
                @if ($itamInfo['is_connected'] && is_string($itamInfo['url']))
                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs" style="color: var(--text-muted);">
                        <span>Terkait inventaris:</span>
                        <a
                            href="{{ rtrim($itamInfo['url'], '/') . '/bast/generator.html' }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="underline hover:opacity-80"
                            style="color: var(--text-secondary);"
                        >
                            Generator QR &amp; Kode Aset &#8599;
                        </a>
                        @if (auth()->user()?->hasPermission('itam.view'))
                            <a
                                href="{{ $itamInfo['launch_url'] ?? $itamInfo['url'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="underline hover:opacity-80"
                                style="color: var(--text-secondary);"
                            >
                                Buka ITAM &#8599;
                            </a>
                        @endif
                    </p>
                @endif
            </div>

            <div class="no-print flex flex-wrap shrink-0 items-center gap-2">
                <x-ui.export-menu
                    :xlsx-url="route('procurement.handovers.export-xlsx', request()->only(['department', 'month', 'q']))"
                    :docx-url="route('procurement.handovers.export-docx', request()->only(['department', 'month', 'q']))"
                    :csv-url="route('procurement.handovers.export-csv', request()->only(['department', 'month', 'q']))"
                />

                @if ($canProcess)
                    <x-ui.button variant="primary" size="sm" :href="route('procurement.handovers.create')">
                        <x-ui.icon name="plus" :size="14" />
                        <span>Catat Serah Terima</span>
                    </x-ui.button>
                @endif
            </div>
        </div>

        <x-procurement.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Pencarian & Filter --}}
        <form method="GET" action="{{ route('procurement.handovers.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="flex-1">
                <x-ui.input
                    type="search"
                    name="q"
                    icon="search"
                    placeholder="Cari kode BAST, nomor PR, nama penerima, departemen, atau barang..."
                    :value="$filters['q']"
                    aria-label="Cari serah terima"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select name="department" class="ui-select sm:w-44" aria-label="Filter departemen" onchange="this.form.submit()">
                    <option value="">Semua Departemen</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((int) $filters['department_id'] === $dept->id)>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>

                <input
                    type="month"
                    name="month"
                    class="ui-input-field sm:w-40"
                    value="{{ $filters['month'] }}"
                    aria-label="Filter bulan serah terima"
                    onchange="this.form.submit()"
                />

                <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                @if ($hasActiveFilter)
                    <x-ui.button variant="ghost" size="sm" :href="route('procurement.handovers.index')">Reset</x-ui.button>
                @endif
            </div>
        </form>

        {{-- Daftar Serah Terima --}}
        @if ($handovers->isEmpty())
            <div class="ui-section px-6 py-12 text-center">
                <p class="text-sm font-medium" style="color: var(--text-primary);">
                    {{ $hasActiveFilter ? 'Tidak ada catatan serah terima yang cocok dengan filter.' : 'Belum ada catatan serah terima barang.' }}
                </p>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    {{ $hasActiveFilter ? 'Coba ubah kata kunci pencarian atau periode bulan.' : 'Catat serah terima dari PR yang sudah dalam proses PO, diterima, atau selesai.' }}
                </p>
            </div>
        @else
            <div class="script-list">
                @foreach ($handovers as $handover)
                    <div class="script-row">
                        <a href="{{ route('procurement.handovers.show', $handover) }}" class="script-row-link">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">
                                        {{ $handover->handover_code }}
                                    </span>
                                    @if ($handover->purchaseRequest)
                                        <x-ui.badge tone="neutral" :dot="false">{{ $handover->purchaseRequest->pr_number }}</x-ui.badge>
                                    @endif
                                </div>

                                <p class="mt-1 truncate text-sm font-semibold" style="color: var(--text-primary);">
                                    Diterima oleh {{ $handover->recipient_name }}
                                    @if ($handover->department)
                                        &mdash; {{ $handover->department->name }}
                                    @endif
                                </p>

                                <p class="mt-0.5 truncate text-xs" style="color: var(--text-secondary);">
                                    {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $handover->items_summary), 110) }}
                                </p>
                            </div>
                        </a>

                        <div class="flex shrink-0 items-center gap-2 pl-2">
                            <span class="hidden text-xs tabular-nums sm:inline" style="color: var(--text-muted);">
                                {{ \App\Models\AppSetting::formatDate($handover->handover_date) }}
                            </span>
                            <span class="script-row-chevron flex h-7 w-5 items-center justify-center" aria-hidden="true">
                                <x-ui.icon name="chevron-right" :size="16" />
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
