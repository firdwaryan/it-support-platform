@props([
    'monospace' => false,
    'rows' => 4,
])

<textarea
    rows="{{ $rows }}"
    {{ $attributes->merge([
        'class' => 'ui-textarea' . ($monospace ? ' ui-textarea-mono' : ''),
    ]) }}
>{{ $slot }}</textarea>
