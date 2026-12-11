@extends('layouts.app', ['title' => 'Persetujuan Supervisor IT'])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('procurement.index') }}" class="hover:underline" style="color: var(--text-secondary);">Procurement Management</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Persetujuan</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Antrean Persetujuan Supervisor IT
                </h1>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                    Tinjau Purchase Request yang diajukan, lalu setujui, minta revisi, atau tolak.
                </p>
            </div>
        </div>

        <x-procurement.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        <section aria-labelledby="pending-heading">
            <div class="mb-2.5 flex items-center justify-between">
                <h2 id="pending-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Menunggu Keputusan ({{ $pendingRequests->count() }})
                </h2>
            </div>

            @if ($pendingRequests->isEmpty())
                <div class="ui-section px-6 py-10 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        Tidak ada Purchase Request yang menunggu persetujuan.
                    </p>
                    <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                        Semua pengajuan saat ini sudah ditinjau.
                    </p>
                </div>
            @else
                <div class="script-list">
                    @foreach ($pendingRequests as $pr)
                        <div class="script-row">
                            <a href="{{ route('procurement.requests.show', $pr) }}" class="script-row-link">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">
                                            {{ $pr->pr_number }}
                                        </span>
                                        @if ($pr->priority !== 'normal')
                                            <x-ui.badge tone="unconfigured">Prioritas {{ $pr->priorityLabel() }}</x-ui.badge>
                                        @endif
                                        @if ($pr->needed_by)
                                            <span class="text-xs" style="color: var(--text-muted);">
                                                &middot; Dibutuhkan {{ $pr->needed_by->format('d M Y') }}
                                            </span>
                                        @endif
                                    </div>

                                    <p class="mt-1 truncate text-sm font-semibold" style="color: var(--text-primary);">
                                        {{ $pr->title }}
                                    </p>

                                    <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                        Diajukan oleh {{ $pr->requesterDisplayName() }}
                                        @if ($pr->department)
                                            ({{ $pr->department->name }})
                                        @endif
                                        &middot; {{ $pr->items->count() }} item
                                        &middot; Estimasi <span class="font-medium" style="color: var(--text-primary);">{{ $pr->formatMoney($pr->estimated_total) }}</span>
                                    </p>
                                </div>
                            </a>

                            <div class="script-row-action flex shrink-0 items-center gap-2 pl-2">
                                <x-ui.button variant="primary" size="sm" :href="route('procurement.requests.show', $pr) . '#approval-panel'">
                                    <span>Tinjau</span>
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($recentDecisions->isNotEmpty())
            <section aria-labelledby="recent-decisions-heading">
                <h2 id="recent-decisions-heading" class="mb-2.5 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Keputusan Terakhir
                </h2>

                <div class="script-list">
                    @foreach ($recentDecisions as $pr)
                        <div class="script-row">
                            <a href="{{ route('procurement.requests.show', $pr) }}" class="script-row-link">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs" style="color: var(--text-muted);">{{ $pr->pr_number }}</span>
                                        <x-ui.badge :tone="$pr->statusTone()">{{ $pr->statusLabel() }}</x-ui.badge>
                                    </div>
                                    <p class="mt-1 truncate text-sm font-medium" style="color: var(--text-primary);">
                                        {{ $pr->title }}
                                    </p>
                                    <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                        Oleh {{ $pr->approverDisplayName() }}
                                        &middot; {{ \App\Models\AppSetting::formatDate($pr->approved_at, true) }}
                                        @if ($pr->approval_notes)
                                            &middot; &ldquo;{{ \Illuminate\Support\Str::limit($pr->approval_notes, 80) }}&rdquo;
                                        @endif
                                    </p>
                                </div>
                            </a>
                            <span class="script-row-chevron flex h-7 w-5 items-center justify-center" aria-hidden="true">
                                <x-ui.icon name="chevron-right" :size="16" />
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
