@php
    $isEdit = isset($managedUser) && $managedUser !== null;
@endphp

<div class="ui-section">
    <div class="space-y-5 p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="ui-field-label">
                    Nama Lengkap <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="name"
                    name="name"
                    type="text"
                    class="ui-input-field"
                    :value="old('name', $managedUser->name ?? '')"
                    required
                    maxlength="120"
                />
                @error('name')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="username" class="ui-field-label">
                    Username <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="username"
                    name="username"
                    type="text"
                    class="ui-input-field font-mono"
                    :value="old('username', $managedUser->username ?? '')"
                    placeholder="contoh: budi.it"
                    required
                    maxlength="60"
                />
                @error('username')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="email" class="ui-field-label">
                    Email <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
                </label>
                <x-ui.input
                    id="email"
                    name="email"
                    type="email"
                    class="ui-input-field"
                    :value="old('email', $managedUser->email ?? '')"
                    placeholder="opsional@perusahaan.co.id"
                    maxlength="150"
                />
                @error('email')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="job_title" class="ui-field-label">
                    Jabatan <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
                </label>
                <x-ui.input
                    id="job_title"
                    name="job_title"
                    type="text"
                    class="ui-input-field"
                    :value="old('job_title', $managedUser->job_title ?? '')"
                    placeholder="Contoh: IT Support Engineer"
                    maxlength="100"
                />
                @error('job_title')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="role_id" class="ui-field-label">
                    Role <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.select id="role_id" name="role_id" required>
                    <option value="">Pilih role...</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((int) old('role_id', $managedUser->role_id ?? 0) === $role->id)>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </x-ui.select>
                @error('role_id')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="department_id" class="ui-field-label">Departemen</label>
                <x-ui.select id="department_id" name="department_id">
                    <option value="">Tanpa departemen</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((int) old('department_id', $managedUser->department_id ?? 0) === $department->id)>
                            {{ $department->name }} ({{ $department->code }})
                        </option>
                    @endforeach
                </x-ui.select>
                @error('department_id')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="location_id" class="ui-field-label">Lokasi</label>
                <x-ui.select id="location_id" name="location_id">
                    <option value="">Tanpa lokasi</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((int) old('location_id', $managedUser->location_id ?? 0) === $location->id)>
                            {{ $location->name }} ({{ $location->code }})
                        </option>
                    @endforeach
                </x-ui.select>
                @error('location_id')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="ui-field-label">
                    Password
                    @if (! $isEdit)
                        <span style="color: var(--status-danger);">*</span>
                    @else
                        <span class="font-normal" style="color: var(--text-muted);">(kosongkan jika tidak diubah)</span>
                    @endif
                </label>
                <x-ui.input
                    id="password"
                    name="password"
                    type="password"
                    class="ui-input-field"
                    autocomplete="new-password"
                    :required="! $isEdit"
                />
                @error('password')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="ui-field-label">
                    Konfirmasi Password
                </label>
                <x-ui.input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    class="ui-input-field"
                    autocomplete="new-password"
                    :required="! $isEdit"
                />
            </div>
        </div>

        <div class="flex items-center gap-2.5">
            <input type="hidden" name="is_active" value="0" />
            <input
                type="checkbox"
                id="is_active"
                name="is_active"
                value="1"
                class="ui-checkbox"
                @checked((bool) old('is_active', $managedUser->is_active ?? true))
            />
            <label for="is_active" class="cursor-pointer text-sm" style="color: var(--text-primary);">
                Akun aktif (dapat masuk ke aplikasi)
            </label>
        </div>
        @error('is_active')
            <p class="ui-field-error">{{ $message }}</p>
        @enderror
    </div>

    <div
        class="flex items-center justify-end gap-2 border-t px-5 py-3.5 sm:px-6"
        style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
    >
        <x-ui.button variant="secondary" size="md" :href="route('admin.users.index')">
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
