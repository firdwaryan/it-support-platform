@extends('layouts.app', ['title' => 'System Configuration & Administration'])

@section('content')
    @php
        $user = auth()->user();
        $itamInfo = app(\App\Support\ToolkitRegistry::class)->itamStatus();
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div>
            <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a
                    href="{{ route('dashboard') }}"
                    class="hover:underline"
                    style="color: var(--text-secondary);"
                >
                    Dashboard
                </a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>System Configuration &amp; Administration</span>
            </div>

            <h1
                class="text-lg font-semibold tracking-tight sm:text-xl"
                style="color: var(--text-primary);"
            >
                System Configuration &amp; Administration
            </h1>
        </div>

        <x-admin.nav />

        {{-- Grid 2 Kolom Lapang (Mudah dipindai, tanpa teks terpotong) --}}
        <section aria-labelledby="admin-areas-heading" class="space-y-3">
            <h2
                id="admin-areas-heading"
                class="text-xs font-semibold uppercase tracking-wider"
                style="color: var(--text-muted);"
            >
                Menu Utama Administrasi
            </h2>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                @if ($user?->hasPermission('settings.manage'))
                    <a
                        href="{{ route('admin.settings.edit') }}"
                        class="ui-section flex items-center justify-between gap-4 px-4 py-3.5 transition hover:opacity-90"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="sliders" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">Konfigurasi Perusahaan &amp; Sistem</p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                    {{ $profile['company_name'] ?: 'Profil perusahaan' }} &middot; {{ $profile['timezone'] }} &middot; {{ $profile['currency'] }}
                                </p>
                            </div>
                        </div>
                        <x-ui.icon name="chevron-right" :size="15" style="color: var(--text-muted);" />
                    </a>

                    <a
                        href="{{ route('admin.portability.index') }}"
                        class="ui-section flex items-center justify-between gap-4 px-4 py-3.5 transition hover:opacity-90"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="archive" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">Portabilitas &amp; Pindah Perusahaan</p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-muted);">Ekspor/impor Script, KB/SOP &amp; katalog (JSON)</p>
                            </div>
                        </div>
                        <x-ui.icon name="chevron-right" :size="15" style="color: var(--text-muted);" />
                    </a>
                @endif

                @if ($user?->hasPermission('master_data.manage'))
                    <a
                        href="{{ route('admin.departments.index') }}"
                        class="ui-section flex items-center justify-between gap-4 px-4 py-3.5 transition hover:opacity-90"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="building" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">Master Departemen</p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                    {{ $counts['departments_active'] }} aktif dari {{ $counts['departments_total'] }} departemen terdaftar.
                                </p>
                            </div>
                        </div>
                        <x-ui.icon name="chevron-right" :size="15" style="color: var(--text-muted);" />
                    </a>

                    <a
                        href="{{ route('admin.locations.index') }}"
                        class="ui-section flex items-center justify-between gap-4 px-4 py-3.5 transition hover:opacity-90"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="map-pin" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">Master Lokasi &amp; Cabang</p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                    {{ $counts['locations_active'] }} aktif dari {{ $counts['locations_total'] }} lokasi terdaftar.
                                </p>
                            </div>
                        </div>
                        <x-ui.icon name="chevron-right" :size="15" style="color: var(--text-muted);" />
                    </a>

                    <a
                        href="{{ route('admin.suppliers.index') }}"
                        class="ui-section flex items-center justify-between gap-4 px-4 py-3.5 transition hover:opacity-90"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="briefcase" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">Master Pemasok &amp; Vendor</p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                    {{ $counts['suppliers_active'] }} aktif dari {{ $counts['suppliers_total'] }} pemasok terdaftar.
                                </p>
                            </div>
                        </div>
                        <x-ui.icon name="chevron-right" :size="15" style="color: var(--text-muted);" />
                    </a>
                @endif

                @if ($user?->hasPermission('users.manage'))
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="ui-section flex items-center justify-between gap-4 px-4 py-3.5 transition hover:opacity-90"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="users" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">Manajemen Pengguna</p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                    {{ $counts['users_active'] }} aktif dari {{ $counts['users_total'] }} pengguna terdaftar.
                                </p>
                            </div>
                        </div>
                        <x-ui.icon name="chevron-right" :size="15" style="color: var(--text-muted);" />
                    </a>
                @endif

                @if ($user?->hasPermission('roles.manage'))
                    <a
                        href="{{ route('admin.roles.index') }}"
                        class="ui-section flex items-center justify-between gap-4 px-4 py-3.5 transition hover:opacity-90"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="shield" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">Role &amp; Hak Akses</p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                    {{ $counts['roles_total'] }} role terkonfigurasi antar modul.
                                </p>
                            </div>
                        </div>
                        <x-ui.icon name="chevron-right" :size="15" style="color: var(--text-muted);" />
                    </a>
                @endif

                @if ($user?->hasPermission('audit_logs.view'))
                    <a
                        href="{{ route('admin.audit-logs.index') }}"
                        class="ui-section flex items-center justify-between gap-4 px-4 py-3.5 transition hover:opacity-90"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="history" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">Audit Log</p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                    {{ $counts['audit_logs_total'] }} catatan aktivitas tersimpan.
                                </p>
                            </div>
                        </div>
                        <x-ui.icon name="chevron-right" :size="15" style="color: var(--text-muted);" />
                    </a>
                @endif

                @if ($itamInfo['is_connected'] && $user?->hasPermission('itam.view'))
                    <a
                        href="{{ $itamInfo['launch_url'] ? route('itam.sso', ['next' => '/admin/settings']) : rtrim((string) $itamInfo['url'], '/').'/admin/settings' }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="ui-section flex items-center justify-between gap-4 px-4 py-3.5 transition hover:opacity-90"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border"
                                style="background-color: var(--bg-subtle); border-color: var(--border-subtle); color: var(--text-secondary);"
                                aria-hidden="true"
                            >
                                <x-ui.icon name="server" :size="16" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">Pengaturan &amp; Master Data ITAM</p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-muted);">Kategori, Model, Status, &amp; Penomoran Aset</p>
                            </div>
                        </div>
                        <x-ui.icon name="external-link" :size="14" style="color: var(--text-muted);" />
                    </a>
                @endif
            </div>
        </section>

        {{-- Aktivitas Terbaru --}}
        @if ($user?->hasPermission('audit_logs.view'))
            <section aria-labelledby="recent-audit-heading" class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2
                        id="recent-audit-heading"
                        class="text-xs font-semibold uppercase tracking-wider"
                        style="color: var(--text-muted);"
                    >
                        Perubahan Terbaru
                    </h2>

                    @if ($counts['audit_logs_total'] > 0)
                        <a
                            href="{{ route('admin.audit-logs.index') }}"
                            class="text-xs hover:underline"
                            style="color: var(--text-secondary);"
                        >
                            Lihat semua log
                        </a>
                    @endif
                </div>

                @if ($recentLogs->isEmpty())
                    <p class="text-xs" style="color: var(--text-muted);">
                        Belum ada aktivitas perubahan yang tercatat.
                    </p>
                @else
                    <div class="ui-section">
                        @foreach ($recentLogs as $log)
                            <div class="ui-section-row">
                                <div class="min-w-0">
                                    <p class="text-sm" style="color: var(--text-primary);">
                                        {{ $log->summary }}
                                    </p>
                                    <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                        {{ $log->actor_name }} &middot; {{ $log->entityTypeLabel() }} &middot; {{ $log->created_at?->format('d M Y, H:i') }}
                                    </p>
                                </div>

                                <x-ui.badge :tone="$log->actionTone()" :dot="false">
                                    {{ $log->actionLabel() }}
                                </x-ui.badge>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
