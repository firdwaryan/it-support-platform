@php
    $existingItems = old('items');
    if (! is_array($existingItems) || count($existingItems) === 0) {
        $existingItems = $purchaseRequest->exists && $purchaseRequest->items->isNotEmpty()
            ? $purchaseRequest->items->map(fn ($item): array => [
                'item_name' => $item->item_name,
                'platform_name' => $item->platform_name,
                'specification' => $item->specification,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
                'estimated_unit_price' => (float) $item->estimated_unit_price,
                'shipping_cost' => (float) ($item->shipping_cost ?? 0),
            ])->all()
            : [
                [
                    'item_name' => '',
                    'platform_name' => '',
                    'specification' => '',
                    'quantity' => 1,
                    'unit' => 'unit',
                    'estimated_unit_price' => 0,
                    'shipping_cost' => 0,
                ],
            ];
    }
    $paymentMethods = \App\Models\PurchaseRequest::PAYMENT_METHODS;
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

<div
    data-pr-form
    data-pr-currency="{{ $currency }}"
    data-pr-currency-symbol="{{ $currencySymbol }}"
    class="space-y-6"
>
    {{-- 1. Informasi Pengadaan (Grid 6 Kolom Simetris) --}}
    <section class="ui-section p-5 sm:p-6">
        <h2 class="mb-4 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
            1. Informasi Pengadaan
        </h2>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-6">
            <div class="sm:col-span-6">
                <label for="pr-title" class="ui-field-label">Judul Pengadaan <span style="color: var(--status-danger);">*</span></label>
                <input
                    id="pr-title"
                    type="text"
                    name="title"
                    class="ui-input-field !py-2.5 text-sm font-medium"
                    value="{{ old('title', $purchaseRequest->title) }}"
                    placeholder="Contoh: Pengadaan 2 Unit Laptop Operasional Staf Finance"
                    required
                />
            </div>

            <div class="sm:col-span-2">
                <label for="pr-category" class="ui-field-label">Kategori</label>
                <select id="pr-category" name="category" class="ui-select" required>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $purchaseRequest->category) === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="pr-priority" class="ui-field-label">Tingkat Urgensi</label>
                <select id="pr-priority" name="priority" class="ui-select" required>
                    @foreach ($priorities as $key => $label)
                        <option value="{{ $key }}" @selected(old('priority', $purchaseRequest->priority ?: 'normal') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="pr-needed-by" class="ui-field-label">Target Dibutuhkan</label>
                <input
                    id="pr-needed-by"
                    type="date"
                    name="needed_by"
                    class="ui-input-field"
                    value="{{ old('needed_by', $purchaseRequest->needed_by?->format('Y-m-d')) }}"
                />
            </div>

            <div class="sm:col-span-3">
                <label for="pr-dept" class="ui-field-label">Departemen Pemohon</label>
                <select id="pr-dept" name="department_id" class="ui-select">
                    <option value="">— Pilih Departemen —</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((string) old('department_id', $purchaseRequest->department_id) === (string) $dept->id)>
                            {{ $dept->name }} ({{ $dept->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3">
                <label for="pr-location" class="ui-field-label">Lokasi Penempatan</label>
                <select id="pr-location" name="location_id" class="ui-select">
                    <option value="">— Pilih Lokasi —</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) old('location_id', $purchaseRequest->location_id) === (string) $loc->id)>
                            {{ $loc->name }} ({{ $loc->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-6">
                <label for="pr-justification" class="ui-field-label">Alasan Kebutuhan &amp; Justifikasi <span style="color: var(--status-danger);">*</span></label>
                <textarea
                    id="pr-justification"
                    name="justification"
                    rows="3"
                    class="ui-textarea"
                    placeholder="Jelaskan latar belakang kebutuhan, dampak operasional, atau perangkat yang digantikan..."
                    required
                >{{ old('justification', $purchaseRequest->justification) }}</textarea>
            </div>
        </div>
    </section>

    {{-- 2. Rincian Item Barang / Jasa & Ongkir per Platform --}}
    <section class="ui-section p-5 sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    2. Rincian Item &amp; Biaya Pengiriman
                </h2>
                <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                    Jika membeli dari beberapa toko/platform berbeda, isi ongkir di masing-masing baris item agar otomatis terjumlahkan.
                </p>
            </div>

            <x-ui.button type="button" variant="secondary" size="sm" data-pr-add-item>
                <x-ui.icon name="plus" :size="14" />
                <span>Tambah Item</span>
            </x-ui.button>
        </div>

        <div data-pr-items class="divide-y" style="border-color: var(--border-subtle);">
            @foreach ($existingItems as $idx => $item)
                <div data-pr-item-row class="py-4 first:pt-0">
                    <div class="mb-2.5 flex items-center justify-between">
                        <span data-pr-row-number class="font-mono text-xs font-medium" style="color: var(--text-muted);">#{{ $idx + 1 }}</span>
                        <div class="flex items-center gap-3">
                            <span class="text-xs" style="color: var(--text-secondary);">
                                Subtotal Baris: <strong data-pr-row-subtotal class="tabular-nums" style="color: var(--text-primary);">{{ $currencySymbol }} 0</strong>
                            </span>
                            <button
                                type="button"
                                data-pr-remove-item
                                class="ui-btn ui-btn-ghost ui-btn-icon"
                                title="Hapus baris item"
                                aria-label="Hapus baris item"
                            >
                                <x-ui.icon name="trash" :size="14" />
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-5">
                            <label class="ui-field-label">Nama Item <span style="color: var(--status-danger);">*</span></label>
                            <input
                                type="text"
                                data-field="item_name"
                                name="items[{{ $idx }}][item_name]"
                                class="ui-input-field"
                                value="{{ $item['item_name'] ?? '' }}"
                                placeholder="Contoh: Laptop Bisnis 14 inch"
                                required
                            />
                        </div>

                        <div class="sm:col-span-3">
                            <label class="ui-field-label">Platform / Toko</label>
                            <input
                                type="text"
                                data-field="platform_name"
                                name="items[{{ $idx }}][platform_name]"
                                class="ui-input-field"
                                value="{{ $item['platform_name'] ?? '' }}"
                                placeholder="Tokopedia / Shopee / Vendor"
                            />
                        </div>

                        <div class="sm:col-span-4">
                            <label class="ui-field-label">Spesifikasi / Link</label>
                            <input
                                type="text"
                                data-field="specification"
                                name="items[{{ $idx }}][specification]"
                                class="ui-input-field"
                                value="{{ $item['specification'] ?? '' }}"
                                placeholder="Core i5, 16GB RAM, atau URL"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="ui-field-label">Jumlah <span style="color: var(--status-danger);">*</span></label>
                            <input
                                type="number"
                                min="1"
                                step="1"
                                data-field="quantity"
                                name="items[{{ $idx }}][quantity]"
                                class="ui-input-field tabular-nums"
                                value="{{ $item['quantity'] ?? 1 }}"
                                required
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="ui-field-label">Satuan <span style="color: var(--status-danger);">*</span></label>
                            <input
                                type="text"
                                data-field="unit"
                                name="items[{{ $idx }}][unit]"
                                class="ui-input-field"
                                value="{{ $item['unit'] ?? 'unit' }}"
                                placeholder="unit / pcs"
                                required
                            />
                        </div>

                        <div class="sm:col-span-4">
                            <label class="ui-field-label">Harga Satuan ({{ $currencySymbol }}) <span style="color: var(--status-danger);">*</span></label>
                            <input
                                type="number"
                                min="0"
                                step="any"
                                data-field="estimated_unit_price"
                                name="items[{{ $idx }}][estimated_unit_price]"
                                class="ui-input-field tabular-nums"
                                value="{{ $item['estimated_unit_price'] ?? 0 }}"
                                required
                            />
                        </div>

                        <div class="sm:col-span-4">
                            <label class="ui-field-label">Ongkir Baris ({{ $currencySymbol }})</label>
                            <input
                                type="number"
                                min="0"
                                step="any"
                                data-field="shipping_cost"
                                name="items[{{ $idx }}][shipping_cost]"
                                class="ui-input-field tabular-nums"
                                value="{{ $item['shipping_cost'] ?? 0 }}"
                                placeholder="0 jika gratis ongkir"
                            />
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Template baris baru untuk JS --}}
        <template data-pr-item-template>
            <div data-pr-item-row class="py-4">
                <div class="mb-2.5 flex items-center justify-between">
                    <span data-pr-row-number class="font-mono text-xs font-medium" style="color: var(--text-muted);">#</span>
                    <div class="flex items-center gap-3">
                        <span class="text-xs" style="color: var(--text-secondary);">
                            Subtotal Baris: <strong data-pr-row-subtotal class="tabular-nums" style="color: var(--text-primary);">{{ $currencySymbol }} 0</strong>
                        </span>
                        <button
                            type="button"
                            data-pr-remove-item
                            class="ui-btn ui-btn-ghost ui-btn-icon"
                            title="Hapus baris item"
                            aria-label="Hapus baris item"
                        >
                            <x-ui.icon name="trash" :size="14" />
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-12">
                    <div class="sm:col-span-5">
                        <label class="ui-field-label">Nama Item *</label>
                        <input type="text" data-field="item_name" class="ui-input-field" placeholder="Nama barang / jasa" required />
                    </div>
                    <div class="sm:col-span-3">
                        <label class="ui-field-label">Platform / Toko</label>
                        <input type="text" data-field="platform_name" class="ui-input-field" placeholder="Tokopedia / Shopee / Vendor" />
                    </div>
                    <div class="sm:col-span-4">
                        <label class="ui-field-label">Spesifikasi / Link</label>
                        <input type="text" data-field="specification" class="ui-input-field" placeholder="Spesifikasi singkat (opsional)" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ui-field-label">Jumlah *</label>
                        <input type="number" min="1" step="1" data-field="quantity" class="ui-input-field tabular-nums" value="1" required />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ui-field-label">Satuan *</label>
                        <input type="text" data-field="unit" class="ui-input-field" value="unit" required />
                    </div>
                    <div class="sm:col-span-4">
                        <label class="ui-field-label">Harga Satuan ({{ $currencySymbol }}) *</label>
                        <input type="number" min="0" step="any" data-field="estimated_unit_price" class="ui-input-field tabular-nums" value="0" required />
                    </div>
                    <div class="sm:col-span-4">
                        <label class="ui-field-label">Ongkir Baris ({{ $currencySymbol }})</label>
                        <input type="number" min="0" step="any" data-field="shipping_cost" class="ui-input-field tabular-nums" value="0" />
                    </div>
                </div>
            </div>
        </template>
    </section>

    {{-- 3. Pembayaran & Ringkasan Keuangan (Finance) --}}
    <section class="ui-section p-5 sm:p-6">
        <h2 class="mb-4 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
            3. Pembayaran &amp; Ringkasan Keuangan
        </h2>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:col-span-7">
                <div>
                    <label for="pr-payment-method" class="ui-field-label">Metode Pembayaran</label>
                    <select id="pr-payment-method" name="payment_method" class="ui-select">
                        @foreach ($paymentMethods as $key => $label)
                            <option value="{{ $key }}" @selected(old('payment_method', $purchaseRequest->payment_method ?: 'transfer') === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pr-other-fees" class="ui-field-label">Biaya Admin / PPN ({{ $currencySymbol }})</label>
                    <input
                        id="pr-other-fees"
                        type="number"
                        min="0"
                        step="any"
                        name="other_fees"
                        data-pr-other-fees
                        class="ui-input-field tabular-nums"
                        value="{{ old('other_fees', (float) ($purchaseRequest->other_fees ?? 0)) }}"
                    />
                </div>

                <div>
                    <label for="pr-discount" class="ui-field-label">Diskon / Voucher ({{ $currencySymbol }})</label>
                    <input
                        id="pr-discount"
                        type="number"
                        min="0"
                        step="any"
                        name="discount_amount"
                        data-pr-discount
                        class="ui-input-field tabular-nums"
                        value="{{ old('discount_amount', (float) ($purchaseRequest->discount_amount ?? 0)) }}"
                    />
                </div>
            </div>

            <div class="space-y-2 rounded-lg border p-4 lg:col-span-5" style="border-color: var(--border-subtle); background-color: var(--bg-subtle);">
                <div class="flex items-center justify-between text-xs">
                    <span style="color: var(--text-secondary);">Subtotal Barang / Jasa</span>
                    <span data-pr-items-total class="font-mono tabular-nums" style="color: var(--text-primary);">{{ $currencySymbol }} 0</span>
                </div>
                <div class="flex items-center justify-between text-xs">
                    <span style="color: var(--text-secondary);">Total Ongkir</span>
                    <span data-pr-shipping-total class="font-mono tabular-nums" style="color: var(--text-primary);">{{ $currencySymbol }} 0</span>
                </div>
                <div class="flex items-center justify-between border-t pt-2.5" style="border-color: var(--border-subtle);">
                    <span class="text-sm font-semibold" style="color: var(--text-primary);">Grand Total Estimasi</span>
                    <span data-pr-grand-total class="font-mono text-base font-semibold tabular-nums" style="color: var(--text-primary);">
                        {{ $currencySymbol }} 0
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- Aksi Simpan / Ajukan --}}
    <div class="flex flex-wrap items-center justify-end gap-2">
        <x-ui.button variant="ghost" size="md" :href="$purchaseRequest->exists ? route('procurement.requests.show', $purchaseRequest) : route('procurement.index')">
            Batal
        </x-ui.button>

        <x-ui.button type="submit" name="submit_action" value="draft" variant="secondary" size="md">
            Simpan sebagai Draft
        </x-ui.button>

        <x-ui.button type="submit" name="submit_action" value="submit" variant="primary" size="md">
            <x-ui.icon name="send" :size="14" />
            <span>Simpan &amp; Ajukan ke Supervisor</span>
        </x-ui.button>
    </div>
</div>
