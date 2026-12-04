<?php

namespace App\Console\Commands;

use App\Services\Provider\ProviderJobLifecycleService;
use Illuminate\Console\Command;

class AutoConfirmProviderJobs extends Command
{
    protected $signature = 'provider:auto-confirm {--limit=200 : Maximum jobs to confirm in one run}';

    protected $description = 'Confirm provider jobs whose customer confirmation window has elapsed';

    public function handle(ProviderJobLifecycleService $jobs): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $confirmed = $jobs->autoConfirmDue($limit);
        $this->info("Auto-confirmed {$confirmed} provider job(s).");

        return self::SUCCESS;
    }
}
