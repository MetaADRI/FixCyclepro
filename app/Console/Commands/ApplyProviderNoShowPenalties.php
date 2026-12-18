<?php

namespace App\Console\Commands;

use App\Services\Provider\ProviderReliabilityService;
use Illuminate\Console\Command;

class ApplyProviderNoShowPenalties extends Command
{
    protected $signature = 'provider:apply-no-show-penalties {--limit=100 : Maximum reports to apply in one run}';

    protected $description = 'Apply penalties for no-show reports that passed the provider response window';

    public function handle(ProviderReliabilityService $reliability): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $applied = $reliability->applyDueReports($limit);
        $this->info("Applied {$applied} no-show penalty report(s).");

        return self::SUCCESS;
    }
}
