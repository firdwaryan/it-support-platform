@extends('layouts.app', ['title' => 'Edit Pemasok'])

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('admin.suppliers.index') }}" class="hover:underline" style="color: var(--text-secondary);">Pemasok</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Edit</span>
                </div>
                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Edit {{ $supplier->name }}
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('admin.suppliers.index')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Kembali</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('admin.suppliers.update', $supplier) }}">
            @csrf
            @method('PUT')
            @include('admin.suppliers._form', ['supplier' => $supplier, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
