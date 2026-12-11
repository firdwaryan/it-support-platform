@extends('layouts.app', ['title' => 'Edit Pengguna — ' . $managedUser->name])

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('admin.users.index') }}" class="hover:underline" style="color: var(--text-secondary);">Pengguna</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Edit</span>
                </div>
                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Edit Pengguna
                </h1>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('admin.users.index')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Kembali</span>
            </x-ui.button>
        </div>

        <form method="POST" action="{{ route('admin.users.update', $managedUser) }}">
            @csrf
            @method('PUT')
            @include('admin.users._form', ['managedUser' => $managedUser, 'submitLabel' => 'Simpan Perubahan'])
        </form>
    </div>
@endsection
