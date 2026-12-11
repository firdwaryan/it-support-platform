@extends('layouts.app', ['title' => 'Audit Log'])

@section('content')
    @php
        $isFiltering = $search !== '' || $selectedEntity !== '' || $selectedAction !== '';
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('admin.index') }}" class="hover:underline" style="color: var(--text-secondary);">Administration</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Audit Log</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Audit Log
                </h1>
            </div>

            <x-ui.export-menu
                :xlsx-url="route('admin.audit-logs.export-xlsx', ['q' => $search, 'entity' => $selectedEntity, 'action' => $selectedAction])"
                :docx-url="route('admin.audit-logs.export-docx', ['q' => $search, 'entity' => $selectedEntity, 'action' => $selectedAction])"
                :csv-url="route('admin.audit-logs.export-csv', ['q' => $search, 'entity' => $selectedEntity, 'action' => $selectedAction])"
            />
        </div>

        <x-admin.nav />

        {{-- Pencarian & Filter --}}
        <section class="space-y-3" aria-label="Pencarian dan filter audit log">
            <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                @if ($selectedEntity !== '')
                    <input type="hidden" name="entity" value="{{ $selectedEntity }}" />
                @endif

                <div class="min-w-0 flex-1">
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        class="ui-input-field"
                        :value="$search"
                        placeholder="Cari ringkasan perubahan, nama entitas, atau aktor..."
                        aria-label="Cari audit log"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <div class="w-40">
                        <x-ui.select name="action" aria-label="Filter jenis aksi" onchange="this.form.submit()">
                            <option value="">Semua Aksi</option>
                            @foreach ($actions as $key => $label)
                                <option value="{{ $key }}" @selected($selectedAction === $key)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    @if ($isFiltering)
                        <x-ui.button variant="ghost" size="sm" :href="route('admin.audit-logs.index')">
                            <x-ui.icon name="x" :size="13" />
                            <span>Reset</span>
                        </x-ui.button>
                    @endif
                </div>
            </form>

            {{-- Filter Entitas Sinkron --}}
            <div class="flex flex-wrap items-center gap-4 text-xs" style="color: var(--text-muted);">
                <a
                    href="{{ route('admin.audit-logs.index', array_filter(['q' => $search !== '' ? $search : null, 'action' => $selectedAction !== '' ? $selectedAction : null])) }}"
                    class="{{ $selectedEntity === '' ? 'font-semibold' : 'hover:underline' }}"
                    style="color: {{ $selectedEntity === '' ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                >
                    Semua ({{ $matchingTotal }})
                </a>

                @foreach ($entityTypes as $key => $label)
                    <a
                        href="{{ route('admin.audit-logs.index', array_filter(['entity' => $key, 'q' => $search !== '' ? $search : null, 'action' => $selectedAction !== '' ? $selectedAction : null])) }}"
                        class="{{ $selectedEntity === $key ? 'font-semibold' : 'hover:underline' }}"
                        style="color: {{ $selectedEntity === $key ? 'var(--text-primary)' : 'var(--text-secondary)' }};"
                    >
                        {{ $label }} ({{ $entityCounts[$key] ?? 0 }})
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Daftar Audit Log --}}
        <section aria-label="Riwayat audit log">
            @if ($logs->isEmpty())
                <div class="py-12 text-center">
                    <p class="text-sm font-medium" style="color: var(--text-primary);">
                        {{ $isFiltering ? 'Tidak ada catatan log yang cocok.' : 'Belum ada catatan audit log.' }}
                    </p>
                    <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                        {{ $isFiltering ? 'Coba ubah kata kunci atau filter.' : 'Setiap perubahan pengaturan aplikasi, departemen, atau lokasi akan tercatat otomatis di sini.' }}
                    </p>
                </div>
            @else
                <div class="ui-section">
                    @foreach ($logs as $log)
                        <div class="ui-section-row">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.badge :tone="$log->actionTone()" :dot="false">
                                        {{ $log->actionLabel() }}
                                    </x-ui.badge>
                                    <span class="text-xs font-medium" style="color: var(--text-secondary);">
                                        {{ $log->entityTypeLabel() }}
                                    </span>
                                    <span class="text-xs" style="color: var(--text-muted);">
                                        &middot; {{ $log->entity_label }}
                                    </span>
                                </div>

                                <p class="text-sm" style="color: var(--text-primary);">
                                    {{ $log->summary }}
                                </p>

                                @if (! empty($log->changes))
                                    <ul class="space-y-0.5 pt-0.5 text-xs" style="color: var(--text-secondary);">
                                        @foreach ($log->changes as $field => $diff)
                                            <li>
                                                <span class="font-medium" style="color: var(--text-primary);">{{ $field }}:</span>
                                                <span class="font-mono text-[11px]">{{ $diff['from'] ?? '(kosong)' }}</span>
                                                <span aria-hidden="true">&rarr;</span>
                                                <span class="font-mono text-[11px]">{{ $diff['to'] ?? '(kosong)' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                <p class="text-[11px]" style="color: var(--text-muted);">
                                    Oleh {{ $log->actor_name }} &middot; {{ $log->created_at?->format('d M Y, H:i:s') }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($logs->hasPages())
                    <div class="pt-4">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
