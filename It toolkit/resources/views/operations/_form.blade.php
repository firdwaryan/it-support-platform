@php
    $isEdit = isset($script) && $script !== null;
    $rawFilename = (string) old('filename', $script->filename ?? '');
    $filenameWithoutExt = preg_replace('/\.(bat|cmd)$/i', '', $rawFilename) ?? $rawFilename;
@endphp

<div class="ui-section">
    <div class="space-y-5 p-5 sm:p-6">
        {{-- Impor cepat dari file .bat lokal (client-side, tanpa eksekusi server) --}}
        <div
            class="flex flex-col gap-3 rounded-lg border px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
            style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
        >
            <div>
                <p class="text-xs font-medium" style="color: var(--text-primary);">
                    Sudah punya file <code class="font-mono">.bat</code> di komputer?
                </p>
                <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                    Muat langsung isi file <code class="font-mono">.bat</code> ke form ini tanpa copy-paste manual.
                </p>
            </div>

            <div class="shrink-0">
                <input
                    type="file"
                    id="bat-file-importer"
                    accept=".bat,.cmd,text/plain"
                    class="hidden"
                    data-bat-importer
                />
                <label
                    for="bat-file-importer"
                    class="ui-btn ui-btn-secondary ui-btn-sm"
                >
                    <x-ui.icon name="file-code" :size="14" />
                    <span>Muat File .bat</span>
                </label>
            </div>
        </div>

        {{-- Judul & Kategori --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="title" class="ui-field-label">
                    Judul Script <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.input
                    id="title"
                    name="title"
                    type="text"
                    class="ui-input-field"
                    :value="old('title', $script->title ?? '')"
                    placeholder="Contoh: Diagnostik Jaringan Dasar"
                    required
                    maxlength="150"
                    data-script-title-input
                />
                @error('title')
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
                        <option
                            value="{{ $key }}"
                            @selected(old('category', $script->category ?? '') === $key)
                        >
                            {{ $label }}
                        </option>
                    @endforeach
                </x-ui.select>
                @error('category')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Nama File dengan ekstensi .bat terkunci --}}
        <div>
            <label for="filename" class="ui-field-label">
                Nama File Unduhan <span style="color: var(--status-danger);">*</span>
            </label>
            <div class="ui-input-group">
                <input
                    id="filename"
                    name="filename"
                    type="text"
                    class="font-mono"
                    value="{{ $filenameWithoutExt }}"
                    placeholder="contoh-diagnostik"
                    required
                    maxlength="110"
                    data-script-filename-input
                    data-auto-suggest="{{ $isEdit ? 'false' : 'true' }}"
                />
                <span class="ui-input-suffix" aria-hidden="true">.bat</span>
            </div>
            <p class="ui-field-hint">
                Cukup ketik nama file (mis. <code class="font-mono">cek-jaringan</code>). Ekstensi <code class="font-mono">.bat</code> otomatis ditambahkan saat disimpan dan diunduh.
            </p>
            @error('filename')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Deskripsi Singkat --}}
        <div>
            <label for="description" class="ui-field-label">
                Deskripsi Singkat <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.textarea
                id="description"
                name="description"
                rows="2"
                placeholder="Jelaskan fungsi utama script dan kapan sebaiknya digunakan..."
                required
                maxlength="500"
            >{{ old('description', $script->description ?? '') }}</x-ui.textarea>
            @error('description')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Isi Script .bat --}}
        <div>
            <label for="content" class="ui-field-label">
                Isi Script (.bat) <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.textarea
                id="content"
                name="content"
                rows="12"
                :monospace="true"
                spellcheck="false"
                placeholder="@echo off&#10;echo Menjalankan pemeriksaan...&#10;pause"
                required
                data-script-content-input
            >{{ old('content', $script->content ?? '') }}</x-ui.textarea>
            <p class="ui-field-hint">
                Isi perintah batch Windows. Saat diunduh, file langsung siap dijalankan sebagai <code class="font-mono">.bat</code>.
            </p>
            @error('content')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        {{-- Opsi Tips Windows Run as Administrator --}}
        <div
            class="flex items-start gap-3 rounded-lg border p-3.5"
            style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
        >
            <input
                type="checkbox"
                id="requires_admin"
                name="requires_admin"
                value="1"
                class="ui-checkbox mt-0.5 shrink-0"
                @checked((bool) old('requires_admin', $script->requires_admin ?? false))
            />
            <label for="requires_admin" class="cursor-pointer">
                <span class="block text-sm font-medium" style="color: var(--text-primary);">
                    Tampilkan tips &ldquo;Run as administrator&rdquo; (Windows)
                </span>
                <span class="mt-0.5 block text-xs" style="color: var(--text-secondary);">
                    Opsional &mdash; hanya menampilkan pengingat tipis di halaman detail agar teknisi menjalankan file <code class="font-mono">.bat</code> dengan klik kanan &rarr; Run as administrator di Windows.
                </span>
            </label>
        </div>

        {{-- Catatan Penggunaan (Opsional) --}}
        <div>
            <label for="notes" class="ui-field-label">
                Catatan Penggunaan <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
            </label>
            <x-ui.textarea
                id="notes"
                name="notes"
                rows="3"
                placeholder="Tambahkan prasyarat, risiko, atau langkah lanjutan untuk teknisi..."
                maxlength="2000"
            >{{ old('notes', $script->notes ?? '') }}</x-ui.textarea>
            @error('notes')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Form Footer --}}
    <div
        class="flex flex-wrap items-center justify-end gap-2 border-t px-5 py-3.5 sm:px-6"
        style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
    >
        <x-ui.button
            variant="secondary"
            size="md"
            :href="$isEdit ? route('operations.scripts.show', $script) : route('operations.index')"
        >
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
