@extends('layouts.app', ['title' => 'Notifikasi Pengadaan'])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="mb-2 flex items-center gap-1.5 text-xs" style="color: var(--text-muted);">
                    <a href="{{ route('dashboard') }}" class="hover:underline" style="color: var(--text-secondary);">Dashboard</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <a href="{{ route('procurement.index') }}" class="hover:underline" style="color: var(--text-secondary);">Procurement Management</a>
                    <x-ui.icon name="chevron-right" :size="12" />
                    <span>Notifikasi</span>
                </div>

                <h1 class="text-lg font-semibold tracking-tight sm:text-xl" style="color: var(--text-primary);">
                    Notifikasi Pengadaan
                </h1>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">
                    Pemberitahuan pengajuan baru, keputusan Supervisor IT, dan pembaruan status pembelian.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a
                    href="{{ route('procurement.notifications.index', ['filter' => 'all']) }}"
                    class="ui-btn ui-btn-sm {{ $filter !== 'unread' ? 'ui-btn-secondary' : 'ui-btn-ghost' }}"
                >
                    Semua
                </a>
                <a
                    href="{{ route('procurement.notifications.index', ['filter' => 'unread']) }}"
                    class="ui-btn ui-btn-sm {{ $filter === 'unread' ? 'ui-btn-secondary' : 'ui-btn-ghost' }}"
                >
                    Belum Dibaca ({{ $unreadCount }})
                </a>

                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('procurement.notifications.read-all') }}" class="inline-flex">
                        @csrf
                        <x-ui.button type="submit" variant="primary" size="sm">
                            <x-ui.icon name="check" :size="14" />
                            <span>Tandai Semua Dibaca</span>
                        </x-ui.button>
                    </form>
                @endif
            </div>
        </div>

        <x-procurement.nav />

        @if (session('status'))
            <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($notifications->isEmpty())
            <div class="ui-section px-6 py-12 text-center">
                <p class="text-sm font-medium" style="color: var(--text-primary);">
                    {{ $filter === 'unread' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi pengadaan.' }}
                </p>
                <p class="mt-1 text-xs" style="color: var(--text-secondary);">
                    Notifikasi akan muncul otomatis saat ada pengajuan PR, persetujuan, atau pembaruan PO.
                </p>
            </div>
        @else
            <div class="script-list">
                @foreach ($notifications as $notif)
                    <form method="POST" action="{{ route('procurement.notifications.open', $notif) }}" class="script-row">
                        @csrf
                        <button type="submit" class="script-row-link w-full text-left" style="background: transparent; border: 0; cursor: pointer;">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.badge :tone="$notif->typeTone()">{{ $notif->typeLabel() }}</x-ui.badge>
                                    @if ($notif->isUnread())
                                        <span class="text-[11px] font-semibold" style="color: var(--text-primary);">&middot; Baru</span>
                                    @endif
                                </div>

                                <p class="mt-1 text-sm {{ $notif->isUnread() ? 'font-semibold' : 'font-medium' }}" style="color: var(--text-primary);">
                                    {{ $notif->title }}
                                </p>
                                <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                    {{ $notif->message }}
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2 pl-3">
                                <span class="hidden text-xs tabular-nums sm:inline" style="color: var(--text-muted);">
                                    {{ $notif->created_at?->format('d M Y, H:i') }}
                                </span>
                                <span class="script-row-chevron flex h-7 w-5 items-center justify-center" aria-hidden="true">
                                    <x-ui.icon name="chevron-right" :size="16" />
                                </span>
                            </div>
                        </button>
                    </form>
                @endforeach
            </div>
        @endif
    </div>
@endsection
