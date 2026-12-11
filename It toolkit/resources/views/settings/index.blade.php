@extends('layouts.app', ['title' => 'Pengaturan'])

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1
                    class="text-lg font-semibold tracking-tight sm:text-xl"
                    style="color: var(--text-primary);"
                >
                    Pengaturan
                </h1>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                    Preferensi tampilan, akun Anda, dan ringkasan konfigurasi perusahaan aktif.
                </p>
            </div>

            <x-ui.button variant="secondary" size="sm" :href="route('dashboard')">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Dashboard</span>
            </x-ui.button>
        </div>

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Pengaturan Tampilan --}}
        <section aria-labelledby="appearance-heading">
            <h2
                id="appearance-heading"
                class="mb-2.5 text-xs font-semibold uppercase tracking-wider"
                style="color: var(--text-muted);"
            >
                Tampilan
            </h2>

            <div class="ui-section">
                <div class="ui-section-row">
                    <div>
                        <p class="text-sm font-medium" style="color: var(--text-primary);">
                            Tema Aplikasi
                        </p>
                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                            Preferensi tema tersimpan di browser dan sinkron dengan tombol tema di header.
                        </p>
                    </div>

                    <div class="theme-segment shrink-0" role="group" aria-label="Pilih tema aplikasi">
                        <button
                            type="button"
                            class="theme-segment-btn"
                            data-theme-option="light"
                            aria-pressed="false"
                        >
                            <x-ui.icon name="sun" :size="14" />
                            <span>Light</span>
                        </button>
                        <button
                            type="button"
                            class="theme-segment-btn"
                            data-theme-option="dark"
                            aria-pressed="false"
                        >
                            <x-ui.icon name="moon" :size="14" />
                            <span>Dark</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- Akun Saya & Ubah Password --}}
        @if ($currentUser)
            <section aria-labelledby="account-heading" class="space-y-3">
                <h2
                    id="account-heading"
                    class="text-xs font-semibold uppercase tracking-wider"
                    style="color: var(--text-muted);"
                >
                    Akun Saya
                </h2>

                <div class="ui-section">
                    <div class="ui-section-row">
                        <div>
                            <p class="text-sm font-medium" style="color: var(--text-primary);">
                                {{ $currentUser->name }}
                            </p>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                <span class="font-mono">{{ '@' . $currentUser->username }}</span>
                                @if ($currentUser->department)
                                    &middot; {{ $currentUser->department->name }}
                                @endif
                                @if ($currentUser->location)
                                    &middot; {{ $currentUser->location->name }}
                                @endif
                            </p>
                        </div>

                        <x-ui.badge tone="neutral" :dot="false">
                            {{ $currentUser->role?->name ?? 'Tanpa Role' }}
                        </x-ui.badge>
                    </div>

                    <form method="POST" action="{{ route('settings.password') }}" class="border-t p-5" style="border-color: var(--border-subtle);">
                        @csrf
                        @method('PUT')

                        <p class="mb-3 text-sm font-medium" style="color: var(--text-primary);">
                            Ubah Password
                        </p>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label for="current_password" class="ui-field-label">Password Saat Ini</label>
                                <x-ui.input
                                    id="current_password"
                                    name="current_password"
                                    type="password"
                                    class="ui-input-field"
                                    autocomplete="current-password"
                                    required
                                />
                                @error('current_password')
                                    <p class="ui-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password" class="ui-field-label">Password Baru</label>
                                <x-ui.input
                                    id="password"
                                    name="password"
                                    type="password"
                                    class="ui-input-field"
                                    autocomplete="new-password"
                                    required
                                />
                                @error('password')
                                    <p class="ui-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="ui-field-label">Konfirmasi Password</label>
                                <x-ui.input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    class="ui-input-field"
                                    autocomplete="new-password"
                                    required
                                />
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end">
                            <x-ui.button type="submit" variant="secondary" size="sm">
                                <span>Perbarui Password</span>
                            </x-ui.button>
                        </div>
                    </form>
                </div>
            </section>
        @endif

        {{-- Ringkasan Perusahaan & Konfigurasi Aktif --}}
        <section aria-labelledby="config-heading">
            <div class="mb-2.5 flex items-center justify-between gap-2">
                <h2
                    id="config-heading"
                    class="text-xs font-semibold uppercase tracking-wider"
                    style="color: var(--text-muted);"
                >
                    Perusahaan &amp; Konfigurasi Aktif
                </h2>

                @if ($currentUser?->hasPermission('settings.manage'))
                    <a
                        href="{{ route('admin.settings.edit') }}"
                        class="text-xs font-medium hover:underline"
                        style="color: var(--text-primary);"
                    >
                        Ubah konfigurasi &rarr;
                    </a>
                @endif
            </div>

            <div class="ui-section">
                <div class="ui-section-row">
                    <div>
                        <p class="text-sm font-medium" style="color: var(--text-primary);">
                            Perusahaan Aktif
                        </p>
                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                            {{ $profile['timezone'] }} &middot; {{ $profile['currency'] }}
                            @if ($profile['ad_domain'])
                                &middot; {{ $profile['ad_domain'] }}
                            @endif
                        </p>
                    </div>

                    <span class="text-sm font-medium" style="color: var(--text-primary);">
                        {{ $profile['company_name'] ?: 'Belum diisi' }}
                    </span>
                </div>

                <div class="ui-section-row">
                    <div>
                        <p class="text-sm font-medium" style="color: var(--text-primary);">
                            Aplikasi IT Asset Management (ITAM)
                        </p>
                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                            Berjalan sebagai aplikasi terpisah dan tidak dibangun ulang di dalam Toolkit.
                        </p>
                    </div>

                    <x-ui.badge tone="available">
                        {{ $itam['app_status_label'] }}
                    </x-ui.badge>
                </div>

                <div class="ui-section-row">
                    <div>
                        <p class="text-sm font-medium" style="color: var(--text-primary);">
                            Koneksi Toolkit ke ITAM
                        </p>
                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                            Diatur melalui halaman Konfigurasi Perusahaan ketika siap dihubungkan.
                        </p>
                    </div>

                    <x-ui.badge :tone="$itam['is_connected'] ? 'available' : 'unconfigured'">
                        {{ $itam['connection_status_label'] }}
                    </x-ui.badge>
                </div>
            </div>
        </section>

        {{-- Akses Cepat ke System Configuration & Administration --}}
        @if ($currentUser?->hasPermission('admin.access'))
            <div
                class="flex flex-col gap-3 rounded-lg border px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between"
                style="background-color: var(--bg-surface); border-color: var(--border-default);"
            >
                <div>
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        System Configuration &amp; Administration
                    </p>
                    <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                        Kelola konfigurasi perusahaan, departemen, lokasi, pengguna, role, dan audit log.
                    </p>
                </div>

                <div class="flex flex-wrap shrink-0 items-center gap-2">
                    @if ($currentUser->hasPermission('settings.manage'))
                        <x-ui.button variant="primary" size="sm" :href="route('admin.settings.edit')">
                            <span>Konfigurasi Perusahaan</span>
                        </x-ui.button>
                    @endif
                    @if ($itam['is_connected'] && $currentUser->hasPermission('itam.view'))
                        <x-ui.button
                            variant="secondary"
                            size="sm"
                            :href="route('itam.sso', ['next' => '/admin/settings'])"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <span>Pengaturan ITAM</span>
                            <x-ui.icon name="external-link" :size="13" />
                        </x-ui.button>
                    @endif
                    <x-ui.button variant="secondary" size="sm" :href="route('admin.index')">
                        <span>Admin</span>
                    </x-ui.button>
                </div>
            </div>
        @endif
    </div>
@endsection
