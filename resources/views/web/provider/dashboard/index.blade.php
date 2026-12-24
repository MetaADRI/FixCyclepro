@extends('web.provider.layouts.app')
@section('content')
<div class="mx-auto max-w-3xl space-y-6 pb-24 lg:pb-8">
    @if (session('status'))
        <div class="rounded-xl bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
    @endif

    <div class="relative overflow-hidden rounded-3xl p-6 shadow-lifted" style="background:linear-gradient(135deg,#15383C 0%,#287D1B 58%,#F77601 100%)">
        <div class="relative z-10 flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-white/75">Provider workspace</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-white">Good to see you, {{ $driver->first_name ?: 'Provider' }}</h1>
                <p class="mt-1 text-sm text-white/85">Your work at a glance. Stay active to receive nearby requests.</p>
            </div>
            <a href="{{ route('provider.onboarding.index') }}" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/20 text-sm font-bold uppercase text-white ring-1 ring-white/40 backdrop-blur" aria-label="Edit provider profile">{{ strtoupper(substr(($driver->first_name ?: 'P'), 0, 1)) }}</a>
        </div>
    </div>

    <div class="flex items-end justify-between gap-3">
        <div>
            <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Today's overview</h2>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Tap a card to jump in.</p>
        </div>
        <span class="chip !min-h-0 shrink-0 px-3 py-1 text-xs">{{ $isActiveNow ? 'Active' : 'Offline' }}</span>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <a href="{{ route('provider.engagements.index') }}" class="group relative flex min-h-32 flex-col overflow-hidden rounded-3xl border border-slate-200 p-4 text-left transition duration-200 hover:-translate-y-1 hover:shadow-lifted active:scale-[0.98] dark:border-slate-700" style="background:linear-gradient(135deg,#FFF0D9,#FFE0C2)">
            <span class="brand-soft flex h-10 w-10 items-center justify-center rounded-xl">
                <svg class="h-5 w-5 brand-text" aria-hidden="true"><use href="#i-chat"/></svg>
            </span>
            <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ $dashboard['new_engagement_requests'] }}</p>
            <p class="mt-auto flex items-center gap-1 pt-1 text-xs font-bold text-slate-700">New requests <svg class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true"><use href="#i-chevron-right"/></svg></p>
        </a>
        <a href="{{ route('provider.engagements.index') }}" class="group relative flex min-h-32 flex-col overflow-hidden rounded-3xl border border-slate-200 p-4 text-left transition duration-200 hover:-translate-y-1 hover:shadow-lifted active:scale-[0.98] dark:border-slate-700" style="background:linear-gradient(135deg,#E8F5E9,#D7EFD9)">
            <span class="brand-soft flex h-10 w-10 items-center justify-center rounded-xl">
                <svg class="h-5 w-5 brand-text" aria-hidden="true"><use href="#i-star"/></svg>
            </span>
            <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ $dashboard['unread_notifications'] }}</p>
            <p class="mt-auto flex items-center gap-1 pt-1 text-xs font-bold text-slate-700">{{ $dashboard['available_requests'] }} open requests <svg class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true"><use href="#i-chevron-right"/></svg></p>
        </a>
        <a href="{{ route('provider.jobs.index') }}" class="group relative flex min-h-32 flex-col overflow-hidden rounded-3xl border border-slate-200 p-4 text-left transition duration-200 hover:-translate-y-1 hover:shadow-lifted active:scale-[0.98] dark:border-slate-700" style="background:linear-gradient(135deg,#E3F2FD,#D4E6FA)">
            <span class="brand-soft flex h-10 w-10 items-center justify-center rounded-xl">
                <svg class="h-5 w-5 brand-text" aria-hidden="true"><use href="#i-bookings"/></svg>
            </span>
            <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ count($dashboard['today_jobs']) }}</p>
            <p class="mt-auto flex items-center gap-1 pt-1 text-xs font-bold text-slate-700">Today's jobs ({{ $jobCounts['active'] }} active) <svg class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true"><use href="#i-chevron-right"/></svg></p>
        </a>
        <a href="{{ route('provider.reliability.index') }}" class="group relative flex min-h-32 flex-col overflow-hidden rounded-3xl border border-slate-200 p-4 text-left transition duration-200 hover:-translate-y-1 hover:shadow-lifted active:scale-[0.98] dark:border-slate-700" style="background:linear-gradient(135deg,#F3E8FF,#E9D8FF)">
            <span class="brand-soft flex h-10 w-10 items-center justify-center rounded-xl">
                <svg class="h-5 w-5 brand-text" aria-hidden="true"><use href="#i-shield"/></svg>
            </span>
            <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ $dashboard['reliability_percent'] !== null ? $dashboard['reliability_percent'] . '%' : '—' }}</p>
            <p class="mt-auto flex items-center gap-1 pt-1 text-xs font-bold text-slate-700">Reliability <svg class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true"><use href="#i-chevron-right"/></svg></p>
        </a>
    </div>

    <div class="card space-y-3 p-4 sm:p-5">
        <div class="flex items-center gap-3">
            <span class="brand-soft flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                <svg class="h-5 w-5 brand-text" aria-hidden="true"><use href="#i-pin"/></svg>
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Your service area</p>
                <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">Lusaka · {{ $isActiveNow ? 'Active and visible' : 'Offline' }}</p>
            </div>
            <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $isActiveNow ? 'bg-brand-500' : 'bg-slate-400' }}"></span>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <span><span class="text-amber-500">★</span> {{ number_format((float) $dashboard['overall_rating'], 1) }} <span class="text-slate-500">({{ $dashboard['reviews_count'] }})</span></span>
            <span class="text-slate-300 dark:text-slate-700">|</span>
            <span>{{ $dashboard['earnings']['currency'] }} {{ number_format($dashboard['earnings']['month'], 2) }} this month</span>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('provider.requests.index') }}" class="btn-primary !min-h-0 px-4 py-2 text-xs">Find requests</a>
            <a href="{{ route('provider.onboarding.index') }}" class="btn-ghost !min-h-0 px-4 py-2 text-xs">Edit profile</a>
        </div>
    </div>

    <div class="card p-6 border-2 {{ $isActiveNow ? 'border-green-300 bg-green-50/40 dark:border-green-700 dark:bg-green-900/10' : 'border-slate-200 dark:border-slate-700' }}">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-block h-3 w-3 rounded-full {{ $isActiveNow ? 'bg-green-500' : 'bg-slate-400' }}"></span>
                    <h2 class="text-xl font-extrabold">{{ $isActiveNow ? 'You are Active now' : 'You are Offline' }}</h2>
                </div>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                    {{ $isActiveNow ? 'Customers nearby can see you as available. Keep this page open so we know you are still active.' : 'Turn on Active when you are ready to receive nearby customer requests.' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    @if($lastSeenAt) Last seen: {{ \Carbon\Carbon::parse($lastSeenAt)->diffForHumans() }}. @endif
                    Auto-off after {{ (int) config('web.provider_auto_off_hours', 8) }} hours or {{ (int) config('web.provider_heartbeat_timeout_minutes', 10) }} minutes without a heartbeat.
                </p>
            </div>
            <form id="provider-availability-form" method="POST" action="{{ route('provider.availability.toggle') }}" class="space-y-3 min-w-[220px]">
                @csrf
                <input type="hidden" name="is_active_now" value="{{ $isActiveNow ? 0 : 1 }}">
                <input type="hidden" id="provider-gps-lat" name="lat" value="">
                <input type="hidden" id="provider-gps-lng" name="lng" value="">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="share_live_location" value="1" {{ $shareLiveLocation ? 'checked' : '' }} class="rounded">
                    <span>Share my live location while active</span>
                </label>
                <button id="provider-availability-btn" type="submit" class="btn-primary w-full {{ $isActiveNow ? '!bg-slate-700 hover:!bg-slate-800' : '' }}">
                    {{ $isActiveNow ? 'Go offline' : 'Go active now' }}
                </button>
            </form>
        </div>
        <p id="provider-gps-status" class="mt-2 text-xs text-slate-500">Turn on device location and tap “Go active now” to zoom to your exact GPS position. If location is off, we use your manually saved service location.</p>
        <p class="mt-1 text-xs text-slate-500">Your public map location is approximate for privacy. Exact location is shared only after a customer engages you.</p>
    </div>

    <div class="card p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-extrabold">Your live location map</h2>
                <p class="mt-0.5 text-xs text-slate-500">Map stays within the Lusaka service area. GPS pinpoint is used while you are active.</p>
            </div>
            <button type="button" id="provider-refresh-gps" class="btn-ghost !min-h-0 px-4 py-2 text-sm">Refresh GPS pinpoint</button>
        </div>
        <div class="relative mt-4">
            <div id="provider-dashboard-map" class="h-72 w-full rounded-xl border border-slate-200 dark:border-slate-700"></div>
            <div id="provider-dashboard-map-status" class="fix-map-status hidden"></div>
        </div>
        <p id="provider-location-summary" class="mt-2 text-xs text-slate-500">Location source: {{ $shareLiveLocation ? 'live GPS' : 'saved service location' }} ({{ number_format($mapLat, 5) }}, {{ number_format($mapLng, 5) }}).</p>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card p-6 lg:col-span-2">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold">Ratings and reputation</h2>
                    <p class="mt-1 text-sm text-slate-500">Your latest feedback and star breakdown.</p>
                </div>
                <div class="text-right">
                    <div class="text-3xl font-extrabold">{{ number_format((float) $dashboard['overall_rating'], 1) }}</div>
                    <div class="text-xs text-slate-500">{{ $dashboard['reviews_count'] }} rating{{ $dashboard['reviews_count'] === 1 ? '' : 's' }}</div>
                </div>
            </div>
            <div class="mt-3 text-lg text-amber-500">
                @for($i = 1; $i <= 5; $i++)<span class="{{ $i <= (int) round((float) $dashboard['overall_rating']) ? 'text-amber-500' : 'text-slate-300' }}">★</span>@endfor
            </div>
            @php $maxStars = max(1, max(array_values($dashboard['rating_distribution']))); @endphp
            <div class="mt-5 space-y-2">
                @foreach([5,4,3,2,1] as $stars)
                    @php $count = (int) ($dashboard['rating_distribution'][$stars] ?? 0); @endphp
                    <div class="flex items-center gap-3 text-xs">
                        <span class="w-8 font-semibold">{{ $stars }} ★</span>
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                            <div class="h-full rounded-full bg-amber-400" style="width: {{ (int) round(100 * $count / $maxStars) }}%"></div>
                        </div>
                        <span class="w-6 text-right text-slate-500">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-5 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Latest rating</div>
                @if($dashboard['latest_review'])
                    <div class="mt-2 flex items-center gap-2">
                        <span class="font-extrabold text-amber-500">{{ (int) $dashboard['latest_review']['rating'] }} ★</span>
                        <span class="text-xs text-slate-500">{{ $dashboard['latest_review']['created_at'] ?? '' }}</span>
                    </div>
                    <p class="mt-2 text-sm text-slate-700 dark:text-slate-200">{{ $dashboard['latest_review']['text'] ?: 'No written reason was provided.' }}</p>
                @else
                    <p class="mt-2 text-sm text-slate-500">No ratings yet. Complete engagements to build your reputation.</p>
                @endif
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                    <div class="text-xs text-slate-500">On time</div>
                    <div class="font-bold">{{ $dashboard['on_time_percent'] !== null ? $dashboard['on_time_percent'] . '%' : '—' }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                    <div class="text-xs text-slate-500">No-show rate</div>
                    <div class="font-bold">{{ $dashboard['no_show_rate'] !== null ? $dashboard['no_show_rate'] . '%' : '0%' }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-800">
                    <div class="text-xs text-slate-500">Response time</div>
                    <div class="font-bold">{{ $dashboard['response_time_minutes'] !== null ? $dashboard['response_time_minutes'] . ' min' : '—' }}</div>
                </div>
            </div>
            <div class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                <span class="font-semibold">{{ $dashboard['clients_served'] }}</span> total clients served ·
                <span class="font-semibold">{{ $dashboard['completed_jobs'] }}</span> completed jobs
            </div>
        </div>

        <div class="card p-6">
            <h2 class="text-lg font-extrabold">Earnings summary</h2>
            <p class="mt-1 text-sm text-slate-500">Read-only. Payouts are handled from your wallet.</p>
            <div class="mt-4 space-y-3">
                <div class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-700">
                    <span class="text-sm text-slate-500">Today</span>
                    <span class="font-bold">{{ $dashboard['earnings']['currency'] }} {{ number_format($dashboard['earnings']['today'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-700">
                    <span class="text-sm text-slate-500">This week</span>
                    <span class="font-bold">{{ $dashboard['earnings']['currency'] }} {{ number_format($dashboard['earnings']['week'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-700">
                    <span class="text-sm text-slate-500">This month</span>
                    <span class="font-bold">{{ $dashboard['earnings']['currency'] }} {{ number_format($dashboard['earnings']['month'], 2) }}</span>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-brand-50 px-4 py-3 dark:bg-slate-800">
                    <span class="text-sm font-semibold">All time</span>
                    <span class="font-extrabold">{{ $dashboard['earnings']['currency'] }} {{ number_format($dashboard['earnings']['total'], 2) }}</span>
                </div>
            </div>
            <div class="mt-4 rounded-xl border border-dashed border-slate-300 p-3 text-xs text-slate-500 dark:border-slate-700">
                Wallet balance: {{ $dashboard['earnings']['currency'] }} {{ number_format($dashboard['earnings']['wallet_balance'], 2) }}
            </div>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="card p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold">New engagement requests</h2>
                    <p class="mt-1 text-sm text-slate-500">Customers waiting for your response.</p>
                </div>
                <a href="{{ route('provider.engagements.index') }}" class="btn-ghost !min-h-0 h-9 px-3 text-xs">View all</a>
            </div>
            @if(!empty($dashboard['new_engagement_jobs']))
                <div class="mt-4 space-y-3">
                    @foreach($dashboard['new_engagement_jobs'] as $job)
                        <a href="{{ route('provider.engagements.show', $job['id']) }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 hover:border-brand-300 dark:border-slate-700">
                            <div>
                                <div class="font-semibold">{{ $job['title'] }}</div>
                                <div class="text-xs text-slate-500">{{ $job['customer_name'] }} · {{ $job['scheduled_label'] }}</div>
                            </div>
                            <span class="rounded-full {{ $job['status_tone'] }} px-3 py-1 text-xs font-semibold">{{ $job['status_label'] }}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="mt-4 rounded-xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700">No new engagement requests.</p>
            @endif
        </div>

        <div class="card p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold">Notifications</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $dashboard['unread_notifications'] }} unread.</p>
                </div>
                <a href="{{ route('provider.engagements.index') }}" class="btn-ghost !min-h-0 h-9 px-3 text-xs">Open inbox</a>
            </div>
            @if(!empty($dashboard['notifications']))
                <div class="mt-4 space-y-3">
                    @foreach($dashboard['notifications'] as $notification)
                        <div class="rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-700">
                            <div class="flex items-start justify-between gap-2">
                                <div class="font-semibold">{{ $notification['title'] }}</div>
                                @if(empty($notification['read_at']))<span class="h-2 w-2 rounded-full bg-brand-500"></span>@endif
                            </div>
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $notification['body'] }}</p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-4 rounded-xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700">No notifications yet.</p>
            @endif
        </div>
    </div>

    <div class="card p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold">Today's jobs</h2>
                <p class="mt-1 text-sm text-slate-500">Scheduled today or created today.</p>
            </div>
            <a href="{{ route('provider.jobs.index') }}" class="btn-ghost !min-h-0 h-9 px-3 text-xs">All jobs</a>
        </div>
        @if(!empty($dashboard['today_jobs']))
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach($dashboard['today_jobs'] as $job)
                    @php $jobRoute = $job['is_direct_engagement'] ? route('provider.engagements.show', $job['id']) : route('provider.jobs.show', $job['id']); @endphp
                    <a href="{{ $jobRoute }}" class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 hover:border-brand-300 dark:border-slate-700">
                        <div>
                            <div class="font-semibold">{{ $job['title'] }}</div>
                            <div class="text-xs text-slate-500">{{ $job['customer_name'] }} · {{ $job['scheduled_label'] }}</div>
                        </div>
                        <span class="rounded-full {{ $job['status_tone'] }} px-3 py-1 text-xs font-semibold">{{ $job['status_label'] }}</span>
                    </a>
                @endforeach
            </div>
        @else
            <p class="mt-4 rounded-xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700">No jobs scheduled for today.</p>
        @endif
    </div>

    @if(!empty($dashboard['pending_no_show_reports']))
        <div class="card p-6 border-amber-300 dark:border-amber-700">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold">Pending no-show reports</h2>
                    <p class="mt-1 text-sm text-slate-500">Respond within the deadline or dispute the claim.</p>
                </div>
                <a href="{{ route('provider.reliability.index') }}" class="btn-primary !min-h-0 h-9 px-3 text-xs">Respond</a>
            </div>
            <div class="mt-4 space-y-3">
                @foreach($dashboard['pending_no_show_reports'] as $report)
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-700">
                        <div>
                            <div class="font-semibold">Report #{{ $report['id'] }} · Job #{{ $report['booking_id'] }}</div>
                            <div class="text-xs text-slate-500">{{ $report['reason'] ?: 'No reason supplied' }}</div>
                            @if($report['response_due_at'])<div class="text-xs text-amber-600">Due {{ \Carbon\Carbon::parse($report['response_due_at'])->diffForHumans() }}</div>@endif
                        </div>
                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">{{ ucwords(str_replace('_', ' ', $report['status'])) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card p-6">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold">Private client history</h2>
                <p class="mt-1 text-sm text-slate-500">Only you can see these client names. They are never shown on your public profile.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-200">Private</span>
        </div>
        @if(!empty($dashboard['client_history']))
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="py-2 pr-4">Client</th>
                            <th class="py-2 pr-4">Date</th>
                            <th class="py-2 pr-4">Service</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2">Rating received</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dashboard['client_history'] as $item)
                            <tr class="border-t border-slate-200 dark:border-slate-700">
                                <td class="py-3 pr-4 font-semibold">{{ $item['customer_name'] }}</td>
                                <td class="py-3 pr-4 text-slate-500">{{ $item['date'] }}</td>
                                <td class="py-3 pr-4">{{ $item['title'] }}</td>
                                <td class="py-3 pr-4 text-slate-500">{{ $item['status_label'] }}</td>
                                <td class="py-3">
                                    @if($item['rating'])
                                        <span class="font-bold text-amber-500">{{ $item['rating'] }} ★</span>
                                        @if($item['rating_reason'])<div class="text-xs text-slate-500">{{ $item['rating_reason'] }}</div>@endif
                                    @else
                                        <span class="text-slate-400">Not rated</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mt-4 rounded-xl border border-dashed border-slate-300 p-4 text-sm text-slate-500 dark:border-slate-700">No completed client history yet.</p>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-4">
        <div class="card p-4"><div class="text-xs text-slate-500">Account</div><div class="mt-1 font-bold">{{ $driver->driver_admin_status == 1 ? 'Active' : 'Blocked' }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Onboarding</div><div class="mt-1 font-bold">{{ ucfirst($status) }} ({{ $completeness }}%)</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Can receive requests</div><div class="mt-1 font-bold">{{ $canReceive ? 'Yes' : 'No' }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Wallet</div><div class="mt-1 font-bold">ZMW {{ number_format((float)($driver->wallet_money ?? 0), 2) }}</div></div>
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
            <div class="font-semibold">Provider profile</div>
            <div class="text-sm text-slate-500">Update your onboarding details, services, location, and availability.</div>
        </div>
        <a href="{{ route('provider.onboarding.index') }}" class="btn-primary">Edit onboarding</a>
    </div>
</div>
<script>
(function(){
  const bounds = @json($mapBounds);
  const center = [{{ (float)$mapLat }}, {{ (float)$mapLng }}];
  const form = document.getElementById('provider-availability-form');
  const btn = document.getElementById('provider-availability-btn');
  const gpsStatus = document.getElementById('provider-gps-status');
  const latInput = document.getElementById('provider-gps-lat');
  const lngInput = document.getElementById('provider-gps-lng');
  const mapStatus = document.getElementById('provider-dashboard-map-status');
  const summary = document.getElementById('provider-location-summary');
  let map = null, marker = null, circle = null;

  function sync(latlng, zoom, label){
    if(marker) marker.setLatLng(latlng);
    if(circle) circle.setLatLng(latlng);
    if(map && zoom) map.setView(latlng, zoom);
    if(summary) summary.textContent = label + ' ('+Number(latlng.lat).toFixed(5)+', '+Number(latlng.lng).toFixed(5)+').';
  }
  window.FixMap.whenReady(function(){
    map = window.FixMap.create('provider-dashboard-map', {center:center,zoom:14,minZoom:11,maxBounds:bounds});
    if(!map){ if(mapStatus){ mapStatus.textContent='Map could not load. Please refresh.'; mapStatus.classList.remove('hidden'); } return; }
    marker = window.L.marker(center).addTo(map);
    circle = window.L.circle(center, {radius:10000}).addTo(map);
  }, function(){ if(mapStatus){ mapStatus.textContent='Map could not load. Please refresh.'; mapStatus.classList.remove('hidden'); } });

  function requestGps(done){
    if(!navigator.geolocation){
      if(gpsStatus) gpsStatus.textContent = 'Device location is unavailable or turned off. Set your location manually in onboarding, or continue using your saved service location.';
      done(null); return;
    }
    if(gpsStatus) gpsStatus.textContent = 'Requesting your device location... allow location access when prompted.';
    navigator.geolocation.getCurrentPosition(function(pos){
      const latlng = {lat:pos.coords.latitude, lng:pos.coords.longitude};
      const label = 'GPS pinpoint · accuracy ~'+Math.round(pos.coords.accuracy||0)+' m';
      sync(latlng, 16, label);
      if(mapStatus){ mapStatus.textContent = label; mapStatus.classList.remove('hidden'); }
      if(gpsStatus) gpsStatus.textContent = 'GPS location on. Exact position captured and zoomed on the map.';
      done({lat:latlng.lat, lng:latlng.lng});
    }, function(err){
      const reason = err && err.code === 1 ? 'Location permission was denied.' : 'Could not read your GPS location.';
      if(gpsStatus) gpsStatus.textContent = reason+' Enable location in your browser settings or set your location manually in onboarding.';
      done(null);
    }, {enableHighAccuracy:true, timeout:12000, maximumAge:0});
  }
  if(form){
    form.addEventListener('submit', function(e){
      const activating = form.querySelector('input[name="is_active_now"]').value === '1';
      if(!activating || latInput.value) return;
      e.preventDefault();
      btn.disabled = true;
      btn.textContent = 'Locating...';
      requestGps(function(coords){
        btn.disabled = false;
        btn.textContent = 'Go active now';
        if(coords){ latInput.value = Number(coords.lat).toFixed(7); lngInput.value = Number(coords.lng).toFixed(7); }
        form.submit();
      });
    });
  }
  const refresh = document.getElementById('provider-refresh-gps');
  if(refresh) refresh.addEventListener('click', function(){ requestGps(function(){}); });
})();
</script>
@endsection
