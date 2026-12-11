@props([
    'xlsxUrl' => null,
    'docxUrl' => null,
    'csvUrl' => null,
    'print' => true,
    'label' => 'Export',
])

<details class="no-print relative inline-block text-left">
    <summary class="ui-btn ui-btn-secondary ui-btn-sm cursor-pointer list-none select-none">
        <x-ui.icon name="download" :size="14" />
        <span>{{ $label }}</span>
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </summary>

    <div
        class="absolute right-0 z-30 mt-1.5 w-48 overflow-hidden rounded-lg border py-1 shadow-lg"
        style="border-color: var(--border-default); background-color: var(--bg-surface);"
    >
        @if ($xlsxUrl)
            <a
                href="{{ $xlsxUrl }}"
                class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--bg-surface-hover)]"
                style="color: var(--text-primary);"
            >
                <x-ui.icon name="download" :size="14" style="color: var(--status-success);" />
                <span>Excel (.xlsx)</span>
            </a>
        @endif

        @if ($docxUrl)
            <a
                href="{{ $docxUrl }}"
                class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--bg-surface-hover)]"
                style="color: var(--text-primary);"
            >
                <x-ui.icon name="file-text" :size="14" style="color: var(--text-secondary);" />
                <span>Word (.docx)</span>
            </a>
        @endif

        @if ($csvUrl)
            <a
                href="{{ $csvUrl }}"
                class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--bg-surface-hover)]"
                style="color: var(--text-secondary);"
            >
                <x-ui.icon name="download" :size="14" />
                <span>CSV (.csv)</span>
            </a>
        @endif

        @if ($print)
            <button
                type="button"
                onclick="window.print(); this.closest('details').removeAttribute('open');"
                class="flex w-full items-center gap-2 border-t px-3 py-2 text-left text-xs transition-colors hover:bg-[var(--bg-surface-hover)]"
                style="border-color: var(--border-subtle); color: var(--text-primary);"
            >
                <x-ui.icon name="printer" :size="14" />
                <span>Cetak / Simpan PDF</span>
            </button>
        @endif
    </div>
</details>
