@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-4xl space-y-6" x-data="webProviderEngagement">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('provider.engagements.index') }}" class="text-sm font-semibold text-brand-600">&larr; Back to engagements</a>
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $engagement['status_tone'] }}">{{ $engagement['status_label'] }}</span>
    </div>

    @if (session('status'))
        <div class="card border-green-200 p-4 text-sm font-semibold text-green-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="card border-red-200 p-4 text-sm font-semibold text-red-700">{{ $errors->first() }}</div>
    @endif
    <p x-show="error" class="card border-red-200 p-4 text-sm font-semibold text-red-700" x-text="error"></p>

    <div class="card p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold">{{ $engagement['title'] }}</h1>
                <p class="mt-1 text-sm text-slate-500">Engagement #{{ $engagement['id'] }}@if ($engagement['reference']) · {{ $engagement['reference'] }}@endif</p>
            </div>
            <div class="text-left sm:text-right">
                @if ($engagement['eta_minutes'])
                    <p class="text-xl font-extrabold brand-text">{{ $engagement['eta_minutes'] }} min ETA</p>
                @endif
                <p class="text-xs text-slate-400">{{ $engagement['scheduled_label'] }}</p>
            </div>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Exact job location</div>
                <p class="mt-1 text-sm">{{ $engagement['job_location'] ?: 'Not set' }}</p>
                @if ($engagement['job_latitude'] && $engagement['job_longitude'])
                    <p class="mt-1 text-xs text-slate-400">{{ $engagement['job_latitude'] }}, {{ $engagement['job_longitude'] }}</p>
                @endif
            </div>
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Budget</div>
                <p class="mt-1 text-sm">{{ $engagement['budget'] !== null ? 'ZMW ' . number_format($engagement['budget'], 2) : 'Not set' }}</p>
            </div>
            @if ($engagement['description'])
                <div class="sm:col-span-2">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Customer notes</div>
                    <p class="mt-1 whitespace-pre-line text-sm">{{ $engagement['description'] }}</p>
                </div>
            @endif
        </div>
    </div>

    @if ($engagement['customer'])
        <div class="card p-5">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Customer</div>
            <div class="mt-2 flex items-center justify-between gap-3">
                <div class="font-semibold">{{ $engagement['customer']['name'] }}</div>
                @if ($engagement['customer']['phone'])
                    <a href="tel:{{ $engagement['customer']['phone'] }}" class="btn-ghost !min-h-0 h-10 px-3 text-xs">Call</a>
                @endif
            </div>
        </div>
    @endif

    @if (!empty($engagement['arrival']))
        <div class="card p-5">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Arrival check-in</div>
            <p class="mt-1 text-sm font-semibold">{{ !empty($engagement['arrival']['verified']) ? 'Verified arrival near the job location' : 'Arrival recorded with unverified GPS' }}</p>
            @if (isset($engagement['arrival']['distance_meters']))
                <p class="mt-1 text-xs text-slate-500">{{ round((float) $engagement['arrival']['distance_meters']) }} m from job pin</p>
            @endif
        </div>
    @endif

    @if (in_array('accept', $engagement['allowed_actions'], true) || in_array('decline', $engagement['allowed_actions'], true))
        <div class="card space-y-4 p-5">
            <div>
                <h2 class="text-lg font-bold">Respond to this engagement</h2>
                <p class="text-sm text-slate-500">Accept with an ETA, or decline and the customer will be notified.</p>
            </div>
            <div>
                <label class="text-sm font-semibold">ETA (minutes)</label>
                <input type="number" min="1" max="{{ max(1, (int) config('web.engagement_eta_max_minutes', 240)) }}" class="input mt-1 w-full" x-model="eta" placeholder="e.g. 25">
            </div>
            <div>
                <label class="text-sm font-semibold">Note (optional)</label>
                <textarea class="input mt-1 w-full" rows="2" maxlength="255" x-model="note" placeholder="Anything the customer should know?"></textarea>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (in_array('accept', $engagement['allowed_actions'], true))
                    <button type="button" class="btn-primary" @click="respond('accept')">Accept engagement</button>
                @endif
                @if (in_array('decline', $engagement['allowed_actions'], true))
                    <button type="button" class="btn-ghost text-red-600" @click="respond('decline')">Decline</button>
                @endif
            </div>
            <form x-ref="respondForm" method="POST" action="{{ route('provider.engagements.respond', $engagement['id']) }}" class="hidden">
                @csrf
                <input type="hidden" name="action" x-ref="respondAction" value="accept">
                <input type="hidden" name="eta_minutes" x-ref="respondEta" value="">
                <input type="hidden" name="note" x-ref="respondNote" value="">
            </form>
        </div>
    @endif

    @if (array_intersect(['on_the_way', 'arrived', 'started', 'completed'], $engagement['allowed_actions']))
        <div class="card space-y-4 p-5">
            <div>
                <h2 class="text-lg font-bold">Update status</h2>
                <p class="text-sm text-slate-500">Arrival check-in records your GPS distance from the job location.</p>
            </div>
            <div>
                <label class="text-sm font-semibold">Note (optional)</label>
                <textarea class="input mt-1 w-full" rows="2" maxlength="255" x-model="note" placeholder="Add a short update for the customer"></textarea>
            </div>
            <div class="flex flex-wrap gap-2">
                @if (in_array('on_the_way', $engagement['allowed_actions'], true))
                    <button type="button" class="btn-ghost" @click="updateStatus('on_the_way')">On my way</button>
                @endif
                @if (in_array('arrived', $engagement['allowed_actions'], true))
                    <button type="button" class="btn-primary" @click="updateStatus('arrived')">I have arrived</button>
                @endif
                @if (in_array('started', $engagement['allowed_actions'], true))
                    <button type="button" class="btn-primary" @click="updateStatus('started')">Start job</button>
                @endif
                @if (in_array('completed', $engagement['allowed_actions'], true))
                    <button type="button" class="btn-primary" @click="updateStatus('completed')">Mark job complete</button>
                @endif
            </div>
            <form x-ref="statusForm" method="POST" action="{{ route('provider.engagements.status', $engagement['id']) }}" class="hidden">
                @csrf
                <input type="hidden" name="action" x-ref="statusAction" value="on_the_way">
                <input type="hidden" name="note" x-ref="statusNote" value="">
                <input type="hidden" name="lat" x-ref="statusLat" value="">
                <input type="hidden" name="lng" x-ref="statusLng" value="">
                <input type="hidden" name="accuracy" x-ref="statusAccuracy" value="">
            </form>
        </div>
    @endif

    @if ($engagement['is_awaiting_confirmation'])
        <div class="card border-amber-200 p-5">
            <div class="font-semibold text-amber-700">Waiting for customer confirmation</div>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">The customer can confirm completion from their engagement page.</p>
        </div>
    @endif

    @if (!empty($engagement['rating']) && ($engagement['rating']['source'] ?? 'customer') === 'customer')
        <div class="card p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Customer rating</div>
                    <p class="mt-1 text-xl font-extrabold text-amber-500">{{ str_repeat('★', (int) $engagement['rating']['rating']) }}{{ str_repeat('☆', max(0, 5 - (int) $engagement['rating']['rating'])) }}</p>
                </div>
                @if (!empty($engagement['rating']['provider_reply']))
                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Replied</span>
                @endif
            </div>
            @if (!empty($engagement['rating']['reason']))
                <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">{{ $engagement['rating']['reason'] }}</p>
            @endif
            @if (!empty($engagement['rating']['provider_reply']))
                <div class="mt-3 rounded-2xl bg-slate-50 p-3 dark:bg-slate-800">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Your reply</div>
                    <p class="mt-1 text-sm">{{ $engagement['rating']['provider_reply'] }}</p>
                </div>
            @endif
            <form method="POST" action="{{ route('provider.engagements.review', $engagement['id']) }}" class="mt-4 space-y-3">
                @csrf
                <label class="text-sm font-semibold">Public reply</label>
                <textarea name="reply" rows="3" maxlength="1200" class="input mt-1 w-full" placeholder="Thank the customer or explain your side">{{ old('reply', $engagement['rating']['provider_reply'] ?? '') }}</textarea>
                <button type="submit" class="btn-primary">Save reply</button>
            </form>
        </div>
    @endif

    @if (in_array('cancelled', $engagement['allowed_actions'], true))
        <div class="card border-red-200 p-5" x-data="{ open: false }">
            <button type="button" class="text-sm font-semibold text-red-600" x-on:click="open = !open">Cancel this engagement</button>
            <form x-show="open" x-cloak method="POST" action="{{ route('provider.jobs.cancel', $engagement['id']) }}" class="mt-3 space-y-3" onsubmit="return confirm('Cancel this engagement? This cannot be undone.');">
                @csrf
                <div>
                    <label class="text-sm font-semibold">Reason (optional)</label>
                    <textarea name="note" rows="2" maxlength="255" class="input mt-1 w-full"></textarea>
                </div>
                <button type="submit" class="rounded-full bg-red-600 px-4 py-2 text-sm font-semibold text-white">Confirm cancellation</button>
            </form>
        </div>
    @endif

    @if (!empty($engagement['history']))
        <div class="card p-5">
            <h2 class="text-lg font-bold">Status history</h2>
            <div class="mt-4 space-y-3">
                @foreach ($engagement['history'] as $entry)
                    <div class="flex gap-3">
                        <div class="mt-1 h-2 w-2 shrink-0 rounded-full bg-brand-500"></div>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold">{{ $entry['label'] }}</div>
                            <div class="text-xs text-slate-400">{{ $entry['occurred_at'] }}@if ($entry['actor_type']) · {{ ucfirst($entry['actor_type']) }}@endif</div>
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
