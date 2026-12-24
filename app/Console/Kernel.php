<?php

namespace App\Console;

use App\Http\Controllers\PaymentSplit\StripeConnect;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // permanently remove user accounts past their 30 day self-deletion grace period
        $schedule->command('accounts:purge-deleted')->dailyAt('03:00');
        $schedule->command('provider:auto-confirm')->everyTenMinutes()->withoutOverlapping();
        $schedule->command('provider:expire-presence')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('provider:apply-no-show-penalties')->everyTenMinutes()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
