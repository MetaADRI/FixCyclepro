<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Provider sign in' }} — {{ config('app.name', 'Fixcycle') }}</title>
    <meta name="theme-color" content="#000000">
    <meta name="description" content="Sign in to your Fixcycle provider account to manage requests and jobs.">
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
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('build/app.css') }}">
    @endif
</head>
<body class="brand-glow min-h-screen bg-surface-muted text-slate-900 dark:text-white">
    <main x-data="{ showPassword: false }" class="mx-auto flex min-h-screen max-w-md flex-col items-center justify-center p-4 py-10">
        <a href="/" class="mb-8 flex flex-col items-center gap-3" aria-label="{{ config('app.name', 'Fixcycle') }} home">
            <img src="{{ asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-24 w-24 object-contain dark:hidden">
            <img src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-24 w-24 object-contain dark:block">
            <div class="text-center">
                <p class="text-sm font-extrabold tracking-tight text-slate-900 dark:text-white">Fixcycle</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Provider workspace</p>
            </div>
        </a>
        <div class="card w-full overflow-hidden p-0 sm:p-0">
            <div class="px-6 py-7 text-white sm:px-8" style="background:linear-gradient(135deg,#15383C 0%,#287D1B 60%,#F77601 100%)">
                <p class="text-xs font-bold uppercase tracking-widest text-white/75">Provider account</p>
                <h1 class="mt-1 text-2xl font-extrabold">Sign in</h1>
                <p class="mt-2 text-sm text-white/85">Manage your services, requests, and jobs in one place.</p>
            </div>
            <div class="p-6 sm:p-8">
            @if ($errors->any())
                <div class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('provider.login.submit') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium">Email or phone</label>
                    <input name="login" value="{{ old('login') }}" required autocomplete="username" placeholder="Email or Zambia phone number" class="input w-full" />
                    <p class="mt-1 text-xs text-slate-500">Use your registered email or Zambia phone number.</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Password</label>
                    <span class="relative block">
                        <input :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="current-password" class="input w-full pr-12" />
                        <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 flex min-w-touch items-center justify-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" :aria-label="showPassword ? 'Hide password' : 'Show password'">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </button>
                    </span>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Remember me</label>
                <button type="submit" class="btn-primary w-full !rounded-2xl !py-3.5 !text-base" style="background:linear-gradient(135deg,#287D1B,#1E6A14);">Sign in</button>
            </form>
            <div class="mt-4 space-y-2 text-center text-sm">
                <div>
                    <a href="{{ route('provider.login.otp') }}" class="font-semibold text-brand-600">Sign in with OTP</a>
                </div>
                <div>
                    <a href="{{ route('provider.register') }}" class="font-semibold text-brand-600">New provider? Create a provider account</a>
                </div>
                <div class="text-slate-500">
                    Looking to book a service instead?
                    <a href="{{ route('web.login') }}" class="font-semibold text-brand-600">Customer sign in</a>
                </div>
            </div>
            </div>
        </div>
    </main>
</body>
</html>
