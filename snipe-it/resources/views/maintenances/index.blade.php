@extends('layouts/default')

{{-- Page title --}}
@section('title')
  {{ trans('admin/maintenances/general.asset_maintenances') }}
  @parent
@stop

{{-- Page content --}}
@section('content')
    @php
        $isCompleted = request()->input('completed') === 'true';
        $upcomingStatus = request()->input('upcoming_status', '');
        $isDue = ! $isCompleted && $upcomingStatus === 'due';
        $isOverdue = ! $isCompleted && $upcomingStatus === 'overdue';
        $isActive = ! $isCompleted && ! $isDue && ! $isOverdue;

        $overdueCount = \App\Models\Maintenance::whereNull('completed_at')
            ->whereNotNull('expected_completion_date')
            ->whereDate('expected_completion_date', '<', now()->toDateString())
            ->count();
    @endphp

    <style>
        .itam-maint-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 16px;
            padding: 0 2px;
        }
        .itam-maint-tabs {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
            margin-bottom: -1px;
        }
        .itam-maint-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 14px;
            font-size: 13.5px;
            font-weight: 500;
            color: #64748b;
            border-bottom: 2px solid transparent;
            text-decoration: none !important;
            transition: color 0.15s ease, border-color 0.15s ease;
        }
        .itam-maint-tab:hover {
            color: #0f172a;
            border-bottom-color: #cbd5e1;
        }
        .itam-maint-tab.is-active {
            color: #1d4ed8;
            font-weight: 600;
            border-bottom-color: #2563eb;
        }
        .itam-maint-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            padding-bottom: 8px;
        }
    </style>

    <div class="row">
        <div class="col-md-12">
            <div class="itam-maint-bar">
                <div class="itam-maint-tabs">
                    <a href="{{ route('maintenances.index') }}" class="itam-maint-tab {{ $isActive ? 'is-active' : '' }}">
                        <i class="fa-solid fa-wrench fa-fw"></i>
                        <span>Aktif</span>
                    </a>
                    <a href="{{ route('maintenances.index', ['upcoming_status' => 'due']) }}" class="itam-maint-tab {{ $isDue ? 'is-active' : '' }}">
                        <i class="fa-regular fa-clock fa-fw"></i>
                        <span>Jatuh Tempo</span>
                    </a>
                    <a href="{{ route('maintenances.index', ['upcoming_status' => 'overdue']) }}" class="itam-maint-tab {{ $isOverdue ? 'is-active' : '' }}">
                        <i class="fa-solid fa-triangle-exclamation fa-fw"></i>
                        <span>Lewat Jadwal</span>
                        @if($overdueCount > 0)
                            <span class="badge" style="background: #dc2626; color: #fff; font-size: 11px; padding: 2px 6px;">{{ $overdueCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('maintenances.index', ['completed' => 'true']) }}" class="itam-maint-tab {{ $isCompleted ? 'is-active' : '' }}">
                        <i class="fa-regular fa-circle-check fa-fw"></i>
                        <span>Selesai</span>
                    </a>
                </div>

                <div class="itam-maint-actions">
                    @can('update', \App\Models\Asset::class)
                        <a href="{{ route('maintenances.create') }}" class="btn btn-primary btn-sm" style="border-radius: 7px; font-weight: 600; padding: 6px 13px; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fa-solid fa-plus" style="font-size: 11px;"></i> Catat Pemeliharaan
                        </a>
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <x-container>
        <x-box name="maintenance" sr_only_title>

            <x-slot:bulkactions>
                <x-table.bulk-maintenances
                    name="maintenance"
                    :show-complete="! $isCompleted"
                />
            </x-slot:bulkactions>

            <x-table.maintenances
                name="maintenance"
                :route="route('api.maintenances.index').'?completed='.($isCompleted ? 'true' : 'false').'&upcoming_status='.urlencode($upcomingStatus)"
                :hide_fields="$isCompleted ? ['expected_completion_date'] : ['completed_at', 'completed_by']"
            />

        </x-box>
    </x-container>
@stop

@section('moar_scripts')
    @include ('partials.bootstrap-table', ['exportFile' => 'maintenances-export', 'search' => true])
    <x-modals.maintenance-complete />
@stop
