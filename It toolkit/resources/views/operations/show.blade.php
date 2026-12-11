@extends('layouts.app', ['title' => $script->title])

@section('content')
    @php
        $canManageScripts = auth()->user()?->hasPermission('scripts.manage') ?? false;
    @endphp

    <div class="space-y-6">
        {{-- Breadcrumb & Header Utama --}}
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a
                    href="{{ route('dashboard') }}"
                    class="hover:underline"
                    style="color: var(--text-secondary);"
                >
                    Dashboard
                </a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a
                    href="{{ route('operations.index') }}"
                    class="hover:underline"
                    style="color: var(--text-secondary);"
                >
                    Script Library
                </a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a
                    href="{{ route('operations.index', ['category' => $script->category]) }}"
                    class="hover:underline"
                    style="color: var(--text-secondary);"
                >
                    {{ $script->categoryLabel() }}
                </a>
            </div>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <h1
                        class="text-lg font-semibold tracking-tight sm:text-xl"
                        style="color: var(--text-primary);"
                    >
                        {{ $script->title }}
                    </h1>
                    <p class="mt-1 text-sm leading-relaxed" style="color: var(--text-secondary);">
                        {{ $script->description }}
                    </p>
                </div>

                {{-- Aksi Utama Pengguna: Unduh .bat, Salin, Pin, Cetak --}}
                <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                    <x-ui.button variant="secondary" size="md" onclick="window.print()" title="Cetak halaman script">
                        <x-ui.icon name="printer" :size="15" />
                        <span>Cetak</span>
                    </x-ui.button>

                    <x-ui.button
                        variant="primary"
                        size="md"
                        :href="route('operations.scripts.download', $script)"
                    >
                        <x-ui.icon name="download" :size="15" />
                        <span>Unduh .bat</span>
                    </x-ui.button>

                    <x-ui.button
                        variant="secondary"
                        size="md"
                        data-copy-script="script-code-preview"
                        aria-label="Salin isi script ke clipboard"
                    >
                        <x-ui.icon name="copy" :size="15" data-copy-icon="default" />
                        <x-ui.icon name="check" :size="15" class="hidden" data-copy-icon="done" />
                        <span data-copy-label>Salin</span>
                    </x-ui.button>

                    @if ($canManageScripts)
                        <x-ui.button
                            variant="secondary"
                            size="md"
                            :href="route('operations.reports.create', ['script' => $script->slug])"
                            title="Catat hasil pemeriksaan dari script ini ke Diagnostic Report"
                        >
                            <x-ui.icon name="file-text" :size="15" />
                            <span>Catat Hasil</span>
                        </x-ui.button>

                        <form method="POST" action="{{ route('operations.scripts.pin', $script) }}">
                            @csrf
                            <x-ui.button
                                type="submit"
                                variant="secondary"
                                size="icon"
                                class="h-9 w-9"
                                title="{{ $script->is_pinned ? 'Dipin — klik untuk lepas sematan' : 'Pin ke atas daftar' }}"
                                aria-label="{{ $script->is_pinned ? 'Lepas sematan script' : 'Sematkan script' }}"
                                :data-active="$script->is_pinned ? 'true' : null"
                            >
                                <x-ui.icon name="pin" :size="15" />
                            </x-ui.button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Flash Status --}}
        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Informasi Penting Sebelum Menjalankan (di atas kode, bukan di bawah) --}}
        @if ($script->requires_admin || $script->notes)
            <div class="space-y-3">
                @if ($script->requires_admin)
                    <div class="ui-alert ui-alert-warning" role="note">
                        <x-ui.icon name="shield-alert" :size="16" style="flex-shrink: 0; margin-top: 1px;" />
                        <div>
                            <p class="font-medium">Tips Menjalankan di Windows</p>
                            <p class="mt-0.5 opacity-90">
                                Setelah mengunduh <code class="font-mono">{{ $script->filename }}</code>, klik kanan file lalu pilih <strong>Run as administrator</strong> agar perintah Windows di dalamnya berjalan penuh.
                            </p>
                        </div>
                    </div>
                @endif

                @if ($script->notes)
                    <div class="ui-alert" role="note">
                        <div class="min-w-0">
                            <p class="font-medium" style="color: var(--text-primary);">Catatan Penggunaan</p>
                            <p class="mt-0.5 whitespace-pre-line" style="color: var(--text-secondary);">
                                {{ $script->notes }}
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Pratinjau Kode Monospace (.bat) --}}
        <section aria-label="Pratinjau isi script">
            <x-ui.code-block
                :filename="$script->filename"
                :content="$script->content"
                :line-count="$script->lineCount()"
            />
        </section>

        {{-- Aksi Sekunder / Manajemen Script (tenang & terpisah dari aksi utama) --}}
        <footer
            class="flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between"
            style="border-color: var(--border-subtle);"
        >
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs" style="color: var(--text-muted);">
                <span>{{ $script->categoryLabel() }}</span>
                <span aria-hidden="true">&middot;</span>
                <span>Diperbarui {{ $script->updated_at?->format('d M Y, H:i') }}</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($canManageScripts)
                    <x-ui.button
                        variant="secondary"
                        size="sm"
                        :href="route('operations.reports.create', ['script' => $script->slug])"
                    >
                        <x-ui.icon name="file-text" :size="14" />
                        <span>Catat Laporan</span>
                    </x-ui.button>

                    <x-ui.button variant="ghost" size="sm" :href="route('operations.scripts.edit', $script)">
                        <x-ui.icon name="pencil" :size="14" />
                        <span>Edit</span>
                    </x-ui.button>

                    <form
                        method="POST"
                        action="{{ route('operations.scripts.destroy', $script) }}"
                        data-confirm-delete="Hapus script '{{ $script->title }}' dari Script Library?"
                    >
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger" size="sm">
                            <x-ui.icon name="trash" :size="14" />
                            <span>Hapus</span>
                        </x-ui.button>
                    </form>
                @endif
            </div>
        </footer>
    </div>
@endsection
