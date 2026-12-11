@extends('layouts.app', ['title' => 'Buat Purchase Request'])

@section('content')
    <div class="space-y-6">
        <div>
            <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('procurement.index') }}" class="hover:underline" style="color: var(--text-secondary);">Procurement Management</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>Buat PR</span>
            </div>

            <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                Buat Purchase Request (PR) Baru
            </h1>
            <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                Nomor PR akan dibuat otomatis sesuai standar prefix perusahaan.
            </p>
        </div>

        <form method="POST" action="{{ route('procurement.requests.store') }}">
            @csrf
            @include('procurement._form')
        </form>
    </div>
@endsection
