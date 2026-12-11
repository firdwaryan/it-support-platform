@extends('layouts/default')

{{-- Page title --}}
@section('title')
    Direktori Remote &amp; Ekstensi
    @parent
@stop

{{-- Page content --}}
@section('content')
    <style>
        .dir-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        [data-theme="dark"] .dir-card {
            background: #1e293b;
            border-color: #334155;
            box-shadow: none;
        }
        .dir-card-head {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            background: #f8fafc;
        }
        [data-theme="dark"] .dir-card-head {
            background: #0f172a;
            border-bottom-color: #334155;
        }
        .dir-card-sub {
            margin: 0;
            font-size: 13px;
            color: #64748b;
        }
        [data-theme="dark"] .dir-card-sub {
            color: #94a3b8;
        }
        .dir-count-pill {
            display: inline-block;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            background: #e2e8f0;
            border-radius: 999px;
        }
        [data-theme="dark"] .dir-count-pill {
            color: #e2e8f0;
            background: #334155;
        }

        .dir-card-body {
            padding: 18px 20px;
        }
        .dir-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 18px;
        }
        .dir-search-wrap {
            position: relative;
            flex: 2 1 280px;
            min-width: 220px;
        }
        .dir-search-icon {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 13px;
            pointer-events: none;
        }
        .dir-input,
        .dir-select {
            height: 36px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            padding: 6px 12px;
            width: 100%;
            outline: none;
        }
        .dir-input {
            padding-left: 34px;
        }
        .dir-input:focus,
        .dir-select:focus {
            border-color: #3b82f6;
        }
        [data-theme="dark"] .dir-input,
        [data-theme="dark"] .dir-select {
            background: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }
        .dir-filter-item {
            flex: 1 1 175px;
            min-width: 165px;
        }
        .dir-filter-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .dir-btn-primary {
            height: 36px;
            padding: 0 16px;
            border: 0;
            border-radius: 8px;
            background: #1e293b;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .dir-btn-primary:hover {
            background: #0f172a;
        }
        .dir-btn-reset {
            height: 36px;
            padding: 0 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            color: #475569;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
        }
        .dir-btn-reset:hover {
            background: #f8fafc;
            color: #0f172a;
        }

        .dir-empty {
            padding: 36px 20px;
            text-align: center;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            color: #475569;
        }
        [data-theme="dark"] .dir-empty {
            background: #0f172a;
            border-color: #334155;
            color: #94a3b8;
        }
        .dir-empty-icon {
            font-size: 24px;
            color: #94a3b8;
            margin-bottom: 8px;
        }
        .dir-empty-title {
            font-size: 14px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 4px;
        }
        [data-theme="dark"] .dir-empty-title {
            color: #f8fafc;
        }
        .dir-empty-desc {
            font-size: 13px;
            margin: 0;
        }

        .dir-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .dir-table th {
            text-align: left;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #64748b;
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        .dir-table td {
            padding: 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
            font-size: 13px;
        }
        .dir-table tr:last-child td {
            border-bottom: none;
        }
        .dir-table tr:hover td {
            background: #f8fafc;
        }
        [data-theme="dark"] .dir-table th {
            background: #0f172a;
            border-bottom-color: #334155;
            color: #94a3b8;
        }
        [data-theme="dark"] .dir-table td {
            border-bottom-color: #334155;
        }
        [data-theme="dark"] .dir-table tr:hover td {
            background: rgba(15, 23, 42, 0.5);
        }
        .dir-copy-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            align-items: center;
        }
        .dir-pill-btn {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .dir-pill-btn:hover {
            background: #e2e8f0;
        }
        .dir-pill-btn.is-ext {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #1d4ed8;
            font-weight: 600;
        }
        .dir-pill-btn.is-copied {
            background: #dcfce7 !important;
            border-color: #86efac !important;
            color: #166534 !important;
        }
        @media print {
            .dir-filters,
            .dir-col-action,
            .dir-pagination,
            .hidden-print {
                display: none !important;
            }
            .dir-card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>

    <div class="dir-card">
        <div class="dir-card-head">
            <p class="dir-card-sub">
                Pencarian cepat IP Address, MAC Address, Hostname, AnyDesk, Remote IP, dan Ekstensi IP Phone perangkat aktif.
            </p>
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span class="dir-count-pill">
                    {{ number_format($assets->total()) }} perangkat tercatat
                </span>
                <div class="btn-group hidden-print">
                    <button type="button" class="dir-btn-reset dropdown-toggle" data-toggle="dropdown" aria-expanded="false" style="height: 32px; font-size: 12.5px; cursor: pointer;">
                        <i class="fa-solid fa-download" aria-hidden="true" style="margin-right: 5px;"></i> Export <span class="caret" style="margin-left: 4px;"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right" style="min-width: 170px; font-size: 12.5px;">
                        <li><a href="{{ route('directory.export-xlsx', request()->query()) }}"><i class="fa-solid fa-file-excel text-success" style="width: 16px;"></i> Excel (.xlsx)</a></li>
                        <li><a href="{{ route('directory.export-docx', request()->query()) }}"><i class="fa-solid fa-file-word text-primary" style="width: 16px;"></i> Word (.docx)</a></li>
                        <li><a href="{{ route('directory.export-csv', request()->query()) }}"><i class="fa-solid fa-file-csv text-muted" style="width: 16px;"></i> CSV (.csv)</a></li>
                        <li role="separator" class="divider"></li>
                        <li><a href="#" onclick="event.preventDefault(); window.print();"><i class="fa-solid fa-print" style="width: 16px;"></i> Cetak / Simpan PDF</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="dir-card-body">
            <form method="GET" action="{{ route('directory.index') }}" class="dir-filters">
                <div class="dir-search-wrap">
                    <i class="fa-solid fa-magnifying-glass dir-search-icon" aria-hidden="true"></i>
                    <input
                        type="text"
                        name="q"
                        value="{{ $q }}"
                        class="dir-input"
                        placeholder="Cari nama, IP, MAC, AnyDesk, Ext, hostname..."
                    >
                </div>

                <div class="dir-filter-item">
                    <select name="focus" class="dir-select">
                        <option value="">Semua Perangkat</option>
                        <option value="remote" @selected($focus === 'remote')>Siap Remote (IP / AnyDesk)</option>
                        <option value="phone" @selected($focus === 'phone')>Punya Ekstensi IP Phone</option>
                    </select>
                </div>

                <div class="dir-filter-item">
                    <select name="department" class="dir-select">
                        <option value="">Semua Departemen</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected($selectedDepartment === $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="dir-filter-item">
                    <select name="location" class="dir-select">
                        <option value="">Semua Lokasi</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected($selectedLocation === $location->id)>
                                {{ $location->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="dir-filter-actions">
                    <button type="submit" class="dir-btn-primary">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Cari
                    </button>
                    @if ($q !== '' || $selectedDepartment || $selectedLocation || $focus !== '')
                        <a href="{{ route('directory.index') }}" class="dir-btn-reset">Reset</a>
                    @endif
                </div>
            </form>

            @if ($assets->isEmpty())
                <div class="dir-empty">
                    <div class="dir-empty-icon">
                        <i class="fa-solid fa-address-book" aria-hidden="true"></i>
                    </div>
                    @if ($q !== '' || $selectedDepartment || $selectedLocation || $focus !== '')
                        <div class="dir-empty-title">Tidak ada perangkat yang cocok</div>
                        <p class="dir-empty-desc">Coba ubah kata kunci pencarian atau reset filter departemen dan lokasi.</p>
                    @else
                        <div class="dir-empty-title">Belum ada data perangkat di ITAM</div>
                        <p class="dir-empty-desc">Tambahkan aset melalui menu Assets di sidebar agar IP, MAC, AnyDesk, dan Ekstensi muncul di sini.</p>
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="dir-table">
                        <thead>
                            <tr>
                                <th>Pemegang &amp; Lokasi</th>
                                <th>Perangkat &amp; Hostname</th>
                                <th>IP, MAC &amp; Jaringan</th>
                                <th>Remote &amp; Ekstensi</th>
                                <th class="dir-col-action" style="width: 96px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assets as $asset)
                                @php
                                    $holderName = $asset->assignedTo instanceof \App\Models\User
                                        ? trim($asset->assignedTo->first_name.' '.$asset->assignedTo->last_name)
                                        : ($asset->assignedTo?->name ?? null);
                                    $displayName = $holderName ?: ($asset->name ?: ($asset->asset_tag ?: 'Aset #'.$asset->id));
                                    $hostname = $asset->_snipeit_hostname_3 ?: $asset->name;
                                    $logon = $asset->_snipeit_user_logon_7 ?? null;
                                    $ip = $asset->_snipeit_ip_address_2 ?? null;
                                    $mac = $asset->_snipeit_mac_address_1 ?? null;
                                    $anydesk = $asset->_snipeit_anydesk_id_8 ?? null;
                                    $remoteIp = $asset->_snipeit_remote_ip_rustdesk_22 ?? null;
                                    $ext = $asset->_snipeit_ekstensi_ip_phone_9 ?? null;
                                    $network = $asset->_snipeit_jaringan_koneksi_10 ?? null;
                                    $internet = $asset->_snipeit_akses_internet_11 ?? null;
                                    $avStatus = $asset->_snipeit_status_antivirus_20 ?? null;
                                    $hasNoAv = is_string($avStatus) && str_contains(strtolower($avStatus), 'no antivirus');
                                    $deptName = $asset->effectiveDepartment()?->name;
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $displayName }}</strong>
                                        @if ($avStatus)
                                            <span class="label {{ $hasNoAv ? 'label-danger' : 'label-success' }}" style="margin-left: 4px;">
                                                {{ $avStatus }}
                                            </span>
                                        @endif
                                        <div class="text-muted" style="font-size: 12px; margin-top: 3px;">
                                            {{ $deptName ?? 'Tanpa Departemen' }}
                                            &middot;
                                            {{ $asset->location?->name ?? 'Tanpa Lokasi' }}
                                        </div>
                                    </td>

                                    <td>
                                        <div class="dir-copy-wrap">
                                            @if ($hostname)
                                                <button type="button" class="dir-pill-btn js-copy-btn" data-copy-value="{{ $hostname }}" title="Salin Hostname">
                                                    <i class="fa-regular fa-copy" aria-hidden="true"></i>
                                                    <span>{{ $hostname }}</span>
                                                </button>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size: 12px; margin-top: 4px;">
                                            {{ $asset->model?->name ?? '-' }}
                                            @if ($asset->asset_tag)
                                                &middot; {{ $asset->asset_tag }}
                                            @endif
                                            @if ($logon)
                                                &middot; Logon: <code>{{ $logon }}</code>
                                            @endif
                                        </div>
                                    </td>

                                    <td>
                                        <div class="dir-copy-wrap">
                                            @if ($ip)
                                                <button type="button" class="dir-pill-btn js-copy-btn" data-copy-value="{{ $ip }}" title="Salin IP Address">
                                                    <i class="fa-regular fa-copy" aria-hidden="true"></i> IP: {{ $ip }}
                                                </button>
                                            @endif
                                            @if ($mac)
                                                <button type="button" class="dir-pill-btn js-copy-btn" data-copy-value="{{ $mac }}" title="Salin MAC Address">
                                                    <i class="fa-regular fa-copy" aria-hidden="true"></i> MAC: {{ $mac }}
                                                </button>
                                            @endif
                                            @if (! $ip && ! $mac)
                                                <span class="text-muted">-</span>
                                            @endif
                                        </div>
                                        @if ($network || $internet)
                                            <div class="text-muted" style="font-size: 12px; margin-top: 4px;">
                                                {{ $network }}@if ($network && $internet) &middot; @endif@if ($internet) Internet: {{ $internet }}@endif
                                            </div>
                                        @endif
                                    </td>

                                    <td>
                                        <div class="dir-copy-wrap">
                                            @if ($anydesk)
                                                <button type="button" class="dir-pill-btn js-copy-btn" data-copy-value="{{ $anydesk }}" title="Salin AnyDesk ID">
                                                    <i class="fa-regular fa-copy" aria-hidden="true"></i> AnyDesk: {{ $anydesk }}
                                                </button>
                                            @endif
                                            @if ($remoteIp)
                                                <button type="button" class="dir-pill-btn js-copy-btn" data-copy-value="{{ $remoteIp }}" title="Salin Remote IP / RustDesk">
                                                    <i class="fa-regular fa-copy" aria-hidden="true"></i> Remote: {{ $remoteIp }}
                                                </button>
                                            @endif
                                            @if ($ext)
                                                <button type="button" class="dir-pill-btn is-ext js-copy-btn" data-copy-value="{{ $ext }}" title="Salin Ekstensi IP Phone">
                                                    <i class="fa-solid fa-phone" aria-hidden="true"></i> Ext: {{ $ext }}
                                                </button>
                                            @endif
                                            @if (! $anydesk && ! $remoteIp && ! $ext)
                                                <span class="text-muted">-</span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="dir-col-action">
                                        <div style="display: flex; gap: 4px;">
                                            <a href="{{ route('hardware.show', $asset->id) }}" class="btn btn-xs btn-default" title="Detail Aset">
                                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                            </a>
                                            @can('update', $asset)
                                                <a href="{{ route('hardware.edit', $asset->id) }}" class="btn btn-xs btn-warning" title="Edit Aset">
                                                    <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                                </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="text-right dir-pagination" style="margin-top: 8px;">
                    {{ $assets->links() }}
                </div>
            @endif
        </div>
    </div>
@stop

@section('moar_scripts')
    <script>
        (function () {
            document.querySelectorAll('.js-copy-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var value = btn.getAttribute('data-copy-value') || '';
                    if (!value) return;

                    var onCopied = function () {
                        var originalHtml = btn.innerHTML;
                        btn.classList.add('is-copied');
                        btn.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i> Tersalin';
                        setTimeout(function () {
                            btn.classList.remove('is-copied');
                            btn.innerHTML = originalHtml;
                        }, 1200);
                    };

                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(value).then(onCopied).catch(function () {});
                    } else {
                        var tmp = document.createElement('textarea');
                        tmp.value = value;
                        document.body.appendChild(tmp);
                        tmp.select();
                        try { document.execCommand('copy'); onCopied(); } catch (e) {}
                        document.body.removeChild(tmp);
                    }
                });
            });
        })();
    </script>
@stop
