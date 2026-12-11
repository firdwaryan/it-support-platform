@extends('layouts.app', ['title' => ($asset->asset_tag ?: $asset->displayName()) . ' — ITAM'])

@section('content')
    @php
        $user = auth()->user();
        $canManageScripts = $user?->hasPermission('scripts.manage') ?? false;
        $canManageDocs = $user?->hasPermission('docs.manage') ?? false;
        $customFields = array_filter([
            'Hostname' => $asset->_snipeit_hostname_3,
            'IP Address' => $asset->_snipeit_ip_address_2,
            'MAC Address' => $asset->_snipeit_mac_address_1,
            'Gateway' => $asset->_snipeit_gateway_4,
            'Subnet Mask' => $asset->_snipeit_subnet_mask_5,
            'VLAN' => $asset->_snipeit_vlan_6,
        ], static fn (?string $v): bool => $v !== null && trim($v) !== '');
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('itam.index') }}" class="hover:underline" style="color: var(--text-secondary);">IT Asset Management</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span class="font-mono">{{ $asset->asset_tag ?: "#{$asset->id}" }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($asset->asset_tag)
                        <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">{{ $asset->asset_tag }}</span>
                    @endif
                    @if ($asset->statusLabel)
                        <x-ui.badge :tone="$asset->statusLabel->tone()">{{ $asset->statusLabel->name }}</x-ui.badge>
                        @if (! $asset->statusLabel->deployable && $user?->hasPermission('procurement.create'))
                            <a
                                href="{{ route('procurement.requests.create') }}"
                                class="text-xs underline hover:opacity-80"
                                style="color: var(--text-secondary);"
                                title="Perangkat tidak siap pakai — ajukan pengadaan pengganti"
                            >
                                Ajukan PR Penggantian &rarr;
                            </a>
                        @endif
                    @endif
                </div>

                <h1 class="mt-2 text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    {{ $asset->displayName() }}
                </h1>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    {{ $asset->model?->name ?? 'Model belum diisi' }}
                    @if ($asset->model?->category)
                        &middot; {{ $asset->model->category->name }}
                    @endif
                </p>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                <x-ui.button variant="secondary" size="sm" onclick="window.print()" title="Cetak kartu aset">
                    <x-ui.icon name="printer" :size="14" />
                    <span>Cetak</span>
                </x-ui.button>

                @if ($canManageScripts)
                    <x-ui.button variant="secondary" size="sm" :href="route('operations.reports.create', ['from_asset' => $asset->id])">
                        <x-ui.icon name="terminal" :size="14" />
                        <span>Catat Diagnosa</span>
                    </x-ui.button>
                @endif

                @if ($canManageDocs)
                    <x-ui.button variant="secondary" size="sm" :href="route('documentation.activities.create', ['from_asset' => $asset->id])">
                        <x-ui.icon name="file-text" :size="14" />
                        <span>Catat Aktivitas</span>
                    </x-ui.button>
                @endif

                @if ($itamStatus['is_connected'])
                    <x-ui.button variant="primary" size="sm" :href="rtrim($itamStatus['url'], '/') . '/hardware/' . $asset->id" target="_blank" rel="noopener noreferrer">
                        <span>Kelola di ITAM</span>
                        <x-ui.icon name="external-link" :size="14" />
                    </x-ui.button>
                @endif
            </div>
        </div>

        <section class="ui-section">
            <div class="grid grid-cols-1 divide-y sm:grid-cols-2 sm:divide-x sm:divide-y-0" style="border-color: var(--border-subtle);">
                <div class="space-y-2 p-5 text-xs">
                    <h2 class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">Identitas Perangkat</h2>
                    <dl class="space-y-1.5">
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Asset Tag</dt>
                            <dd class="font-mono font-medium" style="color: var(--text-primary);">{{ $asset->asset_tag ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Serial Number</dt>
                            <dd class="font-mono font-medium" style="color: var(--text-primary);">{{ $asset->serial ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Pemakai (Assigned To)</dt>
                            <dd class="font-medium" style="color: var(--text-primary);">{{ $asset->assignee?->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Departemen / Lokasi</dt>
                            <dd class="text-right" style="color: var(--text-primary);">
                                {{ $asset->department?->name ?? '—' }} &middot; {{ $asset->location?->name ?? '—' }}
                            </dd>
                        </div>
                        @if ($asset->order_number)
                            <div class="flex justify-between gap-4">
                                <dt style="color: var(--text-muted);">Nomor Order / PO</dt>
                                <dd class="font-mono" style="color: var(--text-primary);">{{ $asset->order_number }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="space-y-2 p-5 text-xs" style="border-color: var(--border-subtle);">
                    <h2 class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">Konfigurasi Jaringan &amp; Custom ITAM</h2>
                    @if ($customFields !== [])
                        <dl class="space-y-1.5">
                            @foreach ($customFields as $label => $value)
                                <div class="flex justify-between gap-4">
                                    <dt style="color: var(--text-muted);">{{ $label }}</dt>
                                    <dd class="font-mono font-medium" style="color: var(--text-primary);">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @else
                        <p style="color: var(--text-secondary);">Belum ada data MAC, IP, Hostname, atau VLAN yang diisi pada kartu aset ITAM ini.</p>
                    @endif
                </div>
            </div>
        </section>

        {{-- Riwayat Diagnostik Terkait --}}
        <section aria-labelledby="asset-diag-heading">
            <h2 id="asset-diag-heading" class="mb-2.5 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                Riwayat Diagnostic Report ({{ $diagnostics->count() }})
            </h2>
            @if ($diagnostics->isEmpty())
                <div class="ui-section px-5 py-6 text-center text-xs" style="color: var(--text-muted);">
                    Belum ada laporan diagnostik yang terhubung ke aset ini.
                </div>
            @else
                <div class="script-list">
                    @foreach ($diagnostics as $diag)
                        <div class="script-row">
                            <a href="{{ route('operations.reports.show', $diag) }}" class="script-row-link">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs" style="color: var(--text-muted);">{{ $diag->report_code }}</span>
                                        <x-ui.badge :tone="$diag->verdictTone()">{{ $diag->verdictLabel() }}</x-ui.badge>
                                    </div>
                                    <p class="mt-0.5 text-sm font-medium" style="color: var(--text-primary);">{{ $diag->symptom }}</p>
                                </div>
                            </a>
                            <span class="text-xs tabular-nums" style="color: var(--text-muted);">{{ \App\Models\AppSetting::formatDate($diag->checked_at) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
