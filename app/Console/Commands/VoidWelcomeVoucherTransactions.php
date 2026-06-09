<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\WelcomeVoucherTransaction;
use App\Http\Services\AdvocadoService;
use Illuminate\Support\Facades\Log;

class VoidWelcomeVoucherTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'avocado:void-transactions 
                            {--type=id_range : Type of range selection (id_range|multicommit_ids)}
                            {--start-id= : Starting transaction ID (for id_range type)}
                            {--end-id= : Ending transaction ID (for id_range type)}
                            {--multicommit-ids= : Comma-separated multicommit IDs (for multicommit_ids type)}
                            {--reason= : Reason for voiding transactions}
                            {--dry-run : Show what would be voided without actually voiding}
                            {--force : Skip confirmation prompt}
                            {--clean-only : Only process transactions without error messages}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Void welcome voucher transactions by ID range or multicommit IDs';

    protected $advocadoService;

    public function __construct(AdvocadoService $advocadoService)
    {
        parent::__construct();
        $this->advocadoService = $advocadoService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->option('type');
        $startId = $this->option('start-id');
        $endId = $this->option('end-id');
        $multicommitIds = $this->option('multicommit-ids');
        $reason = $this->option('reason') ?? 'Transaction voided via command line';
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');
        $cleanOnly = $this->option('clean-only');

        // Validate parameters
        if ($type === 'id_range') {
            if (!$startId || !$endId) {
                $this->error('Both --start-id and --end-id are required for id_range type');
                return 1;
            }
            if (!is_numeric($startId) || !is_numeric($endId)) {
                $this->error('Start ID and End ID must be numeric');
                return 1;
            }
            if ($startId > $endId) {
                $this->error('Start ID must be less than or equal to End ID');
                return 1;
            }
        } elseif ($type === 'multicommit_ids') {
            if (!$multicommitIds) {
                $this->error('--multicommit-ids is required for multicommit_ids type');
                return 1;
            }
        } else {
            $this->error('Type must be either "id_range" or "multicommit_ids"');
            return 1;
        }

        // Get transactions
        $transactions = $this->getTransactions($type, $startId, $endId, $multicommitIds, $cleanOnly);

        if ($transactions->isEmpty()) {
            $this->warn('No eligible transactions found for voiding');
            return 0;
        }

        // Display summary
        $this->displaySummary($transactions, $type, $startId, $endId, $multicommitIds, $reason, $dryRun);

        // Confirmation
        if (!$dryRun && !$force) {
            if (!$this->confirm('Do you want to proceed with voiding these transactions?')) {
                $this->info('Operation cancelled');
                return 0;
            }
        }

        if ($dryRun) {
            $this->info('Dry run completed. No transactions were actually voided.');
            return 0;
        }

        // Process voiding
        return $this->processVoiding($transactions, $reason);
    }

    private function getTransactions($type, $startId, $endId, $multicommitIds, $cleanOnly = false)
    {
        if ($type === 'id_range') {
            $transactions = WelcomeVoucherTransaction::getByIdRange($startId, $endId);
        } else {
            $ids = array_map('trim', explode(',', $multicommitIds));
            $transactions = WelcomeVoucherTransaction::getByMulticommitIds($ids);
        }

        // Filter out transactions with error messages if clean-only is specified
        if ($cleanOnly) {
            $transactions = $transactions->filter(function ($transaction) {
                return empty($transaction->error_message);
            });
        }

        return $transactions;
    }

    private function displaySummary($transactions, $type, $startId, $endId, $multicommitIds, $reason, $dryRun)
    {
        $this->info('=== VOID TRANSACTIONS SUMMARY ===');
        $this->line("Type: {$type}");
        
        if ($type === 'id_range') {
            $this->line("ID Range: {$startId} - {$endId}");
        } else {
            $this->line("Multicommit IDs: {$multicommitIds}");
        }
        
        $this->line("Reason: {$reason}");
        $this->line("Mode: " . ($dryRun ? 'DRY RUN' : 'LIVE'));
        $this->line("Total transactions to void: " . $transactions->count());
        $this->line('');

        // Display transaction details
        $headers = ['ID', 'Customer ID', 'Multicommit ID', 'Status', 'Created At'];
        $rows = [];
        
        foreach ($transactions as $transaction) {
            $rows[] = [
                (string)$transaction->id,
                (string)$transaction->customer_id,
                $transaction->multicommit_id,
                $transaction->status,
                $transaction->created_at->format('Y-m-d H:i:s')
            ];
        }
        
        $this->table($headers, $rows);
    }

    private function processVoiding($transactions, $reason)
    {
        $this->info('Starting void process...');
        
        // Get Advocado token
        $this->line('Getting Advocado authentication token...');
        $advocadoResponse = $this->advocadoService->getToken();
        $advocadoResponseArray = $advocadoResponse->json();
        
        // Log the full response for debugging
        Log::info('Advocado token response for CLI', [
            'status' => $advocadoResponse->status(),
            'response' => $advocadoResponseArray
        ]);
        
        if (!isset($advocadoResponseArray['access_token']['value'])) {
            $this->error('Failed to get Advocado authentication token');
            $this->error('Response status: ' . $advocadoResponse->status());
            $this->error('Response body: ' . json_encode($advocadoResponseArray));
            Log::error('Failed to get Advocado token for void command', [
                'status' => $advocadoResponse->status(),
                'response' => $advocadoResponseArray
            ]);
            return 1;
        }
        
        $token = $advocadoResponseArray['access_token']['value'];
        $this->info('Token obtained successfully');
        
        $successCount = 0;
        $failureCount = 0;
        $redeemedCount = 0;
        $progressBar = $this->output->createProgressBar($transactions->count());
        $progressBar->start();
        
        foreach ($transactions as $transaction) {
            try {
                $voidData = [
                    'token' => $token,
                    'multiCommitId' => $transaction->multicommit_id,
                    'cashierName' => 'Koppiku Admin CLI',
                ];

                Log::info('Voiding transaction via CLI', [
                    'transaction_id' => $transaction->id,
                    'multicommit_id' => $transaction->multicommit_id,
                    'customer_id' => $transaction->customer_id,
                    'status' => $transaction->status,
                    'error_message' => $transaction->error_message,
                    'created_at' => $transaction->created_at
                ]);

                $response = $this->advocadoService->voidTransaction($voidData);
                $responseArray = $response->json();

                // Log the full response for debugging
                Log::info('Advocado void response', [
                    'transaction_id' => $transaction->id,
                    'multicommit_id' => $transaction->multicommit_id,
                    'response_status' => $response->status(),
                    'response_body' => $responseArray
                ]);

                if ($response->status() == 200 && isset($responseArray['code']) && $responseArray['code'] == 200 && isset($responseArray['status']) && $responseArray['status'] == 'success') {
                    $transaction->markAsVoided($responseArray, $reason);
                    $successCount++;
                    $this->info("✓ Successfully voided transaction ID {$transaction->id}");
                } else {
                    $errorMessage = 'Unknown error';
                    
                    if (isset($responseArray['message'])) {
                        $errorMessage = $responseArray['message'];
                    } elseif (isset($responseArray['error'])) {
                        $errorMessage = $responseArray['error'];
                    } elseif (isset($responseArray['errors'])) {
                        $errorMessage = is_array($responseArray['errors']) ? implode(', ', $responseArray['errors']) : $responseArray['errors'];
                    } elseif (isset($responseArray['data'])) {
                        if (is_string($responseArray['data'])) {
                            $errorMessage = $responseArray['data'];
                        } elseif (is_array($responseArray['data']) && isset($responseArray['data'][0]['msg'])) {
                            $errorMessage = $responseArray['data'][0]['msg'];
                        }
                    } elseif ($response->status() != 200) {
                        $errorMessage = "HTTP {$response->status()}: " . $response->reason();
                    }
                    
                    // Check if the error indicates the transaction is already redeemed
                    $isRedeemed = $this->isAlreadyRedeemedError($errorMessage, $responseArray);
                    
                    if ($isRedeemed) {
                        // Mark as redeemed (cannot be voided)
                        $enhancedRedeemedResponse = array_merge($responseArray, [
                            'void_metadata' => [
                                'void_attempted_at' => now()->toISOString(),
                                'reason' => $reason,
                                'void_type' => 'cli_void',
                                'void_status' => 'redeemed',
                                'detected_reason' => 'Transaction already redeemed'
                            ]
                        ]);
                        
                        $transaction->markVoidRedeemed($enhancedRedeemedResponse, $reason);
                        $redeemedCount++;
                        $this->warn("⚠ Transaction ID {$transaction->id} already redeemed - cannot be voided");
                        $this->warn("  → Error: {$errorMessage}");
                    } else {
                        // Regular failed void
                        $enhancedFailedResponse = array_merge($responseArray, [
                            'void_metadata' => [
                                'void_attempted_at' => now()->toISOString(),
                                'reason' => $reason,
                                'void_type' => 'cli_void',
                                'void_status' => 'failed'
                            ]
                        ]);
                        
                        $transaction->markVoidFailed($enhancedFailedResponse, $reason);
                        $failureCount++;
                        $this->error("✗ Failed to void transaction ID {$transaction->id}: {$errorMessage}");
                        
                        // Show additional context for common errors
                        if (strpos($errorMessage, 'does not exist') !== false) {
                            $this->warn("  → This transaction may have already been voided, is too old to void, or never existed in Advocado's system");
                            if ($transaction->error_message) {
                                $this->warn("  → Original transaction had error: {$transaction->error_message}");
                            }
                        } elseif (strpos($errorMessage, 'required') !== false) {
                            $this->warn("  → Missing required parameter in API request");
                        }
                    }
                }
            } catch (\Exception $e) {
                // Save the exception details as a void response
                $exceptionResponse = [
                    'code' => 500,
                    'status' => 'error',
                    'message' => 'Exception occurred: ' . $e->getMessage(),
                    'exception' => [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTraceAsString()
                    ],
                    'void_metadata' => [
                        'void_attempted_at' => now()->toISOString(),
                        'reason' => $reason,
                        'void_type' => 'cli_void',
                        'void_status' => 'exception'
                    ],
                    'timestamp' => now()->toISOString()
                ];
                
                $transaction->markVoidException($exceptionResponse, $reason);
                $failureCount++;
                $this->error("Exception voiding transaction ID {$transaction->id}: " . $e->getMessage());
                
                Log::error('Error voiding transaction via CLI', [
                    'transaction_id' => $transaction->id,
                    'multicommit_id' => $transaction->multicommit_id,
                    'error' => $e->getMessage()
                ]);
            }
            
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->line('');
        
        // Display results
        $this->info('=== VOID OPERATION COMPLETED ===');
        $this->line("Total processed: " . $transactions->count());
        $this->line("Successful: {$successCount}");
        $this->line("Failed: {$failureCount}");
        $this->line("Already Redeemed: {$redeemedCount}");
        
        if ($failureCount > 0) {
            $this->warn("Some transactions failed to void. Check the logs for details.");
            return 1;
        }
        
        if ($redeemedCount > 0) {
            $this->warn("Some transactions were already redeemed and could not be voided.");
        }
        
        $this->info('Void operation completed!');
        return 0;
    }

    /**
     * Check if the error response indicates the transaction is already redeemed
     *
     * @param string $errorMessage
     * @param array $responseArray
     * @return bool
     */
    private function isAlreadyRedeemedError(string $errorMessage, array $responseArray): bool
    {
        // Common error messages that indicate already redeemed transactions
        $redeemedIndicators = [
            'already redeemed',
            'already used',
            'already consumed',
            'transaction already processed',
            'voucher already redeemed',
            'points already redeemed',
            'balance already used',
            'cannot void redeemed',
            'redeemed transaction',
            'transaction is redeemed',
            'voucher is redeemed',
            'already spent',
            'already utilized',
            'transaction consumed',
            'voucher consumed',
            'points consumed',
            'balance consumed',
            'not allow to void already redeemed voucher transactions',
            'not allow to void already redeemed',
            'cannot void already redeemed',
            'void not allowed for redeemed'
        ];

        $errorMessageLower = strtolower($errorMessage);
        
        // Check if any redeemed indicator is in the error message
        foreach ($redeemedIndicators as $indicator) {
            if (strpos($errorMessageLower, $indicator) !== false) {
                return true;
            }
        }

        // Check for specific error codes that might indicate redeemed status
        $code = $responseArray['code'] ?? null;
        $status = $responseArray['status'] ?? '';
        
        // Some APIs return specific codes for already redeemed transactions
        if (in_array($code, [409, 422, 423]) && strpos($errorMessageLower, 'already') !== false) {
            return true;
        }

        // Check for specific Advocado error patterns
        if (isset($responseArray['data']['error']) && 
            strpos(strtolower($responseArray['data']['error']), 'redeemed') !== false) {
            return true;
        }

        return false;
    }
}
