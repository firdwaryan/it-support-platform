@extends('layouts.app', ['title' => 'Aplikasi & Perusahaan'])

@section('content')
    <div class="space-y-6">
        <div>
            <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <a href="{{ route('admin.index') }}" class="hover:underline" style="color: var(--text-secondary);">Administration</a>
                <x-ui.icon name="chevron-right" :size="12" />
                <span>Aplikasi &amp; Perusahaan</span>
            </div>

            <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                Konfigurasi Perusahaan &amp; Sistem
            </h1>
        </div>

        <x-admin.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- 1. Profil Perusahaan & Layanan IT --}}
            <section class="ui-section" aria-labelledby="section-company">
                <div class="space-y-5 p-5 sm:p-6">
                    <div>
                        <h2 id="section-company" class="text-sm font-semibold" style="color: var(--text-primary);">
                            1. Profil Perusahaan &amp; Layanan IT
                        </h2>
                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                            Dipakai pada header aplikasi, kop laporan bulanan, dokumen SOP, dan formulir pengadaan.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="app_name" class="ui-field-label">
                                Nama Aplikasi <span style="color: var(--status-danger);">*</span>
                            </label>
                            <x-ui.input
                                id="app_name"
                                name="app_name"
                                type="text"
                                class="ui-input-field"
                                :value="old('app_name', $profile['app_name'])"
                                required
                                maxlength="100"
                            />
                            @error('app_name')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="company_name" class="ui-field-label">Nama Perusahaan</label>
                            <x-ui.input
                                id="company_name"
                                name="company_name"
                                type="text"
                                class="ui-input-field"
                                :value="old('company_name', $profile['company_name'] ?? '')"
                                placeholder="Contoh: PT Nusantara Mandiri"
                                maxlength="150"
                            />
                            @error('company_name')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="company_code" class="ui-field-label">Kode Perusahaan</label>
                            <x-ui.input
                                id="company_code"
                                name="company_code"
                                type="text"
                                class="ui-input-field font-mono uppercase"
                                :value="old('company_code', $profile['company_code'] ?? '')"
                                placeholder="Contoh: NSM"
                                maxlength="20"
                            />
                            @error('company_code')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="company_address" class="ui-field-label">Alamat Kantor Pusat</label>
                        <x-ui.input
                            id="company_address"
                            name="company_address"
                            type="text"
                            class="ui-input-field"
                            :value="old('company_address', $profile['company_address'] ?? '')"
                            placeholder="Alamat ringkas kantor pusat untuk kop dokumen"
                            maxlength="255"
                        />
                        @error('company_address')
                            <p class="ui-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="it_department_name" class="ui-field-label">Unit / Departemen IT</label>
                            <x-ui.input
                                id="it_department_name"
                                name="it_department_name"
                                type="text"
                                class="ui-input-field"
                                :value="old('it_department_name', $profile['it_department_name'] ?? '')"
                                placeholder="IT Support & Infra"
                                maxlength="120"
                            />
                            @error('it_department_name')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="support_email" class="ui-field-label">Email Helpdesk</label>
                            <x-ui.input
                                id="support_email"
                                name="support_email"
                                type="email"
                                class="ui-input-field"
                                :value="old('support_email', $profile['support_email'] ?? '')"
                                placeholder="it@perusahaan.co.id"
                                maxlength="150"
                            />
                            @error('support_email')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="support_phone" class="ui-field-label">Kontak / Ekstensi</label>
                            <x-ui.input
                                id="support_phone"
                                name="support_phone"
                                type="text"
                                class="ui-input-field"
                                :value="old('support_phone', $profile['support_phone'] ?? '')"
                                placeholder="Ext. 102 / 08xx"
                                maxlength="60"
                            />
                            @error('support_phone')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="service_hours" class="ui-field-label">Jam Layanan IT</label>
                            <x-ui.input
                                id="service_hours"
                                name="service_hours"
                                type="text"
                                class="ui-input-field"
                                :value="old('service_hours', $profile['service_hours'] ?? '')"
                                placeholder="Sen–Jum, 08:00–17:00"
                                maxlength="120"
                            />
                            @error('service_hours')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Logo Perusahaan (sinkron dengan ITAM) --}}
                    <div class="border-t pt-4" style="border-color: var(--border-subtle);">
                        <label for="company_logo" class="ui-field-label">Logo Perusahaan (Sinkron dengan ITAM)</label>
                        <div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-center">
                            @if (! empty($profile['company_logo_url']))
                                <div class="flex items-center gap-3 rounded-lg border px-3 py-2" style="border-color: var(--border-subtle); background-color: var(--bg-subtle);">
                                    <img
                                        src="{{ $profile['company_logo_url'] }}"
                                        alt="Logo {{ $profile['company_name'] ?? 'Perusahaan' }}"
                                        class="h-10 w-auto max-w-[140px] object-contain"
                                    />
                                    <label class="flex items-center gap-1.5 text-xs" style="color: var(--text-secondary);">
                                        <input type="checkbox" name="remove_company_logo" value="1" class="ui-checkbox" />
                                        <span>Hapus logo</span>
                                    </label>
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <input
                                    id="company_logo"
                                    name="company_logo"
                                    type="file"
                                    accept=".png,.jpg,.jpeg,.webp,.svg"
                                    class="block w-full text-xs file:mr-3 file:rounded-md file:border file:px-3 file:py-1.5 file:text-xs file:font-medium"
                                    style="color: var(--text-secondary);"
                                />
                                <p class="ui-field-hint">Format PNG, JPG, WEBP, atau SVG (maks. 2 MB). Perubahan otomatis tersinkron ke header ITAM &amp; kop dokumen.</p>
                                @error('company_logo')
                                    <p class="ui-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 2. Regional & Standar Penomoran Dokumen --}}
            <section class="ui-section" aria-labelledby="section-regional">
                <div class="space-y-5 p-5 sm:p-6">
                    <div>
                        <h2 id="section-regional" class="text-sm font-semibold" style="color: var(--text-primary);">
                            2. Regional &amp; Standar Penomoran Dokumen
                        </h2>
                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                            Menyesuaikan zona waktu, mata uang pengadaan, format tanggal, dan awalan nomor dokumen perusahaan.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="timezone" class="ui-field-label">Zona Waktu</label>
                            <x-ui.select id="timezone" name="timezone">
                                @foreach ($timezones as $tzKey => $tzLabel)
                                    <option value="{{ $tzKey }}" @selected(old('timezone', $profile['timezone']) === $tzKey)>
                                        {{ $tzLabel }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                            @error('timezone')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="currency" class="ui-field-label">Mata Uang Default</label>
                            <x-ui.select id="currency" name="currency">
                                @foreach ($currencies as $curKey => $curLabel)
                                    <option value="{{ $curKey }}" @selected(old('currency', $profile['currency']) === $curKey)>
                                        {{ $curLabel }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                            @error('currency')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="date_format" class="ui-field-label">Format Tanggal</label>
                            <x-ui.select id="date_format" name="date_format">
                                @foreach ($dateFormats as $fmtKey => $fmtLabel)
                                    <option value="{{ $fmtKey }}" @selected(old('date_format', $profile['date_format']) === $fmtKey)>
                                        {{ $fmtLabel }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                            @error('date_format')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="prefix_pr" class="ui-field-label">Prefix Purchase Request (PR)</label>
                            <x-ui.input
                                id="prefix_pr"
                                name="prefix_pr"
                                type="text"
                                class="ui-input-field font-mono"
                                :value="old('prefix_pr', $profile['prefix_pr'] ?? '')"
                                placeholder="PR-IT-"
                                maxlength="30"
                            />
                            @error('prefix_pr')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="prefix_report" class="ui-field-label">Prefix Laporan Aktivitas</label>
                            <x-ui.input
                                id="prefix_report"
                                name="prefix_report"
                                type="text"
                                class="ui-input-field font-mono"
                                :value="old('prefix_report', $profile['prefix_report'] ?? '')"
                                placeholder="ACT-"
                                maxlength="30"
                            />
                            @error('prefix_report')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="prefix_sop" class="ui-field-label">Prefix SOP / Dokumen</label>
                            <x-ui.input
                                id="prefix_sop"
                                name="prefix_sop"
                                type="text"
                                class="ui-input-field font-mono"
                                :value="old('prefix_sop', $profile['prefix_sop'] ?? '')"
                                placeholder="SOP-IT-"
                                maxlength="30"
                            />
                            @error('prefix_sop')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </section>

            {{-- 3. Standar Lingkungan IT Perusahaan --}}
            <section class="ui-section" aria-labelledby="section-infra">
                <div class="space-y-5 p-5 sm:p-6">
                    <div>
                        <h2 id="section-infra" class="text-sm font-semibold" style="color: var(--text-primary);">
                            3. Standar Lingkungan IT Perusahaan
                        </h2>
                        <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                            Acuan teknis jaringan &amp; penamaan perangkat di perusahaan saat ini agar teknisi cepat beradaptasi.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="ad_domain" class="ui-field-label">Domain / Active Directory</label>
                            <x-ui.input
                                id="ad_domain"
                                name="ad_domain"
                                type="text"
                                class="ui-input-field font-mono"
                                :value="old('ad_domain', $profile['ad_domain'] ?? '')"
                                placeholder="kantor.local / Workgroup"
                                maxlength="120"
                            />
                            @error('ad_domain')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="internal_dns" class="ui-field-label">DNS Server Internal</label>
                            <x-ui.input
                                id="internal_dns"
                                name="internal_dns"
                                type="text"
                                class="ui-input-field font-mono"
                                :value="old('internal_dns', $profile['internal_dns'] ?? '')"
                                placeholder="192.168.10.2, 8.8.8.8"
                                maxlength="120"
                            />
                            @error('internal_dns')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="network_gateway" class="ui-field-label">Gateway / Subnet Utama</label>
                            <x-ui.input
                                id="network_gateway"
                                name="network_gateway"
                                type="text"
                                class="ui-input-field font-mono"
                                :value="old('network_gateway', $profile['network_gateway'] ?? '')"
                                placeholder="192.168.10.1 /24"
                                maxlength="120"
                            />
                            @error('network_gateway')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="proxy_or_ntp" class="ui-field-label">Server Proxy / NTP Kantor</label>
                            <x-ui.input
                                id="proxy_or_ntp"
                                name="proxy_or_ntp"
                                type="text"
                                class="ui-input-field font-mono"
                                :value="old('proxy_or_ntp', $profile['proxy_or_ntp'] ?? '')"
                                placeholder="Contoh: ntp.kantor.local / Tidak pakai proxy"
                                maxlength="150"
                            />
                            @error('proxy_or_ntp')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="hostname_standard" class="ui-field-label">Standar Penamaan Hostname</label>
                            <x-ui.input
                                id="hostname_standard"
                                name="hostname_standard"
                                type="text"
                                class="ui-input-field font-mono"
                                :value="old('hostname_standard', $profile['hostname_standard'] ?? '')"
                                placeholder="Contoh: LT-{DEPT}-{NO} atau PC-HQ-001"
                                maxlength="120"
                            />
                            @error('hostname_standard')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </section>

            {{-- 4. Tautan Aplikasi Internal --}}
            <section class="ui-section" aria-labelledby="section-integrations">
                <div class="space-y-5 p-5 sm:p-6">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 id="section-integrations" class="text-sm font-semibold" style="color: var(--text-primary);">
                                4. Tautan Aplikasi Internal
                            </h2>
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                Hubungkan shortcut ke aplikasi lain yang sudah berjalan di perusahaan. Kosongkan jika belum dipakai.
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                            <x-ui.badge tone="available">{{ $itam['app_status_label'] }}</x-ui.badge>
                            <x-ui.badge :tone="$itam['is_connected'] ? 'available' : 'unconfigured'">
                                {{ $itam['connection_status_label'] }}
                            </x-ui.badge>
                        </div>
                    </div>

                    <div>
                        <label for="itam_url" class="ui-field-label">
                            URL IT Asset Management (ITAM) <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
                        </label>
                        <x-ui.input
                            id="itam_url"
                            name="itam_url"
                            type="url"
                            class="ui-input-field font-mono"
                            :value="old('itam_url', $itam['url'] ?? '')"
                            placeholder="Kosongkan jika belum dihubungkan (contoh: http://snipe-it.test)"
                            maxlength="255"
                        />
                        @error('itam_url')
                            <p class="ui-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="ticketing_url" class="ui-field-label">
                                URL Sistem Ticketing / Helpdesk <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
                            </label>
                            <x-ui.input
                                id="ticketing_url"
                                name="ticketing_url"
                                type="url"
                                class="ui-input-field font-mono"
                                :value="old('ticketing_url', $profile['ticketing_url'] ?? '')"
                                placeholder="https://helpdesk.perusahaan.co.id"
                                maxlength="255"
                            />
                            @error('ticketing_url')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="monitoring_url" class="ui-field-label">
                                URL Portal Monitoring / Intranet <span class="font-normal" style="color: var(--text-muted);">(opsional)</span>
                            </label>
                            <x-ui.input
                                id="monitoring_url"
                                name="monitoring_url"
                                type="url"
                                class="ui-input-field font-mono"
                                :value="old('monitoring_url', $profile['monitoring_url'] ?? '')"
                                placeholder="https://monitoring.perusahaan.co.id"
                                maxlength="255"
                            />
                            @error('monitoring_url')
                                <p class="ui-field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div
                    class="flex items-center justify-between gap-4 border-t px-5 py-3.5 sm:px-6"
                    style="background-color: var(--bg-subtle); border-color: var(--border-subtle);"
                >
                    <p class="text-xs" style="color: var(--text-muted);">
                        Setiap perubahan otomatis tercatat pada Audit Log.
                    </p>

                    <x-ui.button type="submit" variant="primary" size="md">
                        <x-ui.icon name="check" :size="15" />
                        <span>Simpan Konfigurasi</span>
                    </x-ui.button>
                </div>
            </section>
        </form>
    </div>
@endsection
