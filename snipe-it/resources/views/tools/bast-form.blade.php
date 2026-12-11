@extends('layouts/default')

@section('title')
    {{ $handover ? 'Edit BAST ' . $handover->handover_code : 'Tambah BAST Baru' }}
    @parent
@stop

@section('content')
    <style>
        .bast-form-card {
            max-width: 920px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        [data-theme="dark"] .bast-form-card {
            background: #1e293b;
            border-color: #334155;
            box-shadow: none;
        }
        .bast-form-head {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        [data-theme="dark"] .bast-form-head {
            background: #0f172a;
            border-bottom-color: #334155;
        }
        .bast-form-head h3 {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
        }
        [data-theme="dark"] .bast-form-head h3 {
            color: #f8fafc;
        }
        .bast-form-body {
            padding: 20px;
        }
        .bast-form-footer {
            padding: 14px 20px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        [data-theme="dark"] .bast-form-footer {
            background: #0f172a;
            border-top-color: #334155;
        }
        .bast-form-card .form-control {
            border-radius: 8px;
            border-color: #cbd5e1;
            box-shadow: none;
        }
        .bast-form-card .form-control:focus {
            border-color: #3b82f6;
        }
    </style>

    <div class="bast-form-card">
        <div class="bast-form-head">
            <h3>
                {{ $handover ? 'Perbarui Dokumen Serah Terima (BAST)' : 'Catat Dokumen Serah Terima (BAST)' }}
            </h3>
            <a href="{{ route('tools.bast.index') }}" class="btn btn-default btn-sm">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali
            </a>
        </div>

        <form method="POST" action="{{ $handover ? route('tools.bast.update', $handover->id) : route('tools.bast.store') }}">
            @csrf
            @if ($handover)
                @method('PUT')
            @endif

            <div class="bast-form-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul style="margin: 0; padding-left: 18px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="handover_code">Nomor BAST</label>
                        <input
                            type="text"
                            id="handover_code"
                            name="handover_code"
                            class="form-control"
                            value="{{ old('handover_code', $handover->handover_code ?? $defaultCode) }}"
                            placeholder="Otomatis jika dikosongkan"
                        >
                    </div>

                    <div class="col-md-4 form-group">
                        <label for="handover_date">Tanggal Serah Terima <span class="text-danger">*</span></label>
                        <input
                            type="date"
                            id="handover_date"
                            name="handover_date"
                            class="form-control"
                            required
                            value="{{ old('handover_date', isset($handover->handover_date) ? \Carbon\Carbon::parse($handover->handover_date)->format('Y-m-d') : now()->format('Y-m-d')) }}"
                        >
                    </div>

                    <div class="col-md-4 form-group">
                        <label for="purchase_request_id">Referensi Purchase Request (Opsional)</label>
                        <select id="purchase_request_id" name="purchase_request_id" class="form-control">
                            <option value="">-- Tanpa Referensi PR --</option>
                            @foreach ($purchaseRequests as $pr)
                                <option value="{{ $pr->id }}" @selected((int) old('purchase_request_id', $handover->purchase_request_id ?? 0) === (int) $pr->id)>
                                    {{ $pr->pr_number }} &mdash; {{ \Illuminate\Support\Str::limit($pr->title, 40) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="recipient_name">Nama Penerima <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="recipient_name"
                            name="recipient_name"
                            class="form-control"
                            required
                            value="{{ old('recipient_name', $handover->recipient_name ?? '') }}"
                            placeholder="Contoh: Budi Santoso"
                        >
                    </div>

                    <div class="col-md-6 form-group">
                        <label for="recipient_title">Jabatan / Peran Penerima</label>
                        <input
                            type="text"
                            id="recipient_title"
                            name="recipient_title"
                            class="form-control"
                            value="{{ old('recipient_title', $handover->recipient_title ?? '') }}"
                            placeholder="Contoh: Staff Accounting"
                        >
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label for="department_id">Departemen</label>
                        <select id="department_id" name="department_id" class="form-control">
                            <option value="">-- Pilih Departemen --</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((int) old('department_id', $handover->department_id ?? 0) === (int) $department->id)>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 form-group">
                        <label for="location_id">Lokasi</label>
                        <select id="location_id" name="location_id" class="form-control">
                            <option value="">-- Pilih Lokasi --</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected((int) old('location_id', $handover->location_id ?? 0) === (int) $location->id)>
                                    {{ $location->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 form-group">
                        <label for="handed_over_by_name">Diserahkan Oleh (Tim IT)</label>
                        <input
                            type="text"
                            id="handed_over_by_name"
                            name="handed_over_by_name"
                            class="form-control"
                            value="{{ old('handed_over_by_name', $handover->handed_over_by_name ?? trim((auth()->user()?->first_name ?? '').' '.(auth()->user()?->last_name ?? ''))) }}"
                            placeholder="Nama petugas IT"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="items_summary">Daftar / Ringkasan Barang yang Diserahkan <span class="text-danger">*</span></label>
                    <textarea
                        id="items_summary"
                        name="items_summary"
                        rows="4"
                        class="form-control"
                        required
                        placeholder="Contoh: 1 unit Laptop Lenovo ThinkPad T14 (Tag: IT-LPT-001, SN: PF12345) beserta charger dan tas"
                    >{{ old('items_summary', $handover->items_summary ?? '') }}</textarea>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="condition_notes">Catatan Kondisi / Kelengkapan</label>
                    <textarea
                        id="condition_notes"
                        name="condition_notes"
                        rows="2"
                        class="form-control"
                        placeholder="Contoh: Kondisi baru, segel utuh, sudah terpasang antivirus & Office"
                    >{{ old('condition_notes', $handover->condition_notes ?? '') }}</textarea>
                </div>
            </div>

            <div class="bast-form-footer">
                <a href="{{ route('tools.bast.index') }}" class="btn btn-default">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                    {{ $handover ? 'Simpan Perubahan' : 'Simpan BAST' }}
                </button>
            </div>
        </form>
    </div>
@stop
