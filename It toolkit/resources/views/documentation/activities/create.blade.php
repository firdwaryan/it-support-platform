@extends('layouts.app', ['title' => 'Catat Activity Report'])

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('documentation.activities.index') }}" class="hover:underline" style="color: var(--text-secondary);">Activity Report</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Catat</span>
                </div>
                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Catat Activity Report
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('documentation.activities.index')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Kembali</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('documentation.activities.store') }}">
            @csrf
            @include('documentation.activities._form', ['activity' => $activity ?? null, 'submitLabel' => 'Simpan Aktivitas'])
        </form>
    </div>
@endsection
