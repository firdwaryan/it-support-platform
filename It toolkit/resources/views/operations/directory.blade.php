@extends('layouts.app', ['title' => 'Direktori Remote & Ekstensi'])

@section('content')
    @php
        $hasActiveFilter = $q !== '' || $selectedDepartment !== null || $selectedLocation !== null || $focus !== '';
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Direktori Remote &amp; Perangkat</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Direktori Remote &amp; Ekstensi
                </h1>
            </div>

            <div class="no-print flex shrink-0 flex-wrap items-center gap-2">
                <x-ui.export-menu
                    :xlsx-url="route('directory.export-xlsx', request()->only(['q', 'department', 'location']))"
                    :docx-url="route('directory.export-docx', request()->only(['q', 'department', 'location']))"
                    :csv-url="route('directory.export-csv', request()->only(['q', 'department', 'location']))"
                />

                @if ($itamStatus['is_connected'] && is_string($itamStatus['url']))
                    <x-ui.button variant="secondary" size="sm" :href="route('itam.sso', ['next' => '/hardware'])" target="_blank" rel="noopener noreferrer">
                        <span>Kelola di ITAM</span>
                        <x-ui.icon name="external-link" :size="13" />
                    </x-ui.button>
                @endif
            </div>
        </div>

        {{-- Pencarian & Filter --}}
        <form method="GET" action="{{ route('directory') }}" class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
            <div class="min-w-0 flex-1">
                <x-ui.input
                    type="search"
                    name="q"
                    icon="search"
                    class="ui-input-field"
                    :value="$q"
                    placeholder="Cari nama karyawan, lokasi, IP, MAC, ekstensi, AnyDesk, Remote IP, atau hostname..."
                    aria-label="Cari direktori remote"
                />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select name="focus" class="ui-select w-full sm:w-44" aria-label="Filter tipe koneksi" onchange="this.form.submit()">
                    <option value="">Semua Perangkat</option>
                    <option value="remote" @selected($focus === 'remote')>Siap Remote (IP / AnyDesk)</option>
                    <option value="phone" @selected($focus === 'phone')>Ekstensi IP Phone</option>
                </select>

                <select name="department" class="ui-select w-full sm:w-48" aria-label="Filter departemen" onchange="this.form.submit()">
                    <option value="">Semua Departemen</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" @selected($selectedDepartment === $dept->id)>{{ $dept->name }}</option>
                    @endforeach
                </select>

                <select name="location" class="ui-select w-full sm:w-40" aria-label="Filter lokasi" onchange="this.form.submit()">
                    <option value="">Semua Lokasi</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected($selectedLocation === $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>

                <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                @if ($hasActiveFilter)
                    <x-ui.button variant="ghost" size="sm" :href="route('directory')">
                        <x-ui.icon name="x" :size="13" />
                        <span>Reset</span>
                    </x-ui.button>
                @endif
            </div>
        </form>

        {{-- Daftar Direktori --}}
        @if ($assets->isEmpty())
            <div class="py-12 text-center">
                <p class="text-sm font-medium" style="color: var(--text-primary);">
                    {{ $hasActiveFilter ? 'Tidak ada perangkat yang cocok dengan pencarian.' : 'Belum ada data aset di ITAM untuk ditampilkan.' }}
                </p>
            </div>
        @else
            <div class="script-list">
                @foreach ($assets as $asset)
                    @php
                        $ip = $asset->_snipeit_ip_address_2 ?? null;
                        $mac = $asset->_snipeit_mac_address_1 ?? null;
                        $hostname = $asset->hostnameValue();
                        $logon = $asset->_snipeit_user_logon_7 ?? null;
                        $anydesk = $asset->_snipeit_anydesk_id_8 ?? null;
                        $remoteIp = $asset->_snipeit_remote_ip_rustdesk_22 ?? null;
                        $ext = $asset->_snipeit_ekstensi_ip_phone_9 ?? null;
                        $network = $asset->_snipeit_jaringan_koneksi_10 ?? null;
                        $internet = $asset->_snipeit_akses_internet_11 ?? null;
                        $avStatus = $asset->_snipeit_status_antivirus_20 ?? null;

                        $assetUrl = ($itamStatus['is_connected'] && auth()->user()?->hasPermission('itam.view'))
                            ? route('itam.sso', ['next' => '/hardware/' . $asset->id])
                            : route('itam.show', $asset);
                    @endphp
                    <article class="script-row">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a
                                    href="{{ $assetUrl }}"
                                    @if ($itamStatus['is_connected'] && auth()->user()?->hasPermission('itam.view'))
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    @endif
                                    class="script-row-link text-sm font-medium leading-snug"
                                    style="color: var(--text-primary);"
                                >
                                    {{ $asset->assignee?->name ?? $asset->displayName() }}
                                </a>

                                @if ($asset->department)
                                    <span class="text-xs" style="color: var(--text-secondary);">{{ $asset->department->name }}</span>
                                @endif
                                @if ($asset->location)
                                    <span class="text-xs" style="color: var(--text-muted);">&middot; {{ $asset->location->name }}</span>
                                @endif
                                @if ($avStatus)
                                    <x-ui.badge :tone="strtolower($avStatus) === 'active' ? 'available' : 'danger'">
                                        AV: {{ $avStatus }}
                                    </x-ui.badge>
                                @endif
                            </div>

                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs" style="color: var(--text-muted);">
                                @if ($hostname)
                                    <span class="font-mono">{{ $hostname }}</span>
                                @endif
                                @if ($logon)
                                    <span>&middot; Logon: <span class="font-mono">{{ $logon }}</span></span>
                                @endif
                                @if ($asset->model)
                                    <span>&middot; {{ $asset->model->name }}</span>
                                @endif
                                @if ($network)
                                    <span>&middot; {{ $network }}</span>
                                @endif
                                @if ($internet)
                                    <span>&middot; Internet: {{ $internet }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="script-row-action flex flex-wrap items-center gap-1.5">
                            @if ($hostname)
                                <button type="button" class="ui-btn ui-btn-ghost ui-btn-sm font-mono" data-copy-text="{{ $hostname }}" title="Salin Hostname">
                                    <span>Host: {{ $hostname }}</span>
                                    <x-ui.icon name="copy" :size="12" />
                                </button>
                            @endif

                            @if ($ip)
                                <button type="button" class="ui-btn ui-btn-secondary ui-btn-sm font-mono" data-copy-text="{{ $ip }}" title="Salin IP LAN">
                                    <span>IP: {{ $ip }}</span>
                                    <x-ui.icon name="copy" :size="12" />
                                </button>
                            @endif

                            @if ($mac)
                                <button type="button" class="ui-btn ui-btn-ghost ui-btn-sm font-mono" data-copy-text="{{ $mac }}" title="Salin MAC Address">
                                    <span>MAC: {{ $mac }}</span>
                                    <x-ui.icon name="copy" :size="12" />
                                </button>
                            @endif

                            @if ($anydesk)
                                <button type="button" class="ui-btn ui-btn-secondary ui-btn-sm font-mono" data-copy-text="{{ $anydesk }}" title="Salin AnyDesk ID">
                                    <span>AnyDesk: {{ $anydesk }}</span>
                                    <x-ui.icon name="copy" :size="12" />
                                </button>
                            @endif

                            @if ($remoteIp)
                                <button type="button" class="ui-btn ui-btn-secondary ui-btn-sm font-mono" data-copy-text="{{ $remoteIp }}" title="Salin Remote IP / RustDesk">
                                    <span>Remote: {{ $remoteIp }}</span>
                                    <x-ui.icon name="copy" :size="12" />
                                </button>
                            @endif

                            @if ($ext)
                                <button type="button" class="ui-btn ui-btn-secondary ui-btn-sm font-mono" data-copy-text="{{ $ext }}" title="Salin Ekstensi IP Phone">
                                    <span>Ext: {{ $ext }}</span>
                                    <x-ui.icon name="copy" :size="12" />
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div>
                {{ $assets->links() }}
            </div>
        @endif
    </div>
@endsection
