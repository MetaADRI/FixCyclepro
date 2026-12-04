@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-5xl space-y-6" x-data="{
    requests: {{ Illuminate\Support\Js::from($requests) }},
    canReceive: {{ $canReceive ? 'true' : 'false' }},
    loading: false,
    feedUrl: {{ Illuminate\Support\Js::from(route('provider.requests.feed')) }},
    baseUrl: {{ Illuminate\Support\Js::from(url('/provider/requests')) }},
    async refresh() {
        if (this.loading) return;
        this.loading = true;
        try {
            const response = await fetch(this.feedUrl, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (response.ok) {
                const data = await response.json();
                this.requests = data.requests || [];
                this.canReceive = !!data.can_receive;
            }
        } catch (error) {
        } finally {
            this.loading = false;
        }
    },
    init() {
        this.timer = setInterval(() => this.refresh(), 15000);
    },
    destroy() {
        clearInterval(this.timer);
    }
}">
    <div class="card p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold">Available requests</h1>
                <p class="mt-1 text-sm text-slate-500">Matching web requests near your service area. Refreshes every 15 seconds.</p>
            </div>
            <button type="button" class="btn-primary" x-on:click="refresh()" x-bind:disabled="loading">
                <span x-show="!loading">Refresh</span>
                <span x-show="loading">Refreshing...</span>
            </button>
        </div>
    </div>

    <div x-show="!canReceive" class="card border-amber-200 p-5" x-cloak>
        <div class="font-semibold text-amber-700">Complete onboarding to receive requests</div>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Your provider profile must be approved for matching before requests can appear here.</p>
        <a href="{{ route('provider.onboarding.index') }}" class="btn-primary mt-3 inline-flex">Continue onboarding</a>
    </div>

    <div x-show="canReceive && requests.length === 0" class="card p-8 text-center" x-cloak>
        <div class="text-lg font-bold">No matching requests right now</div>
        <p class="mt-2 text-sm text-slate-500">New requests within your services, availability, and service radius will appear here automatically.</p>
    </div>

    <div class="space-y-3">
        <template x-for="request in requests" :key="request.id">
            <a x-bind:href="baseUrl + '/' + request.id" class="card block p-5 transition hover:border-brand-400 hover:shadow-md">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold" x-text="request.title || 'Service request'"></h2>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-200" x-text="request.booking_type === 1 ? 'Immediate' : 'Scheduled'"></span>
                            <span x-show="request.urgency" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700" x-text="request.urgency"></span>
                        </div>
                        <p class="mt-1 truncate text-sm text-slate-600 dark:text-slate-300" x-text="request.pickup_location || 'Pickup location not set'"></p>
                        <p class="truncate text-sm text-slate-500" x-show="request.drop_location" x-text="'Drop-off: ' + request.drop_location"></p>
                        <p class="mt-2 text-xs text-slate-400" x-text="request.scheduled_label + ' · ' + (request.distance_km !== null ? request.distance_km + ' km away' : 'Distance unavailable')"></p>
                    </div>
                    <div class="shrink-0 text-left sm:text-right">
                        <p class="text-sm font-extrabold" x-text="request.budget !== null ? 'ZMW ' + Number(request.budget).toFixed(2) : 'Budget open'"></p>
                        <p class="text-xs text-slate-400" x-text="request.created_at_human"></p>
                    </div>
                </div>
            </a>
        </template>
    </div>
</div>
@endsection
