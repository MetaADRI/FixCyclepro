@component('web.layouts.app', ['title' => 'Engage provider', 'logo' => ''])
<script>
  window.engagementProvider = @json($engagementProvider);
  window.engagementContext = @json($engagementContext);
</script>
<div x-data="webEngagementForm" class="mx-auto max-w-2xl px-5 pb-28 pt-6 lg:pb-8">
  <a href="/app/discover" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500"><svg class="h-4 w-4" aria-hidden="true"><use href="#i-back"/></svg>Discover</a>
  <div class="card p-5">
    <div class="flex items-center gap-3">
      <template x-if="window.engagementProvider?.photo">
        <img :src="window.engagementProvider.photo" :alt="window.engagementProvider.name" class="h-14 w-14 rounded-2xl object-cover">
      </template>
      <div>
        <h1 class="text-xl font-extrabold text-slate-900 dark:text-white" x-text="window.engagementProvider?.name || 'Provider'"></h1>
        <p class="mt-0.5 text-xs text-slate-500" x-text="window.engagementProvider?.headline || 'Direct engagement'"></p>
      </div>
    </div>
  </div>

  <p x-show="error" class="mt-4 rounded-2xl border border-danger/30 bg-danger/10 px-4 py-3 text-sm font-medium text-danger" x-text="error"></p>

  <form class="mt-5 space-y-4" @submit.prevent="submit()">
    <div class="card space-y-4 p-5">
      <div>
        <label class="input-label">Service</label>
        <select class="input" x-model="form.service_offering_id" @change="form.service_type_id = $event.target.selectedOptions[0]?.dataset.type || form.service_type_id">
          <option value="">Choose a service</option>
          @foreach (($engagementProvider['services'] ?? []) as $service)
            <option value="{{ $service['id'] }}" data-type="{{ $service['service_type_id'] }}">
              {{ $service['name'] }}@if ($service['price_from'] !== null) · ZMW {{ number_format((float) $service['price_from'], 2) }}@endif
            </option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="input-label">Job description</label>
        <textarea class="input min-h-[110px]" x-model="form.description" placeholder="Describe the work and what the provider should bring" required></textarea>
      </div>
      <div>
        <label class="input-label">Photos (optional)</label>
        <input type="file" class="input" multiple accept="image/*" @change="setPhotos($event)">
      </div>
    </div>

    <div class="card space-y-4 p-5">
      <div>
        <label class="input-label">Exact job location</label>
        <div x-ref="map" class="h-64 w-full overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700"></div>
        <p class="mt-1 text-xs text-slate-400">Tap the map to set the job pin. The provider receives these exact coordinates after engaging.</p>
      </div>
      <div>
        <label class="input-label">Address or landmark</label>
        <input class="input" x-model="form.job_location" placeholder="Area, street, or landmark">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="input-label">Latitude</label><input class="input" x-model="form.job_latitude" placeholder="Latitude"></div>
        <div><label class="input-label">Longitude</label><input class="input" x-model="form.job_longitude" placeholder="Longitude"></div>
      </div>
      <button type="button" class="btn-ghost text-sm" @click="locate()">Use my current location</button>
    </div>

    <div class="card space-y-4 p-5">
      <p class="text-sm font-bold text-slate-900 dark:text-white">Preferred time</p>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="input-label">Date (optional)</label><input type="date" class="input" x-model="form.later_booking_date"></div>
        <div><label class="input-label">Time (optional)</label><input type="time" class="input" x-model="form.later_booking_time"></div>
      </div>
      <p class="text-xs text-slate-400">Leave both blank for immediate service.</p>
    </div>

    <button type="submit" class="btn-primary w-full" :disabled="saving">
      <span x-show="!saving">Send direct engagement</span>
      <span x-show="saving">Sending…</span>
    </button>
  </form>
</div>
@endcomponent
