<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Masuk — {{ $appName }}</title>

        <script>
            (function () {
                try {
                    var stored = window.localStorage.getItem('toolkit-theme');
                    var theme =
                        stored === 'dark' || stored === 'light'
                            ? stored
                            : window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
                              ? 'dark'
                              : 'light';
                    document.documentElement.setAttribute('data-theme', theme);
                } catch (e) {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="flex min-h-screen flex-col">
            <div class="flex justify-end p-4">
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
            </div>

            <main class="flex flex-1 items-center justify-center px-4 pb-16">
                <div class="w-full max-w-sm space-y-6">
                    {{-- Identitas Aplikasi --}}
                    <div class="text-center">
                        <div
                            class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-lg border"
                            style="background-color: var(--bg-surface); border-color: var(--border-default); color: var(--text-primary);"
                        >
                            <x-ui.icon name="brand" :size="18" />
                        </div>
                        <h1 class="text-lg font-semibold tracking-tight" style="color: var(--text-primary);">
                            {{ $appName }}
                        </h1>
                        @if (! empty($profile['company_name']))
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                {{ $profile['company_name'] }}
                            </p>
                        @else
                            <p class="mt-0.5 text-xs" style="color: var(--text-secondary);">
                                Masuk menggunakan akun pengguna Toolkit Anda.
                            </p>
                        @endif
                    </div>

                    @if (session('status'))
                        <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
                    @endif

                    {{-- Form Login --}}
                    <form method="POST" action="{{ route('login.store') }}" class="ui-section p-5 sm:p-6">
                        @csrf

                        <div class="space-y-4">
                            <div>
                                <label for="username" class="ui-field-label">Username</label>
                                <x-ui.input
                                    id="username"
                                    name="username"
                                    type="text"
                                    class="ui-input-field font-mono"
                                    :value="old('username')"
                                    placeholder="Masukkan username"
                                    autocomplete="username"
                                    required
                                    autofocus
                                />
                                @error('username')
                                    <p class="ui-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password" class="ui-field-label">Password</label>
                                <x-ui.input
                                    id="password"
                                    name="password"
                                    type="password"
                                    class="ui-input-field"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                />
                                @error('password')
                                    <p class="ui-field-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    id="remember"
                                    name="remember"
                                    value="1"
                                    class="ui-checkbox"
                                    @checked((bool) old('remember'))
                                />
                                <label for="remember" class="cursor-pointer text-xs" style="color: var(--text-secondary);">
                                    Tetap masuk di perangkat ini
                                </label>
                            </div>

                            <x-ui.button type="submit" variant="primary" size="md" class="w-full">
                                <span>Masuk</span>
                            </x-ui.button>
                        </div>
                    </form>
                </div>
            </main>
        </div>
    </body>
</html>
