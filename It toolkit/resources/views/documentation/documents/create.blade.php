@extends('layouts.app', ['title' => $type === 'sop' ? 'Tambah SOP' : 'Tambah Artikel Knowledge Base'])

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a
                        href="{{ $type === 'sop' ? route('documentation.sop') : route('documentation.index') }}"
                        class="hover:underline"
                        style="color: var(--text-secondary);"
                    >
                        {{ $type === 'sop' ? 'SOP' : 'Knowledge Base' }}
                    </a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Tambah</span>
                </div>
                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    {{ $type === 'sop' ? 'Tambah SOP Baru' : 'Tambah Artikel Knowledge Base' }}
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="$type === 'sop' ? route('documentation.sop') : route('documentation.index')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Kembali</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('documentation.documents.store') }}">
            @csrf
            @include('documentation.documents._form', ['document' => $document ?? null, 'submitLabel' => 'Simpan Dokumen'])
        </form>
    </div>
@endsection
