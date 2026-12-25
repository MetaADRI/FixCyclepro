@extends('web.provider.layouts.app')
@section('content')
@php
    $labels = [
        'basic_profile' => 'Basic profile',
        'services' => 'Services',
        'location' => 'Location & radius',
        'availability' => 'Availability',
        'vehicle_docs' => 'Vehicle & docs',
        'review' => 'Review',
    ];
@endphp
<div class="mx-auto max-w-6xl space-y-6">
    <div class="card p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-extrabold">Set up your provider profile</h1>
                <p class="text-sm text-slate-500">Choose the services you offer (plumbing, electrical, cleaning, transport, and more) so the right customer requests can find you.</p>
            </div>
            <div class="text-sm font-semibold">Completeness: {{ $completeness }}%</div>
        </div>
        <div class="mt-4 h-2 rounded bg-slate-200 dark:bg-slate-700"><div class="h-2 rounded bg-brand-600" style="width: {{ max(0,min(100,$completeness)) }}%"></div></div>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach($steps as $s)
                <a href="{{ route('provider.onboarding.index', ['step' => $s]) }}" class="rounded-full px-3 py-1 text-xs font-semibold {{ $s === $step ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200' }}">{{ $labels[$s] ?? $s }}</a>
            @endforeach
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-3 text-sm text-red-700">
            <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card p-6">
        <form method="POST" action="{{ route('provider.onboarding.save') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <input type="hidden" name="step" value="{{ $step }}">

            @if($step === 'basic_profile')
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium">First name</label><input name="first_name" class="input w-full" value="{{ old('first_name', data_get($payload,'basic_profile.first_name')) }}" required></div>
                    <div><label class="mb-1 block text-sm font-medium">Last name</label><input name="last_name" class="input w-full" value="{{ old('last_name', data_get($payload,'basic_profile.last_name')) }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Email</label><input name="email" type="email" class="input w-full" value="{{ old('email', data_get($payload,'basic_profile.email')) }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Phone</label><input name="phoneNumber" class="input w-full" value="{{ old('phoneNumber', data_get($payload,'basic_profile.phoneNumber')) }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Provider type</label><select name="provider_type" class="input w-full"><option value="individual" @selected(old('provider_type', data_get($payload,'basic_profile.provider_type','individual'))==='individual')>Individual</option><option value="business" @selected(old('provider_type', data_get($payload,'basic_profile.provider_type'))==='business')>Business</option></select></div>
                    <div><label class="mb-1 block text-sm font-medium">Business name (optional)</label><input name="provider_business_name" class="input w-full" value="{{ old('provider_business_name', data_get($payload,'basic_profile.provider_business_name')) }}"></div>
                </div>
                <div><label class="mb-1 block text-sm font-medium">Bio</label><textarea name="provider_bio" rows="4" class="input w-full">{{ old('provider_bio', data_get($payload,'basic_profile.provider_bio')) }}</textarea></div>
                <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4 dark:border-brand-800 dark:bg-brand-600/5">
                    <p class="text-sm font-bold">Professional CV details</p>
                    <p class="mt-0.5 text-xs text-slate-500">Customers see these on your public profile to judge your experience and skills.</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium">Headline</label><input name="provider_headline" class="input w-full" value="{{ old('provider_headline', data_get($payload,'basic_profile.provider_headline')) }}" placeholder="e.g. Licensed plumber · 8 years experience"></div>
                        <div><label class="mb-1 block text-sm font-medium">Years of experience</label><input name="years_experience" type="number" min="0" max="60" class="input w-full" value="{{ old('years_experience', data_get($payload,'basic_profile.years_experience')) }}" placeholder="e.g. 8"></div>
                        <div><label class="mb-1 block text-sm font-medium">Languages (comma separated)</label><input name="languages_known" class="input w-full" value="{{ old('languages_known', data_get($payload,'basic_profile.languages_known')) }}" placeholder="English, Bemba, Nyanja"></div>
                        <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium">Skills (comma separated)</label><input name="provider_skills" class="input w-full" value="{{ old('provider_skills', data_get($payload,'basic_profile.provider_skills')) }}" placeholder="Pipe fitting, Leak repair, Bathroom installations, Geyser servicing"></div>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium">Profile image</label><input type="file" name="profile_image" accept="image/*" class="block w-full text-sm"></div>
                    <div><label class="mb-1 block text-sm font-medium">Credentials/certificates (optional)</label><input type="file" name="provider_credentials_file" class="block w-full text-sm"><p class="mt-1 text-xs text-slate-500">Optional. Can earn a Verified badge after review.</p></div>
                </div>
                <div><label class="mb-1 block text-sm font-medium">Credentials notes (optional)</label><input name="provider_credentials_notes" class="input w-full" value="{{ old('provider_credentials_notes', data_get($payload,'basic_profile.provider_credentials_notes')) }}" placeholder="License/certificate details (optional)"></div>
            @elseif($step === 'services')
                <div x-data="{q:''}">
                    <label class="mb-2 block text-sm font-medium">What services do you offer?</label>
                    <p class="mb-2 text-xs text-slate-500">Pick all that apply. Free to join. You can add a custom service if it is not listed.</p>
                    <input x-model="q" type="search" class="input w-full mb-3" placeholder="Search categories/services...">
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach($segments as $segment)
                            @php $name = $segment->Name($driver->merchant_id); $checked = in_array($segment->id, old('segment_ids', (array) data_get($payload,'services.segment_ids',[]))); @endphp
                            <label class="flex items-center gap-2 rounded-xl border border-slate-200 p-3 dark:border-slate-700" x-show="q==='' || '{{ strtolower($name) }}'.includes(q.toLowerCase())">
                                <input type="checkbox" name="segment_ids[]" value="{{ $segment->id }}" {{ $checked ? 'checked' : '' }}>
                                <span><span class="font-medium">{{ $name }}</span><span class="block text-xs text-slate-500">{{ optional($segment->SegmentGroup)->group_name }}</span></span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Save after selecting categories to load specific services and set rates.</p>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium">Specific services and your rates (ZMW)</label>
                    <div class="space-y-2 max-h-[28rem] overflow-auto border rounded-xl p-3 dark:border-slate-700">
                        @forelse($serviceTypes as $st)
                            @php
                                $checked = in_array($st->id, old('service_type_ids', (array) data_get($payload,'services.service_type_ids',[])));
                                $rate = (array) data_get($payload, 'services.service_rates.'.$st->id, []);
                                $unit = old('service_rates.'.$st->id.'.pricing_unit', $rate['pricing_unit'] ?? 'per_job');
                                $from = old('service_rates.'.$st->id.'.price_from', $rate['price_from'] ?? '');
                                $to = old('service_rates.'.$st->id.'.price_to', $rate['price_to'] ?? '');
                            @endphp
                            <div class="rounded-lg border border-slate-200 p-3 dark:border-slate-700">
                                <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="service_type_ids[]" value="{{ $st->id }}" {{ $checked ? 'checked' : '' }}> <span>{{ $st->serviceName($driver->merchant_id) }}</span></label>
                                <div class="mt-2 grid gap-2 sm:grid-cols-3">
                                    <select name="service_rates[{{ $st->id }}][pricing_unit]" class="input w-full text-sm">
                                        @foreach(['per_job'=>'Per job','per_hour'=>'Per hour','per_day'=>'Per day','per_km'=>'Per km'] as $k=>$v)
                                            <option value="{{ $k }}" @selected($unit===$k)>{{ $v }}</option>
                                        @endforeach
                                    </select>
                                    <input name="service_rates[{{ $st->id }}][price_from]" value="{{ $from }}" class="input w-full text-sm" placeholder="From (ZMW)" type="number" min="0" step="0.01">
                                    <input name="service_rates[{{ $st->id }}][price_to]" value="{{ $to }}" class="input w-full text-sm" placeholder="To (ZMW, optional)" type="number" min="0" step="0.01">
                                </div>
                            </div>
                        @empty
                            <div class="text-sm text-slate-500">Select categories above and click Save to load services.</div>
                        @endforelse
                    </div>
                </div>
                <div class="rounded-xl border border-dashed border-slate-300 p-4 dark:border-slate-600">
                    <div class="font-medium">Custom service (if not listed)</div>
                    <p class="text-xs text-slate-500 mt-1">It goes live under "Other" immediately and is flagged for admin review/merge. You are not blocked.</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div><label class="mb-1 block text-sm font-medium">Custom service name</label><input name="custom_service_name" class="input w-full" value="{{ old('custom_service_name', data_get($payload,'services.custom_service_name')) }}" placeholder="e.g. Solar panel cleaning"></div>
                        <div><label class="mb-1 block text-sm font-medium">Description</label><input name="custom_service_description" class="input w-full" value="{{ old('custom_service_description', data_get($payload,'services.custom_service_description')) }}"></div>
                        <div><label class="mb-1 block text-sm font-medium">Rate unit</label><select name="custom_pricing_unit" class="input w-full">@foreach(['per_job'=>'Per job','per_hour'=>'Per hour','per_day'=>'Per day','per_km'=>'Per km'] as $k=>$v)<option value="{{ $k }}" @selected(old('custom_pricing_unit', data_get($payload,'services.custom_pricing_unit','per_job'))===$k)>{{ $v }}</option>@endforeach</select></div>
                        <div class="grid grid-cols-2 gap-2"><div><label class="mb-1 block text-sm font-medium">From (ZMW)</label><input name="custom_price_from" type="number" min="0" step="0.01" class="input w-full" value="{{ old('custom_price_from', data_get($payload,'services.custom_price_from')) }}"></div><div><label class="mb-1 block text-sm font-medium">To (ZMW)</label><input name="custom_price_to" type="number" min="0" step="0.01" class="input w-full" value="{{ old('custom_price_to', data_get($payload,'services.custom_price_to')) }}"></div></div>
                    </div>
                </div>
            @elseif($step === 'location')
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-bold">Pinpoint your service location</p>
                            <p class="mt-0.5 text-xs text-slate-500">Turn on device location so we zoom straight to your exact GPS position, or click the map / enter coordinates manually.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="provider-use-gps" class="btn-primary !min-h-0 px-4 py-2 text-sm">Use my GPS location</button>
                            <button type="button" id="provider-manual-pin" class="btn-ghost !min-h-0 px-4 py-2 text-sm">Set manually</button>
                        </div>
                    </div>
                    <p id="provider-geo-status" class="mt-3 text-xs text-slate-600 dark:text-slate-300">Location is off. Enable location on your device, or set your location manually using the map or the fields below.</p>
                </div>
                <div class="grid gap-4 md:grid-cols-3">
                    <div><label class="mb-1 block text-sm font-medium">Latitude</label><input id="provider-lat" name="provider_service_lat" class="input w-full" value="{{ old('provider_service_lat', data_get($payload,'location.provider_service_lat')) }}" required></div>
                    <div><label class="mb-1 block text-sm font-medium">Longitude</label><input id="provider-lng" name="provider_service_lng" class="input w-full" value="{{ old('provider_service_lng', data_get($payload,'location.provider_service_lng')) }}" required></div>
                    <div><label class="mb-1 block text-sm font-medium">Service radius (km)</label><input id="provider-radius" name="provider_service_radius_km" type="number" min="1" max="100" step="0.1" class="input w-full" value="{{ old('provider_service_radius_km', data_get($payload,'location.provider_service_radius_km',20)) }}" required></div>
                </div>
                <div class="relative">
                    <div id="provider-map" class="h-80 w-full rounded-xl border border-slate-200 dark:border-slate-700"></div>
                    <div id="provider-map-status" class="fix-map-status hidden"></div>
                </div>
                <p class="text-xs text-slate-500">Click the map to move your pin. Only locations within the Lusaka service area are accepted. Your exact GPS position is private until a customer engages you.</p>
            @elseif($step === 'availability')
                <div class="space-y-3">
                    @foreach(['monday','tuesday','wednesday','thursday','friday','saturday','sunday'] as $day)
                        @php $d = data_get($payload, "availability.$day", ['enabled'=>false,'start'=>'08:00','end'=>'17:00']); @endphp
                        <div class="grid gap-3 sm:grid-cols-4 items-center rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                            <label class="flex items-center gap-2 font-medium capitalize"><input type="checkbox" name="availability[{{ $day }}][enabled]" value="1" {{ !empty($d['enabled']) ? 'checked':'' }}> {{ $day }}</label>
                            <div><label class="text-xs text-slate-500">Start</label><input type="time" name="availability[{{ $day }}][start]" value="{{ $d['start'] ?? '08:00' }}" class="input w-full"></div>
                            <div><label class="text-xs text-slate-500">End</label><input type="time" name="availability[{{ $day }}][end]" value="{{ $d['end'] ?? '17:00' }}" class="input w-full"></div>
                            <div class="text-xs text-slate-500">Leave unchecked for unavailable.</div>
                        </div>
                    @endforeach
                </div>
            @elseif($step === 'vehicle_docs')
                <div class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800">This category requires vehicle/details. Legacy mobile flow is unchanged; this is the provider web onboarding capture.</div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium">Vehicle make</label><input name="vehicle_make" class="input w-full" value="{{ old('vehicle_make', data_get($payload,'vehicle_docs.vehicle_make')) }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Vehicle model</label><input name="vehicle_model" class="input w-full" value="{{ old('vehicle_model', data_get($payload,'vehicle_docs.vehicle_model')) }}"></div>
                    <div><label class="mb-1 block text-sm font-medium">Vehicle number / plate</label><input name="vehicle_number" class="input w-full" value="{{ old('vehicle_number', data_get($payload,'vehicle_docs.vehicle_number')) }}" required></div>
                    <div><label class="mb-1 block text-sm font-medium">Vehicle color</label><input name="vehicle_color" class="input w-full" value="{{ old('vehicle_color', data_get($payload,'vehicle_docs.vehicle_color')) }}"></div>
                </div>
                <div><label class="mb-1 block text-sm font-medium">Vehicle/document upload (optional)</label><input type="file" name="vehicle_document" class="block w-full text-sm"></div>
            @elseif($step === 'review')
                <div class="space-y-4">
                    <div class="rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-800">
                        <div class="font-semibold mb-2">Summary</div>
                        <div><strong>Name:</strong> {{ data_get($payload,'basic_profile.first_name') }} {{ data_get($payload,'basic_profile.last_name') }}</div>
                        <div><strong>Contact:</strong> {{ data_get($payload,'basic_profile.email') }} {{ data_get($payload,'basic_profile.phoneNumber') }}</div>
                        <div><strong>Segments:</strong> {{ implode(', ', (array) data_get($payload,'services.segment_ids',[])) }}</div>
                        <div><strong>Location:</strong> {{ data_get($payload,'location.provider_service_lat') }}, {{ data_get($payload,'location.provider_service_lng') }} ({{ data_get($payload,'location.provider_service_radius_km') }} km)</div>
                        <div><strong>Completeness:</strong> {{ $completeness }}%</div>
                    </div>
                    @if(!empty($missing))
                        <div class="rounded-xl bg-red-50 p-4 text-sm text-red-700">
                            <div class="font-semibold">Missing requirements</div>
                            <ul class="list-disc pl-5">@foreach($missing as $m)<li>{{ $m }}</li>@endforeach</ul>
                        </div>
                    @else
                        <div class="rounded-xl bg-green-50 p-4 text-sm text-green-700">All required fields are complete. You can submit onboarding.</div>
                    @endif
                </div>
            @endif

            <div class="flex flex-wrap gap-3">
                <button type="submit" name="action" value="save" class="btn-primary">Save & continue</button>
                <button type="submit" name="action" value="stay" class="btn-ghost">Save</button>
                @if($step === 'review')
                    <button type="submit" formaction="{{ route('provider.onboarding.submit') }}" class="btn-primary" {{ !empty($missing) ? 'disabled' : '' }}>Submit onboarding</button>
                @endif
            </div>
        </form>
    </div>
</div>

@if($step === 'location')
<script>
(function(){
  const bounds = @json($mapBounds);
  const latInput = document.getElementById('provider-lat');
  const lngInput = document.getElementById('provider-lng');
  const radiusInput = document.getElementById('provider-radius');
  const status = document.getElementById('provider-geo-status');
  const mapStatus = document.getElementById('provider-map-status');
  const gpsBtn = document.getElementById('provider-use-gps');
  const manualBtn = document.getElementById('provider-manual-pin');
  let map = null, marker = null, circle = null;

  function setStatus(msg, err){ status.textContent = msg; status.className = 'mt-3 text-xs ' + (err ? 'text-red-600 font-medium' : 'text-slate-600 dark:text-slate-300'); }
  function sync(latlng, zoom){
    latInput.value = Number(latlng.lat).toFixed(7);
    lngInput.value = Number(latlng.lng).toFixed(7);
    if(marker) marker.setLatLng(latlng);
    if(circle) circle.setLatLng(latlng);
    if(map && zoom) map.setView(latlng, zoom);
  }
  window.FixMap.whenReady(function(){
    map = window.FixMap.create('provider-map', {center:[-15.4167,28.2833],zoom:12,minZoom:11,maxBounds:bounds});
    if(!map){ setStatus('Map library failed to load. Please refresh the page.', true); return; }
    const lat = parseFloat(latInput.value || '-15.4167');
    const lng = parseFloat(lngInput.value || '28.2833');
    marker = window.L.marker([lat,lng], {draggable:true}).addTo(map);
    circle = window.L.circle([lat,lng], {radius:(parseFloat(radiusInput.value||'10')||10)*1000}).addTo(map);
    map.on('click', function(e){ sync(e.latlng); setStatus('Location pin set manually at '+latInput.value+', '+lngInput.value+'.'); });
    marker.on('dragend', function(e){ sync(e.target.getLatLng()); setStatus('Location pin moved to '+latInput.value+', '+lngInput.value+'.'); });
    radiusInput.addEventListener('change', function(){ circle.setRadius((parseFloat(radiusInput.value||'10')||10)*1000); });
    if(latInput.value && lngInput.value){ map.setView([lat,lng], 13); }
  }, function(){ setStatus('Map library failed to load. Please refresh the page.', true); });

  function requestGps(){
    if(!navigator.geolocation){ setStatus('Device location is not supported by this browser. Set your location manually by clicking the map or entering coordinates.', true); return; }
    setStatus('Requesting your device location... allow location access when prompted.');
    navigator.geolocation.getCurrentPosition(function(pos){
      const latlng = {lat:pos.coords.latitude, lng:pos.coords.longitude};
      sync(latlng, 16);
      setStatus('GPS location on. Map zoomed to your exact position ('+latInput.value+', '+lngInput.value+').');
      if(mapStatus){ mapStatus.textContent = 'GPS pinpoint'; mapStatus.classList.remove('hidden'); }
    }, function(err){
      const reason = err && err.code === 1 ? 'Location permission was denied.' : 'Could not read your GPS location.';
      setStatus(reason+' Turn on location in your browser settings, or set your location manually by clicking the map or entering coordinates below.', true);
    }, {enableHighAccuracy:true, timeout:12000, maximumAge:0});
  }
  gpsBtn.addEventListener('click', requestGps);
  manualBtn.addEventListener('click', function(){ setStatus('Click anywhere on the map to place your pin, or type latitude and longitude below.'); if(map) map.setView([-15.4167,28.2833], 12); });
})();
</script>
@endif

@if($step === 'basic_profile')
<script>
(function(){
  const rateData = @json(collect(\App\Models\ProviderServiceOffering::rateTypes())->mapWithKeys(fn($label,$key) => [$key => \App\Models\ProviderServiceOffering::rateGuidance($key)])->all());
  const presets = {per_hour:[5,10,15,20,25,30],per_job:[100,150,200,250,300,500],per_day:[150,200,250,300,400,500],per_week:[600,800,1000,1200,1500,2000],per_month:[2500,3000,4000,5000,6000,8000],per_quarter:[7500,10000,12000,15000,20000,25000],per_year:[30000,40000,48000,60000,80000,100000]};
  const typeEl = document.getElementById('provider_rate_type');
  const amountEl = document.getElementById('provider_rate_amount');
  const presetsEl = document.getElementById('rate-presets');
  const tipEl = document.getElementById('rate-tip');
  if(!typeEl || !amountEl || !tipEl) return;

  function render(){
    const type = typeEl.value;
    const g = rateData[type] || null;
    presetsEl.innerHTML = '';
    (presets[type] || []).forEach(v => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'rounded-full border border-emerald-300 bg-white px-3 py-1 text-xs font-medium text-emerald-800 hover:bg-emerald-100';
      b.textContent = 'ZMW ' + v;
      b.addEventListener('click', function(){ amountEl.value = v; amountEl.dispatchEvent(new Event('input')); });
      presetsEl.appendChild(b);
    });
    const val = amountEl.value === '' ? null : parseFloat(amountEl.value);
    if(!g){
      tipEl.className = 'mt-4 rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-700';
      tipEl.textContent = 'Choose a rate type and amount so customers can find and compare your services.';
      tipEl.style.transform = '';
      return;
    }
    let html = '<div class="font-medium">Visibility tip</div><div class="mt-1">' + g.tip + '</div>';
    let tone = 'border-blue-200 bg-blue-50 text-blue-900';
    if(val !== null && !isNaN(val)){
      if(val < g.too_low){
        html += '<div class="mt-2 font-medium">Suggestion: try ZMW ' + g.recommended + ' or a little more</div><div class="mt-1 text-xs">Rates below ZMW ' + g.too_low + ' can look unusually low and may reduce trust or lead to rushed jobs. You can still choose any amount you want.</div>';
        tone = 'border-amber-300 bg-amber-50 text-amber-900';
      } else if(val > g.too_high){
        html += '<div class="mt-2 font-medium">Suggestion: around ZMW ' + g.recommended + ' gets more requests</div><div class="mt-1 text-xs">Customers often compare several providers. A rate near ZMW ' + g.recommended + ' can bring more steady work; you can always quote a higher price for complex jobs.</div>';
        tone = 'border-amber-300 bg-amber-50 text-amber-900';
      } else {
        html += '<div class="mt-2 font-medium text-green-700">Good starting range</div>';
        tone = 'border-green-200 bg-green-50 text-green-900';
      }
    }
    tipEl.className = 'mt-4 rounded-lg border px-3 py-3 text-sm transition-all duration-300 ' + tone;
    tipEl.innerHTML = html;
    if(val !== null && !isNaN(val) && (val < g.too_low || val > g.too_high)){
      tipEl.style.transform = 'translateY(-2px)';
      setTimeout(() => { tipEl.style.transform = ''; }, 350);
    }
  }
  typeEl.addEventListener('change', render);
  amountEl.addEventListener('input', render);
  render();
})();
</script>
@endif
@endsection
