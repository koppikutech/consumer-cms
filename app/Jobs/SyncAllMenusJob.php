<?php

namespace App\Jobs;

use App\Models\Location;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class SyncAllMenusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $batchSize;
    protected $delayBetweenJobs;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The maximum number of seconds the job can run.
     *
     * @var int
     */
    public $timeout = 600; // 10 minutes

    /**
     * Create a new job instance.
     */
    public function __construct(int $batchSize = 20, int $delayBetweenJobs = 2)
    {
        $this->batchSize = $batchSize;
        $this->delayBetweenJobs = $delayBetweenJobs;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info("Starting bulk menu sync job", [
                'batch_size' => $this->batchSize,
                'delay_between_jobs' => $this->delayBetweenJobs
            ]);

            $totalLocations = Location::whereNull('deleted_at')->count();
            
            if ($totalLocations === 0) {
                Log::info("No active locations found for menu sync");
                return;
            }

            Log::info("Found {$totalLocations} locations to sync");

            $processedCount = 0;
            $delay = 0;

            Location::whereNull('deleted_at')
                ->chunk($this->batchSize, function ($locations) use (&$processedCount, &$delay) {
                    foreach ($locations as $location) {
                        // Dispatch individual sync jobs with increasing delay
                        SyncMenuJob::dispatch($location->loc_code)
                            ->delay(now()->addSeconds($delay))
                            ->onQueue('menu-sync');

                        $delay += $this->delayBetweenJobs;
                        $processedCount++;

                        Log::info("Queued menu sync job for location: {$location->loc_code}", [
                            'location_code' => $location->loc_code,
                            'delay_seconds' => $delay - $this->delayBetweenJobs,
                            'processed_count' => $processedCount
                        ]);
                    }
                });

            Log::info("Bulk menu sync job completed - queued {$processedCount} individual sync jobs");

        } catch (Exception $e) {
            Log::error("Bulk menu sync job failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error("Bulk menu sync job permanently failed", [
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return ['menu-sync', 'bulk-sync'];
    }
}