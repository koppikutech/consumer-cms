<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DetectDuplicateOrders extends Command
{
    protected $signature = 'orders:detect-duplicates';
    protected $description = 'Detect duplicate orders and transaction idempotency anomalies';

    public function handle(): int
    {
        $duplicateOrders = DB::table('orders')
            ->select('razorpay_ref_id', DB::raw('COUNT(*) as total_orders'))
            ->whereNotNull('razorpay_ref_id')
            ->where('razorpay_ref_id', '!=', '')
            ->groupBy('razorpay_ref_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $duplicateTransactionOrders = DB::table('transactions')
            ->select('order_response_id', DB::raw('COUNT(*) as total_transactions'))
            ->whereNotNull('order_response_id')
            ->where('order_response_id', '!=', '')
            ->groupBy('order_response_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $duplicateTransactionPayments = DB::table('transactions')
            ->select('payment_response_id', DB::raw('COUNT(*) as total_transactions'))
            ->whereNotNull('payment_response_id')
            ->where('payment_response_id', '!=', '')
            ->groupBy('payment_response_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $this->info('Duplicate order scan completed.');
        $this->newLine();

        if ($duplicateOrders->isEmpty()) {
            $this->info('No duplicate orders found by razorpay_ref_id.');
        } else {
            $this->warn('Duplicate orders found by razorpay_ref_id:');
            $this->table(['razorpay_ref_id', 'total_orders'], $duplicateOrders->toArray());
        }

        $this->newLine();

        if ($duplicateTransactionOrders->isEmpty()) {
            $this->info('No duplicate transactions found by order_response_id.');
        } else {
            $this->warn('Duplicate transactions found by order_response_id:');
            $this->table(['order_response_id', 'total_transactions'], $duplicateTransactionOrders->toArray());
        }

        $this->newLine();

        if ($duplicateTransactionPayments->isEmpty()) {
            $this->info('No duplicate transactions found by payment_response_id.');
        } else {
            $this->warn('Duplicate transactions found by payment_response_id:');
            $this->table(['payment_response_id', 'total_transactions'], $duplicateTransactionPayments->toArray());
        }

        return self::SUCCESS;
    }
}
