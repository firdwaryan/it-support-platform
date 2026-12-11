@php
    $isEdit = isset($handover) && $handover->exists;
@endphp

@if ($errors->any())
    <x-ui.alert tone="warning">
        <p class="font-medium">Periksa kembali isian formulir:</p>
        <ul class="mt-1 list-disc pl-4 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif

<div class="ui-section">
    <div class="space-y-5 p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="handover-pr" class="ui-field-label">
                    Purchase Request (PR) Terkait <span style="color: var(--status-danger);">*</span>
                </label>
                <select id="handover-pr" name="purchase_request_id" class="ui-select" required>
                    <option value="">— Pilih PR (Proses PO / Diterima / Selesai) —</option>
                    @foreach ($eligibleRequests as $pr)
                        <option value="{{ $pr->id }}" @selected((string) old('purchase_request_id', $handover->purchase_request_id) === (string) $pr->id)>
                            {{ $pr->pr_number }} — {{ \Illuminate\Support\Str::limit($pr->title, 70) }}
                        </option>
                    @endforeach
                </select>
                @if ($eligibleRequests->isEmpty())
                    <p class="ui-field-hint">Belum ada PR berstatus Proses PO, Barang Diterima, atau Selesai.</p>
                @endif
            </div>

            <div>
                <label for="handover-date" class="ui-field-label">
                    Tanggal Serah Terima <span style="color: var(--status-danger);">*</span>
                </label>
                <input
                    id="handover-date"
                    type="date"
                    name="handover_date"
                    class="ui-input-field"
                    value="{{ old('handover_date', $handover->handover_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                    required
                />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="recipient-name" class="ui-field-label">
                    Nama Penerima <span style="color: var(--status-danger);">*</span>
                </label>
                <input
                    id="recipient-name"
                    type="text"
                    name="recipient_name"
                    class="ui-input-field"
                    value="{{ old('recipient_name', $handover->recipient_name) }}"
                    placeholder="Contoh: Sinta Pratiwi"
                    required
                    maxlength="120"
                />
            </div>

            <div>
                <label for="recipient-title" class="ui-field-label">Jabatan Penerima</label>
                <input
                    id="recipient-title"
                    type="text"
                    name="recipient_title"
                    class="ui-input-field"
                    value="{{ old('recipient_title', $handover->recipient_title) }}"
                    placeholder="Contoh: Staff Finance (opsional untuk BAST)"
                    maxlength="120"
                />
            </div>

            <div>
                <label for="handover-dept" class="ui-field-label">Departemen Penerima</label>
                <select id="handover-dept" name="department_id" class="ui-select">
                    <option value="">— Pilih Departemen —</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((string) old('department_id', $handover->department_id) === (string) $dept->id)>
                            {{ $dept->name }} ({{ $dept->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="handover-loc" class="ui-field-label">Lokasi Penempatan</label>
                <select id="handover-loc" name="location_id" class="ui-select">
                    <option value="">— Pilih Lokasi —</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) old('location_id', $handover->location_id) === (string) $loc->id)>
                            {{ $loc->name }} ({{ $loc->code }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="items-summary" class="ui-field-label">
                Rincian Barang yang Diserahkan <span style="color: var(--status-danger);">*</span>
            </label>
            <textarea
                id="items-summary"
                name="items_summary"
                rows="4"
                class="ui-textarea"
                placeholder="Tuliskan item, jumlah, dan nomor seri (bila ada) yang diserahkan pada tahap ini..."
                required
            >{{ old('items_summary', $handover->items_summary) }}</textarea>
            <p class="ui-field-hint">Bila PR diserahkan bertahap, cukup tuliskan item dan jumlah yang diserahkan pada tanggal ini.</p>
        </div>

        <div>
            <label for="condition-notes" class="ui-field-label">Kondisi Barang &amp; Kelengkapan</label>
            <textarea
                id="condition-notes"
                name="condition_notes"
                rows="2"
                class="ui-textarea"
                placeholder="Contoh: Baru, tersegel, lengkap charger, tas, dan kartu garansi..."
            >{{ old('condition_notes', $handover->condition_notes) }}</textarea>
        </div>
    </div>

    <div
        class="flex items-center justify-end gap-2 border-t px-5 py-3.5 sm:px-6"
        style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
    >
        <x-ui.button variant="secondary" size="md" :href="$isEdit ? route('procurement.handovers.show', $handover) : route('procurement.handovers.index')">
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Serah Terima' }}</span>
        </x-ui.button>
    </div>
</div>
