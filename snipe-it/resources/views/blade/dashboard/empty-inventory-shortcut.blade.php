<style>
    .itam-onboard-box {
        border-radius: 10px !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
    }
    [data-theme="dark"] .itam-onboard-box {
        border-color: #334155 !important;
    }
    .itam-onboard-steps {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 12px;
        margin-top: 14px;
    }
    @media (min-width: 768px) {
        .itam-onboard-steps {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    .itam-onboard-step {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 12px;
        padding: 16px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
    }
    [data-theme="dark"] .itam-onboard-step {
        border-color: #334155;
        background: #0f172a;
    }
    .itam-onboard-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #1e293b;
        color: #ffffff;
        margin-right: 6px;
    }
    [data-theme="dark"] .itam-onboard-num {
        background: #e2e8f0;
        color: #0f172a;
    }
    .itam-onboard-title {
        font-size: 13px;
        font-weight: 600;
        color: #0f172a;
        margin-bottom: 4px;
    }
    [data-theme="dark"] .itam-onboard-title {
        color: #f8fafc;
    }
    .itam-onboard-desc {
        font-size: 12px;
        line-height: 1.5;
        color: #64748b;
        margin: 0;
    }
    [data-theme="dark"] .itam-onboard-desc {
        color: #94a3b8;
    }
    .itam-onboard-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="box box-default itam-onboard-box">
            <div class="box-header with-border">
                <h2 class="box-title">Mulai Inventaris ITAM</h2>
            </div>
            <div class="box-body">
                <p class="itam-onboard-desc">
                    Belum ada perangkat atau lisensi yang tercatat. Ikuti alur singkat di bawah agar pencatatan aset rapi sejak awal:
                </p>

                <div class="itam-onboard-steps">
                    {{-- Langkah 1: Master Model & Kategori --}}
                    <div class="itam-onboard-step">
                        <div>
                            <div class="itam-onboard-title">
                                <span class="itam-onboard-num">1</span>Siapkan Model &amp; Kategori
                            </div>
                            <p class="itam-onboard-desc">
                                Buat tipe perangkat (mis. Laptop, Printer, Monitor) sebelum mendaftarkan unit fisiknya.
                            </p>
                        </div>
                        <div class="itam-onboard-actions">
                            @can('create', \App\Models\AssetModel::class)
                                <a class="btn btn-default btn-sm" href="{{ route('models.create') }}">Model Baru</a>
                            @endcan
                            @can('create', \App\Models\Category::class)
                                <a class="btn btn-default btn-sm" href="{{ route('categories.create') }}">Kategori Baru</a>
                            @endcan
                        </div>
                    </div>

                    {{-- Langkah 2: Catat Perangkat IT Pertama --}}
                    <div class="itam-onboard-step">
                        <div>
                            <div class="itam-onboard-title">
                                <span class="itam-onboard-num">2</span>Catat Perangkat IT
                            </div>
                            <p class="itam-onboard-desc">
                                Masukkan Asset Tag, Serial Number, status, lalu check-out ke karyawan atau departemen.
                            </p>
                        </div>
                        <div class="itam-onboard-actions">
                            @can('create', \App\Models\Asset::class)
                                <a class="btn btn-primary btn-sm" href="{{ route('hardware.create') }}">{{ trans('general.new_asset') }}</a>
                            @endcan
                        </div>
                    </div>

                    {{-- Langkah 3: Lisensi & Stok Pendukung --}}
                    <div class="itam-onboard-step">
                        <div>
                            <div class="itam-onboard-title">
                                <span class="itam-onboard-num">3</span>Lisensi &amp; Stok Pendukung
                            </div>
                            <p class="itam-onboard-desc">
                                Catat software berlisensi serta stok aksesoris, komponen, atau barang habis pakai.
                            </p>
                        </div>
                        <div class="itam-onboard-actions">
                            @can('create', \App\Models\License::class)
                                <a class="btn btn-default btn-sm" href="{{ route('licenses.create') }}">Lisensi</a>
                            @endcan
                            @can('create', \App\Models\Accessory::class)
                                <a class="btn btn-default btn-sm" href="{{ route('accessories.create') }}">Aksesoris</a>
                            @endcan
                            @can('create', \App\Models\Consumable::class)
                                <a class="btn btn-default btn-sm" href="{{ route('consumables.create') }}">Habis Pakai</a>
                            @endcan
                            @can('create', \App\Models\Component::class)
                                <a class="btn btn-default btn-sm" href="{{ route('components.create') }}">Komponen</a>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
