@props([
    'variant' => 'secondary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'primary' => 'ui-btn-primary',
        'ghost' => 'ui-btn-ghost',
        'danger' => 'ui-btn-danger',
        default => 'ui-btn-secondary',
    };

    $sizeClass = match ($size) {
        'sm' => 'ui-btn-sm',
        'icon' => 'ui-btn-icon',
        default => 'ui-btn-md',
    };

    $classes = "ui-btn {$variantClass} {$sizeClass}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
