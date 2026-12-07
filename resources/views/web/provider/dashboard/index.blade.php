@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    @if (session('status'))
        <div class="rounded-xl bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
    @endif
    <div class="card p-6">
        <h1 class="text-2xl font-extrabold">Welcome, {{ $driver->first_name ?: 'Provider' }}</h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Manage your services, check new customer requests, and track your jobs in one place.</p>
    </div>
    <div class="grid gap-4 sm:grid-cols-4">
        <div class="card p-4"><div class="text-xs text-slate-500">Account</div><div class="mt-1 font-bold">{{ $driver->driver_admin_status == 1 ? 'Active' : 'Blocked' }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Onboarding</div><div class="mt-1 font-bold">{{ ucfirst($status) }} ({{ $completeness }}%)</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Can receive requests</div><div class="mt-1 font-bold">{{ $canReceive ? 'Yes' : 'No' }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Wallet</div><div class="mt-1 font-bold">ZMW {{ number_format((float)($driver->wallet_money ?? 0), 2) }}</div></div>
    </div>
    <div class="card p-4 flex items-center justify-between gap-3">
        <div>
            <div class="font-semibold">Available requests</div>
            <div class="text-sm text-slate-500">Browse web requests matching your services, availability, and radius.</div>
        </div>
        <a href="{{ route('provider.requests.index') }}" class="btn-primary">View requests</a>
    </div>

    <div class="card p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold">Most frequently requested services</h2>
                <p class="mt-1 text-sm text-slate-500">Real request totals from your marketplace, ranked by demand.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-200">Live stats</span>
        </div>

        @if (!empty($topRequestedServices))
            <div class="mt-4 space-y-3">
                @foreach ($topRequestedServices as $index => $service)
                    <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-700">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700 dark:bg-slate-800 dark:text-brand-300">{{ $index + 1 }}</span>
                            <div>
                                <div class="font-semibold">{{ $service['name'] }}</div>
                                @if (!empty($service['category']))
                                    <div class="text-xs text-slate-500">{{ $service['category'] }}</div>
                                @endif
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold">{{ $service['total_requests'] }}</div>
                            <div class="text-xs text-slate-500">request{{ $service['total_requests'] === 1 ? '' : 's' }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="mt-4 rounded-xl border border-dashed border-slate-300 p-5 text-sm text-slate-500 dark:border-slate-700">
                No services requested.
                <span class="block mt-1">When customers create requests, the most requested services will appear here automatically.</span>
            </div>
        @endif
    </div>
    <div class="card p-4 flex items-center justify-between gap-3">
        <div>
            <div class="font-semibold">My jobs</div>
            <div class="text-sm text-slate-500">{{ $jobCounts['active'] }} active job{{ $jobCounts['active'] === 1 ? '' : 's' }}. Update status and manage accepted work.</div>
        </div>
        <a href="{{ route('provider.jobs.index') }}" class="btn-primary">View jobs</a>
    </div>
    <div class="card p-4 flex items-center justify-between gap-3">
        <div>
            <div class="font-semibold">Provider profile</div>
            <div class="text-sm text-slate-500">Update your onboarding details, services, location, and availability.</div>
        </div>
        <a href="{{ route('provider.onboarding.index') }}" class="btn-primary">Edit onboarding</a>
    </div>
</div>
@endsection
