@php
    $attentionItems = [];

    if (auth()->user()?->can('view', \App\Models\Asset::class)) {
        $attentionItems[] = [
            'url' => route('hardware.index', ['status_type' => 'Undeployable']),
            'icon' => 'warning',
            'label' => 'Perangkat rusak / dalam perbaikan',
            'count' => (int) $brokenOrRepairAssets,
            'severity' => 'danger',
        ];
        $attentionItems[] = [
            'url' => route('maintenances.index', ['upcoming_status' => 'overdue']),
            'icon' => 'maintenances',
            'label' => trans('general.dashboard_overdue_maintenances'),
            'count' => (int) $overdueMaintenances,
            'severity' => 'danger',
        ];
    }

    if (auth()->user()?->can('view', \App\Models\License::class)) {
        $attentionItems[] = [
            'url' => route('licenses.index', ['status' => 'expiring']),
            'icon' => 'license',
            'label' => trans('general.dashboard_licenses_expiring_soon'),
            'count' => (int) $licensesExpiringSoon,
            'severity' => 'warning',
        ];
    }

    if (auth()->user()?->can('checkin', \App\Models\Asset::class)) {
        $attentionItems[] = [
            'url' => route('assets.checkins.due').'#overdue',
            'icon' => 'due',
            'label' => trans('general.dashboard_overdue_checkins'),
            'count' => (int) $overdueCheckins,
            'severity' => 'danger',
        ];
    }

    if (auth()->user()?->can('view', \App\Models\Asset::class)) {
        $attentionItems[] = [
            'url' => $assetsPastEol > 0 ? route('hardware.index', ['past_eol' => 1]) : route('hardware.index'),
            'icon' => 'due',
            'label' => trans('general.dashboard_assets_past_eol'),
            'count' => (int) $assetsPastEol,
            'severity' => 'warning',
        ];
    }

    if (auth()->user()?->can('audit', \App\Models\Asset::class)) {
        $attentionItems[] = [
            'url' => route('assets.audit.due'),
            'icon' => 'audit',
            'label' => trans('general.dashboard_overdue_audits'),
            'count' => (int) $overdueAudits,
            'severity' => 'warning',
        ];
    }

    $activeItems = array_values(array_filter($attentionItems, fn ($item) => $item['count'] > 0));
    $clearItems = array_values(array_filter($attentionItems, fn ($item) => $item['count'] === 0));
    $totalUrgent = array_sum(array_column($activeItems, 'count'));
@endphp

<div class="box box-default">
    <div class="box-header with-border">
        <h2 class="box-title">
            {{ trans('general.dashboard_attention') }}
            @if($totalUrgent > 0)
                <span class="label label-warning" style="margin-left: 6px; font-size: 11px; vertical-align: middle;">{{ number_format($totalUrgent) }} butuh tindakan</span>
            @else
                <span class="label label-success" style="margin-left: 6px; font-size: 11px; vertical-align: middle;">Semua aman</span>
            @endif
        </h2>
        <div class="box-tools pull-right">
            <button type="button" class="btn btn-box-tool" data-widget="collapse" aria-hidden="true">
                <x-icon type="minus"/>
                <span class="sr-only">{{ trans('general.collapse') }}</span>
            </button>
        </div>
    </div>
    <div class="box-body">
        @if(count($activeItems) > 0)
            <ul class="list-group list-group-unbordered dashboard-attention-list" style="margin-bottom: 10px;">
                @foreach($activeItems as $item)
                    @php
                        $badgeBg = match ($item['severity']) {
                            'danger' => '#dc2626',
                            'info' => '#2563eb',
                            default => '#d97706',
                        };
                    @endphp
                    <li class="list-group-item" style="border-left: 3px solid {{ $badgeBg }}; padding-left: 10px; margin-bottom: 4px; background: #fffbeb;">
                        <a href="{{ $item['url'] }}" style="font-weight: 600;">
                            <x-icon :type="$item['icon']" class="fa-fw"/>
                            <span class="dashboard-attention-label">{{ $item['label'] }}</span>
                            <span class="badge dashboard-attention-count" style="background: {{ $badgeBg }}; color: #fff;">{{ number_format($item['count']) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <div style="padding: 18px 12px; text-align: center; color: #475569;">
                <i class="fa-regular fa-circle-check fa-2x" style="color: #16a34a; margin-bottom: 8px;"></i>
                <p style="margin: 0; font-weight: 600; color: #1e293b;">Semua perangkat &amp; lisensi dalam kondisi baik</p>
                <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b;">Tidak ada pemeliharaan, lisensi, atau pengembalian yang melewati jadwal.</p>
            </div>
        @endif

        @if(count($clearItems) > 0)
            <details style="margin-top: 6px; border-top: 1px solid #f1f5f9; padding-top: 8px;">
                <summary style="cursor: pointer; font-size: 12px; color: #64748b; font-weight: 600; list-style: none;">
                    <i class="fa-solid fa-chevron-right fa-fw" style="font-size: 10px;"></i>
                    {{ count($activeItems) > 0 ? 'Item lainnya dalam kondisi aman (' . count($clearItems) . ')' : 'Lihat daftar pantauan (' . count($clearItems) . ')' }}
                </summary>
                <ul class="list-group list-group-unbordered dashboard-attention-list" style="margin: 6px 0 0 0; opacity: 0.75;">
                    @foreach($clearItems as $item)
                        <li class="list-group-item" style="padding-top: 6px; padding-bottom: 6px;">
                            <a href="{{ $item['url'] }}">
                                <x-icon :type="$item['icon']" class="fa-fw"/>
                                <span class="dashboard-attention-label">{{ $item['label'] }}</span>
                                <span class="badge dashboard-attention-count">0</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
</div>
