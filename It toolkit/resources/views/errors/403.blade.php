@extends('layouts.app', ['title' => 'Akses Dibatasi'])

@section('content')
    <div class="mx-auto max-w-md py-16 text-center">
        <div
            class="mx-auto mb-4 flex h-11 w-11 items-center justify-center rounded-lg border"
            style="background-color: var(--bg-subtle); border-color: var(--border-default); color: var(--text-secondary);"
        >
            <x-ui.icon name="shield" :size="20" />
        </div>

        <p class="font-mono text-xs" style="color: var(--text-muted);">403</p>
        <h1 class="mt-1 text-lg font-semibold tracking-tight" style="color: var(--text-primary);">
            Akses Dibatasi
        </h1>
        <p class="mt-1.5 text-sm" style="color: var(--text-secondary);">
            Role akun Anda tidak memiliki izin untuk membuka halaman atau menjalankan tindakan ini.
        </p>

        <div class="mt-6 flex justify-center gap-2">
            <x-ui.button variant="primary" size="sm" :href="route('dashboard')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Kembali ke Dashboard</span>
            </x-ui.button>
        </div>
    </div>
@endsection
