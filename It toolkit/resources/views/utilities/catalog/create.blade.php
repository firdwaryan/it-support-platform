@extends('layouts.app', ['title' => 'Tambah Aplikasi Eksternal'])

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('utilities.catalog.index') }}" class="hover:underline" style="color: var(--text-secondary);">Katalog Aplikasi</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Tambah</span>
                </div>
                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Tambah Aplikasi ke Katalog
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('utilities.catalog.index')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Kembali</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('utilities.catalog.store') }}">
            @csrf
            @include('utilities.catalog._form', ['tool' => null, 'submitLabel' => 'Simpan Aplikasi'])
        </form>
    </div>
@endsection
