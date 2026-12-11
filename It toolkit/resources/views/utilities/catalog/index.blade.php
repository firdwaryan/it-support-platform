@extends('layouts.app', ['title' => 'Katalog Aplikasi Eksternal'])

@section('content')
    @php
        $isFiltering = $search !== '' || $selectedCategory !== '';
        $canManageUtilities = auth()->user()?->hasPermission('utilities.manage') ?? false;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('utilities.index') }}" class="hover:underline" style="color: var(--text-secondary);">IT Utilities</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Katalog Aplikasi</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Katalog Aplikasi Eksternal
                </h1>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                <x-ui.export-menu
                    :xlsx-url="route('utilities.catalog.export-xlsx', ['q' => $search, 'category' => $selectedCategory])"
                    :docx-url="route('utilities.catalog.export-docx', ['q' => $search, 'category' => $selectedCategory])"
                    :csv-url="route('utilities.catalog.export-csv', ['q' => $search, 'category' => $selectedCategory])"
                />

                @if ($canManageUtilities)
                    <x-ui.button variant="primary" size="sm" :href="route('utilities.catalog.create')" class="shrink-0">
                        <x-ui.icon name="plus" :size="14" />
                        <span>Tambah Aplikasi</span>
                    </x-ui.button>
                @endif
            </div>
        </div>

        <x-utilities.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Portal Internal Terkonfigurasi (dari /admin/settings) --}}
        @if (! empty($internalPortals))
            <section aria-labelledby="internal-portals-heading" class="space-y-2">
                <h2 id="internal-portals-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Portal Internal Perusahaan
                </h2>
                <div class="script-list">
                    @foreach ($internalPortals as $portal)
                        <article class="script-row">
                            <div class="min-w-0 flex-1">
                                <a
                                    href="{{ $portal['url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="script-row-link inline-flex items-center gap-1.5 text-sm font-medium"
                                    style="color: var(--text-primary);"
                                >
                                    <span>{{ $portal['name'] }}</span>
                                    <x-ui.icon name="external-link" :size="13" style="color: var(--text-muted);" />
                                </a>
                                <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">{{ $portal['note'] }}</p>
                            </div>
                            <span class="hidden font-mono text-xs sm:inline" style="color: var(--text-muted);">
                                {{ $portal['url'] }}
                            </span>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Pencarian & Filter Kategori --}}
        <section aria-label="Pencarian dan filter katalog">
            <form method="GET" action="{{ route('utilities.catalog.index') }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                <div class="min-w-0 flex-1">
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        class="ui-input-field"
                        :value="$search"
                        placeholder="Cari nama aplikasi, fungsi, atau catatan..."
                        aria-label="Cari aplikasi eksternal"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select name="category" class="ui-select w-full sm:w-48" aria-label="Filter kategori katalog" onchange="this.form.submit()">
                        <option value="">Semua Kategori ({{ $matchingTotal }})</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected($selectedCategory === $key)>
                                {{ $label }} ({{ $categoryCounts[$key] ?? 0 }})
                            </option>
                        @endforeach
                    </select>

                    <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                    @if ($isFiltering)
                        <x-ui.button variant="ghost" size="sm" :href="route('utilities.catalog.index')">
                            <x-ui.icon name="x" :size="13" />
                            <span>Reset</span>
                        </x-ui.button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Katalog --}}
        <section aria-label="Daftar aplikasi eksternal">
            @if ($tools->isEmpty())
                <div class="py-12 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        Tidak ada aplikasi yang cocok di katalog.
                    </p>
                </div>
            @else
                <div class="script-list">
                    @foreach ($tools as $tool)
                        <article class="script-row" data-tool-name="{{ $tool->name }}">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a
                                        href="{{ $tool->url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="script-row-link !flex-none inline-flex items-center gap-1.5 text-sm font-medium leading-snug"
                                        style="color: var(--text-primary);"
                                    >
                                        <span>{{ $tool->name }}</span>
                                        <x-ui.icon name="external-link" :size="13" style="color: var(--text-muted);" />
                                    </a>

                                    <span class="text-[11px]" style="color: var(--text-muted);">
                                        {{ $tool->platform }}
                                        @if (! $tool->is_free)
                                            &middot; Lisensi
                                        @endif
                                    </span>
                                </div>

                                <p class="mt-0.5 line-clamp-1 text-xs" style="color: var(--text-secondary);">
                                    {{ $tool->description }}
                                </p>

                                <p class="mt-1 text-[11px]" style="color: var(--text-muted);">
                                    @if ($selectedCategory === '')
                                        <span>{{ $tool->categoryLabel() }}</span>
                                        @if ($tool->notes)
                                            <span aria-hidden="true"> &middot; </span>
                                        @endif
                                    @endif
                                    @if ($tool->notes)
                                        <span>{{ $tool->notes }}</span>
                                    @endif
                                </p>
                            </div>

                            @if ($canManageUtilities)
                                <div class="flex shrink-0 items-center gap-1">
                                    <x-ui.button
                                        variant="ghost"
                                        size="icon"
                                        :href="route('utilities.catalog.edit', $tool)"
                                        title="Edit {{ $tool->name }}"
                                        aria-label="Edit {{ $tool->name }}"
                                        class="script-row-action"
                                    >
                                        <x-ui.icon name="pencil" :size="14" />
                                    </x-ui.button>

                                    <form
                                        method="POST"
                                        action="{{ route('utilities.catalog.destroy', $tool) }}"
                                        data-confirm-delete="Hapus '{{ $tool->name }}' dari katalog?"
                                        class="script-row-action"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button
                                            type="submit"
                                            variant="ghost"
                                            size="icon"
                                            title="Hapus {{ $tool->name }}"
                                            aria-label="Hapus {{ $tool->name }}"
                                        >
                                            <x-ui.icon name="trash" :size="14" />
                                        </x-ui.button>
                                    </form>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
