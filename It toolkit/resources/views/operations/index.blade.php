@extends('layouts.app', ['title' => 'IT Operations & Diagnostic Tools'])

@section('content')
    @php
        $isFiltering = $search !== '' || $selectedCategory !== '';
        $showCategoryInRow = $selectedCategory === '' || $selectedCategory === 'pinned';
        $canManageScripts = auth()->user()?->hasPermission('scripts.manage') ?? false;
    @endphp

    <div class="space-y-6">
        {{-- Page Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a
                        href="{{ route('dashboard') }}"
                        class="hover:underline"
                        style="color: var(--text-secondary);"
                    >
                        Dashboard
                    </a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>IT Operations &amp; Diagnostic Tools</span>
                </div>

                <h1
                    class="text-lg font-semibold tracking-tight sm:text-xl"
                    style="color: var(--text-primary);"
                >
                    Script Library (.bat)
                </h1>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @if ($totalScripts > 0)
                    <x-ui.button
                        variant="secondary"
                        size="sm"
                        :href="route('operations.export-zip')"
                        title="Unduh seluruh koleksi .bat dalam satu file .zip untuk flashdisk offline"
                    >
                        <x-ui.icon name="archive" :size="14" />
                        <span>Paket .zip</span>
                    </x-ui.button>
                @endif

                @if ($canManageScripts)
                    <x-ui.button variant="primary" size="sm" :href="route('operations.scripts.create')">
                        <x-ui.icon name="plus" :size="14" />
                        <span>Tambah Script</span>
                    </x-ui.button>
                @endif
            </div>
        </div>

        <x-operations.nav />

        {{-- Flash Status --}}
        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Fokus Utama: Pencarian Lapang & Filter Kategori Dropdown --}}
        <section aria-label="Pencarian dan filter Script Library" class="space-y-4">
            <form
                method="GET"
                action="{{ route('operations.index') }}"
                class="flex flex-col gap-2.5 sm:flex-row sm:items-center"
            >
                <div class="min-w-0 flex-1">
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        class="ui-input-field"
                        :value="$search"
                        placeholder="Cari kendala, judul script, nama file, atau perintah (mis. dns, printer, baterai)..."
                        aria-label="Cari script di Script Library"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select name="category" class="ui-select w-full sm:w-52" aria-label="Filter kategori script" onchange="this.form.submit()">
                        <option value="">Semua Kategori ({{ $matchingTotal }})</option>
                        @if ($pinnedCount > 0 || $selectedCategory === 'pinned')
                            <option value="pinned" @selected($selectedCategory === 'pinned')>
                                Dipin ({{ $pinnedCount }})
                            </option>
                        @endif
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected($selectedCategory === $key)>
                                {{ $label }} ({{ $categoryCounts[$key] ?? 0 }})
                            </option>
                        @endforeach
                    </select>

                    <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                    @if ($isFiltering)
                        <x-ui.button variant="ghost" size="sm" :href="route('operations.index')">
                            <x-ui.icon name="x" :size="13" />
                            <span>Reset</span>
                        </x-ui.button>
                    @endif
                </div>
            </form>

            @if ($isFiltering)
                <p class="text-xs" style="color: var(--text-muted);">
                    Menampilkan <span class="font-medium" style="color: var(--text-primary);">{{ $scripts->count() }}</span> script
                    @if ($selectedCategory === 'pinned')
                        yang dipin
                    @elseif ($selectedCategory !== '')
                        di kategori {{ $categories[$selectedCategory] ?? $selectedCategory }}
                    @endif
                    @if ($search !== '')
                        untuk &ldquo;{{ $search }}&rdquo;
                    @endif
                </p>
            @endif
        </section>

        {{-- Daftar Script Minimalis (Klik di mana saja pada baris untuk detail) --}}
        <section aria-label="Daftar script">
            @if ($scripts->isEmpty())
                <div class="py-14 text-center">
                    <div
                        class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-lg border"
                        style="background-color: var(--bg-subtle); border-color: var(--border-default); color: var(--text-muted);"
                    >
                        <x-ui.icon name="terminal" :size="18" />
                    </div>

                    @if ($isFiltering)
                        <p class="text-sm font-medium" style="color: var(--text-primary);">
                            Tidak ada script yang cocok.
                        </p>
                        <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                            Coba kata kunci lain atau tampilkan semua kategori.
                        </p>
                        <div class="mt-4">
                            <x-ui.button variant="secondary" size="sm" :href="route('operations.index')">
                                <span>Tampilkan Semua</span>
                            </x-ui.button>
                        </div>
                    @else
                        <p class="text-sm font-medium" style="color: var(--text-primary);">
                            Script Library masih kosong.
                        </p>
                        <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                            Tambahkan file .bat pertama Anda untuk mulai mengumpulkan script diagnostik.
                        </p>
                        <div class="mt-4">
                            <x-ui.button variant="primary" size="sm" :href="route('operations.scripts.create')">
                                <x-ui.icon name="plus" :size="14" />
                                <span>Tambah Script Pertama</span>
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            @else
                <div class="script-list">
                    @foreach ($scripts as $script)
                        <article class="script-row" data-script-slug="{{ $script->slug }}">
                            <div class="flex min-w-0 flex-1 items-start gap-3.5">
                                {{-- Ikon halus konsisten dengan Dashboard --}}
                                <span
                                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md border"
                                    style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                    aria-hidden="true"
                                >
                                    <x-ui.icon name="terminal" :size="15" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    {{-- Baris 1: Judul --}}
                                    <a
                                        href="{{ route('operations.scripts.show', $script) }}"
                                        class="script-row-link block text-sm font-medium leading-snug"
                                        style="color: var(--text-primary);"
                                    >
                                        {{ $script->title }}
                                    </a>

                                    {{-- Baris 2: Deskripsi singkat --}}
                                    <p
                                        class="mt-0.5 line-clamp-1 text-xs leading-relaxed"
                                        style="color: var(--text-secondary);"
                                    >
                                        {{ $script->description }}
                                    </p>

                                    {{-- Baris 3: Metadata tenang --}}
                                    <div
                                        class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px]"
                                        style="color: var(--text-muted);"
                                    >
                                        <span class="font-mono">{{ $script->filename }}</span>
                                        @if ($showCategoryInRow)
                                            <span aria-hidden="true">&middot;</span>
                                            <span>{{ $script->categoryLabel() }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Sisi Kanan: Ikon Pin & Ikon Unduh seimbang --}}
                            <div class="flex shrink-0 items-center gap-1">
                                @if ($canManageScripts)
                                    <form
                                        method="POST"
                                        action="{{ route('operations.scripts.pin', $script) }}"
                                        class="script-row-action"
                                    >
                                        @csrf
                                        <x-ui.button
                                            type="submit"
                                            variant="ghost"
                                            size="icon"
                                            class="script-pin-btn"
                                            data-pinned="{{ $script->is_pinned ? 'true' : 'false' }}"
                                            aria-label="{{ $script->is_pinned ? 'Lepas sematan ' . $script->title : 'Sematkan ' . $script->title }}"
                                            title="{{ $script->is_pinned ? 'Dipin — klik untuk lepas' : 'Pin ke atas' }}"
                                        >
                                            <x-ui.icon name="pin" :size="14" />
                                        </x-ui.button>
                                    </form>
                                @endif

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

                                <span class="script-row-chevron flex h-7 w-5 items-center justify-center" aria-hidden="true">
                                    <x-ui.icon name="chevron-right" :size="15" />
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
