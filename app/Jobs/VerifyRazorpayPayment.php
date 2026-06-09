<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\Order;
use App\Models\Cart;
use App\Models\RedeemItem;
use App\Http\Controllers\Api\RazorpayController;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Throwable;

class VerifyRazorpayPayment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $validated;
    protected $result;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 300;

    /**
     * Create a new job instance.
     */
    public function __construct(array $validated, array $result)
    {
        $this->validated = $validated;
        $this->result = $result;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $transaction = null;
        $paymentId = $this->result['id'] ?? null;
        $orderId = $this->result['order_id'] ?? null;
        $jobCorrelation = [
            'order_id' => $orderId,
            'payment_id' => $paymentId,
            'job_attempt' => $this->attempts(),
        ];

        try {
            Log::info('Starting payment verification job', $jobCorrelation);

            $claimResult = DB::transaction(function () use ($orderId, $paymentId, $jobCorrelation) {
                $lockedTransaction = Transaction::where('order_response_id', $orderId)
                    ->lockForUpdate()
                    ->first();

                if (!$lockedTransaction) {
                    return ['action' => 'missing'];
                }

                if ($lockedTransaction->status === 'captured') {
                    $existingOrder = Order::where('razorpay_ref_id', $paymentId)->first();
                    if (!$existingOrder) {
                        Log::warning('Captured transaction without order found, reclaiming for fulfillment', array_merge($jobCorrelation, [
                            'transaction_id' => $lockedTransaction->id,
                        ]));

                        $lockedTransaction->update([
                            'status' => 'processing',
                            'payment_response_id' => $paymentId,
                            'payment_response_json' => $this->result,
                        ]);

                        return [
                            'action' => 'claimed',
                            'transaction' => $lockedTransaction->fresh(),
                        ];
                    }

                    return [
                        'action' => 'skip',
                        'reason' => 'already_captured',
                        'transaction' => $lockedTransaction,
                    ];
                }

                if (
                    $lockedTransaction->status === 'processing' &&
                    $lockedTransaction->payment_response_id &&
                    $lockedTransaction->payment_response_id !== $paymentId
                ) {
                    Log::warning('Skipping payment processing due to in-flight processing lock', array_merge($jobCorrelation, [
                        'transaction_id' => $lockedTransaction->id,
                        'locked_payment_id' => $lockedTransaction->payment_response_id,
                    ]));

                    return [
                        'action' => 'skip',
                        'reason' => 'in_flight_for_another_payment',
                        'transaction' => $lockedTransaction,
                    ];
                }

                $lockedTransaction->update([
                    'status' => 'processing',
                    'payment_response_id' => $paymentId,
                    'payment_response_json' => $this->result,
                ]);

                return [
                    'action' => 'claimed',
                    'transaction' => $lockedTransaction->fresh(),
                ];
            });

            if (($claimResult['action'] ?? null) === 'missing') {
                Log::error('Transaction not found for order', $jobCorrelation);
                return;
            }

            if (($claimResult['action'] ?? null) === 'skip') {
                Log::info('Skipping payment verification job execution', array_merge($jobCorrelation, [
                    'reason' => $claimResult['reason'] ?? 'unknown',
                ]));
                return;
            }

            $transaction = $claimResult['transaction'];
            Log::info('Transaction claimed for payment processing', array_merge($jobCorrelation, [
                'transaction_id' => $transaction->id,
                'transaction_status' => $transaction->status,
            ]));

            $transaction_customer_phone = $transaction->customer_phone;
            $customer_phone = substr($transaction_customer_phone, 3);
            $amount = $this->result['amount'];

            Log::info('Looking up customer by transaction phone', array_merge($jobCorrelation, [
                'transaction_id' => $transaction->id,
                'customer_phone' => $customer_phone,
            ]));

            $customer = Customer::where('mobile_no', $customer_phone)->first();
            if (!$customer) {
                throw new \RuntimeException('Customer not found for phone: ' . $customer_phone);
            }

            Log::info('Resolved customer for payment processing', array_merge($jobCorrelation, [
                'transaction_id' => $transaction->id,
                'customer_id' => $customer->id,
            ]));

            $razorpayController = app(RazorpayController::class);

            $get_cart = Cart::with('modifiers')
                ->where('user_id', $customer->id)
                ->where('item_type', 'redeem')
                ->where('deleted_at', null)
                ->get();

            $get_cart_discount = Cart::where('user_id', $customer->id)
                ->where('voucher_id', '!=', null)
                ->get();

            $get_cart_discount_itemized = Cart::where('user_id', $customer->id)
                ->where('item_voucher_id', '!=', null)
                ->get();

            $existingOrder = Order::where('razorpay_ref_id', $paymentId)->first();
            if ($existingOrder) {
                $zeoniqResponse_orderRefId = $existingOrder->order_ref_id;
                Log::info('Existing order found for payment id, skipping Zeoniq resubmission', array_merge($jobCorrelation, [
                    'transaction_id' => $transaction->id,
                    'order_ref_id' => $zeoniqResponse_orderRefId,
                    'existing_order_id' => $existingOrder->id,
                ]));
            } else {
                $zeoniqResponse_orderRefId = $razorpayController->processZeoniqSubmitOrder(
                    $customer,
                    $paymentId,
                    $orderId,
                    $transaction->room_service_spot_id,
                    $transaction->room_service_time
                );
            }
            
            // Check if the response is a JsonResponse (error case)
            if ($zeoniqResponse_orderRefId instanceof \Illuminate\Http\JsonResponse) {
                $responseData = $zeoniqResponse_orderRefId->getData();
                // Convert stdClass to array if needed
                if (is_object($responseData)) {
                    $responseData = json_decode(json_encode($responseData), true);
                }
                $errorMessage = $responseData['message'] ?? $responseData['errors'] ?? 'Unknown Zeoniq error';
                Log::error('Zeoniq Error: ' . $errorMessage, [
                    'zeoniq_response' => $responseData
                ]);
                throw new \Exception('Zeoniq validation failed: ' . $errorMessage);
            }

            Log::info('Processing Avocado rewards');

            $avocadoResponse = $razorpayController->processAvocadoRewards(
                $this->result,
                $customer,
                $amount,
                $zeoniqResponse_orderRefId,
                $get_cart,
                $get_cart_discount,
                $get_cart_discount_itemized
            );

            Log::info('Cleaning up redeem items');
            RedeemItem::where('customer_id', $customer->id)->delete();

            Log::info('Updating transaction status to captured');
            $transaction->update([
                'status' => 'captured',
            ]);

            Log::info('Payment completed', [
                'transaction_id' => $transaction->id,
                'order_id' => $orderId,
                'payment_id' => $paymentId,
                'customer_id' => $customer->id
            ]);

        } catch (Throwable $e) {
            Log::error('Payment verification failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'order_id' => $orderId,
                'payment_id' => $paymentId,
                'attempt' => $this->attempts(),
                'transaction_id' => $transaction->id ?? null,
            ]);

            if ($transaction && $transaction->status === 'processing') {
                $transaction->update([
                    'status' => 'created',
                    'error_message' => $e->getMessage(),
                ]);
            }

            if ($this->attempts() < $this->tries) {
                Log::info('Releasing job back to queue. Attempt ' . $this->attempts() . ' of ' . $this->tries);
                $this->release(30);
            } else {
                if (isset($transaction)) {
                    Log::info('Max attempts reached, marking transaction as failed');
                    $transaction->update([
                        'status' => 'failed',
                        'error_message' => $e->getMessage()
                    ]);
                }
            }

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Throwable $exception)
    {
        Log::error('Payment verification job failed permanently', [
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'order_id' => $this->result['order_id'] ?? null,
            'payment_id' => $this->result['id'] ?? null,
        ]);
    }
} 