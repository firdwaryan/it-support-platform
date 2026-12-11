@extends('layouts.app', ['title' => $document->doc_code . ' — ' . $document->title])

@section('content')
    @php
        $isSop = $document->type === \App\Models\Document::TYPE_SOP;
        $listRoute = $isSop ? 'documentation.sop' : 'documentation.index';
        $canManageDocs = auth()->user()?->hasPermission('docs.manage') ?? false;
    @endphp

    <div class="space-y-6">
        <div class="space-y-4">
            <div class="no-print flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route($listRoute) }}" class="hover:underline" style="color: var(--text-secondary);">{{ $document->typeLabel() }}</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span class="font-mono">{{ $document->doc_code }}</span>
            </div>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">
                            {{ $document->doc_code }}
                        </span>
                        @if ($document->status !== 'published')
                            <x-ui.badge :tone="$document->statusTone()">
                                {{ $document->statusLabel() }}
                            </x-ui.badge>
                        @endif
                        <span class="text-xs" style="color: var(--text-muted);">
                            v{{ $document->version }} &middot; {{ $document->categoryLabel() }}
                        </span>
                    </div>

                    <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                        {{ $document->title }}
                    </h1>
                    <p class="mt-1 text-sm leading-relaxed" style="color: var(--text-secondary);">
                        {{ $document->summary }}
                    </p>
                </div>

                <div class="no-print flex shrink-0 items-center gap-2">
                    <x-ui.button variant="primary" size="sm" onclick="window.print()">
                        <x-ui.icon name="printer" :size="14" />
                        <span>Cetak</span>
                    </x-ui.button>

                    <x-ui.button variant="secondary" size="sm" :href="route($listRoute)">
                        <x-ui.icon name="arrow-left" :size="14" />
                        <span>Daftar</span>
                    </x-ui.button>
                </div>
            </div>
        </div>

        @if (session('status'))
            <x-ui.alert tone="success" class="no-print">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Isi Dokumen --}}
        <article class="ui-section p-5 sm:p-6">
            <div
                class="whitespace-pre-line text-sm leading-7"
                style="color: var(--text-primary);"
            >{{ $document->content }}</div>
        </article>

        {{-- Script .bat yang disebut di dalam dokumen (pintasan 1-klik ke Script Library) --}}
        @if (isset($referencedScripts) && $referencedScripts->isNotEmpty())
            <section class="no-print" aria-labelledby="doc-scripts-heading">
                <h2 id="doc-scripts-heading" class="mb-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Script Terkait yang Disebut di Dokumen Ini
                </h2>
                <div class="script-list">
                    @foreach ($referencedScripts as $script)
                        <div class="script-row">
                            <a href="{{ route('operations.scripts.show', $script) }}" class="script-row-link">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium" style="color: var(--text-primary);">
                                        {{ $script->title }}
                                    </p>
                                    <p class="mt-0.5 truncate text-xs" style="color: var(--text-secondary);">
                                        <span class="font-mono">{{ $script->filename }}</span> &middot; {{ $script->description }}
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

        {{-- Footer & Aksi Sekunder --}}
        <footer
            class="flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between"
            style="border-color: var(--border-subtle);"
        >
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs" style="color: var(--text-muted);">
                <span>{{ $document->typeLabel() }} v{{ $document->version }}</span>
                <span aria-hidden="true">&middot;</span>
                <span>Diperbarui {{ $document->updated_at?->format('d M Y, H:i') }}</span>
                @if ($document->updatedBy)
                    <span>oleh {{ $document->updatedBy->name }}</span>
                @endif
            </div>

            @if ($canManageDocs)
                <div class="no-print flex items-center gap-2">
                    <x-ui.button variant="ghost" size="sm" :href="route('documentation.documents.edit', $document)">
                        <x-ui.icon name="pencil" :size="14" />
                        <span>Edit</span>
                    </x-ui.button>

                    <form
                        method="POST"
                        action="{{ route('documentation.documents.destroy', $document) }}"
                        data-confirm-delete="Hapus dokumen '{{ $document->title }}'?"
                    >
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger" size="sm">
                            <x-ui.icon name="trash" :size="14" />
                            <span>Hapus</span>
                        </x-ui.button>
                    </form>
                </div>
            @endif
        </footer>
    </div>
@endsection
