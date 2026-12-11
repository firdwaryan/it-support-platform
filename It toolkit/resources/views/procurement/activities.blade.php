@extends('layouts.app', ['title' => 'Log Aktivitas Pengadaan'])

@section('content')
    @php
        $hasActiveFilter = filled($filters['action']) || filled($filters['q']);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('procurement.index') }}" class="hover:underline" style="color: var(--text-secondary);">Procurement Management</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Log Aktivitas</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Log Aktivitas Procurement
                </h1>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                    Riwayat kronologis pengajuan PR, persetujuan Supervisor IT, dan pembaruan proses pembelian.
                </p>
            </div>

            <x-ui.export-menu
                :xlsx-url="route('procurement.activities.export-xlsx', request()->only(['action', 'q']))"
                :docx-url="route('procurement.activities.export-docx', request()->only(['action', 'q']))"
                :csv-url="route('procurement.activities.export-csv', request()->only(['action', 'q']))"
            />
        </div>

        <x-procurement.nav />

        <form method="GET" action="{{ route('procurement.activities') }}" class="flex flex-col gap-2.5 md:flex-row md:items-center">
            <div class="min-w-0 flex-1">
                <x-ui.input
                    type="search"
                    name="q"
                    icon="search"
                    placeholder="Cari nomor PR, nama pelaku, ringkasan, atau catatan..."
                    :value="$filters['q']"
                    aria-label="Cari log aktivitas pengadaan"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select name="action" class="ui-select w-full sm:w-52" aria-label="Filter jenis aktivitas" onchange="this.form.submit()">
                    <option value="">Semua Aktivitas</option>
                    @foreach ($actions as $key => $label)
                        <option value="{{ $key }}" @selected($filters['action'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>

                <x-ui.button type="submit" variant="secondary" size="md">Cari</x-ui.button>

                @if ($hasActiveFilter)
                    <x-ui.button variant="ghost" size="md" :href="route('procurement.activities')">Reset</x-ui.button>
                @endif
            </div>
        </form>

        @if ($activities->isEmpty())
            <div class="ui-section px-6 py-12 text-center">
                <p class="text-sm font-medium" style="color: var(--text-primary);">
                    Belum ada log aktivitas pengadaan yang cocok.
                </p>
            </div>
        @else
            <div class="ui-section">
                @foreach ($activities as $act)
                    <div class="ui-section-row">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($act->purchaseRequest)
                                    <a href="{{ route('procurement.requests.show', $act->purchaseRequest) }}" class="font-mono text-xs font-medium hover:underline" style="color: var(--text-primary);">
                                        {{ $act->purchaseRequest->pr_number }}
                                    </a>
                                @endif
                                <x-ui.badge tone="neutral" :dot="false">{{ $act->actionLabel() }}</x-ui.badge>
                                <span class="text-xs" style="color: var(--text-muted);">&middot; {{ $act->actorDisplayName() }}</span>
                            </div>

                            <p class="mt-1 text-xs" style="color: var(--text-secondary);">{{ $act->summary }}</p>
                            @if ($act->notes)
                                <p class="mt-0.5 text-xs italic" style="color: var(--text-muted);">&ldquo;{{ $act->notes }}&rdquo;</p>
                            @endif
                        </div>

                        <span class="shrink-0 text-[11px] tabular-nums" style="color: var(--text-muted);">
                            {{ \App\Models\AppSetting::formatDate($act->created_at, true) }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
