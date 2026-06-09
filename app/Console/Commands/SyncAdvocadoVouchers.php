<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Services\AdvocadoService;
use App\Models\AdvocadoVouchers;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SyncAdvocadoVouchers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'advocado:sync-vouchers 
                            {--debug : Show detailed debug information}
                            {--show-response : Display full API response}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync vouchers from Advocado API to local database';

    /**
     * The Advocado service.
     */
    protected $advocadoService;

    /**
     * Create a new command instance.
     *
     * @param AdvocadoService $advocadoService
     * @return void
     */
    public function __construct(AdvocadoService $advocadoService)
    {
        parent::__construct();
        $this->advocadoService = $advocadoService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting Advocado vouchers sync...');
        
        try {
            $debug = $this->option('debug');
            $showResponse = $this->option('show-response');
            
            // Get token first
            $advocadoResponse = $this->advocadoService->getToken();
            $token = $advocadoResponse['access_token']['value'];
            
            // Get voucher list
            $response = $this->advocadoService->merchantCampaignList(['token' => $token]);
            
            if ($debug || $showResponse) {
                $this->info('API Response structure:');
                if ($showResponse) {
                    $this->line(json_encode($response, JSON_PRETTY_PRINT));
                }
            }
            
            // Filter for voucher type items
            $vouchers = array_filter($response['data'] ?? [], function($voucher) {
                return ($voucher['type'] ?? '') === 'voucher';
            });
            
            if (empty($vouchers)) {
                $this->warn("No vouchers found in the API response");
                return 1;
            }
            
            $count = count($vouchers);
            $this->info("Found {$count} vouchers to process");
            
            $processed = 0;
            $created = 0;
            $updated = 0;
            $errors = 0;
            
            $bar = $this->output->createProgressBar($count);
            $bar->start();
            
            foreach ($vouchers as $voucherData) {
                try {
                    if (!isset($voucherData['id'])) {
                        $this->newLine();
                        $this->warn("Voucher missing ID");
                        $errors++;
                        continue;
                    }
                    
                    $existingVoucher = AdvocadoVouchers::where('campaign_id', $voucherData['id'])->first();
                    
                    // Transform dates
                    $startDate = !empty($voucherData['startDate']) ? Carbon::parse($voucherData['startDate']) : null;
                    $endDate = !empty($voucherData['endDate']) ? Carbon::parse($voucherData['endDate']) : null;
                    $expiryDate = !empty($voucherData['expiryDate']) ? Carbon::parse($voucherData['expiryDate']) : null;
                    
                    $voucher = AdvocadoVouchers::updateOrCreate(
                        ['campaign_id' => $voucherData['id']],
                        [
                            'item_name' => $voucherData['itemName'] ?? null,
                            'item_price' => $voucherData['itemPrice'] ?? null,
                            'voucher_type' => $voucherData['voucherType'] ?? null,
                            'voucher_value' => $voucherData['voucherValue'] ?? null,
                            'type' => $voucherData['type'],
                            'name' => $voucherData['name'],
                            'description' => $voucherData['description'] ?? null,
                            'start_date' => $startDate,
                            'end_date' => $endDate,
                            'days_to_expire' => $voucherData['daysToExpire'] ?? null,
                            'expiry_date' => $expiryDate,
                            'currency' => $voucherData['currency'] ?? null,
                            'authentication' => $voucherData['authentication'] ?? null,
                            'user_claim_limit' => $voucherData['userClaimLimit'] ?? null,
                            'enabled_outlets' => $voucherData['enabledOutlets'] ?? null,
                            'category' => $voucherData['category'] ?? null,
                            'top_up' => $voucherData['topUp'] ?? null,
                            'ext_sku_mapping' => $voucherData['extSkuMapping'] ?? null,
                            'ext_product_category' => $voucherData['extProductCategory'] ?? null,
                        ]
                    );
                    
                    if (!$existingVoucher) {
                        $created++;
                    } else {
                        $updated++;
                    }
                    
                    $processed++;
                    
                } catch (\Exception $e) {
                    $this->newLine();
                    $this->error("Error processing voucher: " . $e->getMessage());
                    Log::error('Error processing voucher', [
                        'campaign_id' => $voucherData['id'] ?? 'unknown',
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    $errors++;
                }
                
                $bar->advance();
            }
            
            $bar->finish();
            $this->newLine(2);
            
            $this->info("Sync completed.");
            $this->table(
                ['Status', 'Count'],
                [
                    ['Processed', $processed],
                    ['Created', $created],
                    ['Updated', $updated],
                    ['Errors', $errors],
                    ['Total Records', $count]
                ]
            );
            
            Log::info("Advocado vouchers sync completed", [
                'processed' => $processed,
                'created' => $created,
                'updated' => $updated,
                'errors' => $errors,
                'total' => $count
            ]);
            
            return ($processed > 0 || $count === 0) ? 0 : 1;
            
        } catch (\Exception $e) {
            $this->error('Error syncing vouchers: ' . $e->getMessage());
            Log::error('Error syncing Advocado vouchers', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }
} 