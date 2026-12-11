@extends('layouts.app', ['title' => $pageTitle])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ $backUrl }}" class="hover:underline" style="color: var(--text-secondary);">{{ $moduleLabel }}</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Konfirmasi Impor</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    {{ $pageTitle }}
                </h1>
                <p class="mt-1 text-xs sm:text-sm" style="color: var(--text-secondary);">
                    Sistem mendeteksi <strong style="color: var(--text-primary);">{{ count($conflicts) }}</strong> data yang sama atau mirip dengan data yang sudah tersimpan, dan <strong style="color: var(--text-primary);">{{ count($newRows) }}</strong> data baru.
                </p>
            </div>

            <x-ui.button variant="ghost" size="sm" :href="$backUrl" class="shrink-0">
                <x-ui.icon name="arrow-left" :size="14" />
                <span>Batal</span>
            </x-ui.button>
        </div>

        <x-ui.alert tone="warning">
            <p class="font-medium">Periksa kelengkapan kolom &amp; data sebelum disimpan</p>
            <p class="mt-0.5 text-xs">
                @if (! empty($conflicts))
                    Pilih tindakan untuk tiap baris yang sama/mirip: <strong>Perbarui</strong> (timpa data lama), <strong>Lewati</strong> (pertahankan data lama), atau <strong>Tambah sebagai Baru</strong> (jika memang kejadian berbeda).
                @else
                    Periksa catatan kolom yang diabaikan atau kolom kosong di bawah, lalu klik <strong>Konfirmasi &amp; Proses Impor</strong> untuk menyimpan.
                @endif
            </p>
        </x-ui.alert>

        @if (! empty($unmappedColumns ?? []) || ! empty($missingFieldsSummary ?? []))
            <section class="ui-section space-y-3 p-4 sm:p-5" aria-label="Peringatan kelengkapan kolom impor">
                <h2 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                    Pemeriksaan Kolom &amp; Kelengkapan Data File
                </h2>

                @if (! empty($unmappedColumns ?? []))
                    <div class="space-y-1.5 text-xs">
                        <p class="font-medium" style="color: var(--text-primary);">
                            Kolom di file yang tidak ada di sistem (diabaikan):
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($unmappedColumns as $colName)
                                <span class="rounded border px-2 py-0.5 font-mono text-[11px]" style="border-color: var(--border-default); background-color: var(--bg-subtle); color: var(--text-secondary);">
                                    {{ $colName }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (! empty($missingFieldsSummary ?? []))
                    <div class="space-y-1.5 text-xs">
                        <p class="font-medium" style="color: var(--text-primary);">
                            Field yang masih kosong di file (akan diisi nilai default aman jika dilanjutkan):
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($missingFieldsSummary as $fieldName => $emptyCount)
                                <span class="rounded border px-2 py-0.5 text-[11px]" style="border-color: var(--border-default); background-color: var(--bg-subtle); color: var(--text-secondary);">
                                    {{ $fieldName }} ({{ $emptyCount }} baris kosong)
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>
        @endif

        <form method="POST" action="{{ $confirmUrl }}" class="space-y-6">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}" />

            @if (! empty($conflicts))
                <section class="space-y-3" aria-label="Daftar data mirip atau duplikat">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                            Data Sama / Mirip ({{ count($conflicts) }})
                        </h2>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <button type="button" onclick="document.querySelectorAll('[data-conflict-action]').forEach(s => s.value = 'update')" class="ui-btn ui-btn-secondary ui-btn-sm">
                                Perbarui Semua
                            </button>
                            <button type="button" onclick="document.querySelectorAll('[data-conflict-action]').forEach(s => s.value = 'skip')" class="ui-btn ui-btn-secondary ui-btn-sm">
                                Lewati Semua
                            </button>
                            <button type="button" onclick="document.querySelectorAll('[data-conflict-action]').forEach(s => s.value = 'duplicate')" class="ui-btn ui-btn-secondary ui-btn-sm">
                                Tambah Semua sebagai Baru
                            </button>
                        </div>
                    </div>

                    <div class="ui-section divide-y" style="border-color: var(--border-subtle);">
                        @foreach ($conflicts as $idx => $conflict)
                            <div class="space-y-3 p-4 sm:p-5" style="border-color: var(--border-subtle);">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-medium" style="color: var(--text-muted);">#{{ $idx + 1 }}</span>
                                        <x-ui.badge tone="unconfigured">{{ $conflict['reason'] }}</x-ui.badge>
                                    </div>

                                    <select name="decisions[{{ $idx }}]" data-conflict-action class="ui-select sm:w-64" aria-label="Keputusan untuk baris {{ $idx + 1 }}">
                                        <option value="update">Perbarui data lama dengan data file</option>
                                        <option value="skip">Lewati (jangan ubah data lama)</option>
                                        <option value="duplicate">Tetap tambah sebagai data baru (duplikat)</option>
                                    </select>
                                </div>

                                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                    <div class="rounded-lg border p-3 text-xs" style="border-color: var(--border-subtle); background-color: var(--bg-subtle);">
                                        <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                                            Data dari File Impor
                                        </p>
                                        <p class="font-medium" style="color: var(--text-primary);">{{ $conflict['incoming_title'] }}</p>
                                        <p class="mt-0.5" style="color: var(--text-secondary);">{{ $conflict['incoming_meta'] }}</p>
                                    </div>

                                    <div class="rounded-lg border p-3 text-xs" style="border-color: var(--border-subtle); background-color: var(--bg-surface);">
                                        <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                                            Data yang Sudah Ada di Sistem
                                        </p>
                                        <p class="font-medium" style="color: var(--text-primary);">{{ $conflict['existing_title'] }}</p>
                                        <p class="mt-0.5" style="color: var(--text-secondary);">{{ $conflict['existing_meta'] }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if (! empty($newRows))
                <section class="space-y-2.5" aria-label="Daftar data baru">
                    <h2 class="text-xs font-semibold uppercase tracking-wider" style="color: var(--text-muted);">
                        Data Baru yang Siap Ditambahkan ({{ count($newRows) }})
                    </h2>
                    <div class="ui-section divide-y" style="border-color: var(--border-subtle);">
                        @foreach (array_slice($newRows, 0, 15) as $row)
                            <div class="ui-section-row">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-medium" style="color: var(--text-primary);">{{ $row['preview_title'] }}</p>
                                    <p class="truncate text-[11px]" style="color: var(--text-muted);">{{ $row['preview_meta'] }}</p>
                                    @if (! empty($row['missing_fields'] ?? []))
                                        <p class="mt-0.5 text-[11px]" style="color: var(--status-warning);">
                                            Kosong: {{ implode(', ', $row['missing_fields']) }}
                                        </p>
                                    @endif
                                </div>
                                <x-ui.badge tone="available">Baru</x-ui.badge>
                            </div>
                        @endforeach
                        @if (count($newRows) > 15)
                            <div class="px-4 py-2.5 text-xs" style="color: var(--text-muted);">
                                ... dan {{ count($newRows) - 15 }} data baru lainnya.
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            <div class="flex items-center justify-end gap-2">
                <x-ui.button variant="ghost" size="md" :href="$backUrl">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="md">
                    <x-ui.icon name="check" :size="15" />
                    <span>Konfirmasi &amp; Proses Impor</span>
                </x-ui.button>
            </div>
        </form>
    </div>
@endsection
