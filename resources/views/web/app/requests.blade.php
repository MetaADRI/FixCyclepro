@component('web.layouts.app', ['title' => 'Service requests', 'logo' => ''])
<div x-data="webRequestsScreen" class="mx-auto max-w-2xl px-5 pb-28 pt-7 lg:pb-8">
  <div class="flex items-center justify-between gap-3">
    <div>
      <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Service requests</h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Create requests and compare provider bids.</p>
    </div>
    <a href="/app/requests/new" class="btn-primary text-sm">New request</a>
  </div>
  <p x-show="error" class="mt-4 text-sm font-medium text-danger" x-text="error"></p>
  <div x-show="loading" class="mt-6 space-y-3"><template x-for="i in 3" :key="i"><div class="skeleton h-24 rounded-3xl"></div></template></div>
  <div x-show="!loading && items.length" class="mt-6 space-y-3">
    <template x-for="r in items" :key="r.id">
      <a :href="'/app/requests/' + r.id" class="card block p-4 hover:shadow-lifted transition">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="truncate text-sm font-bold text-slate-900 dark:text-white" x-text="r.pickup_location || 'Service request'"></p>
            <p class="mt-0.5 truncate text-xs text-slate-500" x-text="r.description || r.drop_location || 'Waiting for bids'"></p>
            <p class="mt-2 inline-flex rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-bold brand-text dark:bg-brand-950/60" x-text="r.status_label"></p>
          </div>
          <div class="text-right shrink-0">
            <p class="text-sm font-extrabold" x-text="r.budget ? ('ZMW ' + Number(r.budget).toFixed(2)) : ''"></p>
            <p class="text-xs text-slate-400" x-text="r.created_at || ''"></p>
          </div>
        </div>
      </a>
    </template>
  </div>
  <div x-show="!loading && !items.length && !error" class="card mt-6 p-6 text-center">
    <p class="text-base font-bold text-slate-900 dark:text-white">No requests yet</p>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Create a web request to receive provider bids.</p>
    <a href="/app/requests/new" class="btn-primary mt-4 inline-block text-sm">Create request</a>
  </div>
</div>
@endcomponent