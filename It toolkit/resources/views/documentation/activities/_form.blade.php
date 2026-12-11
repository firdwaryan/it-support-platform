@php
    $isEdit = isset($activity) && $activity !== null && $activity->exists;
@endphp

<div class="ui-section">
    <div class="space-y-5 p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="activity_date" class="ui-field-label">
                    Tanggal <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="activity_date"
                    name="activity_date"
                    type="date"
                    class="ui-input-field"
                    :value="old('activity_date', $activity?->activity_date?->format('Y-m-d') ?? now()->format('Y-m-d'))"
                    required
                />
                @error('activity_date')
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
                        <option value="{{ $key }}" @selected(old('category', $activity->category ?? '') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-ui.select>
                @error('category')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="status" class="ui-field-label">
                    Status <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.select id="status" name="status" required>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $activity->status ?? 'completed') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>
        </div>

        <div>
            <label for="title" class="ui-field-label">
                Judul Aktivitas <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.input
                id="title"
                name="title"
                type="text"
                class="ui-input-field"
                :value="old('title', $activity->title ?? '')"
                placeholder="Contoh: Perbaikan printer jaringan Finance atau Setup laptop baru"
                required
                maxlength="180"
            />
            @error('title')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label for="department_id" class="ui-field-label">Departemen</label>
                <x-ui.select id="department_id" name="department_id">
                    <option value="">Pilih...</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((int) old('department_id', $activity->department_id ?? 0) === $department->id)>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <div>
                <label for="location_id" class="ui-field-label">Lokasi</label>
                <x-ui.select id="location_id" name="location_id">
                    <option value="">Pilih...</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((int) old('location_id', $activity->location_id ?? 0) === $location->id)>
                            {{ $location->name }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <div>
                <label for="requester_name" class="ui-field-label">Pelapor / User</label>
                <x-ui.input
                    id="requester_name"
                    name="requester_name"
                    type="text"
                    class="ui-input-field"
                    :value="old('requester_name', $activity->requester_name ?? '')"
                    placeholder="Nama karyawan"
                    maxlength="120"
                />
            </div>

            <div>
                <label for="duration_minutes" class="ui-field-label">Durasi (menit)</label>
                <x-ui.input
                    id="duration_minutes"
                    name="duration_minutes"
                    type="number"
                    min="1"
                    max="1440"
                    class="ui-input-field"
                    :value="old('duration_minutes', $activity->duration_minutes ?? '')"
                    placeholder="Contoh: 30"
                />
                @error('duration_minutes')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="description" class="ui-field-label">
                Uraian Pekerjaan <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.textarea
                id="description"
                name="description"
                rows="4"
                placeholder="Jelaskan kendala atau pekerjaan yang ditangani..."
                required
            >{{ old('description', $activity->description ?? '') }}</x-ui.textarea>
            @error('description')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="resolution" class="ui-field-label">
                Hasil / Penyelesaian <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
            </label>
            <x-ui.textarea
                id="resolution"
                name="resolution"
                rows="3"
                placeholder="Tindakan penyelesaian atau rencana tindak lanjut..."
            >{{ old('resolution', $activity->resolution ?? '') }}</x-ui.textarea>
        </div>
    </div>

    <div
        class="flex items-center justify-end gap-2 border-t px-5 py-3.5 sm:px-6"
        style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
    >
        <x-ui.button
            variant="secondary"
            size="md"
            :href="$isEdit ? route('documentation.activities.show', $activity) : route('documentation.activities.index')"
        >
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
