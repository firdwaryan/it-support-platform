@extends('layouts/default')
{{-- Page title --}}
@section('title')

    @if (request('status')=='deleted')
        {{ trans('general.deleted') }}
    @elseif (request('admins')=='true')
        {{ trans('general.show_admins') }}
    @elseif (request('superadmins')=='true')
        {{ trans('general.show_superadmins') }}
    @else
        {{ trans('general.current') }}
    @endif
    {{ trans('general.users') }}
    @parent

@stop

@section('header_right')
    <div style="display: inline-flex; gap: 6px; align-items: center;">
        @if (auth()->user()?->isSuperUser() && $snipeSettings->ldap_enabled == 1)
            <a href="{{ route('ldap/user') }}" class="btn btn-default btn-sm" style="border-radius: 6px; font-weight: 600;">
                <i class="fas fa-sitemap"></i> {{ trans('general.ldap_sync') }}
            </a>
        @endif
        @can('create', \App\Models\User::class)
            <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm" style="border-radius: 6px; font-weight: 600;">
                <i class="fa-solid fa-plus" style="font-size: 11px;"></i> Tambah Pengguna
            </a>
        @endcan
    </div>
@stop

{{-- Page content --}}
@section('content')
    <x-container>
        <x-box name="users" sr_only_title>
            <x-table.users name="users" :route="route('api.users.index',
                [
                    'status' => is_scalar(request('status')) ? request('status') : null,
                    'deleted'=> (request('status')=='deleted') ? 'true' : 'false',
                    'company_id' => is_scalar(request('company_id')) ? request('company_id') : null,
                    'manager_id' => is_scalar(request('manager_id')) ? request('manager_id') : null,
                    'admins' => is_scalar(request('admins')) ? request('admins') : null,
                    'superadmins' => is_scalar(request('superadmins')) ? request('superadmins') : null,
                    'activated' => is_scalar(request('activated')) ? request('activated') : null,
                    'end_date_within' => is_scalar(request('end_date_within')) ? (int) request('end_date_within') : null,
                    'with_assignments' => request()->boolean('with_assignments') ? 1 : null,
               ])"/>
        </x-box>
    </x-container>


@stop

@section('moar_scripts')

    @include ('partials.bootstrap-table')

    <x-table.advanced-search
        tableId="usersListingTable"
        :model="\App\Models\User::class"
    />

@stop
