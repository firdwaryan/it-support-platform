@extends('layouts.app', ['title' => $handover->handover_code . ' — Berita Acara Serah Terima'])

@section('content')
    @php
        $user = auth()->user();
        $canProcess = $user?->hasPermission('procurement.process') ?? false;
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        {{-- Header & Aksi --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="no-print mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('procurement.handovers.index') }}" class="hover:underline" style="color: var(--text-secondary);">Serah Terima</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span class="font-mono">{{ $handover->handover_code }}</span>
                </div>

                <p class="font-mono text-xs font-medium" style="color: var(--text-muted);">
                    {{ $handover->handover_code }}
                </p>
                <h1 class="mt-1 text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Berita Acara Serah Terima Barang (BAST)
                </h1>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    {{ $companyProfile['company_name'] ?: $companyProfile['app_name'] }}
                    @if (! empty($companyProfile['it_department_name']))
                        &middot; {{ $companyProfile['it_department_name'] }}
                    @endif
                    @if (! empty($companyProfile['company_address']))
                        &middot; {{ $companyProfile['company_address'] }}
                    @endif
                </p>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                <x-ui.button variant="secondary" size="sm" :href="route('procurement.handovers.index')">
                    <x-ui.icon name="arrow-left" :size="14" />
                    <span>Daftar BAST</span>
                </x-ui.button>

                <x-ui.button variant="primary" size="sm" onclick="window.print()">
                    <x-ui.icon name="printer" :size="14" />
                    <span>Cetak BAST</span>
                </x-ui.button>

                @if ($canProcess)
                    <x-ui.button variant="secondary" size="sm" :href="route('procurement.handovers.edit', $handover)">
                        <x-ui.icon name="pencil" :size="14" />
                        <span>Ubah</span>
                    </x-ui.button>
                @endif

                <x-ui.button variant="secondary" size="sm" :href="route('procurement.handovers.index')">
                    <x-ui.icon name="arrow-left" :size="14" />
                    <span>Daftar</span>
                </x-ui.button>
            </div>
        </div>

        @if (session('status'))
            <x-ui.alert tone="success" class="no-print">{{ session('status') }}</x-ui.alert>
        @endif

        {{-- Isi BAST --}}
        <article class="ui-section">
            <div class="grid grid-cols-1 divide-y sm:grid-cols-2 sm:divide-x sm:divide-y-0" style="border-color: var(--border-subtle);">
                <div class="space-y-2 p-5 text-xs">
                    <h2 class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">Informasi Dokumen</h2>
                    <dl class="space-y-1.5">
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Nomor BAST</dt>
                            <dd class="font-mono font-medium" style="color: var(--text-primary);">{{ $handover->handover_code }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Tanggal Serah Terima</dt>
                            <dd class="font-medium tabular-nums" style="color: var(--text-primary);">{{ \App\Models\AppSetting::formatDate($handover->handover_date) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Referensi PR</dt>
                            <dd class="font-mono font-medium">
                                @if ($handover->purchaseRequest)
                                    <a href="{{ route('procurement.requests.show', $handover->purchaseRequest) }}" class="hover:underline" style="color: var(--text-primary);">
                                        {{ $handover->purchaseRequest->pr_number }}
                                    </a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                        @if ($handover->purchaseRequest?->po_number)
                            <div class="flex justify-between gap-4">
                                <dt style="color: var(--text-muted);">Nomor PO</dt>
                                <dd class="font-mono" style="color: var(--text-primary);">{{ $handover->purchaseRequest->po_number }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="space-y-2 p-5 text-xs" style="border-color: var(--border-subtle);">
                    <h2 class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">Pihak Terkait</h2>
                    <dl class="space-y-1.5">
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Diserahkan Oleh</dt>
                            <dd class="text-right font-medium" style="color: var(--text-primary);">{{ $handover->handedOverByDisplayName() }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Diterima Oleh</dt>
                            <dd class="text-right font-medium" style="color: var(--text-primary);">
                                {{ $handover->recipient_name }}
                                @if ($handover->recipient_title)
                                    <span style="color: var(--text-muted);">({{ $handover->recipient_title }})</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Departemen</dt>
                            <dd class="text-right" style="color: var(--text-primary);">{{ $handover->department?->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Lokasi</dt>
                            <dd class="text-right" style="color: var(--text-primary);">{{ $handover->location?->name ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="border-t p-5" style="border-color: var(--border-subtle);">
                <h2 class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Rincian Barang yang Diserahkan
                </h2>
                <p class="mt-2 whitespace-pre-line text-sm leading-relaxed" style="color: var(--text-primary);">
                    {{ $handover->items_summary }}
                </p>

                @if ($handover->condition_notes)
                    <div class="mt-4 border-t pt-4" style="border-color: var(--border-subtle);">
                        <h3 class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                            Kondisi &amp; Kelengkapan
                        </h3>
                        <p class="mt-1 whitespace-pre-line text-xs leading-relaxed" style="color: var(--text-secondary);">
                            {{ $handover->condition_notes }}
                        </p>
                    </div>
                @endif
            </div>

            {{-- Blok Tanda Tangan (Siap Cetak) --}}
            <div class="grid grid-cols-2 gap-8 border-t p-6 text-center text-xs" style="border-color: var(--border-subtle);">
                <div>
                    <p style="color: var(--text-muted);">Yang Menyerahkan,</p>
                    <div class="h-16"></div>
                    <p class="font-semibold" style="color: var(--text-primary);">{{ $handover->handedOverByDisplayName() }}</p>
                    <p style="color: var(--text-muted);">{{ $companyProfile['it_department_name'] ?: 'IT Support' }}</p>
                </div>

                <div>
                    <p style="color: var(--text-muted);">Yang Menerima,</p>
                    <div class="h-16"></div>
                    <p class="font-semibold" style="color: var(--text-primary);">{{ $handover->recipient_name }}</p>
                    <p style="color: var(--text-muted);">
                        {{ $handover->recipient_title ?: ($handover->department?->name ?? 'Penerima') }}
                    </p>
                </div>
            </div>
        </article>

        {{-- Aksi Lanjutan & Hapus --}}
        <footer class="no-print flex flex-wrap items-center justify-between gap-2 border-t pt-4" style="border-color: var(--border-subtle);">
            <div class="flex flex-wrap items-center gap-2">
                @if ($itamStatus['is_connected'])
                    <x-ui.button variant="secondary" size="sm" :href="$itamStatus['url']" target="_blank" rel="noopener noreferrer">
                        <span>Catat Aset di ITAM</span>
                        <x-ui.icon name="external-link" :size="13" />
                    </x-ui.button>
                @endif
            </div>

            @if ($canProcess)
                <form
                    method="POST"
                    action="{{ route('procurement.handovers.destroy', $handover) }}"
                    data-confirm-delete="Hapus catatan serah terima '{{ $handover->handover_code }}'?"
                >
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="danger" size="sm">
                        <x-ui.icon name="trash" :size="14" />
                        <span>Hapus</span>
                    </x-ui.button>
                </form>
            @endif
        </footer>
    </div>
@endsection
