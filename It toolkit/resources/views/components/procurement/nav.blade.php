@php
    use App\Models\PurchaseRequest;

    $user = auth()->user();
    $canApprove = $user?->hasPermission('procurement.approve') ?? false;

    $pendingApprovals = $canApprove
        ? PurchaseRequest::query()->where('status', PurchaseRequest::STATUS_SUBMITTED)->count()
        : 0;

    $tabs = [
        [
            'label' => 'Daftar PR',
            'route' => 'procurement.index',
            'active' => request()->routeIs('procurement.index') || request()->routeIs('procurement.requests.*'),
            'count' => null,
        ],
    ];

    if ($canApprove) {
        $tabs[] = [
            'label' => 'Persetujuan',
            'route' => 'procurement.approvals',
            'active' => request()->routeIs('procurement.approvals'),
            'count' => $pendingApprovals > 0 ? $pendingApprovals : null,
        ];
    }

    $tabs[] = [
        'label' => 'Serah Terima',
        'route' => 'procurement.handovers.index',
        'active' => request()->routeIs('procurement.handovers.*'),
        'count' => null,
    ];

    $tabs[] = [
        'label' => 'Laporan',
        'route' => 'procurement.reports',
        'active' => request()->routeIs('procurement.reports') || request()->routeIs('procurement.activities'),
        'count' => null,
    ];
@endphp

<nav class="no-print ui-filter-tabs" aria-label="Navigasi Procurement Management">
    @foreach ($tabs as $tab)
        <a
            href="{{ route($tab['route']) }}"
            class="ui-filter-tab"
            data-active="{{ $tab['active'] ? 'true' : 'false' }}"
            @if ($tab['active']) aria-current="page" @endif
        >
            <span>{{ $tab['label'] }}</span>
            @if ($tab['count'] !== null)
                <span class="ui-filter-tab-count">{{ $tab['count'] }}</span>
            @endif
        </a>
    @endforeach
</nav>
