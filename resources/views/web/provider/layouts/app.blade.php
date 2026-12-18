<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Provider' }} - {{ config('app.name', 'Fixcycle') }}</title>
    @include('web.partials.theme-init')
    @include('web.partials.config')
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('build/app.css') }}">
    @endif
</head>
<body class="min-h-screen bg-surface-muted text-slate-900 dark:text-white">
    @include('web.partials.icons')
    <div class="min-h-screen lg:flex">
        <aside class="hidden w-64 shrink-0 border-r border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900 lg:flex lg:flex-col">
            <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-700">
                <a href="{{ route('provider.dashboard') }}" class="flex items-center gap-3" aria-label="{{ config('app.name', 'Fixcycle') }} provider home">
                    <img src="{{ asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-10 w-10 object-contain dark:hidden">
                    <img src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-10 w-10 object-contain dark:block">
                    <div>
                        <div class="text-base font-extrabold leading-tight">Fixcycle Provider</div>
                        <div class="text-xs text-slate-500">For all service providers</div>
                    </div>
                </a>
            </div>
            <nav class="flex-1 px-3 py-4 space-y-1">
                <a href="{{ route('provider.dashboard') }}" class="nav-item {{ request()->routeIs('provider.dashboard') ? 'nav-item-active' : '' }}">Dashboard</a>
                <a href="{{ route('provider.requests.index') }}" class="nav-item {{ request()->routeIs('provider.requests.*') ? 'nav-item-active' : '' }}">Requests</a>
                <a href="{{ route('provider.jobs.index') }}" class="nav-item {{ request()->routeIs('provider.jobs.*') ? 'nav-item-active' : '' }}">Jobs</a>
                <a href="{{ route('provider.engagements.index') }}" class="nav-item {{ request()->routeIs('provider.engagements.*') ? 'nav-item-active' : '' }}">Engagements</a>
                <a href="{{ route('provider.reliability.index') }}" class="nav-item {{ request()->routeIs('provider.reliability.*') ? 'nav-item-active' : '' }}">Reliability</a>
                <a href="{{ route('provider.onboarding.index') }}" class="nav-item {{ request()->routeIs('provider.onboarding.*') ? 'nav-item-active' : '' }}">Onboarding</a>
            </nav>
            <div class="p-4 border-t border-slate-200 dark:border-slate-700">
                <form method="POST" action="{{ route('provider.logout') }}">
                    @csrf
                    <button type="submit" class="btn-ghost w-full">Sign out</button>
                </form>
            </div>
        </aside>
        <div class="flex-1">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur dark:border-slate-700 dark:bg-slate-900/95">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('provider.dashboard') }}" class="flex items-center gap-2" aria-label="{{ config('app.name', 'Fixcycle') }} provider home">
                        <img src="{{ asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-8 w-8 object-contain dark:hidden">
                        <img src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-8 w-8 object-contain dark:block">
                        <span class="font-bold">{{ $header ?? 'Provider' }}</span>
                    </a>
                    <div class="flex items-center gap-2">
                        @php $providerActive = (bool) (auth('provider')->user()->is_active_now ?? false); @endphp
                        <form method="POST" action="{{ route('provider.availability.toggle') }}" class="hidden sm:block">
                            @csrf
                            <input type="hidden" name="is_active_now" value="{{ $providerActive ? 0 : 1 }}">
                            <button type="submit" class="btn-ghost !min-h-0 h-10 px-3 text-xs {{ $providerActive ? 'text-green-700' : 'text-slate-600' }}">
                                <span class="inline-block h-2 w-2 rounded-full {{ $providerActive ? 'bg-green-500' : 'bg-slate-400' }} mr-1"></span>{{ $providerActive ? 'Active' : 'Offline' }}
                            </button>
                        </form>
                        <a href="{{ route('provider.requests.index') }}" class="btn-ghost !min-h-0 h-10 px-3 text-xs lg:hidden {{ request()->routeIs('provider.requests.*') ? 'text-brand-600' : '' }}">Requests</a>
                        <a href="{{ route('provider.jobs.index') }}" class="btn-ghost !min-h-0 h-10 px-3 text-xs lg:hidden {{ request()->routeIs('provider.jobs.*') ? 'text-brand-600' : '' }}">Jobs</a>
                        <a href="{{ route('provider.engagements.index') }}" class="btn-ghost !min-h-0 h-10 px-3 text-xs lg:hidden {{ request()->routeIs('provider.engagements.*') ? 'text-brand-600' : '' }}">Engagements</a>
                        <form method="POST" action="{{ route('provider.logout') }}" class="lg:hidden">
                            @csrf
                            <button type="submit" class="btn-ghost !min-h-0 h-10 px-3 text-xs">Sign out</button>
                        </form>
                    </div>
                </div>
            </header>
            <main class="p-4 sm:p-6">{{ $slot ?? '' }}@yield('content')</main>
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

