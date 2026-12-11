@props([
    'tone' => 'neutral',
    'dot' => true,
])

@php
    $toneClass = match ($tone) {
        'available' => 'ui-badge-available',
        'unconfigured' => 'ui-badge-unconfigured',
        'danger' => 'ui-badge-danger',
        default => 'ui-badge-neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => "ui-badge {$toneClass}"]) }}>
    @if ($dot)
        <span class="ui-badge-dot" aria-hidden="true"></span>
    @endif
    <span>{{ $slot }}</span>
</span>
