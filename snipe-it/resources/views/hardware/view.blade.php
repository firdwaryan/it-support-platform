@extends('layouts/default')

{{-- Page title --}}
@section('title')
    {{ trans('admin/hardware/general.view') }} {{ $asset->asset_tag }}
    @parent
@stop

@section('header_right')
    <x-button.info-panel-toggle hide-on-xs/>
@endsection

{{-- Page content --}}
@section('content')


    <x-container columns="2">

        @if (!$asset->model)
            <div class="col-md-12">
                <x-callout type="danger" live="assertive">
                    <strong>{{ trans('admin/models/message.no_association') }}</strong> {{ trans('admin/models/message.no_association_fix') }}
                </x-callout>
            </div>
        @endif

        @if ($asset->checkInvalidNextAuditDate())
            <div class="col-md-12">
                <x-callout type="warning" live="assertive">
                    <strong>{{ trans('general.warning',
                        [
                            'warning' => trans('admin/hardware/message.warning_audit_date_mismatch',
                                    [
                                        'last_audit_date' => Helper::getFormattedDateObject($asset->last_audit_date, 'datetime', false),
                                        'next_audit_date' => Helper::getFormattedDateObject($asset->next_audit_date, 'date', false)
                                    ]
                                    )
                        ]
                        ) }}</strong>
                </x-callout>
            </div>
        @endif

        @if ($asset->deleted_at!='')
            <div class="col-md-12">
                <x-callout type="warning" icon="warning" live="assertive">
                    {{ trans('general.asset_deleted_warning') }}
                </x-callout>
            </div>
        @endif

        @php
            $isUndeployableAsset = ! $asset->deleted_at && $asset->assetstatus?->getStatuslabelType() === 'undeployable';
            $activeAssetMaintenance = $isUndeployableAsset
                ? $asset->maintenances()->whereNull('completed_at')->latest('start_date')->first()
                : null;
        @endphp
        @if ($isUndeployableAsset)
            <div class="col-md-12">
                @if ($activeAssetMaintenance)
                    <div class="callout callout-warning" style="background: #fffbeb !important; color: #92400e !important; border-left: 4px solid #d97706; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <i class="fa-solid fa-wrench fa-fw" style="margin-right: 6px;"></i>
                            Perangkat ini berstatus <strong>{{ $asset->assetstatus->name }}</strong> dan sedang tercatat dalam pemeliharaan aktif:
                            <strong>{{ $activeAssetMaintenance->name }}</strong>.
                        </div>
                        <a href="{{ route('maintenances.show', $activeAssetMaintenance->id) }}" class="btn btn-default btn-sm" style="border-radius: 6px; font-weight: 600;">
                            Lihat Pemeliharaan &rarr;
                        </a>
                    </div>
                @else
                    <div class="callout callout-danger" style="background: #fef2f2 !important; color: #991b1b !important; border-left: 4px solid #dc2626; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                        <div>
                            <i class="fa-solid fa-triangle-exclamation fa-fw" style="margin-right: 6px;"></i>
                            Perangkat ini berstatus <strong>{{ $asset->assetstatus->name }}</strong> dan belum memiliki catatan pemeliharaan aktif.
                        </div>
                        @can('update', \App\Models\Asset::class)
                            <a href="{{ route('maintenances.create', ['asset_id' => $asset->id]) }}" class="btn btn-primary btn-sm" style="border-radius: 6px; font-weight: 600;">
                                <i class="fa-solid fa-plus fa-fw"></i> Catat Pemeliharaan / Perbaikan
                            </a>
                        @endcan
                    </div>
                @endif
            </div>
        @endif

        <x-page-column class="col-md-9 main-panel">

            @php
                $componentsCount = (int) $asset->components()->sum('assigned_qty');
                $assignedAssetsCount = $asset->assignedAssets()->AssetsForShow()->count();
                $assignedAccessoriesCount = $asset->assignedAccessories()->count();
                $auditsCount = $asset->audits()->count();
                $modelFilesCount = $asset->model?->uploads()->count() ?? 0;
            @endphp

            <x-tabs>
                <x-slot:tabnav>
                    <x-tabs.details-tab/>
                    <x-tabs.maintenance-tab count="{{ $asset->maintenances->count() }}"/>
                    <x-tabs.license-tab count="{{ $asset->licenses->count() }}"/>
                    <x-tabs.history-tab count="{{ ($unifiedTimeline ?? collect())->count() }}" :model="$asset"/>
                    <x-tabs.note-tab :item="$asset" count="{{ $asset->journal->count() }}"/>
                    <x-tabs.files-tab :item="$asset" count="{{ $asset->uploads()->count() }}"/>

                    @if($componentsCount > 0)
                        <x-tabs.component-tab count="{{ $componentsCount }}"/>
                    @endif
                    @if($assignedAssetsCount > 0)
                        <x-tabs.asset-tab count="{{ $assignedAssetsCount }}"/>
                    @endif
                    @if($assignedAccessoriesCount > 0)
                        <x-tabs.accessory-tab count="{{ $assignedAccessoriesCount }}"/>
                    @endif
                    @if($auditsCount > 0)
                        <x-tabs.nav-item
                            name="audits"
                            icon_type="audit"
                            label="{{ trans('general.audits') }}"
                            count="{{ $auditsCount }}"
                            tooltip="{{ trans('general.audits') }}"
                        />
                    @endif
                    @if($modelFilesCount > 0)
                        <x-tabs.model-files-tab :item="$asset->model" count="{{ $modelFilesCount }}"/>
                    @endif
                    <x-tabs.upload-tab :item="$asset"/>
                </x-slot:tabnav>

                <x-slot:tabpanes>

                    <!-- start details tab content -->
                    <x-tabs.pane name="details">

                        <!-- this just adds a little top space -->
                        <div class="clearfix visible-lg-block" style="padding: 6px;"></div>

                        <!--  well column -->
                        <x-page-column class="col-md-4">
                            <x-well>
                                <x-info-element.status :infoObject="$asset"/>
                            </x-well>
                        </x-page-column>
                        <!-- ./ well column -->

                        <!--  well column -->
                        <x-page-column class="col-md-4">
                            <x-well>
                                <x-icon type="calendar" class="fa-fw"/>
                                <strong>{{ trans('general.last_checkout') }}</strong>
                                @if ($asset->last_checkout != '')
                                    {{ Helper::getFormattedDateObject($asset->last_checkout, 'date', false) }}
                                    <span class="text-muted">{{ Carbon::parse($asset->last_checkout)->diffForHumans(['parts' => 2]) }}</span>
                                @else
                                    {{ trans('general.na') }}
                                @endif
                            </x-well>
                        </x-page-column>
                        <!--  ./ well column -->

                        <!--  well column -->
                        <x-page-column class="col-md-4">
                            <x-well>
                                <x-icon type="expected_checkin" class="fa-fw"/>
                                <strong>{{ trans('general.expected_checkin') }}</strong>
                                @if ($asset->expected_checkin!='')
                                    {{ Helper::getFormattedDateObject($asset->expected_checkin, 'datetime', false) }}
                                    <span class="text-muted hidden-sm hidden-md">{{ Carbon::parse($asset->expected_checkin)->diffForHumans(['parts' => 2]) }}</span>
                                @else
                                    {{ trans('general.na') }}
                                @endif
                            </x-well>

                        </x-page-column>
                        <!--  ./ well column -->

                        <!-- set clearfix for responsive design -->
                        <div class="clearfix"></div>


                        <!--  definition list column -->
                        <x-page-column class="col-md-8">

                            @php
                                $effectiveDept = $asset->effectiveDepartment();
                                $hasCustomFields = $asset->custom_fieldset && $asset->custom_fieldset->fields->isNotEmpty();
                            @endphp

                            <!-- Kelompok 1: Identitas Perangkat -->
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin: 4px 0 8px 0; padding-bottom: 4px; border-bottom: 1px solid #e2e8f0;">
                                <i class="fa-solid fa-microchip fa-fw"></i> Identitas Perangkat
                            </div>
                            <x-page-data>

                                <x-data-row :label="trans('admin/hardware/form.tag')" copy_what="asset_tag">
                                    {{ $asset->asset_tag }}
                                </x-data-row>

                                <x-data-row :label="trans('admin/hardware/form.name')" copy_what="asset_name">
                                    {{ $asset->name }}
                                </x-data-row>

                                @if ($asset->model?->category)
                                    <x-data-row label="Kategori Perangkat" copy_what="category">
                                        {!! $asset->model->category->present()->formattedNameLink !!}
                                    </x-data-row>
                                @endif

                                @if ($asset->model)
                                    <x-data-row label="Merek & Model" copy_what="model">
                                        @if ($asset->model->manufacturer)
                                            {!! $asset->model->manufacturer->present()->formattedNameLink !!} —
                                        @endif
                                        {!! $asset->model->present()->formattedNameLink !!}
                                    </x-data-row>
                                @endif

                                @if ($asset->serial)
                                    <x-data-row :label="trans('admin/hardware/form.serial')" copy_what="serial">
                                        {{ $asset->serial }}
                                    </x-data-row>
                                @endif
                            </x-page-data>

                            <!-- Kelompok 2: Penempatan & Kepemilikan -->
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin: 16px 0 8px 0; padding-bottom: 4px; border-bottom: 1px solid #e2e8f0;">
                                <i class="fa-solid fa-building-user fa-fw"></i> Penempatan &amp; Kepemilikan
                            </div>
                            <x-page-data>
                                <x-data-row label="Pengguna / Penanggung Jawab">
                                    @if ($asset->assignedTo)
                                        {!! $asset->assignedTo->present()->formattedNameLink !!}
                                    @else
                                        <span class="text-muted">— Belum ditetapkan —</span>
                                    @endif
                                </x-data-row>

                                <x-data-row label="Departemen / Divisi" copy_what="department">
                                    @if ($effectiveDept)
                                        <a href="{{ route('departments.show', $effectiveDept->id) }}">{{ $effectiveDept->name }}</a>
                                        @if (! $asset->department_id)
                                            <span class="text-muted" style="font-size: 11px;">(dari pengguna)</span>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </x-data-row>

                                <x-data-row :label="trans('admin/hardware/form.default_location')" copy_what="default_location">
                                    {!! $asset->location?->present()->formattedNameLink ?? $asset->defaultLoc?->present()->formattedNameLink ?? '<span class="text-muted">—</span>' !!}
                                </x-data-row>
                            </x-page-data>

                            @if ($hasCustomFields)
                                <!-- Kelompok 3: Spesifikasi & Informasi Jaringan -->
                                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin: 16px 0 8px 0; padding-bottom: 4px; border-bottom: 1px solid #e2e8f0;">
                                    <i class="fa-solid fa-network-wired fa-fw"></i> Spesifikasi &amp; Informasi Tambahan ({{ $asset->custom_fieldset->name }})
                                </div>
                                <x-page-data>
                                    @foreach($asset->custom_fieldset->fields as $field)
                                        <x-data-row :label="$field->name">
                                            <x-info-element.customfield :item="$asset" :field="$field"/>
                                        </x-data-row>
                                    @endforeach
                                </x-page-data>
                            @endif

                            <!-- Kelompok 4: Audit & Siklus Hidup -->
                            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin: 16px 0 8px 0; padding-bottom: 4px; border-bottom: 1px solid #e2e8f0;">
                                <i class="fa-solid fa-clock-rotate-left fa-fw"></i> Audit &amp; Siklus Hidup
                            </div>
                            <x-page-data>
                                <x-data-row :label="trans('general.last_audit')" copy_what="audit_date">
                                    @if ((isset($audit_log)) && ($audit_log->created_at))
                                        {!! $asset->checkInvalidNextAuditDate() ? '<i class="fas fa-exclamation-triangle text-orange" aria-hidden="true"></i>' : '' !!}
                                        {{ Helper::getFormattedDateObject($audit_log->created_at, 'datetime', false) }}
                                        <span class="text-muted">{{ Carbon::parse($audit_log->created_at)->diffForHumans(['parts' => 2]) }}</span>
                                        @if ($audit_log->user)
                                            -
                                            <a href="{{ route('users.show', $audit_log->user->id) }}">{{ $audit_log->user->display_name }}</a>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </x-data-row>

                                <x-data-row :label="trans('general.next_audit_date')" copy_what="next_audit_date">
                                    {!! $asset->checkInvalidNextAuditDate() ? '<i class="fas fa-exclamation-triangle text-orange" aria-hidden="true"></i>' : '' !!}
                                    {{ Helper::getFormattedDateObject($asset->next_audit_date, 'date', false) ?: '—' }}

                                    @if ($asset->next_audit_date)
                                        <span class="text-muted">{{ Carbon::parse($asset->next_audit_date)->diffForHumans(['parts' => 2]) }}</span>
                                    @endif
                                </x-data-row>

                                @if ($asset->asset_eol_date)
                                    <x-data-row :label="trans('general.device_eol')" copy_what="eol_date">
                                        @if ($asset->asset_eol_date)
                                            {{ Helper::getFormattedDateObject($asset->asset_eol_date, 'date', false) }}
                                            -
                                            <span class="text-muted">{{ Carbon::parse($asset->asset_eol_date)->locale(app()->getLocale())->diffForHumans(['parts' => 3]) }}</span>
                                        @else
                                            {{ trans('general.na_no_purchase_date') }}
                                        @endif
                                        @if ($asset->eol_explicit =='1')
                                            <span data-tooltip="true" data-placement="top" data-title="Explicit EOL" title="Explicit EOL">
                                                <x-icon type="warning" class="text-primary"/>
                                            </span>
                                        @endif
                                    </x-data-row>
                                @endif

                                @if ($asset->journal->first())
                                    <x-data-row :label="trans('general.last_note')" copy_what="last_note">
                                        <i class="fa-solid fa-quote-left"></i>
                                        {{ $asset->journal->first()->note }}
                                        <i class="fa-solid fa-quote-right"></i>
                                        <span class="text-muted">
                                            - {!! $asset->journal->first()->adminuser?->present()->formattedNameLink !!}
                                            ({{ Helper::getFormattedDateObject($asset->journal->first()->created_at, 'datetime', false) }})
                                        </span>
                                    </x-data-row>
                                @endif

                            </x-page-data>
                            <!-- ./ definition list content -->

                        </x-page-column>
                        <!-- ./ definition list column -->

                        <!-- start side stats column -->
                        <x-page-column class="col-md-4 col-sm-12">

                            @if ($asset->hasOrphanedAssignment())
                                <x-well class="well-sm">
                                    <p class="text-danger" style="line-height: 20px;">
                                        <x-icon type="warning" class="text-danger"/> {{ trans('general.warning', ['warning' => trans('general.item_target_not_found_hard', ['item_type' => $asset->assignedType(), 'id' => $asset->assigned_to])]) }}
                                    </p>

                                    <form action="{{ route('asset.checkin.force', $asset) }}" method="POST" class="form-inline" style="display: inline;">
                                        {{ csrf_field() }}
                                        {{ method_field('POST') }}
                                        <button class="btn btn-sm btn-danger btn-block hidden-print" type="submit" data-tooltip="true" data-placement="top" data-title="{{ trans('general.force_checkin') }}">
                                            <x-icon type="checkin" class="fa-fw"/>
                                            {{ trans('general.force_checkin') }}
                                        </button>
                                    </form>

                                </x-well>
                            @endif


                            @if(($asset->purchase_date && $asset->asset_eol_date) || $asset->depreciated_date() || $asset->warranty_expires)
                                <x-well class="well-sm">
                                    @if($asset->purchase_date && $asset->asset_eol_date)
                                        <x-progressbar use_well="false" columns="12" text="{{ trans('general.device_eol') }}" :percent="$asset->eolProgressPercent()">
                                            (<strong>{{ (int) Carbon::now()->diffInMonths($asset->asset_eol_date, true) }}</strong>/{{ $asset->model?->eol }} {{ trans('general.months') }})
                                        </x-progressbar>
                                    @endif

                                    @if($asset->depreciated_date())
                                        <x-progressbar use_well="false" columns="12" :text="trans('admin/hardware/form.fully_depreciated')" :percent="$asset->depreciationProgressPercent()">
                                            {{ Helper::getFormattedDateObject($asset->depreciated_date()->format('Y-m-d'), 'date', false) }}
                                        </x-progressbar>
                                    @endif

                                    @if($asset->warranty_expires)
                                        <x-progressbar use_well="false" columns="12" :text="trans('admin/hardware/form.warranty_expires')" :percent="$asset->warrantyProgressPercent()">
                                        {{ Helper::getFormattedDateObject($asset->warranty_expires, 'date', false) }}
                                        </x-progressbar>
                                    @endif

                                </x-well>
                            @endif

                            @if ($snipeSettings->isQrEnabled())
                                <x-well class="well-sm">
                                    <div class="text-center asset-qr-img" style="padding: 6px 0;">
                                        <img src="{{ route('qr_code/common', ['object_type' => 'hardware', 'id' => $asset->id]) }}" class="img-thumbnail" style="height: 140px; width: 140px;" alt="QR code untuk {{ $asset->getDisplayNameAttribute() }}">
                                        <div class="text-muted" style="font-size: 11px; margin-top: 6px;">{{ $asset->asset_tag }}</div>
                                    </div>
                                </x-well>
                            @endif

                            <x-well class="well-sm">
                                <div class="well-display">
                                    <x-data-row icon_type="maintenances" label="Pemeliharaan Aktif" align="right">
                                        {{ $asset->maintenances()->active()->count() }}
                                    </x-data-row>

                                    <x-data-row icon_type="checkout" :label="trans('general.checkouts_count')" align="right">
                                        {{ ($asset->checkouts) ? (int) $asset->checkouts->count() : '0' }}
                                    </x-data-row>

                                    <x-data-row icon_type="checkin" :label="trans('general.checkins_count')" align="right">
                                        {{ ($asset->checkins) ? (int) $asset->checkins->count() : '0' }}
                                    </x-data-row>

                                    <x-data-row icon_type="request" :label="trans('general.user_requests_count')" align="right">
                                        {{ ($asset->userRequests) ? (int) $asset->userRequests->count() : '0' }}
                                    </x-data-row>
                                </div>
                            </x-well>

                            <x-well class="well-sm">
                                <details>
                                    <summary style="cursor: pointer; font-size: 12px; font-weight: 600; color: #475569; display: flex; justify-content: space-between; align-items: center; list-style: none;">
                                        <span><i class="fa-solid fa-coins fa-fw text-muted"></i> Rincian Biaya</span>
                                        <strong style="color: #0f172a;">{{ Helper::formatCurrencyOutput($total_cost_for_asset) }}</strong>
                                    </summary>
                                    <div class="well-display" style="margin-top: 10px; padding-top: 8px; border-top: 1px solid #e2e8f0;">
                                        <x-data-row icon_type="money" :label="trans('general.purchase_cost')" align="right">
                                            {{ Helper::formatCurrencyOutput($asset->purchase_cost) }}
                                        </x-data-row>

                                        <x-data-row icon_type="maintenances" :label="trans('general.maintenances')" align="right">
                                            {{ Helper::formatCurrencyOutput($total_maintenance_cost) }}
                                        </x-data-row>

                                        <x-data-row icon_type="accessories" :label="trans('general.accessories')" align="right">
                                            {{ Helper::formatCurrencyOutput($total_accessory_cost) }}
                                        </x-data-row>

                                        <x-data-row icon_type="licenses" :label="trans('general.licenses')" align="right">
                                            {{ Helper::formatCurrencyOutput($total_license_cost) }}
                                        </x-data-row>

                                        <x-data-row icon_type="components" :label="trans('general.components')" align="right">
                                            {{ Helper::formatCurrencyOutput($total_component_cost) }}
                                        </x-data-row>

                                        <x-data-row icon_type="assets" :label="trans('general.assets')" align="right">
                                            {{ Helper::formatCurrencyOutput($total_asset_cost) }}
                                        </x-data-row>

                                        <x-data-row :label="trans('general.total_cost')" align="right" style="border-top: 1px solid var(--box-header-top-border-color) !important;">
                                            {{ Helper::formatCurrencyOutput($total_cost_for_asset) }}
                                        </x-data-row>
                                    </div>
                                </details>
                            </x-well>


                        </x-page-column>
                        <!-- end side stats  column -->

                    </x-tabs.pane>

                    <x-tabs.pane name="licenses" :count="$asset->licenses->count()">
                        @can('view', \App\Models\License::class)
                        <x-slot:table_header>{{ trans('general.licenses') }}</x-slot:table_header>
                        @endcan

                        @can('checkin', \App\Models\License::class)
                        <x-slot:bulkactions>
                            <x-table.bulk-actions
                                name="assetLicenses"
                                action_route="{{ route('licenses.bulkcheckin.show') }}"
                                model_name="seat"
                            >
                                <option value="checkin">{{ trans('general.checkin') }}</option>
                            </x-table.bulk-actions>
                        </x-slot:bulkactions>
                        @endcan

                        @can('view', \App\Models\License::class)
                        <x-table
                            name="assetLicenses"
                            show_search="false"
                            api_url="{{ route('api.assets.licenselist', $asset) }}"
                            :presenter="\App\Presenters\LicensePresenter::dataTableLayoutSeatsCheckedOutToAssets()"
                            export_filename="export-licenses-{{ str_slug($asset->asset_tag) }}-{{ date('Y-m-d') }}"
                        />
                        @endcan
                    </x-tabs.pane>

                    <x-tabs.pane name="components" :count="$asset->components->sum('assigned_qty')">
                        <x-table.components name="assetComponents" :table_header="trans('general.components')" :presenter="\App\Presenters\ComponentPresenter::checkedOut()" :route="route('api.assets.assigned_components', $asset)"/>
                    </x-tabs.pane>

                    <x-tabs.pane name="assets" :count="$asset->assignedAssets()->AssetsForShow()->count()">
                        <x-table.assets name="assetChildAssets" :route="route('api.assets.index',['assigned_to' => $asset->id, 'assigned_type' => 'App\Models\Asset'])"/>
                    </x-tabs.pane>

                    <x-tabs.pane name="accessories" :count="$asset->assignedAccessories->count()">
                        <x-slot:table_header>
                            {{ trans('general.accessories_assigned') }}
                        </x-slot:table_header>

                        <x-table
                            name="assetAccessories"
                            buttons="accessoryButtons"
                            api_url="{{ route('api.assets.assigned_accessories', ['asset' => $asset]) }}"
                            :presenter="\App\Presenters\AssetPresenter::assignedAccessoriesDataTableLayout()"
                            export_filename="export-accessories-{{ str_slug($asset->name) }}-{{ date('Y-m-d') }}"
                        />
                    </x-tabs.pane>


                    <!-- start maintenances tab pane -->
                    <x-tabs.pane name="maintenances">
                        @can('update', \App\Models\Asset::class)
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                                <span class="text-muted" style="font-size: 12.5px;">Riwayat troubleshooting, perbaikan, dan pemeliharaan untuk perangkat ini.</span>
                                <a href="{{ route('maintenances.create', ['asset_id' => $asset->id]) }}" class="btn btn-primary btn-sm" style="border-radius: 6px; font-weight: 600;">
                                    <i class="fa-solid fa-plus fa-fw"></i> Catat Pemeliharaan
                                </a>
                            </div>
                        @endcan
                        <x-slot:bulkactions>
                            <x-table.bulk-maintenances name="assetMaintenance" />
                        </x-slot:bulkactions>
                        <x-table.maintenances
                            name="assetMaintenance"
                            :route="route('api.maintenances.index', ['asset_id' => $asset->id])"
                            export_filename="export-maintenances-{{ str_slug($asset->name) }}-{{ date('Y-m-d') }}"
                        />
                    </x-tabs.pane>
                    <!-- end maintenances tab pane -->

                    <!-- start audits tab pane -->
                    <x-tabs.pane name="audits">
                        <x-table.history name="assetAudits"
                            :table_header="trans('general.audits')"
                            :model="$asset"
                            :route="route('api.activity.index', ['item_id' => $asset->id, 'item_type' => 'asset', 'action_type' => 'audit'])"
                            :hide_fields="['id','action_type', 'item', 'changed', 'target','quantity','changed','serial','signature_file','log_meta','order_number']"
                            :extra_columns="$audit_custom_field_columns"
                        />
                    </x-tabs.pane>
                    <!-- end audits tab pane -->

                    <!-- start notes tab pane -->
                    <x-tabs.pane name="notes">
                        <x-table.history name="assetNotes"
                            :table_header="trans('general.notes')"
                            :model="$asset" :route="route('api.activity.index', ['item_id' => $asset->id, 'item_type' => 'asset', 'action_type' => 'note added'])"
                            :hide_fields="['id','action_type', 'item', 'changed', 'target','file','file_download','quantity','changed','serial','signature_file','log_meta','order_number']"
                        />
                    </x-tabs.pane>
                    <!-- end audits tab pane -->


                    <x-tabs.pane name="files">
                        <x-table.files object_type="assets" :object="$asset"/>
                    </x-tabs.pane>

                    <x-tabs.pane name="model-files">
                        <x-table.files :table_header="trans('general.additional_files')" object_type="models" :object="$asset->model"/>
                    </x-tabs.pane>

                    <!-- start history tab pane -->
                    <x-tabs.pane name="history">
                        <!-- Unified Chronological Timeline (Troubleshooting, Maintenance, Lokasi, Pengguna, Perubahan Info) -->
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #e2e8f0;">
                            <div>
                                <strong style="font-size: 14px; color: #1e293b;">Timeline Riwayat Aset Terpadu</strong>
                                <div class="text-muted" style="font-size: 12px;">Gabungan riwayat troubleshooting, maintenance, perubahan lokasi, pengguna, dan konfigurasi</div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <select id="itamTimelineFilter" class="form-control input-sm" style="width: 230px; border-radius: 6px;">
                                    <option value="all">Semua Aktivitas ({{ ($unifiedTimeline ?? collect())->count() }})</option>
                                    <option value="maintenance">Troubleshooting &amp; Maintenance</option>
                                    <option value="assignment">Pengguna &amp; Lokasi</option>
                                    <option value="info">Perubahan Info &amp; Konfigurasi</option>
                                </select>
                                <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#rawAssetHistoryTable" style="border-radius: 6px;" title="Tampilkan tabel log lengkap untuk export">
                                    <i class="fa-solid fa-table"></i>
                                </button>
                            </div>
                        </div>

                        @if(($unifiedTimeline ?? collect())->isEmpty())
                            <p class="text-muted text-center" style="padding: 24px 0;">Belum ada riwayat aktivitas untuk perangkat ini.</p>
                        @else
                            <div id="itamTimelineList" style="position: relative; padding-left: 22px; border-left: 2px solid #e2e8f0; margin-left: 8px; margin-bottom: 18px;">
                                @foreach($unifiedTimeline as $ev)
                                    <div class="itam-timeline-entry" data-category="{{ $ev['category'] }}" style="position: relative; margin-bottom: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px;">
                                        <span style="position: absolute; left: -31px; top: 12px; width: 16px; height: 16px; border-radius: 50%; background: #ffffff; border: 2px solid #0284c7; display: flex; align-items: center; justify-content: center;"></span>
                                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 6px;">
                                            <div>
                                                <span class="label {{ $ev['badge_class'] }}" style="border-radius: 10px; padding: 2px 8px; margin-right: 6px;">
                                                    <i class="fa-solid {{ $ev['icon'] }} fa-fw"></i>
                                                </span>
                                                <strong style="font-size: 13px; color: #0f172a;">{{ $ev['title'] }}</strong>
                                                @if(!empty($ev['target']))
                                                    <span class="text-muted" style="font-size: 12px;"> — {{ $ev['target'] }}</span>
                                                @endif
                                            </div>
                                            <span class="text-muted" style="font-size: 11px;">
                                                {{ $ev['date'] ? Helper::getFormattedDateObject($ev['date'], 'datetime', false) : '-' }}
                                            </span>
                                        </div>
                                        @if(!empty($ev['note']))
                                            <div style="font-size: 12px; color: #334155; margin-top: 6px;">{{ $ev['note'] }}</div>
                                        @endif
                                        @if(!empty($ev['changes']))
                                            <div style="margin-top: 6px; display: flex; flex-wrap: wrap; gap: 4px;">
                                                @foreach($ev['changes'] as $chg)
                                                    <span style="font-size: 11px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 5px; padding: 2px 7px; color: #475569;">{{ $chg }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                        <div class="text-muted" style="font-size: 11px; margin-top: 5px;">
                                            <i class="fa-regular fa-user fa-fw"></i> {{ $ev['actor'] }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="collapse" id="rawAssetHistoryTable" style="margin-top: 12px;">
                            <x-table.history name="assetHistory"
                                :model="$asset"
                                :route="route('api.assets.history', $asset)"
                                :hide_fields="['order_number']"
                            />
                        </div>
                    </x-tabs.pane>
                    <!-- end history tab pane -->


                </x-slot:tabpanes>

            </x-tabs>

        </x-page-column>

        <x-page-column class="col-md-3">
            <x-box class="side-box expanded">
                <x-info-panel :infoPanelObj="$asset" img_path="{{ app('assets_upload_url') }}">
                    <x-slot:buttons>

                        @if (!$asset->assignedTo)
                        <x-button.checkout permission="checkout" :item="$asset" :route="route('hardware.checkout.create', $asset->id)"/>
                        @endif

                        @if (!$asset->hasOrphanedAssignment())
                            <x-button.checkin permission="checkin" :item="$asset" :route="route('hardware.checkin.create', $asset->id)"/>
                        @endif

                        @php
                            $qrHolder = trim(collect([$asset->name, $asset->assignedTo?->present()->fullName])->filter()->implode(' - '));
                            $qrQuery = http_build_query(array_filter([
                                'asset_tag' => $asset->asset_tag,
                                'category' => $asset->model?->category?->name,
                                'department' => $asset->effectiveDepartment()?->name,
                                'location' => ($asset->location ?? $asset->defaultLoc)?->name,
                                'holder' => $qrHolder,
                            ]));
                            $brandModel = trim(collect([$asset->model?->manufacturer?->name, $asset->model?->name])->filter()->implode(' '));
                            $bastQuery = http_build_query(array_filter([
                                'from_asset' => '1',
                                'asset_tag' => $asset->asset_tag,
                                'device' => $asset->model?->category?->name ?: $asset->name,
                                'brand_model' => $brandModel ?: $asset->name,
                                'serial' => trim(collect([$asset->serial, $asset->asset_tag])->filter()->implode(' / ')),
                                'holder' => $asset->assignedTo?->present()->fullName,
                                'department' => $asset->effectiveDepartment()?->name,
                                'location' => ($asset->location ?? $asset->defaultLoc)?->name,
                            ]));
                        @endphp

                        <x-button.edit :item="$asset" :route="route('hardware.edit', $asset->id)"/>
                        @can('update', \App\Models\Asset::class)
                            <a href="{{ route('maintenances.create', ['asset_id' => $asset->id]) }}" class="btn btn-default btn-sm btn-social btn-block hidden-print" style="margin-bottom: 5px;">
                                <i class="fa-solid fa-wrench" aria-hidden="true"></i>
                                Catat Pemeliharaan
                            </a>
                        @endcan
                        <x-button.clone :item="$asset" :route="route('clone/hardware', $asset->id)"/>
                        <x-button.note :item="$asset" :route="route('hardware.show', $asset->id)"/>
                        <x-button.audit :item="$asset" :route="route('asset.audit.create', $asset->id)"/>
                        <a href="{{ route('tools.generator') . ($qrQuery ? '?' . $qrQuery : '') }}" class="btn btn-default btn-sm btn-social btn-block hidden-print" style="margin-bottom: 5px;">
                            <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                            Cetak Stiker QR
                        </a>
                        <a href="{{ route('tools.bast.editor') . ($bastQuery ? '?' . $bastQuery : '') }}" class="btn btn-default btn-sm btn-social btn-block hidden-print" style="margin-bottom: 5px;">
                            <i class="fa-solid fa-file-contract" aria-hidden="true"></i>
                            Buat BAST
                        </a>
                        <button type="button" onclick="window.print()" class="btn btn-default btn-sm btn-social btn-block hidden-print" style="margin-bottom: 5px;">
                            <i class="fa-solid fa-print" aria-hidden="true"></i>
                            Cetak Profil Aset
                        </button>
                        <x-button.delete :item="$asset"/>
                        <x-button.restore :item="$asset" :route="route('restore/hardware', ['asset' => $asset->id])"/>
                    </x-slot:buttons>
                </x-info-panel>
            </x-box>

        </x-page-column>

    </x-container>


    @section('moar_scripts')
        @can('files', $asset)
            <x-modals.upload-file item-type="asset" :item-id="$asset->id" />
        @endcan
        @can('update', $asset)
        <x-modals.add-note type="asset" :id="$asset->id" />
    @endcan
        @include ('partials.bootstrap-table')
        <x-modals.maintenance-complete />
        <script nonce="{{ csrf_token() }}">
            (function () {
                var sel = document.getElementById('itamTimelineFilter');
                if (!sel) return;
                sel.addEventListener('change', function () {
                    var val = sel.value;
                    var rows = document.querySelectorAll('#itamTimelineList .itam-timeline-entry');
                    rows.forEach(function (el) {
                        el.style.display = (val === 'all' || el.getAttribute('data-category') === val) ? 'block' : 'none';
                    });
                });
            })();
        </script>
    @endsection

@stop
