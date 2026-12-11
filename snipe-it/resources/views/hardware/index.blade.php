@extends('layouts/default')

@section('title0')

  @php
      $requestStatusType = request()->input('status_type');
      $requestOrderNumber = request()->input('order_number');
      $requestCompanyId = request()->input('company_id');
      $requestStatusTypeId = request()->input('status_id');
      $requestCategoryId = request()->input('category_id');
      $requestDepartmentId = request()->input('department_id');
      $requestLocationId = request()->input('location_id');
      $requestPastEol = request()->boolean('past_eol');
  @endphp

  @if (is_scalar($requestCompanyId) && ($company instanceof \App\Models\Company))
    {{ $company->name }}
  @endif



  @if ($requestStatusType)
      @if ($requestStatusType=='Pending')
    {{ trans('general.pending') }}
      @elseif ($requestStatusType=='RTD')
    {{ trans('general.ready_to_deploy') }}
      @elseif ($requestStatusType=='Deployed')
    {{ trans('general.deployed') }}
      @elseif ($requestStatusType=='Undeployable')
    {{ trans('general.undeployable') }}
      @elseif ($requestStatusType=='Deployable')
    {{ trans('general.deployed') }}
      @elseif ($requestStatusType=='Requestable')
    {{ trans('admin/hardware/general.requestable') }}
      @elseif ($requestStatusType=='Archived')
    {{ trans('general.archived') }}
      @elseif ($requestStatusType=='Deleted')
    {{ ucfirst(trans('general.deleted')) }}
      @elseif ($requestStatusType=='byod')
    {{ strtoupper(trans('general.byod')) }}
  @endif
@else
{{ trans('general.all') }}
@endif
{{ trans('general.assets') }}

  @if (Request::has('order_number') && is_scalar($requestOrderNumber))
    : Order #{{ strval($requestOrderNumber) }}
  @endif
@stop

{{-- Page title --}}
@section('title')
@yield('title0')  @parent
@stop

@section('header_right')
    @can('create', \App\Models\Asset::class)
        <div style="display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <form method="POST" action="{{ route('tools.smart-import.analyze') }}" enctype="multipart/form-data" style="display: inline-flex; margin: 0;">
                @csrf
                <label class="btn btn-default btn-sm" style="margin: 0; cursor: pointer;" title="Unggah Excel (.xlsx), Word (.docx), atau CSV">
                    <i class="fa-solid fa-file-import" aria-hidden="true"></i> Impor (.xlsx / .docx / .csv)
                    <input type="file" name="csv_file" accept=".xlsx,.docx,.csv,.txt" style="display: none;" onchange="if (this.files.length) this.form.submit();">
                </label>
            </form>
            <a href="{{ route('tools.smart-import.index') }}" class="btn btn-default btn-sm" title="Tempel tabel dari PDF / Word / Excel">
                <i class="fa-solid fa-paste" aria-hidden="true"></i> Tempel Tabel
            </a>
        </div>
    @endcan
@stop


{{-- Page content --}}
@section('content')
    @include('partials.inventory-tabs')
    <x-container>
        <x-box name="assets" sr_only_title>
            <x-table.assets
                name="assets"
                :route="route('api.assets.index', array(
                    'status_type' => is_scalar($requestStatusType) ? $requestStatusType : null,
                    'order_number' => is_scalar($requestOrderNumber) ? strval($requestOrderNumber) : null,
                    'company_id' => is_scalar($requestCompanyId) ? $requestCompanyId : null,
                    'status_id' => is_scalar($requestStatusTypeId) ? $requestStatusTypeId : null,
                    'category_id' => is_scalar($requestCategoryId) ? $requestCategoryId : null,
                    'department_id' => is_scalar($requestDepartmentId) ? $requestDepartmentId : null,
                    'location_id' => is_scalar($requestLocationId) ? $requestLocationId : null,
                    'past_eol' => $requestPastEol ? 1 : null,
                ))"
                :status_type="is_scalar($requestStatusType) ? $requestStatusType : null"
            />
        </x-box>
    </x-container>
@stop

@section('moar_scripts')
@include('partials.bootstrap-table')

<x-table.advanced-search
    tableId="assetsListingTable"
    :model="\App\Models\Asset::class"
/>
@stop
