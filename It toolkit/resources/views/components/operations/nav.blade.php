@php
    $tabs = [
        [
            'label' => 'Script Library',
            'route' => 'operations.index',
            'active' => request()->routeIs('operations.index') || request()->routeIs('operations.scripts.*'),
        ],
        [
            'label' => 'Diagnostic Reports',
            'route' => 'operations.reports.index',
            'active' => request()->routeIs('operations.reports.*'),
        ],
        [
            'label' => 'Panduan Gejala',
            'route' => 'operations.troubleshoot',
            'active' => request()->routeIs('operations.troubleshoot'),
        ],
    ];
@endphp

<nav class="ui-filter-tabs" aria-label="Navigasi IT Operations & Diagnostic Tools">
    @foreach ($tabs as $tab)
        <a
            href="{{ route($tab['route']) }}"
            class="ui-filter-tab"
            data-active="{{ $tab['active'] ? 'true' : 'false' }}"
            @if ($tab['active']) aria-current="page" @endif
        >
            <span>{{ $tab['label'] }}</span>
        </a>
    @endforeach
</nav>
