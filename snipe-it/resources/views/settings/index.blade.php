@extends('layouts/default')

{{-- Page title --}}
@section('title')
    Pengaturan &amp; Data Master
@parent
@stop

@section('header_right')
  <div class="pull-right setting-search-wrap">
    <form onsubmit="return false;" role="search" aria-label="Cari Pengaturan" id="setting-search">
      <div class="setting-search-box">
        <i class="fa-solid fa-magnifying-glass setting-search-icon" aria-hidden="true"></i>
        <input id="searchinput" name="search" type="search" class="form-control" placeholder="Cari pengaturan atau data master..." aria-label="Cari pengaturan atau data master">
        <button type="button" id="searchclear" class="setting-search-clear" title="Bersihkan pencarian" aria-label="Bersihkan pencarian" style="display: none;">
          <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
      </div>
    </form>
  </div>
@stop

{{-- Page content --}}
@section('content')

  <style>
    .setting-search-wrap {
      width: 320px;
      max-width: 100%;
    }
    @media (max-width: 767px) {
      .setting-search-wrap {
        float: none !important;
        width: 100%;
        margin-top: 10px;
      }
    }
    .setting-search-box {
      position: relative;
      width: 100%;
    }
    .setting-search-icon {
      position: absolute;
      left: 11px;
      top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
      font-size: 13px;
      pointer-events: none;
      z-index: 4;
    }
    #setting-search #searchinput {
      width: 100%;
      height: 36px;
      padding: 6px 32px 6px 32px;
      border-radius: 8px !important;
      background-color: #ffffff !important;
      border: 1px solid #cbd5e1 !important;
      color: #0f172a !important;
      font-size: 13px;
      box-shadow: none !important;
    }
    #setting-search #searchinput::placeholder {
      color: #94a3b8 !important;
    }
    #setting-search #searchinput:focus {
      border-color: #3b82f6 !important;
    }
    .setting-search-clear {
      position: absolute;
      right: 8px;
      top: 50%;
      transform: translateY(-50%);
      border: 0;
      background: transparent;
      color: #94a3b8;
      padding: 2px 5px;
      cursor: pointer;
      z-index: 5;
    }
    .setting-search-clear:hover {
      color: #0f172a;
    }
    [data-theme="dark"] #setting-search #searchinput {
      background-color: #1e293b !important;
      border-color: #334155 !important;
      color: #f8fafc !important;
    }
    [data-theme="dark"] .setting-search-clear:hover {
      color: #ffffff;
    }

    .settings-shell {
      display: flex;
      flex-direction: column;
      gap: 26px;
    }
    .settings-section-head {
      display: flex;
      align-items: baseline;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 12px;
      padding-bottom: 8px;
      border-bottom: 1px solid #e2e8f0;
    }
    [data-theme="dark"] .settings-section-head {
      border-bottom-color: #334155;
    }
    .settings-section-title {
      margin: 0;
      font-size: 15px;
      font-weight: 700;
      color: #0f172a;
    }
    [data-theme="dark"] .settings-section-title {
      color: #f8fafc;
    }
    .settings-section-sub {
      margin: 2px 0 0;
      font-size: 12.5px;
      color: #64748b;
    }
    [data-theme="dark"] .settings-section-sub {
      color: #94a3b8;
    }

    .settings-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
      gap: 14px;
    }
    .setting-tile {
      display: flex;
      align-items: flex-start;
      gap: 13px;
      padding: 15px 16px;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      color: inherit;
      text-decoration: none !important;
      transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
    }
    .setting-tile:hover,
    .setting-tile:focus {
      border-color: #94a3b8;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
      transform: translateY(-1px);
      color: inherit;
      text-decoration: none;
    }
    [data-theme="dark"] .setting-tile {
      background: #1e293b;
      border-color: #334155;
    }
    [data-theme="dark"] .setting-tile:hover,
    [data-theme="dark"] .setting-tile:focus {
      border-color: #64748b;
      box-shadow: none;
    }

    .setting-tile-icon {
      width: 38px;
      height: 38px;
      border-radius: 8px;
      background: #f1f5f9;
      color: #334155;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 15px;
      flex-shrink: 0;
    }
    [data-theme="dark"] .setting-tile-icon {
      background: #0f172a;
      color: #cbd5e1;
    }
    .setting-tile.danger-action .setting-tile-icon {
      background: #fef2f2;
      color: #dc2626;
    }
    [data-theme="dark"] .setting-tile.danger-action .setting-tile-icon {
      background: rgba(220, 38, 38, 0.14);
      color: #f87171;
    }
    .setting-tile.danger-action:hover {
      border-color: #fca5a5;
    }

    .setting-tile-body {
      flex: 1;
      min-width: 0;
    }
    .setting-tile-title {
      font-size: 14px;
      font-weight: 600;
      color: #0f172a;
      margin-bottom: 3px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    [data-theme="dark"] .setting-tile-title {
      color: #f8fafc;
    }
    .setting-tile.danger-action .setting-tile-title {
      color: #dc2626;
    }
    [data-theme="dark"] .setting-tile.danger-action .setting-tile-title {
      color: #f87171;
    }
    .setting-tile-arrow {
      color: #cbd5e1;
      font-size: 11px;
      transition: transform 0.15s ease, color 0.15s ease;
    }
    .setting-tile:hover .setting-tile-arrow {
      color: #475569;
      transform: translateX(2px);
    }
    .setting-tile-desc {
      font-size: 12.5px;
      color: #64748b;
      line-height: 1.45;
      margin: 0;
    }
    [data-theme="dark"] .setting-tile-desc {
      color: #94a3b8;
    }
    .settings-empty {
      display: none;
      padding: 28px;
      text-align: center;
      background: #ffffff;
      border: 1px dashed #cbd5e1;
      border-radius: 10px;
      color: #64748b;
    }
    [data-theme="dark"] .settings-empty {
      background: #1e293b;
      border-color: #334155;
      color: #94a3b8;
    }
  </style>

  <div class="row" id="setting-list">
    <div class="col-md-12">
      <div class="settings-shell">

        {{-- 1. Data Master Organisasi & Inventaris --}}
        <section class="settings-section">
          <div class="settings-section-head">
            <div>
              <h3 class="settings-section-title">Data Master Organisasi &amp; Inventaris</h3>
              <p class="settings-section-sub">Struktur perusahaan, penempatan perangkat, vendor pengadaan, dan status aset</p>
            </div>
          </div>

          <div class="settings-grid">
            @can('view', \App\Models\Company::class)
              <a href="{{ route('companies.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-city" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Perusahaan</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Nama resmi perusahaan untuk aset, stiker QR, dan dokumen BAST.</p>
                  <span class="keywords" style="display:none">companies perusahaan entitas nama kantor pt</span>
                </div>
              </a>
            @endcan

            @can('view', \App\Models\Department::class)
              <a href="{{ route('departments.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-building" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Departemen</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Divisi &amp; unit kerja perusahaan (HRGA, Finance, IT, Marketing, dll.).</p>
                  <span class="keywords" style="display:none">departments departemen divisi bagian unit kerja perusahaan</span>
                </div>
              </a>
            @endcan

            @can('view', \App\Models\Location::class)
              <a href="{{ route('locations.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Lokasi</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Lantai, ruangan, gudang, dan area penempatan fisik perangkat.</p>
                  <span class="keywords" style="display:none">locations lokasi gedung lantai ruangan kantor cabang</span>
                </div>
              </a>
            @endcan

            @can('view', \App\Models\Supplier::class)
              <a href="{{ route('suppliers.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-truck-field" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Pemasok &amp; Vendor</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Data vendor pengadaan IT, distributor resmi, dan kontak penyedia.</p>
                  <span class="keywords" style="display:none">suppliers pemasok vendor distributor toko pengadaan</span>
                </div>
              </a>
            @endcan

            @can('view', \App\Models\Category::class)
              <a href="{{ route('categories.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-tags" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Kategori Perangkat</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Kelompok aset (PC, Laptop, IP Phone, CCTV, Printer, Server, dll.).</p>
                  <span class="keywords" style="display:none">categories kategori aset jenis pengelompokan klasifikasi</span>
                </div>
              </a>
            @endcan

            @can('view', \App\Models\Statuslabel::class)
              <a href="{{ route('statuslabels.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Label Status</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Siklus perangkat: Siap Pakai, Dipakai, Perbaikan, Rusak, Arsip.</p>
                  <span class="keywords" style="display:none">status labels statuslabel kondisi siap pakai rusak perbaikan</span>
                </div>
              </a>
            @endcan
          </div>
        </section>

        {{-- 2. Katalog Perangkat & Spesifikasi --}}
        <section class="settings-section">
          <div class="settings-section-head">
            <div>
              <h3 class="settings-section-title">Katalog Perangkat &amp; Spesifikasi</h3>
              <p class="settings-section-sub">Model, merek, jenis pemeliharaan, dan kolom spesifikasi jaringan/hardware</p>
            </div>
          </div>

          <div class="settings-grid">
            @can('view', \App\Models\AssetModel::class)
              <a href="{{ route('models.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-laptop" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Model Perangkat</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Tipe &amp; seri spesifik (ThinkPad T14, OptiPlex, Cisco Catalyst, dll.).</p>
                  <span class="keywords" style="display:none">models model aset tipe tipe perangkat spesifikasi</span>
                </div>
              </a>
            @endcan

            @can('view', \App\Models\Manufacturer::class)
              <a href="{{ route('manufacturers.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-industry" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Merek</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Daftar merek perangkat IT (Lenovo, Dell, HP, Asus, Cisco, Mikrotik).</p>
                  <span class="keywords" style="display:none">manufacturers pabrikan merk merek brand produsen</span>
                </div>
              </a>
            @endcan

            @can('index', \App\Models\MaintenanceType::class)
              <a href="{{ route('maintenance-types.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-wrench" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Jenis Pemeliharaan</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Kategori pekerjaan servis (Upgrade, Troubleshooting, Maintenance Rutin).</p>
                  <span class="keywords" style="display:none">maintenance types jenis pemeliharaan servis perbaikan upgrade troubleshooting</span>
                </div>
              </a>
            @endcan

            @if(Gate::allows('view', App\Models\CustomField::class) || Gate::allows('view', App\Models\CustomFieldset::class))
              <a href="{{ route('fields.index') }}" class="setting-tile">
                <span class="setting-tile-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
                <div class="setting-tile-body">
                  <div class="setting-tile-title">
                    <span>Atribut Tambahan &amp; Jaringan</span>
                    <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                  </div>
                  <p class="setting-tile-desc">Kolom IP, MAC, Hostname, AnyDesk, Ext IP Phone, RAM, Storage, AV.</p>
                  <span class="keywords" style="display:none">fields custom kolom tambahan fieldset grup atribut spesifikasi jaringan ip mac</span>
                </div>
              </a>
            @endif
          </div>
        </section>

        {{-- 3. Konfigurasi Sistem ITAM --}}
        <section class="settings-section">
          <div class="settings-section-head">
            <div>
              <h3 class="settings-section-title">Konfigurasi Sistem ITAM</h3>
              <p class="settings-section-sub">Kebijakan inventaris, branding, penomoran kode aset, notifikasi, dan backup</p>
            </div>
          </div>

          <div class="settings-grid">
            <a href="{{ route('settings.general.index') }}" class="setting-tile">
              <span class="setting-tile-icon"><i class="fa-solid fa-sliders" aria-hidden="true"></i></span>
              <div class="setting-tile-body">
                <div class="setting-tile-title">
                  <span>Pengaturan Umum</span>
                  <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                </div>
                <p class="setting-tile-desc">Kebijakan check-out aset, jadwal audit, EULA default, dan perilaku sistem.</p>
                <span class="keywords" style="display:none">general umum eula audit checkout kebijakan sistem</span>
              </div>
            </a>

            <a href="{{ route('settings.asset_tags.index') }}" class="setting-tile">
              <span class="setting-tile-icon"><i class="fa-solid fa-barcode" aria-hidden="true"></i></span>
              <div class="setting-tile-body">
                <div class="setting-tile-title">
                  <span>Penomoran Kode Aset</span>
                  <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                </div>
                <p class="setting-tile-desc">Format prefix dan nomor urut otomatis untuk kode perangkat perusahaan.</p>
                <span class="keywords" style="display:none">asset tags prefix penomoran kode aset inventaris tag</span>
              </div>
            </a>

            <a href="{{ route('settings.branding.index') }}" class="setting-tile">
              <span class="setting-tile-icon"><i class="fa-regular fa-image" aria-hidden="true"></i></span>
              <div class="setting-tile-body">
                <div class="setting-tile-title">
                  <span>Branding &amp; Logo</span>
                  <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                </div>
                <p class="setting-tile-desc">Logo perusahaan, favicon tab browser, nama aplikasi ITAM, dan footer.</p>
                <span class="keywords" style="display:none">branding logo favicon nama aplikasi footer tampilan</span>
              </div>
            </a>

            <a href="{{ route('settings.alerts.index') }}" class="setting-tile">
              <span class="setting-tile-icon"><i class="fa-regular fa-bell" aria-hidden="true"></i></span>
              <div class="setting-tile-body">
                <div class="setting-tile-title">
                  <span>Pemberitahuan &amp; Email</span>
                  <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                </div>
                <p class="setting-tile-desc">Peringatan jadwal audit, jatuh tempo pengembalian, lisensi, dan garansi.</p>
                <span class="keywords" style="display:none">notifications email alert notifikasi pemberitahuan pengingat</span>
              </div>
            </a>

            <a href="{{ route('settings.integrations.index') }}" class="setting-tile">
              <span class="setting-tile-icon"><i class="fa-solid fa-plug" aria-hidden="true"></i></span>
              <div class="setting-tile-body">
                <div class="setting-tile-title">
                  <span>Integrasi &amp; Webhook</span>
                  <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                </div>
                <p class="setting-tile-desc">Koneksi notifikasi otomatis ke sistem internal atau webhook organisasi.</p>
                <span class="keywords" style="display:none">integrations webhook slack bot koneksi api</span>
              </div>
            </a>

            <a href="{{ route('settings.backups.index') }}" class="setting-tile">
              <span class="setting-tile-icon"><i class="fa-solid fa-database" aria-hidden="true"></i></span>
              <div class="setting-tile-body">
                <div class="setting-tile-title">
                  <span>Pencadangan Database</span>
                  <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                </div>
                <p class="setting-tile-desc">Cadangan rutin database inventaris untuk keamanan arsip data organisasi.</p>
                <span class="keywords" style="display:none">backup cadangan database sql simpan export restore</span>
              </div>
            </a>

            <a href="{{ route('settings.purge.index') }}" class="setting-tile danger-action">
              <span class="setting-tile-icon"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></span>
              <div class="setting-tile-body">
                <div class="setting-tile-title">
                  <span>Pembersihan Arsip (Purge)</span>
                  <i class="fa-solid fa-chevron-right setting-tile-arrow" aria-hidden="true"></i>
                </div>
                <p class="setting-tile-desc">Hapus permanen data yang sudah masuk daftar terhapus.</p>
                <span class="keywords" style="display:none">purge hapus permanen bersihkan recycle bin kosongkan</span>
              </div>
            </a>
          </div>
        </section>

        <div id="settings-empty" class="settings-empty">
          Tidak ada pengaturan atau data master yang cocok dengan pencarian Anda.
        </div>

      </div>
    </div>
  </div>

  @section('moar_scripts')
  <script nonce="{{ csrf_token() }}">
    function filterSettings(query) {
      var q = query.trim().toLowerCase();
      var items = $('.setting-tile');
      $('#searchclear').toggle(q.length > 0);

      if (!q) {
        items.show();
        $('.settings-section').show();
        $('#settings-empty').hide();
        return;
      }

      items.each(function() {
        var text = $(this).text().toLowerCase();
        $(this).toggle(text.indexOf(q) !== -1);
      });

      var anyVisible = false;
      $('.settings-section').each(function() {
        var hasVisible = $(this).find('.setting-tile:visible').length > 0;
        $(this).toggle(hasVisible);
        if (hasVisible) anyVisible = true;
      });

      $('#settings-empty').toggle(!anyVisible);
    }

    $('#searchinput').on('input keyup search', function() {
      filterSettings($(this).val());
    });

    $('#searchclear').on('click', function() {
      $('#searchinput').val('').focus();
      filterSettings('');
    });
  </script>
  @endsection

@stop
