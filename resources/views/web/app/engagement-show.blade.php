@component('web.layouts.app', ['title' => 'Engagement details', 'logo' => ''])
<script>window.engagementId = @json($engagementId);</script>
<div x-data="webEngagementDetail" class="mx-auto max-w-3xl px-5 pb-28 pt-6 lg:pb-8">
  <a href="/app/engagements" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500"><svg class="h-4 w-4" aria-hidden="true"><use href="#i-back"/></svg>Engagements</a>
  <p x-show="error" class="mb-4 rounded-2xl border border-danger/30 bg-danger/10 px-4 py-3 text-sm font-medium text-danger" x-text="error"></p>
  <div x-show="loading" class="space-y-4"><div class="skeleton h-40 rounded-3xl"></div><div class="skeleton h-24 rounded-3xl"></div></div>

  <template x-if="engagement">
    <div class="space-y-5">
      <div class="card space-y-4 p-5">
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="text-xs uppercase tracking-wide text-slate-400">Direct engagement</p>
            <h1 class="text-xl font-extrabold text-slate-900 dark:text-white" x-text="engagement.provider?.name || 'Provider'"></h1>
          </div>
          <span class="chip chip-active" x-text="engagement.status_label"></span>
        </div>
        <p class="text-sm text-slate-600 dark:text-slate-300" x-text="engagement.description || 'No description provided.'"></p>
        <div class="grid gap-3 text-sm sm:grid-cols-2">
          <div><p class="text-slate-400">Service</p><p class="font-semibold" x-text="engagement.service_name || 'N/A'"></p></div>
          <div><p class="text-slate-400">Preferred time</p><p class="font-semibold" x-text="engagement.preferred_time || 'Now'"></p></div>
          <div><p class="text-slate-400">Job location</p><p class="font-semibold" x-text="engagement.job_location || 'Not set'"></p></div>
          <div><p class="text-slate-400">ETA</p><p class="font-semibold" x-text="engagement.eta_minutes ? (engagement.eta_minutes + ' min') : 'Waiting'"></p></div>
        </div>
        <div class="flex flex-wrap gap-2">
          <button type="button" class="btn-primary text-sm" x-show="engagement.can_contact && !contact" @click="revealContact()" :disabled="acting">Reveal contact</button>
          <button type="button" class="btn-ghost text-sm text-danger" x-show="engagement.can_cancel" @click="cancelEngagement()" :disabled="acting">Cancel engagement</button>
          <button type="button" class="btn-primary text-sm" x-show="engagement.can_confirm" @click="confirmJob()" :disabled="acting">Confirm job completed</button>
        </div>
      </div>

      <template x-if="contact">
        <div class="card border-green-200 p-5">
          <p class="text-xs uppercase tracking-wide text-slate-400">Provider contact</p>
          <p class="mt-1 text-lg font-extrabold text-slate-900 dark:text-white" x-text="contact.name"></p>
          <p class="mt-1 text-sm font-semibold text-slate-600 dark:text-slate-300" x-text="contact.phone"></p>
          <div class="mt-3 flex flex-wrap gap-2">
            <a :href="contact.tel" class="btn-primary text-sm">Call</a>
            <a :href="contact.whatsapp" class="btn-ghost text-sm" x-show="contact.whatsapp">WhatsApp</a>
          </div>
        </div>
      </template>

      <template x-if="engagement.arrival">
        <div class="card p-5">
          <p class="text-xs uppercase tracking-wide text-slate-400">Arrival check-in</p>
          <p class="mt-1 text-sm font-semibold" x-text="engagement.arrival.verified ? 'Verified arrival near the job location' : 'Provider arrived with unverified GPS'"></p>
          <p class="mt-1 text-xs text-slate-500" x-show="engagement.arrival.distance_meters !== null" x-text="'Distance from job pin: ' + Math.round(engagement.arrival.distance_meters) + ' m'"></p>
          <p class="mt-1 text-xs text-slate-400" x-text="engagement.arrival.at || ''"></p>
        </div>
      </template>

      <template x-if="engagement.is_awaiting_confirmation">
        <div class="card border-amber-200 p-5">
          <p class="font-semibold text-amber-700">Waiting for your confirmation</p>
          <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">The provider marked this job complete.</p>
          <p class="mt-1 text-xs text-slate-500" x-show="engagement.auto_confirm_at" x-text="'Auto-confirms after ' + engagement.auto_confirm_at"></p>
        </div>
      </template>

      <div class="card p-5" x-show="engagement.suggestions?.length">
        <h2 class="text-base font-bold text-slate-900 dark:text-white">Other shortlisted providers</h2>
        <p class="mt-1 text-xs text-slate-500">The provider declined. You can engage another provider from your shortlist.</p>
        <div class="mt-3 grid gap-2 sm:grid-cols-2">
          <template x-for="provider in engagement.suggestions" :key="provider.id">
            <a :href="'/app/engagements/new?provider_id=' + provider.id" class="rounded-2xl border border-slate-200 p-3 hover:border-brand-400 dark:border-slate-700">
              <p class="text-sm font-bold text-slate-900 dark:text-white" x-text="provider.name || 'Provider'"></p>
              <p class="mt-0.5 text-xs text-slate-500" x-text="provider.headline || 'Service provider'"></p>
            </a>
          </template>
        </div>
      </div>

      <div class="card p-5">
        <div class="flex items-center justify-between">
          <h2 class="text-base font-bold text-slate-900 dark:text-white">Updates</h2>
          <button type="button" class="btn-ghost text-xs" @click="load()">Refresh</button>
        </div>
        <p class="mt-1 text-xs text-slate-400">Refreshes every 12 seconds.</p>
        <div class="mt-4 space-y-2" x-show="notifications.length">
          <template x-for="notice in notifications" :key="notice.id">
            <div class="rounded-2xl border border-slate-200 p-3 dark:border-slate-700">
              <p class="text-sm font-bold" x-text="notice.title || 'Engagement update'"></p>
              <p class="mt-0.5 text-xs text-slate-500" x-text="notice.body || ''"></p>
            </div>
          </template>
        </div>
        <p x-show="!notifications.length" class="mt-3 text-sm text-slate-500">No updates yet.</p>
      </div>

      <div class="card p-5" x-show="engagement.photos?.length">
        <h2 class="text-base font-bold text-slate-900 dark:text-white">Photos</h2>
        <div class="mt-3 grid grid-cols-3 gap-2">
          <template x-for="(photo, index) in engagement.photos" :key="index">
            <img :src="photo" alt="Job photo" class="h-24 w-full rounded-xl object-cover">
          </template>
        </div>
      </div>
    </div>
  </template>
</div>
@endcomponent
