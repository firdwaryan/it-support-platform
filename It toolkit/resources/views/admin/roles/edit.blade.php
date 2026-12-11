@extends('layouts.app', ['title' => 'Edit Role — ' . $role->name])

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('admin.roles.index') }}" class="hover:underline" style="color: var(--text-secondary);">Role &amp; Akses</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Edit</span>
                </div>
                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Edit Role
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('admin.roles.index')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Kembali</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('admin.roles.update', $role) }}">
            @csrf
            @method('PUT')
            @include('admin.roles._form', ['role' => $role, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
