<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\WelcomeVoucherTransaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckWelcomeVoucherVoids extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'voucher:check-voids {csv_file=customer_mobile_no.csv}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check welcome voucher transactions for void status based on mobile numbers from CSV';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $csvFile = base_path($this->argument('csv_file'));

        if (!file_exists($csvFile)) {
            $this->error("CSV file not found: {$csvFile}");
            return 1;
        }

        $this->info("Reading mobile numbers from CSV...");
        
        // Read CSV file
        $mobileNumbers = [];
        if (($handle = fopen($csvFile, "r")) !== FALSE) {
            // Skip header
            fgetcsv($handle);
            
            while (($data = fgetcsv($handle)) !== FALSE) {
                if (isset($data[0]) && !empty($data[0])) {
                    $mobileNumbers[] = $data[0];
                }
            }
            fclose($handle);
        }

        $this->info("Found " . count($mobileNumbers) . " mobile numbers in CSV");

        // Find customers by mobile numbers
        $this->info("Finding customers in database...");
        $customers = Customer::whereIn('mobile_no', $mobileNumbers)->get();
        
        $this->info("Found " . $customers->count() . " matching customers");

        // Track found and not found mobile numbers
        $foundMobileNumbers = $customers->pluck('mobile_no')->toArray();
        $notFoundMobileNumbers = array_diff($mobileNumbers, $foundMobileNumbers);
        
        $this->info("Not found: " . count($notFoundMobileNumbers) . " mobile numbers");

        // Get customer IDs
        $customerIds = $customers->pluck('id')->toArray();

        // Find welcome voucher transactions for these customers (exclude failed status)
        $this->info("Checking welcome voucher transactions...");
        $transactions = collect();
        
        if (!$customers->isEmpty()) {
            $transactions = WelcomeVoucherTransaction::whereIn('customer_id', $customerIds)
                ->where('status', '!=', 'failed')
                ->with('customer')
                ->get();
        }

        $this->info("Found " . $transactions->count() . " total transactions");

        // Categorize transactions
        $voidedTransactions = $transactions->where('status', 'voided');
        $voidSuccessTransactions = $transactions->where('void_status', 'success');
        $voidFailedTransactions = $transactions->where('void_status', 'failed');
        $voidRedeemedTransactions = $transactions->where('void_status', 'redeemed');
        $voidExceptionTransactions = $transactions->where('void_status', 'exception');

        // Display results
        $this->newLine();
        $this->info("=== SUMMARY ===");
        $this->table(
            ['Category', 'Count'],
            [
                ['Total Mobile Numbers in CSV', count($mobileNumbers)],
                ['Customers Found', $customers->count()],
                ['Customers Not Found', count($notFoundMobileNumbers)],
                ['Total Transactions', $transactions->count()],
                ['Voided Status Transactions', $voidedTransactions->count()],
                ['Void Success Transactions', $voidSuccessTransactions->count()],
                ['Void Failed Transactions', $voidFailedTransactions->count()],
                ['Void Redeemed Transactions', $voidRedeemedTransactions->count()],
                ['Void Exception Transactions', $voidExceptionTransactions->count()],
            ]
        );

        // Show voided transactions details
        if ($voidedTransactions->count() > 0) {
            $this->newLine();
            $this->info("=== VOIDED TRANSACTIONS (status='voided') ===");
            $this->displayTransactions($voidedTransactions);
        }

        if ($voidSuccessTransactions->count() > 0) {
            $this->newLine();
            $this->info("=== VOID SUCCESS TRANSACTIONS (void_status='success') ===");
            $this->displayTransactions($voidSuccessTransactions);
        }

        if ($voidFailedTransactions->count() > 0) {
            $this->newLine();
            $this->info("=== VOID FAILED TRANSACTIONS (void_status='failed') ===");
            $this->displayTransactions($voidFailedTransactions);
        }

        if ($voidRedeemedTransactions->count() > 0) {
            $this->newLine();
            $this->info("=== VOID REDEEMED TRANSACTIONS (void_status='redeemed') ===");
            $this->displayTransactions($voidRedeemedTransactions);
        }

        if ($voidExceptionTransactions->count() > 0) {
            $this->newLine();
            $this->info("=== VOID EXCEPTION TRANSACTIONS (void_status='exception') ===");
            $this->displayTransactions($voidExceptionTransactions);
        }

        // Export to CSV
        $this->newLine();
        if ($this->confirm('Do you want to export the results to CSV?', true)) {
            $this->exportToCsv($transactions, $customers, $notFoundMobileNumbers);
        }

        return 0;
    }

    /**
     * Display transactions in a table
     *
     * @param \Illuminate\Support\Collection $transactions
     * @return void
     */
    private function displayTransactions($transactions)
    {
        $data = $transactions->map(function ($transaction) {
            return [
                'ID' => $transaction->id,
                'Customer ID' => $transaction->customer_id,
                'Mobile No' => $transaction->customer->mobile_no ?? 'N/A',
                'CRM ID' => $transaction->customer_crm_id,
                'Status' => $transaction->status,
                'Void Status' => $transaction->void_status ?? 'N/A',
                'Voided At' => $transaction->voided_at ? $transaction->voided_at->format('Y-m-d H:i:s') : 'N/A',
                'Void Reason' => $transaction->void_reason ?? 'N/A',
            ];
        })->toArray();

        $this->table(
            ['ID', 'Customer ID', 'Mobile No', 'CRM ID', 'Status', 'Void Status', 'Voided At', 'Void Reason'],
            $data
        );
    }

    /**
     * Export transactions to CSV
     *
     * @param \Illuminate\Support\Collection $transactions
     * @param \Illuminate\Support\Collection $customers
     * @param array $notFoundMobileNumbers
     * @return void
     */
    private function exportToCsv($transactions, $customers, $notFoundMobileNumbers)
    {
        $filename = 'welcome_voucher_void_check_' . date('Y-m-d_His') . '.csv';
        $filepath = base_path($filename);

        $handle = fopen($filepath, 'w');

        // Write header
        fputcsv($handle, [
            'Mobile No',
            'Transaction ID',
            'Customer ID',
            'Customer CRM ID',
            'First Name',
            'Last Name',
            'Email',
            'Status',
            'Void Status',
            'Voided At',
            'Void Response',
            'Multicommit ID',
            'Processed At',
            'Created At',
            'Remarks'
        ]);

        // Write data for found customers with transactions
        foreach ($transactions as $transaction) {
            $customer = $transaction->customer;
            fputcsv($handle, [
                $customer->mobile_no ?? 'N/A',
                $transaction->id,
                $transaction->customer_id,
                $transaction->customer_crm_id,
                $customer->first_name ?? 'N/A',
                $customer->last_name ?? 'N/A',
                $customer->email ?? 'N/A',
                $transaction->status,
                $transaction->void_status ?? 'N/A',
                $transaction->voided_at ? $transaction->voided_at->format('Y-m-d H:i:s') : 'N/A',
                $transaction->void_response ? json_encode($transaction->void_response) : 'N/A',
                $transaction->multicommit_id ?? 'N/A',
                $transaction->processed_at ? $transaction->processed_at->format('Y-m-d H:i:s') : 'N/A',
                $transaction->created_at->format('Y-m-d H:i:s'),
                'Transaction found'
            ]);
        }

        // Write data for customers found but without transactions
        $customersWithTransactions = $transactions->pluck('customer_id')->unique()->toArray();
        $customersWithoutTransactions = $customers->whereNotIn('id', $customersWithTransactions);
        
        foreach ($customersWithoutTransactions as $customer) {
            fputcsv($handle, [
                $customer->mobile_no,
                'N/A',
                $customer->id,
                $customer->crm_id ?? 'N/A',
                $customer->first_name ?? 'N/A',
                $customer->last_name ?? 'N/A',
                $customer->email ?? 'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'No welcome voucher transaction'
            ]);
        }

        // Write data for not found mobile numbers
        foreach ($notFoundMobileNumbers as $mobileNo) {
            fputcsv($handle, [
                $mobileNo,
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'N/A',
                'Customer not found'
            ]);
        }

        fclose($handle);

        $this->info("Results exported to: {$filename}");
    }
}

