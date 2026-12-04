@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="card p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold">My jobs</h1>
                <p class="mt-1 text-sm text-slate-500">Jobs you won from customer bids. Update the status as you work.</p>
            </div>
            <a href="{{ route('provider.requests.index') }}" class="btn-ghost">Find more requests</a>
        </div>
        <div class="mt-5 flex gap-2">
            <a href="{{ route('provider.jobs.index', ['tab' => 'active']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tab === 'active' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-200' }}">
                Active ({{ $counts['active'] }})
            </a>
            <a href="{{ route('provider.jobs.index', ['tab' => 'past']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tab === 'past' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-200' }}">
                Past ({{ $counts['past'] }})
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="card border-green-200 p-4 text-sm font-semibold text-green-700">{{ session('status') }}</div>
    @endif

    @if (empty($jobs))
        <div class="card p-8 text-center">
            <div class="text-lg font-bold">{{ $tab === 'past' ? 'No past jobs yet' : 'No active jobs' }}</div>
            <p class="mt-2 text-sm text-slate-500">
                {{ $tab === 'past' ? 'Completed and cancelled jobs will appear here.' : 'When a customer accepts your bid, the job will appear here.' }}
            </p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($jobs as $job)
                <a href="{{ route('provider.jobs.show', $job['id']) }}" class="card block p-5 transition hover:border-brand-400 hover:shadow-md">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold">{{ $job['title'] }}</h2>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $job['status_tone'] }}">{{ $job['status_label'] }}</span>
                            </div>
                            <p class="mt-1 truncate text-sm text-slate-600 dark:text-slate-300">{{ $job['pickup_location'] ?: 'Pickup location not set' }}</p>
                            @if ($job['drop_location'])
                                <p class="truncate text-sm text-slate-500">Drop-off: {{ $job['drop_location'] }}</p>
                            @endif
                            <p class="mt-2 text-xs text-slate-400">{{ $job['scheduled_label'] }} · Job #{{ $job['id'] }}</p>
                        </div>
                        <div class="shrink-0 text-left sm:text-right">
                            <p class="text-sm font-extrabold">{{ $job['budget'] !== null ? 'ZMW ' . number_format($job['budget'], 2) : 'Amount pending' }}</p>
                            @if ($job['is_awaiting_confirmation'])
                                <p class="text-xs font-semibold text-amber-600">Awaiting customer confirmation</p>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
