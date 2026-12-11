@props([
    'appName',
    'userName',
])

@php
    use App\Models\ProcurementNotification;

    $isSettingsActive = request()->routeIs('settings');
    $isNotificationsActive = request()->routeIs('procurement.notifications.*');
    $authUser = auth()->user();
    $canViewProcurement = $authUser?->hasPermission('procurement.view') ?? false;
    $companyLogoUrl = app(\App\Support\ToolkitRegistry::class)->companyProfile()['company_logo_url'] ?? null;
    $unreadNotificationsCount = 0;

    if ($authUser && $canViewProcurement) {
        try {
            $unreadNotificationsCount = ProcurementNotification::query()
                ->where('user_id', $authUser->id)
                ->unread()
                ->count();
        } catch (\Throwable) {
            $unreadNotificationsCount = 0;
        }
    }
@endphp

<header class="toolkit-header">
    <div class="toolkit-container">
        <div class="toolkit-header-row flex items-center justify-between gap-3">
            {{-- Brand & Sapaan Pengguna --}}
            <div class="flex min-w-0 items-center gap-3">
                <a
                    href="{{ route('dashboard') }}"
                    class="flex min-w-0 items-center gap-2.5 text-sm font-semibold tracking-tight"
                    style="color: var(--text-primary);"
                >
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center overflow-hidden rounded-md border"
                        style="background-color: var(--bg-subtle); border-color: var(--border-default); color: var(--text-primary);"
                    >
                        @if ($companyLogoUrl)
                            <img src="{{ $companyLogoUrl }}" alt="{{ $appName }}" class="h-full w-full object-contain p-0.5" />
                        @else
                            <x-ui.icon name="brand" :size="15" />
                        @endif
                    </span>
                    <span class="truncate">{{ $appName }}</span>
                </a>

                <span
                    class="hidden h-4 w-px shrink-0 lg:inline-block"
                    style="background-color: var(--border-default);"
                    aria-hidden="true"
                ></span>

                <p
                    class="hidden shrink-0 whitespace-nowrap text-sm lg:block"
                    style="color: var(--text-secondary);"
                >
                    Halo, <span class="font-medium" style="color: var(--text-primary);">{{ $userName }}</span>
                </p>
            </div>

            {{-- Pencarian Global, Notifikasi, Theme Toggle & Settings --}}
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                {{-- Pencarian Global (Desktop / Tablet) --}}
                <form
                    method="GET"
                    action="{{ route('search.index') }}"
                    class="hidden w-44 sm:block md:w-56"
                    role="search"
                >
                    <x-ui.input
                        type="search"
                        name="q"
                        icon="search"
                        placeholder="Cari..."
                        :value="request()->routeIs('search.index') ? request()->query('q') : ''"
                        data-global-search-input
                        aria-label="Pencarian global (Ctrl+K)"
                        title="Pencarian global (tekan Ctrl+K)"
                    />
                </form>

                {{-- Pencarian Global (Mobile) --}}
                <a
                    href="{{ route('search.index') }}"
                    class="ui-btn ui-btn-ghost ui-btn-icon sm:hidden"
                    aria-label="Pencarian global"
                    title="Pencarian global"
                >
                    <x-ui.icon name="search" :size="16" />
                </a>

                {{-- Notifikasi, Theme Toggle & Settings berdekatan --}}
                <div
                    class="flex items-center gap-1 pl-1 sm:border-l sm:pl-3"
                    style="border-color: var(--border-subtle);"
                >
                    @if ($authUser && $canViewProcurement)
                        <a
                            href="{{ route('procurement.notifications.index') }}"
                            class="ui-btn ui-btn-ghost ui-btn-icon relative"
                            aria-label="{{ $unreadNotificationsCount > 0 ? "{$unreadNotificationsCount} notifikasi pengadaan belum dibaca" : 'Notifikasi pengadaan' }}"
                            title="{{ $unreadNotificationsCount > 0 ? "{$unreadNotificationsCount} notifikasi pengadaan belum dibaca" : 'Notifikasi pengadaan' }}"
                            @if ($isNotificationsActive) aria-current="page" @endif
                        >
                            <x-ui.icon name="bell" :size="16" />
                            @if ($unreadNotificationsCount > 0)
                                <span
                                    class="absolute top-1.5 right-1.5 h-1.5 w-1.5 rounded-full"
                                    style="background-color: var(--status-unconfigured);"
                                    aria-hidden="true"
                                ></span>
                            @endif
                        </a>
                    @endif

                    <x-ui.button
                        variant="ghost"
                        size="icon"
                        data-theme-toggle
                        aria-label="Ganti tema tampilan"
                        aria-pressed="false"
                        title="Ganti tema tampilan"
                    >
                        <x-ui.icon name="moon" :size="16" class="theme-icon-moon" />
                        <x-ui.icon name="sun" :size="16" class="theme-icon-sun" />
                    </x-ui.button>

                    <x-ui.button
                        variant="ghost"
                        size="icon"
                        :href="route('settings')"
                        aria-label="Pengaturan aplikasi"
                        title="Pengaturan aplikasi"
                        :aria-current="$isSettingsActive ? 'page' : null"
                    >
                        <x-ui.icon name="settings" :size="16" />
                    </x-ui.button>

                    @auth
                        <form method="POST" action="{{ route('logout') }}" class="inline-flex">
                            @csrf
                            <x-ui.button
                                type="submit"
                                variant="ghost"
                                size="icon"
                                aria-label="Keluar dari aplikasi"
                                title="Keluar"
                            >
                                <x-ui.icon name="log-out" :size="15" />
                            </x-ui.button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>

        {{-- Sapaan Pengguna untuk layar mobile & tablet agar header tetap rapi --}}
        <div
            class="border-t py-2 lg:hidden"
            style="border-color: var(--border-subtle);"
        >
            <p class="text-xs" style="color: var(--text-secondary);">
                Halo, <span class="font-medium" style="color: var(--text-primary);">{{ $userName }}</span>
            </p>
        </div>
    </div>
</header>
