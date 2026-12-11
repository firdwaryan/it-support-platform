@extends('layouts/default')

@section('title')
    BAST (Serah Terima Aset)
    @parent
@stop

@section('content')
    <style>
        .bast-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        [data-theme="dark"] .bast-card {
            background: #1e293b;
            border-color: #334155;
            box-shadow: none;
        }
        .bast-card-head {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        [data-theme="dark"] .bast-card-head {
            background: #0f172a;
            border-bottom-color: #334155;
        }
        .bast-head-sub {
            margin: 0;
            font-size: 13px;
            color: #64748b;
        }
        [data-theme="dark"] .bast-head-sub {
            color: #94a3b8;
        }
        .bast-head-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .bast-count-pill {
            display: inline-block;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            background: #e2e8f0;
            border-radius: 999px;
        }
        [data-theme="dark"] .bast-count-pill {
            color: #e2e8f0;
            background: #334155;
        }
        .bast-btn {
            height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none !important;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .bast-btn-primary {
            background: #1e293b;
            color: #ffffff !important;
        }
        .bast-btn-primary:hover {
            background: #0f172a;
        }
        .bast-btn-secondary {
            background: #ffffff;
            border-color: #cbd5e1;
            color: #334155 !important;
        }
        .bast-btn-secondary:hover {
            background: #f1f5f9;
        }
        [data-theme="dark"] .bast-btn-secondary {
            background: #1e293b;
            border-color: #334155;
            color: #e2e8f0 !important;
        }

        .bast-card-body {
            padding: 18px 20px;
        }
        .bast-search-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 18px;
        }
        .bast-search-wrap {
            position: relative;
            flex: 1 1 300px;
            max-width: 480px;
        }
        .bast-search-icon {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 13px;
            pointer-events: none;
        }
        .bast-input {
            width: 100%;
            height: 36px;
            padding: 6px 12px 6px 34px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            outline: none;
        }
        .bast-input:focus {
            border-color: #3b82f6;
        }
        [data-theme="dark"] .bast-input {
            background: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }

        .bast-empty {
            padding: 36px 20px;
            text-align: center;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            color: #475569;
        }
        [data-theme="dark"] .bast-empty {
            background: #0f172a;
            border-color: #334155;
            color: #94a3b8;
        }
        .bast-empty-icon {
            font-size: 24px;
            color: #94a3b8;
            margin-bottom: 8px;
        }
        .bast-empty-title {
            font-size: 14px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 4px;
        }
        [data-theme="dark"] .bast-empty-title {
            color: #f8fafc;
        }
        .bast-empty-desc {
            font-size: 13px;
            margin: 0;
        }

        .bast-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .bast-table th {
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
        .bast-table td {
            padding: 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
            font-size: 13px;
        }
        .bast-table tr:last-child td {
            border-bottom: none;
        }
        .bast-table tr:hover td {
            background: #f8fafc;
        }
        [data-theme="dark"] .bast-table th {
            background: #0f172a;
            border-bottom-color: #334155;
            color: #94a3b8;
        }
        [data-theme="dark"] .bast-table td {
            border-bottom-color: #334155;
        }
        [data-theme="dark"] .bast-table tr:hover td {
            background: rgba(15, 23, 42, 0.5);
        }
        .bast-actions {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }
        @media print {
            .bast-search-row,
            .bast-head-actions,
            .bast-col-action {
                display: none !important;
            }
            .bast-card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>

    <div class="bast-card">
        <div class="bast-card-head">
            <div>
                <p class="bast-head-sub">
                    Catatan serah terima perangkat IT kepada karyawan beserta cetak lembar Berita Acara Serah Terima (A4).
                </p>
            </div>
            <div class="bast-head-actions">
                <span class="bast-count-pill">
                    {{ number_format($handovers->total()) }} dokumen
                </span>
                @can('create', \App\Models\Asset::class)
                    <a href="{{ route('tools.bast.create') }}" class="bast-btn bast-btn-primary">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah BAST
                    </a>
                @endcan
                <div class="btn-group">
                    <button type="button" class="bast-btn bast-btn-secondary dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                        <i class="fa-solid fa-download" aria-hidden="true"></i> Export <span class="caret" style="margin-left: 4px;"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right" style="min-width: 170px; font-size: 12.5px;">
                        <li><a href="{{ route('tools.bast.export-xlsx', request()->query()) }}"><i class="fa-solid fa-file-excel text-success" style="width: 16px;"></i> Excel (.xlsx)</a></li>
                        <li><a href="{{ route('tools.bast.export-docx', request()->query()) }}"><i class="fa-solid fa-file-word text-primary" style="width: 16px;"></i> Word (.docx)</a></li>
                        <li><a href="{{ route('tools.bast.export-csv', request()->query()) }}"><i class="fa-solid fa-file-csv text-muted" style="width: 16px;"></i> CSV (.csv)</a></li>
                        <li role="separator" class="divider"></li>
                        <li><a href="#" onclick="event.preventDefault(); window.print();"><i class="fa-solid fa-print" style="width: 16px;"></i> Cetak / Simpan PDF</a></li>
                    </ul>
                </div>
                <a href="{{ route('tools.bast.editor') }}" class="bast-btn bast-btn-secondary">
                    <i class="fa-solid fa-print" aria-hidden="true"></i> Cetak Surat BAST
                </a>
            </div>
        </div>

        <div class="bast-card-body">
            <form method="GET" action="{{ route('tools.bast.index') }}" class="bast-search-row">
                <div class="bast-search-wrap">
                    <i class="fa-solid fa-magnifying-glass bast-search-icon" aria-hidden="true"></i>
                    <input
                        type="text"
                        name="q"
                        value="{{ $q }}"
                        class="bast-input"
                        placeholder="Cari nomor BAST, penerima, barang, departemen, nomor PR..."
                    >
                </div>
                <button type="submit" class="bast-btn bast-btn-primary">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Cari
                </button>
                @if ($q !== '')
                    <a href="{{ route('tools.bast.index') }}" class="bast-btn bast-btn-secondary">Reset</a>
                @endif
            </form>

            @if ($handovers->isEmpty())
                <div class="bast-empty">
                    <div class="bast-empty-icon">
                        <i class="fa-solid fa-file-contract" aria-hidden="true"></i>
                    </div>
                    @if ($q !== '')
                        <div class="bast-empty-title">Tidak ada dokumen BAST yang cocok</div>
                        <p class="bast-empty-desc">Coba kata kunci lain atau reset pencarian untuk melihat seluruh riwayat serah terima.</p>
                    @else
                        <div class="bast-empty-title">Belum ada dokumen BAST tercatat</div>
                        <p class="bast-empty-desc">Klik <strong>Tambah BAST</strong> untuk mencatat serah terima aset, atau <strong>Cetak Surat BAST</strong> untuk langsung menyusun surat A4.</p>
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="bast-table">
                        <thead>
                            <tr>
                                <th>Nomor &amp; Tanggal</th>
                                <th>Penerima</th>
                                <th>Departemen &amp; Lokasi</th>
                                <th>Ringkasan Aset / Barang</th>
                                <th>Referensi PR</th>
                                <th class="bast-col-action" style="width: 170px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($handovers as $row)
                                @php
                                    $printUrl = route('tools.bast.editor', array_filter([
                                        'user' => $row->recipient_name,
                                        'dept' => $row->department_name,
                                        'model' => $row->items_summary,
                                        'notes' => $row->condition_notes,
                                    ]));
                                @endphp
                                <tr>
                                    <td>
                                        <code>{{ $row->handover_code }}</code>
                                        <div class="text-muted" style="font-size: 12px; margin-top: 3px;">
                                            {{ $row->handover_date ? \Carbon\Carbon::parse($row->handover_date)->format('d/m/Y') : '-' }}
                                        </div>
                                    </td>
                                    <td>
                                        <strong>{{ $row->recipient_name }}</strong>
                                        @if ($row->recipient_title)
                                            <div class="text-muted" style="font-size: 12px;">{{ $row->recipient_title }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $row->department_name ?? '-' }}
                                        <div class="text-muted" style="font-size: 12px;">{{ $row->location_name ?? '-' }}</div>
                                    </td>
                                    <td>
                                        {{ \Illuminate\Support\Str::limit($row->items_summary, 90) }}
                                        @if ($row->condition_notes)
                                            <div class="text-muted" style="font-size: 12px;">Catatan: {{ \Illuminate\Support\Str::limit($row->condition_notes, 60) }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($row->pr_number)
                                            <a href="{{ $toolkitUrl . '/procurement/' . $row->pr_id }}" class="label label-info">
                                                {{ $row->pr_number }}
                                            </a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="bast-col-action">
                                        <div class="bast-actions">
                                            <a href="{{ $printUrl }}" class="btn btn-xs btn-default" title="Cetak Surat BAST">
                                                <i class="fa-solid fa-print" aria-hidden="true"></i> Cetak
                                            </a>
                                            @can('update', \App\Models\Asset::class)
                                                <a href="{{ route('tools.bast.edit', $row->id) }}" class="btn btn-xs btn-warning" title="Edit BAST">
                                                    <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                                                </a>
                                            @endcan
                                            @can('delete', \App\Models\Asset::class)
                                                <form method="POST" action="{{ route('tools.bast.destroy', $row->id) }}" style="display: inline;" onsubmit="return confirm('Hapus dokumen BAST {{ $row->handover_code }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-danger" title="Hapus BAST">
                                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="text-right" style="margin-top: 8px;">
                    {{ $handovers->links() }}
                </div>
            @endif
        </div>
    </div>
@stop
