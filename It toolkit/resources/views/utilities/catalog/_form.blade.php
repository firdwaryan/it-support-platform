@php
    $isEdit = isset($tool) && $tool !== null;
@endphp

<div class="ui-section">
    <div class="space-y-5 p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="name" class="ui-field-label">
                    Nama Aplikasi <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="name"
                    name="name"
                    type="text"
                    class="ui-input-field"
                    :value="old('name', $tool->name ?? '')"
                    placeholder="Contoh: CrystalDiskInfo"
                    required
                    maxlength="120"
                />
                @error('name')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="category" class="ui-field-label">
                    Kategori <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.select id="category" name="category" required>
                    <option value="">Pilih kategori...</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $tool->category ?? '') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-ui.select>
                @error('category')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="url" class="ui-field-label">
                    URL Resmi <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="url"
                    name="url"
                    type="url"
                    class="ui-input-field font-mono"
                    :value="old('url', $tool->url ?? '')"
                    placeholder="https://..."
                    required
                    maxlength="255"
                />
                @error('url')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="platform" class="ui-field-label">Platform</label>
                <x-ui.select id="platform" name="platform" required>
                    @foreach ($platforms as $key => $label)
                        <option value="{{ $key }}" @selected(old('platform', $tool->platform ?? 'Windows') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>
        </div>

        <div>
            <label for="description" class="ui-field-label">
                Deskripsi Singkat <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.textarea
                id="description"
                name="description"
                rows="2"
                placeholder="Kegunaan utama aplikasi ini untuk IT Support..."
                required
                maxlength="350"
            >{{ old('description', $tool->description ?? '') }}</x-ui.textarea>
            @error('description')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="notes" class="ui-field-label">
                Catatan <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
            </label>
            <x-ui.input
                id="notes"
                name="notes"
                type="text"
                class="ui-input-field"
                :value="old('notes', $tool->notes ?? '')"
                placeholder="Contoh: Gunakan versi Portable / cek lisensi"
                maxlength="255"
            />
        </div>

        <div class="flex items-center gap-2.5">
            <input type="hidden" name="is_free" value="0" />
            <input
                type="checkbox"
                id="is_free"
                name="is_free"
                value="1"
                class="ui-checkbox"
                @checked((bool) old('is_free', $tool->is_free ?? true))
            />
            <label for="is_free" class="cursor-pointer text-sm" style="color: var(--text-primary);">
                Gratis / Open-Source
            </label>
        </div>
    </div>

    <div
        class="flex items-center justify-end gap-2 border-t px-5 py-3.5 sm:px-6"
        style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
    >
        <x-ui.button variant="secondary" size="md" :href="route('utilities.catalog.index')">
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
