<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Create provider account' }} - {{ config('app.name', 'Fixcycle') }}</title>
    <meta name="theme-color" content="#000000">
    <meta name="description" content="Create a Fixcycle provider account to receive customer requests.">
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
    <main x-data="{ showPassword: false, showConfirmPassword: false }" class="mx-auto flex min-h-screen max-w-5xl items-center p-4 py-10 sm:p-6">
        <div class="grid w-full gap-6 lg:grid-cols-2 lg:items-stretch">
            <section class="card hidden flex-col justify-between bg-gradient-to-br from-brand-600 to-brand-700 p-8 text-white lg:flex">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wide text-white/80">Fixcycle for providers</p>
                    <h1 class="mt-3 text-3xl font-extrabold leading-tight">Offer your service. Get real customer requests.</h1>
                    <p class="mt-3 text-sm text-white/85">Electricians, plumbers, cleaners, mechanics, movers, technicians, and more can join.</p>
                </div>
                <div class="mt-8 space-y-3 text-sm">
                    <div class="rounded-2xl bg-white/10 p-4"><div class="font-semibold">Any service type</div><div class="mt-1 text-white/80">Choose the services you offer during setup.</div></div>
                    <div class="rounded-2xl bg-white/10 p-4"><div class="font-semibold">Work in your area</div><div class="mt-1 text-white/80">Set your location, radius, and availability.</div></div>
                    <div class="rounded-2xl bg-white/10 p-4"><div class="font-semibold">You control your offers</div><div class="mt-1 text-white/80">See requests, send your price, and manage jobs.</div></div>
                </div>
            </section>

            <div class="card w-full p-6 sm:p-8">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/fixcycle-logo.png') }}" alt="{{ config('app.name', 'Fixcycle') }}" class="h-12 w-12 object-contain dark:hidden">
                    <img src="{{ asset('images/fixcycle-logo-dark.png') }}" alt="" aria-hidden="true" class="hidden h-12 w-12 object-contain dark:block">
                    <div>
                        <p class="text-sm font-semibold text-brand-600">Fixcycle provider account</p>
                        <h2 class="text-2xl font-extrabold">Create your account</h2>
                    </div>
                </div>
                                <p class="mt-1 text-sm text-slate-500">For electricians, plumbers, cleaners, drivers, and all other service providers. Free to join. You'll choose your services and rates next.</p>

                @if ($errors->any())
                    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('provider.register.submit') }}" class="mt-6 space-y-4" enctype="multipart/form-data">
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
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium" for="provider_type">Provider type</label>
                            <select id="provider_type" name="provider_type" class="input w-full">
                                <option value="individual" @selected(old('provider_type','individual')==='individual')>Individual</option>
                                <option value="business" @selected(old('provider_type')==='business')>Business</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium" for="provider_business_name">Business name (optional)</label>
                            <input id="provider_business_name" name="provider_business_name" value="{{ old('provider_business_name') }}" class="input w-full" placeholder="If registering as a business" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium" for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="input w-full" placeholder="you@example.com" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium" for="phone">Phone number</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="+260 97 000 0000" class="input w-full" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium" for="password">Password</label>
                            <span class="relative block">
                                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" required autocomplete="new-password" class="input w-full pr-12" />
                                <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 flex min-w-touch items-center justify-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" :aria-label="showPassword ? 'Hide password' : 'Show password'">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </button>
                            </span>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium" for="password_confirmation">Confirm password</label>
                            <span class="relative block">
                                <input id="password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" class="input w-full pr-12" />
                                <button type="button" @click="showConfirmPassword = !showConfirmPassword" class="absolute inset-y-0 right-0 flex min-w-touch items-center justify-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" :aria-label="showConfirmPassword ? 'Hide password' : 'Show password'">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </button>
                            </span>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 text-sm dark:border-slate-700">
                        <label class="mb-1 block text-sm font-medium" for="provider_credentials_file">Credentials/certificates (optional)</label>
                        <input id="provider_credentials_file" type="file" name="provider_credentials_file" class="block w-full text-sm" />
                        <p class="mt-1 text-xs text-slate-500">Optional. Uploading can earn a Verified badge after review. Never required to register.</p>
                        <label class="mt-2 mb-1 block text-sm font-medium" for="provider_credentials_notes">Credentials notes (optional)</label>
                        <input id="provider_credentials_notes" name="provider_credentials_notes" value="{{ old('provider_credentials_notes') }}" class="input w-full" placeholder="License number, trade certificate, etc." />
                    </div>
                    <label class="flex items-start gap-2 rounded-xl border border-slate-200 p-3 text-sm dark:border-slate-700">
                        <input type="checkbox" name="terms" value="1" class="mt-0.5" required>
                        <span>I agree to the provider terms and understand my account may be reviewed before it can receive requests.</span>
                    </label>
                    <button type="submit" class="btn-primary w-full">Create provider account</button>
                </form>

                <div class="mt-5 space-y-2 text-center text-sm">
                    <div>
                        <a href="{{ route('provider.login') }}" class="font-semibold text-brand-600">Already have an account? Sign in</a>
                    </div>
                    <div class="text-slate-500">
                        Want to book a service?
                        <a href="{{ route('web.login') }}" class="font-semibold text-brand-600">Customer sign in</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
