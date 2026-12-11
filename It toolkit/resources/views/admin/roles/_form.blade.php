@php
    $isEdit = isset($role) && $role !== null;
    $isAdminRole = $isEdit && $role->slug === \App\Models\Role::ADMIN_SLUG;
    $selectedPermissions = collect(old('permissions', $isEdit ? $role->permissions->pluck('id')->all() : []))
        ->map(static fn ($id): int => (int) $id)
        ->all();
@endphp

<div class="ui-section">
    <div class="space-y-6 p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="ui-field-label">
                    Nama Role <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="name"
                    name="name"
                    type="text"
                    class="ui-input-field"
                    :value="old('name', $role->name ?? '')"
                    placeholder="Contoh: Helpdesk L1"
                    required
                    maxlength="100"
                />
                @error('name')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="ui-field-label">
                    Deskripsi <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
                </label>
                <x-ui.input
                    id="description"
                    name="description"
                    type="text"
                    class="ui-input-field"
                    :value="old('description', $role->description ?? '')"
                    placeholder="Cakupan tanggung jawab role ini"
                    maxlength="255"
                />
                @error('description')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Daftar Hak Akses Per Modul --}}
        <div class="space-y-4">
            <div>
                <p class="text-sm font-medium" style="color: var(--text-primary);">Hak Akses (Permissions)</p>
                @if ($isAdminRole)
                    <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                        Role Administrator selalu memiliki seluruh hak akses sistem agar tidak terkunci.
                    </p>
                @else
                    <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                        Centang izin yang diperbolehkan untuk pengguna dengan role ini.
                    </p>
                @endif
            </div>

            @foreach ($permissionGroups as $moduleKey => $items)
                <div class="rounded-lg border p-4" style="border-color: var(--border-subtle); background-color: var(--bg-subtle);">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        {{ $moduleLabels[$moduleKey] ?? ucfirst($moduleKey) }}
                    </p>

                    <div class="space-y-2.5">
                        @foreach ($items as $permission)
                            <label class="flex cursor-pointer items-start gap-2.5">
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permission->id }}"
                                    class="ui-checkbox mt-0.5 shrink-0"
                                    @checked($isAdminRole || in_array($permission->id, $selectedPermissions, true))
                                    @disabled($isAdminRole)
                                />
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium" style="color: var(--text-primary);">
                                        {{ $permission->name }}
                                    </span>
                                    @if ($permission->description)
                                        <span class="block text-xs" style="color: var(--text-secondary);">
                                            {{ $permission->description }}
                                        </span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div
        class="flex items-center justify-end gap-2 border-t px-5 py-3.5 sm:px-6"
        style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
    >
        <x-ui.button variant="secondary" size="md" :href="route('admin.roles.index')">
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
