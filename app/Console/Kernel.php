<?php

namespace App\Console;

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
        Commands\makeModule::class,
        Commands\iSeedAll::class,
        Commands\makeTable::class,
        Commands\SyncZeoniqLocations::class,
        Commands\SyncZeoniqMenu::class,
        Commands\CleanupAbandonedCarts::class,
        \App\Console\Commands\SyncAllLocationMenus::class,
        \App\Console\Commands\SyncZeoniqDiscounts::class,
        \App\Console\Commands\SyncAdvocadoVouchers::class,
        \App\Console\Commands\VoidWelcomeVoucherTransactions::class,
        \App\Console\Commands\CheckWelcomeVoucherVoids::class,
        \App\Console\Commands\DetectDuplicateOrders::class,
        \App\Console\Commands\RetriggerPaymentFulfillment::class,
        
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')
        //          ->hourly();

        // $schedule->call(function() {
        //     info('this is a test' . date('Y-m-d H:i:s A'));
        // })->everyMinute();

        // Run syncs daily at midnight
        $schedule->command('zeoniq:sync-locations')
            ->dailyAt('00:15')
            ->timezone('Asia/Kuala_Lumpur');
            
        $schedule->command('zeoniq:sync-all-menus --queue --delay=2')
            ->dailyAt('00:30')
            ->timezone('Asia/Kuala_Lumpur');
        
        // Cleanup abandoned carts daily at midnight
        $schedule->command('carts:cleanup-abandoned')
            ->dailyAt('00:45')
            ->timezone('Asia/Kuala_Lumpur');
    }

    /**
     * Register the Closure based commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        require base_path('routes/console.php');
    }
}
