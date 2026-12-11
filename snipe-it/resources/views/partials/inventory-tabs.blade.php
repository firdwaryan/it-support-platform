@php
    $isHardware = request()->is('hardware*');
    $isLicense = request()->is('licenses*');
    $isAccessory = request()->is('accessories*');
    $isComponent = request()->is('components*');
    $isConsumable = request()->is('consumables*');
    $isSupportStock = $isAccessory || $isComponent || $isConsumable;

    $supportStockLabel = match (true) {
        $isAccessory => 'Stok Pendukung · Aksesoris',
        $isComponent => 'Stok Pendukung · Komponen',
        $isConsumable => 'Stok Pendukung · Habis Pakai',
        default => 'Stok Pendukung',
    };

    $currentStatus = request()->query('status_type', '');
    $currentCategory = request()->query('category_id', '');
    $currentDepartment = request()->query('department_id', '');
    $currentLocation = request()->query('location_id', '');
    $activeFilterCount = collect([$currentStatus, $currentCategory, $currentDepartment, $currentLocation])->filter(fn ($v) => $v !== null && $v !== '')->count();

    $assetCategories = $isHardware
        ? \App\Models\Category::activeApproved()->where('category_type', 'asset')->orderBy('name')->get(['id', 'name'])
        : collect();
    $departmentsList = $isHardware
        ? \App\Models\Department::orderBy('name')->get(['id', 'name'])
        : collect();
    $locationsList = $isHardware
        ? \App\Models\Location::orderBy('name')->get(['id', 'name'])
        : collect();

    $statusLabelsMap = [
        'RTD' => 'Siap Digunakan',
        'Deployed' => 'Sedang Dipakai',
        'Pending' => 'Tertunda',
        'Undeployable' => 'Rusak / Tidak Layak',
        'Archived' => 'Diarsipkan',
    ];
    $activeFilterChips = [];
    if ($isHardware) {
        if ($currentStatus !== '' && isset($statusLabelsMap[$currentStatus])) {
            $activeFilterChips[] = ['key' => 'status_type', 'label' => 'Status: ' . $statusLabelsMap[$currentStatus]];
        }
        if ($currentCategory !== '' && ($catObj = $assetCategories->firstWhere('id', (int) $currentCategory))) {
            $activeFilterChips[] = ['key' => 'category_id', 'label' => 'Kategori: ' . $catObj->name];
        }
        if ($currentDepartment !== '' && ($deptObj = $departmentsList->firstWhere('id', (int) $currentDepartment))) {
            $activeFilterChips[] = ['key' => 'department_id', 'label' => 'Departemen: ' . $deptObj->name];
        }
        if ($currentLocation !== '' && ($locObj = $locationsList->firstWhere('id', (int) $currentLocation))) {
            $activeFilterChips[] = ['key' => 'location_id', 'label' => 'Lokasi: ' . $locObj->name];
        }
    }
@endphp

<style>
    .itam-inv-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 16px;
        padding: 0 2px;
    }
    .itam-inv-tabs {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px;
        margin-bottom: -1px;
    }
    .itam-inv-tab {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 14px;
        font-size: 13.5px;
        font-weight: 500;
        color: #64748b;
        background: transparent;
        border: none;
        border-bottom: 2px solid transparent;
        text-decoration: none !important;
        transition: color 0.15s ease, border-color 0.15s ease;
        cursor: pointer;
    }
    .itam-inv-tab:hover {
        color: #0f172a;
        border-bottom-color: #cbd5e1;
    }
    .itam-inv-tab.is-active {
        color: #1d4ed8;
        font-weight: 600;
        border-bottom-color: #2563eb;
    }
    .itam-inv-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        padding-bottom: 8px;
    }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="itam-inv-bar">
            <!-- Modern Underline Tabs (3 Pilar Inventaris ITAM) -->
            <div class="itam-inv-tabs">
                @can('index', \App\Models\Asset::class)
                <a href="{{ url('hardware') }}" class="itam-inv-tab {{ $isHardware ? 'is-active' : '' }}">
                    <i class="fa-solid fa-laptop fa-fw"></i>
                    <span>Perangkat IT</span>
                </a>
                @endcan

                @can('view', \App\Models\License::class)
                <a href="{{ route('licenses.index') }}" class="itam-inv-tab {{ $isLicense ? 'is-active' : '' }}">
                    <i class="fa-solid fa-key fa-fw"></i>
                    <span>Software &amp; Lisensi</span>
                </a>
                @endcan

                @if(Gate::allows('index', \App\Models\Accessory::class) || Gate::allows('view', \App\Models\Component::class) || Gate::allows('view', \App\Models\Consumable::class))
                <div class="btn-group" style="position: relative;">
                    <button type="button" class="itam-inv-tab {{ $isSupportStock ? 'is-active' : '' }} dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fa-solid fa-boxes-stacked fa-fw"></i>
                        <span>{{ $supportStockLabel }}</span>
                        <span class="caret" style="margin-left: 2px;"></span>
                    </button>
                    <ul class="dropdown-menu" style="border-radius: 8px; border: 1px solid #cbd5e1; box-shadow: 0 8px 24px rgba(15,23,42,0.12); min-width: 220px; padding: 6px;">
                        @can('index', \App\Models\Accessory::class)
                        <li class="{{ $isAccessory ? 'active' : '' }}">
                            <a href="{{ route('accessories.index') }}" style="border-radius: 6px; padding: 7px 12px;">
                                <i class="fa-regular fa-keyboard fa-fw" style="margin-right: 6px;"></i> Aksesoris (Non-Tag)
                            </a>
                        </li>
                        @endcan
                        @can('view', \App\Models\Component::class)
                        <li class="{{ $isComponent ? 'active' : '' }}">
                            <a href="{{ route('components.index') }}" style="border-radius: 6px; padding: 7px 12px;">
                                <i class="fa-solid fa-microchip fa-fw" style="margin-right: 6px;"></i> Komponen &amp; Sparepart
                            </a>
                        </li>
                        @endcan
                        @can('view', \App\Models\Consumable::class)
                        <li class="{{ $isConsumable ? 'active' : '' }}">
                            <a href="{{ url('consumables') }}" style="border-radius: 6px; padding: 7px 12px;">
                                <i class="fa-solid fa-box-open fa-fw" style="margin-right: 6px;"></i> Barang Habis Pakai
                            </a>
                        </li>
                        @endcan
                    </ul>
                </div>
                @endif
            </div>

            <!-- Right Side: Minimalist Filter & Single Primary Action CTA -->
            <div class="itam-inv-actions">
            @if($isHardware)
            <!-- Minimalist Filter Icon Trigger & Popover -->
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; position: relative;" id="itamFilterWrapper">
                @if(!empty($activeFilterChips))
                    <div style="display: flex; align-items: center; gap: 5px; flex-wrap: wrap;">
                        @foreach($activeFilterChips as $chip)
                            @php
                                $remainingQuery = collect(request()->query())->except([$chip['key']])->filter(fn ($v) => $v !== null && $v !== '')->toArray();
                                $removeUrl = url('hardware') . (!empty($remainingQuery) ? '?' . http_build_query($remainingQuery) : '');
                            @endphp
                            <span style="display: inline-flex; align-items: center; gap: 5px; font-size: 11px; font-weight: 600; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 999px; padding: 3px 9px;">
                                {{ $chip['label'] }}
                                <a href="{{ $removeUrl }}" title="Hapus filter ini" style="color: #3b82f6; text-decoration: none; font-weight: 700; line-height: 1;">&times;</a>
                            </span>
                        @endforeach
                    </div>
                    <a href="{{ url('hardware') }}" class="btn btn-xs btn-default" title="Reset semua filter" style="border-radius: 7px; padding: 5px 8px; color: #64748b; border-color: #e2e8f0;">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif

                <button type="button" id="itamFilterToggle" class="btn btn-sm {{ $activeFilterCount > 0 ? 'btn-info' : 'btn-default' }}" style="font-weight: 600; border-radius: 7px; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px;" aria-expanded="false" aria-controls="itamFilterPopover">
                    <i class="fa-solid fa-sliders"></i>
                    <span>Filter</span>
                    @if($activeFilterCount > 0)
                        <span class="badge" style="background: rgba(255,255,255,0.28); color: #fff; font-size: 11px; padding: 2px 6px;">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                <div id="itamFilterPopover" style="display: none; position: absolute; right: 0; top: calc(100% + 8px); width: 300px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; box-shadow: 0 10px 28px rgba(15,23,42,0.14); padding: 14px 16px; z-index: 1060;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid #f1f5f9;">
                        <span style="font-weight: 700; font-size: 13px; color: #1e293b;">
                            <i class="fa-solid fa-filter text-primary" style="margin-right: 5px;"></i> Filter Perangkat IT
                        </span>
                        <button type="button" id="itamFilterClose" style="background: none; border: none; color: #94a3b8; font-size: 14px; cursor: pointer; padding: 0 4px;" aria-label="Tutup">&times;</button>
                    </div>

                    <form method="GET" action="{{ url('hardware') }}">
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label for="itam_filter_status" style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Status Perangkat</label>
                            <select name="status_type" id="itam_filter_status" class="form-control input-sm" style="border-radius: 6px;">
                                <option value="">Semua Status</option>
                                <option value="RTD" {{ $currentStatus === 'RTD' ? 'selected' : '' }}>Siap Digunakan (RTD)</option>
                                <option value="Deployed" {{ $currentStatus === 'Deployed' ? 'selected' : '' }}>Sedang Dipakai (Deployed)</option>
                                <option value="Pending" {{ $currentStatus === 'Pending' ? 'selected' : '' }}>Tertunda (Pending)</option>
                                <option value="Undeployable" {{ $currentStatus === 'Undeployable' ? 'selected' : '' }}>Rusak / Tidak Layak</option>
                                <option value="Archived" {{ $currentStatus === 'Archived' ? 'selected' : '' }}>Diarsipkan</option>
                            </select>
                        </div>

                        <div class="form-group" style="margin-bottom: 10px;">
                            <label for="itam_filter_category" style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Kategori Perangkat</label>
                            <select name="category_id" id="itam_filter_category" class="form-control input-sm" style="border-radius: 6px;">
                                <option value="">Semua Kategori</option>
                                @foreach($assetCategories as $cat)
                                    <option value="{{ $cat->id }}" {{ (string) $currentCategory === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group" style="margin-bottom: 10px;">
                            <label for="itam_filter_department" style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Departemen / Divisi</label>
                            <select name="department_id" id="itam_filter_department" class="form-control input-sm" style="border-radius: 6px;">
                                <option value="">Semua Departemen</option>
                                @foreach($departmentsList as $dept)
                                    <option value="{{ $dept->id }}" {{ (string) $currentDepartment === (string) $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group" style="margin-bottom: 14px;">
                            <label for="itam_filter_location" style="font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px;">Lokasi</label>
                            <select name="location_id" id="itam_filter_location" class="form-control input-sm" style="border-radius: 6px;">
                                <option value="">Semua Lokasi</option>
                                @foreach($locationsList as $loc)
                                    <option value="{{ $loc->id }}" {{ (string) $currentLocation === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 8px; border-top: 1px solid #f1f5f9;">
                            <a href="{{ url('hardware') }}" class="btn btn-default btn-xs" style="border-radius: 6px; padding: 5px 10px;">Reset</a>
                            <button type="submit" class="btn btn-primary btn-xs" style="border-radius: 6px; padding: 5px 14px; font-weight: 600;">Terapkan</button>
                        </div>
                    </form>
                </div>
            </div>

            <script nonce="{{ csrf_token() }}">
                (function () {
                    var toggle = document.getElementById('itamFilterToggle');
                    var popover = document.getElementById('itamFilterPopover');
                    var closeBtn = document.getElementById('itamFilterClose');
                    var wrapper = document.getElementById('itamFilterWrapper');
                    if (!toggle || !popover) return;

                    function setOpen(open) {
                        popover.style.display = open ? 'block' : 'none';
                        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                    }

                    toggle.addEventListener('click', function (e) {
                        e.stopPropagation();
                        setOpen(popover.style.display !== 'block');
                    });

                    if (closeBtn) {
                        closeBtn.addEventListener('click', function () { setOpen(false); });
                    }

                    document.addEventListener('click', function (e) {
                        if (wrapper && !wrapper.contains(e.target)) {
                            setOpen(false);
                        }
                    });

                    document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape') {
                            setOpen(false);
                        }
                    });
                })();
            </script>
            @endif

            @if($isHardware)
                @can('create', \App\Models\Asset::class)
                    <a href="{{ route('hardware.create') }}" class="btn btn-sm btn-primary" style="font-weight: 600; border-radius: 7px; padding: 6px 13px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-plus" style="font-size: 11px;"></i> Tambah Perangkat
                    </a>
                @endcan
            @elseif($isLicense)
                @can('create', \App\Models\License::class)
                    <a href="{{ route('licenses.create') }}" class="btn btn-sm btn-primary" style="font-weight: 600; border-radius: 7px; padding: 6px 13px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-plus" style="font-size: 11px;"></i> Tambah Lisensi
                    </a>
                @endcan
            @elseif($isAccessory)
                @can('create', \App\Models\Accessory::class)
                    <a href="{{ route('accessories.create') }}" class="btn btn-sm btn-primary" style="font-weight: 600; border-radius: 7px; padding: 6px 13px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-plus" style="font-size: 11px;"></i> Tambah Aksesoris
                    </a>
                @endcan
            @elseif($isComponent)
                @can('create', \App\Models\Component::class)
                    <a href="{{ route('components.create') }}" class="btn btn-sm btn-primary" style="font-weight: 600; border-radius: 7px; padding: 6px 13px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-plus" style="font-size: 11px;"></i> Tambah Komponen
                    </a>
                @endcan
            @elseif($isConsumable)
                @can('create', \App\Models\Consumable::class)
                    <a href="{{ route('consumables.create') }}" class="btn btn-sm btn-primary" style="font-weight: 600; border-radius: 7px; padding: 6px 13px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-plus" style="font-size: 11px;"></i> Tambah Barang Habis Pakai
                    </a>
                @endcan
            @endif
            </div>
        </div>
    </div>
</div>
