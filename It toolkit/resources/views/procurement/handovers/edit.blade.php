@extends('layouts.app', ['title' => 'Ubah ' . $handover->handover_code])

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('procurement.handovers.index') }}" class="hover:underline" style="color: var(--text-secondary);">Serah Terima</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('procurement.handovers.show', $handover) }}" class="hover:underline" style="color: var(--text-secondary);">{{ $handover->handover_code }}</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>Ubah</span>
            </div>

            <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                Ubah Serah Terima — {{ $handover->handover_code }}
            </h1>
        </div>

        <form method="POST" action="{{ route('procurement.handovers.update', $handover) }}">
            @csrf
            @method('PUT')
            @include('procurement.handovers._form')
        </form>
    </div>
@endsection
