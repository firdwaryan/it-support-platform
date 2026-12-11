@props([
    'tone' => 'neutral',
])

@php
    $toneClass = match ($tone) {
        'success' => 'ui-alert-success',
        'warning' => 'ui-alert-warning',
        default => '',
    };

    $iconName = match ($tone) {
        'success' => 'check',
        'warning' => 'shield-alert',
        default => null,
    };
@endphp

<div {{ $attributes->merge(['class' => trim("ui-alert {$toneClass}"), 'role' => $tone === 'warning' ? 'alert' : 'status']) }}>
    @if ($iconName)
        <x-ui.icon :name="$iconName" :size="16" style="flex-shrink: 0; margin-top: 1px;" />
    @endif
    <div class="min-w-0 flex-1">
        {{ $slot }}
    </div>
</div>
