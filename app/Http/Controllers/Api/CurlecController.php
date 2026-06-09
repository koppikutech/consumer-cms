<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ZeoniqController;
use App\Models\Customer;
use App\Services\ZeoniqService;
use App\Models\LocationServiceHour;
use App\Models\Cart;
use App\Models\RedeemItem;
use App\Http\Controllers\Api\AvocadoController;
use App\Http\Services\AdvocadoService;
use App\Http\Services\CurlecService;
use App\Http\Controllers\Api\RazorpayController;
use App\Models\CurlecWebhookResponse;
class CurlecController extends Controller
{
    protected $curlecService;
    protected $razorpayController;
    
    public function __construct(CurlecService $curlecService, RazorpayController $razorpayController)
    {
        $this->curlecService = $curlecService;
        $this->razorpayController = $razorpayController;
    }
    
    /**
     * Check payment status for an order
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkPaymentStatus(Request $request)
    {
        // try {
            $validated = $request->validate([
                'order_id' => 'required|string'
            ]);

            $result = $this->curlecService->checkPaymentStatus($validated['order_id']);
            
            //CHECKER
            // $paymentSignature = null;
            $is_processed = false;
            $razorpaySignature = null;
            if ($result['status'] === 200) {
                //check if transaction is captured using Transaction model
                //create signature using createPaymentSignature
                $razorpaySignature = $this->createPaymentSignature($result['order_id'], $result['payment_id']);

                $transaction = Transaction::where('order_response_id', $result['order_id'])->first();
                if ($transaction->status == 'captured') {
                    //create payment_signature
                    $is_processed = true;
                }
            }
            else{
                return response()->json([
                    'status' => 400,
                    'message' => $result['message'],
                    'errors' => $result['errors']
                ], 400);
            }

            return response()->json([
                'status' => 200,
                'message' => 'Payment Status Checked',
                'data' => [
                    'razorpay_order_id' => $result['order_id'],
                    'razorpay_payment_id' => $result['payment_id'],
                    'razorpay_signature' => $razorpaySignature,
                    'result' => $result,
                    'checkout_processed' => $is_processed,
                ]
            ], 200);
    }

    /**
     * Handle Curlec webhook
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function webhook(Request $request)
    {
        $rawPayload = $request->getContent();
        $eventId = $request->header('X-Razorpay-Event-Id');
        $eventHash = $eventId ?: hash('sha256', $rawPayload);

        Log::info('Curlec Webhook Received', [
            'headers' => $request->headers->all(),
            'payload' => $request->all(),
            'event_id' => $eventId,
            'event_hash' => $eventHash,
        ]);

        try {
            // Get the signature from header
            $signature = $request->header('X-Razorpay-Signature');
            
            // Get the raw request body
            $payload = $rawPayload;
            
            // Validate webhook signature using service
            $this->curlecService->validateWebhookSignature($signature, $payload);

            // Parse the payload
            $payload = $request->all();
            $paymentData = $payload['payload']['payment']['entity'] ?? null;
            $orderData = $payload['payload']['order']['entity'] ?? null;

            //if $payload['event'] == 'payment.failed' get the order_id from payment payload
            if ($payload['event'] == 'payment.failed') {
                $orderId = $paymentData['order_id'] ?? null;
            }
            //else if event == order.paid get the order id from order payload
            else if ($payload['event'] == 'order.paid') {
                $orderId = $orderData['id'] ?? null;
            }
            else{
                $orderId = null;
            }

            $webhookResponse = CurlecWebhookResponse::firstOrCreate(
                ['event_hash' => $eventHash],
                [
                    'entity' => $payload['entity'],
                    'account_id' => $payload['account_id'],
                    'event' => $payload['event'],
                    'contains' => $payload['contains'],
                    'payload' => $payload['payload'],
                    'payment_id' => $paymentData['id'] ?? null,
                    'order_id' => $orderId,
                    'amount' => $paymentData['amount'] ?? null,
                    'currency' => $paymentData['currency'] ?? null,
                    'status' => $paymentData['status'] ?? null,
                    'method' => $paymentData['method'] ?? null,
                    'notes' => $paymentData['notes'] ?? null
                ]
            );

            if (!$webhookResponse->wasRecentlyCreated) {
                $transaction = null;
                if (!empty($orderId)) {
                    $transaction = Transaction::where('order_response_id', $orderId)->first();
                }

                if ($transaction && $transaction->status !== 'captured') {
                    Log::warning('Webhook replay received but transaction is not captured yet, re-processing event', [
                        'event_id' => $eventId,
                        'event_hash' => $eventHash,
                        'event' => $payload['event'] ?? null,
                        'order_id' => $orderId,
                        'payment_id' => $paymentData['id'] ?? null,
                        'transaction_status' => $transaction->status,
                    ]);
                } else {
                    Log::info('Duplicate Curlec webhook ignored', [
                        'event_id' => $eventId,
                        'event_hash' => $eventHash,
                        'event' => $payload['event'] ?? null,
                        'order_id' => $orderId,
                        'payment_id' => $paymentData['id'] ?? null,
                        'transaction_status' => $transaction->status ?? null,
                    ]);

                    return response()->json([
                        'status' => 200,
                        'message' => 'Duplicate webhook ignored'
                    ]);
                }
            }

            //if event is order.paid, then proceed the razorpayController verifyPayment here
            if ($payload['event'] == 'order.paid') {
                //razorpay_order_id
                //razorpay_payment_id
                //razorpay_signature
                //pass these 3 parameters to razorpayController verifyPayment here
                $razorpayOrderId = $orderData['id'] ?? null;
                $razorpayPaymentId = $paymentData['id'] ?? null;

                if (($paymentData['status'] ?? null) !== 'captured') {
                    Log::info('Ignoring order.paid webhook because payment status is not captured', [
                        'event_id' => $eventId,
                        'order_id' => $razorpayOrderId,
                        'payment_id' => $razorpayPaymentId,
                        'payment_status' => $paymentData['status'] ?? null,
                    ]);
                    return response()->json([
                        'status' => 200,
                        'message' => 'Webhook acknowledged (payment not captured yet)'
                    ]);
                }

                return $this->razorpayController->verifyCapturedPaymentFromWebhook($paymentData);
            }

            return response()->json([
                'status' => 200,
                'message' => 'Webhook received and saved successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Curlec Webhook Error: ' . $e->getMessage());
            return response()->json([
                'status' => 400,
                'message' => 'Error processing webhook',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    private function createPaymentSignature($orderId, $paymentId)
    {
        //create payment_signature
        $paymentSignature = $this->curlecService->createPaymentSignature($orderId, $paymentId);
        return $paymentSignature;
    }
} 