@props([
    'exportRoute',
    'importRoute',
    'addRoute',
    'addLabel',
])

@php
    $xlsxRoute = str_replace('.export-csv', '.export-xlsx', $exportRoute);
    $docxRoute = str_replace('.export-csv', '.export-docx', $exportRoute);
@endphp

<div class="flex flex-wrap items-center gap-2 shrink-0">
    <x-ui.export-menu
        :xlsx-url="route($xlsxRoute)"
        :docx-url="route($docxRoute)"
        :csv-url="route($exportRoute)"
    />

    <form method="POST" action="{{ route($importRoute) }}" enctype="multipart/form-data" class="inline-flex items-center">
        @csrf
        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-medium transition hover:opacity-90"
               style="border-color: var(--border-strong); background-color: var(--bg-surface); color: var(--text-primary);"
               title="Unggah Excel (.xlsx), Word (.docx), atau CSV">
            <x-ui.icon name="upload" :size="14" />
            <span>Impor Excel / CSV</span>
            <input type="file" name="csv_file" accept=".xlsx,.docx,.csv,.txt" class="hidden" onchange="if (this.files.length) this.form.submit();">
        </label>
    </form>

    <x-ui.button variant="primary" size="sm" :href="route($addRoute)">
        <x-ui.icon name="plus" :size="14" />
        <span>{{ $addLabel }}</span>
    </x-ui.button>
</div>
