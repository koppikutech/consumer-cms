<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Services\RazorpayService;
use App\Http\Services\AdvocadoService;
use App\Services\ZeoniqService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Customer;
use App\Models\Transaction;
use App\Http\Controllers\Api\AvocadoController;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\ZeoniqController;
use App\Models\Cart;
use App\Models\RedeemItem;
use App\Models\LocationServiceHour;
use App\Models\ZDiscount;
use App\Models\AdvocadoVouchers;
use App\Models\ZQVoucherRedemption;
use App\Models\Order;
use App\Http\Controllers\ZeoniqDiscountController;
use App\Http\Controllers\CartController;
use App\Models\Location;
use App\Jobs\VerifyRazorpayPayment;

class RazorpayController extends Controller
{
    protected $razorpayService;

    public function __construct(RazorpayService $razorpayService)
    {
        $this->razorpayService = $razorpayService;
    }

    public function createOrder(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:1',
                'currency' => 'sometimes|string|in:INR,MYR',
                'customer_name' => 'sometimes|string',
                'customer_email' => 'sometimes|email',
                'customer_phone' => 'required|string',
                'notes' => 'sometimes|array',
                'room_service_spot_id' => 'sometimes|nullable|exists:room_service_spots,id',
                'room_service_time'    => 'sometimes|nullable|date_format:Y-m-d H:i:s',
            ]);

            $mobile_no = substr($validated['customer_phone'], 3);
            Log::info('Processing order for mobile number: ' . $mobile_no);
            
            $get_customer = Customer::where('mobile_no', $mobile_no)->first();
            
            $currentOutletId = $get_customer->current_loc_code;
            $location = Location::where('loc_code', $currentOutletId)->first();
            $service_status = $location->getServiceStatus();
            $service_hours['Status'] = $service_status['status'];

            if($service_status['status'] == 'Closed') {
                return response()->json([
                    'error' => 'The outlet is currently closed',
                ], 400);
            }

            // Get cart items for processing
            $get_cart = Cart::with('modifiers')
                ->where('user_id', $get_customer->id)
                ->where('item_unavailable', 0)
                ->where('deleted_at', null)
                ->get();

            if ($get_cart->isEmpty()) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Cart is empty',
                ], 400);
            }

            // Process cart with large discount calculation using ZeoniqController
            $zeoniqController = new ZeoniqController(new ZeoniqService(), new LocationServiceHour());
            $orderData = $zeoniqController->largeDiscountCartProcessing($get_cart);
            $validated['amount'] = $orderData['orderTotal'] * 100; // Convert to cents for Razorpay

            $validated['currency'] = $validated['currency'] ?? 'MYR';
            $result = $this->razorpayService->createOrder($validated);

            //create a try catch here
            try {
                $is_item_unavailable = false;
                $item_name = '';
                //check cart if there is item that is item_unavailable == 1, then return that says ("there is an item that is unavailable")
                foreach($get_cart as $item) {
                    if($item->item_unavailable == 1) {
                        $is_item_unavailable = true;
                        //item can be more than 1, so we need to list all the item name
                        $item_name .= '*'.$item->item_title . "\n"; 
                    }
                }

                if($is_item_unavailable) {
                    return response()->json([
                        'status' => 400,
                        //list the item name in the message with new line
                        'message' => 'Item not available, please remove to continue.' . "\n\n" . '' . $item_name,
                    ], 400);
                }
                //stop the loop
            } catch (\Exception $e) {
                //log the error
                Log::error('catch 1 Error creating order: ' . $e->getMessage());
                //continue the process
            }

            return response()->json([
                'status' => 200,
                'message' => 'Order created successfully',
                'data' => $result
            ], 200);

        } catch (\Exception $e) {
            Log::error('catch 2 Error creating order: ' . $e->getMessage());
            return response()->json([
                'status' => 400,
                'message' => 'Order Creation Failed',
                'errors' => $e->getMessage()
            ], 400);
        }
    }

    public function verifyPayment(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'razorpay_order_id' => 'required|string',
                'razorpay_payment_id' => 'required|string',
                'razorpay_signature' => 'required|string'
            ]);

            $result = $this->razorpayService->verifyPayment($validated);
            return $this->dispatchVerifiedPayment($validated, $result);

        } catch (\Exception $e) {
            Log::info('Advocado Error checking..');
            Log::info($e->getMessage());

            return response()->json([
                'status' => 400,
                'message' => 'Payment Verification Failed',
                'errors' => $e->getMessage()
            ], 400);
        }
    }

    public function verifyCapturedPaymentFromWebhook(array $paymentData): JsonResponse
    {
        $result = [
            'id' => $paymentData['id'] ?? null,
            'order_id' => $paymentData['order_id'] ?? null,
            'amount' => $paymentData['amount'] ?? 0,
            'currency' => $paymentData['currency'] ?? 'MYR',
            'method' => $paymentData['method'] ?? null,
            'card' => $paymentData['card'] ?? [],
            'contact' => $paymentData['contact'] ?? null,
            'email' => $paymentData['email'] ?? null,
            'status' => $paymentData['status'] ?? null,
            'notes' => $paymentData['notes'] ?? [],
        ];

        if (empty($result['id']) || empty($result['order_id'])) {
            return response()->json([
                'status' => 400,
                'message' => 'Invalid webhook payment payload',
            ], 400);
        }

        $validated = [
            'razorpay_order_id' => $result['order_id'],
            'razorpay_payment_id' => $result['id'],
            'razorpay_signature' => 'trusted-webhook',
        ];

        Log::info('Processing trusted webhook payment payload', [
            'order_id' => $result['order_id'],
            'payment_id' => $result['id'],
            'source' => 'curlec_webhook',
        ]);

        return $this->dispatchVerifiedPayment($validated, $result);
    }

    private function dispatchVerifiedPayment(array $validated, array $result): JsonResponse
    {
        $verificationContext = [
            'order_id' => $result['order_id'] ?? null,
            'payment_id' => $result['id'] ?? null,
            'source' => (($validated['razorpay_signature'] ?? null) === 'trusted-webhook') ? 'curlec_webhook' : 'client_verify',
        ];

        Log::info('Payment verification payload accepted', array_merge($verificationContext, [
            'payment_status' => $result['status'] ?? null,
            'amount' => $result['amount'] ?? null,
        ]));

        $dispatchAllowed = DB::transaction(function () use ($result) {
            $transaction = Transaction::where('order_response_id', $result['order_id'])
                ->lockForUpdate()
                ->first();

            $outcome = [
                'allowed' => false,
                'status' => 400,
                'message' => 'Transaction not found',
                'decision' => 'skip',
                'reason' => 'transaction_not_found',
                'transaction_id' => null,
            ];

            if (!$transaction) {
                return $outcome;
            }

            $outcome['transaction_id'] = $transaction->id;

            if ($transaction->status === 'captured') {
                $existingOrder = Order::where('razorpay_ref_id', $result['id'])->first();
                if (!$existingOrder) {
                    $transaction->update([
                        'status' => 'processing',
                        'payment_response_id' => $result['id'],
                        'payment_response_json' => $result,
                    ]);

                    $outcome = [
                        'allowed' => true,
                        'status' => 200,
                        'message' => 'Recovered captured payment for missing order fulfillment',
                        'transaction_id' => $transaction->id,
                        'decision' => 'dispatch',
                        'reason' => 'captured_without_order_recovered',
                    ];
                } else {
                    $outcome = [
                        'allowed' => false,
                        'status' => 200,
                        'message' => 'Payment already captured',
                        'transaction_id' => $transaction->id,
                        'decision' => 'skip',
                        'reason' => 'already_captured_with_order',
                    ];
                }
            } elseif (
                $transaction->status === 'processing' &&
                $transaction->payment_response_id &&
                $transaction->payment_response_id === $result['id']
            ) {
                $outcome = [
                    'allowed' => false,
                    'status' => 200,
                    'message' => 'Payment verification already in progress',
                    'transaction_id' => $transaction->id,
                    'decision' => 'skip',
                    'reason' => 'already_processing_same_payment',
                ];
            } else {
                $transaction->update([
                    'payment_response_id' => $result['id'],
                    'payment_response_json' => $result,
                ]);

                $outcome = [
                    'allowed' => true,
                    'status' => 200,
                    'message' => 'Payment verification initiated',
                    'transaction_id' => $transaction->id,
                    'decision' => 'dispatch',
                    'reason' => 'verification_initiated',
                ];
            }

            return $outcome;
        });

        if (!$dispatchAllowed['allowed']) {
            Log::info('Payment verification dispatch skipped', array_merge($verificationContext, [
                'transaction_id' => $dispatchAllowed['transaction_id'] ?? null,
                'decision' => $dispatchAllowed['decision'] ?? 'skip',
                'reason' => $dispatchAllowed['reason'] ?? 'unknown',
                'status_code' => $dispatchAllowed['status'] ?? null,
            ]));

            return response()->json([
                'status' => $dispatchAllowed['status'],
                'message' => $dispatchAllowed['message'],
            ], $dispatchAllowed['status']);
        }

        Log::info('About to dispatch payment verification job', array_merge($verificationContext, [
            'queue_connection' => config('queue.default'),
            'transaction_id' => $dispatchAllowed['transaction_id'] ?? null,
            'decision' => $dispatchAllowed['decision'] ?? 'dispatch',
            'reason' => $dispatchAllowed['reason'] ?? 'unknown',
        ]));

        VerifyRazorpayPayment::dispatch($validated, $result);

        Log::info('Payment verification job dispatched', array_merge($verificationContext, [
            'transaction_id' => $dispatchAllowed['transaction_id'] ?? null,
        ]));

        return response()->json([
            'status' => 200,
            'message' => $dispatchAllowed['message'],
            'data' => $result
        ], 200);
    }
    
    public function processCardPayment(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'order_id' => 'required|string',
                'card_number' => 'required|string|size:16',
                'expiry_month' => 'required|string|size:2',
                'expiry_year' => 'required|string|size:2',
                'cvv' => 'required|string|size:3',
                'name_on_card' => 'required|string'
            ]);

            $result = $this->razorpayService->processCardPayment($validated);

            return response()->json([
                'status' => 200,
                'message' => 'Payment processed successfully',
                'data' => $result
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 400,
                'message' => 'Payment Processing Failed',
                'errors' => $e->getMessage()
            ], 400);
        }
    }

    public function processAvocadoRewards($result, $customer, $amount, $orderRefId, $get_cart, $get_cart_discount, $get_cart_discount_itemized) {
        

        if(config('app.env') == 'production') {
            // $outletID = 'b48c4c7d-9b36-47cb-a658-5455e1e47bc5';//Koppiku Plaza Mont Kiara Outlet prod
            $campaignID = 'e35634f8-ca46-4392-a3bf-d5404fef68c9';//loyalty prod
        } else {
            // $outletID = 'f838ad95-c6c6-42c4-b382-bf152cd47fa7';//Koppiku Demo Outlet staging
            $campaignID = '69045ba2-f310-40cd-a110-a665a956b16e';//loyalty staging
        }
        
        
        // $campaignID = '69045ba2-f310-40cd-a110-a665a956b16e';//loyalty staging
        // $campaignID = 'e35634f8-ca46-4392-a3bf-d5404fef68c9';//loyalty prod

        // Prepare sales details from notes
        $salesDetails = [];
        $transactionsRedemption = [];
        // foreach ($result['notes'] as $note) {
        //     if (is_array($note)) { // Ensure that the note is an array
        //         $salesDetails[] = [
        //             'categoryCode' => $note['product_name'], // Use product name as category code
        //             'itemCode' => $note['product_name'], // Use product name as item code
        //             'description' => $note['product_name'], // Assuming product name is in notes
        //             'qty' => $note['quantity'],
        //             'price' => $note['unit_price'] / 100, // Use unit price from notes
        //             'discountedPrice' => '0',
        //             'method' => $note['payment_method'], // Use payment method from notes
        //         ];
        //     }
        // }

        // Convert sales details to JSON
        $salesDetailsJson = json_encode($salesDetails);

        //check cart
        Log::info($get_cart);
        Log::info('customer id: ' . @$customer->id);

        if($get_cart->count() > 0) {
            //loop get_redeem_id
            foreach($get_cart as $redeem_id) {

            //get redeem value in redeem model
            $redeem_value = RedeemItem::where('redeem_id', $redeem_id->redeem_id)
            ->where('customer_id', $customer->id)
            ->first();

            Log::info($redeem_value);
            Log::info('redeem_id: ' . @$redeem_id->redeem_id);
            Log::info('customer_id: ' . @$customer->id);
            //validation
            if(isset($redeem_value)) {
                //create transactionsRedemption json
                $transactionsRedemption[] = [
                    'campaignId' => $campaignID,
                    'optionId' => $redeem_id->redeem_id,
                    'campaignType' => 'loyalty',
                    "isSend" => true
                    ];
                }
            }
        }

        Log::info('transactionsRedemption', $transactionsRedemption);
        
        //if $amount == 0, then transactionsTopup is []
        $transactionsTopup = [];
        if($amount != 0) {
            $transactionsTopup[] = [
                'campaignId' => $campaignID, // ID need to specify clearly
                'optionId' => null,
                'campaignType' => 'loyalty', // loyalty == live
                'spendingAmount' => $amount / 100,
            ];
        }

        $voucher_code = '';
        //check if $get_cart_discount is not empty
        if($get_cart_discount->count() > 0) {
            //loop get_cart_discount 
            foreach($get_cart_discount as $discount_id) {
                //check if has discount_code from $discount_id
                if($discount_id->discount_code != null) {
                    $voucher_code = $discount_id->discount_code;
                    Log::info($voucher_code);

                    //break foreach
                    break;
                }
            }

            if($voucher_code != '') {

                $z_discount = ZDiscount::where('disc_code', $voucher_code)->first();

                if($z_discount) {

                    $advocadoVoucher = AdvocadoVouchers::where('zdiscount_id', $z_discount->id)->first();
                    
                    if($advocadoVoucher && $customer->advocado_active_voucher_id == $advocadoVoucher->campaign_id) {
                        $get_id = $advocadoVoucher->campaign_id;
                        $get_optionId = $advocadoVoucher->top_up;
                        
                        $isValid = true;
                        
                        // Instead of throwing exceptions, set a flag
                        if (is_string($get_optionId)) {
                            $get_optionId = json_decode($get_optionId, true);
                        } elseif (!is_array($get_optionId)) {
                            Log::error('Invalid top_up format for voucher: ' . $voucher_code);
                            $isValid = false;
                        }
            
                        if ($isValid && !empty($get_optionId) && isset($get_optionId[0]['id'])) {
                            $get_optionId = $get_optionId[0]['id'];
                            
                            $transactionsRedemption[] = [
                                'campaignId' => $get_id,
                                // 'optionId' => $get_optionId,
                                'value' => 1,
                                'campaignType' => 'voucher',
                                "isSend" => true
                            ];
            
                            //remove advocado_active_voucher_id
                            $customer->advocado_active_voucher_id = null;
                            $customer->save();
                        } else {
                            Log::error('Invalid top_up structure for voucher: ' . $voucher_code);
                        }
                    }
                }
            }
        }
        
        //check if $get_cart_discount_itemized is not empty
        if($get_cart_discount_itemized->count() > 0) {
            // Track unique vouchers to handle multiple different itemized vouchers
            $processedVouchers = [];
            
            //loop get_cart_discount_itemized 
            foreach($get_cart_discount_itemized as $discount_id) {
                //check if has discount_code from $discount_id
                if($discount_id->item_discount_code != null) {
                    $itemized_voucher_code = $discount_id->item_discount_code;
                    
                    // Skip if we've already processed this voucher code
                    if (isset($processedVouchers[$itemized_voucher_code])) {
                        continue;
                    }
                    
                    Log::info('Processing itemized voucher: ' . $itemized_voucher_code);

                    $z_discount = ZDiscount::where('disc_code', $itemized_voucher_code)->first();

                    if($z_discount && $z_discount->zq_vouchers) {
                        $advocadoVoucher = AdvocadoVouchers::where('zdiscount_id', $z_discount->id)->first();
                        
                        if($advocadoVoucher) {
                            $get_id = $advocadoVoucher->campaign_id;
                            $get_optionId = $advocadoVoucher->top_up;
                            
                            $isValid = true;
                            
                            // Instead of throwing exceptions, set a flag
                            if (is_string($get_optionId)) {
                                $get_optionId = json_decode($get_optionId, true);
                            } elseif (!is_array($get_optionId)) {
                                Log::error('Invalid top_up format for itemized voucher: ' . $itemized_voucher_code);
                                $isValid = false;
                            }
                
                            if ($isValid && !empty($get_optionId) && isset($get_optionId[0]['id'])) {
                                $get_optionId = $get_optionId[0]['id'];
                                
                                $voucher_id = $z_discount->zq_vouchers->id;
                                
                                // Try to get the order_id from orderRefId
                                $order = null;
                                $orderId = null;
                                if ($orderRefId) {
                                    $order = \App\Models\Order::where('order_ref_id', $orderRefId)->first();
                                    if ($order) {
                                        $orderId = $order->id;
                                    }
                                }
                                
                                // Count redemptions only if order_id is available
                                // If order not found, use count = 1 as safe fallback to prevent overcounting
                                if ($orderId) {
                                    // Count redemptions for this specific order
                                    $count = ZQVoucherRedemption::where('customer_id', $customer->id)
                                        ->where('voucher_id', $voucher_id)
                                        ->where('order_id', $orderId)
                                        ->whereIn('status', ['redeemed', 'confirmed'])
                                        ->count();
                                } else {
                                    // Order not found - use safe default of 1 to prevent overcounting
                                    $count = 1;
                                    Log::warning('Order not found for itemized voucher redemption count', [
                                        'voucher_code' => $itemized_voucher_code,
                                        'order_ref_id' => $orderRefId,
                                        'fallback_count' => 1
                                    ]);
                                }

                                Log::info('Itemized voucher redemption count', [
                                    'voucher_code' => $itemized_voucher_code,
                                    'voucher_id' => $voucher_id,
                                    'customer_id' => $customer->id,
                                    'order_id' => $orderId,
                                    'order_ref_id' => $orderRefId,
                                    'redemption_count' => $count,
                                    'count_scope' => $orderId ? 'this_order' : 'fallback_default'
                                ]);

                                $transactionsRedemption[] = [
                                    'campaignId' => $get_id,
                                    // 'optionId' => $get_optionId,
                                    'value' => $count,
                                    'campaignType' => 'voucher',
                                    "isSend" => true
                                ];
                
                                // Mark this voucher as processed
                                $processedVouchers[$itemized_voucher_code] = true;
                            } else {
                                Log::error('Invalid top_up structure for itemized voucher: ' . $itemized_voucher_code);
                            }
                        } else {
                            Log::warning('AdvocadoVoucher not found for itemized voucher: ' . $itemized_voucher_code);
                        }
                    } else {
                        Log::warning('ZDiscount or ZQVoucher not found for itemized voucher code: ' . $itemized_voucher_code);
                    }
                }
            }
            
            //remove advocado_active_voucher_id if any itemized vouchers were processed
            if (!empty($processedVouchers) && $customer->advocado_active_voucher_id) {
                $customer->advocado_active_voucher_id = null;
                $customer->save();
            }
        }

        //get outlet id from location use the function getLocationsByCampaignId from avocado controller
        $avocadoController = new AvocadoController(new AdvocadoService());
        $outletID = $avocadoController->getLocationsByCampaignId($campaignID, ['token' => $avocadoController->generateToken()], @$customer->currentLocation->name);

        // Prepare data for Avocado API
        $data = [
            'customerId' => $customer->crm_id,
            'outletId' => $outletID, // ID need to specify clearly
            'cashierName' => 'Koppiku Cashier', // Static value or fetch from request
            'pin' => '8888', // Provide appropriate pin if needed
            'receiptNo' => $result['id'], // Provide appropriate receipt number if needed
            'salesDateTime' => now()->toISOString(), // Current timestamp
            'total' => $amount / 100, // Send true amount
            //'cardNo' => @$result['card']['last4'], // Provide appropriate card number if needed
            'cardNo' => $result['method'] == 'card' ? $result['card']['last4'] : '',
            'transactionsTopup' => json_encode($transactionsTopup),
            'transactionsRedemption' => json_encode($transactionsRedemption),
            'salesDetails' => $salesDetailsJson,
            'transactionsOffer' => json_encode([]), // Assuming no offers
            'terminalName' => 'Koppiku APP', // Static value
        ];

        Log::info('Send to Avocado reward processing', $data);

        // Create a new Request object with the prepared data
        $avocadoRequest = new Request($data);
        // Instantiate AvocadoController and call the topUpMulticommit method
        $avocadoController = new AvocadoController(new AdvocadoService()); // Make sure to pass the required service
        return $avocadoController->topUpMulticommit($avocadoRequest,$orderRefId);
        
    }

    public function processZeoniqSubmitOrder(
        $customer,
        $paymentId,
        $razorpayOrderId = null,
        $roomServiceSpotId = null,
        $roomServiceTime = null
    ) {
        $existingOrder = \App\Models\Order::where('razorpay_ref_id', $paymentId)->first();
        if ($existingOrder) {
            Log::info('Skipping Zeoniq submit because order already exists for payment', [
                'payment_id' => $paymentId,
                'order_ref_id' => $existingOrder->order_ref_id,
                'order_id' => $existingOrder->id,
            ]);
            return $existingOrder->order_ref_id;
        }

        // Generate payment-bound reference ID to ensure retries are deterministic
        $orderRefId = $this->generatePaymentBoundOrderRefId($customer, $paymentId, $razorpayOrderId);
        
        // Prepare order data
        $data = [
            "user_id" => (string)$customer->id,  // Convert to string
            "OrderRefId" => $orderRefId,
            "RazorpayRefId" => $paymentId,
            "LocCode" => config('app.env') == 'production' ? $customer->current_loc_code : "HQ",
            "OrderTypeCode" => "P",
            "SalesMode" => "S",
            "StatusFlag" => "Open",
            "OrderTime" => now()->setTimezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i'),
            "ReqTime" => $roomServiceTime
                ? \Carbon\Carbon::parse($roomServiceTime)->setTimezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i')
                : now()->addMinutes(10)->setTimezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i'),
            "RoomServiceSpotId" => $roomServiceSpotId,
            "Customer" => [
                "CustName" => $customer->first_name ?? '' . ' ' . $customer->last_name ?? '',
                "MobileNo" => $customer->mobile_no ?? '',
                "Email" => $customer->email ?? '',
                "Address1" => $customer->address1 ?? '',
                "Address2" => $customer->address2 ?? '',
                "AddCity" => $customer->city ?? '',
                "AddPostal" => $customer->postal_code ?? '',
                "CountryCode" => 'MY',
                "StateCode" => $customer->state_code ?? ''
            ],
            "Remarks" => ""
        ];

        Log::info('Zeoniq Submit Order data..', $data);

        // Create a new Request object with the prepared data
        $zeoniqRequest = new Request($data);
        
        // Instantiate ZeoniqController and call the submitOrder method
        $zeoniqController = new ZeoniqController(new ZeoniqService(), new LocationServiceHour());
        $zeoniqResponse = $zeoniqController->submitOrder($zeoniqRequest);

        $responseData = $zeoniqResponse->original ?? [];

        // Log the actual response structure for debugging
        Log::info('Zeoniq response structure:', $responseData);

        // Check if the response indicates success
        if (
            !isset($responseData['status']) || 
            $responseData['status'] !== 'success' ||
            !isset($responseData['data'])
        ) {
            Log::error('Zeoniq order failed: ' . json_encode($responseData));

            return response()->json([
                'status' => 400,
                'message' => 'Zeoniq order submission failed',
                'errors' => $responseData['error'] ?? $responseData['Message'] ?? 'Unknown error from Zeoniq'
            ], 400);
        }
        
        // Find the order that was just created and update it with the reference IDs
        $order = \App\Models\Order::where('order_ref_id', $orderRefId)->first();
        if ($order) {
            $order->razorpay_ref_id = $paymentId;
            
            // Extract the actual Zeoniq ID from the response
            $zeoniqId = null;
            if (isset($responseData['data'])) {
                $zeoniqData = $responseData['data'];
                
                // Log the Zeoniq data structure to see what fields are available
                Log::info('Zeoniq data structure:', $zeoniqData);
                
                // Try different possible field names for the Zeoniq ID
                $zeoniqId = $zeoniqData['OrderNo'] ?? 
                           $zeoniqData['order_no'] ?? 
                           $zeoniqData['id'] ?? 
                           $zeoniqData['order_id'] ?? 
                           $zeoniqData['OrderId'] ?? 
                           $orderRefId; // Fallback to our reference ID
            }
            
            $order->zeoniq_ref_id = $zeoniqId;
            $order->save();
            
            Log::info('Updated order with Zeoniq ID:', [
                'order_id' => $order->id,
                'zeoniq_ref_id' => $zeoniqId,
                'razorpay_ref_id' => $paymentId
            ]);
        }

        return $orderRefId;
    }

    /**
     * Generate a unique order reference ID
     */
    private function generatePaymentBoundOrderRefId($customer, $paymentId, $razorpayOrderId = null) {
        $cleanLocCode = str_replace('-', '', $customer->current_loc_code);
        $seed = implode('|', [
            (string) $customer->id,
            (string) $paymentId,
            (string) ($razorpayOrderId ?? ''),
        ]);

        $hashValue = sprintf('%u', crc32($seed));
        $orderRefId = generateOrderRefId($hashValue) . $cleanLocCode;

        $existingOrder = \App\Models\Order::where('order_ref_id', $orderRefId)->first();
        if (!$existingOrder || $existingOrder->razorpay_ref_id === $paymentId) {
            return $orderRefId;
        }

        Log::warning('Payment-bound order ref collision detected, falling back to random generator', [
            'candidate_order_ref_id' => $orderRefId,
            'existing_order_id' => $existingOrder->id,
            'existing_payment_id' => $existingOrder->razorpay_ref_id,
            'incoming_payment_id' => $paymentId,
        ]);

        return $this->generateUniqueOrderRefId($customer);
    }

    private function generateUniqueOrderRefId($customer) {
        $maxAttempts = 10;
        $attempt = 0;
        
        do {
            $attempt++;
            
            // Generate timestamp with microseconds for better uniqueness
            $timestamp = microtime(true);
            $dateTime = date('YmdHis', (int)$timestamp);
            $microseconds = sprintf('%06d', ($timestamp - (int)$timestamp) * 1000000);
            
            // Create a unique string and use hash for better uniqueness
            $uniqueString = $dateTime . $microseconds . $customer->id . $attempt . mt_rand(100, 999);
            $hashValue = crc32($uniqueString);
            
            // Remove hyphens from current_loc_code
            $cleanLocCode = str_replace('-', '', $customer->current_loc_code);
            
            // Generate base order reference ID using hash
            $orderRefId = generateOrderRefId($hashValue);
            
            // Append location code to make it more identifiable
            $orderRefId = $orderRefId . $cleanLocCode;
            
            // Check if it already exists
            $exists = \App\Models\Order::where('order_ref_id', $orderRefId)->exists();
            
            if (!$exists) {
                Log::info('Successfully generated unique order ref ID: ' . $orderRefId);
                return $orderRefId;
            }
            
            Log::warning('Order ref ID already exists: ' . $orderRefId);
            
            // If we've tried too many times, throw an exception
            if ($attempt >= $maxAttempts) {
                throw new \Exception('Unable to generate unique order reference ID after ' . $maxAttempts . ' attempts');
            }
            
            // Small delay to ensure different timestamps
            usleep(1000); // 1ms delay
            
        } while (true);
    }

    public function createFreeOrder(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'customer_id' => 'required|exists:customers,id',
                'customer_name' => 'sometimes|string',
                'customer_email' => 'sometimes|email',
                'customer_phone' => 'sometimes|string',
                // 'notes' => 'sometimes|array',
                // 'redeem_id' => 'required|string'
                'room_service_spot_id' => 'sometimes|nullable|exists:room_service_spots,id',
                'room_service_time'    => 'sometimes|nullable|date_format:Y-m-d H:i:s',
            ]);


            // Get the customer
            $customer = Customer::findOrFail($validated['customer_id']);
            if (!$customer) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Customer not found',
                ], 400);
            }

            // Get cart items for processing
            $get_cart = Cart::with('modifiers')
            ->where('user_id', $customer->id)
            ->where('deleted_at', null)
            ->get();

            $get_cart_discount = Cart::where('user_id', $customer->id)
            ->where('voucher_id', '!=', null)
            ->get();

            $get_cart_discount_itemized = Cart::where('user_id', $customer->id)
            ->where('item_voucher_id', '!=', null)
            ->get();

            // //get redeem id from cart
            // $redeem_id = $get_cart->first()->redeem_id;

            // // Verify the redeem item exists and belongs to this customer
            // $redeemItem = RedeemItem::where('redeem_id', $redeem_id)
            //     ->where('customer_id', $customer->id)
            //     ->first();

            // if (!$redeemItem) {
            //     return response()->json([
            //         'status' => 400,
            //         'message' => 'Redeem item not found or does not belong to this customer',
            //     ], 400);
            // }

            // if ($redeemItem->is_used) {
            //     return response()->json([
            //         'status' => 400,
            //         'message' => 'This redeem item has already been used',
            //     ], 400);
            // }

            // Generate unique reference and transaction ID
            $referenceNumber = 'FREE-' . time() . '-' . $customer->id;
            $transactionId = uniqid('free_');

            // Create transaction record directly with completed status
            $transaction = Transaction::create([
                'reference_number' => $referenceNumber,
                'amount' => 0, // Free order
                'customer_name' => $validated['customer_name'] ?? $customer->first_name . ' ' . $customer->last_name,
                'customer_email' => $validated['customer_email'] ?? $customer->email,
                'customer_phone' => $validated['customer_phone'] ?? $customer->mobile_no,
                'status' => 'captured', // Mark as completed immediately
                'order_response_id' => $referenceNumber,
                'payment_response_id' => $transactionId,
                'order_response_json' => [
                    'id' => $referenceNumber,
                    'notes' => [],
                    'amount' => 0,
                    'currency' => 'MYR',
                    'contact' => $customer->mobile_no,
                    'card' => ['last4' => '0000'] // Placeholder for free transactions
                ],
                'payment_response_json' => [
                    'id' => $transactionId,
                    'order_id' => $referenceNumber,
                    'amount' => 0,
                    'method' => 'redeem',
                    'status' => 'captured',
                    'contact' => $customer->mobile_no,
                    'card' => ['last4' => '0000'] // Placeholder for free transactions
                ]
            ]);

            // Add redeem item to cart for processing
            // $cart = new Cart();
            // $cart->user_id = $customer->id;
            // $cart->item_type = 'redeem';
            // $cart->redeem_id = $validated['redeem_id'];
            // $cart->save();

          

            // Process Zeoniq order
            Log::info('Processing Zeoniq Submit Order for Free Order..');
            $zeoniqResponse_orderRefId = $this->processZeoniqSubmitOrder(
                $customer,
                $transactionId,
                null,
                $validated['room_service_spot_id'] ?? null,
                $validated['room_service_time'] ?? null
            );
            Log::info('Zeoniq Response for Free Order..');
            Log::info($zeoniqResponse_orderRefId);
            Log::info($transaction);
            // Process Advocado rewards
            $avocadoResponse = $this->processAvocadoRewards(
                $transaction->payment_response_json, 
                $customer, 
                0, // Amount is 0
                $zeoniqResponse_orderRefId,
                $get_cart,
                $get_cart_discount,
                $get_cart_discount_itemized
            );

            // Mark redeem item as used
            // $redeemItem->is_used = true;
            // $redeemItem->save();

            // Clean up cart after processing
            Cart::where('user_id', $customer->id)->delete();

            return response()->json([
                'status' => 200,
                'message' => 'Free order processed successfully',
                'data' => [
                    'transaction_id' => $transactionId,
                    'reference_number' => $referenceNumber,
                    'customer' => $customer->only(['id', 'first_name', 'last_name', 'email', 'mobile_no']),
                    // 'redeem_item' => $redeemItem,
                    'zeoniq_order_ref' => $zeoniqResponse_orderRefId,
                    'avocado_response' => $avocadoResponse
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Free Order Processing Failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'status' => 400,
                'message' => 'Free Order Processing Failed',
                'errors' => $e->getMessage()
            ], 400);
        }
    }
}