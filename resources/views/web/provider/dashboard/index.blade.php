@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="card p-6">
        <h1 class="text-2xl font-extrabold">Provider dashboard</h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Authenticated provider shell. Onboarding, matching, and job management are next steps.</p>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-4"><div class="text-xs text-slate-500">Status</div><div class="mt-1 font-bold">{{ $driver->driver_admin_status == 1 ? 'Active' : 'Blocked' }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Wallet</div><div class="mt-1 font-bold">ZMW {{ number_format((float)($driver->wallet_money ?? 0), 2) }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Currency</div><div class="mt-1 font-bold">ZMW</div></div>
    </div>
</div>
@endsection
