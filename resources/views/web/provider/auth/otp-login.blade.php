<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Provider OTP sign in' }} - {{ config('app.name', 'Fixcycle') }}</title>
    @include('web.partials.theme-init')
    @include('web.partials.config')
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('build/app.css') }}">
    @endif
</head>
<body class="min-h-screen bg-surface-muted text-slate-900 dark:text-white">
    <main class="mx-auto flex min-h-screen max-w-md items-center p-4">
        <div class="card w-full p-6">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-12 w-12 object-contain dark:hidden">
                <img src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-12 w-12 object-contain dark:block">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Fixcycle</p>
                    <h1 class="text-2xl font-extrabold">Provider OTP sign in</h1>
                </div>
            </div>
            <p class="mt-3 text-sm text-slate-500">Sign in with a one-time code sent to your phone.</p>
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
