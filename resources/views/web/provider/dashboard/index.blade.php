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
