@component('web.layouts.app', ['title' => 'Edit request', 'logo' => ''])
<script>window.requestId = @json($requestId ?? null);</script>
<div x-data="webRequestForm" data-mode="edit" class="mx-auto max-w-2xl px-5 pb-28 pt-6 lg:pb-8">
  <a :href="'/app/requests/' + (window.requestId || '')" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500"><svg class="h-4 w-4" aria-hidden="true"><use href="#i-back"/></svg>Back</a>
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Edit request</h1>
  <p class="mt-1 text-sm text-slate-500">You can edit until a provider is accepted.</p>
  <p x-show="error" class="mt-4 rounded-2xl border border-danger/30 bg-danger/10 px-4 py-3 text-sm font-medium text-danger" x-text="error"></p>
  <form class="mt-6 space-y-4" @submit.prevent="submit()">
    <div class="card space-y-4">
      <div><label class="input-label">Category / service</label><input class="input" x-model="form.category"></div>
      <div><label class="input-label">Description</label><textarea class="input min-h-[110px]" x-model="form.description"></textarea></div>
      <div><label class="input-label">Add photos</label><input type="file" class="input" multiple accept="image/*" @change="setPhotos($event)"></div>
    </div>
    <div class="card space-y-4">
      <div><label class="input-label">Pickup / service location</label><input class="input" x-model="form.pickup_location"><div class="mt-2 grid grid-cols-2 gap-2"><input class="input" x-model="form.pickup_latitude"><input class="input" x-model="form.pickup_longitude"></div></div>
      <div><label class="input-label">Drop-off (optional)</label><input class="input" x-model="form.drop_location"></div>
    </div>
    <div class="card space-y-4">
      <div class="grid grid-cols-2 gap-3"><div><label class="input-label">Preferred date</label><input type="date" class="input" x-model="form.later_booking_date"></div><div><label class="input-label">Preferred time</label><input type="time" class="input" x-model="form.later_booking_time"></div></div>
      <div class="grid grid-cols-2 gap-3"><div><label class="input-label">Budget (ZMW)</label><input type="number" min="0" step="0.01" class="input" x-model="form.budget"></div><div><label class="input-label">Urgency</label><select class="input" x-model="form.urgency"><option value="">Normal</option><option value="urgent">Urgent</option><option value="same_day">Same day</option><option value="scheduled">Scheduled</option></select></div></div>
    </div>
    <button type="submit" class="btn-primary w-full" :disabled="saving"><span x-show="!saving">Save changes</span><span x-show="saving">Saving…</span></button>
  </form>
</div>
@endcomponent