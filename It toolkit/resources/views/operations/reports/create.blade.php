@extends('layouts.app', ['title' => 'Catat Laporan Diagnostik'])

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('operations.reports.index') }}" class="hover:underline" style="color: var(--text-secondary);">Diagnostic Reports</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Catat Laporan</span>
                </div>
                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Catat Laporan Diagnostik
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('operations.reports.index')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Kembali</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('operations.reports.store') }}">
            @csrf
            @include('operations.reports._form', ['report' => null, 'submitLabel' => 'Simpan Laporan'])
        </form>
    </div>
@endsection
