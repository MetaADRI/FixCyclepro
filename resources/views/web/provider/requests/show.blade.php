@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('provider.requests.index') }}" class="text-sm font-semibold text-brand-600 hover:underline">&larr; Back to requests</a>
        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-200">
            {{ $request['booking_type'] === 1 ? 'Immediate' : 'Scheduled' }}
        </span>
    </div>

    <div class="card p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold">{{ $request['title'] }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $request['scheduled_label'] }}</p>
            </div>
            <div class="text-left sm:text-right">
                <p class="text-lg font-extrabold">
                    @if($request['budget'] !== null)
                        ZMW {{ number_format($request['budget'], 2) }}
                    @else
                        Budget open
                    @endif
                </p>
                @if($request['urgency'])
                    <p class="text-xs font-semibold text-amber-600">{{ $request['urgency'] }}</p>
                @endif
            </div>
        </div>

        <div class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <p class="text-slate-400">Pickup</p>
                <p class="font-semibold">{{ $request['pickup_location'] ?: 'Not set' }}</p>
            </div>
            <div>
                <p class="text-slate-400">Drop-off</p>
                <p class="font-semibold">{{ $request['drop_location'] ?: 'Not set' }}</p>
            </div>
            <div>
                <p class="text-slate-400">Distance</p>
                <p class="font-semibold">{{ $request['distance_km'] !== null ? $request['distance_km'].' km away' : 'Unavailable' }}</p>
            </div>
            <div>
                <p class="text-slate-400">Requested</p>
                <p class="font-semibold">{{ $request['created_at_human'] ?: 'Recently' }}</p>
            </div>
        </div>

        @if($request['description'])
            <div class="mt-6 border-t border-slate-200 pt-4 dark:border-slate-700">
                <p class="text-sm text-slate-400">Request notes</p>
                <p class="mt-1 whitespace-pre-line text-sm text-slate-700 dark:text-slate-200">{{ $request['description'] }}</p>
            </div>
        @endif

        @if(!empty($request['photos']))
            <div class="mt-6 border-t border-slate-200 pt-4 dark:border-slate-700">
                <p class="text-sm text-slate-400">Photos</p>
                <div class="mt-2 flex flex-wrap gap-3">
                    @foreach($request['photos'] as $photo)
                        @php
                            $src = \Illuminate\Support\Str::startsWith($photo, ['http://', 'https://']) ? $photo : asset($photo);
                        @endphp
                        <img src="{{ $src }}" alt="Request photo" class="h-24 w-24 rounded-lg object-cover" loading="lazy">
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="card p-6">
        <h2 class="font-bold">Bidding</h2>
        <p class="mt-1 text-sm text-slate-500">This request is open for review. Bid actions will appear here when bidding opens for your account.</p>
    </div>
</div>
@endsection
