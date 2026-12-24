@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-5xl space-y-6">
    <div class="card p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold">Direct engagements</h1>
                <p class="mt-1 text-sm text-slate-500">Customers who engaged you directly. Respond with an ETA and follow the job.</p>
            </div>
            <a href="{{ route('provider.jobs.index') }}" class="btn-ghost">My jobs</a>
        </div>
        <div class="mt-5 flex gap-2">
            <a href="{{ route('provider.engagements.index', ['tab' => 'active']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tab === 'active' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-200' }}">Active</a>
            <a href="{{ route('provider.engagements.index', ['tab' => 'past']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tab === 'past' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-200' }}">Past</a>
        </div>
    </div>

    @if (session('status'))
        <div class="card border-green-200 p-4 text-sm font-semibold text-green-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="card border-red-200 p-4 text-sm font-semibold text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="card p-5">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-base font-bold">Notifications</h2>
            <span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-bold brand-text dark:bg-brand-950/60">{{ $unread }} unread</span>
        </div>
        @if (empty($notifications))
            <p class="mt-3 text-sm text-slate-500">No engagement notifications yet.</p>
        @else
            <div class="mt-3 space-y-2">
                @foreach ($notifications as $notice)
                    <div class="rounded-2xl border border-slate-200 p-3 dark:border-slate-700">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold">{{ $notice['title'] ?: 'Engagement update' }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $notice['body'] ?: '' }}</p>
                                <p class="mt-1 text-[11px] text-slate-400">{{ $notice['created_at'] ?: '' }}</p>
                            </div>
                            @if (!$notice['read_at'])
                                <form method="POST" action="{{ route('provider.engagements.notifications.read', $notice['id']) }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-brand-600">Mark read</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if (empty($engagements))
        <div class="card p-8 text-center">
            <div class="text-lg font-bold">{{ $tab === 'past' ? 'No past engagements' : 'No active engagements' }}</div>
            <p class="mt-2 text-sm text-slate-500">Direct engagements from customers will appear here.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($engagements as $engagement)
                <a href="{{ route('provider.engagements.show', $engagement['id']) }}" class="card block p-5 transition hover:border-brand-400 hover:shadow-md">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold">{{ $engagement['customer']['name'] ?? 'Customer' }}</h2>
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $engagement['status_tone'] }}">{{ $engagement['status_label'] }}</span>
                            </div>
                            <p class="mt-1 truncate text-sm text-slate-600 dark:text-slate-300">{{ $engagement['title'] }}</p>
                            <p class="mt-1 truncate text-sm text-slate-500">{{ $engagement['job_location'] ?: 'Job location not set' }}</p>
                            <p class="mt-2 text-xs text-slate-400">{{ $engagement['scheduled_label'] }} · Engagement #{{ $engagement['id'] }}</p>
                        </div>
                        <div class="shrink-0 text-left sm:text-right">
                            @if ($engagement['eta_minutes'])
                                <p class="text-sm font-extrabold brand-text">{{ $engagement['eta_minutes'] }} min ETA</p>
                            @endif
                            @if ($engagement['is_awaiting_confirmation'])
                                <p class="text-xs font-semibold text-amber-600">Awaiting confirmation</p>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
