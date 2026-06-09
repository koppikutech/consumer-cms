<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ZeoniqService;
use App\Models\ZDiscount;
use Illuminate\Support\Facades\Log;

class SyncZeoniqDiscounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'zeoniq:sync-discounts 
                            {--page-size=1000 : Number of records to fetch per page}
                            {--debug : Show detailed debug information}
                            {--show-response : Display full API response}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync discounts from Zeoniq API to local database';

    /**
     * The Zeoniq service.
     */
    protected $zeoniqService;

    /**
     * Create a new command instance.
     *
     * @param ZeoniqService $zeoniqService
     * @return void
     */
    public function __construct(ZeoniqService $zeoniqService)
    {
        parent::__construct();
        $this->zeoniqService = $zeoniqService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting Zeoniq discounts sync...');
        
        try {
            $pageSize = $this->option('page-size');
            $debug = $this->option('debug');
            $showResponse = $this->option('show-response');
            
            $this->info("Fetching discounts with page size: {$pageSize}");
            
            $allDiscounts = [];
            $rowVersion = null;
            $pageCount = 0;
            $totalProcessed = 0;
            $totalCreated = 0;
            $totalUpdated = 0;
            $totalErrors = 0;
            
            do {
                $pageCount++;
                $this->info("Fetching page {$pageCount} with RowVersion: " . ($rowVersion ?? 'null'));
                
                // Make API call with current rowVersion
                $response = $this->zeoniqService->getDiscounts(
                    rowVersion: $rowVersion,
                    filter: null,
                    pageSize: $pageSize
                );
                
                // Debug the response structure
                if ($debug || $showResponse) {
                    $this->info("Page {$pageCount} API Response structure:");
                    if (is_array($response) || is_object($response)) {
                        $this->line('Response keys: ' . json_encode(is_array($response) ? array_keys($response) : get_object_vars($response)));
                    } else {
                        $this->line('Response type: ' . gettype($response));
                    }
                    
                    if ($showResponse) {
                        $this->info("Page {$pageCount} Full API Response:");
                        $this->line(json_encode($response, JSON_PRETTY_PRINT));
                    }
                }
                
                // Determine the structure of the response and locate the discount records
                $discounts = $this->locateDiscountData($response);
                
                if (empty($discounts)) {
                    $this->warn("Could not find discount data in page {$pageCount} response");
                    break;
                }
                
                $count = count($discounts);
                $this->info("Found {$count} discount records in page {$pageCount}");
                
                // Process the discounts for this page
                $processed = 0;
                $created = 0;
                $updated = 0;
                $errors = 0;
                
                $bar = $this->output->createProgressBar($count);
                $bar->start();
                
                foreach ($discounts as $index => $discountData) {
                    try {
                        if (!isset($discountData['DiscCode'])) {
                            $this->newLine();
                            $this->warn("Record at index {$index} missing DiscCode");
                            if ($debug) {
                                $this->line(json_encode($discountData, JSON_PRETTY_PRINT));
                            }
                            $errors++;
                            $bar->advance();
                            continue;
                        }
                        
                        $existingDiscount = ZDiscount::where('disc_code', $discountData['DiscCode'])->first();
                        
                        $discount = ZDiscount::updateOrCreate(
                            ['disc_code' => $discountData['DiscCode']],
                            [
                                'disc_desc' => $discountData['DiscDesc'] ?? '',
                                'disc_short_desc' => $discountData['DiscShortDesc'] ?? null,
                                'source_flag' => $discountData['SourceFlag'] ?? null,
                                'apply_method' => $discountData['ApplyMethod'] ?? null,
                                'disc_method' => $discountData['DiscMethod'] ?? null,
                                'base_flag' => $discountData['BaseFlag'] ?? null,
                                'open_flag' => $discountData['OpenFlag'] ?? false,
                                'member_flag' => $discountData['MemberFlag'] ?? null,
                                'cust_credit_flag' => $discountData['CustCreditFlag'] ?? false,
                                'inactive_flag' => $discountData['InactiveFlag'] ?? false,
                                'created_date' => $discountData['CreatedDate'] ?? null,
                                'last_rev_date' => $discountData['LastRevDate'] ?? null,
                                'row_version' => $discountData['RowVersion'] ?? null,
                            ]
                        );
                        
                        if (!$existingDiscount) {
                            $created++;
                        } else {
                            $updated++;
                        }
                        
                        $processed++;
                    } catch (\Exception $e) {
                        $this->newLine();
                        $this->error("Error processing record at index {$index}: " . $e->getMessage());
                        $errors++;
                        Log::error('Error processing discount record', [
                            'page' => $pageCount,
                            'index' => $index,
                            'data' => $discountData ?? null,
                            'error' => $e->getMessage()
                        ]);
                    }
                    
                    $bar->advance();
                }
                
                $bar->finish();
                $this->newLine();
                
                // Update totals
                $totalProcessed += $processed;
                $totalCreated += $created;
                $totalUpdated += $updated;
                $totalErrors += $errors;
                
                $this->info("Page {$pageCount} completed - Processed: {$processed}, Created: {$created}, Updated: {$updated}, Errors: {$errors}");
                
                // Check for pagination information in the response
                $remainingRow = $this->extractRemainingRow($response);
                $lastRowVersion = $this->extractLastRowVersion($response);
                
                if ($debug) {
                    $this->line("RemainingRow: " . ($remainingRow ? 'true' : 'false'));
                    $this->line("LastRowVersion: " . ($lastRowVersion ?? 'null'));
                }
                
                // Update rowVersion for next iteration
                if ($remainingRow && $lastRowVersion) {
                    $rowVersion = $lastRowVersion;
                } else {
                    $rowVersion = null; // No more pages
                }
                
            } while ($remainingRow && $rowVersion);
            
            $this->newLine(2);
            $this->info("Sync completed across {$pageCount} pages.");
            $this->table(
                ['Status', 'Count'],
                [
                    ['Pages Processed', $pageCount],
                    ['Total Processed', $totalProcessed],
                    ['Total Created', $totalCreated],
                    ['Total Updated', $totalUpdated],
                    ['Total Errors', $totalErrors]
                ]
            );
            
            Log::info("Zeoniq discounts sync completed", [
                'pages' => $pageCount,
                'processed' => $totalProcessed,
                'created' => $totalCreated,
                'updated' => $totalUpdated,
                'errors' => $totalErrors
            ]);
            
            return ($totalProcessed > 0 || $pageCount === 0) ? 0 : 1;
            
        } catch (\Exception $e) {
            $this->error('Error syncing discounts: ' . $e->getMessage());
            
            Log::error('Error syncing discounts from Zeoniq', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }
    
    /**
     * Locate the discount data in the API response, handling different response structures
     *
     * @param mixed $response
     * @return array
     */
    protected function locateDiscountData($response)
    {
        // Handle different possible response structures
        
        // Case 1: Direct array of discounts
        if (is_array($response) && $this->looksLikeDiscountRecord(reset($response))) {
            return $response;
        }
        
        // Case 2: Response with 'Data' key containing array of discounts
        if (is_array($response) && isset($response['Data']) && is_array($response['Data'])) {
            return $response['Data'];
        }
        
        // Case 3: Response may be an object with a data property
        if (is_object($response)) {
            if (isset($response->Data) && is_array($response->Data)) {
                return $response->Data;
            }
            
            // Try to convert object to array and check
            $responseArray = (array) $response;
            if (isset($responseArray['Data']) && is_array($responseArray['Data'])) {
                return $responseArray['Data'];
            }
        }
        
        // Case 4: The entire response is the discount record (unlikely but possible)
        if (is_array($response) && $this->looksLikeDiscountRecord($response)) {
            return [$response];
        }
        
        // Case 5: Look for any array that might contain discount records
        if (is_array($response)) {
            foreach ($response as $key => $value) {
                if (is_array($value) && !empty($value)) {
                    $firstItem = reset($value);
                    if (is_array($firstItem) && $this->looksLikeDiscountRecord($firstItem)) {
                        return $value;
                    }
                }
            }
        }
        
        // Return empty array if we can't find discount data
        return [];
    }
    
    /**
     * Check if an array looks like a discount record
     *
     * @param mixed $record
     * @return bool
     */
    protected function looksLikeDiscountRecord($record)
    {
        if (!is_array($record) && !is_object($record)) {
            return false;
        }
        
        // Convert to array if it's an object
        if (is_object($record)) {
            $record = (array) $record;
        }
        
        // Check for typical discount fields
        $discountFields = ['DiscCode', 'DiscDesc', 'DiscMethod'];
        
        // If it has at least some of these fields, it's probably a discount record
        $matchCount = 0;
        foreach ($discountFields as $field) {
            if (isset($record[$field])) {
                $matchCount++;
            }
        }
        
        return $matchCount >= 2; // If it has at least 2 of these fields, consider it a discount record
    }
    
    /**
     * Extract RemainingRow from API response
     *
     * @param mixed $response
     * @return bool
     */
    protected function extractRemainingRow($response)
    {
        // Handle different response structures
        if (is_array($response)) {
            if (isset($response['RemainingRow'])) {
                return (bool) $response['RemainingRow'];
            }
            
            // Check if it's a nested structure
            foreach ($response as $key => $value) {
                if (is_array($value) && isset($value['RemainingRow'])) {
                    return (bool) $value['RemainingRow'];
                }
            }
        }
        
        if (is_object($response)) {
            if (isset($response->RemainingRow)) {
                return (bool) $response->RemainingRow;
            }
            
            // Try to convert to array and check
            $responseArray = (array) $response;
            if (isset($responseArray['RemainingRow'])) {
                return (bool) $responseArray['RemainingRow'];
            }
        }
        
        return false; // Default to false if not found
    }
    
    /**
     * Extract LastRowVersion from API response
     *
     * @param mixed $response
     * @return string|null
     */
    protected function extractLastRowVersion($response)
    {
        // Handle different response structures
        if (is_array($response)) {
            if (isset($response['LastRowVersion'])) {
                return $response['LastRowVersion'];
            }
            
            // Check if it's a nested structure
            foreach ($response as $key => $value) {
                if (is_array($value) && isset($value['LastRowVersion'])) {
                    return $value['LastRowVersion'];
                }
            }
        }
        
        if (is_object($response)) {
            if (isset($response->LastRowVersion)) {
                return $response->LastRowVersion;
            }
            
            // Try to convert to array and check
            $responseArray = (array) $response;
            if (isset($responseArray['LastRowVersion'])) {
                return $responseArray['LastRowVersion'];
            }
        }
        
        return null; // Return null if not found
    }
}