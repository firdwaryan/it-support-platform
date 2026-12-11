@props([
    'action',
    'label' => 'Impor',
    'title' => 'Unggah Excel (.xlsx), Word (.docx), atau CSV',
])

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="no-print inline-flex items-center">
    @csrf
    <label
        class="ui-btn ui-btn-secondary ui-btn-sm cursor-pointer select-none"
        title="{{ $title }}"
    >
        <x-ui.icon name="upload" :size="14" />
        <span>{{ $label }}</span>
        <input
            type="file"
            name="import_file"
            accept=".xlsx,.docx,.csv,.txt"
            class="hidden"
            onchange="if (this.files.length) this.form.submit();"
        />
    </label>
</form>
