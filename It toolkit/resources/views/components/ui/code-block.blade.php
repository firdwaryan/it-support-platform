@props([
    'filename',
    'content',
    'lineCount' => null,
    'codeId' => 'script-code-preview',
])

@php
    $lines = $lineCount ?? (substr_count(str_replace(["\r\n", "\r"], "\n", (string) $content), "\n") + 1);
@endphp

<div class="ui-code-block">
    <div class="ui-code-header">
        <div class="flex min-w-0 items-center gap-2">
            <x-ui.icon name="file-code" :size="15" style="color: var(--text-muted); flex-shrink: 0;" />
            <span class="truncate font-mono text-xs font-medium" style="color: var(--text-primary);">
                {{ $filename }}
            </span>
            <span class="text-xs" style="color: var(--text-muted);">
                &middot; {{ $lines }} baris
            </span>
        </div>

        <x-ui.button
            variant="ghost"
            size="sm"
            data-copy-script="{{ $codeId }}"
            aria-label="Salin isi script ke clipboard"
        >
            <x-ui.icon name="copy" :size="14" data-copy-icon="default" />
            <x-ui.icon name="check" :size="14" class="hidden" data-copy-icon="done" />
            <span data-copy-label>Salin</span>
        </x-ui.button>
    </div>

    <pre class="ui-code-pre"><code id="{{ $codeId }}">{{ $content }}</code></pre>
</div>
