<?php

namespace App\Console\Commands;

use App\Jobs\VerifyRazorpayPayment;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Console\Command;

class RetriggerPaymentFulfillment extends Command
{
    protected $signature = 'orders:retrigger-payment-fulfillment
                            {--order_id= : Razorpay order id (order_xxx)}
                            {--payment_id= : Razorpay payment id (pay_xxx)}
                            {--force : Force dispatch even if order already exists}
                            {--sync : Run job synchronously instead of queueing}';

    protected $description = 'Retrigger checkout fulfillment job for a paid Razorpay transaction';

    public function handle(): int
    {
        $orderId = $this->option('order_id');
        $paymentId = $this->option('payment_id');
        $force = (bool) $this->option('force');
        $sync = (bool) $this->option('sync');

        if (empty($orderId) && empty($paymentId)) {
            $this->error('Provide at least one option: --order_id or --payment_id');
            return self::FAILURE;
        }

        $transactionQuery = Transaction::query();
        if (!empty($paymentId)) {
            $transactionQuery->where('payment_response_id', $paymentId);
        }
        if (!empty($orderId)) {
            $transactionQuery->where('order_response_id', $orderId);
        }

        $transaction = $transactionQuery->latest('id')->first();

        if (!$transaction) {
            $this->error('No matching transaction found.');
            return self::FAILURE;
        }

        $payload = $transaction->payment_response_json;
        if (empty($payload) && !empty($transaction->order_response_json['payment'])) {
            $payload = $transaction->order_response_json['payment'];
        }

        $resolvedOrderId = $payload['order_id'] ?? $transaction->order_response_id;
        $resolvedPaymentId = $payload['id'] ?? $transaction->payment_response_id;

        if (empty($resolvedOrderId) || empty($resolvedPaymentId)) {
            $this->error('Unable to resolve order_id/payment_id from transaction payload.');
            return self::FAILURE;
        }

        $existingOrder = Order::where('razorpay_ref_id', $resolvedPaymentId)->first();
        if ($existingOrder && !$force) {
            $this->warn('Order already exists for this payment. Use --force to dispatch anyway.');
            $this->line('order_id=' . $existingOrder->id . ' order_ref_id=' . $existingOrder->order_ref_id);
            return self::SUCCESS;
        }

        if ($transaction->status === 'captured' || $transaction->status === 'failed') {
            $transaction->update([
                'status' => 'created',
            ]);
        }

        $result = array_merge($payload ?? [], [
            'id' => $resolvedPaymentId,
            'order_id' => $resolvedOrderId,
            'amount' => $payload['amount'] ?? (int) $transaction->amount,
            'currency' => $payload['currency'] ?? 'MYR',
            'status' => $payload['status'] ?? 'captured',
            'notes' => $payload['notes'] ?? [],
        ]);

        $validated = [
            'razorpay_order_id' => $resolvedOrderId,
            'razorpay_payment_id' => $resolvedPaymentId,
            'razorpay_signature' => 'retrigger-cli',
        ];

        if ($sync) {
            VerifyRazorpayPayment::dispatchSync($validated, $result);
            $this->info('Fulfillment executed synchronously.');
        } else {
            VerifyRazorpayPayment::dispatch($validated, $result);
            $this->info('Fulfillment re-dispatched to queue.');
        }

        $this->line('transaction_id=' . $transaction->id);
        $this->line('order_id=' . $resolvedOrderId);
        $this->line('payment_id=' . $resolvedPaymentId);
        $this->line('mode=' . ($sync ? 'sync' : 'queue'));
        $this->line('queue=' . config('queue.default'));

        return self::SUCCESS;
    }
}
