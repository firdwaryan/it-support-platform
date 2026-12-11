@extends('layouts.app', ['title' => 'Referensi Cepat IT'])

@section('content')
    <div class="space-y-6" data-ref-workbench>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('utilities.index') }}" class="hover:underline" style="color: var(--text-secondary);">IT Utilities</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Referensi Cepat</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Referensi Cepat IT Support
                </h1>
            </div>

            <div class="no-print shrink-0">
                <x-ui.button variant="secondary" size="sm" onclick="window.print()">
                    <x-ui.icon name="printer" :size="14" />
                    <span>Cetak</span>
                </x-ui.button>
            </div>
        </div>

        <x-utilities.nav />

        {{-- Pencarian & Filter Kategori --}}
        <div class="no-print flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="min-w-0 flex-1">
                <x-ui.input
                    type="search"
                    icon="search"
                    class="ui-input-field"
                    placeholder="Cari perintah Win+R, nomor port, atau standar kabel (mis. 445, ncpa.cpl, Cat6a)..."
                    aria-label="Filter referensi cepat"
                    data-ref-filter
                />
            </div>

            <select class="ui-select w-full sm:w-60" aria-label="Filter kategori referensi" data-ref-cat-select>
                <option value="all">Semua Kategori</option>
                <option value="shortcuts">Perintah Win + R &amp; Shortcut ({{ count($shortcuts) }})</option>
                <option value="winsettings">Windows Settings URI ({{ count($winSettings) }})</option>
                <option value="ports">Port Jaringan ({{ count($ports) }})</option>
                <option value="hardware">Kabel &amp; Storage ({{ count($hardware) }})</option>
            </select>
        </div>

        {{-- 1. Perintah Cepat Windows Run (Win + R) --}}
        <section aria-labelledby="ref-shortcuts-heading" class="space-y-2.5" data-ref-section="shortcuts">
            <div class="flex items-center justify-between">
                <h2 id="ref-shortcuts-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Perintah Cepat Windows Run (Win + R)
                </h2>
                <span class="text-xs" style="color: var(--text-muted);">{{ count($shortcuts) }} perintah</span>
            </div>

            <div class="ui-section overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b text-[11px] uppercase tracking-wider" style="border-color: var(--border-subtle); background-color: var(--bg-subtle); color: var(--text-muted);">
                            <th class="w-64 px-4 py-2.5 font-semibold">Perintah</th>
                            <th class="px-4 py-2.5 font-semibold">Fungsi &amp; Kegunaan</th>
                            <th class="no-print w-24 px-4 py-2.5 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-subtle);">
                        @foreach ($shortcuts as $item)
                            <tr
                                class="transition-colors hover:bg-[var(--bg-surface-hover)]"
                                style="border-color: var(--border-subtle);"
                                data-ref-row
                                data-ref-text="{{ strtolower($item['cmd'].' '.$item['name'].' '.$item['notes']) }}"
                            >
                                <td class="px-4 py-3 align-top">
                                    <code class="inline-block rounded px-2 py-0.5 font-mono text-xs font-semibold" style="background-color: var(--bg-subtle); color: var(--text-primary);">
                                        {{ $item['cmd'] }}
                                    </code>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <p class="font-medium" style="color: var(--text-primary);">{{ $item['name'] }}</p>
                                    <p class="mt-0.5 text-xs" style="color: var(--text-muted);">{{ $item['notes'] }}</p>
                                </td>
                                <td class="no-print px-4 py-3 text-right align-top">
                                    <x-ui.button
                                        variant="ghost"
                                        size="sm"
                                        data-copy-text="{{ $item['cmd'] }}"
                                        title="Salin perintah {{ $item['cmd'] }}"
                                        aria-label="Salin {{ $item['cmd'] }}"
                                    >
                                        <x-ui.icon name="copy" :size="13" />
                                        <span class="text-xs">Salin</span>
                                    </x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 2. Windows 10/11 Settings Cepat (ms-settings:) --}}
        <section aria-labelledby="ref-winsettings-heading" class="space-y-2.5" data-ref-section="winsettings">
            <div class="flex items-center justify-between">
                <h2 id="ref-winsettings-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Windows 10/11 Settings Cepat (ms-settings:)
                </h2>
                <span class="text-xs" style="color: var(--text-muted);">{{ count($winSettings) }} pintasan langsung</span>
            </div>

            <div class="ui-section overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b text-[11px] uppercase tracking-wider" style="border-color: var(--border-subtle); background-color: var(--bg-subtle); color: var(--text-muted);">
                            <th class="w-72 px-4 py-2.5 font-semibold">URI Settings</th>
                            <th class="px-4 py-2.5 font-semibold">Menu &amp; Kegunaan</th>
                            <th class="no-print w-36 px-4 py-2.5 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-subtle);">
                        @foreach ($winSettings as $item)
                            <tr
                                class="transition-colors hover:bg-[var(--bg-surface-hover)]"
                                style="border-color: var(--border-subtle);"
                                data-ref-row
                                data-ref-text="{{ strtolower($item['uri'].' '.$item['name'].' '.$item['notes']) }}"
                            >
                                <td class="px-4 py-3 align-top">
                                    <code class="inline-block rounded px-2 py-0.5 font-mono text-xs font-semibold" style="background-color: var(--bg-subtle); color: var(--text-primary);">
                                        {{ $item['uri'] }}
                                    </code>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <p class="font-medium" style="color: var(--text-primary);">{{ $item['name'] }}</p>
                                    <p class="mt-0.5 text-xs" style="color: var(--text-muted);">{{ $item['notes'] }}</p>
                                </td>
                                <td class="no-print px-4 py-3 text-right align-top">
                                    <div class="inline-flex items-center gap-1">
                                        <x-ui.button
                                            variant="secondary"
                                            size="sm"
                                            :href="$item['uri']"
                                            title="Buka {{ $item['name'] }} di Windows Settings"
                                        >
                                            <span>Buka</span>
                                        </x-ui.button>
                                        <x-ui.button
                                            variant="ghost"
                                            size="sm"
                                            data-copy-text="{{ $item['uri'] }}"
                                            title="Salin URI {{ $item['uri'] }}"
                                            aria-label="Salin {{ $item['uri'] }}"
                                        >
                                            <x-ui.icon name="copy" :size="13" />
                                        </x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 3. Port Jaringan Umum --}}
        <section aria-labelledby="ref-ports-heading" class="space-y-2.5" data-ref-section="ports">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="ref-ports-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Port Jaringan Umum
                </h2>

                @if (isset($portTestScript) && $portTestScript)
                    <div class="no-print flex items-center gap-2">
                        <a
                            href="{{ route('operations.scripts.show', $portTestScript) }}"
                            class="text-xs hover:underline"
                            style="color: var(--text-secondary);"
                        >
                            Buka {{ $portTestScript->filename }}
                        </a>
                        <x-ui.button
                            variant="secondary"
                            size="sm"
                            :href="route('operations.scripts.download', $portTestScript)"
                            title="Unduh script uji port TCP (.bat)"
                        >
                            <x-ui.icon name="download" :size="13" />
                            <span>Uji Port (.bat)</span>
                        </x-ui.button>
                    </div>
                @endif
            </div>

            <div class="ui-section overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b text-[11px] uppercase tracking-wider" style="border-color: var(--border-subtle); background-color: var(--bg-subtle); color: var(--text-muted);">
                            <th class="w-28 px-4 py-2.5 font-semibold">Port</th>
                            <th class="w-28 px-4 py-2.5 font-semibold">Protokol</th>
                            <th class="px-4 py-2.5 font-semibold">Layanan &amp; Catatan</th>
                            <th class="no-print w-24 px-4 py-2.5 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-subtle);">
                        @foreach ($ports as $item)
                            <tr
                                class="transition-colors hover:bg-[var(--bg-surface-hover)]"
                                style="border-color: var(--border-subtle);"
                                data-ref-row
                                data-ref-text="{{ strtolower($item['port'].' '.$item['proto'].' '.$item['service'].' '.$item['notes']) }}"
                            >
                                <td class="px-4 py-3 align-top">
                                    <code class="inline-block rounded px-2 py-0.5 font-mono text-xs font-semibold" style="background-color: var(--bg-subtle); color: var(--text-primary);">
                                        {{ $item['port'] }}
                                    </code>
                                </td>
                                <td class="px-4 py-3 align-top font-mono text-xs" style="color: var(--text-secondary);">
                                    {{ $item['proto'] }}
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <p class="font-medium" style="color: var(--text-primary);">{{ $item['service'] }}</p>
                                    <p class="mt-0.5 text-xs" style="color: var(--text-muted);">{{ $item['notes'] }}</p>
                                </td>
                                <td class="no-print px-4 py-3 text-right align-top">
                                    <x-ui.button
                                        variant="ghost"
                                        size="sm"
                                        data-copy-text="{{ $item['port'] }}"
                                        title="Salin nomor port {{ $item['port'] }}"
                                        aria-label="Salin port {{ $item['port'] }}"
                                    >
                                        <x-ui.icon name="copy" :size="13" />
                                        <span class="text-xs">Salin</span>
                                    </x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 3. Standar Kabel & Penyimpanan --}}
        <section aria-labelledby="ref-hw-heading" class="space-y-2.5" data-ref-section="hardware">
            <div class="flex items-center justify-between">
                <h2 id="ref-hw-heading" class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Standar Kabel &amp; Penyimpanan
                </h2>
                <span class="text-xs" style="color: var(--text-muted);">{{ count($hardware) }} standar</span>
            </div>

            <div class="ui-section overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b text-[11px] uppercase tracking-wider" style="border-color: var(--border-subtle); background-color: var(--bg-subtle); color: var(--text-muted);">
                            <th class="w-56 px-4 py-2.5 font-semibold">Standar</th>
                            <th class="w-56 px-4 py-2.5 font-semibold">Kecepatan / Batas</th>
                            <th class="px-4 py-2.5 font-semibold">Rekomendasi Penggunaan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-subtle);">
                        @foreach ($hardware as $item)
                            <tr
                                class="transition-colors hover:bg-[var(--bg-surface-hover)]"
                                style="border-color: var(--border-subtle);"
                                data-ref-row
                                data-ref-text="{{ strtolower($item['spec'].' '.$item['value'].' '.$item['notes']) }}"
                            >
                                <td class="px-4 py-3 align-top font-medium" style="color: var(--text-primary);">
                                    {{ $item['spec'] }}
                                </td>
                                <td class="px-4 py-3 align-top font-mono text-xs font-medium" style="color: var(--text-secondary);">
                                    {{ $item['value'] }}
                                </td>
                                <td class="px-4 py-3 align-top text-xs" style="color: var(--text-muted);">
                                    {{ $item['notes'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        (function () {
            const root = document.querySelector('[data-ref-workbench]');
            if (!root) return;

            const searchInput = root.querySelector('[data-ref-filter]');
            const catSelect = root.querySelector('[data-ref-cat-select]');
            const sections = Array.from(root.querySelectorAll('[data-ref-section]'));

            function applyFilters() {
                const q = (searchInput?.value || '').trim().toLowerCase();
                const targetCat = catSelect?.value || 'all';

                sections.forEach((sec) => {
                    const catMatch = targetCat === 'all' || sec.dataset.refSection === targetCat;
                    const rows = Array.from(sec.querySelectorAll('[data-ref-row]'));
                    let visibleRows = 0;

                    rows.forEach((row) => {
                        const hay = row.dataset.refText || row.textContent.toLowerCase();
                        const match = q === '' || hay.includes(q);
                        row.classList.toggle('hidden', !match);
                        if (match) visibleRows++;
                    });

                    sec.classList.toggle('hidden', !catMatch || visibleRows === 0);
                });
            }

            catSelect?.addEventListener('change', applyFilters);
            searchInput?.addEventListener('input', applyFilters);
        })();
    </script>
@endsection
