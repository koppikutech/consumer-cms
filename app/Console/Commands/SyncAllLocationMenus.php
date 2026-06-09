<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\{SyncAllMenusJob, SyncMenuJob};
use App\Models\Location;
use Illuminate\Support\Facades\Log;

class SyncAllLocationMenus extends Command
{
    protected $signature = 'zeoniq:sync-all-menus {--queue : Run as background jobs} {--batch-size=20 : Number of locations per batch} {--delay=2 : Delay between jobs in seconds}';
    protected $description = 'Sync menus for all active locations';

    public function handle()
    {
        $useQueue = $this->option('queue');
        $batchSize = (int) $this->option('batch-size');
        $delay = (int) $this->option('delay');

        if ($useQueue) {
            // Dispatch bulk job to queue
            $this->info("Dispatching bulk menu sync job...");
            
            SyncAllMenusJob::dispatch($batchSize, $delay)
                ->onQueue('menu-sync');
                
            $this->info("Bulk sync job has been queued! Individual jobs will be dispatched with {$delay}s delays.");
            $this->info("Monitor queue with: php artisan queue:work --queue=menu-sync");
            return 0;
        }

        // Run synchronously (original behavior but improved)
        try {
            $locations = Location::whereNull('deleted_at')->get();

            if ($locations->isEmpty()) {
                $this->error('No active locations found!');
                return 1;
            }
    
            $this->info('Found ' . $locations->count() . ' locations to process');
            $bar = $this->output->createProgressBar($locations->count());
            $bar->start();

            $successCount = 0;
            $failCount = 0;

            foreach ($locations as $location) {
                try {
                    SyncMenuJob::dispatchSync($location->loc_code);
                    $successCount++;
                    $this->line("\n✅ Successfully synced: " . $location->loc_code);
                } catch (\Exception $e) {
                    $failCount++;
                    $this->line("\n❌ Failed to sync {$location->loc_code}: " . $e->getMessage());
                    Log::error("Location sync failed", [
                        'location_id' => $location->id,
                        'loc_code' => $location->loc_code,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                }
                
                $bar->advance();
                gc_collect_cycles(); // Free memory
            }
            
            $bar->finish();
            $this->info("\n\nSync completed! Success: {$successCount}, Failed: {$failCount}");
            return $failCount > 0 ? 1 : 0;

        } catch (\Exception $e) {
            $this->error("Global error: " . $e->getMessage());
            return 1;
        }
    }
}