@props([
    'module',
])

@php
    $isExternal = (bool) ($module['is_external'] ?? false);
    $isExternalShortcut = $isExternal && ! empty($module['url']);
    $isInternalLink = ! $isExternal && ! empty($module['url']);
    $isAvailable = (bool) ($module['is_available'] ?? false);
    $statusLabel = $module['status_label'] ?? ($isExternal ? 'Tersedia (terpisah)' : 'Tersedia');
@endphp

@if ($isExternalShortcut)
    <a
        href="{{ $module['url'] }}"
        target="_blank"
        rel="noopener noreferrer"
        class="module-tile"
        data-module-key="{{ $module['key'] }}"
    >
        <span class="module-tile-icon">
            <x-ui.icon :name="$module['icon']" :size="20" />
        </span>

        <span class="min-w-0 flex-1">
            <span class="flex items-center justify-between gap-2 text-sm font-medium leading-snug" style="color: var(--text-primary);">
                <span>{{ $module['name'] }}</span>
                <x-ui.icon name="external-link" :size="13" style="color: var(--text-muted); flex-shrink: 0;" />
            </span>
        </span>
    </a>
@elseif ($isInternalLink)
    <a
        href="{{ $module['url'] }}"
        class="module-tile"
        data-module-key="{{ $module['key'] }}"
    >
        <span class="module-tile-icon">
            <x-ui.icon :name="$module['icon']" :size="20" />
        </span>

        <span class="min-w-0 flex-1">
            <span class="flex items-center justify-between gap-2 text-sm font-medium leading-snug" style="color: var(--text-primary);">
                <span>{{ $module['name'] }}</span>
                <x-ui.icon name="chevron-right" :size="14" style="color: var(--text-muted); flex-shrink: 0;" />
            </span>
        </span>
    </a>
@else
    <button
        type="button"
        class="module-tile {{ $isAvailable ? '' : 'module-tile-inactive' }}"
        data-module-key="{{ $module['key'] }}"
        data-module-notice="{{ $module['notice'] }}"
        data-notice-tone="{{ $module['notice_tone'] }}"
    >
        <span class="module-tile-icon">
            <x-ui.icon :name="$module['icon']" :size="20" />
        </span>

        <span class="min-w-0 flex-1">
            <span class="block text-sm font-medium leading-snug" style="color: var(--text-primary);">
                {{ $module['name'] }}
            </span>
        </span>
    </button>
@endif
