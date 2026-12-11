@php
    $tabs = [
        [
            'label' => 'Kalkulator & Generator',
            'route' => 'utilities.index',
            'active' => request()->routeIs('utilities.index'),
        ],
        [
            'label' => 'Referensi Cepat',
            'route' => 'utilities.reference',
            'active' => request()->routeIs('utilities.reference'),
        ],
        [
            'label' => 'Katalog Aplikasi',
            'route' => 'utilities.catalog.index',
            'active' => request()->routeIs('utilities.catalog.*'),
        ],
    ];
@endphp

<nav class="ui-filter-tabs" aria-label="Navigasi IT Utilities">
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
