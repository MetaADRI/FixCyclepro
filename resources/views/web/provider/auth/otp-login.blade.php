<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Provider OTP sign in' }} - {{ config('app.name', 'Fixcycle') }}</title>
    <meta name="theme-color" content="#000000">
    <meta name="description" content="Sign in to your Fixcycle provider account with a one-time code.">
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
                <h1 class="mt-1 text-2xl font-extrabold">OTP sign in</h1>
            </div>
            <p class="mt-2 text-sm text-slate-500">Sign in with a one-time code sent to your phone.</p>
            @if (session('status'))
                <div class="mt-4 rounded-xl bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('provider.login.otp.send') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium">Phone</label>
                    <input name="phone" value="{{ old('phone', session('provider_otp_phone')) }}" required class="input w-full" />
                </div>
                <button type="submit" class="btn-ghost w-full">Send OTP</button>
            </form>
            <form method="POST" action="{{ route('provider.login.otp.submit') }}" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="phone" value="{{ old('phone', session('provider_otp_phone')) }}" />
                <div>
                    <label class="mb-1 block text-sm font-medium">OTP</label>
                    <input name="otp" required class="input w-full" />
                </div>
                <button type="submit" class="btn-primary w-full">Verify & sign in</button>
            </form>
            <div class="mt-4 text-center text-sm">
                <a href="{{ route('provider.login') }}" class="font-semibold text-brand-600">Use password instead</a>
            </div>
        </div>
    </main>
</body>
</html>
