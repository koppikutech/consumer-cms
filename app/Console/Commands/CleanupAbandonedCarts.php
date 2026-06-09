<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Models\ZQVoucherRedemption;
use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class CleanupAbandonedCarts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'carts:cleanup-abandoned'; 

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete cart items older than 15 minutes and clean up pending redemptions';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Log::info('Starting abandoned cart cleanup...');

        // Get all unique user IDs with abandoned carts
        $userIds = Cart::whereNull('deleted_at')
            ->distinct()
            ->pluck('user_id');

        // $this->info("Found {$userIds->count()} users with abandoned carts to clean up.");
        Log::info("Found {$userIds->count()} users with abandoned carts to clean up.");
        // Initialize CartController
        $cartController = new \App\Http\Controllers\CartController();

        // Clear carts for each user
        foreach ($userIds as $userId) {
            try {
                $request = new \Illuminate\Http\Request();
                $request->merge(['user_id' => $userId]);
                
                $cartController->clearCartAll($request);
                // $this->info("Cleared abandoned carts for user ID: {$userId}");
                Log::info("Cleared abandoned carts for user ID: {$userId}");
                
            } catch (\Exception $e) {
                // $this->error("Failed to clear carts for user ID {$userId}: " . $e->getMessage());
                Log::error("Failed to clear carts for user ID {$userId}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        // $this->info("Cleanup complete!");
        Log::info("Cleanup complete!");
    }
}