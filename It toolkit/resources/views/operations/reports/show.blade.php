@extends('layouts.app', ['title' => $report->report_code . ' — ' . $report->hostname])

@section('content')
    @php
        $canManageScripts = auth()->user()?->hasPermission('scripts.manage') ?? false;
        $canManageDocs = auth()->user()?->hasPermission('docs.manage') ?? false;
        $canCreatePr = auth()->user()?->hasPermission('procurement.create') ?? false;
    @endphp

    <div class="space-y-6">
        <div class="space-y-4">
            <div class="no-print flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('operations.reports.index') }}" class="hover:underline" style="color: var(--text-secondary);">Diagnostic Reports</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span class="font-mono">{{ $report->report_code }}</span>
            </div>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="mb-1.5 flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">
                            {{ $report->report_code }}
                        </span>
                        <x-ui.badge :tone="$report->verdictTone()">
                            {{ $report->verdictLabel() }}
                        </x-ui.badge>
                    </div>

                    <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                        {{ $report->hostname }} — {{ $report->symptom }}
                    </h1>
                    <p class="mt-1 text-xs" style="color: var(--text-muted);">
                        Diperiksa pada {{ \App\Models\AppSetting::formatDate($report->checked_at, true) }}
                        @if ($report->technician)
                            oleh {{ $report->technician->name }}
                        @endif
                    </p>
                </div>

                <div class="no-print flex shrink-0 items-center gap-2">
                    <x-ui.button variant="primary" size="sm" onclick="window.print()">
                        <x-ui.icon name="printer" :size="14" />
                        <span>Cetak</span>
                    </x-ui.button>

                    <x-ui.button variant="secondary" size="sm" :href="route('operations.reports.index')">
                        <x-ui.icon name="arrow-left" :size="14" />
                        <span>Daftar</span>
                    </x-ui.button>
                </div>
            </div>
        </div>

        @if (session('status'))
            <x-ui.alert tone="success" class="no-print">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Informasi Aset ITAM (Terhubung Otomatis via it_platform) --}}
        @if (isset($matchedAsset) && $matchedAsset && auth()->user()?->hasPermission('itam.view'))
            <section class="ui-section flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between" aria-label="Info aset ITAM terkait">
                <div class="text-xs" style="color: var(--text-secondary);">
                    <p class="font-semibold" style="color: var(--text-primary);">
                        Aset ITAM Terdeteksi: {{ $matchedAsset->displayName() }}
                        @if ($matchedAsset->asset_tag)
                            <span class="font-mono font-normal" style="color: var(--text-muted);">({{ $matchedAsset->asset_tag }})</span>
                        @endif
                    </p>
                    <p class="mt-0.5">
                        {{ $matchedAsset->model?->name ?? 'Model belum diisi' }}
                        @if ($matchedAsset->statusLabel)
                            &middot; Status: {{ $matchedAsset->statusLabel->name }}
                        @endif
                        @if ($matchedAsset->assignee)
                            &middot; Pemakai: {{ $matchedAsset->assignee->name }}
                        @endif
                    </p>
                </div>
                <x-ui.button variant="secondary" size="sm" :href="route('itam.show', $matchedAsset)" class="shrink-0">
                    <span>Lihat Kartu Aset</span>
                    <x-ui.icon name="chevron-right" :size="14" />
                </x-ui.button>
            </section>
        @endif

        {{-- Kesimpulan & Langkah Selanjutnya --}}
        <div class="ui-alert" role="note">
            <div class="min-w-0 flex-1">
                <p class="font-medium" style="color: var(--text-primary);">Kesimpulan &amp; Tindak Lanjut</p>
                <p class="mt-1 whitespace-pre-line" style="color: var(--text-secondary);">
                    {{ $report->summary }}
                </p>

                @if ($canManageDocs || $canCreatePr)
                    <div class="no-print mt-3 flex flex-wrap items-center gap-2 border-t pt-3" style="border-color: var(--border-subtle);">
                        @if ($canManageDocs)
                            <x-ui.button variant="secondary" size="sm" :href="route('documentation.activities.create', ['from_diagnostic' => $report->id])">
                                <x-ui.icon name="file-text" :size="14" />
                                <span>Catat ke Activity Report</span>
                            </x-ui.button>
                        @endif

                        @if ($canCreatePr)
                            <x-ui.button variant="secondary" size="sm" :href="route('procurement.requests.create', ['from_diagnostic' => $report->id])">
                                <x-ui.icon name="shopping-bag" :size="14" />
                                <span>Ajukan PR Penggantian</span>
                            </x-ui.button>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Ringkasan Identitas Perangkat --}}
        <section class="ui-section" aria-label="Detail perangkat">
            <div class="ui-section-row">
                <span class="text-xs font-medium" style="color: var(--text-muted);">Hostname</span>
                <span class="font-mono text-sm font-medium" style="color: var(--text-primary);">{{ $report->hostname }}</span>
            </div>

            @if ($report->serial_number)
                <div class="ui-section-row">
                    <span class="text-xs font-medium" style="color: var(--text-muted);">Serial Number (BIOS)</span>
                    <span class="font-mono text-sm" style="color: var(--text-primary);">{{ $report->serial_number }}</span>
                </div>
            @endif

            @if ($report->device_user)
                <div class="ui-section-row">
                    <span class="text-xs font-medium" style="color: var(--text-muted);">Pengguna Perangkat</span>
                    <span class="text-sm" style="color: var(--text-primary);">{{ $report->device_user }}</span>
                </div>
            @endif

            @if ($report->department || $report->location)
                <div class="ui-section-row">
                    <span class="text-xs font-medium" style="color: var(--text-muted);">Departemen / Lokasi</span>
                    <span class="text-sm" style="color: var(--text-primary);">
                        {{ $report->department?->name ?? '-' }} &middot; {{ $report->location?->name ?? '-' }}
                    </span>
                </div>
            @endif

            @if ($report->script)
                <div class="ui-section-row">
                    <span class="text-xs font-medium" style="color: var(--text-muted);">Script yang Digunakan</span>
                    <a
                        href="{{ route('operations.scripts.show', $report->script) }}"
                        class="text-sm font-medium hover:underline"
                        style="color: var(--text-primary);"
                    >
                        {{ $report->script->title }} (<span class="font-mono text-xs">{{ $report->script->filename }}</span>)
                    </a>
                </div>
            @endif
        </section>

        {{-- Lampiran Output CMD --}}
        @if ($report->raw_output)
            <section aria-label="Output diagnostik">
                <x-ui.code-block
                    :filename="$report->report_code . '.txt'"
                    :content="$report->raw_output"
                    code-id="diagnostic-raw-output"
                />
            </section>
        @endif

        {{-- Aksi Sekunder --}}
        @if ($canManageScripts)
            <footer
                class="no-print flex items-center justify-end gap-2 border-t pt-4"
                style="border-color: var(--border-subtle);"
            >
                <x-ui.button variant="ghost" size="sm" :href="route('operations.reports.edit', $report)">
                    <x-ui.icon name="pencil" :size="14" />
                    <span>Edit</span>
                </x-ui.button>

                <form
                    method="POST"
                    action="{{ route('operations.reports.destroy', $report) }}"
                    data-confirm-delete="Hapus laporan diagnostik '{{ $report->report_code }}'?"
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
