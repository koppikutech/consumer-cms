<?php

namespace App\Jobs;

use App\Models\Location;
use App\Services\ZeoniqSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class SyncMenuJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $locationCode;
    protected $resetData;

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
    public $timeout = 300; // 5 minutes

    /**
     * Create a new job instance.
     */
    public function __construct(string $locationCode, bool $resetData = false)
    {
        $this->locationCode = $locationCode;
        $this->resetData = $resetData;
    }

    /**
     * Execute the job.
     */
    public function handle(ZeoniqSyncService $syncService): void
    {
        try {
            Log::info("Starting menu sync job for location: {$this->locationCode}", [
                'location_code' => $this->locationCode,
                'reset_data' => $this->resetData
            ]);

            $stats = $syncService->syncMenu($this->locationCode, $this->resetData);

            Log::info("Menu sync job completed successfully for location: {$this->locationCode}", [
                'location_code' => $this->locationCode,
                'stats' => $stats
            ]);

        } catch (Exception $e) {
            Log::error("Menu sync job failed for location: {$this->locationCode}", [
                'location_code' => $this->locationCode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e; // Re-throw to trigger retry mechanism
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error("Menu sync job permanently failed for location: {$this->locationCode}", [
            'location_code' => $this->locationCode,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return ['menu-sync', "location:{$this->locationCode}"];
    }
}