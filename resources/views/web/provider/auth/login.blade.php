<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Provider sign in' }} — {{ config('app.name', 'Fixcycle') }}</title>
    @include('web.partials.theme-init')
    @include('web.partials.config')
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('build/app.css') }}">
    @endif
</head>
<body class="brand-glow min-h-screen bg-surface-muted text-slate-900 dark:text-white">
    <main class="mx-auto flex min-h-screen max-w-md flex-col items-center justify-center p-4 py-10">
        <a href="/" class="mb-8 flex flex-col items-center gap-3" aria-label="{{ config('app.name', 'Fixcycle') }} home">
            <img src="{{ asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-24 w-24 object-contain dark:hidden">
            <img src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-24 w-24 object-contain dark:block">
            <div class="text-center">
                <p class="text-sm font-extrabold tracking-tight text-slate-900 dark:text-white">Fixcycle</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Provider workspace</p>
            </div>
        </a>
        <div class="card w-full p-6 sm:p-8">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-brand-600">Provider account</p>
                <h1 class="mt-1 text-2xl font-extrabold">Sign in</h1>
            </div>
            <p class="mt-2 text-sm text-slate-500">Manage your services, requests, and jobs in one place.</p>
            @if ($errors->any())
                <div class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('provider.login.submit') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium">Email or phone</label>
                    <input name="login" value="{{ old('login') }}" required autocomplete="username" class="input w-full" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Password</label>
                    <input type="password" name="password" required autocomplete="current-password" class="input w-full" />
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Remember me</label>
                <button type="submit" class="btn-primary w-full">Sign in</button>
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
    </main>
</body>
</html>
