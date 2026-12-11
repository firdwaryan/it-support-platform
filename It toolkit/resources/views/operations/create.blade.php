@extends('layouts.app', ['title' => 'Tambah Script (.bat)'])

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a
                        href="{{ route('operations.index') }}"
                        class="hover:underline"
                        style="color: var(--text-secondary);"
                    >
                        Script Library
                    </a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Tambah Script</span>
                </div>

                <h1
                    class="text-lg font-semibold tracking-tight sm:text-xl"
                    style="color: var(--text-primary);"
                >
                    Tambah Script (.bat)
                </h1>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                    Simpan script batch diagnostik atau troubleshooting baru ke pustaka IT Support Toolkit.
                </p>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('operations.index')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Kembali</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('operations.scripts.store') }}">
            @csrf
            @include('operations._form', ['script' => null, 'submitLabel' => 'Simpan Script'])
        </form>
    </div>
@endsection
