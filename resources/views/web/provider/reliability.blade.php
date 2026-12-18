@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('provider.engagements.index') }}" class="text-sm font-semibold text-brand-600">&larr; Back to engagements</a>
        <h1 class="text-xl font-extrabold">Reliability centre</h1>
    </div>

    @if (session('status'))
        <div class="card border-green-200 p-4 text-sm font-semibold text-green-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="card border-red-200 p-4 text-sm font-semibold text-red-700">{{ $errors->first() }}</div>
    @endif

    <div class="card p-5">
        <h2 class="text-lg font-bold">No-show reports</h2>
        <p class="mt-1 text-sm text-slate-500">Respond within the deadline to avoid an automatic rating.</p>
        <div class="mt-4 space-y-3">
            @forelse ($cases['reports'] as $report)
                <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-bold">Engagement #{{ $report['booking_id'] }}</p>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold dark:bg-slate-800">{{ str_replace('_', ' ', $report['status']) }}</span>
                    </div>
                    @if ($report['reason'])
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $report['reason'] }}</p>
                    @endif
                    @if ($report['response_due_at'])
                        <p class="mt-1 text-xs text-slate-400">Respond by {{ $report['response_due_at'] }}</p>
                    @endif
                    @if ($report['can_respond'])
                        <form method="POST" action="{{ route('provider.no-show-reports.respond', $report['id']) }}" class="mt-3 space-y-2">
                            @csrf
                            <input type="hidden" name="type" value="reason">
                            <textarea name="reason" rows="2" maxlength="2000" class="input w-full" placeholder="Explain what happened"></textarea>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="btn-primary">Explain</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('provider.no-show-reports.respond', $report['id']) }}" class="mt-2">
                            @csrf
                            <input type="hidden" name="type" value="dispute">
                            <button type="submit" class="btn-ghost">Dispute report</button>
                        </form>
                    @elseif ($report['provider_response'])
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Your response: {{ $report['provider_response'] }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">No no-show reports yet.</p>
            @endforelse
        </div>
    </div>

    <div class="card p-5">
        <h2 class="text-lg font-bold">Penalties and appeals</h2>
        <div class="mt-4 space-y-3">
            @forelse ($cases['penalties'] as $penalty)
                <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-bold">{{ str_replace('_', ' ', $penalty['type']) }}@if ($penalty['stars']) · {{ $penalty['stars'] }} stars @endif</p>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold dark:bg-slate-800">{{ str_replace('_', ' ', $penalty['status']) }}</span>
                    </div>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $penalty['reason'] }}</p>
                    @if ($penalty['appeal_note'])
                        <p class="mt-1 text-xs text-slate-500">Appeal: {{ $penalty['appeal_note'] }}</p>
                    @endif
                    @if ($penalty['can_appeal'])
                        <form method="POST" action="{{ route('provider.penalties.appeal', $penalty['id']) }}" class="mt-3 space-y-2">
                            @csrf
                            <textarea name="appeal_note" rows="2" maxlength="2000" class="input w-full" placeholder="Why should this penalty be reversed?">{{ old('appeal_note', $penalty['appeal_note'] ?? '') }}</textarea>
                            <button type="submit" class="btn-ghost">Submit appeal</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500">No penalties recorded.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
