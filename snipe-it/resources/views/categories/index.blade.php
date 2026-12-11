@extends('layouts/default')

{{-- Page title --}}
@section('title')
{{ trans('general.categories') }}
@parent
@stop

@section('header_right')
    <div style="display: inline-flex; gap: 6px; align-items: center;">
        <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#requestCategoryModal" style="border-radius: 6px; font-weight: 600;">
            <i class="fa-solid fa-paper-plane fa-fw text-primary"></i> Ajukan Kategori Baru
        </button>
        @can('create', \App\Models\Category::class)
            <a href="{{ route('categories.create') }}" class="btn btn-primary btn-sm" style="border-radius: 6px; font-weight: 600;">
                <i class="fa-solid fa-plus fa-fw"></i> Tambah Kategori
            </a>
        @endcan
    </div>
@stop

{{-- Page content --}}
@section('content')
    <x-container>
        <div class="col-md-12">
            <!-- Minimalist 2-Tab Navigation: Master Kategori & Pengajuan Kategori -->
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 6px 10px; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                <ul class="nav nav-pills" id="categoryTabs" style="display: flex; gap: 4px; margin: 0;">
                    <li class="active">
                        <a href="#master-categories" data-toggle="tab" style="border-radius: 7px; padding: 6px 14px; font-weight: 600;">
                            <i class="fa-solid fa-tags fa-fw" style="margin-right: 4px;"></i> Master Kategori
                        </a>
                    </li>
                    <li>
                        <a href="#requests" data-toggle="tab" style="border-radius: 7px; padding: 6px 14px; font-weight: 600;">
                            <i class="fa-solid fa-inbox fa-fw" style="margin-right: 4px;"></i> Pengajuan Kategori
                            @if(($pendingCount ?? 0) > 0)
                                <span class="badge" style="background: #f59e0b; color: #fff; margin-left: 5px;">{{ $pendingCount }}</span>
                            @endif
                        </a>
                    </li>
                </ul>
                <span class="text-muted" style="font-size: 12px; padding-right: 6px;">
                    Kategori baru yang diajukan perlu ditinjau sebelum menjadi master data resmi.
                </span>
            </div>

            <div class="tab-content">
                <!-- TAB 1: Master Kategori Resmi -->
                <div class="tab-pane active" id="master-categories">
                    <x-box name="category" sr_only_title>
                        <x-slot:table_header>{{ trans('general.categories') }}</x-slot:table_header>

                        <x-slot:bulkactions>
                            <x-table.bulk-categories />
                        </x-slot:bulkactions>

                        <x-table
                            name="category"
                            buttons="categoryButtons"
                            fixed_right_number="1"
                            fixed_number="1"
                            show_advanced_search="true"
                            api_url="{{ route('api.categories.index') }}"
                            :presenter="\App\Presenters\CategoryPresenter::dataTableLayout()"
                            export_filename="export-categories-{{ date('Y-m-d') }}"
                        />
                    </x-box>
                    <x-shiftclick/>
                </div>

                <!-- TAB 2: Pengajuan & Peninjauan Kategori -->
                <div class="tab-pane" id="requests">
                    <div class="box box-default" style="border-radius: 10px; border: 1px solid #e2e8f0;">
                        <div class="box-header with-border" style="padding: 14px 18px; display: flex; align-items: center; justify-content: space-between;">
                            <h3 class="box-title" style="font-weight: 700; font-size: 15px;">
                                Daftar Pengajuan Kategori Baru
                            </h3>
                            <button type="button" class="btn btn-primary btn-xs" data-toggle="modal" data-target="#requestCategoryModal" style="border-radius: 6px; padding: 5px 12px; font-weight: 600;">
                                <i class="fa-solid fa-plus fa-fw"></i> Ajukan Kategori
                            </button>
                        </div>
                        <div class="box-body table-responsive" style="padding: 0;">
                            @if(($pendingCategories ?? collect())->isEmpty())
                                <div class="text-center text-muted" style="padding: 40px 20px;">
                                    <i class="fa-regular fa-circle-check fa-2x" style="color: #94a3b8; margin-bottom: 8px;"></i>
                                    <p style="margin: 0; font-size: 13px;">Belum ada pengajuan kategori baru yang menunggu peninjauan.</p>
                                </div>
                            @else
                                <table class="table table-hover" style="margin-bottom: 0;">
                                    <thead>
                                        <tr style="background: #f8fafc;">
                                            <th>Nama Kategori</th>
                                            <th>Jenis</th>
                                            <th>Atribut Default</th>
                                            <th>Diajukan Oleh</th>
                                            <th>Catatan</th>
                                            <th>Status</th>
                                            <th class="text-right">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pendingCategories as $reqCat)
                                            <tr>
                                                <td style="font-weight: 600;">{{ $reqCat->name }}</td>
                                                <td>{{ \App\Helpers\Helper::categoryTypeList($reqCat->category_type) }}</td>
                                                <td>{{ $reqCat->defaultFieldset?->name ?? '-' }}</td>
                                                <td>
                                                    {{ $reqCat->requester?->display_name ?? '-' }}
                                                    <div class="text-muted" style="font-size: 11px;">
                                                        {{ $reqCat->created_at?->format('d M Y H:i') }}
                                                    </div>
                                                </td>
                                                <td style="max-width: 240px;">
                                                    {{ $reqCat->notes ?: '-' }}
                                                    @if($reqCat->approval_status === 'rejected' && $reqCat->review_notes)
                                                        <div class="text-danger" style="font-size: 11px; margin-top: 3px;">
                                                            <strong>Alasan ditolak:</strong> {{ $reqCat->review_notes }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($reqCat->approval_status === 'pending')
                                                        <span class="label label-warning" style="border-radius: 10px; padding: 3px 8px;">Menunggu Tinjauan</span>
                                                    @else
                                                        <span class="label label-danger" style="border-radius: 10px; padding: 3px 8px;">Ditolak</span>
                                                    @endif
                                                </td>
                                                <td class="text-right" style="white-space: nowrap;">
                                                    @can('update', \App\Models\Category::class)
                                                        @if($reqCat->approval_status === 'pending')
                                                            <form action="{{ route('categories.approve', $reqCat->id) }}" method="POST" style="display: inline;">
                                                                @csrf
                                                                <button type="submit" class="btn btn-success btn-xs" style="border-radius: 5px; font-weight: 600;" onclick="return confirm('Setujui kategori {{ e($reqCat->name) }} menjadi master data resmi?')">
                                                                    <i class="fa-solid fa-check"></i> Setujui
                                                                </button>
                                                            </form>
                                                            <button type="button" class="btn btn-danger btn-xs js-open-reject-modal"
                                                                style="border-radius: 5px; font-weight: 600;"
                                                                data-action="{{ route('categories.reject', $reqCat->id) }}"
                                                                data-name="{{ $reqCat->name }}">
                                                                <i class="fa-solid fa-xmark"></i> Tolak
                                                            </button>
                                                        @else
                                                            <form action="{{ route('categories.approve', $reqCat->id) }}" method="POST" style="display: inline;">
                                                                @csrf
                                                                <button type="submit" class="btn btn-default btn-xs" style="border-radius: 5px;" title="Setujui ulang">
                                                                    <i class="fa-solid fa-rotate-right"></i> Setujui
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @endcan
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-container>

    <!-- Modal: Ajukan Kategori Baru -->
    <div class="modal fade" id="requestCategoryModal" tabindex="-1" role="dialog" aria-labelledby="requestCategoryModalLabel">
        <div class="modal-dialog" role="document">
            <form method="POST" action="{{ route('categories.request.store') }}" class="modal-content" style="border-radius: 10px; overflow: hidden;">
                @csrf
                <div class="modal-header" style="background: #f8fafc;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="requestCategoryModalLabel" style="font-weight: 700;">
                        <i class="fa-solid fa-paper-plane text-primary" style="margin-right: 6px;"></i> Ajukan Kategori Baru
                    </h4>
                </div>
                <div class="modal-body">
                    <p class="text-muted" style="font-size: 12px; margin-bottom: 14px;">
                        Kategori yang diajukan akan masuk ke antrean peninjauan terlebih dahulu sebelum resmi aktif di daftar master kategori.
                    </p>
                    <div class="form-group">
                        <label for="req_cat_name">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="req_cat_name" class="form-control" placeholder="Contoh: Access Point, CCTV Outdoor, UPS Rackmount" required maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="req_cat_type">Jenis Kategori <span class="text-danger">*</span></label>
                        <select name="category_type" id="req_cat_type" class="form-control" required>
                            @foreach(($category_types ?? ['asset' => 'Asset']) as $typeKey => $typeLabel)
                                @if($typeKey !== '')
                                    <option value="{{ $typeKey }}" {{ $typeKey === 'asset' ? 'selected' : '' }}>{{ $typeLabel }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="req_cat_fieldset">Usulan Atribut Tambahan (Fieldset)</label>
                        <select name="default_fieldset_id" id="req_cat_fieldset" class="form-control">
                            @foreach(($fieldset_list ?? ['' => 'Tidak Ada']) as $fsId => $fsName)
                                <option value="{{ $fsId }}">{{ $fsName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="req_cat_notes">Alasan / Keterangan Kebutuhan</label>
                        <textarea name="notes" id="req_cat_notes" class="form-control" rows="3" placeholder="Jelaskan singkat perangkat apa yang akan masuk kategori ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="background: #f8fafc;">
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm" style="font-weight: 600;">Kirim Pengajuan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Tolak Pengajuan Kategori -->
    <div class="modal fade" id="rejectCategoryModal" tabindex="-1" role="dialog" aria-labelledby="rejectCategoryModalLabel">
        <div class="modal-dialog modal-sm" role="document">
            <form method="POST" id="rejectCategoryForm" action="" class="modal-content" style="border-radius: 10px; overflow: hidden;">
                @csrf
                <div class="modal-header" style="background: #fef2f2;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title text-danger" id="rejectCategoryModalLabel" style="font-weight: 700; font-size: 15px;">Tolak Pengajuan</h4>
                </div>
                <div class="modal-body">
                    <p style="font-size: 12px;">Tolak pengajuan kategori <strong id="rejectCategoryName"></strong>?</p>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="review_notes" style="font-size: 12px;">Catatan Peninjauan (Opsional)</label>
                        <textarea name="review_notes" id="review_notes" class="form-control input-sm" rows="3" placeholder="Misal: Sudah tercakup dalam kategori Perangkat Jaringan"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default btn-xs" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-xs" style="font-weight: 600;">Konfirmasi Tolak</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden form for 1-click toggle active/inactive from table actions -->
    <form id="toggleCategoryActiveForm" method="POST" action="" style="display: none;">
        @csrf
    </form>
@stop

@section('moar_scripts')
  @include ('partials.bootstrap-table',
      ['exportFile' => 'category-export',
      'search' => true,
      'columns' => \App\Presenters\CategoryPresenter::dataTableLayout()
  ])

<x-table.advanced-search
    tableId="categoryListingTable"
    :model="\App\Models\Category::class"
/>

<script nonce="{{ csrf_token() }}">
    // Enhance categoriesActionsFormatter with a clean 1-click Aktifkan / Nonaktifkan toggle
    (function () {
        var originalFormatter = window.categoriesActionsFormatter;
        window.categoriesActionsFormatter = function (value, row) {
            var html = typeof originalFormatter === 'function' ? originalFormatter(value, row) : '';
            if (row && row.available_actions && row.available_actions.update && row.toggle_active_url) {
                var isActive = !!row.is_active;
                var btnClass = isActive ? 'btn-default' : 'btn-success';
                var iconClass = isActive ? 'fa-toggle-on text-success' : 'fa-toggle-off';
                var titleText = isActive ? 'Nonaktifkan kategori' : 'Aktifkan kategori';
                var toggleBtn = '<button type="button" class="btn btn-sm ' + btnClass + ' js-toggle-cat-active" ' +
                    'data-url="' + row.toggle_active_url + '" ' +
                    'data-tooltip="true" title="' + titleText + '" style="margin-right: 4px;">' +
                    '<i class="fa-solid ' + iconClass + '" aria-hidden="true"></i>' +
                    '<span class="sr-only">' + titleText + '</span></button>';
                return toggleBtn + html;
            }
            return html;
        };

        $(document).on('click', '.js-toggle-cat-active', function () {
            var url = $(this).data('url');
            var form = document.getElementById('toggleCategoryActiveForm');
            if (form && url) {
                form.action = url;
                form.submit();
            }
        });

        $(document).on('click', '.js-open-reject-modal', function () {
            $('#rejectCategoryForm').attr('action', $(this).data('action'));
            $('#rejectCategoryName').text($(this).data('name'));
            $('#review_notes').val('');
            $('#rejectCategoryModal').modal('show');
        });

        // Open #requests tab automatically if URL hash is #requests
        if (window.location.hash === '#requests') {
            $('#categoryTabs a[href="#requests"]').tab('show');
        }
    })();
</script>
@stop
