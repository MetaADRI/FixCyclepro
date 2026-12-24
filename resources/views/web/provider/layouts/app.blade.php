<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Provider' }} - {{ config('app.name', 'Fixcycle') }}</title>
    <meta name="theme-color" content="#000000">
    <meta name="description" content="Manage your Fixcycle provider profile, requests, and jobs.">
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
</head>
<body class="min-h-screen bg-surface-muted text-slate-900 dark:text-white">
    @include('web.partials.icons')
    @php
        $provider = auth('provider')->user();
        $providerActive = (bool) ($provider->is_active_now ?? false);
        $providerName = trim(($provider->first_name ?? '').' '.($provider->last_name ?? '')) ?: 'Provider';
        $providerInitial = strtoupper(substr(($provider->first_name ?? 'P'), 0, 1));
        $navItems = [
            ['route' => 'provider.dashboard', 'pattern' => 'provider.dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
            ['route' => 'provider.requests.index', 'pattern' => 'provider.requests.*', 'label' => 'Requests', 'icon' => 'search'],
            ['route' => 'provider.jobs.index', 'pattern' => 'provider.jobs.*', 'label' => 'Jobs', 'icon' => 'bookings'],
            ['route' => 'provider.engagements.index', 'pattern' => 'provider.engagements.*', 'label' => 'Engagements', 'icon' => 'chat'],
            ['route' => 'provider.reliability.index', 'pattern' => 'provider.reliability.*', 'label' => 'Reliability', 'icon' => 'shield'],
            ['route' => 'provider.onboarding.index', 'pattern' => 'provider.onboarding.*', 'label' => 'Onboarding', 'icon' => 'profile'],
        ];
    @endphp
    <div class="min-h-screen lg:flex">
        <aside class="hidden w-72 shrink-0 border-r border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900 lg:flex lg:flex-col">
            <div class="border-b border-slate-200 px-6 py-5 dark:border-slate-700">
                <a href="{{ route('provider.dashboard') }}" class="flex items-center gap-3" aria-label="{{ config('app.name', 'Fixcycle') }} provider home">
                    <img src="{{ asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-11 w-11 object-contain dark:hidden">
                    <img src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-11 w-11 object-contain dark:block">
                    <div>
                        <div class="text-base font-extrabold leading-tight">Fixcycle</div>
                        <div class="text-xs font-medium text-brand-600">Provider workspace</div>
                    </div>
                </a>
            </div>
            <div class="px-4 pt-5">
                <div class="rounded-2xl border border-slate-200 bg-surface-muted p-4 dark:border-slate-700 dark:bg-slate-800/60">
                    <div class="flex items-center gap-3">
                        <div class="brand-bg brand-contrast flex h-11 w-11 items-center justify-center rounded-2xl text-sm font-extrabold">{{ $providerInitial }}</div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold">{{ $providerName }}</p>
                            <p class="mt-0.5 flex items-center gap-1.5 text-xs {{ $providerActive ? 'text-green-700 dark:text-green-400' : 'text-slate-500' }}">
                                <span class="inline-block h-2 w-2 rounded-full {{ $providerActive ? 'bg-green-500' : 'bg-slate-400' }}"></span>
                                {{ $providerActive ? 'Active and visible' : 'Offline' }}
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('provider.availability.toggle') }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="is_active_now" value="{{ $providerActive ? 0 : 1 }}">
                        <button type="submit" class="btn-ghost !min-h-0 w-full justify-center px-3 py-2 text-xs {{ $providerActive ? '' : 'text-brand-600' }}">
                            {{ $providerActive ? 'Go offline' : 'Go active now' }}
                        </button>
                    </form>
                </div>
            </div>
            <nav class="flex-1 space-y-1 px-3 py-4" aria-label="Provider">
                @foreach($navItems as $item)
                    <a href="{{ route($item['route']) }}" class="nav-item {{ request()->routeIs($item['pattern']) ? 'nav-item-active' : '' }}">
                        <svg class="h-5 w-5 shrink-0" aria-hidden="true"><use href="#i-{{ $item['icon'] }}"/></svg>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="space-y-3 border-t border-slate-200 p-4 dark:border-slate-700">
                <button type="button" class="btn-ghost w-full justify-between" @click="Alpine.store('theme').toggle()" x-data :aria-pressed="Alpine.store('theme').mode === 'dark'">
                    <span x-text="Alpine.store('theme').mode === 'dark' ? 'Light mode' : 'Dark mode'"></span>
                    <svg class="h-5 w-5 dark:hidden" aria-hidden="true"><use href="#i-moon"/></svg>
                    <svg class="hidden h-5 w-5 dark:block" aria-hidden="true"><use href="#i-sun"/></svg>
                </button>
                <a href="{{ route('provider.onboarding.index') }}" class="flex items-center gap-3 rounded-2xl bg-brand-50 px-4 py-3 text-sm dark:bg-brand-600/10">
                    <span class="brand-bg brand-contrast flex h-9 w-9 items-center justify-center rounded-xl">
                        <svg class="h-4 w-4" aria-hidden="true"><use href="#i-star"/></svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block font-semibold text-slate-900 dark:text-white">Grow your profile</span>
                        <span class="block text-xs text-slate-500 dark:text-slate-400">Services, area, availability</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('provider.logout') }}">
                    @csrf
                    <button type="submit" class="btn-ghost w-full justify-start gap-2">
                        <svg class="h-5 w-5" aria-hidden="true"><use href="#i-logout"/></svg>
                        Sign out
                    </button>
                </form>
            </div>
        </aside>
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur dark:border-slate-700 dark:bg-slate-900/95">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('provider.dashboard') }}" class="flex min-w-0 items-center gap-2.5" aria-label="{{ config('app.name', 'Fixcycle') }} provider home">
                        <img src="{{ asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-9 w-9 shrink-0 object-contain dark:hidden">
                        <img src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-9 w-9 shrink-0 object-contain dark:block">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold leading-tight">{{ $header ?? 'Provider' }}</p>
                            <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">Fixcycle provider</p>
                        </div>
                    </a>
                    <div class="flex items-center gap-2">
                        <button type="button" class="btn-ghost h-10 w-10 !min-h-0 !min-w-0 rounded-xl !p-0" x-data @click="Alpine.store('theme').toggle()" :aria-pressed="Alpine.store('theme').mode === 'dark'" aria-label="Toggle dark mode">
                            <svg class="h-5 w-5 dark:hidden" aria-hidden="true"><use href="#i-moon"/></svg>
                            <svg class="hidden h-5 w-5 dark:block" aria-hidden="true"><use href="#i-sun"/></svg>
                        </button>
                        <form method="POST" action="{{ route('provider.availability.toggle') }}">
                            @csrf
                            <input type="hidden" name="is_active_now" value="{{ $providerActive ? 0 : 1 }}">
                            <button type="submit" class="inline-flex min-h-0 h-10 items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold {{ $providerActive ? 'border-green-200 bg-green-50 text-green-700 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300' : 'border-slate-200 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                <span class="inline-block h-2 w-2 rounded-full {{ $providerActive ? 'bg-green-500' : 'bg-slate-400' }}"></span>
                                {{ $providerActive ? 'Active' : 'Offline' }}
                            </button>
                        </form>
                        <div class="brand-bg brand-contrast hidden h-10 w-10 items-center justify-center rounded-xl text-sm font-extrabold sm:flex">{{ $providerInitial }}</div>
                        <form method="POST" action="{{ route('provider.logout') }}" class="lg:hidden">
                            @csrf
                            <button type="submit" class="btn-ghost !min-h-0 h-10 px-3 text-xs">Sign out</button>
                        </form>
                    </div>
                </div>
            </header>
            <main class="flex-1 p-4 pb-24 sm:p-6 lg:pb-6">{{ $slot ?? '' }}@yield('content')</main>
            <nav class="pb-safe fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur dark:border-slate-700 dark:bg-slate-900/95 lg:hidden" aria-label="Provider mobile">
                <div class="grid grid-cols-5">
                    @foreach(array_slice($navItems, 0, 5) as $item)
                        <a href="{{ route($item['route']) }}" class="flex min-h-touch flex-col items-center justify-center gap-1 py-2 text-[11px] font-medium {{ request()->routeIs($item['pattern']) ? 'brand-text' : 'text-slate-500 dark:text-slate-400' }}">
                            <svg class="h-5 w-5" aria-hidden="true"><use href="#i-{{ $item['icon'] }}"/></svg>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>
        </div>
    </div>
    @auth('provider')
    @if(auth('provider')->user()->is_active_now ?? false)
    <script>
    (function(){
      const shareLive = {{ (auth('provider')->user()->share_live_location ?? false) ? 'true' : 'false' }};
      async function beat(pos){
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const body = {};
        if(pos && pos.coords){ body.lat = pos.coords.latitude; body.lng = pos.coords.longitude; }
        try {
          await fetch('{{ route('provider.availability.heartbeat') }}', {
            method:'POST',
            headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token},
            body: JSON.stringify(body),
            keepalive:true
          });
        } catch(e) {}
      }
      function tick(){
        if(shareLive && navigator.geolocation){
          navigator.geolocation.getCurrentPosition(beat, function(){ beat(); }, {enableHighAccuracy:false, timeout:8000, maximumAge:30000});
        } else {
          beat();
        }
      }
      tick();
      setInterval(tick, 45000);
      window.addEventListener('beforeunload', function(){ tick(); });
    })();
    </script>
    @endif
    @endauth
</body>
</html>

