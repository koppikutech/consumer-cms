<?php

namespace App\Http\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RazorpayService
{
    protected $baseUrl;
    protected $keyId;
    protected $keySecret;

    public function __construct()
    {
        $this->baseUrl = config('services.razorpay.base_url');
        $this->keyId = config('services.razorpay.key_id');
        $this->keySecret = config('services.razorpay.key_secret');
    }

    public function createOrder(array $data): array
    {
        try {
            // Create transaction record
            $transaction = Transaction::create([
                'reference_number' => $data['receipt'] ?? 'ORDER-' . time(),
                // 'amount' => $data['amount'] / 100, // Convert from sen to MYR
                'amount' => $data['amount'], // Convert from sen to MYR
                'customer_name' => $data['customer_name'] ?? null,
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'status' => 'pending',
                'room_service_spot_id' => $data['room_service_spot_id'] ?? null,
                'room_service_time' => $data['room_service_time'] ?? null,
            ]);

            $payload = [
                'amount' => round($data['amount']), // amount in sen (100 sen = 1 MYR) **THIS AMOUNT IS WHAT YOU CAN SEE IN THE CURLEC UI**
                'currency' => $data['currency'] ?? 'MYR', // Set MYR as default
                'receipt' => $transaction->reference_number,
                'notes' => array_merge(
                    $data['notes'] ?? [],
                    ['transaction_id' => $transaction->id]
                )
            ];

            Log::info('Razorpay Create Order Request', $payload);

            $response = Http::withBasicAuth($this->keyId, $this->keySecret)
                ->post("{$this->baseUrl}/orders", $payload);

            if (!$response->successful()) {
                $transaction->update(['status' => 'failed']);
                throw new \Exception('Failed to create order: ' . $response->body());
            }

            $responseData = $response->json();

            Log::info('Razorpay Create Order successfully', $responseData);
            
            // Update transaction with Razorpay order details
            $transaction->update([
                'status' => 'created',
                'order_response_json' => $responseData,
                'order_response_id' => $responseData['id']
            ]);

            return array_merge($responseData, [
                'key_id' => $this->keyId // Frontend needs this for checkout
            ]);

        } catch (\Exception $e) {
            Log::error('Razorpay Create Order Error: ' . $e->getMessage());
            throw $e;
        }
    }

    public function verifyPayment(array $data): array
    {


        Log::info('Verifying payment', $data);


        try {
            $signature = $data['razorpay_signature'];
            $orderId = $data['razorpay_order_id'];
            $paymentId = $data['razorpay_payment_id'];

            // Verify signature
            $generatedSignature = hash_hmac('sha256', 
                $orderId . '|' . $paymentId, 
                $this->keySecret
            );

            if ($generatedSignature !== $signature) {
                throw new \Exception('Invalid signature');
            }

            // Get payment details
            $response = Http::withBasicAuth($this->keyId, $this->keySecret)
                ->get("{$this->baseUrl}/payments/{$paymentId}");

            if (!$response->successful()) {
                throw new \Exception('Failed to verify payment: ' . $response->body());
            }

            $paymentData = $response->json();

            // Store payment payload but do not mark transaction captured here.
            // Order fulfillment job owns state transitions (processing -> captured).
            $transaction = Transaction::where('order_response_id', $paymentData['order_id'])
                ->first();

            if ($transaction) {
                $transaction->update([
                    'payment_response_id' => $paymentData['id'] ?? null,
                    'payment_response_json' => $paymentData,
                    'order_response_json' => array_merge(
                        $transaction->order_response_json ?? [],
                        ['payment' => $paymentData]
                    )
                ]);
            }

            return $paymentData;

        } catch (\Exception $e) {
            Log::error('Razorpay Verify Payment Error: ' . $e->getMessage());
            throw $e;
        }
    }

    //not working as intendted
    public function processCardPayment(array $data): array
    {
        try {
            $payload = [
                'order_id' => $data['order_id'],
                'card' => [
                    'number' => $data['card_number'],
                    'expiry_month' => $data['expiry_month'],
                    'expiry_year' => $data['expiry_year'],
                    'cvv' => $data['cvv'],
                    'name' => $data['name_on_card']
                ],
                'method' => 'card'
            ];

            Log::info('Razorpay Card Payment Request', array_merge(
                $payload,
                ['card' => ['number' => '****' . substr($data['card_number'], -4)]]
            ));

            $response = Http::withBasicAuth($this->keyId, $this->keySecret)
                ->post("{$this->baseUrl}/payments", $payload);

            if (!$response->successful()) {
                throw new \Exception('Failed to process payment: ' . $response->body());
            }

            $responseData = $response->json();

            // Update transaction status
            $transaction = Transaction::where('reference_number', $responseData['order_id'])
                ->first();

            if ($transaction) {
                $transaction->update([
                    'status' => $responseData['status'],
                    'order_response_json' => array_merge(
                        $transaction->order_response_json ?? [],
                        ['payment' => $responseData]
                    )
                ]);
            }

            return $responseData;

        } catch (\Exception $e) {
            Log::error('Razorpay Card Payment Error: ' . $e->getMessage());
            throw $e;
        }
    }
}