@extends('layouts.app', ['title' => $purchaseRequest->pr_number . ' — ' . $purchaseRequest->title])

@section('content')
    @php
        $user = auth()->user();
        $canEdit = $purchaseRequest->canBeEditedBy($user);
        $canSubmit = $purchaseRequest->canBeSubmittedBy($user);
        $canDelete = $purchaseRequest->canBeDeletedBy($user);
        $canCancel = $purchaseRequest->canBeCancelledBy($user);
        $canReview = $purchaseRequest->canBeReviewedBy($user);
        $canProcess = $purchaseRequest->canBeProcessedBy($user);
        $hasPurchasingData = filled($purchaseRequest->vendor_name) || filled($purchaseRequest->po_number) || $purchaseRequest->actual_total !== null;
    @endphp

    <div class="space-y-6">
        {{-- Header & Aksi Utama --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="no-print mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('procurement.index') }}" class="hover:underline" style="color: var(--text-secondary);">Procurement Management</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span class="font-mono">{{ $purchaseRequest->pr_number }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">
                        {{ $purchaseRequest->pr_number }}
                    </span>
                    <x-ui.badge :tone="$purchaseRequest->statusTone()">{{ $purchaseRequest->statusLabel() }}</x-ui.badge>
                    @if ($purchaseRequest->priority !== 'normal')
                        <x-ui.badge tone="neutral" :dot="false">Prioritas {{ $purchaseRequest->priorityLabel() }}</x-ui.badge>
                    @endif
                </div>

                <h1 class="mt-2 text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    {{ $purchaseRequest->title }}
                </h1>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    {{ $companyProfile['company_name'] ?: $companyProfile['app_name'] }}
                    @if (! empty($companyProfile['company_address']))
                        &middot; {{ $companyProfile['company_address'] }}
                    @endif
                    &middot; Diajukan oleh {{ $purchaseRequest->requesterDisplayName() }}
                    &middot; {{ \App\Models\AppSetting::formatDate($purchaseRequest->created_at, true) }}
                </p>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                @if ($canSubmit)
                    <form method="POST" action="{{ route('procurement.requests.submit', $purchaseRequest) }}" class="inline-flex">
                        @csrf
                        <x-ui.button type="submit" variant="primary" size="md">
                            <x-ui.icon name="send" :size="14" />
                            <span>Ajukan ke Supervisor</span>
                        </x-ui.button>
                    </form>
                @endif

                @if ($canEdit)
                    <x-ui.button variant="secondary" size="md" :href="route('procurement.requests.edit', $purchaseRequest)">
                        <x-ui.icon name="pencil" :size="14" />
                        <span>Ubah</span>
                    </x-ui.button>
                @endif

                <x-ui.button variant="secondary" size="md" onclick="window.print()">
                    <x-ui.icon name="printer" :size="14" />
                    <span>Cetak PR</span>
                </x-ui.button>

                @if ($canCancel)
                    <form
                        method="POST"
                        action="{{ route('procurement.requests.cancel', $purchaseRequest) }}"
                        data-confirm-delete="Batalkan Purchase Request {{ $purchaseRequest->pr_number }}?"
                        class="inline-flex"
                    >
                        @csrf
                        <x-ui.button type="submit" variant="ghost" size="md">Batalkan PR</x-ui.button>
                    </form>
                @endif

                @if ($canDelete)
                    <form
                        method="POST"
                        action="{{ route('procurement.requests.destroy', $purchaseRequest) }}"
                        data-confirm-delete="Hapus draft {{ $purchaseRequest->pr_number }} secara permanen?"
                        class="inline-flex"
                    >
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger" size="icon" title="Hapus draft" aria-label="Hapus draft">
                            <x-ui.icon name="trash" :size="15" />
                        </x-ui.button>
                    </form>
                @endif
            </div>
        </div>

        <x-procurement.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert tone="warning">{{ session('error') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert tone="warning">
                <ul class="list-disc pl-4 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- Tindak lanjut serah terima & pekerjaan instalasi bila barang sudah diterima/selesai --}}
        @if (in_array($purchaseRequest->status, [\App\Models\PurchaseRequest::STATUS_RECEIVED, \App\Models\PurchaseRequest::STATUS_COMPLETED], true))
            <div class="no-print ui-section flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-xs" style="color: var(--text-secondary);">
                    <strong style="color: var(--text-primary);">Tindak Lanjut Barang Diterima:</strong>
                    Catat bukti serah terima (BAST) pada tab Serah Terima; jika ada pekerjaan instalasi/setup IT, Anda juga bisa mencatatnya ke Activity Report.
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($user?->hasPermission('procurement.process'))
                        <x-ui.button variant="primary" size="sm" :href="route('procurement.handovers.create', ['purchase_request' => $purchaseRequest->id])">
                            <x-ui.icon name="plus" :size="13" />
                            <span>Catat Serah Terima</span>
                        </x-ui.button>
                    @endif
                    @if ($user?->hasPermission('docs.manage'))
                        <x-ui.button variant="secondary" size="sm" :href="route('documentation.activities.create', ['from_procurement' => $purchaseRequest->id])">
                            <x-ui.icon name="file-text" :size="13" />
                            <span>Catat Instalasi (Activity)</span>
                        </x-ui.button>
                    @endif
                    @if ($itamStatus['is_connected'])
                        <x-ui.button variant="secondary" size="sm" :href="$itamStatus['url']" target="_blank" rel="noopener noreferrer">
                            <span>Buka ITAM</span>
                            <x-ui.icon name="external-link" :size="13" />
                        </x-ui.button>
                    @endif
                </div>
            </div>
        @endif

        {{-- Panel Keputusan Supervisor IT (kontekstual: hanya muncul jika status submitted & berhak approve) --}}
        @if ($canReview)
            <section id="approval-panel" class="no-print ui-section p-5 sm:p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Keputusan Supervisor IT
                </h2>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    Tinjau rincian item dan justifikasi di bawah. Catatan wajib diisi bila meminta revisi atau menolak pengajuan.
                </p>

                <form method="POST" action="{{ route('procurement.requests.decide', $purchaseRequest) }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label for="approval-notes" class="ui-field-label">Catatan Persetujuan / Revisi / Penolakan</label>
                        <textarea
                            id="approval-notes"
                            name="approval_notes"
                            rows="2"
                            class="ui-textarea"
                            placeholder="Opsional untuk persetujuan; wajib diisi jika meminta revisi atau menolak..."
                        >{{ old('approval_notes') }}</textarea>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.button type="submit" name="decision" value="approve" variant="primary" size="md">
                            <x-ui.icon name="check" :size="15" />
                            <span>Setujui PR</span>
                        </x-ui.button>

                        <x-ui.button type="submit" name="decision" value="revision" variant="secondary" size="md">
                            <span>Minta Revisi</span>
                        </x-ui.button>

                        <x-ui.button
                            type="submit"
                            name="decision"
                            value="reject"
                            variant="danger"
                            size="md"
                            onclick="return confirm('Tolak Purchase Request ini? PR yang ditolak tidak dapat diajukan ulang.');"
                        >
                            <x-ui.icon name="x" :size="14" />
                            <span>Tolak PR</span>
                        </x-ui.button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Panel Proses Procurement / Purchasing (kontekstual: muncul jika sudah approved/ordered/received & berhak process) --}}
        @if ($canProcess)
            <section id="purchasing-panel" class="no-print ui-section p-5 sm:p-6">
                <h2 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Proses Procurement / Purchasing
                </h2>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    Perbarui data vendor, nomor PO, realisasi biaya, dan status penerimaan barang.
                </p>

                <form method="POST" action="{{ route('procurement.requests.purchasing', $purchaseRequest) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="purch-status" class="ui-field-label">Tahap Pembelian <span style="color: var(--status-danger);">*</span></label>
                            <select id="purch-status" name="status" class="ui-select" required>
                                <option value="ordered" @selected(old('status', $purchaseRequest->status) === 'ordered' || $purchaseRequest->status === 'approved')>
                                    Proses Pembelian (PO)
                                </option>
                                <option value="received" @selected(old('status', $purchaseRequest->status) === 'received')>
                                    Barang Diterima
                                </option>
                                <option value="completed" @selected(old('status', $purchaseRequest->status) === 'completed')>
                                    Selesai
                                </option>
                            </select>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <label for="purch-supplier" class="ui-field-label">Pilih Vendor Terdaftar</label>
                                @if (auth()->user()?->hasPermission('master_data.manage'))
                                    <a href="{{ route('admin.suppliers.create') }}" class="mb-1 text-[11px] hover:underline" style="color: var(--text-secondary);">
                                        + Pemasok Baru
                                    </a>
                                @endif
                            </div>
                            <select id="purch-supplier" name="supplier_id" class="ui-select">
                                <option value="">— Ketik Manual / Pilih Supplier —</option>
                                @foreach ($suppliers as $sup)
                                    <option value="{{ $sup->id }}" @selected((string) old('supplier_id', $purchaseRequest->supplier_id) === (string) $sup->id)>
                                        {{ $sup->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="purch-vendor" class="ui-field-label">Atau Nama Vendor Manual</label>
                            <input
                                id="purch-vendor"
                                type="text"
                                name="vendor_name"
                                class="ui-input-field"
                                value="{{ old('vendor_name', $purchaseRequest->vendor_name) }}"
                                placeholder="Isi bila vendor belum ada di daftar"
                            />
                        </div>

                        <div>
                            <label for="purch-contact" class="ui-field-label">Kontak Vendor</label>
                            <input
                                id="purch-contact"
                                type="text"
                                name="vendor_contact"
                                class="ui-input-field"
                                value="{{ old('vendor_contact', $purchaseRequest->vendor_contact) }}"
                                placeholder="Telepon / email sales"
                            />
                        </div>

                        <div>
                            <label for="purch-po" class="ui-field-label">Nomor PO / Invoice</label>
                            <input
                                id="purch-po"
                                type="text"
                                name="po_number"
                                class="ui-input-field font-mono"
                                value="{{ old('po_number', $purchaseRequest->po_number) }}"
                                placeholder="PO-2026-XXXX"
                            />
                        </div>

                        <div>
                            <label for="purch-actual" class="ui-field-label">Realisasi Total Biaya ({{ $purchaseRequest->currency }})</label>
                            <input
                                id="purch-actual"
                                type="number"
                                min="0"
                                step="any"
                                name="actual_total"
                                class="ui-input-field tabular-nums"
                                value="{{ old('actual_total', $purchaseRequest->actual_total !== null ? (float) $purchaseRequest->actual_total : (float) $purchaseRequest->estimated_total) }}"
                            />
                        </div>

                        <div>
                            <label for="purch-ordered" class="ui-field-label">Tanggal PO / Pemesanan</label>
                            <input
                                id="purch-ordered"
                                type="date"
                                name="ordered_at"
                                class="ui-input-field"
                                value="{{ old('ordered_at', $purchaseRequest->ordered_at?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                            />
                        </div>

                        <div>
                            <label for="purch-eta" class="ui-field-label">Estimasi Tiba</label>
                            <input
                                id="purch-eta"
                                type="date"
                                name="expected_delivery_date"
                                class="ui-input-field"
                                value="{{ old('expected_delivery_date', $purchaseRequest->expected_delivery_date?->format('Y-m-d')) }}"
                            />
                        </div>

                        <div>
                            <label for="purch-received" class="ui-field-label">Tanggal Barang Diterima</label>
                            <input
                                id="purch-received"
                                type="date"
                                name="received_at"
                                class="ui-input-field"
                                value="{{ old('received_at', $purchaseRequest->received_at?->format('Y-m-d')) }}"
                            />
                        </div>

                        <div class="sm:col-span-3">
                            <label for="purch-notes" class="ui-field-label">Catatan Purchasing / Penerimaan</label>
                            <textarea
                                id="purch-notes"
                                name="purchasing_notes"
                                rows="2"
                                class="ui-textarea"
                                placeholder="Info pengiriman, garansi, nomor seri, atau keterangan serah terima..."
                            >{{ old('purchasing_notes', $purchaseRequest->purchasing_notes) }}</textarea>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <x-ui.button type="submit" variant="primary" size="md">
                            <x-ui.icon name="check" :size="15" />
                            <span>Simpan Pembaruan Purchasing</span>
                        </x-ui.button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Informasi PR --}}
        <section class="ui-section">
            <div class="grid grid-cols-1 divide-y sm:grid-cols-2 sm:divide-x sm:divide-y-0" style="border-color: var(--border-subtle);">
                <div class="space-y-3 p-5 text-sm">
                    <h2 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">Detail Pengajuan</h2>
                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Kategori</dt>
                            <dd class="text-right font-medium" style="color: var(--text-primary);">{{ $purchaseRequest->categoryLabel() }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Departemen</dt>
                            <dd class="text-right font-medium" style="color: var(--text-primary);">{{ $purchaseRequest->department?->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Lokasi</dt>
                            <dd class="text-right font-medium" style="color: var(--text-primary);">{{ $purchaseRequest->location?->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt style="color: var(--text-muted);">Target Dibutuhkan</dt>
                            <dd class="text-right font-medium" style="color: var(--text-primary);">{{ \App\Models\AppSetting::formatDate($purchaseRequest->needed_by) }}</dd>
                        </div>
                    </dl>
                    <div class="border-t pt-3" style="border-color: var(--border-subtle);">
                        <p class="text-[11px] font-medium uppercase tracking-wider" style="color: var(--text-muted);">Justifikasi</p>
                        <p class="mt-1 whitespace-pre-line text-xs leading-relaxed" style="color: var(--text-primary);">
                            {{ $purchaseRequest->justification }}
                        </p>
                    </div>
                </div>

                <div class="space-y-4 p-5 text-xs" style="border-color: var(--border-subtle);">
                    <div>
                        <h2 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">Persetujuan Supervisor IT</h2>
                        @if ($purchaseRequest->approved_at)
                            <dl class="mt-2 space-y-1.5">
                                <div class="flex justify-between gap-4">
                                    <dt style="color: var(--text-muted);">Peninjau</dt>
                                    <dd class="font-medium" style="color: var(--text-primary);">{{ $purchaseRequest->approverDisplayName() }}</dd>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <dt style="color: var(--text-muted);">Waktu Keputusan</dt>
                                    <dd class="tabular-nums" style="color: var(--text-primary);">{{ \App\Models\AppSetting::formatDate($purchaseRequest->approved_at, true) }}</dd>
                                </div>
                                @if ($purchaseRequest->approval_notes)
                                    <div class="pt-1">
                                        <dt style="color: var(--text-muted);">Catatan</dt>
                                        <dd class="mt-0.5 whitespace-pre-line" style="color: var(--text-primary);">{{ $purchaseRequest->approval_notes }}</dd>
                                    </div>
                                @endif
                            </dl>
                        @else
                            <p class="mt-2" style="color: var(--text-secondary);">Belum ada keputusan Supervisor IT.</p>
                        @endif
                    </div>

                    <div class="border-t pt-4" style="border-color: var(--border-subtle);">
                        <h2 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">Informasi Purchasing / PO</h2>
                        @if ($hasPurchasingData)
                            <dl class="mt-2 space-y-1.5">
                                <div class="flex justify-between gap-4">
                                    <dt style="color: var(--text-muted);">Vendor</dt>
                                    <dd class="text-right font-medium" style="color: var(--text-primary);">{{ $purchaseRequest->vendor_name ?? '—' }}</dd>
                                </div>
                                @if ($purchaseRequest->vendor_contact)
                                    <div class="flex justify-between gap-4">
                                        <dt style="color: var(--text-muted);">Kontak</dt>
                                        <dd class="text-right" style="color: var(--text-primary);">{{ $purchaseRequest->vendor_contact }}</dd>
                                    </div>
                                @endif
                                <div class="flex justify-between gap-4">
                                    <dt style="color: var(--text-muted);">Nomor PO</dt>
                                    <dd class="font-mono font-medium" style="color: var(--text-primary);">{{ $purchaseRequest->po_number ?? '—' }}</dd>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <dt style="color: var(--text-muted);">Tanggal PO / Estimasi Tiba</dt>
                                    <dd class="tabular-nums" style="color: var(--text-primary);">
                                        {{ \App\Models\AppSetting::formatDate($purchaseRequest->ordered_at) }}
                                        @if ($purchaseRequest->expected_delivery_date)
                                            &rarr; {{ \App\Models\AppSetting::formatDate($purchaseRequest->expected_delivery_date) }}
                                        @endif
                                    </dd>
                                </div>
                                @if ($purchaseRequest->received_at)
                                    <div class="flex justify-between gap-4">
                                        <dt style="color: var(--text-muted);">Tanggal Diterima</dt>
                                        <dd class="tabular-nums font-medium" style="color: var(--text-primary);">{{ \App\Models\AppSetting::formatDate($purchaseRequest->received_at) }}</dd>
                                    </div>
                                @endif
                                @if ($purchaseRequest->purchasing_notes)
                                    <div class="pt-1">
                                        <dt style="color: var(--text-muted);">Catatan Purchasing</dt>
                                        <dd class="mt-0.5 whitespace-pre-line" style="color: var(--text-primary);">{{ $purchaseRequest->purchasing_notes }}</dd>
                                    </div>
                                @endif
                            </dl>
                        @else
                            <p class="mt-2" style="color: var(--text-secondary);">Belum diproses oleh Purchasing.</p>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- Daftar Item --}}
        <section aria-labelledby="items-heading">
            <h2 id="items-heading" class="mb-2.5 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                Rincian Item ({{ $purchaseRequest->items->count() }})
            </h2>

            <div class="ui-section">
                @foreach ($purchaseRequest->items as $idx => $item)
                    <div class="ui-section-row">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium" style="color: var(--text-primary);">
                                <span class="mr-1.5 font-mono text-xs" style="color: var(--text-muted);">{{ $idx + 1 }}.</span>
                                {{ $item->item_name }}
                            </p>
                            @if ($item->specification)
                                <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">{{ $item->specification }}</p>
                            @endif
                        </div>

                        <div class="shrink-0 text-right text-xs tabular-nums">
                            <p class="font-medium" style="color: var(--text-primary);">{{ $purchaseRequest->formatMoney($item->subtotal) }}</p>
                            <p style="color: var(--text-muted);">
                                {{ $item->quantity }} {{ $item->unit }} &times; {{ $purchaseRequest->formatMoney($item->estimated_unit_price) }}
                            </p>
                        </div>
                    </div>
                @endforeach

                <div class="ui-section-row" style="background-color: var(--bg-subtle);">
                    <span class="text-xs font-medium" style="color: var(--text-secondary);">Total Estimasi</span>
                    <span class="text-sm font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $purchaseRequest->formatMoney($purchaseRequest->estimated_total) }}
                    </span>
                </div>

                @if ($purchaseRequest->actual_total !== null)
                    <div class="ui-section-row">
                        <span class="text-xs font-medium" style="color: var(--text-secondary);">Realisasi Biaya Purchasing</span>
                        <span class="text-sm font-semibold tabular-nums" style="color: var(--text-primary);">
                            {{ $purchaseRequest->formatMoney($purchaseRequest->actual_total) }}
                        </span>
                    </div>
                @endif
            </div>
        </section>

        {{-- Riwayat Serah Terima (BAST) --}}
        @if (in_array($purchaseRequest->status, \App\Models\ProcurementHandover::ELIGIBLE_PR_STATUSES, true) || $purchaseRequest->handovers->isNotEmpty())
            <section aria-labelledby="handovers-heading">
                <div class="mb-2.5 flex items-center justify-between gap-2">
                    <h2 id="handovers-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Riwayat Serah Terima / BAST ({{ $purchaseRequest->handovers->count() }})
                    </h2>
                    @if ($user?->hasPermission('procurement.process') && in_array($purchaseRequest->status, \App\Models\ProcurementHandover::ELIGIBLE_PR_STATUSES, true))
                        <a
                            href="{{ route('procurement.handovers.create', ['purchase_request' => $purchaseRequest->id]) }}"
                            class="no-print text-xs font-medium hover:underline"
                            style="color: var(--text-primary);"
                        >
                            + Catat Serah Terima
                        </a>
                    @endif
                </div>

                @if ($purchaseRequest->handovers->isEmpty())
                    <div class="ui-section px-5 py-6 text-center text-xs" style="color: var(--text-muted);">
                        Belum ada catatan serah terima barang untuk PR ini.
                    </div>
                @else
                    <div class="script-list">
                        @foreach ($purchaseRequest->handovers as $handover)
                            <div class="script-row">
                                <a href="{{ route('procurement.handovers.show', $handover) }}" class="script-row-link">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">{{ $handover->handover_code }}</span>
                                            <span class="text-xs font-medium" style="color: var(--text-primary);">
                                                {{ $handover->recipient_name }}
                                                @if ($handover->department)
                                                    ({{ $handover->department->name }})
                                                @endif
                                            </span>
                                        </div>
                                        <p class="mt-0.5 truncate text-xs" style="color: var(--text-secondary);">
                                            {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $handover->items_summary), 100) }}
                                        </p>
                                    </div>
                                </a>

                                <div class="flex shrink-0 items-center gap-2 pl-2">
                                    <span class="text-xs tabular-nums" style="color: var(--text-muted);">
                                        {{ \App\Models\AppSetting::formatDate($handover->handover_date) }}
                                    </span>
                                    <span class="script-row-chevron flex h-7 w-5 items-center justify-center" aria-hidden="true">
                                        <x-ui.icon name="chevron-right" :size="15" />
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Riwayat Aktivitas PR --}}
        <section aria-labelledby="timeline-heading">
            <h2 id="timeline-heading" class="mb-2.5 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                Log Aktivitas PR
            </h2>

            <div class="ui-section">
                @forelse ($purchaseRequest->activities as $act)
                    <div class="ui-section-row">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold" style="color: var(--text-primary);">{{ $act->actionLabel() }}</span>
                                <span class="text-xs" style="color: var(--text-muted);">&middot; {{ $act->actorDisplayName() }}</span>
                            </div>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">{{ $act->summary }}</p>
                            @if ($act->notes)
                                <p class="mt-1 text-xs italic" style="color: var(--text-muted);">&ldquo;{{ $act->notes }}&rdquo;</p>
                            @endif
                        </div>

                        <span class="shrink-0 text-[11px] tabular-nums" style="color: var(--text-muted);">
                            {{ \App\Models\AppSetting::formatDate($act->created_at, true) }}
                        </span>
                    </div>
                @empty
                    <div class="px-5 py-6 text-center text-xs" style="color: var(--text-muted);">
                        Belum ada catatan aktivitas.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
