@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    @php
        $user = auth()->user();
        $quickActions = [];

        if ($user?->hasPermission('itam.view')) {
            $quickActions[] = [
                'label' => 'Direktori Remote & Ekstensi',
                'meta' => 'Cari IP, AnyDesk & Ekstensi IP Phone',
                'url' => route('itam.sso', ['next' => '/directory']),
            ];
            $quickActions[] = [
                'label' => 'Impor Pintar / Input Aset ITAM',
                'meta' => 'Unggah Excel/Word/CSV atau tambah aset baru',
                'url' => route('itam.sso', ['next' => '/tools/import']),
            ];
        }
        if ($user?->hasPermission('scripts.manage')) {
            $quickActions[] = [
                'label' => 'Catat Diagnostik',
                'meta' => 'Rekam hasil pemeriksaan perangkat & .bat',
                'url' => route('operations.reports.create'),
            ];
        }
        if ($user?->hasPermission('docs.view')) {
            $quickActions[] = [
                'label' => 'Knowledge Base & Panduan',
                'meta' => 'Cari panduan jaringan, Wi-Fi, driver & SOP',
                'url' => route('documentation.index'),
            ];
        }
        if ($user?->hasPermission('procurement.create')) {
            $quickActions[] = [
                'label' => 'Buat Purchase Request',
                'meta' => 'Ajukan pengadaan perangkat atau sparepart',
                'url' => route('procurement.requests.create'),
            ];
        }

        $hasPinnedScripts = isset($pinnedScripts) && $pinnedScripts->isNotEmpty();
    @endphp

    <div class="space-y-8">
        {{-- 1. Prioritas Tertinggi: Perlu Perhatian (hanya tampil bila ada tindak lanjut aktif sesuai hak akses) --}}
        @if (! empty($attentionItems))
            <section aria-labelledby="attention-heading">
                <h2
                    id="attention-heading"
                    class="mb-2.5 text-xs font-semibold uppercase tracking-wider"
                    style="color: var(--text-muted);"
                >
                    Perlu Perhatian
                </h2>

                <div class="script-list">
                    @foreach ($attentionItems as $item)
                        <div class="script-row">
                            <a href="{{ $item['url'] }}" class="script-row-link">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium" style="color: var(--text-primary);">
                                        {{ $item['label'] }}
                                    </p>
                                    <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                        {{ $item['meta'] }}
                                    </p>
                                </div>
                            </a>

                            <div class="flex shrink-0 items-center gap-2 pl-2">
                                <span class="script-row-chevron flex h-7 w-5 items-center justify-center" aria-hidden="true">
                                    <x-ui.icon name="chevron-right" :size="15" />
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 2. Ruang Kerja Utama: Modul Aplikasi --}}
        <section aria-labelledby="launcher-heading">
            <h1
                id="launcher-heading"
                class="mb-3 text-xs font-semibold uppercase tracking-wider"
                style="color: var(--text-muted);"
            >
                Modul Kerja
            </h1>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($modules as $module)
                    <x-ui.module-tile :module="$module" />
                @endforeach
            </div>
        </section>

        {{-- 3. Operasional Harian: Script Dipin & Pintasan Cepat --}}
        @if ($hasPinnedScripts || $quickActions !== [])
            <div class="space-y-8">
                @if ($hasPinnedScripts)
                    <section aria-labelledby="pinned-scripts-heading">
                        <div class="mb-2.5 flex items-center justify-between gap-2">
                            <h2
                                id="pinned-scripts-heading"
                                class="text-xs font-semibold uppercase tracking-wider"
                                style="color: var(--text-muted);"
                            >
                                Script Favorit (Dipin)
                            </h2>
                            <a
                                href="{{ route('operations.index') }}"
                                class="text-xs hover:underline"
                                style="color: var(--text-secondary);"
                            >
                                Semua script &rarr;
                            </a>
                        </div>

                        <div class="script-list">
                            @foreach ($pinnedScripts as $script)
                                <div class="script-row">
                                    <a href="{{ route('operations.scripts.show', $script) }}" class="script-row-link">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-medium" style="color: var(--text-primary);">
                                                {{ $script->title }}
                                            </p>
                                            <p class="mt-0.5 font-mono text-xs" style="color: var(--text-muted);">
                                                {{ $script->filename }}
                                            </p>
                                        </div>
                                    </a>

                                    <div class="script-row-action flex shrink-0 items-center gap-1 pl-2">
                                        <a
                                            href="{{ route('operations.scripts.download', $script) }}"
                                            class="ui-btn ui-btn-ghost ui-btn-icon"
                                            title="Unduh {{ $script->filename }}"
                                            aria-label="Unduh {{ $script->filename }}"
                                        >
                                            <x-ui.icon name="download" :size="15" />
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($quickActions !== [])
                    <section aria-labelledby="quick-actions-heading">
                        <h2
                            id="quick-actions-heading"
                            class="mb-2.5 text-xs font-semibold uppercase tracking-wider"
                            style="color: var(--text-muted);"
                        >
                            Pintasan Cepat
                        </h2>

                        <div class="script-list">
                            @foreach ($quickActions as $action)
                                <div class="script-row">
                                    <a href="{{ $action['url'] }}" class="script-row-link">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-medium" style="color: var(--text-primary);">
                                                {{ $action['label'] }}
                                            </p>
                                            <p class="mt-0.5 truncate text-xs" style="color: var(--text-muted);">
                                                {{ $action['meta'] }}
                                            </p>
                                        </div>
                                    </a>

                                    <span class="script-row-chevron flex h-7 w-5 shrink-0 items-center justify-center" aria-hidden="true">
                                        <x-ui.icon name="chevron-right" :size="15" />
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        @endif
    </div>
@endsection
