@extends('layouts.app', ['title' => 'Panduan Troubleshooting Cepat'])

@section('content')
    @php
        $canManageScripts = auth()->user()?->hasPermission('scripts.manage') ?? false;
        $canViewUtilities = auth()->user()?->hasPermission('utilities.view') ?? false;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="no-print mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('operations.index') }}" class="hover:underline" style="color: var(--text-secondary);">IT Operations</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Panduan Gejala</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Panduan Troubleshooting Cepat
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" onclick="window.print()" class="no-print shrink-0">
                <x-ui.icon name="printer" :size="14" />
                <span>Cetak Panduan</span>
            </x-ui.button>
        </div>

        <x-operations.nav />

        {{-- Acuan Lingkungan IT Perusahaan & Pintasan Utilitas Pendukung --}}
        @if (! empty($infraReference) || $canViewUtilities)
            <section class="ui-section" aria-label="Acuan standar lingkungan IT perusahaan">
                <div class="space-y-3 p-4 sm:px-5">
                    @if (! empty($infraReference))
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                                Acuan Jaringan &amp; Standar Perusahaan Aktif
                            </p>
                            <div class="flex flex-wrap gap-x-6 gap-y-2 text-xs">
                                @foreach ($infraReference as $label => $value)
                                    <div>
                                        <span style="color: var(--text-muted);">{{ $label }}:</span>
                                        <span class="ml-1 font-mono font-medium" style="color: var(--text-primary);">{{ $value }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($canViewUtilities)
                        <div class="flex flex-wrap items-center gap-2 {{ ! empty($infraReference) ? 'border-t pt-3' : '' }}" style="border-color: var(--border-subtle);">
                            <span class="text-xs" style="color: var(--text-muted);">Alat bantu terkait:</span>
                            <x-ui.button variant="secondary" size="sm" :href="route('utilities.index')">
                                <x-ui.icon name="wrench" :size="13" />
                                <span>Kalkulator Subnet &amp; Hostname</span>
                            </x-ui.button>
                            <x-ui.button variant="secondary" size="sm" :href="route('utilities.reference')">
                                <x-ui.icon name="file-text" :size="13" />
                                <span>Referensi Port &amp; Win+R</span>
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- Daftar Skenario Troubleshooting --}}
        <section class="space-y-4" aria-label="Daftar panduan gejala">
            @foreach ($guides as $guide)
                <details class="ui-section group" @if ($loop->first) open @endif>
                    <summary
                        class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4"
                        style="color: var(--text-primary);"
                    >
                        <div>
                            <h2 class="text-sm font-semibold leading-snug">
                                {{ $guide['title'] }}
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                {{ count($guide['steps']) }} langkah pemeriksaan &middot; {{ $guide['scripts']->count() }} script terkait
                            </p>
                        </div>

                        <x-ui.icon name="chevron-right" :size="16" class="shrink-0 transition-transform group-open:rotate-90" style="color: var(--text-muted);" />
                    </summary>

                    <div class="space-y-4 border-t px-5 py-4" style="border-color: var(--border-subtle);">
                        <ol class="list-decimal space-y-1.5 pl-4 text-xs leading-relaxed" style="color: var(--text-secondary);">
                            @foreach ($guide['steps'] as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ol>

                        @if ($guide['scripts']->isNotEmpty())
                            <div class="space-y-1.5">
                                <p class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                                    Script .bat Terkait
                                </p>

                                <div class="script-list">
                                    @foreach ($guide['scripts'] as $script)
                                        <div class="script-row py-2">
                                            <div class="min-w-0 flex-1">
                                                <a
                                                    href="{{ route('operations.scripts.show', $script) }}"
                                                    class="script-row-link text-xs font-medium"
                                                    style="color: var(--text-primary);"
                                                >
                                                    {{ $script->title }}
                                                </a>
                                                <span class="ml-2 font-mono text-[11px]" style="color: var(--text-muted);">
                                                    {{ $script->filename }}
                                                </span>
                                            </div>

                                            <div class="flex shrink-0 items-center gap-1">
                                                <x-ui.button
                                                    variant="ghost"
                                                    size="icon"
                                                    :href="route('operations.scripts.download', $script)"
                                                    title="Unduh {{ $script->filename }}"
                                                    aria-label="Unduh {{ $script->filename }}"
                                                    class="script-row-action"
                                                >
                                                    <x-ui.icon name="download" :size="14" />
                                                </x-ui.button>

                                                <span class="script-row-chevron flex h-6 w-4 items-center justify-center" aria-hidden="true">
                                                    <x-ui.icon name="chevron-right" :size="14" />
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($canManageScripts)
                            <div class="flex justify-end pt-1">
                                <x-ui.button
                                    variant="secondary"
                                    size="sm"
                                    :href="route('operations.reports.create', ['symptom' => $guide['symptom_prefill']])"
                                >
                                    <x-ui.icon name="file-text" :size="14" />
                                    <span>Catat Hasil ke Diagnostic Report</span>
                                </x-ui.button>
                            </div>
                        @endif
                    </div>
                </details>
            @endforeach
        </section>
    </div>
@endsection
