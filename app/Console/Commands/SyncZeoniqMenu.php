<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\SyncMenuJob;
use App\Services\ZeoniqSyncService;
use Illuminate\Support\Facades\Log;

class SyncZeoniqMenu extends Command
{
    protected $signature = 'zeoniq:sync-menu {location_code?} {--reset : Truncate all menu data before syncing} {--queue : Run as background job}';
    protected $description = 'Sync menu data from Zeoniq API';

    protected $syncService;

    public function __construct(ZeoniqSyncService $syncService)
    {
        parent::__construct();
        $this->syncService = $syncService;
    }

    public function handle()
    {
        $locCode = $this->argument('location_code') ?? 'HQ';
        $reset = $this->option('reset');
        $useQueue = $this->option('queue');

        if ($useQueue) {
            // Dispatch to queue
            $this->info("Dispatching menu sync job for location: {$locCode}");
            
            SyncMenuJob::dispatch($locCode, $reset)
                ->onQueue('menu-sync');
                
            $this->info("Job has been queued successfully! Check logs for progress.");
            return 0;
        }

        // Run synchronously (original behavior)
        $this->info("Starting menu sync for location: {$locCode}");
        
        try {
            if ($reset) {
                $this->info('Resetting menu data...');
                $this->syncService->resetMenuData();
                $this->info('All menu data has been reset.');
            }
            
            $this->info("Fetching and processing menu data...");
            $stats = $this->syncService->syncMenu($locCode, false);
            
            $this->info("Menu sync completed successfully!");
            $this->info(sprintf(
                "Processed: %d menu sets, %d categories, %d menu items",
                $stats['menu_sets'],
                $stats['categories'],
                $stats['menu_items']
            ));
            
            // Display product statistics
            $this->info("");
            $this->info("=== Product Statistics ===");
            $this->info(sprintf("Products detected: %d", $stats['products_detected'] ?? 0));
            $this->info(sprintf("Products saved (Active): %d", $stats['products_saved'] ?? 0));
            $this->info(sprintf("Products not accepted: %d", $stats['products_not_accepted'] ?? 0));
            $this->info("");
            $this->info("Check logs for detailed product information:");
            $this->info("- Products detected: Look for 'Product detected' log entries");
            $this->info("- Products saved: Look for 'Product saved (Active)' log entries");
            $this->info("- Products not accepted: Look for 'Product saved but not accepted' or 'Product not accepted' log entries");
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error("Sync failed: " . $e->getMessage());
            Log::error("Menu sync failed", [
                'location_code' => $locCode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }
}