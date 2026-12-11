@php
    $isEdit = isset($document) && $document !== null && $document->exists;
    $currentType = old('type', $document->type ?? ($type ?? \App\Models\Document::TYPE_KB));
    $cancelRoute = $isEdit
        ? route('documentation.documents.show', $document)
        : ($currentType === \App\Models\Document::TYPE_SOP ? route('documentation.sop') : route('documentation.index'));
@endphp

<div class="ui-section">
    <div class="space-y-5 p-5 sm:p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="type" class="ui-field-label">
                    Jenis Dokumen <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.select id="type" name="type" required>
                    @foreach ($types as $key => $label)
                        <option value="{{ $key }}" @selected($currentType === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <div>
                <label for="category" class="ui-field-label">
                    Kategori <span style="color: var(--status-danger);">*</span>
                </label>
                <x-ui.select id="category" name="category" required>
                    <option value="">Pilih kategori...</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $document->category ?? '') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-ui.select>
                @error('category')
                    <p class="ui-field-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="version" class="ui-field-label">Versi</label>
                    <x-ui.input
                        id="version"
                        name="version"
                        type="text"
                        class="ui-input-field font-mono"
                        :value="old('version', $document->version ?? '1.0')"
                        required
                        maxlength="20"
                    />
                </div>

                <div>
                    <label for="status" class="ui-field-label">Status</label>
                    <x-ui.select id="status" name="status" required>
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $document->status ?? 'published') === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </div>
            </div>
        </div>

        <div>
            <label for="title" class="ui-field-label">
                Judul Dokumen <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.input
                id="title"
                name="title"
                type="text"
                class="ui-input-field"
                :value="old('title', $document->title ?? '')"
                placeholder="Contoh: SOP Onboarding Perangkat Karyawan Baru"
                required
                maxlength="180"
            />
            @error('title')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="summary" class="ui-field-label">
                Ringkasan Singkat <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.textarea
                id="summary"
                name="summary"
                rows="2"
                placeholder="Jelaskan tujuan dokumen dan kapan sebaiknya dirujuk..."
                required
                maxlength="400"
            >{{ old('summary', $document->summary ?? '') }}</x-ui.textarea>
            @error('summary')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="content" class="ui-field-label">
                Isi Dokumen / Langkah Kerja <span style="color: var(--status-danger);">*</span>
            </label>
            <x-ui.textarea
                id="content"
                name="content"
                rows="14"
                placeholder="Tuliskan langkah kerja, prasyarat, perintah, atau catatan penting secara terstruktur..."
                required
            >{{ old('content', $document->content ?? '') }}</x-ui.textarea>
            @error('content')
                <p class="ui-field-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div
        class="flex items-center justify-end gap-2 border-t px-5 py-3.5 sm:px-6"
        style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
    >
        <x-ui.button variant="secondary" size="md" :href="$cancelRoute">
            <span>Batal</span>
        </x-ui.button>

        <x-ui.button type="submit" variant="primary" size="md">
            <x-ui.icon name="check" :size="15" />
            <span>{{ $submitLabel }}</span>
        </x-ui.button>
    </div>
</div>
