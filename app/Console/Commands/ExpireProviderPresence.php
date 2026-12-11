<?php

namespace App\Console\Commands;

use App\Services\Provider\ProviderPresenceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExpireProviderPresence extends Command
{
    protected $signature = 'provider:expire-presence';
    protected $description = 'Mark stale active providers as offline based on heartbeat/auto-off config';

    public function handle(ProviderPresenceService $presence): int
    {
        if (!Schema::hasTable('drivers') || !Schema::hasColumn('drivers', 'is_active_now')) {
            $this->info('Provider presence columns not present.');
            return self::SUCCESS;
        }
        $timeout = max(1, (int) config('web.provider_heartbeat_timeout_minutes', 10));
        $autoOff = max(1, (int) config('web.provider_auto_off_hours', 8));
        $now = now();
        $heartbeatCutoff = $now->copy()->subMinutes($timeout);
        $autoOffCutoff = $now->copy()->subHours($autoOff);
        $ids = DB::table('drivers')
            ->where('is_active_now', true)
            ->where(function ($q) use ($heartbeatCutoff) {
                $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', $heartbeatCutoff);
            })
            ->orWhere(function ($q) use ($autoOffCutoff) {
                $q->where('is_active_now', true)->whereNotNull('active_since_at')->where('active_since_at', '<', $autoOffCutoff);
            })
            ->pluck('id');
        $count = 0;
        foreach ($ids as $id) {
            $driver = \App\Models\Driver::find($id);
            if ($driver && $presence->expireIfStale($driver)) $count++;
        }
        $this->info("Expired {$count} stale provider(s).");
        return self::SUCCESS;
    }
}
