<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->job(new \App\Jobs\SendLiveClassTodayRemindersJob)->hourly();
        $schedule->job(new \App\Jobs\SendLiveClassTMinus10RemindersJob)->everyMinute();
        $schedule->job(new \App\Jobs\SendLiveClassUpcomingRemindersJob)->everyFiveMinutes();
        $schedule->job(new \App\Jobs\SendInactiveCourseNudgesJob)->daily();
        $schedule->command('sitemap:generate')->daily();
        // Coupons whose start date has arrived get their App Store offer code.
        $schedule->command('app-store:sync-offer-codes')->dailyAt('00:30');
        $schedule->command('blogs:publish-scheduled')->everyMinute();
        $schedule->command('courses:end-expired-discounts')->everyMinute();
        $schedule->command('orders:expire-pending')->everyFiveMinutes();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
