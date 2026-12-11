@extends('layouts.app', ['title' => 'Catat Serah Terima Barang'])

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('procurement.handovers.index') }}" class="hover:underline" style="color: var(--text-secondary);">Serah Terima</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>Catat</span>
            </div>

            <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                Catat Serah Terima Barang (BAST)
            </h1>
            <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                Nomor BAST dibuat otomatis. Satu PR dapat dicatat beberapa kali apabila barang diserahkan bertahap.
            </p>
        </div>

        <form method="POST" action="{{ route('procurement.handovers.store') }}">
            @csrf
            @include('procurement.handovers._form')
        </form>
    </div>
@endsection
