@component('web.layouts.app', ['title' => 'Request details', 'logo' => ''])
<script>window.requestId = @json($requestId ?? null);</script>
<div x-data="webRequestDetail" class="mx-auto max-w-3xl px-5 pb-28 pt-6 lg:pb-8">
  <a href="/app/requests" class="mb-4 inline-flex items-center gap-1.5 text-sm font-semibold text-slate-500"><svg class="h-4 w-4" aria-hidden="true"><use href="#i-back"/></svg>Requests</a>
  <p x-show="error" class="mb-4 rounded-2xl border border-danger/30 bg-danger/10 px-4 py-3 text-sm font-medium text-danger" x-text="error"></p>
  <div x-show="loading" class="space-y-4"><div class="skeleton h-40 rounded-3xl"></div><div class="skeleton h-24 rounded-3xl"></div></div>
  <template x-if="request">
    <div class="space-y-5">
      <div class="card space-y-3">
        <div class="flex items-start justify-between gap-3"><div><p class="text-xs uppercase tracking-wide text-slate-400">Request</p><h1 class="text-xl font-extrabold text-slate-900 dark:text-white" x-text="request.pickup_location || 'Service request'"></h1></div><span class="chip chip-active" x-text="request.status_label"></span></div>
        <p class="text-sm text-slate-600 dark:text-slate-300" x-text="request.description || 'No description provided.'"></p>
        <div class="grid gap-3 sm:grid-cols-2 text-sm">
          <div><p class="text-slate-400">Budget</p><p class="font-semibold" x-text="request.budget ? ('ZMW ' + Number(request.budget).toFixed(2)) : 'Not set'"></p></div>
          <div><p class="text-slate-400">Preferred time</p><p class="font-semibold" x-text="(request.later_booking_date || '') + ' ' + (request.later_booking_time || '')"></p></div>
          <div><p class="text-slate-400">Drop-off</p><p class="font-semibold" x-text="request.drop_location || 'N/A'"></p></div>
          <div><p class="text-slate-400">Urgency</p><p class="font-semibold" x-text="request.meta?.urgency || 'Normal'"></p></div>
        </div>
        <div class="flex flex-wrap gap-2" x-show="canEdit()">
          <a :href="'/app/requests/' + request.id + '/edit'" class="btn-ghost text-sm">Edit</a>
          <button type="button" class="btn-ghost text-sm text-danger" @click="cancelRequest()" :disabled="acting">Cancel</button>
        </div>
      </div>
      <div class="card space-y-3" x-show="Number(request.status) >= 1002">
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="text-xs uppercase tracking-wide text-slate-400">Job status</p>
            <h2 class="text-base font-bold" x-text="request.status_label"></h2>
          </div>
        </div>
        <p class="text-sm text-slate-600 dark:text-slate-300" x-show="request.is_awaiting_confirmation">Your provider marked this job complete. Confirm below if the work is finished.</p>
        <p class="text-xs text-slate-500" x-show="request.is_awaiting_confirmation && request.auto_confirm_at" x-text="'Auto-confirms after ' + request.auto_confirm_at"></p>
        <p class="text-xs text-slate-500" x-show="request.customer_confirmed_at" x-text="'Confirmed ' + request.customer_confirmed_at"></p>
        <button type="button" class="btn-primary text-sm" x-show="canConfirm()" @click="confirmJob()" :disabled="acting">Confirm job completed</button>
      </div>
      <div class="card">
        <div class="flex items-center justify-between"><h2 class="text-base font-bold">Incoming bids</h2><button type="button" class="btn-ghost text-xs" @click="load()">Refresh</button></div>
        <p class="mt-1 text-xs text-slate-400">Updates every 12 seconds.</p>
        <div class="mt-4 space-y-3" x-show="bids.length">
          <template x-for="bid in bids" :key="bid.id">
            <div class="rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
              <div class="flex items-start justify-between gap-3">
                <div>
                  <p class="font-bold text-slate-900 dark:text-white" x-text="bid.driver?.name || 'Provider'"></p>
                  <p class="text-xs text-slate-500"><span x-text="bid.driver?.verified ? 'Verified' : 'Provider'"></span> · Rating <span x-text="bid.driver?.rating || 'N/A'"></span><span x-show="bid.driver?.badge"> · <span x-text="bid.driver.badge"></span></span></p>
                  <p class="mt-2 text-sm text-slate-600 dark:text-slate-300" x-text="bid.note || 'No note'"></p>
                  <p class="mt-2 text-xs font-semibold text-green-600" x-show="Number(bid.status) === 2">Selected provider</p>
                  <p class="mt-2 text-xs font-semibold text-slate-400" x-show="Number(bid.status) === 3">Not selected</p>
                </div>
                <div class="text-right">
                  <p class="text-lg font-extrabold brand-text" x-text="(bid.currency || 'ZMW') + ' ' + Number(bid.amount || 0).toFixed(2)"></p>
                  <p class="text-xs text-slate-400" x-text="bid.sent_at || ''"></p>
                </div>
              </div>
              <button x-show="canChoose() && Number(bid.status || 1) === 1" type="button" class="btn-primary mt-3 text-sm" @click="chooseBid(bid.id)" :disabled="acting">Choose this provider</button>
            </div>
          </template>
        </div>
        <p x-show="!bids.length" class="mt-4 text-sm text-slate-500">No bids yet. Providers will appear here when they respond.</p>
      </div>
    </div>
  </template>
</div>
@endcomponent