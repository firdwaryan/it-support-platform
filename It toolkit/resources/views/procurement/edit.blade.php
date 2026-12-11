@extends('layouts.app', ['title' => 'Ubah ' . $purchaseRequest->pr_number])

@section('content')
    <div class="space-y-6">
        <div>
            <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('procurement.index') }}" class="hover:underline" style="color: var(--text-secondary);">Procurement Management</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('procurement.requests.show', $purchaseRequest) }}" class="hover:underline" style="color: var(--text-secondary);">{{ $purchaseRequest->pr_number }}</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>Ubah</span>
            </div>

            <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                Ubah Purchase Request — {{ $purchaseRequest->pr_number }}
            </h1>
            @if ($purchaseRequest->status === \App\Models\PurchaseRequest::STATUS_REVISION && $purchaseRequest->approval_notes)
                <div class="mt-3">
                    <x-ui.alert tone="warning">
                        <strong>Catatan Revisi Supervisor IT:</strong> {{ $purchaseRequest->approval_notes }}
                    </x-ui.alert>
                </div>
            @endif
        </div>

        <form method="POST" action="{{ route('procurement.requests.update', $purchaseRequest) }}">
            @csrf
            @method('PUT')
            @include('procurement._form')
        </form>
    </div>
@endsection
