@component('web.layouts.app', ['title' => 'Direct engagements', 'logo' => ''])
<div x-data="webEngagementsScreen" class="mx-auto max-w-3xl px-5 pb-28 pt-7 lg:pb-8">
  <div class="flex items-center justify-between gap-3">
    <div>
      <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Direct engagements</h1>
      <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Hire a provider directly, reveal contact after engaging, and follow the job.</p>
    </div>
    <a href="/app/discover" class="btn-primary text-sm">Find a provider</a>
  </div>

  <div class="card mt-5 p-4">
    <div class="flex items-center justify-between">
      <h2 class="text-sm font-bold text-slate-900 dark:text-white">Notifications</h2>
      <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-bold brand-text dark:bg-brand-950/60" x-text="unread + ' unread'"></span>
    </div>
    <div class="mt-3 space-y-2" x-show="notifications.length">
      <template x-for="notice in notifications" :key="notice.id">
        <div class="rounded-2xl border border-slate-200 p-3 dark:border-slate-700">
          <p class="text-sm font-bold" x-text="notice.title || 'Engagement update'"></p>
          <p class="mt-0.5 text-xs text-slate-500" x-text="notice.body || ''"></p>
          <p class="mt-1 text-[11px] text-slate-400" x-text="notice.created_at || ''"></p>
        </div>
      </template>
    </div>
    <p x-show="!notifications.length" class="mt-2 text-sm text-slate-500">No engagement notifications yet.</p>
  </div>

  <p x-show="error" class="mt-4 text-sm font-medium text-danger" x-text="error"></p>
  <div x-show="loading" class="mt-6 space-y-3"><template x-for="i in 3" :key="i"><div class="skeleton h-24 rounded-3xl"></div></template></div>

  <div x-show="!loading && items.length" class="mt-6 space-y-3">
    <template x-for="engagement in items" :key="engagement.id">
      <a :href="'/app/engagements/' + engagement.id" class="card block p-4 hover:shadow-lifted transition">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="truncate text-sm font-bold text-slate-900 dark:text-white" x-text="engagement.provider?.name || 'Provider'"></p>
            <p class="mt-0.5 truncate text-xs text-slate-500" x-text="engagement.service_name || engagement.description || 'Direct engagement'"></p>
            <p class="mt-2 inline-flex rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-bold brand-text dark:bg-brand-950/60" x-text="engagement.status_label"></p>
          </div>
          <div class="shrink-0 text-right">
            <p class="text-xs text-slate-400" x-text="engagement.created_at || ''"></p>
            <p class="mt-1 text-xs font-semibold" x-text="engagement.eta_minutes ? (engagement.eta_minutes + ' min ETA') : ''"></p>
          </div>
        </div>
      </a>
    </template>
  </div>

  <div x-show="!loading && !items.length && !error" class="card mt-6 p-6 text-center">
    <p class="text-base font-bold text-slate-900 dark:text-white">No direct engagements yet</p>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Choose a provider from discovery, then engage them directly.</p>
    <a href="/app/discover" class="btn-primary mt-4 inline-block text-sm">Browse providers</a>
  </div>
</div>
@endcomponent
