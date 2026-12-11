@extends('layouts.app', ['title' => 'Portabilitas & Pindah Perusahaan'])

@section('content')
    <div class="space-y-6">
        <div>
            <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('admin.index') }}" class="hover:underline" style="color: var(--text-secondary);">Administration</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>Portabilitas</span>
            </div>

            <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                Portabilitas &amp; Pindah Perusahaan
            </h1>
            <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                Ekspor atau impor aset kerja IT Support (Script Library, KB/SOP, Katalog Aplikasi, dan standar penomoran) dalam 1 file JSON tanpa membawa data operasional kantor lama.
            </p>
        </div>

        <x-admin.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert tone="warning">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </x-ui.alert>
        @endif

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 md:items-stretch">
            {{-- Ekspor Paket Portable --}}
            <section class="ui-section flex flex-col p-5 sm:p-6" aria-labelledby="export-heading">
                <h2 id="export-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Ekspor Paket Portable (JSON)
                </h2>
                <p class="mt-1 text-xs leading-relaxed" style="color: var(--text-secondary);">
                    Pilih koleksi kerja yang ingin dibawa ke instalasi perusahaan baru. Akun pengguna, PR, laporan aktivitas, diagnostic report, dan audit log tidak disertakan demi privasi perusahaan lama.
                </p>

                <form method="GET" action="{{ route('admin.portability.export') }}" class="mt-4 flex flex-1 flex-col space-y-3">
                    <label class="flex items-center gap-2.5 text-sm" style="color: var(--text-primary);">
                        <input type="checkbox" name="include_scripts" value="1" checked class="ui-checkbox" />
                        <span>Script Library .bat ({{ $counts['scripts'] }} script)</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-sm" style="color: var(--text-primary);">
                        <input type="checkbox" name="include_documents" value="1" checked class="ui-checkbox" />
                        <span>Template Knowledge Base &amp; SOP ({{ $counts['documents'] }} dokumen)</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-sm" style="color: var(--text-primary);">
                        <input type="checkbox" name="include_tools" value="1" checked class="ui-checkbox" />
                        <span>Katalog Aplikasi Eksternal ({{ $counts['tools'] }} aplikasi)</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-sm" style="color: var(--text-primary);">
                        <input type="checkbox" name="include_settings" value="1" checked class="ui-checkbox" />
                        <span>Standar Regional, Prefix Dokumen &amp; Pola Hostname</span>
                    </label>

                    <div class="mt-auto pt-3">
                        <x-ui.button type="submit" variant="primary" size="md">
                            <x-ui.icon name="download" :size="15" />
                            <span>Unduh Paket JSON</span>
                        </x-ui.button>
                    </div>
                </form>
            </section>

            {{-- Impor Paket Portable --}}
            <section class="ui-section flex flex-col p-5 sm:p-6" aria-labelledby="import-heading">
                <h2 id="import-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Impor Paket Portable (JSON)
                </h2>
                <p class="mt-1 text-xs leading-relaxed" style="color: var(--text-secondary);">
                    Unggah file <span class="font-mono">it-toolkit-portable-*.json</span> untuk memulihkan koleksi script, template KB/SOP, dan katalog aplikasi di instalasi ini. Data yang sudah ada dengan slug/nama sama akan diperbarui secara aman.
                </p>

                <form method="POST" action="{{ route('admin.portability.import') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label for="portable-bundle" class="ui-field-label">File Paket Portable (.json)</label>
                        <input
                            id="portable-bundle"
                            type="file"
                            name="bundle"
                            accept=".json,application/json"
                            class="ui-input-field py-2 text-xs"
                            required
                        />
                        <p class="ui-field-hint">Maksimal ukuran file 5 MB.</p>
                    </div>

                    <x-ui.button type="submit" variant="secondary" size="md">
                        <x-ui.icon name="archive" :size="15" />
                        <span>Impor Paket JSON</span>
                    </x-ui.button>
                </form>
            </section>
        </div>
    </div>
@endsection
