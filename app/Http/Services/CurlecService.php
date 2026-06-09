<?php

namespace App\Http\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\CurlecWebhookResponse;

class CurlecService
{
    protected $baseUrl;
    protected $keyId;
    protected $keySecret;
    protected $environment;

    public function __construct()
    {
        $this->baseUrl = config('services.curlec.base_url');
        $this->keyId = config('services.curlec.key_id');
        $this->keySecret = config('services.curlec.key_secret');
        $this->environment = config('services.curlec.environment', 'sandbox');
    }
    
    public function checkPaymentStatus($orderId)
    {
        try {
            // First check our local database for the payment details
            $webhookResponse = CurlecWebhookResponse::where('order_id', $orderId)
                ->latest()
                ->first();

            if ($webhookResponse) {
                return [
                    'status' => 200,
                    'has_payment' => true,
                    'order_id' => $orderId,
                    'is_fallback' => false,
                    'payment_id' => $webhookResponse->payment_id,
                    'payment_data' => [
                        'id' => $webhookResponse->payment_id,
                        'amount' => $webhookResponse->amount,
                        'currency' => $webhookResponse->currency,
                        'status' => $webhookResponse->status,
                        'method' => $webhookResponse->method,
                        'notes' => $webhookResponse->notes,
                        'created_at' => $webhookResponse->created_at->timestamp
                    ],
                ];
            }

            // If not found in local database, fallback to API call
            $paymentResponse = Http::withBasicAuth($this->keyId, $this->keySecret)
                ->get("{$this->baseUrl}/orders/{$orderId}/payments");

            if (!$paymentResponse->successful()) {
               Log::error('Curlec Payment Status Check Failed: ' . $paymentResponse->body());
               
                return [
                    'status' => 400,
                    'message' => 'Payment Status Check Failed',
                    'errors' => $paymentResponse->body()
                ];
            }

            $paymentData = $paymentResponse->json();
            
            // If we have payments, get the latest one
            if (!empty($paymentData['items'])) {
                $payment = $paymentData['items'][0];
                return [
                    'status' => 200,
                    'has_payment' => true,
                    'order_id' => $orderId,
                    'is_fallback' => true,
                    'payment_id' => $payment['id'],
                    'payment_data' => $payment
                ];
            }

            return [
                'status' => 400,
                'message' => 'Payment not found',
                'errors' => "Payment ID not found on order ID: ".$orderId
            ];

        } catch (\Exception $e) {
            Log::error('Curlec Payment Status Check Failed: ' . $e->getMessage());
            return [
                'status' => 400,
                'message' => 'Payment Status Check Failed',
                'errors' => $e->getMessage()
            ];
        }
    }

    public function createPaymentSignature($orderId, $paymentId)
    {
        //create payment_signature
        // Verify signature
        $generatedSignature = hash_hmac('sha256', 
            $orderId . '|' . $paymentId, 
            $this->keySecret
        );

        return $generatedSignature;
    }

    public function validateWebhookSignature($signature, $payload)
    {
        if (!$signature) {
            throw new \Exception('Missing X-Razorpay-Signature header');
        }

        // Calculate expected signature
        $expectedSignature = hash_hmac('sha256', $payload, $this->keySecret);

        // Validate signature
        if (!hash_equals($expectedSignature, $signature)) {
            throw new \Exception('Invalid webhook signature');
        }

        return true;
    }
} 