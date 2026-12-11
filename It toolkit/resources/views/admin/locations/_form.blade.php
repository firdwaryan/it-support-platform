@php
    $isEdit = isset($location) && $location !== null;
@endphp

<div class="ui-section">
    <div class="space-y-5 p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="name" class="ui-field-label">
                    Nama Lokasi <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="name"
                    name="name"
                    type="text"
                    class="ui-input-field"
                    :value="old('name', $location->name ?? '')"
                    placeholder="Contoh: Kantor Pusat / Ruang Server / Lantai 2"
                    required
                    maxlength="191"
                />
                @error('name')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="city" class="ui-field-label">
                    Kota <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
                </label>
                <x-ui.input
                    id="city"
                    name="city"
                    type="text"
                    class="ui-input-field"
                    :value="old('city', $location->city ?? '')"
                    placeholder="Contoh: Jakarta"
                    maxlength="191"
                />
                @error('city')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="address" class="ui-field-label">
                Alamat <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
            </label>
            <x-ui.input
                id="address"
                name="address"
                type="text"
                class="ui-input-field"
                :value="old('address', $location->address ?? '')"
                placeholder="Alamat ringkas lokasi atau lantai/gedung"
                maxlength="255"
            />
            @error('address')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="notes" class="ui-field-label">
                Catatan <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
            </label>
            <x-ui.textarea
                id="notes"
                name="notes"
                rows="2"
                placeholder="Catatan tambahan seperti ruang server, PIC lokasi, dll."
                maxlength="255"
            >{{ old('notes', $location->notes ?? '') }}</x-ui.textarea>
            @error('notes')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center gap-2.5">
            <input type="hidden" name="is_active" value="0" />
            <input
                type="checkbox"
                id="is_active"
                name="is_active"
                value="1"
                class="ui-checkbox"
                @checked((bool) old('is_active', $location->is_active ?? true))
            />
            <label for="is_active" class="cursor-pointer text-sm" style="color: var(--text-primary);">
                Status aktif (tersedia sebagai pilihan di modul lain)
            </label>
        </div>
    </div>

    <div
        class="flex items-center justify-end gap-2 border-t px-5 py-3.5 sm:px-6"
        style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
    >
        <x-ui.button variant="secondary" size="md" :href="route('admin.locations.index')">
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
