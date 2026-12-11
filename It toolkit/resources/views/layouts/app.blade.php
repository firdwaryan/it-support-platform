<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>{{ isset($title) ? "{$title} — {$appName}" : $appName }}</title>

        {{-- Inisialisasi tema sebelum render CSS untuk mencegah kedipan warna (FOUC) --}}
        <script>
            (function () {
                try {
                    var cookieMatch = document.cookie.match(/(?:^|;\s*)toolkit-theme=(dark|light)/);
                    var stored = cookieMatch ? cookieMatch[1] : window.localStorage.getItem('toolkit-theme');
                    var theme =
                        stored === 'dark' || stored === 'light'
                            ? stored
                            : window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
                              ? 'dark'
                              : 'light';
                    document.documentElement.setAttribute('data-theme', theme);
                    window.localStorage.setItem('toolkit-theme', theme);
                    if (!cookieMatch) {
                        document.cookie = 'toolkit-theme=' + theme + '; path=/; max-age=31536000; SameSite=Lax';
                    }
                } catch (e) {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="flex min-h-screen flex-col">
            <x-layout.header :app-name="$appName" :user-name="$userName" />

            <main class="flex-1">
                <div class="toolkit-container py-6 sm:py-8">
                    @yield('content')
                </div>
            </main>
        </div>

        {{-- Notifikasi ringan untuk klik modul placeholder / status koneksi ITAM --}}
        <div
            class="toolkit-toast"
            role="status"
            aria-live="polite"
            data-toolkit-toast
            data-visible="false"
        >
            <span
                class="h-2 w-2 shrink-0 rounded-full"
                style="background-color: var(--status-neutral);"
                data-toolkit-toast-dot
                aria-hidden="true"
            ></span>
            <span data-toolkit-toast-message></span>
            <button
                type="button"
                class="ml-1 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded"
                style="color: var(--text-muted);"
                aria-label="Tutup pemberitahuan"
                data-toolkit-toast-close
            >
                <x-ui.icon name="x" :size="13" />
            </button>
        </div>
    </body>
</html>
