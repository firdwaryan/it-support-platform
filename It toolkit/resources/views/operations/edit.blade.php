@extends('layouts.app', ['title' => 'Edit Script — ' . $script->title])

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="mb-2 flex flex-wrap items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a
                        href="{{ route('operations.index') }}"
                        class="hover:underline"
                        style="color: var(--text-secondary);"
                    >
                        Script Library
                    </a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a
                        href="{{ route('operations.scripts.show', $script) }}"
                        class="truncate hover:underline"
                        style="color: var(--text-secondary);"
                    >
                        {{ $script->title }}
                    </a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Edit</span>
                </div>

                <h1
                    class="text-lg font-semibold tracking-tight sm:text-xl"
                    style="color: var(--text-primary);"
                >
                    Edit Script (.bat)
                </h1>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                    Perbarui metadata atau isi file batch untuk <code class="font-mono text-xs">{{ $script->filename }}</code>.
                </p>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('operations.scripts.show', $script)">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Detail Script</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('operations.scripts.update', $script) }}">
            @csrf
            @method('PUT')
            @include('operations._form', ['script' => $script, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
