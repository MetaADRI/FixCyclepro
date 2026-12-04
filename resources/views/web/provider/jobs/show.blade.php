@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('provider.jobs.index') }}" class="text-sm font-semibold text-brand-600">&larr; Back to jobs</a>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $job['status_tone'] }}">{{ $job['status_label'] }}</span>
    </div>

    @if (session('status'))
        <div class="card border-green-200 p-4 text-sm font-semibold text-green-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="card border-red-200 p-4 text-sm font-semibold text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="card p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold">{{ $job['title'] }}</h1>
                <p class="mt-1 text-sm text-slate-500">Job #{{ $job['id'] }}@if ($job['reference']) · {{ $job['reference'] }}@endif</p>
            </div>
            <div class="text-left sm:text-right">
                <p class="text-xl font-extrabold">{{ $job['budget'] !== null ? 'ZMW ' . number_format($job['budget'], 2) : 'Amount pending' }}</p>
                <p class="text-xs text-slate-400">{{ $job['scheduled_label'] }}</p>
            </div>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pickup</div>
                <p class="mt-1 text-sm">{{ $job['pickup_location'] ?: 'Not set' }}</p>
            </div>
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Drop-off</div>
                <p class="mt-1 text-sm">{{ $job['drop_location'] ?: 'Not set' }}</p>
            </div>
            @if ($job['description'])
                <div class="sm:col-span-2">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Customer notes</div>
                    <p class="mt-1 whitespace-pre-line text-sm">{{ $job['description'] }}</p>
                </div>
            @endif
        </div>
    </div>

    @if ($job['customer'])
        <div class="card p-5">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Customer</div>
            <div class="mt-2 flex items-center justify-between gap-3">
                <div class="font-semibold">{{ $job['customer']['name'] }}</div>
                @if ($job['customer']['phone'])
                    <a href="tel:{{ $job['customer']['phone'] }}" class="btn-ghost !min-h-0 h-10 px-3 text-xs">Call</a>
                @endif
            </div>
        </div>
    @endif

    @if ($job['is_awaiting_confirmation'])
        <div class="card border-amber-200 p-5">
            <div class="font-semibold text-amber-700">Waiting for customer confirmation</div>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                You marked this job complete. The customer can confirm it
                @if ($job['auto_confirm_at'])
                    before {{ $job['auto_confirm_at'] }}, after which it confirms automatically.
                @else
                    from their request page.
                @endif
            </p>
        </div>
    @endif

    @if (!empty($job['allowed_actions']))
        <div class="card space-y-4 p-5">
            <div>
                <h2 class="text-lg font-bold">Update status</h2>
                <p class="text-sm text-slate-500">Keep the customer informed as the job progresses.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                @if (in_array('arrived', $job['allowed_actions'], true))
                    <form method="POST" action="{{ route('provider.jobs.status', $job['id']) }}">
                        @csrf
                        <input type="hidden" name="action" value="arrived">
                        <button type="submit" class="btn-primary">I have arrived</button>
                    </form>
                @endif
                @if (in_array('started', $job['allowed_actions'], true))
                    <form method="POST" action="{{ route('provider.jobs.status', $job['id']) }}">
                        @csrf
                        <input type="hidden" name="action" value="started">
                        <button type="submit" class="btn-primary">Start job</button>
                    </form>
                @endif
            </div>

            @if (in_array('completed', $job['allowed_actions'], true))
                <form method="POST" action="{{ route('provider.jobs.status', $job['id']) }}" class="space-y-3 border-t border-slate-200 pt-4 dark:border-slate-700">
                    @csrf
                    <input type="hidden" name="action" value="completed">
                    <div>
                        <label for="completion-note" class="text-sm font-semibold">Completion note (optional)</label>
                        <textarea id="completion-note" name="note" rows="2" maxlength="255" class="input mt-1 w-full" placeholder="Anything the customer should know?"></textarea>
                    </div>
                    <button type="submit" class="btn-primary">Mark job complete</button>
                </form>
            @endif
        </div>
    @endif

    @if (in_array('cancelled', $job['allowed_actions'], true))
        <div class="card border-red-200 p-5" x-data="{ open: false }">
            <button type="button" class="text-sm font-semibold text-red-600" x-on:click="open = !open">Cancel this job</button>
            <form x-show="open" x-cloak method="POST" action="{{ route('provider.jobs.cancel', $job['id']) }}" class="mt-3 space-y-3" onsubmit="return confirm('Cancel this job? This cannot be undone.');">
                @csrf
                <div>
                    <label for="cancel-note" class="text-sm font-semibold">Reason (optional)</label>
                    <textarea id="cancel-note" name="note" rows="2" maxlength="255" class="input mt-1 w-full"></textarea>
                </div>
                <button type="submit" class="rounded-full bg-red-600 px-4 py-2 text-sm font-semibold text-white">Confirm cancellation</button>
            </form>
        </div>
    @endif

    @if (!empty($job['history']))
        <div class="card p-5">
            <h2 class="text-lg font-bold">Status history</h2>
            <div class="mt-4 space-y-3">
                @foreach ($job['history'] as $entry)
                    <div class="flex gap-3">
                        <div class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand-500"></div>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold">{{ $entry['label'] }}</div>
                            <div class="text-xs text-slate-400">
                                {{ $entry['occurred_at'] }}
                                @if ($entry['actor_type'])
                                    · {{ ucfirst($entry['actor_type']) }}
                                @endif
                            </div>
                            @if ($entry['note'])
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $entry['note'] }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
