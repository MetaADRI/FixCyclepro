@component('web.layouts.app', ['title' => ($profile['name'] ?? 'Provider') . ' - Profile'])
    <div class="mx-auto max-w-5xl px-4 py-6 pb-28 lg:pb-8 sm:px-6">
        <a href="/app/discover" class="text-sm font-semibold text-brand-700">&larr; Back to providers</a>

        <div class="mt-4 grid gap-4 lg:grid-cols-[1.1fr_.9fr]">
            <div class="card p-5 sm:p-6">
                <div class="flex items-start gap-4">
                    <img src="{{ $profile['photo'] ?: ($profile['avatar'] ?? '') }}" alt="{{ $profile['name'] }}" class="h-20 w-20 rounded-3xl object-cover bg-slate-100">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">{{ $profile['name'] ?: 'Provider' }}</h1>
                            @if(!empty($profile['verified']))
                                <span class="chip !min-h-0 px-2 py-1 text-[11px]">Verified</span>
                            @endif
                            @if(!empty($profile['badge']))
                                <span class="chip !min-h-0 px-2 py-1 text-[11px]">{{ $profile['badge'] }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-slate-500">{{ $profile['headline'] ?: 'Local service provider' }}</p>
                        @if(!empty($profile['rate_display']))
                            <p class="mt-1 text-sm font-semibold text-brand-700">{{ $profile['rate_display'] }}</p>
                        @endif
                        @if(!empty($profile['work_types']))
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @php $wtLabels = \App\Models\ProviderServiceOffering::workTypes(); @endphp
                                @foreach($profile['work_types'] as $wt)
                                    <span class="chip !min-h-0 px-2 py-1 text-[11px] !bg-slate-100 !text-slate-700">{{ $wtLabels[$wt] ?? $wt }}</span>
                                @endforeach
                            </div>
                        @endif
                        <div class="mt-3 flex flex-wrap gap-2 text-xs">
                            <span class="chip !min-h-0 px-2 py-1 text-[11px]">? {{ number_format((float)($profile['rating'] ?? 0), 1) }} ({{ $profile['review_count'] ?? 0 }} reviews)</span>
                            <span class="chip !min-h-0 px-2 py-1 text-[11px]">{{ $profile['jobs_completed'] ?? 0 }} jobs completed</span>
                            <span class="chip !min-h-0 px-2 py-1 text-[11px]">{{ $profile['clients_served'] ?? 0 }} clients served</span>
                            @if(!is_null($profile['reliability_percent']))
                                <span class="chip !min-h-0 px-2 py-1 text-[11px]">{{ number_format((float)$profile['reliability_percent'], 0) }}% reliability</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Service area</p>
                        <p class="mt-1 text-sm font-medium text-slate-900 dark:text-white">{{ $profile['neighbourhood'] ?: ($profile['area'] ?: 'Lusaka area') }}</p>
                        <p class="mt-1 text-xs text-slate-500">@if(!is_null($profile['distance_km'])) About {{ number_format((float)$profile['distance_km'], 1) }} km from your selected location. @else Distance shows when you search from a location. @endif</p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">About</p>
                        <p class="mt-1 text-sm text-slate-700 dark:text-slate-200">{{ $profile['bio'] ?: 'This provider has not added a bio yet.' }}</p>
                        <p class="mt-2 text-xs text-slate-500">Member since {{ $profile['member_since'] ?: 'recently' }}</p>
                    </div>
                </div>

                <div class="mt-6 rounded-2xl border border-brand-200 bg-brand-50/40 p-4 dark:border-brand-800 dark:bg-brand-600/5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Professional CV</h2>
                        @if(!is_null($profile['years_experience'] ?? null))
                            <span class="chip !min-h-0 px-3 py-1 text-xs font-semibold">{{ $profile['years_experience'] }} {{ (int)$profile['years_experience'] === 1 ? 'year' : 'years' }} experience</span>
                        @endif
                    </div>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Skills</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @forelse($profile['skills'] ?? [] as $skill)
                                    <span class="chip !min-h-0 px-2 py-1 text-[11px]">{{ $skill }}</span>
                                @empty
                                    <p class="text-sm text-slate-500">Not listed yet.</p>
                                @endforelse
                            </div>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Languages</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @forelse($profile['languages'] as $lang)
                                    <span class="chip !min-h-0 px-2 py-1 text-[11px]">{{ $lang }}</span>
                                @empty
                                    <p class="text-sm text-slate-500">Not listed.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                    @if(!empty($profile['credentials_notes']))
                        <div class="mt-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Certifications &amp; credentials</p>
                            <p class="mt-1 text-sm text-slate-700 dark:text-slate-200">{{ $profile['credentials_notes'] }}</p>
                        </div>
                    @endif
                </div>

                <div class="mt-6">
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Services and prices</h2>
                    <div class="mt-3 space-y-2">
                        @forelse($profile['services'] as $svc)
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 px-4 py-3 dark:border-slate-700">
                                <p class="text-sm font-medium text-slate-900 dark:text-white">{{ $svc['name'] }}</p>
                                <p class="text-sm font-semibold text-slate-900 dark:text-white">
                                    @if(!is_null($svc['price_from']))
                                        ZMW {{ number_format((float)$svc['price_from'],0) }}@if(!is_null($svc['price_to'])) - ZMW {{ number_format((float)$svc['price_to'],0) }}@endif @if(!empty($svc['unit'])) / {{ $svc['unit'] }} @endif
                                    @else
                                        Price on request
                                    @endif
                                </p>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No services listed yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Languages</h2>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @forelse($profile['languages'] as $lang)
                                <span class="chip !min-h-0 px-2 py-1 text-[11px]">{{ $lang }}</span>
                            @empty
                                <p class="text-sm text-slate-500">Not listed.</p>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Reliability</h2>
                        <dl class="mt-2 space-y-1 text-sm text-slate-700 dark:text-slate-200">
                            <div class="flex justify-between gap-3"><dt>Reliability</dt><dd>{{ !is_null($profile['reliability_percent']) ? number_format((float)$profile['reliability_percent'],0).'%' : 'Not enough data' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt>On-time</dt><dd>{{ !is_null($profile['on_time_percent']) ? number_format((float)$profile['on_time_percent'],0).'%' : 'Not enough data' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt>No-show rate</dt><dd>{{ !is_null($profile['no_show_rate']) ? number_format((float)$profile['no_show_rate'],0).'%' : 'Not enough data' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt>Response time</dt><dd>{{ !is_null($profile['response_time_minutes']) ? $profile['response_time_minutes'].' min' : 'Not enough data' }}</dd></div>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="card p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Overall rating</p>
                    <div class="mt-2 flex items-end gap-3">
                        <p class="text-4xl font-extrabold text-slate-900 dark:text-white">{{ number_format((float)($profile['rating'] ?? 0),1) }}</p>
                        <p class="pb-1 text-sm text-slate-500">out of 5 ({{ $profile['review_count'] ?? 0 }} reviews)</p>
                    </div>
                    <div class="mt-4 space-y-2">
                        @foreach([5,4,3,2,1] as $star)
                            @php $count = (int)($profile['rating_distribution'][$star] ?? 0); $total = max(1,(int)($profile['review_count'] ?? 0)); $pct = (int)round(($count/$total)*100); @endphp
                            <div class="flex items-center gap-2 text-xs">
                                <span class="w-8 text-slate-600 dark:text-slate-300">{{ $star }}?</span>
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"><div class="h-full rounded-full bg-amber-400" style="width: {{ $pct }}%"></div></div>
                                <span class="w-6 text-right text-slate-500">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                    <a href="/app/engagements/new?provider_id={{ urlencode($profile['id']) }}&segment_id={{ urlencode((string)($requestContext['segment_id'] ?? '')) }}&service_type_id={{ urlencode((string)($requestContext['service_type_id'] ?? '')) }}&lat={{ urlencode((string)($requestContext['lat'] ?? '')) }}&lng={{ urlencode((string)($requestContext['lng'] ?? '')) }}&address={{ urlencode((string)($requestContext['address'] ?? '')) }}" class="btn-primary mt-5 w-full text-center">Engage provider</a>
                    <button type="button" id="profile-shortlist" class="btn-ghost mt-2 w-full">Add to shortlist</button>
                    <p class="mt-2 text-xs text-slate-500">Contact details are shared after you engage.</p>
                </div>

                <div class="card p-5">
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Reviews</h2>
                    <div class="mt-3 space-y-3">
                        @forelse($profile['reviews'] as $review)
                            <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $review['author'] }}</p>
                                    <p class="text-xs text-slate-500">{{ $review['created_at'] }}</p>
                                </div>
                                <p class="mt-1 text-sm text-amber-600">{{ str_repeat('?', (int)$review['rating']) }}{{ str_repeat('?', max(0, 5-(int)$review['rating'])) }}</p>
                                @if(!empty($review['text']))
                                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $review['text'] }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No reviews yet.</p>
                        @endforelse
                    </div>
                    <p class="mt-4 text-xs text-slate-500">Reviews are shown without customer names for privacy.</p>
                </div>
            </div>
        </div>
    </div>
    <script>
    (function(){
        const provider = {!! json_encode(['id' => $profile['id'] ?? null, 'name' => $profile['name'] ?? null, 'headline' => $profile['headline'] ?? null, 'photo' => $profile['photo'] ?? null]) !!};
        const button = document.getElementById('profile-shortlist');
        if(!button || !provider.id) return;
        let shortlist = [];
        try{ shortlist = JSON.parse(localStorage.getItem('fixcycle_shortlist')||'[]'); if(!Array.isArray(shortlist)) shortlist=[]; }catch(e){ shortlist=[]; }
        const saved = shortlist.some(p=>p && String(p.id)===String(provider.id));
        button.textContent = saved ? 'Remove from shortlist' : 'Add to shortlist';
        button.addEventListener('click', ()=>{
            const exists = shortlist.some(p=>p && String(p.id)===String(provider.id));
            shortlist = exists ? shortlist.filter(p=>String(p.id)!==String(provider.id)) : shortlist.concat([provider]);
            localStorage.setItem('fixcycle_shortlist', JSON.stringify(shortlist));
            button.textContent = exists ? 'Add to shortlist' : 'Remove from shortlist';
        });
    })();
    </script>
@endcomponent
