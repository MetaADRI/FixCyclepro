<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? 'Fixcycle' }} · {{ config('app.name', 'Fixcycle') }}</title>
    <meta name="theme-color" content="#000000">
    <meta name="description" content="Book taxis, deliveries, handyman services and more with {{ config('app.name', 'Fixcycle') }}.">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="/manifest.webmanifest?v=4">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/fixcycle-splash-192.png?v=4') }}">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/fixcycle-splash-512.png?v=4') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/fixcycle-splash-apple-touch.png?v=4') }}">
    @include('web.partials.theme-init')
    @include('web.partials.config')
    @include('web.partials.leaflet')
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('build/app.css') }}">
    @endif
    {{ $head ?? '' }}
</head>
<body class="min-h-screen bg-surface-muted">
    <x-web.toast />
    @include('web.partials.icons')

    <div x-data="appShell" class="flex min-h-screen">
        {{-- Desktop sidebar --}}
        <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900 lg:flex">
            <a href="/" class="flex items-center gap-3 px-6 py-5" aria-label="{{ config('app.name', 'Fixcycle') }} home">
                <img data-logo="light" src="{{ ($logo ?? null) ?: asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-12 w-12 object-contain dark:hidden">
                <img data-logo="dark" src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-12 w-12 object-contain dark:block">
            </a>
            <nav class="flex-1 space-y-1 px-3 py-2" aria-label="Main">
                <template x-for="item in nav" :key="item.path">
                    <a :href="item.path" class="nav-item" :class="{ 'nav-item-active': isActive(item.path) }">
                        <svg class="h-5 w-5 shrink-0" aria-hidden="true"><use :href="'#i-' + item.icon"/></svg>
                        <span x-text="item.label"></span>
                    </a>
                </template>
            </nav>
            <div class="border-t border-slate-200 px-6 py-4 dark:border-slate-700 space-y-3">
                <button type="button" class="btn-ghost w-full justify-between" @click="Alpine.store('theme').toggle()" x-data :aria-pressed="Alpine.store('theme').mode === 'dark'">
                    <span x-text="Alpine.store('theme').mode === 'dark' ? 'Light mode' : 'Dark mode'"></span>
                    <svg class="h-5 w-5 dark:hidden" aria-hidden="true"><use href="#i-moon"/></svg>
                    <svg class="hidden h-5 w-5 dark:block" aria-hidden="true"><use href="#i-sun"/></svg>
                </button>
                <div class="flex items-center gap-3" x-data="auth">
                    <template x-if="isLoggedIn">
                        <div class="flex items-center gap-3">
                            <div class="brand-bg brand-contrast flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold uppercase"
                                 x-text="(user?.first_name?.[0] || 'U')"></div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900 dark:text-white"
                                   x-text="user?.first_name || 'Account'"></p>
                                <div class="flex items-center justify-between gap-2">
                                    <a href="/app/profile" class="text-xs text-slate-500 dark:text-slate-400">Profile</a>
                                    <button type="button" class="inline-flex items-center gap-1 text-xs font-semibold text-danger hover:text-danger"
                                            @click="logout()">
                                        <svg class="h-3.5 w-3.5" aria-hidden="true"><use href="#i-logout"/></svg>
                                        Sign out
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                    <template x-if="!isLoggedIn">
                        <a href="/login" class="btn-primary w-full text-center text-sm">Sign in</a>
                    </template>
                </div>
            </div>
        </aside>

        {{-- Main column --}}
        <div class="flex min-h-screen w-full flex-col lg:pl-64">
            <header class="sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur dark:border-slate-700 dark:bg-slate-900/95 lg:hidden">
                <a href="/" class="flex items-center gap-2" aria-label="{{ config('app.name', 'Fixcycle') }} home">
                    <img data-logo="light" src="{{ ($logo ?? null) ?: asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-9 w-9 object-contain dark:hidden">
                    <img data-logo="dark" src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-9 w-9 object-contain dark:block">
                    <span class="text-sm font-extrabold tracking-tight text-slate-900 dark:text-white">{{ config('app.name', 'Fixcycle') }}</span>
                </a>
                <div class="flex items-center gap-1.5">
                    <button type="button" class="btn-ghost h-10 w-10 !min-h-0 !min-w-0 rounded-xl !p-0" x-data @click="Alpine.store('theme').toggle()" :aria-pressed="Alpine.store('theme').mode === 'dark'" aria-label="Toggle dark mode">
                        <svg class="h-5 w-5 dark:hidden" aria-hidden="true"><use href="#i-moon"/></svg>
                        <svg class="hidden h-5 w-5 dark:block" aria-hidden="true"><use href="#i-sun"/></svg>
                    </button>
                    <div x-data="auth" class="relative">
                        <template x-if="isLoggedIn">
                            <div x-data="{ menuOpen: false }" class="relative" @keydown.escape.window="menuOpen = false">
                                <button type="button"
                                        class="brand-bg brand-contrast flex h-10 w-10 items-center justify-center rounded-full text-sm font-bold uppercase"
                                        @click="menuOpen = !menuOpen" :aria-expanded="menuOpen" aria-label="Account menu"
                                        x-text="(user?.first_name?.[0] || 'U')"></button>
                                <div x-show="menuOpen" x-cloak @click.outside="menuOpen = false"
                                     class="absolute right-0 z-40 mt-2 w-52 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lifted dark:border-slate-700 dark:bg-slate-900">
                                    <div class="border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                                        <p class="truncate text-sm font-bold text-slate-900 dark:text-white" x-text="((user?.first_name || '') + ' ' + (user?.last_name || '')).trim() || 'Account'"></p>
                                        <p class="truncate text-xs text-slate-500" x-text="user?.email || ''"></p>
                                    </div>
                                    <a href="/app/engagements" class="flex items-center gap-2.5 px-4 py-3 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                                        <svg class="h-4 w-4 text-slate-400" aria-hidden="true"><use href="#i-star"/></svg>
                                        Engagements
                                    </a>
                                    <a href="/app/profile" class="flex items-center gap-2.5 px-4 py-3 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                                        <svg class="h-4 w-4 text-slate-400" aria-hidden="true"><use href="#i-profile"/></svg>
                                        Profile
                                    </a>
                                    <button type="button" class="flex w-full items-center gap-2.5 px-4 py-3 text-left text-sm font-semibold text-danger hover:bg-red-50 dark:hover:bg-red-950/40" @click="logout()">
                                        <svg class="h-4 w-4" aria-hidden="true"><use href="#i-logout"/></svg>
                                        Sign out
                                    </button>
                                </div>
                            </div>
                        </template>
                        <template x-if="!isLoggedIn">
                            <a href="/login" class="btn-primary !min-h-0 h-10 rounded-xl px-4 text-xs">Sign in</a>
                        </template>
                    </div>
                </div>
            </header>
            <main class="flex-1 pb-24 lg:pb-0">
                {{ $slot }}
            </main>

            {{-- Mobile bottom nav --}}
            <nav class="pb-safe fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur dark:border-slate-700 dark:bg-slate-900/95 lg:hidden"
                 x-data="appShell" aria-label="Mobile">
                <div class="grid grid-cols-6">
                    <template x-for="item in nav" :key="item.path">
                        <a :href="item.path"
                           class="flex min-h-touch flex-col items-center justify-center gap-1 py-2 text-[11px] font-medium"
                           :class="isActive(item.path) ? 'brand-text' : 'text-slate-500 dark:text-slate-400'">
                            <svg class="h-6 w-6" aria-hidden="true"><use :href="'#i-' + item.icon"/></svg>
                            <span x-text="item.label"></span>
                        </a>
                    </template>
                </div>
            </nav>
        </div>
    </div>

    <script>
        window.supportSlug = @json($slug ?? null);
    </script>
    {{ $scripts ?? '' }}
</body>
</html>