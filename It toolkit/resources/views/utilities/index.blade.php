@extends('layouts.app', ['title' => 'IT Utilities'])

@section('content')
    @php
        $defaultIp = '192.168.10.1';
        if (! empty($profile['network_gateway']) && preg_match('/(\d{1,3}(?:\.\d{1,3}){3})/', $profile['network_gateway'], $m)) {
            $defaultIp = $m[1];
        }
        $defaultHostnamePattern = $profile['hostname_standard'] ?: '{TYPE}-{DEPT}-{NO}';

        $utilityTools = [
            [
                'id' => 'subnet',
                'title' => 'Kalkulator IPv4 Subnet & CIDR',
                'category' => 'network',
                'category_label' => 'Jaringan',
                'summary' => 'Network, broadcast, mask & rentang host',
            ],
            [
                'id' => 'raid',
                'title' => 'Kalkulator Kapasitas RAID',
                'category' => 'storage',
                'category_label' => 'Storage',
                'summary' => 'Kapasitas bersih & toleransi disk',
            ],
            [
                'id' => 'transfer',
                'title' => 'Estimasi Waktu Transfer & GiB',
                'category' => 'storage',
                'category_label' => 'Storage',
                'summary' => 'Durasi salin data & konversi biner',
            ],
            [
                'id' => 'hostname',
                'title' => 'Generator Hostname Perangkat',
                'category' => 'identity',
                'category_label' => 'Identitas',
                'summary' => 'Standar nama komputer perusahaan',
            ],
            [
                'id' => 'password',
                'title' => 'Generator Password Sementara',
                'category' => 'identity',
                'category_label' => 'Keamanan',
                'summary' => 'Password lokal bebas karakter ambigu',
            ],
            [
                'id' => 'mac',
                'title' => 'Format MAC Address',
                'category' => 'network',
                'category_label' => 'Jaringan',
                'summary' => 'Konversi format Linux, Windows & Cisco',
            ],
            [
                'id' => 'codec',
                'title' => 'Base64 & Unix Timestamp',
                'category' => 'identity',
                'category_label' => 'Utilitas',
                'summary' => 'Encode/decode Base64 & waktu epoch lokal',
            ],
            [
                'id' => 'ipmap',
                'title' => 'Peta IP Subnet 192.168.1.x',
                'category' => 'network',
                'category_label' => 'Jaringan',
                'summary' => 'Cek IP kosong, terpakai & duplikat dari ITAM',
            ],
            [
                'id' => 'netcmd',
                'title' => 'Generator netsh & net use',
                'category' => 'network',
                'category_label' => 'Jaringan',
                'summary' => 'Perintah IP statis & mapping folder share',
            ],
            [
                'id' => 'ipparser',
                'title' => 'Parser ipconfig / arp & RSSI Wi-Fi',
                'category' => 'network',
                'category_label' => 'Jaringan',
                'summary' => 'Ekstrak IP/MAC/APIPA & cek sinyal dBm Wi-Fi',
            ],
            [
                'id' => 'cctv',
                'title' => 'Kalkulator CCTV & Daya UPS',
                'category' => 'storage',
                'category_label' => 'Storage',
                'summary' => 'Estimasi TB rekaman NVR & backup baterai UPS',
            ],
            [
                'id' => 'rdpgen',
                'title' => 'Generator .RDP & Cek Port',
                'category' => 'system',
                'category_label' => 'Sistem',
                'summary' => 'Buat file .rdp siap klik & Test-NetConnection',
            ],
            [
                'id' => 'upgrade',
                'title' => 'Skor Upgrade PC & Checklist Install',
                'category' => 'system',
                'category_label' => 'Sistem',
                'summary' => 'Audit kelayakan RAM/SSD/OS & checklist format',
            ],
        ];
    @endphp

    <div class="space-y-6">
        <div>
            <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>IT Utilities</span>
            </div>

            <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                IT Utilities
            </h1>
        </div>

        <x-utilities.nav />

        {{-- Master-Detail Workbench (Minimalis, tanpa kotak bertumpuk) --}}
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start" data-utility-workbench>
            {{-- Panel Kiri: Pencarian, Tab Kategori & Daftar Alat --}}
            <aside class="space-y-3 lg:col-span-4">
                <div class="space-y-2">
                    <x-ui.input
                        type="search"
                        icon="search"
                        class="ui-input-field"
                        placeholder="Cari alat utilitas..."
                        aria-label="Cari alat utilitas"
                        data-utility-search
                    />

                    <select class="ui-select" aria-label="Filter kategori alat" data-utility-cat-select>
                        <option value="all">Semua Kategori ({{ count($utilityTools) }})</option>
                        <option value="network">Jaringan</option>
                        <option value="storage">Storage</option>
                        <option value="identity">Identitas &amp; Utilitas</option>
                        <option value="system">Sistem &amp; Diagnostik</option>
                    </select>
                </div>

                <div class="script-list" data-utility-list>
                    @foreach ($utilityTools as $index => $tool)
                        <button
                            type="button"
                            class="script-row w-full text-left"
                            data-utility-trigger="{{ $tool['id'] }}"
                            data-utility-category="{{ $tool['category'] }}"
                            data-utility-keywords="{{ strtolower($tool['title'].' '.$tool['category_label'].' '.$tool['summary']) }}"
                            aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium" style="color: var(--text-primary);">
                                    {{ $tool['title'] }}
                                </span>
                                <span class="mt-0.5 block text-xs" style="color: var(--text-muted);">
                                    {{ $tool['summary'] }}
                                </span>
                            </span>
                            <span class="script-row-chevron flex h-6 w-5 shrink-0 items-center justify-center" aria-hidden="true">
                                <x-ui.icon name="chevron-right" :size="14" />
                            </span>
                        </button>
                    @endforeach
                </div>

                <p class="hidden py-4 text-center text-xs" style="color: var(--text-muted);" data-utility-empty>
                    Tidak ada alat yang cocok dengan pencarian.
                </p>
            </aside>

            {{-- Panel Kanan: Ruang Kerja Alat Aktif (1 kontainer bersih, tanpa kotak dalam kotak) --}}
            <div class="lg:col-span-8">
                {{-- 1. Kalkulator IPv4 Subnet / CIDR --}}
                <section class="ui-section" data-subnet-calc data-utility-panel="subnet" aria-labelledby="calc-subnet-heading">
                    <div class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 id="calc-subnet-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Kalkulator IPv4 Subnet &amp; CIDR
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                Hitung alamat jaringan, broadcast, subnet mask, dan rentang IP host aktif secara instan.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label for="subnet-ip" class="ui-field-label">Alamat IPv4</label>
                                <x-ui.input
                                    id="subnet-ip"
                                    type="text"
                                    class="ui-input-field font-mono"
                                    :value="$defaultIp"
                                    placeholder="192.168.10.1"
                                    data-subnet-ip
                                />
                                <p class="ui-field-error hidden" data-subnet-error></p>
                            </div>

                            <div>
                                <label for="subnet-cidr" class="ui-field-label">Prefix (CIDR)</label>
                                <x-ui.select id="subnet-cidr" data-subnet-cidr>
                                    @for ($c = 8; $c <= 32; $c++)
                                        <option value="{{ $c }}" @selected($c === 24)>/{{ $c }}</option>
                                    @endfor
                                </x-ui.select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-x-6 gap-y-4 border-t pt-4 sm:grid-cols-3" style="border-color: var(--border-subtle);">
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Network Address</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-primary);" data-out-network>-</p>
                            </div>
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Broadcast Address</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-primary);" data-out-broadcast>-</p>
                            </div>
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Subnet Mask</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-primary);" data-out-mask>-</p>
                            </div>
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Wildcard Mask</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-primary);" data-out-wildcard>-</p>
                            </div>
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Host Aktif</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-primary);" data-out-hosts>-</p>
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <p class="text-[11px]" style="color: var(--text-muted);">Rentang Host</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-primary);" data-out-range>-</p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 2. Kalkulator Kapasitas RAID --}}
                <section class="ui-section hidden" data-raid-calc data-utility-panel="raid" aria-labelledby="calc-raid-heading">
                    <div class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 id="calc-raid-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Kalkulator Kapasitas RAID
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                Hitung kapasitas terpakai dan toleransi kerusakan disk untuk server/NAS.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label for="raid-level" class="ui-field-label">Level</label>
                                <x-ui.select id="raid-level" data-raid-level>
                                    <option value="raid0">RAID 0</option>
                                    <option value="raid1" selected>RAID 1</option>
                                    <option value="raid5">RAID 5</option>
                                    <option value="raid6">RAID 6</option>
                                    <option value="raid10">RAID 10</option>
                                </x-ui.select>
                            </div>
                            <div>
                                <label for="raid-count" class="ui-field-label">Jumlah Disk</label>
                                <x-ui.input id="raid-count" type="number" min="1" max="24" value="2" class="ui-input-field font-mono" data-raid-count />
                            </div>
                            <div>
                                <label for="raid-size" class="ui-field-label">Ukuran (GB)</label>
                                <x-ui.input id="raid-size" type="number" min="1" value="1000" class="ui-input-field font-mono" data-raid-size />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 border-t pt-4 text-xs sm:grid-cols-3" style="border-color: var(--border-subtle);">
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Kapasitas Terpakai</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-primary);" data-out-usable>-</p>
                            </div>
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Toleransi Rusak</p>
                                <p class="mt-0.5 text-xs font-medium" style="color: var(--text-primary);" data-out-fault>-</p>
                            </div>
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Efisiensi</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-secondary);" data-out-efficiency>-</p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 3. Estimasi Waktu Transfer & GiB --}}
                <section class="ui-section hidden" data-transfer-calc data-utility-panel="transfer" aria-labelledby="calc-transfer-heading">
                    <div class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 id="calc-transfer-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Estimasi Waktu Transfer &amp; Konversi GiB
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                Estimasi durasi backup atau salin data lewat jaringan (efisiensi realistis ~85%).
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="transfer-size" class="ui-field-label">Ukuran Data (GB)</label>
                                <x-ui.input id="transfer-size" type="number" min="1" value="50" class="ui-input-field font-mono" data-transfer-size />
                            </div>
                            <div>
                                <label for="transfer-speed" class="ui-field-label">Kecepatan Koneksi</label>
                                <x-ui.select id="transfer-speed" data-transfer-speed>
                                    <option value="20">Wi-Fi / Internet 20 Mbps</option>
                                    <option value="100" selected>LAN Fast Ethernet 100 Mbps</option>
                                    <option value="1000">LAN Gigabit 1 Gbps</option>
                                    <option value="2500">LAN 2.5 Gbps</option>
                                    <option value="4000">USB 3.0 (~500 MB/s)</option>
                                </x-ui.select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 border-t pt-4 text-xs sm:grid-cols-2" style="border-color: var(--border-subtle);">
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Perkiraan Waktu</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-primary);" data-out-time>-</p>
                            </div>
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Ukuran Biner</p>
                                <p class="mt-0.5 font-mono text-xs font-medium" style="color: var(--text-secondary);" data-out-gib>-</p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 4. Generator Hostname Perangkat --}}
                <section class="ui-section hidden" data-hostname-gen data-utility-panel="hostname" aria-labelledby="gen-hn-heading">
                    <div class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 id="gen-hn-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Generator Hostname Perangkat
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                Mengikuti standar penamaan perusahaan (maks. 15 karakter NetBIOS Windows).
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="hn-pattern" class="ui-field-label">Pola Standar</label>
                                <x-ui.input id="hn-pattern" type="text" class="ui-input-field font-mono" :value="$defaultHostnamePattern" data-hn-pattern />
                            </div>

                            <div>
                                <label for="hn-type" class="ui-field-label">Tipe</label>
                                <x-ui.select id="hn-type" data-hn-type>
                                    <option value="LT">LT (Laptop)</option>
                                    <option value="PC">PC (Desktop)</option>
                                    <option value="SRV">SRV (Server)</option>
                                    <option value="PRN">PRN (Printer)</option>
                                </x-ui.select>
                            </div>

                            <div>
                                <label for="hn-dept" class="ui-field-label">Departemen</label>
                                <x-ui.select id="hn-dept" data-hn-dept>
                                    @forelse ($departments as $dept)
                                        <option value="{{ $dept->code }}">{{ $dept->code }} — {{ $dept->name }}</option>
                                    @empty
                                        <option value="IT">IT</option>
                                    @endforelse
                                </x-ui.select>
                            </div>

                            <div>
                                <label for="hn-loc" class="ui-field-label">Lokasi</label>
                                <x-ui.select id="hn-loc" data-hn-loc>
                                    @forelse ($locations as $loc)
                                        <option value="{{ $loc->code }}">{{ $loc->code }} — {{ $loc->name }}</option>
                                    @empty
                                        <option value="HQ">HQ</option>
                                    @endforelse
                                </x-ui.select>
                            </div>

                            <div>
                                <label for="hn-seq" class="ui-field-label">Nomor Urut</label>
                                <x-ui.input id="hn-seq" type="number" min="1" max="999" value="1" class="ui-input-field font-mono" data-hn-seq />
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-t pt-4" style="border-color: var(--border-subtle);">
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Hasil Hostname</p>
                                <code class="mt-0.5 block font-mono text-sm font-semibold" style="color: var(--text-primary);" data-hn-output>LT-IT-001</code>
                            </div>
                            <x-ui.button variant="secondary" size="sm" data-hn-copy>
                                <x-ui.icon name="copy" :size="13" />
                                <span>Salin</span>
                            </x-ui.button>
                        </div>
                    </div>
                </section>

                {{-- 5. Generator Password Sementara --}}
                <section class="ui-section hidden" data-password-gen data-utility-panel="password" aria-labelledby="gen-pw-heading">
                    <div class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 id="gen-pw-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Generator Password Sementara
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                Dibuat lokal di browser (tanpa dikirim ke server) tanpa karakter membingungkan (<code class="font-mono">0/O/l/1</code>).
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-4">
                            <div class="w-36">
                                <label for="pw-length" class="ui-field-label">Panjang</label>
                                <x-ui.select id="pw-length" data-pw-length>
                                    <option value="12">12 karakter</option>
                                    <option value="14" selected>14 karakter</option>
                                    <option value="16">16 karakter</option>
                                    <option value="20">20 karakter</option>
                                </x-ui.select>
                            </div>

                            <label class="mt-5 flex cursor-pointer items-center gap-2 text-xs" style="color: var(--text-primary);">
                                <input type="checkbox" class="ui-checkbox" checked data-pw-symbols />
                                <span>Sertakan simbol</span>
                            </label>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-t pt-4" style="border-color: var(--border-subtle);">
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px]" style="color: var(--text-muted);">Password Dihasilkan</p>
                                <code class="mt-0.5 block truncate font-mono text-sm font-semibold" style="color: var(--text-primary);" data-pw-output>-</code>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <x-ui.button variant="ghost" size="sm" data-pw-generate>
                                    <span>Buat Ulang</span>
                                </x-ui.button>
                                <x-ui.button variant="secondary" size="sm" data-pw-copy>
                                    <x-ui.icon name="copy" :size="13" />
                                    <span>Salin</span>
                                </x-ui.button>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 6. Format MAC Address --}}
                <section class="ui-section hidden" data-mac-gen data-utility-panel="mac" aria-labelledby="gen-mac-heading">
                    <div class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 id="gen-mac-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Format MAC Address
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                Ubah format MAC Address antar perangkat (Mikrotik/Linux, Windows, dan Cisco) dalam 1 klik.
                            </p>
                        </div>

                        <div>
                            <label for="mac-input" class="ui-field-label">MAC Address</label>
                            <x-ui.input
                                id="mac-input"
                                type="text"
                                class="ui-input-field font-mono"
                                value="AA:BB:CC:11:22:33"
                                placeholder="AA:BB:CC:11:22:33 atau aabb.cc11.2233"
                                data-mac-input
                            />
                            <p class="ui-field-error hidden" data-mac-error></p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 border-t pt-4 sm:grid-cols-2" style="border-color: var(--border-subtle);">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[11px]" style="color: var(--text-muted);">Titik Dua (Linux / Mikrotik)</p>
                                    <code class="mt-0.5 block font-mono text-xs font-medium" style="color: var(--text-primary);" data-mac-colon>-</code>
                                </div>
                                <x-ui.button variant="ghost" size="icon" data-mac-copy-target="[data-mac-colon]" aria-label="Salin format titik dua">
                                    <x-ui.icon name="copy" :size="13" />
                                </x-ui.button>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[11px]" style="color: var(--text-muted);">Strip (Windows)</p>
                                    <code class="mt-0.5 block font-mono text-xs font-medium" style="color: var(--text-primary);" data-mac-dash>-</code>
                                </div>
                                <x-ui.button variant="ghost" size="icon" data-mac-copy-target="[data-mac-dash]" aria-label="Salin format strip">
                                    <x-ui.icon name="copy" :size="13" />
                                </x-ui.button>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[11px]" style="color: var(--text-muted);">Cisco (4-Digit Dot)</p>
                                    <code class="mt-0.5 block font-mono text-xs font-medium" style="color: var(--text-primary);" data-mac-cisco>-</code>
                                </div>
                                <x-ui.button variant="ghost" size="icon" data-mac-copy-target="[data-mac-cisco]" aria-label="Salin format Cisco">
                                    <x-ui.icon name="copy" :size="13" />
                                </x-ui.button>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[11px]" style="color: var(--text-muted);">Polos (Tanpa Pemisah)</p>
                                    <code class="mt-0.5 block font-mono text-xs font-medium" style="color: var(--text-primary);" data-mac-bare>-</code>
                                </div>
                                <x-ui.button variant="ghost" size="icon" data-mac-copy-target="[data-mac-bare]" aria-label="Salin format polos">
                                    <x-ui.icon name="copy" :size="13" />
                                </x-ui.button>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 7. Base64 & Unix Timestamp --}}
                <section class="ui-section hidden" data-codec-tool data-utility-panel="codec" aria-labelledby="gen-codec-heading">
                    <div class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 id="gen-codec-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Base64 &amp; Unix Timestamp
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                Encode/decode Base64 serta konversi timestamp log server secara lokal di browser.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="b64-plain" class="ui-field-label">Teks Biasa</label>
                                <textarea id="b64-plain" rows="3" class="ui-textarea font-mono text-xs" placeholder="Ketik teks untuk di-encode..." data-b64-plain></textarea>
                            </div>
                            <div>
                                <label for="b64-encoded" class="ui-field-label">Base64</label>
                                <textarea id="b64-encoded" rows="3" class="ui-textarea font-mono text-xs" placeholder="Tempel Base64 untuk di-decode..." data-b64-encoded></textarea>
                            </div>
                        </div>
                        <p class="ui-field-error hidden" data-b64-error></p>

                        <div class="space-y-3 border-t pt-4" style="border-color: var(--border-subtle);">
                            <div class="flex flex-wrap items-end gap-2">
                                <div class="min-w-[180px] flex-1">
                                    <label for="ts-input" class="ui-field-label">Unix Timestamp (detik / milidetik)</label>
                                    <x-ui.input id="ts-input" type="text" class="ui-input-field font-mono" data-ts-input />
                                </div>
                                <x-ui.button type="button" variant="secondary" size="sm" data-ts-now>
                                    <span>Waktu Sekarang</span>
                                </x-ui.button>
                            </div>

                            <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                                <div>
                                    <p class="text-[11px]" style="color: var(--text-muted);">Waktu Lokal</p>
                                    <p class="mt-0.5 font-mono font-medium" style="color: var(--text-primary);" data-ts-local>-</p>
                                </div>
                                <div>
                                    <p class="text-[11px]" style="color: var(--text-muted);">ISO / UTC</p>
                                    <p class="mt-0.5 font-mono font-medium" style="color: var(--text-secondary);" data-ts-utc>-</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- 8. Peta IP Subnet 192.168.1.x (ITAM Live) --}}
                <section class="ui-section hidden" data-ipmap-tool data-utility-panel="ipmap" aria-labelledby="tool-ipmap-heading">
                    <div class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 id="tool-ipmap-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Peta IP Subnet 192.168.1.1 – .254 (Data ITAM)
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                Menampilkan IP terpakai, kosong, dan duplikat berdasarkan data perangkat di ITAM.
                            </p>
                        </div>

                        <div class="grid grid-cols-3 gap-3 border-b pb-4 text-center" style="border-color: var(--border-subtle);">
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Terpakai</p>
                                <p class="mt-0.5 text-lg font-semibold" style="color: var(--text-primary);" data-ipmap-used>0</p>
                            </div>
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Kosong (.1–.254)</p>
                                <p class="mt-0.5 text-lg font-semibold" style="color: #16a34a;" data-ipmap-free>254</p>
                            </div>
                            <div>
                                <p class="text-[11px]" style="color: var(--text-muted);">Duplikat</p>
                                <p class="mt-0.5 text-lg font-semibold" style="color: #dc2626;" data-ipmap-dup>0</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <input type="text" class="ui-input sm:col-span-2" placeholder="Cari IP (mis. 192.168.1.35) atau nama user..." data-ipmap-search>
                            <select class="ui-select" data-ipmap-filter>
                                <option value="all">Semua IP (.1–.254)</option>
                                <option value="free">Hanya Kosong</option>
                                <option value="used">Hanya Terpakai</option>
                                <option value="dup">Hanya Duplikat</option>
                            </select>
                        </div>

                        <div class="max-h-80 overflow-y-auto rounded-lg border p-3" style="border-color: var(--border-subtle);" data-ipmap-grid></div>
                    </div>
                </section>

                {{-- 9. Generator netsh Static IP & net use Mapping Drive --}}
                <section class="ui-section hidden" data-netcmd-tool data-utility-panel="netcmd" aria-labelledby="tool-netcmd-heading">
                    <div class="space-y-6 p-5 sm:p-6">
                        <div>
                            <h2 id="tool-netcmd-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Generator Perintah netsh Static IP &amp; net use Share
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                Siap copy-paste ke Command Prompt (Run as Administrator) saat konfigurasi PC baru atau remote user.
                            </p>
                        </div>

                        <div class="space-y-3 border-b pb-5" style="border-color: var(--border-subtle);">
                            <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">1. Set Static IP &amp; DNS (netsh)</p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <input type="text" class="ui-input font-mono text-xs" value="Ethernet" placeholder="Nama Adapter (Ethernet / Wi-Fi)" data-nc-iface>
                                <input type="text" class="ui-input font-mono text-xs" value="192.168.1.150" placeholder="IP Address" data-nc-ip>
                                <input type="text" class="ui-input font-mono text-xs" value="255.255.255.0" placeholder="Subnet Mask" data-nc-mask>
                                <input type="text" class="ui-input font-mono text-xs" value="192.168.1.251" placeholder="Default Gateway" data-nc-gw>
                                <input type="text" class="ui-input font-mono text-xs sm:col-span-2" value="192.168.1.251" placeholder="DNS Primary (opsional: 8.8.8.8)" data-nc-dns>
                            </div>
                            <pre class="overflow-x-auto rounded-lg border p-3 font-mono text-xs" style="border-color: var(--border-subtle); color: var(--text-primary);" data-nc-ip-out></pre>
                            <button type="button" class="ui-btn ui-btn-secondary text-xs" data-copy-target="nc-ip">Salin Perintah netsh</button>
                        </div>

                        <div class="space-y-3">
                            <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">2. Mapping Network Drive (net use)</p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <input type="text" class="ui-input font-mono text-xs" value="Z:" placeholder="Huruf Drive (Z:)" data-nc-drive>
                                <input type="text" class="ui-input font-mono text-xs sm:col-span-2" value="\\192.168.1.50\DataSharing" placeholder="Path UNC (\\IP\Folder)" data-nc-unc>
                            </div>
                            <pre class="overflow-x-auto rounded-lg border p-3 font-mono text-xs" style="border-color: var(--border-subtle); color: var(--text-primary);" data-nc-share-out></pre>
                            <button type="button" class="ui-btn ui-btn-secondary text-xs" data-copy-target="nc-share">Salin Perintah net use</button>
                        </div>
                    </div>
                </section>

                {{-- 10. Parser ipconfig / arp -a & Cek RSSI Wi-Fi --}}
                <section class="ui-section hidden" data-ipparser-tool data-utility-panel="ipparser" aria-labelledby="tool-ipparser-heading">
                    <div class="space-y-6 p-5 sm:p-6">
                        <div>
                            <h2 id="tool-ipparser-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Parser Output ipconfig / arp -a &amp; Penilai Sinyal Wi-Fi (RSSI)
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                Tempel hasil CMD user untuk mengekstrak IP/MAC/APIPA secara cepat, atau cek kualitas sinyal dBm Wi-Fi.
                            </p>
                        </div>

                        <div class="space-y-3 border-b pb-5" style="border-color: var(--border-subtle);">
                            <textarea rows="5" class="ui-input font-mono text-xs" placeholder="Tempel output 'ipconfig /all' atau 'arp -a' di sini..." data-ipp-input></textarea>
                            <div class="rounded-lg border p-3 text-xs" style="border-color: var(--border-subtle); color: var(--text-secondary);" data-ipp-out>
                                Menunggu input teks ipconfig / arp...
                            </div>
                        </div>

                        <div class="space-y-3">
                            <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">Penilai Sinyal Wi-Fi (RSSI dBm)</p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <input type="number" class="ui-input font-mono text-xs" value="-62" min="-100" max="-20" placeholder="RSSI (mis. -62)" data-rssi-val>
                                <select class="ui-select text-xs" data-rssi-band>
                                    <option value="2.4">Band 2.4 GHz</option>
                                    <option value="5">Band 5 GHz</option>
                                </select>
                            </div>
                            <p class="text-xs font-medium" style="color: var(--text-primary);" data-rssi-out>-</p>
                        </div>
                    </div>
                </section>

                {{-- 11. Kalkulator Storage CCTV & Kebutuhan Daya UPS --}}
                <section class="ui-section hidden" data-cctv-tool data-utility-panel="cctv" aria-labelledby="tool-cctv-heading">
                    <div class="space-y-6 p-5 sm:p-6">
                        <div>
                            <h2 id="tool-cctv-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Kalkulator Storage CCTV (NVR) &amp; Backup Daya UPS
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                Hitung estimasi HDD NVR untuk retensi rekaman harian serta ketahanan baterai UPS saat listrik padam.
                            </p>
                        </div>

                        <div class="space-y-3 border-b pb-5" style="border-color: var(--border-subtle);">
                            <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">1. Kapasitas HDD CCTV / NVR</p>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div>
                                    <label class="mb-1 block text-[11px]" style="color: var(--text-muted);">Jumlah Kamera</label>
                                    <input type="number" min="1" value="8" class="ui-input font-mono text-xs" data-cctv-cams>
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px]" style="color: var(--text-muted);">Resolusi</label>
                                    <select class="ui-select text-xs" data-cctv-res>
                                        <option value="2">2 MP (1080p)</option>
                                        <option value="4" selected>4 MP (2K)</option>
                                        <option value="8">8 MP (4K)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px]" style="color: var(--text-muted);">Codec</label>
                                    <select class="ui-select text-xs" data-cctv-codec>
                                        <option value="h265" selected>H.265 (Hemat)</option>
                                        <option value="h264">H.264</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px]" style="color: var(--text-muted);">Target Hari</label>
                                    <input type="number" min="1" value="30" class="ui-input font-mono text-xs" data-cctv-days>
                                </div>
                            </div>
                            <p class="text-sm font-semibold" style="color: var(--text-primary);" data-cctv-out>-</p>
                        </div>

                        <div class="space-y-3">
                            <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">2. Estimasi Beban &amp; Durasi Backup UPS</p>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-[11px]" style="color: var(--text-muted);">Kapasitas UPS (VA)</label>
                                    <input type="number" min="300" step="100" value="1200" class="ui-input font-mono text-xs" data-ups-va>
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px]" style="color: var(--text-muted);">Total Beban Perangkat (Watt)</label>
                                    <input type="number" min="20" step="10" value="250" class="ui-input font-mono text-xs" data-ups-watt>
                                </div>
                            </div>
                            <p class="text-sm font-semibold" style="color: var(--text-primary);" data-ups-out>-</p>
                        </div>
                    </div>
                </section>

                {{-- 12. Generator File .RDP & Test-NetConnection --}}
                <section class="ui-section hidden" data-rdpgen-tool data-utility-panel="rdpgen" aria-labelledby="tool-rdpgen-heading">
                    <div class="space-y-5 p-5 sm:p-6">
                        <div>
                            <h2 id="tool-rdpgen-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Generator Shortcut .RDP &amp; Uji Port 3389
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                Unduh file koneksi Remote Desktop (.rdp) siap klik atau salin perintah PowerShell untuk mengecek port RDP.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <input type="text" class="ui-input font-mono text-xs" value="192.168.1.35" placeholder="IP / Hostname Tujuan" data-rdp-host>
                            <input type="number" class="ui-input font-mono text-xs" value="3389" placeholder="Port (3389)" data-rdp-port>
                            <input type="text" class="ui-input font-mono text-xs" value="itsupport" placeholder="Username Windows" data-rdp-user>
                        </div>

                        <pre class="overflow-x-auto rounded-lg border p-3 font-mono text-xs" style="border-color: var(--border-subtle); color: var(--text-primary);" data-rdp-ps></pre>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="ui-btn ui-btn-primary text-xs" data-rdp-download>Unduh File .RDP</button>
                            <button type="button" class="ui-btn ui-btn-secondary text-xs" data-copy-target="rdp-ps">Salin Perintah Test-NetConnection</button>
                        </div>
                    </div>
                </section>

                {{-- 13. Skor Upgrade PC & Checklist Install Ulang --}}
                <section class="ui-section hidden" data-upgrade-tool data-utility-panel="upgrade" aria-labelledby="tool-upgrade-heading">
                    <div class="space-y-6 p-5 sm:p-6">
                        <div>
                            <h2 id="tool-upgrade-heading" class="text-sm font-semibold" style="color: var(--text-primary);">
                                Penilai Kelayakan / Upgrade PC &amp; Checklist Install Ulang
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-muted);">
                                Evaluasi cepat prioritas upgrade hardware PC kantor dan pantau kelengkapan sebelum format ulang Windows.
                            </p>
                        </div>

                        <div class="space-y-3 border-b pb-5" style="border-color: var(--border-subtle);">
                            <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">1. Audit Kelayakan Hardware &amp; Keamanan</p>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
                                <select class="ui-select text-xs" data-upg-ram>
                                    <option value="4">RAM 4 GB</option>
                                    <option value="8" selected>RAM 8 GB</option>
                                    <option value="16">RAM 16 GB+</option>
                                </select>
                                <select class="ui-select text-xs" data-upg-storage>
                                    <option value="HDD">Storage HDD</option>
                                    <option value="SSD" selected>Storage SSD</option>
                                </select>
                                <input type="number" min="0" max="100" value="95" class="ui-input font-mono text-xs" placeholder="Health %" data-upg-health>
                                <select class="ui-select text-xs" data-upg-os>
                                    <option value="win7">Windows 7</option>
                                    <option value="win10" selected>Windows 10</option>
                                    <option value="win11">Windows 11</option>
                                </select>
                                <select class="ui-select text-xs" data-upg-av>
                                    <option value="yes" selected>Antivirus Aktif</option>
                                    <option value="no">No Antivirus</option>
                                </select>
                            </div>
                            <div class="rounded-lg border p-3 text-xs" style="border-color: var(--border-subtle);" data-upg-out></div>
                        </div>

                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">2. Checklist Persiapan Install Ulang</p>
                                <span class="font-mono text-xs font-semibold" style="color: var(--text-primary);" data-chk-progress>0/6 selesai</span>
                            </div>
                            <div class="grid grid-cols-1 gap-2 text-xs sm:grid-cols-2" style="color: var(--text-secondary);">
                                <label class="flex items-center gap-2"><input type="checkbox" class="rounded" data-chk-item> Backup Desktop, Documents, Downloads</label>
                                <label class="flex items-center gap-2"><input type="checkbox" class="rounded" data-chk-item> Backup Profil Thunderbird / Outlook (.pst)</label>
                                <label class="flex items-center gap-2"><input type="checkbox" class="rounded" data-chk-item> Export Driver via DISM (C:\Driver_Backup)</label>
                                <label class="flex items-center gap-2"><input type="checkbox" class="rounded" data-chk-item> Export Profil Wi-Fi XML &amp; Printer (PrintBRM)</label>
                                <label class="flex items-center gap-2"><input type="checkbox" class="rounded" data-chk-item> Catat OEM Key / Lisensi Windows &amp; Office</label>
                                <label class="flex items-center gap-2"><input type="checkbox" class="rounded" data-chk-item> Catat IP Statis, Gateway &amp; Mapped Drive</label>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const root = document.querySelector('[data-utility-workbench]');
            if (!root) return;

            const triggers = Array.from(root.querySelectorAll('[data-utility-trigger]'));
            const panels = Array.from(root.querySelectorAll('[data-utility-panel]'));
            const catSelect = root.querySelector('[data-utility-cat-select]');
            const searchInput = root.querySelector('[data-utility-search]');
            const emptyState = root.querySelector('[data-utility-empty]');

            let activeCat = 'all';

            function selectTool(toolId, updateHash = true) {
                triggers.forEach((btn) => {
                    const isActive = btn.dataset.utilityTrigger === toolId;
                    btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    btn.style.backgroundColor = isActive ? 'var(--bg-surface-hover)' : '';
                });

                panels.forEach((panel) => {
                    panel.classList.toggle('hidden', panel.dataset.utilityPanel !== toolId);
                });

                if (updateHash && window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', '#tool=' + encodeURIComponent(toolId));
                }
            }

            function applyFilter() {
                const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
                let visibleCount = 0;
                let firstVisibleId = null;
                let activeIsVisible = false;

                triggers.forEach((btn) => {
                    const matchCat = activeCat === 'all' || btn.dataset.utilityCategory === activeCat;
                    const matchQuery = q === '' || (btn.dataset.utilityKeywords || '').includes(q);
                    const show = matchCat && matchQuery;
                    btn.classList.toggle('hidden', !show);
                    if (show) {
                        visibleCount++;
                        if (!firstVisibleId) firstVisibleId = btn.dataset.utilityTrigger;
                        if (btn.getAttribute('aria-pressed') === 'true') activeIsVisible = true;
                    }
                });

                if (emptyState) emptyState.classList.toggle('hidden', visibleCount > 0);
                if (!activeIsVisible && firstVisibleId) selectTool(firstVisibleId, false);
            }

            triggers.forEach((btn) => {
                btn.addEventListener('click', () => selectTool(btn.dataset.utilityTrigger));
            });

            if (catSelect) {
                catSelect.addEventListener('change', () => {
                    activeCat = catSelect.value || 'all';
                    applyFilter();
                });
            }

            if (searchInput) searchInput.addEventListener('input', applyFilter);

            const hashMatch = window.location.hash.match(/^#tool=([a-z0-9_-]+)/i);
            const initial = hashMatch && triggers.some((t) => t.dataset.utilityTrigger === hashMatch[1])
                ? hashMatch[1]
                : (triggers[0]?.dataset.utilityTrigger || 'subnet');
            selectTool(initial, false);
        })();

        // === Alat Baru: Peta IP, netsh/net use, Parser ipconfig, CCTV/UPS, .RDP, Upgrade ===
        (function () {
            const itamEntries = @json($itamIpEntries ?? []);

            const ipGrid = document.querySelector('[data-ipmap-grid]');
            if (ipGrid) {
                const byIp = {};
                itamEntries.forEach((e) => {
                    if (!byIp[e.ip]) byIp[e.ip] = [];
                    byIp[e.ip].push(e);
                });
                let used = 0, dup = 0;
                for (let i = 1; i <= 254; i++) {
                    const list = byIp['192.168.1.' + i] || [];
                    if (list.length > 0) used++;
                    if (list.length > 1) dup++;
                }
                document.querySelector('[data-ipmap-used]').textContent = String(used);
                document.querySelector('[data-ipmap-free]').textContent = String(254 - used);
                document.querySelector('[data-ipmap-dup]').textContent = String(dup);

                const searchEl = document.querySelector('[data-ipmap-search]');
                const filterEl = document.querySelector('[data-ipmap-filter]');
                const renderIpMap = () => {
                    const q = (searchEl.value || '').trim().toLowerCase();
                    const mode = filterEl.value || 'all';
                    const cells = [];
                    for (let i = 1; i <= 254; i++) {
                        const ip = '192.168.1.' + i;
                        const list = byIp[ip] || [];
                        const isUsed = list.length > 0;
                        const isDup = list.length > 1;
                        if (mode === 'free' && isUsed) continue;
                        if (mode === 'used' && !isUsed) continue;
                        if (mode === 'dup' && !isDup) continue;
                        const textBlob = (ip + ' ' + list.map((x) => x.label + ' ' + x.hostname).join(' ')).toLowerCase();
                        if (q && !textBlob.includes(q)) continue;
                        const bg = isDup ? 'rgba(220,38,38,0.15)' : (isUsed ? 'rgba(59,130,246,0.12)' : 'rgba(22,163,74,0.10)');
                        const bd = isDup ? '#dc2626' : (isUsed ? '#3b82f6' : 'var(--border-subtle)');
                        const label = isUsed ? list.map((x) => x.label).join(', ') : 'Kosong';
                        cells.push(`<div class="rounded border px-2 py-1.5 text-[11px]" style="background:${bg};border-color:${bd};"><span class="font-mono font-semibold">${ip}</span><div class="truncate opacity-80">${label}</div></div>`);
                    }
                    ipGrid.innerHTML = cells.length
                        ? `<div class="grid grid-cols-2 gap-1.5 sm:grid-cols-4">${cells.join('')}</div>`
                        : '<p class="py-4 text-center text-xs" style="color:var(--text-muted);">Tidak ada IP yang cocok.</p>';
                };
                searchEl.addEventListener('input', renderIpMap);
                filterEl.addEventListener('change', renderIpMap);
                renderIpMap();
            }

            const ncIface = document.querySelector('[data-nc-iface]');
            if (ncIface) {
                const ncIp = document.querySelector('[data-nc-ip]');
                const ncMask = document.querySelector('[data-nc-mask]');
                const ncGw = document.querySelector('[data-nc-gw]');
                const ncDns = document.querySelector('[data-nc-dns]');
                const ncDrive = document.querySelector('[data-nc-drive]');
                const ncUnc = document.querySelector('[data-nc-unc]');
                const ipOut = document.querySelector('[data-nc-ip-out]');
                const shareOut = document.querySelector('[data-nc-share-out]');
                const updateNetCmd = () => {
                    const iface = ncIface.value.trim() || 'Ethernet';
                    ipOut.textContent = `netsh interface ip set address "${iface}" static ${ncIp.value.trim()} ${ncMask.value.trim()} ${ncGw.value.trim()}\nnetsh interface ip set dns "${iface}" static ${ncDns.value.trim()}`;
                    shareOut.textContent = `net use ${ncDrive.value.trim() || 'Z:'} "${ncUnc.value.trim()}" /persistent:yes`;
                };
                [ncIface, ncIp, ncMask, ncGw, ncDns, ncDrive, ncUnc].forEach((el) => el.addEventListener('input', updateNetCmd));
                updateNetCmd();
            }

            const ippIn = document.querySelector('[data-ipp-input]');
            const ippOut = document.querySelector('[data-ipp-out]');
            if (ippIn && ippOut) {
                ippIn.addEventListener('input', () => {
                    const txt = ippIn.value || '';
                    if (!txt.trim()) { ippOut.textContent = 'Menunggu input teks ipconfig / arp...'; return; }
                    const ips = Array.from(new Set(txt.match(/\b\d{1,3}(?:\.\d{1,3}){3}\b/g) || []));
                    const macs = Array.from(new Set(txt.match(/\b[0-9a-fA-F]{2}(?:[:-][0-9a-fA-F]{2}){5}\b/g) || []));
                    const apipa = ips.filter((ip) => ip.startsWith('169.254.'));
                    ippOut.innerHTML = `<div><strong>IP Terdeteksi (${ips.length}):</strong> <span class="font-mono">${ips.slice(0, 15).join(', ') || '-'}</span></div>`
                        + `<div class="mt-1"><strong>MAC Address (${macs.length}):</strong> <span class="font-mono">${macs.slice(0, 10).join(', ') || '-'}</span></div>`
                        + (apipa.length ? `<div class="mt-1 font-semibold" style="color:#dc2626;">Peringatan: Ditemukan IP APIPA (${apipa.join(', ')}) — PC gagal mendapat IP dari DHCP/Router!</div>` : '');
                });
            }

            const rssiVal = document.querySelector('[data-rssi-val]');
            const rssiBand = document.querySelector('[data-rssi-band]');
            const rssiOut = document.querySelector('[data-rssi-out]');
            if (rssiVal && rssiBand && rssiOut) {
                const updateRssi = () => {
                    const v = parseInt(rssiVal.value || '-70', 10);
                    const b = rssiBand.value;
                    let q = 'Sangat Lemah (< -80 dBm)';
                    if (v >= -50) q = 'Sangat Kuat (-30 s/d -50 dBm)';
                    else if (v >= -60) q = 'Bagus (-50 s/d -60 dBm)';
                    else if (v >= -70) q = 'Cukup (-60 s/d -70 dBm)';
                    else if (v >= -80) q = 'Lemah (-70 s/d -80 dBm)';
                    const ch = b === '2.4' ? 'Gunakan channel 1, 6, atau 11 agar tidak saling bertabrakan.' : 'Band 5 GHz lebih stabil & cepat, pastikan tidak terhalang banyak dinding.';
                    rssiOut.textContent = `${q} — ${ch}`;
                };
                rssiVal.addEventListener('input', updateRssi);
                rssiBand.addEventListener('change', updateRssi);
                updateRssi();
            }

            const cams = document.querySelector('[data-cctv-cams]');
            if (cams) {
                const res = document.querySelector('[data-cctv-res]');
                const codec = document.querySelector('[data-cctv-codec]');
                const days = document.querySelector('[data-cctv-days]');
                const cctvOut = document.querySelector('[data-cctv-out]');
                const upsVa = document.querySelector('[data-ups-va]');
                const upsWatt = document.querySelector('[data-ups-watt]');
                const upsOut = document.querySelector('[data-ups-out]');
                const updateCctvUps = () => {
                    const mbpsMap = { '2_h265': 1.2, '4_h265': 2.2, '8_h265': 4.5, '2_h264': 2.5, '4_h264': 4.5, '8_h264': 9.0 };
                    const mbps = mbpsMap[`${res.value}_${codec.value}`] || 2.2;
                    const c = Math.max(1, parseInt(cams.value || '1', 10));
                    const d = Math.max(1, parseInt(days.value || '1', 10));
                    const tb = ((mbps * c * 86400 * d) / 8) / 1000000;
                    cctvOut.textContent = `Estimasi Kebutuhan Storage: ${tb.toFixed(2)} TB (Total Bitrate ~${(mbps * c).toFixed(1)} Mbps)`;

                    const va = Math.max(300, parseFloat(upsVa.value || '1200'));
                    const maxWatt = va * 0.6;
                    const loadW = Math.max(10, parseFloat(upsWatt.value || '250'));
                    const loadPct = Math.round((loadW / maxWatt) * 100);
                    const mins = Math.max(1, Math.round((maxWatt / loadW) * 12));
                    upsOut.textContent = `Beban: ${loadPct}% dari kapasitas aman (~${Math.round(maxWatt)}W) · Estimasi Backup: ~${mins} menit`;
                };
                [cams, res, codec, days, upsVa, upsWatt].forEach((el) => el.addEventListener('input', updateCctvUps));
                [res, codec].forEach((el) => el.addEventListener('change', updateCctvUps));
                updateCctvUps();
            }

            const rdpHost = document.querySelector('[data-rdp-host]');
            if (rdpHost) {
                const rdpPort = document.querySelector('[data-rdp-port]');
                const rdpUser = document.querySelector('[data-rdp-user]');
                const rdpPs = document.querySelector('[data-rdp-ps]');
                const rdpDl = document.querySelector('[data-rdp-download]');
                const updateRdp = () => {
                    rdpPs.textContent = `Test-NetConnection ${rdpHost.value.trim() || '192.168.1.35'} -Port ${rdpPort.value.trim() || '3389'}`;
                };
                [rdpHost, rdpPort, rdpUser].forEach((el) => el.addEventListener('input', updateRdp));
                updateRdp();
                rdpDl.addEventListener('click', () => {
                    const host = rdpHost.value.trim() || '192.168.1.35';
                    const port = rdpPort.value.trim() || '3389';
                    const user = rdpUser.value.trim();
                    const content = `full address:s:${host}:${port}\r\n` + (user ? `username:s:${user}\r\n` : '') + `prompt for credentials:i:1\r\n`;
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(new Blob([content], { type: 'application/x-rdp' }));
                    a.download = `${host}.rdp`;
                    a.click();
                });
            }

            const upgRam = document.querySelector('[data-upg-ram]');
            if (upgRam) {
                const upgStorage = document.querySelector('[data-upg-storage]');
                const upgHealth = document.querySelector('[data-upg-health]');
                const upgOs = document.querySelector('[data-upg-os]');
                const upgAv = document.querySelector('[data-upg-av]');
                const upgOut = document.querySelector('[data-upg-out]');
                const updateUpg = () => {
                    const rec = [];
                    if (upgStorage.value === 'HDD') rec.push('Upgrade HDD ke SSD SATA/NVMe agar booting & aplikasi jauh lebih cepat.');
                    if (parseInt(upgHealth.value || '100', 10) < 85) rec.push('Health storage di bawah 85% — segera backup & jadwalkan penggantian disk.');
                    if (parseInt(upgRam.value, 10) < 8) rec.push('Tambah RAM menjadi minimal 8 GB untuk multitasking Office/Browser.');
                    if (upgOs.value === 'win7') rec.push('OS masih Windows 7 (End of Support) — rencanakan migrasi ke Windows 10/11.');
                    if (upgAv.value === 'no') rec.push('Belum ada Antivirus aktif — segera pasang ESET Endpoint / Avira.');
                    upgOut.innerHTML = rec.length
                        ? `<ul class="list-disc pl-4 space-y-1">${rec.map((r) => `<li>${r}</li>`).join('')}</ul>`
                        : '<span class="font-semibold" style="color:#16a34a;">Layak Pakai — Tidak ada prioritas upgrade mendesak.</span>';
                };
                [upgRam, upgStorage, upgHealth, upgOs, upgAv].forEach((el) => el.addEventListener('change', updateUpg));
                upgHealth.addEventListener('input', updateUpg);
                updateUpg();

                const chks = Array.from(document.querySelectorAll('[data-chk-item]'));
                const prog = document.querySelector('[data-chk-progress]');
                const updateChk = () => {
                    const done = chks.filter((c) => c.checked).length;
                    prog.textContent = `${done}/${chks.length} selesai`;
                };
                chks.forEach((c) => c.addEventListener('change', updateChk));
            }

            document.querySelectorAll('[data-copy-target]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const map = { 'nc-ip': '[data-nc-ip-out]', 'nc-share': '[data-nc-share-out]', 'rdp-ps': '[data-rdp-ps]' };
                    const target = document.querySelector(map[btn.dataset.copyTarget]);
                    if (target && navigator.clipboard) {
                        navigator.clipboard.writeText(target.textContent || '');
                        const old = btn.textContent;
                        btn.textContent = 'Tersalin!';
                        setTimeout(() => { btn.textContent = old; }, 1200);
                    }
                });
            });
        })();
    </script>
@endsection
