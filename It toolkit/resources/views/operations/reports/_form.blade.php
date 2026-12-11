@php
    $isEdit = isset($report) && $report !== null;
    $defaultSymptom = old('symptom', $report->symptom ?? ($prefillSymptom ?? ''));
    $defaultScriptId = (int) old('script_id', $report->script_id ?? ($prefillScriptId ?? 0));
    $defaultCheckedAt = old('checked_at', $isEdit && $report->checked_at ? $report->checked_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i'));
@endphp

<div class="ui-section">
    <div class="space-y-5 p-5 sm:p-6">
        {{-- Muat file hasil diagnostik .txt otomatis (client-side) --}}
        <div
            class="flex flex-col gap-3 rounded-lg border px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
            style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
        >
            <div>
                <p class="text-xs font-medium" style="color: var(--text-primary);">
                    Punya file <code class="font-mono">.txt</code> hasil <code class="font-mono">ekspor-laporan-diagnostik.bat</code>?
                </p>
                <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                    Muat file laporan untuk mengisi otomatis Hostname, Serial Number, status kesimpulan, dan lampiran output CMD.
                </p>
            </div>

            <div class="shrink-0">
                <input
                    type="file"
                    id="diagnostic-report-importer"
                    accept=".txt,.log,text/plain"
                    class="hidden"
                    data-report-importer
                />
                <label for="diagnostic-report-importer" class="ui-btn ui-btn-secondary ui-btn-sm">
                    <x-ui.icon name="file-text" :size="14" />
                    <span>Muat File .txt</span>
                </label>
            </div>
        </div>

        {{-- Identitas Perangkat --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="hostname" class="ui-field-label">
                    Hostname / Perangkat <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="hostname"
                    name="hostname"
                    type="text"
                    class="ui-input-field font-mono"
                    :value="old('hostname', $report->hostname ?? '')"
                    placeholder="Contoh: LT-FIN-014"
                    required
                    maxlength="120"
                    data-report-hostname
                />
                @error('hostname')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="serial_number" class="ui-field-label">
                    Serial Number <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
                </label>
                <x-ui.input
                    id="serial_number"
                    name="serial_number"
                    type="text"
                    class="ui-input-field font-mono"
                    :value="old('serial_number', $report->serial_number ?? '')"
                    placeholder="Untuk rujukan aset ITAM"
                    maxlength="120"
                    data-report-serial
                />
                @error('serial_number')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="device_user" class="ui-field-label">
                    Pengguna Perangkat <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
                </label>
                <x-ui.input
                    id="device_user"
                    name="device_user"
                    type="text"
                    class="ui-input-field"
                    :value="old('device_user', $report->device_user ?? '')"
                    placeholder="Nama karyawan"
                    maxlength="120"
                    data-report-device-user
                />
                @error('device_user')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Relasi Master Data & Script --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="department_id" class="ui-field-label">Departemen</label>
                <x-ui.select id="department_id" name="department_id">
                    <option value="">Pilih departemen...</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((int) old('department_id', $report->department_id ?? 0) === $department->id)>
                            {{ $department->name }} ({{ $department->code }})
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <div>
                <label for="location_id" class="ui-field-label">Lokasi</label>
                <x-ui.select id="location_id" name="location_id">
                    <option value="">Pilih lokasi...</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((int) old('location_id', $report->location_id ?? 0) === $location->id)>
                            {{ $location->name }} ({{ $location->code }})
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <div>
                <label for="script_id" class="ui-field-label">Script .bat yang Dipakai</label>
                <x-ui.select id="script_id" name="script_id">
                    <option value="">Pemeriksaan manual / umum</option>
                    @foreach ($scripts as $script)
                        <option value="{{ $script->id }}" @selected($defaultScriptId === $script->id)>
                            {{ $script->title }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>
        </div>

        {{-- Gejala, Status Kesimpulan, Waktu --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="symptom" class="ui-field-label">
                    Keluhan / Gejala Awal <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="symptom"
                    name="symptom"
                    type="text"
                    class="ui-input-field"
                    :value="$defaultSymptom"
                    placeholder="Contoh: Wi-Fi tersambung tapi tidak bisa buka aplikasi internal"
                    required
                    maxlength="200"
                />
                @error('symptom')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="verdict" class="ui-field-label">
                    Hasil Evaluasi <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.select id="verdict" name="verdict" required data-report-verdict>
                    @foreach ($verdicts as $key => $label)
                        <option value="{{ $key }}" @selected(old('verdict', $report->verdict ?? 'inconclusive') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-ui.select>
                @error('verdict')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="summary" class="ui-field-label">
                Kesimpulan &amp; Langkah Selanjutnya <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.textarea
                id="summary"
                name="summary"
                rows="3"
                placeholder="Ringkas temuan diagnostik dan tindakan yang dilakukan / direkomendasikan..."
                required
                maxlength="500"
                data-report-summary
            >{{ old('summary', $report->summary ?? '') }}</x-ui.textarea>
            @error('summary')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="checked_at" class="ui-field-label">Waktu Pemeriksaan</label>
                <x-ui.input
                    id="checked_at"
                    name="checked_at"
                    type="datetime-local"
                    class="ui-input-field"
                    :value="$defaultCheckedAt"
                />
                @error('checked_at')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="raw_output" class="ui-field-label">
                Lampiran Output CMD / Log <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
            </label>
            <x-ui.textarea
                id="raw_output"
                name="raw_output"
                rows="8"
                :monospace="true"
                spellcheck="false"
                placeholder="Tempel hasil output CMD atau muat file .txt dari tombol di atas..."
                data-report-raw-output
            >{{ old('raw_output', $report->raw_output ?? '') }}</x-ui.textarea>
            @error('raw_output')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        @if (! $isEdit && (auth()->user()?->hasPermission('docs.manage') ?? false))
            <div class="rounded-lg border p-3.5" style="border-color: var(--border-subtle); background-color: var(--bg-subtle);">
                <label class="flex cursor-pointer items-start gap-2.5 text-xs">
                    <input
                        type="checkbox"
                        name="also_create_activity"
                        value="1"
                        class="mt-0.5 h-4 w-4 rounded"
                        @checked(old('also_create_activity'))
                    />
                    <span>
                        <span class="block font-medium" style="color: var(--text-primary);">Sekaligus catat ke Activity Report (Laporan Harian / Bulanan)</span>
                        <span class="mt-0.5 block" style="color: var(--text-muted);">Centang jika masalah ini sudah selesai ditangani dan perlu masuk ke rekap laporan bulanan.</span>
                    </span>
                </label>
            </div>
        @endif
    </div>

    <div
        class="flex items-center justify-end gap-2 border-t px-5 py-3.5 sm:px-6"
        style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
    >
        <x-ui.button
            variant="secondary"
            size="md"
            :href="$isEdit ? route('operations.reports.show', $report) : route('operations.reports.index')"
        >
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
