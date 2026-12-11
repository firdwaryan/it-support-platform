@extends('layouts.app', ['title' => 'Edit — ' . $document->title])

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a
                        href="{{ $document->type === 'sop' ? route('documentation.sop') : route('documentation.index') }}"
                        class="hover:underline"
                        style="color: var(--text-secondary);"
                    >
                        {{ $document->typeLabel() }}
                    </a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('documentation.documents.show', $document) }}" class="truncate hover:underline" style="color: var(--text-secondary);">
                        {{ $document->doc_code }}
                    </a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Edit</span>
                </div>
                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Edit {{ $document->typeLabel() }}
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('documentation.documents.show', $document)">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Detail</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('documentation.documents.update', $document) }}">
            @csrf
            @method('PUT')
            @include('documentation.documents._form', ['document' => $document, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
