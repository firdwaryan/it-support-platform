@php
    $isEdit = isset($department) && $department !== null;
@endphp

<div class="ui-section">
    <div class="space-y-5 p-5 sm:p-6">
        <div>
            <label for="name" class="ui-field-label">
                Nama Departemen <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.input
                id="name"
                name="name"
                type="text"
                class="ui-input-field"
                :value="old('name', $department->name ?? '')"
                placeholder="Contoh: Information Technology (IT)"
                required
                maxlength="191"
            />
            <p class="ui-field-hint">Tips: sertakan singkatan dalam tanda kurung seperti <span class="font-mono">(IT)</span> bila ingin dipakai sebagai kode otomatis di Generator Hostname.</p>
            @error('name')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="ui-field-label">
                Keterangan <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
            </label>
            <x-ui.textarea
                id="description"
                name="description"
                rows="2"
                placeholder="Ringkasan peran atau cakupan departemen..."
                maxlength="255"
            >{{ old('description', $department->description ?? '') }}</x-ui.textarea>
            @error('description')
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
                @checked((bool) old('is_active', $department->is_active ?? true))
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
        <x-ui.button variant="secondary" size="md" :href="route('admin.departments.index')">
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
