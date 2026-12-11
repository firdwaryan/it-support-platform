@extends('layouts/default')

@section('title')
    Impor Pintar Aset (CSV / Excel)
    @parent
@stop

@section('content')
    <style>
        .si-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            margin-bottom: 18px;
            overflow: hidden;
        }
        [data-theme="dark"] .si-card {
            background: #1e293b;
            border-color: #334155;
            box-shadow: none;
        }
        .si-card-head {
            padding: 16px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        [data-theme="dark"] .si-card-head {
            background: #0f172a;
            border-bottom-color: #334155;
        }
        .si-card-head h3 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
        }
        [data-theme="dark"] .si-card-head h3 {
            color: #f8fafc;
        }
        .si-card-body {
            padding: 20px;
        }
        .si-steps {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 18px;
        }
        .si-step-pill {
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12.5px;
            font-weight: 600;
            background: #f1f5f9;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }
        .si-step-pill.is-active {
            background: #1e293b;
            color: #ffffff;
            border-color: #1e293b;
        }
        .si-step-pill.is-done {
            background: #dcfce7;
            color: #166534;
            border-color: #bbf7d0;
        }

        .si-notice {
            padding: 14px 16px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            margin-bottom: 16px;
        }
        .si-notice.is-warn {
            background: #fffbeb;
            border-color: #fde68a;
        }
        .si-notice-title {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .si-pill-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .si-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 6px;
            font-size: 12px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
        }
        .si-tag.is-warn {
            background: #fef3c7;
            border-color: #fcd34d;
            color: #92400e;
            font-weight: 600;
        }
        .si-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }
        .si-stat {
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
        }
        .si-stat-label {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 2px;
        }
        .si-stat-val {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
        }
        .si-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .si-badge.update { background: #dcfce7; color: #166534; }
        .si-badge.create { background: #dbeafe; color: #1e40af; }
        .si-badge.ambiguous { background: #fef3c7; color: #92400e; }
        .si-badge.skip { background: #f1f5f9; color: #475569; }

        .si-table {
            width: 100%;
            border-collapse: collapse;
        }
        .si-table th {
            text-align: left;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
            padding: 9px 10px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .si-table td {
            padding: 10px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
            vertical-align: top;
        }
    </style>

    <div class="si-steps">
        <span class="si-step-pill {{ $step === 'upload' ? 'is-active' : 'is-done' }}">1. Unggah File / Tempel Tabel</span>
        <span class="si-step-pill {{ $step === 'mapping' ? 'is-active' : ($step === 'preview' ? 'is-done' : '') }}">2. Pemetaan &amp; Kolom Kosong</span>
        <span class="si-step-pill {{ $step === 'preview' ? 'is-active' : '' }}">3. Pratinjau &amp; Konfirmasi</span>
    </div>

    @if ($step === 'upload')
        <div class="si-card">
            <div class="si-card-head">
                <h3>Unggah Dokumen Aset (Excel / Word / CSV) atau Tempel Tabel</h3>
                <a href="{{ route('tools.smart-import.template') }}" class="btn btn-default btn-sm">
                    <i class="fa-solid fa-download" aria-hidden="true"></i> Unduh Contoh Template CSV
                </a>
            </div>
            <div class="si-card-body">
                <p class="text-muted" style="margin-bottom: 16px;">
                    Mendukung <strong>Excel (<code>.xlsx</code>)</strong>, <strong>Tabel Word (<code>.docx</code>)</strong>, <strong>CSV (<code>;</code> / <code>,</code>)</strong>, serta <strong>Copy–Paste langsung dari Excel, Word, atau PDF teks</strong>. File yang hanya berisi sebagian kolom (misalnya hanya <strong>Nama</strong> dan <strong>Jenis HDD</strong>) tetap diterima dengan pratinjau penuh sebelum disimpan.
                </p>

                <ul class="nav nav-tabs" role="tablist" style="margin-bottom: 16px;">
                    <li role="presentation" class="active">
                        <a href="#tab-upload-file" aria-controls="tab-upload-file" role="tab" data-toggle="tab">
                            <i class="fa-solid fa-file-arrow-up" aria-hidden="true"></i> Unggah File (.xlsx / .docx / .csv)
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="#tab-paste-table" aria-controls="tab-paste-table" role="tab" data-toggle="tab">
                            <i class="fa-solid fa-paste" aria-hidden="true"></i> Tempel Tabel (Copy–Paste dari Word / PDF / Excel)
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <div role="tabpanel" class="tab-pane active" id="tab-upload-file">
                        <form method="POST" action="{{ route('tools.smart-import.analyze') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label for="csv_file">Pilih File Excel, Word, atau CSV <span class="text-danger">*</span></label>
                                <input type="file" id="csv_file" name="csv_file" accept=".xlsx,.docx,.csv,.txt" class="form-control" required style="max-width: 480px;">
                                <p class="help-block">Format didukung: <code>.xlsx</code> (Excel), <code>.docx</code> (Word berisi tabel), <code>.csv</code>, dan <code>.txt</code> (maks. 10 MB).</p>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Analisa Kolom &amp; Lanjutkan
                            </button>
                        </form>
                    </div>

                    <div role="tabpanel" class="tab-pane" id="tab-paste-table">
                        <form method="POST" action="{{ route('tools.smart-import.analyze') }}">
                            @csrf
                            <div class="form-group">
                                <label for="pasted_text">Tempel Isi Tabel di Sini <span class="text-danger">*</span></label>
                                <textarea
                                    id="pasted_text"
                                    name="pasted_text"
                                    rows="8"
                                    class="form-control"
                                    required
                                    style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px;"
                                    placeholder="Blok tabel di Excel / Word / PDF -> Ctrl+C -> Ctrl+V di sini. Contoh:&#10;Nama&#9;Jenis Storage&#9;Lokasi&#10;Dewi HRGA&#9;HDD&#9;Lantai 1&#10;Budi Finance&#9;SSD&#9;Lantai 2"
                                ></textarea>
                                <p class="help-block">Baris pertama otomatis dianggap sebagai nama kolom. Mendukung pemisah Tab (hasil copy Excel/Word), titik koma (<code>;</code>), koma (<code>,</code>), atau spasi ganda (PDF).</p>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Analisa Tabel &amp; Lanjutkan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @elseif ($step === 'mapping')
        <form method="POST" action="{{ route('tools.smart-import.preview') }}">
            @csrf

            @if (! empty($missingImportantFields))
                <div class="si-notice">
                    <div class="si-notice-title">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                        Kolom yang TIDAK ada / kosong di file <code>{{ $payload['filename'] }}</code> ({{ count($payload['rows']) }} baris):
                    </div>
                    <div class="si-pill-list">
                        @foreach ($missingImportantFields as $mf)
                            <span class="si-tag">
                                <strong>{{ $mf['label'] }}</strong> &rarr; {{ $mf['note'] }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (! empty($unmatchedHeaders))
                <div class="si-notice is-warn">
                    <div class="si-notice-title">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                        Ditemukan {{ count($unmatchedHeaders) }} kolom dari file yang belum ada di field standar ITAM:
                    </div>
                    <div class="si-pill-list" style="margin-bottom: 6px;">
                        @foreach ($unmatchedHeaders as $uh)
                            <span class="si-tag is-warn">{{ $uh['header'] }}</span>
                        @endforeach
                    </div>
                    <div class="text-muted" style="font-size: 12.5px;">
                        Secara default kolom tersebut akan <strong>digabung ke Catatan Aset (Notes)</strong> agar data tidak hilang, atau Anda dapat memilih <strong>Buat Custom Field Baru Otomatis</strong> / <strong>Petakan ke Field lain</strong> di tabel di bawah.
                    </div>
                </div>
            @endif

            <div class="si-card">
                <div class="si-card-head">
                    <h3>Pemetaan Kolom File &rarr; Field ITAM</h3>
                    <span class="text-muted" style="font-size: 12.5px;">
                        Format terdeteksi: <code>{{ $payload['delimiter'] === ';' ? 'Titik Koma (;)' : ($payload['delimiter'] === "\t" ? 'Tab' : ($payload['delimiter'] === ',' ? 'Koma (,)' : $payload['delimiter'])) }}</code>
                    </span>
                </div>
                <div class="si-card-body">
                    <div class="table-responsive">
                        <table class="si-table">
                            <thead>
                                <tr>
                                    <th>Nama Kolom di File</th>
                                    <th>Contoh Isi (Baris 1)</th>
                                    <th style="width: 340px;">Tujuan di ITAM</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payload['headers'] as $idx => $header)
                                    @php
                                        $sample = $payload['rows'][0][$idx] ?? '-';
                                        $selectedTarget = $mapping[$idx] ?? '__notes__';
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $header }}</strong></td>
                                        <td class="text-muted">{{ $sample !== '' ? $sample : '(kosong)' }}</td>
                                        <td>
                                            <select name="mapping[{{ $idx }}]" class="form-control input-sm">
                                                <option value="__notes__" @selected($selectedTarget === '__notes__')>Simpan ke Catatan Aset (Notes)</option>
                                                <option value="__create_custom__" @selected($selectedTarget === '__create_custom__')>+ Buat Custom Field Baru ("{{ $header }}")</option>
                                                <option value="__ignore__" @selected($selectedTarget === '__ignore__')>Abaikan (Jangan Impor)</option>
                                                <optgroup label="Field ITAM yang Tersedia">
                                                    @foreach ($fieldCatalog as $key => $meta)
                                                        <option value="{{ $key }}" @selected($selectedTarget === $key)>
                                                            {{ $meta['label'] }} ({{ $meta['group'] }})
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="si-card">
                <div class="si-card-head">
                    <h3>Pengisian Default Massal (Berlaku untuk Semua Baris yang Kosong)</h3>
                </div>
                <div class="si-card-body">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label for="default_status_id">Status Default (Aset Baru)</label>
                            <select id="default_status_id" name="default_status_id" class="form-control">
                                <option value="">Otomatis (Siap Pakai)</option>
                                @foreach ($statuses as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="default_category_id">Kategori Default (Aset Baru)</label>
                            <select id="default_category_id" name="default_category_id" class="form-control">
                                <option value="">Otomatis / Kosong</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="default_model_id">Model Default (Jika Model Kosong)</label>
                            <select id="default_model_id" name="default_model_id" class="form-control">
                                <option value="">Model Pertama Tersedia</option>
                                @foreach ($models as $mdl)
                                    <option value="{{ $mdl->id }}">{{ $mdl->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="default_location_id">Lokasi Default (Jika Lokasi Kosong)</label>
                            <select id="default_location_id" name="default_location_id" class="form-control">
                                <option value="">Biarkan Kosong</option>
                                @foreach ($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group" style="margin-bottom: 0;">
                            <label for="missing_asset_mode">Jika Aset / Pemegang Belum Ada di ITAM</label>
                            <select id="missing_asset_mode" name="missing_asset_mode" class="form-control">
                                <option value="create">Buat Aset Baru Otomatis dengan Default di Atas</option>
                                <option value="skip">Lewati (Hanya Update Aset yang Sudah Ada)</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group" style="margin-bottom: 0;">
                            <label for="multi_asset_mode">Jika 1 Karyawan Punya Lebih dari 1 Aset</label>
                            <select id="multi_asset_mode" name="multi_asset_mode" class="form-control">
                                <option value="ask">Tandai Ambigu agar Dipilih di Pratinjau (Direkomendasikan)</option>
                                <option value="pc_only">Otomatis Targetkan Aset Kategori PC / Laptop</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-right">
                <a href="{{ route('tools.smart-import.index') }}" class="btn btn-default">Ulangi</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-eye" aria-hidden="true"></i> Lihat Pratinjau Sebelum Simpan
                </button>
            </div>
        </form>
    @elseif ($step === 'preview')
        <form method="POST" action="{{ route('tools.smart-import.commit') }}">
            @csrf

            <div class="si-stats">
                <div class="si-stat">
                    <div class="si-stat-label">Total Baris File</div>
                    <div class="si-stat-val">{{ $evaluation['summary']['total'] }}</div>
                </div>
                <div class="si-stat">
                    <div class="si-stat-label">Update Sebagian</div>
                    <div class="si-stat-val" style="color: #166534;">{{ $evaluation['summary']['update'] }}</div>
                </div>
                <div class="si-stat">
                    <div class="si-stat-label">Buat Aset Baru</div>
                    <div class="si-stat-val" style="color: #1e40af;">{{ $evaluation['summary']['create'] }}</div>
                </div>
                <div class="si-stat">
                    <div class="si-stat-label">Perlu Pilih Target</div>
                    <div class="si-stat-val" style="color: #92400e;">{{ $evaluation['summary']['ambiguous'] }}</div>
                </div>
                <div class="si-stat">
                    <div class="si-stat-label">Dilewati</div>
                    <div class="si-stat-val" style="color: #64748b;">{{ $evaluation['summary']['skip'] }}</div>
                </div>
            </div>

            @if (! empty($missingImportantFields))
                <div class="si-notice">
                    <div class="si-notice-title">
                        Ringkasan Kolom Kosong (Tidak Diubah pada Aset Lama / Pakai Default untuk Aset Baru):
                    </div>
                    <div class="si-pill-list">
                        @foreach ($missingImportantFields as $mf)
                            <span class="si-tag">
                                <strong>{{ $mf['label'] }}:</strong>
                                @if ($mf['key'] === 'status_name' && ! empty($defaultLabels['status']))
                                    Default "{{ $defaultLabels['status'] }}"
                                @elseif ($mf['key'] === 'category_name' && ! empty($defaultLabels['category']))
                                    Default "{{ $defaultLabels['category'] }}"
                                @elseif ($mf['key'] === 'model_name' && ! empty($defaultLabels['model']))
                                    Default "{{ $defaultLabels['model'] }}"
                                @elseif ($mf['key'] === 'location_name' && ! empty($defaultLabels['location']))
                                    Default "{{ $defaultLabels['location'] }}"
                                @else
                                    {{ $mf['note'] }}
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="si-card">
                <div class="si-card-head">
                    <h3>Pratinjau Perubahan ({{ count($evaluation['rows']) }} Baris)</h3>
                    <span class="text-muted" style="font-size: 12.5px;">
                        Hapus centang jika ada baris yang tidak ingin disimpan.
                    </span>
                </div>
                <div class="si-card-body">
                    <div class="table-responsive">
                        <table class="si-table">
                            <thead>
                                <tr>
                                    <th style="width: 36px;"><input type="checkbox" id="siCheckAll" checked></th>
                                    <th>Baris &amp; Identitas</th>
                                    <th>Keputusan</th>
                                    <th>Data yang Akan Ditambahkan / Diperbarui</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($evaluation['rows'] as $row)
                                    <tr>
                                        <td>
                                            <input
                                                type="checkbox"
                                                name="include_rows[]"
                                                value="{{ $row['index'] }}"
                                                class="si-row-check"
                                                @checked($row['action'] !== 'skip')
                                            >
                                        </td>
                                        <td>
                                            <strong>{{ $row['display_name'] }}</strong>
                                            <div class="text-muted" style="font-size: 12px;">Baris CSV #{{ $row['line_number'] }}</div>
                                        </td>
                                        <td>
                                            @if ($row['action'] === 'update')
                                                <span class="si-badge update">Update Sebagian</span>
                                            @elseif ($row['action'] === 'create')
                                                <span class="si-badge create">Buat Baru</span>
                                            @elseif ($row['action'] === 'ambiguous')
                                                <span class="si-badge ambiguous">Perlu Pilih Aset</span>
                                            @else
                                                <span class="si-badge skip">Dilewati</span>
                                            @endif
                                            <div class="text-muted" style="font-size: 12px; margin-top: 4px;">{{ $row['reason'] }}</div>
                                            @if ($row['action'] === 'ambiguous' && ! empty($row['ambiguous_candidates']))
                                                <select name="target_asset[{{ $row['index'] }}]" class="form-control input-sm" style="margin-top: 6px;">
                                                    <option value="">-- Pilih Aset Target (atau Lewati) --</option>
                                                    @foreach ($row['ambiguous_candidates'] as $cand)
                                                        <option value="{{ $cand['id'] }}">{{ $cand['label'] }}</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="si-pill-list">
                                                @foreach ($row['changes_preview'] as $cp)
                                                    <span class="si-tag">{{ $cp }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="text-right">
                <a href="{{ route('tools.smart-import.index') }}" class="btn btn-default">Batal / Unggah Ulang</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check" aria-hidden="true"></i> Konfirmasi &amp; Simpan ke Database
                </button>
            </div>
        </form>
    @endif
@stop

@section('moar_scripts')
    <script>
        (function () {
            var all = document.getElementById('siCheckAll');
            if (!all) return;
            all.addEventListener('change', function () {
                document.querySelectorAll('.si-row-check').forEach(function (cb) {
                    cb.checked = all.checked;
                });
            });
        })();
    </script>
@stop
