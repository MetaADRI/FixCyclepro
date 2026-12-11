                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Tap a card to set up your booking.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="/app/discover" class="btn-ghost !min-h-0 px-3 py-2 text-xs">Find providers</a>
                    <span x-show="!loading && segments.length" class="chip !min-h-0 shrink-0 px-3 py-1 text-xs" x-text="segments.length + (segments.length === 1 ? ' service' : ' services')"></span>
                </div>
            </div>