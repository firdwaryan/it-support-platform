@extends('layouts.app', ['title' => $activity->activity_code . ' — ' . $activity->title])

@section('content')
    @php
        $canManageDocs = auth()->user()?->hasPermission('docs.manage') ?? false;
    @endphp

    <div class="space-y-6">
        <div class="space-y-4">
            <div class="no-print flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('documentation.activities.index') }}" class="hover:underline" style="color: var(--text-secondary);">Activity Report</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span class="font-mono">{{ $activity->activity_code }}</span>
            </div>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="mb-1.5 flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">
                            {{ $activity->activity_code }}
                        </span>
                        <x-ui.badge :tone="$activity->statusTone()">
                            {{ $activity->statusLabel() }}
                        </x-ui.badge>
                    </div>

                    <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                        {{ $activity->title }}
                    </h1>
                    <p class="mt-1 text-xs" style="color: var(--text-muted);">
                        {{ \App\Models\AppSetting::formatDate($activity->activity_date) }}
                        &middot; {{ $activity->categoryLabel() }}
                        @if ($activity->technician)
                            &middot; Ditangani oleh {{ $activity->technician->name }}
                        @endif
                    </p>
                </div>

                <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                    @if ($canManageDocs)
                        <x-ui.button variant="secondary" size="sm" :href="route('documentation.documents.create', ['type' => 'kb', 'from_activity' => $activity->id])">
                            <x-ui.icon name="file-text" :size="14" />
                            <span>Jadikan Artikel KB</span>
                        </x-ui.button>
                    @endif

                    <x-ui.button variant="primary" size="sm" onclick="window.print()">
                        <x-ui.icon name="printer" :size="14" />
                        <span>Cetak</span>
                    </x-ui.button>

                    <x-ui.button variant="secondary" size="sm" :href="route('documentation.activities.index')">
                        <x-ui.icon name="arrow-left" :size="14" />
                        <span>Daftar</span>
                    </x-ui.button>
                </div>
            </div>
        </div>

        @if (session('status'))
            <x-ui.alert tone="success" class="no-print">{{ session('status') }}</x-ui.alert>
        @endif

        <section class="ui-section" aria-label="Detail aktivitas">
            <div class="ui-section-row">
                <span class="text-xs font-medium" style="color: var(--text-muted);">Departemen / Lokasi</span>
                <span class="text-sm" style="color: var(--text-primary);">
                    {{ $activity->department?->name ?? '-' }} &middot; {{ $activity->location?->name ?? '-' }}
                </span>
            </div>

            @if ($activity->requester_name)
                <div class="ui-section-row">
                    <span class="text-xs font-medium" style="color: var(--text-muted);">Pelapor / Pengguna</span>
                    <span class="text-sm" style="color: var(--text-primary);">{{ $activity->requester_name }}</span>
                </div>
            @endif

            <div class="ui-section-row">
                <span class="text-xs font-medium" style="color: var(--text-muted);">Durasi Pengerjaan</span>
                <span class="text-sm" style="color: var(--text-primary);">{{ $activity->formattedDuration() }}</span>
            </div>

            <div class="border-t p-5" style="border-color: var(--border-subtle);">
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Uraian Pekerjaan
                </p>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed" style="color: var(--text-primary);">
                    {{ $activity->description }}
                </p>
            </div>

            @if ($activity->resolution)
                <div class="border-t p-5" style="border-color: var(--border-subtle);">
                    <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Hasil / Penyelesaian
                    </p>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed" style="color: var(--text-primary);">
                        {{ $activity->resolution }}
                    </p>
                </div>
            @endif
        </section>

        @if ($canManageDocs)
            <footer
                class="no-print flex items-center justify-end gap-2 border-t pt-4"
                style="border-color: var(--border-subtle);"
            >
                <x-ui.button variant="ghost" size="sm" :href="route('documentation.activities.edit', $activity)">
                    <x-ui.icon name="pencil" :size="14" />
                    <span>Edit</span>
                </x-ui.button>

                <form
                    method="POST"
                    action="{{ route('documentation.activities.destroy', $activity) }}"
                    data-confirm-delete="Hapus Activity Report '{{ $activity->activity_code }}'?"
                >
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger" size="sm">
                        <x-ui.icon name="trash" :size="14" />
                        <span>Hapus</span>
                    </x-ui.button>
                </form>
            </footer>
        @endif
    </div>
@endsection
