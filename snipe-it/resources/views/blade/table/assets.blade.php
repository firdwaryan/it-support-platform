@props([
    'route' => route('api.assets.index'),
    'name' => 'default',
    'fixed_right_number' => 0,
    'fixed_number' => 0,
    'table_header' => trans('general.assets'),
    'status_type' => null,
    'export_name' => null,
])

@aware(['name'])


<!-- start assets tab pane -->
@can('view', \App\Models\Asset::class)

    <x-slot:table_header>
        {{ $table_header }}
    </x-slot:table_header>

    <x-slot:bulkactions>
        <x-table.bulk-assets />
    </x-slot:bulkactions>

    <x-table
        :presenter="\App\Presenters\AssetPresenter::dataTableLayout($status_type !== 'Deleted' ? ['deleted_at'] : [])"
        :$fixed_right_number
        :$fixed_number
        show_column_search="true"
        show_advanced_search="false"
        buttons="assetButtons"
        api_url="{{ $route }}"
        export_filename="export-{{ $export_name ? str_slug($export_name).'-' : '' }}assets-{{ date('Y-m-d') }}"
    />

@endcan
<!-- end assets tab pane -->