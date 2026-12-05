<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Scheduled automated credit notes processor
        $schedule->command('credit:process-notes')->dailyAt('01:00');
        
        // Auto-expire and cancel pending orders where seller has not responded within 72 hours (3 days)
        $schedule->command('orders:auto-expire-pending')->hourly();

        // Process scheduled dynamic price revisions every minute
        $schedule->command('price-revisions:process')->everyMinute();

        // Process scheduled commission rules every minute
        $schedule->command('commissions:process-scheduled')->everyMinute();

        // Sync 21-day post-dispatch seller payout windows & return holds hourly
        $schedule->command('payouts:sync-eligibility')->hourly();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        // This auto-registers your manually created ProcessSellerCreditNote.php file
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
