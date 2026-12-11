<div class="ui-section space-y-5 p-5 sm:p-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="name" class="ui-field-label">
                Nama Pemasok / Vendor <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.input
                id="name"
                name="name"
                type="text"
                class="ui-input-field"
                :value="old('name', $supplier?->name ?? '')"
                placeholder="PT Solusi Teknologi Indonesia"
                required
                maxlength="191"
            />
            @error('name')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contact" class="ui-field-label">Nama Kontak / PIC</label>
            <x-ui.input
                id="contact"
                name="contact"
                type="text"
                class="ui-input-field"
                :value="old('contact', $supplier?->contact ?? '')"
                placeholder="Budi (Sales)"
                maxlength="100"
            />
            @error('contact')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone" class="ui-field-label">Telepon / WhatsApp</label>
            <x-ui.input
                id="phone"
                name="phone"
                type="text"
                class="ui-input-field"
                :value="old('phone', $supplier?->phone ?? '')"
                placeholder="0812-3456-7890"
                maxlength="35"
            />
            @error('phone')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="ui-field-label">Email</label>
            <x-ui.input
                id="email"
                name="email"
                type="email"
                class="ui-input-field"
                :value="old('email', $supplier?->email ?? '')"
                placeholder="sales@vendor.co.id"
                maxlength="150"
            />
            @error('email')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="city" class="ui-field-label">Kota</label>
            <x-ui.input
                id="city"
                name="city"
                type="text"
                class="ui-input-field"
                :value="old('city', $supplier?->city ?? '')"
                placeholder="Jakarta / Denpasar"
                maxlength="191"
            />
            @error('city')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="address" class="ui-field-label">Alamat</label>
            <x-ui.input
                id="address"
                name="address"
                type="text"
                class="ui-input-field"
                :value="old('address', $supplier?->address ?? '')"
                maxlength="250"
            />
            @error('address')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="notes" class="ui-field-label">Catatan (rekening, termin pembayaran, kategori barang)</label>
            <x-ui.textarea
                id="notes"
                name="notes"
                rows="3"
                maxlength="1000"
            >{{ old('notes', $supplier?->notes ?? '') }}</x-ui.textarea>
            @error('notes')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex items-center justify-end gap-2 border-t pt-4" style="border-color: var(--border-subtle);">
        <x-ui.button variant="ghost" size="md" :href="route('admin.suppliers.index')">
            <span>Batal</span>
        </x-ui.button>
        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
