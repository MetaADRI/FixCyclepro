<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Create provider account' }} — {{ config('app.name', 'Fixcycle') }}</title>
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
            <h1 class="text-2xl font-extrabold">Create a provider account</h1>
            <p class="mt-1 text-sm text-slate-500">Offer services on Fixcycle and receive customer requests.</p>

            @if ($errors->any())
                <div class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('provider.register.submit') }}" class="mt-6 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium" for="first_name">First name</label>
                        <input id="first_name" name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name" class="input w-full" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium" for="last_name">Last name</label>
                        <input id="last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" class="input w-full" />
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="input w-full" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="phone">Phone number</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="+260 97 000 0000" class="input w-full" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="password">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password" class="input w-full" />
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input w-full" />
                </div>
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="terms" value="1" class="mt-0.5" required>
                    <span>I agree to the provider terms and understand my account will be reviewed before it can receive requests.</span>
                </label>
                <button type="submit" class="btn-primary w-full">Create provider account</button>
            </form>

            <div class="mt-4 space-y-2 text-center text-sm">
                <div>
                    <a href="{{ route('provider.login') }}" class="font-semibold text-brand-600">Already have a provider account? Sign in</a>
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
