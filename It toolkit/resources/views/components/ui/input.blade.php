@props([
    'icon' => null,
    'type' => 'text',
])

<div class="ui-input-wrap">
    @if ($icon)
        <span
            class="pointer-events-none absolute left-2.5 flex items-center"
            style="color: var(--text-muted);"
        >
            <x-ui.icon :name="$icon" :size="14" />
        </span>
    @endif

    <input
        type="{{ $type }}"
        {{ $attributes->merge([
            'class' => 'ui-input' . ($icon ? ' ui-input-with-leading-icon' : ''),
        ]) }}
    />
</div>
