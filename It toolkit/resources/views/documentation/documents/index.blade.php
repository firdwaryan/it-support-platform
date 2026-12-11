@extends('layouts.app', ['title' => $type === 'sop' ? 'Standard Operating Procedure (SOP)' : 'Knowledge Base'])

@section('content')
    @php
        $isSop = $type === \App\Models\Document::TYPE_SOP;
        $listRoute = $isSop ? 'documentation.sop' : 'documentation.index';
        $isFiltering = $search !== '' || $selectedCategory !== '' || $selectedStatus !== '';
        $canManageDocs = auth()->user()?->hasPermission('docs.manage') ?? false;
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Documentation &amp; Reporting</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    {{ $isSop ? 'Standard Operating Procedure (SOP)' : 'Knowledge Base' }}
                </h1>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                <x-ui.export-menu
                    :xlsx-url="route('documentation.documents.export-xlsx', ['type' => $type, 'q' => $search, 'category' => $selectedCategory, 'status' => $selectedStatus])"
                    :docx-url="route('documentation.documents.export-docx', ['type' => $type, 'q' => $search, 'category' => $selectedCategory, 'status' => $selectedStatus])"
                    :csv-url="route('documentation.documents.export-csv', ['type' => $type, 'q' => $search, 'category' => $selectedCategory, 'status' => $selectedStatus])"
                />

                @if ($canManageDocs)
                    <x-ui.button
                        variant="primary"
                        size="sm"
                        :href="route('documentation.documents.create', ['type' => $type])"
                        class="shrink-0"
                    >
                        <x-ui.icon name="plus" :size="14" />
                        <span>{{ $isSop ? 'Tambah SOP' : 'Tambah Artikel' }}</span>
                    </x-ui.button>
                @endif
            </div>
        </div>

        <x-documentation.nav :active-doc-type="$type" />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Pencarian & Filter --}}
        <section aria-label="Pencarian dan filter dokumen">
            <form method="GET" action="{{ route($listRoute) }}" class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
                <div class="min-w-0 flex-1">
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        class="ui-input-field"
                        :value="$search"
                        placeholder="Cari kode dokumen, judul, ringkasan, atau isi..."
                        aria-label="Cari dokumen"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select name="category" class="ui-select w-full sm:w-60" aria-label="Filter kategori dokumen" onchange="this.form.submit()">
                        <option value="">Semua Kategori ({{ $matchingTotal }})</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected($selectedCategory === $key)>
                                {{ $label }} ({{ $categoryCounts[$key] ?? 0 }})
                            </option>
                        @endforeach
                    </select>

                    <select name="status" class="ui-select w-full sm:w-36" aria-label="Filter status dokumen" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected($selectedStatus === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                    @if ($isFiltering)
                        <x-ui.button variant="ghost" size="sm" :href="route($listRoute)">
                            <x-ui.icon name="x" :size="13" />
                            <span>Reset</span>
                        </x-ui.button>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Dokumen --}}
        <section aria-label="Daftar dokumen">
            @if ($documents->isEmpty())
                <div class="py-14 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        {{ $isFiltering ? 'Tidak ada dokumen yang cocok.' : ($isSop ? 'Belum ada SOP tersimpan.' : 'Belum ada artikel Knowledge Base.') }}
                    </p>
                    <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                        {{ $isFiltering ? 'Coba kata kunci lain atau pilih kategori lain.' : 'Mulai dokumentasikan prosedur dan solusi tim IT Anda.' }}
                    </p>
                </div>
            @else
                <div class="script-list">
                    @foreach ($documents as $doc)
                        <article class="script-row" data-doc-code="{{ $doc->doc_code }}">
                            <div class="flex min-w-0 flex-1 items-start gap-3.5">
                                <span
                                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md border"
                                    style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                    aria-hidden="true"
                                >
                                    <x-ui.icon name="file-text" :size="15" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a
                                            href="{{ route('documentation.documents.show', $doc) }}"
                                            class="script-row-link text-sm font-medium leading-snug"
                                            style="color: var(--text-primary);"
                                        >
                                            {{ $doc->title }}
                                        </a>

                                        <span class="font-mono text-[11px]" style="color: var(--text-muted);">
                                            {{ $doc->doc_code }}
                                        </span>

                                        @if ($doc->status !== 'published')
                                            <x-ui.badge :tone="$doc->statusTone()">
                                                {{ $doc->statusLabel() }}
                                            </x-ui.badge>
                                        @endif
                                    </div>

                                    <p class="mt-0.5 line-clamp-1 text-xs" style="color: var(--text-secondary);">
                                        {{ $doc->summary }}
                                    </p>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px]" style="color: var(--text-muted);">
                                        @if ($selectedCategory === '')
                                            <span>{{ $doc->categoryLabel() }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                        @endif
                                        <span>v{{ $doc->version }}</span>
                                        <span aria-hidden="true">&middot;</span>
                                        <span>Diperbarui {{ $doc->updated_at?->format('d M Y') }}</span>
                                    </div>
                                </div>
                            </div>

                            <span class="script-row-chevron flex h-7 w-5 shrink-0 items-center justify-center" aria-hidden="true">
                                <x-ui.icon name="chevron-right" :size="15" />
                            </span>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
