<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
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
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->call(fn () => \Illuminate\Support\Facades\Cache::put('marketing.scheduler',time(),300))
            ->name('Scheduler heartbeat')->everyMinute();
        $schedule->command('marketing:reports')->dailyAt('00:15')->timezone('UTC')->withoutOverlapping(60);
        $schedule->command('mailboxes:check-credentials')->hourly()->withoutOverlapping();
        $schedule->call(fn () => \App\Automation\Engagement::refresh())
            ->name('Refresh automatic lead scores')->everyFifteenMinutes()->withoutOverlapping(15);
        $schedule->call(fn () => app(\App\Mail\DeliverabilityMonitor::class)->inspectAll(\Carbon\CarbonImmutable::now('UTC')))
            ->name('Review mailbox feedback')->hourly()->withoutOverlapping(30);
        $schedule->command('automations:process')->everyMinute()->withoutOverlapping(10);
        $schedule->command('outreach:dispatch-followups')->everyMinute()->withoutOverlapping(10);
        $schedule->command('conversations:remind')->everyMinute()->withoutOverlapping(10);

        // DatabaseStore drops expired keys on read. One-off keys may never be read again.
        if (config('cache.default') === 'database') {
            $schedule->call(static function () {
                DB::connection(config('cache.stores.database.connection'))
                    ->table(config('cache.stores.database.table'))
                    ->where('expiration', '<=', time())->delete();
            })->name('Prune expired cache keys')->hourly();
        }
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
