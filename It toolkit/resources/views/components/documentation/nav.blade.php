@php
    $isSopRoute = request()->routeIs('documentation.sop')
        || (request()->routeIs('documentation.documents.*') && (($activeDocType ?? null) === 'sop' || request()->query('type') === 'sop'));

    $isKbRoute = request()->routeIs('documentation.index')
        || (request()->routeIs('documentation.documents.*') && ! $isSopRoute);

    $tabs = [
        [
            'label' => 'Knowledge Base',
            'route' => 'documentation.index',
            'active' => $isKbRoute,
        ],
        [
            'label' => 'SOP',
            'route' => 'documentation.sop',
            'active' => $isSopRoute,
        ],
        [
            'label' => 'Activity Report',
            'route' => 'documentation.activities.index',
            'active' => request()->routeIs('documentation.activities.*'),
        ],
        [
            'label' => 'Monthly Report',
            'route' => 'documentation.monthly-report',
            'active' => request()->routeIs('documentation.monthly-report'),
        ],
    ];
@endphp

<nav class="no-print ui-filter-tabs" aria-label="Navigasi Documentation & Reporting">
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
