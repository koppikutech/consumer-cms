<?php

namespace App\Http\Controllers;

use App\Models\ZDiscount;
use App\Models\ZQVoucher;
use App\Models\ZQVoucherRedemption;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Modifier;
use App\Models\Location;
use App\Models\MenuItem;
use App\Models\ProductItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Traits\HandlesPrices;
use App\Http\Controllers\Api\AvocadoController;
use App\Http\Services\AdvocadoService;

class ZeoniqDiscountController extends Controller
{
    use HandlesPrices;
    protected $forcedMaxDiscountCap = false;

    private function logZeoniqPerf(string $phase, array $context = []): void
    {
        Log::debug('zeoniq.perf', array_merge([
            'phase' => $phase,
            'memory_mb' => round(memory_get_usage(true) / 1048576, 2),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
        ], $context));
    }
    
    /**
     * Redeem a discount code for a specific cart item
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function itemized_redeem(Request $request)
    {
        \Log::info('itemized_redeem', $request->all());

        // Validate the request
        $validated = $request->validate([
            'customer_id' => 'required',
            'discount_code' => 'required',
            'cart_item_id' => 'required',
        ]);
        
        // Check if cart item exists and belongs to the customer
        $cartItem = Cart::where('id', $validated['cart_item_id'])
            ->where('user_id', $validated['customer_id'])
            ->first();
            
        if (!$cartItem) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cart item not found or does not belong to you.',
                'error_code' => 'cart_item_not_found'
            ], 404);
        }

        // Check if discount is already applied to this specific item
        if ($cartItem->item_discount_code == $validated['discount_code']) {
            return response()->json([
                'status' => 'success',
                'message' => 'Discount already applied to this item',
                'data' => [
                    'cart_item_id' => $validated['cart_item_id'],
                    'discount_code' => $validated['discount_code']
                ]
            ], 200);
        }

        // Use a user-level lock to prevent concurrent discount applications
        $lockKey = "itemized_discount_user_{$validated['customer_id']}";
        $lockFile = storage_path("locks/{$lockKey}.lock");
        
        // Ensure locks directory exists
        if (!file_exists(dirname($lockFile))) {
            mkdir(dirname($lockFile), 0755, true);
        }
        
        $lockHandle = fopen($lockFile, 'w');
        
        // Try to get lock with timeout (wait up to 30 seconds)
        $lockAcquired = false;
        $maxAttempts = 10; // 10 attempts x 3 seconds = 30 seconds max wait
        $attempt = 0;
        
        while (!$lockAcquired && $attempt < $maxAttempts) {
            if (flock($lockHandle, LOCK_EX | LOCK_NB)) {
                $lockAcquired = true;
                break;
            }
            
            $attempt++;
            sleep(3); // Wait 3 seconds before retry
        }
        
        if (!$lockAcquired) {
            fclose($lockHandle);
            return response()->json([
                'status' => 'error',
                'message' => 'System is busy processing discounts. Please try again in a moment.',
                'error_code' => 'system_busy'
            ], 503); // Service Unavailable
        }

        try {
            // Use database transaction to prevent race conditions
            return \DB::transaction(function () use ($validated) {
                // Initialize messages array to collect all validation errors
                $validationMessages = [];
                $validationFailed = false;
                
                // Step 1: Check if discount code exists
                $discount = $this->findDiscountCode($validated['discount_code']);
                if (!$discount['success']) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $discount['message'],
                        'error_code' => 'invalid_discount_code',
                        'messages' => [
                            [
                                'type' => 'error',
                                'code' => 'invalid_discount_code',
                                'message' => $discount['message']
                            ]
                        ]
                    ], 404);
                }

                // Step 2: Check if voucher is configured
                $voucher = $this->findVoucherRules($validated['discount_code']);
                if (!$voucher['success']) {
                    // Attempt to create default voucher rules
                    $voucher = $this->createDefaultVoucherRules($discount['data']);
                    
                    if (!$voucher['success']) {
                        return response()->json([
                            'status' => 'error',
                            'message' => $voucher['message'],
                            'error_code' => 'voucher_configuration_error',
                            'error_details' => 'The discount code exists but has invalid or missing configuration.',
                            'messages' => [
                                [
                                    'type' => 'error',
                                    'code' => 'voucher_configuration_error',
                                    'message' => $voucher['message']
                                ]
                            ]
                        ], 400);
                    }
                }

                // Step 3: Check location eligibility
                $locationResult = $this->checkLocationEligibility(
                    $validated['customer_id'],
                    $voucher['data']
                );
                
                if (!$locationResult['success']) {
                    $validationFailed = true;
                    $validationMessages[] = [
                        'type' => 'error',
                        'code' => 'location_ineligible',
                        'message' => "This discount cannot be applied at your current location: " . $locationResult['message']
                    ];
                }

                // Step 4: Check usage rules
                $usageResult = $this->checkUsageRules(
                    $validated['customer_id'],
                    $voucher['data']
                );
                
                if (!$usageResult['success']) {
                    $validationFailed = true;
                    $validationMessages[] = [
                        'type' => 'error',
                        'code' => 'usage_limit_exceeded',
                        'message' => $usageResult['message']
                    ];
                }

                // Step 5: Get specific cart item with lock to prevent race conditions
                $cartItem = Cart::with(['product', 'modifiers'])
                    ->lockForUpdate()
                    ->where('id', $validated['cart_item_id'])
                    ->where('user_id', $validated['customer_id'])
                    ->first();
                
                if (!$cartItem) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Cart item not found or does not belong to you.',
                        'error_code' => 'cart_item_not_found',
                        'messages' => [
                            [
                                'type' => 'error',
                                'code' => 'cart_item_not_found',
                                'message' => 'Cart item not found or does not belong to you.'
                            ]
                        ]
                    ], 404);
                }

                // Step 4.5: Check Advocado voucher count for itemized discounts (before cart splitting)        
                $voucherCountResult = $this->checkAdvocadoVoucherCount(
                    $validated['customer_id'],
                    $validated['discount_code']
                );

                if (!$voucherCountResult['success']) {
                    $validationFailed = true;
                    $validationMessages[] = [
                        'type' => 'error',
                        'code' => 'insufficient_voucher_count',
                        'message' => $voucherCountResult['message']
                    ];
                }

                // If quantity > 1, split one unit into a new cart row for itemized discount application
                if ($cartItem && (int)$cartItem->quantity > 1) {
                    $cartItem = $this->splitCartItemOneUnit($cartItem);
                }

                // Format cart item for processing
                $cartItems = [[
                    'id' => $cartItem->id,
                    'item_code' => $cartItem->item_code,
                    'title' => $cartItem->item_title,
                    'quantity' => $cartItem->quantity,
                    'price' => $cartItem->base_price,
                    'total' => $cartItem->total_price,
                    'product_id' => $cartItem->product ? $cartItem->product->id : null,
                    'modifiers' => $cartItem->modifiers
                ]];

                // Step 6: Check product eligibility - continue even if location/usage validation failed
                $eligibilityResult = $this->checkProductEligibility(
                    $voucher['data'], 
                    $cartItems
                );
                
                // Get ineligible items for each product with reason
                $ineligibleItems = $eligibilityResult['ineligible_items'];
                if ($eligibilityResult['has_product_rules'] && empty($eligibilityResult['eligible_items'])) {
                    $validationFailed = true;
                    
                    // Add more detailed messages about which products are not eligible
                    if (!empty($ineligibleItems)) {
                        // If there's only one item in the cart, just show the specific message
                        if (count($ineligibleItems) == 1) {
                            $item = $ineligibleItems[0];
                            $validationMessages[] = [
                                'type' => 'error',
                                'code' => 'product_ineligible',
                                'message' => "Item '{$item['item_title']}' is not eligible for this discount."
                            ];
                        } else {
                            // For multiple items, show individual messages for each
                            foreach ($ineligibleItems as $item) {
                                $validationMessages[] = [
                                    'type' => 'error',
                                    'code' => 'product_ineligible',
                                    'message' => "Item '{$item['item_title']}' is not eligible for this discount."
                                ];
                            }
                            
                            // Add a summary message only for multiple items
                            $validationMessages[] = [
                                'type' => 'error',
                                'code' => 'no_eligible_products',
                                'message' => 'None of the items in your cart are eligible for this discount.'
                            ];
                        }
                    } else {
                        $validationMessages[] = [
                            'type' => 'error',
                            'code' => 'no_eligible_products',
                            'message' => 'This discount cannot be applied to any items in your cart.'
                        ];
                    }
                }
                
                // After collecting ALL validation errors, check if any failed and return a combined response
                if ($validationFailed) {
                    //get message on  $validationMessages
                    $error_message = '';
                    foreach ($validationMessages as $message) {
                        $error_message .= $message['message'] . "\n";
                    }

                    return response()->json([
                        'status' => 'error',
                        'message' => 'Discount validation failed.'."\n".$error_message,
                        'error_code' => 'validation_failed',
                        'data' => [
                            'ineligible_items' => $ineligibleItems ?? [],
                            'location_details' => isset($locationResult['details']) ? $locationResult['details'] : null,
                            'usage_details' => isset($usageResult['details']) ? $usageResult['details'] : null,
                            'voucher' => $voucher['data']
                        ],
                        'messages' => $validationMessages
                    ], 400);
                }
                
                // Step 7: Check maximum discount amount
                $maxDiscountResult = $this->checkMaximumDiscountAmount(
                    $voucher['data'],
                    $eligibilityResult['eligible_items'],
                    $discount['data']
                );
                
                // Calculate the maximum discount amount in cents
                $finalDiscountAmountInCents = 0;
                if ($voucher['data']->max_discount_amount > 0) {
                    $finalDiscountAmountInCents = ($voucher['data']->max_discount_amount * 100);
                }

                // Apply the discount to the eligible items
                $discountApplication = $this->applyDiscountWithOrdering(
                    $voucher['data'],
                    $eligibilityResult['eligible_items'],
                    $discount['data'],
                    $finalDiscountAmountInCents // Pass the final discount amount in cents
                );
                
                // ESSENTIAL FIX: Force maximum discount cap BEFORE constructing response
                $maxDiscountApplied = false;
                if ($voucher['data']->max_discount_amount > 0) {
                    $maxDiscountCents = ($voucher['data']->max_discount_amount * 100);
                    $calculatedDiscount = $discountApplication['total_discount_amount'];
                    
                    if ($calculatedDiscount > $maxDiscountCents) {
                        $originalDiscount = $calculatedDiscount;
                        $scalingRatio = $maxDiscountCents / $calculatedDiscount;
                        
                        // Update the total discount amount
                        $discountApplication['total_discount_amount'] = $maxDiscountCents;
                        $discountApplication['total_final_price'] = $discountApplication['total_original_price'] - $maxDiscountCents;
                        $maxDiscountApplied = true;
                        
                        // Also update each item's discount amount
                        foreach ($discountApplication['items'] as &$item) {
                            $originalItemDiscount = $item['discount_amount'];
                            $item['discount_amount'] = ($originalItemDiscount * $scalingRatio);
                            $item['final_price'] = $item['original_price'] - $item['discount_amount'];
                        }
                    }
                }

                // Apply the discount to the specific cart item
                $this->applyDiscountToCart($validated['customer_id'], $voucher['data'], $discountApplication);

                // Redeem the voucher on Advocado side to reduce the count
                $this->redeemAdvocadoVoucher($validated['customer_id'], $validated['discount_code']);

                // If a transactional discount already exists on the cart, recalculate it so itemized applies first
                $existingTransCode = $this->getExistingTransactionDiscountCode((int) $validated['customer_id']);
                if ($existingTransCode) {
                    // Reset current transactional discounts back to itemized-only baseline
                    $this->resetTransactionDiscountsToItemizedBaseline((int) $validated['customer_id']);

                    // Re-apply all itemized discounts from their saved codes to refresh amounts
                    $this->reapplyAllItemizedDiscounts((int) $validated['customer_id']);

                    // Re-apply the transactional discount using the same code on top of itemized
                    $reapplyRequest = new \Illuminate\Http\Request([
                        'customer_id' => (int) $validated['customer_id'],
                        'discount_code' => $existingTransCode,
                    ]);
                    // Fire transactional apply (ignore response, just to update cart state)
                    try { $this->redeem($reapplyRequest); } catch (\Throwable $t) { /* no-op */ }
                }
                
                // Get the updated cart with item-level discounts (and re-applied transactional if any)
                $cartController = new \App\Http\Controllers\CartController();
                $cartRequest = new \Illuminate\Http\Request(['user_id' => $validated['customer_id']]);
                $updatedCart = $cartController->getUserCart($cartRequest);
                
                // Convert the response to an array
                $cartData = json_decode($updatedCart->getContent(), true);

                // Return the result with discount details and updated cart
                return response()->json([
                    'status' => 'success',
                    'message' => 'Discount applied successfully to item',
                    'data' => [
                        'discount_code' => $validated['discount_code'],
                        'discount_desc' => $voucher['data']->description,
                        'discount_method' => $voucher['data']->disc_method,
                        'discount_type' => $voucher['data']->discount_type,
                        'discount_value' => $voucher['data']->discount_value,
                        'total_discount' => $discountApplication['total_discount_amount'],
                        'cart_item_id' => $validated['cart_item_id'],
                        'discount_summary' => [
                            'original_total' => $discountApplication['total_original_price'],
                            'discount_amount' => $discountApplication['total_discount_amount'],
                            'final_total' => $discountApplication['total_final_price'],
                            'discount_method' => $voucher['data']->disc_method,
                            'discount_description' => $this->getDiscountMethodDescription($voucher['data']->disc_method)
                        ],
                        'application_method' => $discountApplication['application_method'],
                        'affected_items' => $discountApplication['items'],
                        'eligibility_rules' => $eligibilityResult,
                        'updated_cart' => $cartData
                    ]
                ]);
            });

        } catch (\Exception $e) {
            \Log::error('Failed to process itemized redeem', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'customer_id' => $validated['customer_id'],
                'cart_item_id' => $validated['cart_item_id'],
                'discount_code' => $validated['discount_code']
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process discount code: ' . $e->getMessage(),
                'error_code' => 'system_error',
                'error_details' => 'There was a system error processing your discount. Please try again later.',
                'messages' => [
                    [
                        'type' => 'error',
                        'code' => 'system_error',
                        'message' => 'There was a system error processing your discount. Please try again later.'
                    ]
                ]
            ], 500);
        } finally {
            // Always release the file lock
            if (isset($lockHandle)) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
            }
        }
    }

    /**
     * Redeem a discount code
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function redeem(Request $request)
    {
        $redeemStart = microtime(true);
        Log::withContext([
            'zeoniq_trace' => (string) Str::uuid(),
            'zeoniq_customer_id' => $request->input('customer_id'),
            'zeoniq_discount_code' => $request->input('discount_code'),
        ]);
        $this->logZeoniqPerf('redeem_start');

        // Validate the request
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'discount_code' => 'required|string|max:15',
        ]);
        $this->logZeoniqPerf('redeem_validated');

        try {
            // Initialize messages array to collect all validation errors
            $validationMessages = [];
            $validationFailed = false;
            
            // Step 1: Check if discount code exists
            $segmentStart = microtime(true);
            $discount = $this->findDiscountCode($validated['discount_code']);
            $this->logZeoniqPerf('redeem_find_discount_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'found' => (bool) ($discount['success'] ?? false),
            ]);
            if (!$discount['success']) {
                return response()->json([
                    'status' => 'error',
                    'message' => $discount['message'],
                    'error_code' => 'invalid_discount_code',
                    'messages' => [
                        [
                            'type' => 'error',
                            'code' => 'invalid_discount_code',
                            'message' => $discount['message']
                        ]
                    ]
                ], 404);
            }

            // Step 2: Check if voucher is configured
            $segmentStart = microtime(true);
            $voucher = $this->findVoucherRules($validated['discount_code']);
            $this->logZeoniqPerf('redeem_find_voucher_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'found' => (bool) ($voucher['success'] ?? false),
            ]);
            if (!$voucher['success']) {
                // Attempt to create default voucher rules
                $voucher = $this->createDefaultVoucherRules($discount['data']);
                
                if (!$voucher['success']) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $voucher['message'],
                        'error_code' => 'voucher_configuration_error',
                        'error_details' => 'The discount code exists but has invalid or missing configuration.',
                        'messages' => [
                            [
                                'type' => 'error',
                                'code' => 'voucher_configuration_error',
                                'message' => $voucher['message']
                            ]
                        ]
                    ], 400);
                }
            }

            // Step 3: Check location eligibility
            $segmentStart = microtime(true);
            $locationResult = $this->checkLocationEligibility(
                $validated['customer_id'],
                $voucher['data']
            );
            $this->logZeoniqPerf('redeem_location_check_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'success' => (bool) ($locationResult['success'] ?? false),
            ]);
            
            if (!$locationResult['success']) {
                $validationFailed = true;
                $validationMessages[] = [
                    'type' => 'error',
                    'code' => 'location_ineligible',
                    'message' => "This discount cannot be applied at your current location: " . $locationResult['message']
                ];
            }

            // Step 4: Check usage rules
            $segmentStart = microtime(true);
            $usageResult = $this->checkUsageRules(
                $validated['customer_id'],
                $voucher['data']
            );
            $this->logZeoniqPerf('redeem_usage_check_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'success' => (bool) ($usageResult['success'] ?? false),
            ]);
            
            if (!$usageResult['success']) {
                $validationFailed = true;
                $validationMessages[] = [
                    'type' => 'error',
                    'code' => 'usage_limit_exceeded',
                    'message' => $usageResult['message']
                ];
            }

            // Step 5: Always reset transactional discounts to itemized-only baseline before recalculating
            // This guarantees the application order: itemized FIRST, then transactional
            $segmentStart = microtime(true);
            $this->resetTransactionDiscountsToItemizedBaseline((int) $validated['customer_id']);
            $this->logZeoniqPerf('redeem_reset_transaction_baseline_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
            ]);

            // Step 6: Re-apply all itemized discounts from saved codes so they are up-to-date
            $segmentStart = microtime(true);
            $this->reapplyAllItemizedDiscounts((int) $validated['customer_id']);
            $this->logZeoniqPerf('redeem_reapply_itemized_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
            ]);

            // Step 7: Get cart items
            $segmentStart = microtime(true);
            $cartItems = $this->getUserCart($validated['customer_id']);
            $this->logZeoniqPerf('redeem_get_user_cart_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'success' => (bool) ($cartItems['success'] ?? false),
            ]);
            if (!$cartItems['success']) {
                $validationFailed = true;
                $validationMessages[] = [
                    'type' => 'error',
                    'code' => 'empty_cart',
                    'message' => 'You must have items in your cart to apply this discount.'
                ];
                
                // Return early only if we can't proceed due to no cart items
                return response()->json([
                    'status' => 'error',
                    'message' => 'You must have items in your cart to apply this discount.',
                    'error_code' => 'empty_cart',
                    'messages' => $validationMessages
                ], 400);
            }

            // Step 8: Check product eligibility - continue even if location/usage validation failed
            $segmentStart = microtime(true);
            $eligibilityResult = $this->checkProductEligibility(
                $voucher['data'], 
                $cartItems['data']
            );
            $this->logZeoniqPerf('redeem_product_eligibility_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'eligible_count' => isset($eligibilityResult['eligible_items']) ? count($eligibilityResult['eligible_items']) : 0,
            ]);
            
            // Get ineligible items for each product with reason
            $ineligibleItems = $eligibilityResult['ineligible_items'];
            if ($eligibilityResult['has_product_rules'] && empty($eligibilityResult['eligible_items'])) {
                $validationFailed = true;
                
                // Add more detailed messages about which products are not eligible
                if (!empty($ineligibleItems)) {
                    // If there's only one item in the cart, just show the specific message
                    if (count($ineligibleItems) == 1) {
                        $item = $ineligibleItems[0];
                        $validationMessages[] = [
                            'type' => 'error',
                            'code' => 'product_ineligible',
                            'message' => "Item '{$item['item_title']}' is not eligible for this discount."
                        ];
                    } else {
                        // For multiple items, show individual messages for each
                        foreach ($ineligibleItems as $item) {
                            $validationMessages[] = [
                                'type' => 'error',
                                'code' => 'product_ineligible',
                                'message' => "Item '{$item['item_title']}' is not eligible for this discount."
                            ];
                        }
                        
                        // Add a summary message only for multiple items
                        $validationMessages[] = [
                            'type' => 'error',
                            'code' => 'no_eligible_products',
                            'message' => 'None of the items in your cart are eligible for this discount.'
                        ];
                    }
                } else {
                    $validationMessages[] = [
                        'type' => 'error',
                        'code' => 'no_eligible_products',
                        'message' => 'This discount cannot be applied to any items in your cart.'
                    ];
                }
            }
            
            // After collecting ALL validation errors, check if any failed and return a combined response
            if ($validationFailed) {

                //get message on  $validationMessages
                $error_message = '';
                foreach ($validationMessages as $message) {
                    $error_message .= $message['message'] . "\n";
                }

                return response()->json([
                    'status' => 'error',
                    'message' => 'Discount validation failed.'."\n".$error_message,
                    'error_code' => 'validation_failed',
                    'data' => [
                        'ineligible_items' => $ineligibleItems ?? [],
                        'location_details' => isset($locationResult['details']) ? $locationResult['details'] : null,
                        'usage_details' => isset($usageResult['details']) ? $usageResult['details'] : null,
                        'voucher' => $voucher['data']
                    ],
                    'messages' => $validationMessages
                ], 400);
            }
            
            // Step 9: Check maximum discount amount
            $segmentStart = microtime(true);
            $maxDiscountResult = $this->checkMaximumDiscountAmount(
                $voucher['data'],
                $eligibilityResult['eligible_items'],
                $discount['data']
            );
            $this->logZeoniqPerf('redeem_check_max_discount_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
            ]);
            
            // Calculate the maximum discount amount in cents
            $finalDiscountAmountInCents = 0;
            if ($voucher['data']->max_discount_amount > 0) {
                $finalDiscountAmountInCents = ($voucher['data']->max_discount_amount * 100);
            }

            // Apply the discount to the eligible items
            $segmentStart = microtime(true);
            $discountApplication = $this->applyDiscountWithOrdering(
                $voucher['data'],
                $eligibilityResult['eligible_items'],
                $discount['data'],
                $finalDiscountAmountInCents // Pass the final discount amount in cents
            );
            $this->logZeoniqPerf('redeem_apply_discount_with_ordering_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'items_count' => isset($discountApplication['items']) ? count($discountApplication['items']) : 0,
            ]);
            // ESSENTIAL FIX: Force maximum discount cap BEFORE constructing response
            $maxDiscountApplied = false;
            if ($voucher['data']->max_discount_amount > 0) {
                $maxDiscountCents = ($voucher['data']->max_discount_amount * 100);
                $calculatedDiscount = $discountApplication['total_discount_amount'];
                
                if ($calculatedDiscount > $maxDiscountCents) {
                    $originalDiscount = $calculatedDiscount;
                    $scalingRatio = $maxDiscountCents / $calculatedDiscount;
                    
                    // Update the total discount amount
                    $discountApplication['total_discount_amount'] = $maxDiscountCents;
                    $discountApplication['total_final_price'] = $discountApplication['total_original_price'] - $maxDiscountCents;
                    $maxDiscountApplied = true;
                    
                    // Also update each item's discount amount
                    foreach ($discountApplication['items'] as &$item) {
                        $originalItemDiscount = $item['discount_amount'];
                        $item['discount_amount'] = ($originalItemDiscount * $scalingRatio);
                        $item['final_price'] = $item['original_price'] - $item['discount_amount'];
                    }
                }
            }

            // Enhanced response with additional discount details
            $enhancedResponse = [
                'status' => 'success',
                'message' => 'Discount code applied successfully',
                'data' => [
                    'voucher' => $voucher['data'],
                    'has_product_rules' => $eligibilityResult['has_product_rules'],
                    'eligible_items' => $eligibilityResult['eligible_items'],
                    'ineligible_items' => $eligibilityResult['ineligible_items'],
                    'location_details' => isset($locationResult['details']) ? $locationResult['details'] : null,
                    'usage_details' => isset($usageResult['details']) ? $usageResult['details'] : null,
                    'discount_details' => [
                        'discount_method' => $maxDiscountResult['discount_method'],
                        'discount_value' => $maxDiscountResult['discount_value'],
                        'formatted_discount' => $maxDiscountResult['formatted_discount'],
                        'eligible_items_total' => $maxDiscountResult['eligible_items_total'],
                        'potential_discount_amount' => $this->formatPrice($discountApplication['total_original_price'] * $voucher['data']->discount_value / 10000),
                        'max_discount_amount' => $maxDiscountResult['max_discount_amount'],
                        'max_discount_applied' => $maxDiscountApplied,
                        'final_discount_amount' => $this->formatPrice($discountApplication['total_discount_amount'] / 100),
                        'final_price_after_discount' => $this->formatPrice(($discountApplication['total_original_price'] - $discountApplication['total_discount_amount']) / 100)
                    ],
                    'applied_discount' => $discountApplication,
                    'discount_summary' => [
                        'original_total' => $discountApplication['total_original_price'],
                        'discount_amount' => $discountApplication['total_discount_amount'],
                        'final_total' => $discountApplication['total_final_price'],
                        'discount_method' => $voucher['data']->disc_method,
                        'discount_description' => $this->getDiscountMethodDescription($voucher['data']->disc_method)
                    ]
                ],
                'messages' => [
                    [
                        'type' => 'success',
                        'code' => 'discount_applied',
                        'message' => 'Discount code applied successfully.'
                    ]
                ]
            ];

            // Add information about partially eligible cart if some items were ineligible
            if (!empty($eligibilityResult['ineligible_items'])) {
                $ineligibleCount = count($eligibilityResult['ineligible_items']);
                $enhancedResponse['messages'][] = [
                    'type' => 'info',
                    'code' => 'partial_eligibility',
                    'message' => "The discount was applied to eligible items only. {$ineligibleCount} item(s) in your cart did not qualify."
                ];
            }

            // Apply the discount to the cart (transactional applied AFTER itemized baseline)
            $segmentStart = microtime(true);
            $this->applyDiscountToCart($validated['customer_id'], $voucher['data'], $discountApplication);
            $this->logZeoniqPerf('redeem_apply_discount_to_cart_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
            ]);
            
            // Get the updated cart with item-level discounts
            $cartController = new \App\Http\Controllers\CartController();
            $cartRequest = new \Illuminate\Http\Request(['user_id' => $validated['customer_id']]);
            $segmentStart = microtime(true);
            $updatedCart = $cartController->getUserCart($cartRequest);
            $this->logZeoniqPerf('redeem_cart_controller_get_user_cart_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
            ]);
            
            // Convert the response to an array
            $cartData = json_decode($updatedCart->getContent(), true);

            // Return the result with discount details and updated cart
            $this->logZeoniqPerf('redeem_success', [
                'wall_total_ms' => (int) round((microtime(true) - $redeemStart) * 1000),
            ]);
            return response()->json([
                'status' => 'success',
                'message' => 'Discount applied successfully',
                'data' => [
                    'discount_code' => $validated['discount_code'],
                    'discount_desc' => $voucher['data']->description,
                    'discount_method' => $voucher['data']->disc_method,
                    'discount_type' => $voucher['data']->discount_type,
                    'discount_value' => $voucher['data']->discount_value,
                    'total_discount' => $discountApplication['total_discount_amount'],
                    'discount_summary' => [
                        'original_total' => $discountApplication['total_original_price'],
                        'discount_amount' => $discountApplication['total_discount_amount'],
                        'final_total' => $discountApplication['total_final_price'],
                        'discount_method' => $voucher['data']->disc_method,
                        'discount_description' => $this->getDiscountMethodDescription($voucher['data']->disc_method)
                    ],
                    'application_method' => $discountApplication['application_method'],
                    'affected_items' => $discountApplication['items'],
                    'eligibility_rules' => $eligibilityResult,
                    'updated_cart' => $cartData
                ]
            ]);

        } catch (\Exception $e) {
            $this->logZeoniqPerf('redeem_exception', [
                'message' => $e->getMessage(),
                'wall_total_ms' => (int) round((microtime(true) - $redeemStart) * 1000),
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process discount code: ' . $e->getMessage(),
                'error_code' => 'system_error',
                'error_details' => 'There was a system error processing your discount. Please try again later.',
                'messages' => [
                    [
                        'type' => 'error',
                        'code' => 'system_error',
                        'message' => 'There was a system error processing your discount. Please try again later.'
                    ]
                ]
            ], 500);
        }
    }

    /**
     * Find discount code in the z_discounts table
     * 
     * @param string $discountCode
     * @return array
     */
    public function findDiscountCode(string $discountCode)
    {
        $discount = ZQVoucher::where('code', $discountCode)->first();

        if (!$discount) {
            return [
                'success' => false,
                'message' => 'Invalid discount code'
            ];
        }

        return [
            'success' => true,
            'data' => $discount
        ];
    }

    /**
     * Find voucher rules in the ZQVoucher table
     * 
     * @param string $discountCode
     * @return array
     */
    public function findVoucherRules(string $discountCode)
    {
        $voucher = ZQVoucher::where('code', $discountCode)->first();
        
        if (!$voucher) {
            return [
                'success' => false,
                'message' => 'Discount code exists but has no redemption rules configured'
            ];
        }

        return [
            'success' => true,
            'data' => $voucher
        ];
    }

    /**
     * Get user's cart items
     * 
     * @param int $customerId
     * @return array
     */
    private function getUserCart(int $customerId)
    {
        // Get the customer's active cart items
        try {
            $segmentStart = microtime(true);
            // Get cart items for this user
            $cartItems = Cart::without(['product.images'])
                ->with(['product', 'modifiers'])
                ->where('user_id', $customerId)
                ->get();
            $this->logZeoniqPerf('internal_get_user_cart_loaded', [
                'customer_id' => $customerId,
                'rows' => $cartItems->count(),
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
            ]);
            
            if ($cartItems->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'No items in cart'
                ];
            }
            
            // Format cart items for processing
            $formattedItems = [];
            foreach ($cartItems as $item) {
                $formattedItems[] = [
                    'id' => $item->id,
                    'item_code' => $item->item_code,
                    'title' => $item->item_title,
                    'quantity' => $item->quantity,
                    'price' => $item->base_price, // Single unit price
                    'total' => $item->total_price, // Total price for all units including modifiers
                    'product_id' => $item->product ? $item->product->id : null, // Include actual product_id for rules checking
                    'modifiers' => $item->modifiers
                ];
            }
            
            return [
                'success' => true,
                'data' => $formattedItems
            ];
            
        } catch (\Exception $e) {
            $this->logZeoniqPerf('internal_get_user_cart_exception', [
                'customer_id' => $customerId,
                'message' => $e->getMessage(),
            ]);
            return [
                'success' => false,
                'message' => 'Error retrieving cart: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check product eligibility for the voucher
     * 
     * @param ZQVoucher $voucher
     * @param \Illuminate\Database\Eloquent\Collection $cartItems
     * @return array
     */
    public function checkProductEligibility(ZQVoucher $voucher, $cartItems)
    {
        $productRules = $voucher->products;
        $hasProductRules = $productRules->count() > 0;
        $specialDiscountMethod = in_array($voucher->disc_method, ['F', 'U']);
        $allProductsEligible = $productRules->count() === 1 && $productRules->first()->product_id === null;
    
        $eligibleItems = [];
        $ineligibleItems = [];
    
        foreach ($cartItems as $item) {
            $eligible = false;
            $discountAmount = 0;
            $sizeModifier = null;
    
            // Identify the size selection modifier dynamically
            if (!empty($item['modifiers'])) {
                foreach ($item['modifiers'] as $modifier) {
                    if ($modifier['modifier_group_title'] === "Size Selection") {
                        $sizeModifier = $modifier;
                        break;
                    }
                }
            }
    
            if ($specialDiscountMethod) {
                if ($hasProductRules) {
                    if ($allProductsEligible || $productRules->where('product_id', $item['product_id'])->count() > 0) {
                        // Ensure the item has a size selection modifier
                        if ($sizeModifier) {
                            $eligible = true;
    
                            // Get the price difference dynamically using price_adjustment
                            $discountAmount = $this->getUpsizePriceDifference($sizeModifier['modifier_code']);
                        }
                    }
                }
            } else {
                // Standard discount methods (Keeping your original logic unchanged)
                if ($allProductsEligible) {
                    $eligible = true;
                } else {
                    $eligible = $productRules->where('product_id', $item['product_id'])->count() > 0;
                }
            }
    
            if ($eligible) {
                $eligibleItems[] = [
                    'cart_id' => $item['id'],
                    'item_code' => $item['item_code'],
                    'item_title' => $item['title'],
                    'quantity' => $item['quantity'],
                    'base_price' => $item['price'],
                    'total_price' => $item['total'],
                    'discount_amount' => $discountAmount,
                    'modifiers' => $item['modifiers']
                ];
            } else {
                $ineligibleItems[] = [
                    'cart_id' => $item['id'],
                    'item_code' => $item['item_code'],
                    'item_title' => $item['title'],
                    'modifiers' => $item['modifiers'],
                    'reason' => 'Product not eligible for this discount'
                ];
            }
        }
    
        return [
            'has_product_rules' => $hasProductRules,
            'eligible_items' => $eligibleItems,
            'ineligible_items' => $ineligibleItems
        ];
    }

    /**
     * Apply multiple itemized discounts in a single transaction to prevent race conditions
     */
    public function batch_itemized_redeem(Request $request)
    {
        \Log::info('batch_itemized_redeem', $request->all());

        // Validate the request
        $validated = $request->validate([
            'customer_id' => 'required',
            'applications' => 'required|array|min:1',
            'applications.*.discount_code' => 'required|string',
            'applications.*.cart_item_id' => 'required|integer',
            'applications.*.quantity' => 'integer|min:1|max:50', // Optional, defaults to 1
        ]);

        try {
            return \DB::transaction(function () use ($validated) {
                $results = [];
                $processedItemIds = [];
                $allValidationMessages = [];
                $hasAnyErrors = false;

                // Group applications by cart_item_id to handle multiple discounts on same item
                $groupedApplications = [];
                foreach ($validated['applications'] as $app) {
                    $cartItemId = $app['cart_item_id'];
                    $quantity = $app['quantity'] ?? 1;
                    
                    if (!isset($groupedApplications[$cartItemId])) {
                        $groupedApplications[$cartItemId] = [];
                    }
                    
                    // Add multiple entries for the requested quantity
                    for ($i = 0; $i < $quantity; $i++) {
                        $groupedApplications[$cartItemId][] = [
                            'discount_code' => $app['discount_code'],
                            'cart_item_id' => $cartItemId
                        ];
                    }
                }

                // Process each cart item group
                foreach ($groupedApplications as $cartItemId => $applications) {
                    $cartItemResults = $this->processCartItemBatchDiscounts(
                        $validated['customer_id'], 
                        $cartItemId, 
                        $applications
                    );
                    
                    $results = array_merge($results, $cartItemResults['applications']);
                    
                    if (!empty($cartItemResults['errors'])) {
                        $hasAnyErrors = true;
                        $allValidationMessages = array_merge($allValidationMessages, $cartItemResults['errors']);
                    }
                }

                // If there were any errors, return them but still show successful applications
                if ($hasAnyErrors) {
                    return response()->json([
                        'status' => 'partial_success',
                        'message' => 'Some discounts could not be applied',
                        'successful_applications' => array_filter($results, function($r) { return $r['status'] === 'success'; }),
                        'failed_applications' => array_filter($results, function($r) { return $r['status'] === 'error'; }),
                        'validation_errors' => $allValidationMessages
                    ], 207); // 207 Multi-Status
                }

                // Get updated cart
                $cartController = new \App\Http\Controllers\CartController();
                $cartRequest = new \Illuminate\Http\Request(['user_id' => $validated['customer_id']]);
                $updatedCart = $cartController->getUserCart($cartRequest);
                $cartData = json_decode($updatedCart->getContent(), true);

                return response()->json([
                    'status' => 'success',
                    'message' => 'All discounts applied successfully',
                    'applications' => $results,
                    'total_applied' => count(array_filter($results, function($r) { return $r['status'] === 'success'; })),
                    'updated_cart' => $cartData
                ]);
            });

        } catch (\Exception $e) {
            \Log::error('Failed to process batch itemized redeem', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'customer_id' => $validated['customer_id'],
                'applications' => $validated['applications']
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process discount codes: ' . $e->getMessage(),
                'error_code' => 'batch_system_error'
            ], 500);
        }
    }

    /**
     * Process multiple discount applications for a single cart item
     */
    private function processCartItemBatchDiscounts($customerId, $originalCartItemId, $applications)
    {
        $results = [];
        $errors = [];
        
        // Get the original cart item with lock
        $originalCartItem = Cart::with(['product', 'modifiers'])
            ->lockForUpdate()
            ->where('id', $originalCartItemId)
            ->where('user_id', $customerId)
            ->first();
            
        if (!$originalCartItem) {
            foreach ($applications as $app) {
                $results[] = [
                    'status' => 'error',
                    'discount_code' => $app['discount_code'],
                    'cart_item_id' => $originalCartItemId,
                    'message' => 'Cart item not found or does not belong to you.',
                    'error_code' => 'cart_item_not_found'
                ];
            }
            return ['applications' => $results, 'errors' => $errors];
        }

        $availableQuantity = (int)$originalCartItem->quantity;
        $successfulApplications = 0;

        foreach ($applications as $application) {
            // Check if we have enough quantity left
            if ($successfulApplications >= $availableQuantity) {
                $results[] = [
                    'status' => 'error',
                    'discount_code' => $application['discount_code'],
                    'cart_item_id' => $originalCartItemId,
                    'message' => 'Not enough quantity available for discount application',
                    'error_code' => 'insufficient_quantity'
                ];
                continue;
            }

            // Determine which cart item to work with
            $workingCartItem = null;
            if ($successfulApplications === 0) {
                // First application: work with original item
                $workingCartItem = $originalCartItem;
            } else {
                // Subsequent applications: need to find the most recent non-discounted item
                $workingCartItem = Cart::with(['product', 'modifiers'])
                    ->where('user_id', $customerId)
                    ->where('item_code', $originalCartItem->item_code)
                    ->where('modifier_hash', $originalCartItem->modifier_hash)
                    ->whereNull('item_discount_code') // Only items without discount
                    ->where('quantity', '>', 0)
                    ->orderBy('updated_at', 'desc')
                    ->first();
            }

            if (!$workingCartItem || $workingCartItem->quantity <= 0) {
                $results[] = [
                    'status' => 'error',
                    'discount_code' => $application['discount_code'],
                    'cart_item_id' => $originalCartItemId,
                    'message' => 'No available items left for discount application',
                    'error_code' => 'no_available_items'
                ];
                continue;
            }

            // Apply single discount to this item
            $singleResult = $this->applySingleItemizedDiscount(
                $customerId, 
                $application['discount_code'], 
                $workingCartItem
            );

            $results[] = $singleResult;
            
            if ($singleResult['status'] === 'success') {
                $successfulApplications++;
            } else {
                $errors[] = [
                    'cart_item_id' => $originalCartItemId,
                    'discount_code' => $application['discount_code'],
                    'error' => $singleResult['message']
                ];
            }
        }

        return ['applications' => $results, 'errors' => $errors];
    }

    /**
     * Apply a single itemized discount (extracted from itemized_redeem for reuse)
     */
    private function applySingleItemizedDiscount($customerId, $discountCode, $cartItem)
    {
        try {
            // Check if discount is already applied to this specific item
            if ($cartItem->item_discount_code == $discountCode) {
                return [
                    'status' => 'success',
                    'discount_code' => $discountCode,
                    'cart_item_id' => $cartItem->id,
                    'message' => 'Discount already applied to this item'
                ];
            }

            // Initialize validation
            $validationMessages = [];
            $validationFailed = false;
            
            // Step 1: Check discount code
            $discount = $this->findDiscountCode($discountCode);
            if (!$discount['success']) {
                return [
                    'status' => 'error',
                    'discount_code' => $discountCode,
                    'cart_item_id' => $cartItem->id,
                    'message' => $discount['message'],
                    'error_code' => 'invalid_discount_code'
                ];
            }

            // Step 2: Check voucher configuration
            $voucher = $this->findVoucherRules($discountCode);
            if (!$voucher['success']) {
                $voucher = $this->createDefaultVoucherRules($discount['data']);
                if (!$voucher['success']) {
                    return [
                        'status' => 'error',
                        'discount_code' => $discountCode,
                        'cart_item_id' => $cartItem->id,
                        'message' => $voucher['message'],
                        'error_code' => 'voucher_configuration_error'
                    ];
                }
            }

            // Step 3: Check location eligibility
            $locationResult = $this->checkLocationEligibility($customerId, $voucher['data']);
            if (!$locationResult['success']) {
                $validationFailed = true;
                $validationMessages[] = [
                    'type' => 'error',
                    'code' => 'location_ineligible',
                    'message' => "This discount cannot be applied at your current location: " . $locationResult['message']
                ];
            }

            // Step 4: Check usage rules
            $usageResult = $this->checkUsageRules($customerId, $voucher['data']);
            if (!$usageResult['success']) {
                $validationFailed = true;
                $validationMessages[] = [
                    'type' => 'error',
                    'code' => 'usage_limit_exceeded',
                    'message' => $usageResult['message']
                ];
            }

            // Step 5: Check Advocado voucher count
            $voucherCountResult = $this->checkAdvocadoVoucherCount($customerId, $discountCode);
            if (!$voucherCountResult['success']) {
                $validationFailed = true;
                $validationMessages[] = [
                    'type' => 'error',
                    'code' => 'insufficient_voucher_count',
                    'message' => $voucherCountResult['message']
                ];
            }

            // Split cart item if needed (quantity > 1)
            if ((int)$cartItem->quantity > 1) {
                $cartItem = $this->splitCartItemOneUnit($cartItem);
            }

            // Format cart item for processing
            $cartItems = [[
                'id' => $cartItem->id,
                'item_code' => $cartItem->item_code,
                'title' => $cartItem->item_title,
                'quantity' => $cartItem->quantity,
                'price' => $cartItem->base_price,
                'total' => $cartItem->total_price,
                'product_id' => $cartItem->product ? $cartItem->product->id : null,
                'modifiers' => $cartItem->modifiers
            ]];

            // Step 6: Check product eligibility
            $eligibilityResult = $this->checkProductEligibility($voucher['data'], $cartItems);
            if ($eligibilityResult['has_product_rules'] && empty($eligibilityResult['eligible_items'])) {
                $validationFailed = true;
                $validationMessages[] = [
                    'type' => 'error',
                    'code' => 'product_ineligible',
                    'message' => "Item '{$cartItem->item_title}' is not eligible for this discount."
                ];
            }
            
            // Return validation errors if any
            if ($validationFailed) {
                $errorMessage = implode("\n", array_column($validationMessages, 'message'));
                return [
                    'status' => 'error',
                    'discount_code' => $discountCode,
                    'cart_item_id' => $cartItem->id,
                    'message' => 'Discount validation failed: ' . $errorMessage,
                    'error_code' => 'validation_failed',
                    'validation_errors' => $validationMessages
                ];
            }

            // Calculate and apply discount
            $maxDiscountResult = $this->checkMaximumDiscountAmount(
                $voucher['data'],
                $eligibilityResult['eligible_items'],
                $discount['data']
            );
            
            $finalDiscountAmountInCents = 0;
            if ($voucher['data']->max_discount_amount > 0) {
                $finalDiscountAmountInCents = ($voucher['data']->max_discount_amount * 100);
            }

            $discountApplication = $this->applyDiscountWithOrdering(
                $voucher['data'],
                $eligibilityResult['eligible_items'],
                $discount['data'],
                $finalDiscountAmountInCents
            );
            
            // Apply maximum discount cap
            if ($voucher['data']->max_discount_amount > 0) {
                $maxDiscountCents = ($voucher['data']->max_discount_amount * 100);
                $calculatedDiscount = $discountApplication['total_discount_amount'];
                
                if ($calculatedDiscount > $maxDiscountCents) {
                    $scalingRatio = $maxDiscountCents / $calculatedDiscount;
                    $discountApplication['total_discount_amount'] = $maxDiscountCents;
                    $discountApplication['total_final_price'] = $discountApplication['total_original_price'] - $maxDiscountCents;
                    
                    foreach ($discountApplication['items'] as &$item) {
                        $originalItemDiscount = $item['discount_amount'];
                        $item['discount_amount'] = ($originalItemDiscount * $scalingRatio);
                        $item['final_price'] = $item['original_price'] - $item['discount_amount'];
                    }
                }
            }

            // Apply discount to cart
            $this->applyDiscountToCart($customerId, $voucher['data'], $discountApplication);

            // Redeem voucher
            $this->redeemAdvocadoVoucher($customerId, $discountCode);

            return [
                'status' => 'success',
                'discount_code' => $discountCode,
                'cart_item_id' => $cartItem->id,
                'message' => 'Discount applied successfully',
                'discount_amount' => $discountApplication['total_discount_amount'],
                'final_price' => $discountApplication['total_final_price']
            ];

        } catch (\Exception $e) {
            \Log::error('Failed to apply single itemized discount', [
                'error' => $e->getMessage(),
                'customer_id' => $customerId,
                'discount_code' => $discountCode,
                'cart_item_id' => $cartItem->id
            ]);

            return [
                'status' => 'error',
                'discount_code' => $discountCode,
                'cart_item_id' => $cartItem->id,
                'message' => 'System error: ' . $e->getMessage(),
                'error_code' => 'system_error'
            ];
        }
    }

    /**
     * Get the price difference between Regular and Large based on price_adjustment.
     */
    private function getUpsizePriceDifference($currentModifierCode)
    {
        // Fetch Regular and Large modifiers dynamically
        $modifiers = Modifier::where('modifier_group_id', 1) // Ensure we filter only "Size Selection"
            ->whereIn('code', ['NM001', 'NM002']) // Regular & Large codes
            ->pluck('price_adjustment', 'code');
    
        // Convert to array for debugging
        $modifiersArray = $modifiers->toArray();
    
        // Get the price adjustments
        $regularPrice = $modifiers['NM001'] ?? 0;
        $largePrice = $modifiers['NM002'] ?? 0;
        $upsizeDifference = ($currentModifierCode === 'NM001') ? ($largePrice - $regularPrice) : 0;
    
        return $upsizeDifference;
    }   

    /**
     * Split one unit from a multi-quantity cart item into a new row, preserving modifiers and pricing
     */
    public function splitCartItemOneUnit(\App\Models\Cart $cartItem): \App\Models\Cart
    {
        if ((int)$cartItem->quantity <= 1) {
            return $cartItem;
        }

        // Decrement original by 1
        $originalQuantity = (int)$cartItem->quantity;
        $newOriginalQuantity = $originalQuantity - 1;
        $cartItem->quantity = $newOriginalQuantity;

        // Recompute original total using base_price + modifiers
        $modifiers = \App\Models\CartModifier::where('cart_id', $cartItem->id)->get();
        $modifierTotal = (float) $modifiers->sum('price');
        $perUnitTotal = (float) $cartItem->base_price + $modifierTotal;
        $cartItem->total_price = $perUnitTotal * $newOriginalQuantity;
        $cartItem->total_price_non_discounted = $perUnitTotal * $newOriginalQuantity;
        $cartItem->save();

        // Create new cart row with quantity 1 and same attributes
        $newCart = \App\Models\Cart::create([
            'user_id' => $cartItem->user_id,
            'item_code' => $cartItem->item_code,
            'item_title' => $cartItem->item_title,
            'quantity' => 1,
            'base_price' => $cartItem->base_price,
            'total_price' => $perUnitTotal,
            'total_price_non_discounted' => $perUnitTotal,
            'modifier_hash' => $cartItem->modifier_hash,
            'item_type' => $cartItem->item_type ?? 'product',
            'redeem_id' => $cartItem->redeem_id,
            'discounted_price' => $perUnitTotal,
            'item_unavailable' => $cartItem->item_unavailable,
        ]);

        // Duplicate modifiers for the new cart row
        foreach ($modifiers as $m) {
            \App\Models\CartModifier::create([
                'cart_id' => $newCart->id,
                'modifier_group_code' => $m->modifier_group_code,
                'modifier_group_title' => $m->modifier_group_title,
                'modifier_code' => $m->modifier_code,
                'modifier_title' => $m->modifier_title,
                'price' => $m->price,
                'modifier_before_redeem' => $m->modifier_before_redeem,
                'modifier_group_id' => $m->modifier_group_id ?? null,
                'modifier_id' => $m->modifier_id ?? null,
            ]);
        }

        return $newCart;
    }

    /**
     * Check if customer's location is eligible for the voucher
     * 
     * @param int $customerId
     * @param ZQVoucher $voucher
     * @return array
     */
    public function checkLocationEligibility(int $customerId, ZQVoucher $voucher)
    {
        // Get customer data
        $customer = Customer::findOrFail($customerId);
        
        // Get the customer's location details
        $customerStateCode = $customer->state_code;
        $customerOutletCode = $customer->current_loc_code;
        
        // Get all location rules for this voucher
        $locationRules = $voucher->locations;
        
        // If no location rules exist, all locations are eligible
        if ($locationRules->isEmpty()) {
            return [
                'success' => true,
                'message' => 'Discount valid for all locations (no location rules)',
                'details' => $this->getLocationDetails(null, $customerOutletCode, $customerStateCode)
            ];
        }
        
        // Check if there's an "all locations" rule
        if ($locationRules->where('location_type', 'all')->isNotEmpty()) {
            return [
                'success' => true,
                'message' => 'Discount valid for all locations',
                'details' => $this->getLocationDetails('all', $customerOutletCode, $customerStateCode)
            ];
        }
        
        // Get state and outlet rules
        $stateRules = $locationRules->where('location_type', 'specific_state');
        $outletRules = $locationRules->where('location_type', 'specific_outlet');
        
        // Check state eligibility
        if ($customerStateCode && $stateRules->isNotEmpty()) {
            $eligibleStates = $stateRules->pluck('state_code')->toArray();
            if (in_array($customerStateCode, $eligibleStates)) {
                return [
                    'success' => true,
                    'message' => 'Discount valid for your state',
                    'details' => $this->getLocationDetails(
                        'specific_state', 
                        $customerOutletCode, 
                        $customerStateCode,
                        ['eligible_states' => $eligibleStates]
                    )
                ];
            }
        }
        
        // Check outlet eligibility
        if ($customerOutletCode && $outletRules->isNotEmpty()) {
            $eligibleOutletIds = $outletRules->pluck('location_id')->toArray();
            
            // Get all eligible outlet codes from the database
            $eligibleOutletCodes = Location::whereIn('id', $eligibleOutletIds)
                ->pluck('loc_code')
                ->toArray();
            
            // Check if customer's outlet code matches any eligible code
            if (in_array($customerOutletCode, $eligibleOutletCodes)) {
                return [
                    'success' => true,
                    'message' => 'Discount valid for your outlet',
                    'details' => $this->getLocationDetails(
                        'specific_outlet',
                        $customerOutletCode,
                        $customerStateCode,
                        ['eligible_outlets' => $eligibleOutletIds]
                    )
                ];
            }
        }
        
        // If we have state rules and customer has a state, return state ineligibility
        if ($stateRules->isNotEmpty() && $customerStateCode) {
            return [
                'success' => false,
                'message' => 'Discount not valid in your state (' . strtoupper($customerStateCode) . ')',
                'details' => $this->getLocationDetails(
                    'specific_state',
                    $customerOutletCode,
                    $customerStateCode,
                    ['eligible_states' => $stateRules->pluck('state_code')->toArray()]
                )
            ];
        }
        
        // If we have outlet rules, return outlet ineligibility
        if ($outletRules->isNotEmpty()) {
            $eligibleOutletIds = $outletRules->pluck('location_id')->toArray();
            
            if (!$customerOutletCode) {
                return [
                    'success' => false,
                    'message' => 'Discount only valid at specific outlets. Please select an outlet.',
                    'details' => $this->getLocationDetails(
                        'specific_outlet',
                        $customerOutletCode,
                        $customerStateCode,
                        ['eligible_outlets' => $eligibleOutletIds]
                    )
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Discount not valid at your selected outlet',
                    'details' => $this->getLocationDetails(
                        'specific_outlet',
                        $customerOutletCode,
                        $customerStateCode,
                        ['eligible_outlets' => $eligibleOutletIds]
                    )
                ];
            }
        }
        
        // Fallback for unexpected cases
        return [
            'success' => false,
            'message' => 'Discount not valid for your location (unknown reason)',
            'details' => $this->getLocationDetails(null, $customerOutletCode, $customerStateCode)
        ];
    }
    
    /**
     * Helper method to format location details consistently
     */
    private function getLocationDetails(
        ?string $locationType, 
        ?string $outletCode, 
        ?string $stateCode, 
        array $additionalDetails = []
    ): array {
        return array_merge([
            'location_type' => $locationType,
            'customer_location' => [
                'current_loc_code' => $outletCode,
                'state_code' => $stateCode,
            ]
        ], $additionalDetails);
    }
    
    /**
     * Get state names from state codes
     * 
     * @param array $stateCodes
     * @return array
     */
    private function getStateNames(array $stateCodes)
    {
        $stateMapping = Location::getStateCodeMapping();
        $stateNames = [];
        
        foreach ($stateCodes as $code) {
            $stateNames[$code] = $stateMapping[$code] ?? $code;
        }
        
        return $stateNames;
    }

    /**
     * Get outlet names from outlet codes
     * 
     * @param array $outletCodes
     * @return array
     */
    private function getOutletNames(array $outletCodes)
    {
        $outlets = Location::whereIn('outlet_code', $outletCodes)->get();
        $outletNames = [];
        
        foreach ($outletCodes as $code) {
            $outlet = $outlets->firstWhere('outlet_code', $code);
            $outletNames[$code] = $outlet ? $outlet->outlet_name : $code;
        }
        
        return $outletNames;
    }

    /**
     * Check usage rules for the voucher
     * 
     * @param int $customerId
     * @param ZQVoucher $voucher
     * @return array
     */
    public function checkUsageRules(int $customerId, ZQVoucher $voucher)
    {
        // Get the usage limit from the voucher
        $usageLimit = (int) $voucher->usage_limit;
        
        // Get the current usage count for this customer and voucher
        $usageCount = ZQVoucherRedemption::where('customer_id', $customerId)
            ->where('voucher_id', $voucher->id)
            ->where('status', 'redeemed')
            ->count();
        
        // Format the usage type description
        $usageTypeDesc = $this->getUsageTypeDescription($usageLimit);
        
        // If unlimited usage (usage_limit = 0), always allow
        if ($usageLimit === 0) {
            return [
                'success' => true,
                'message' => 'Discount code can be used unlimited times',
                'details' => [
                    'usage_type' => 'unlimited',
                    'usage_limit' => $usageLimit,
                    'usage_count' => $usageCount,
                    'usage_type_description' => $usageTypeDesc,
                    'remaining_uses' => 'unlimited'
                ]
            ];
        }
        
        // If user has reached or exceeded the limit
        if ($usageCount >= $usageLimit) {
            return [
                'success' => false,
                'message' => 'You have reached the usage limit for this discount code.',
                'details' => [
                    'usage_type' => $usageLimit === 1 ? 'one_time' : 'limited',
                    'usage_limit' => $usageLimit,
                    'usage_count' => $usageCount,
                    'usage_type_description' => $usageTypeDesc,
                    'remaining_uses' => 0
                ]
            ];
        }
        
        // User still has remaining uses
        $remainingUses = $usageLimit - $usageCount;
        return [
            'success' => true,
            'message' => $remainingUses === 1 
                ? 'This is your last use of this discount code' 
                : "You can use this discount code {$remainingUses} more times",
            'details' => [
                'usage_type' => $usageLimit === 1 ? 'one_time' : 'limited',
                'usage_limit' => $usageLimit,
                'usage_count' => $usageCount,
                'usage_type_description' => $usageTypeDesc,
                'remaining_uses' => $remainingUses
            ]
        ];
    }
    
    /**
     * Get a human-readable description of usage type based on the limit
     * 
     * @param int $usageLimit
     * @return string
     */
    private function getUsageTypeDescription(int $usageLimit)
    {
        if ($usageLimit === 0) {
            return 'Unlimited uses per customer';
        } elseif ($usageLimit === 1) {
            return 'One time use per customer';
        } else {
            return "Limited to {$usageLimit} uses per customer";
        }
    }

    /**
     * Check if customer has sufficient Advocado voucher count for this discount
     * 
     * @param int $customerId
     * @param string $discountCode
     * @return array
     */
    public function checkAdvocadoVoucherCount(int $customerId, string $discountCode)
    {
        try {
            // Get customer
            $customer = Customer::find($customerId);
            if (!$customer) {
                return [
                    'success' => false,
                    'message' => 'Customer not found.'
                ];
            }

            // Get voucher data from Advocado API
            $advocadoController = new AvocadoController(new AdvocadoService());
            $request = new Request(['apply_method' => 'I']); // 'I' for itemized
            
            $advocadoVouchersResponse = $advocadoController->getVouchersList($request, $customerId);
            // Extract data from JsonResponse
            $responseContent = $advocadoVouchersResponse->getContent();
            $responseData = json_decode($responseContent, true);
            
            if (!isset($responseData['data'])) {
                return [
                    'success' => false,
                    'message' => 'Unable to retrieve voucher information from Advocado.'
                ];
            }

            $vouchersData = $responseData['data'];
            // Find the specific voucher by discount code
            $targetVoucher = null;
            foreach ($vouchersData as $voucher) {
                if (isset($voucher['discount_code']) && $voucher['discount_code'] === $discountCode) {
                    $targetVoucher = $voucher;
                    break;
                }
            }

            if (!$targetVoucher) {
                return [
                    'success' => false,
                    'message' => 'This discount code is not available in your voucher list.'
                ];
            }

            // Check current voucher count
            $availableVouchers = (int) $targetVoucher['vouchers'];
            // Count how many times this discount is already applied in cart (itemized)
            $currentUsageInCart = Cart::where('user_id', $customerId)
                ->where('item_discount_code', $discountCode)
                ->count();


            if ($availableVouchers <= 0) {
                return [
                    'success' => false,
                    'message' => 'You have no vouchers available for this discount code.'
                ];
            }

            if ($currentUsageInCart >= $availableVouchers) {
                return [
                    'success' => false,
                    'message' => "You have reached the maximum usage limit for this voucher. Available: {$availableVouchers}, Currently used: {$currentUsageInCart}."
                ];
            }

            $remainingVouchers = $availableVouchers - $currentUsageInCart;
            return [
                'success' => true,
                'message' => "Voucher available. Remaining uses: {$remainingVouchers}",
                'details' => [
                    'available_vouchers' => $availableVouchers,
                    'current_usage_in_cart' => $currentUsageInCart,
                    'remaining_vouchers' => $remainingVouchers
                ]
            ];

        } catch (\Exception $e) {
            \Log::error('Error checking Advocado voucher count: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error checking voucher availability. Please try again.'
            ];
        }
    }

    /**
     * Redeem/consume a voucher on Advocado side to reduce the count
     * 
     * @param int $customerId
     * @param string $discountCode
     * @return void
     */
    public function redeemAdvocadoVoucher(int $customerId, string $discountCode)
    {
        try {
            // Get customer
            $customer = Customer::find($customerId);
            if (!$customer) {
                \Log::error("Customer not found for voucher redemption: {$customerId}");
                return;
            }

            // Find the Advocado voucher by discount code
            $advocadoVoucher = \App\Models\AdvocadoVouchers::whereHas('zdiscount.zq_vouchers', function($query) use ($discountCode) {
                $query->where('code', $discountCode);
            })->first();

            if (!$advocadoVoucher) {
                \Log::warning("Advocado voucher not found for discount code: {$discountCode}");
                return;
            }

            // Get Advocado service and generate required data
            $advocadoController = new AvocadoController(new AdvocadoService());
            $advocadoService = new AdvocadoService();
            
            $advocadoResponse = $advocadoService->getToken();
            $advocadoResponseArray = $advocadoResponse->json();
            $token = $advocadoResponseArray['access_token']['value'];

            // Generate multicommit ID
            $commit_data = ['token' => $token];
            $multicommit_id_request = $advocadoService->generateMulticommitID($commit_data);
            $multicommit_id = $multicommit_id_request['data'];

            // Get outlet ID (using the same logic as welcome voucher)
            $outletID = $advocadoController->getLocationsByCampaignId(
                $advocadoVoucher->campaign_id, 
                $commit_data, 
                @$customer->currentLocation->name ?? 'default'
            );

            // Prepare voucher redemption data
            $top_up_data = is_string($advocadoVoucher->top_up) 
                ? json_decode($advocadoVoucher->top_up, true) 
                : $advocadoVoucher->top_up;
            $optionId = $top_up_data[0]['id'] ?? null;

            if (!$optionId) {
                \Log::error("No option ID found for voucher redemption: {$advocadoVoucher->id}");
                return;
            }

            $transactionsRedemption = [[
                'campaignId' => $advocadoVoucher->campaign_id,
                'optionId' => $optionId,
                'campaignType' => 'voucher',
            ]];

            $data = [
                'token' => $token,
                'customerId' => $customer->crm_id,
                'multiCommitId' => $multicommit_id,
                'outletId' => $outletID,
                'cashierName' => 'Koppiku Cashier',
                'pin' => '8888',
                'receiptNo' => $customer->id . '_itemized_' . time(),
                'salesDateTime' => now()->toISOString(),
                'total' => 0, // No actual purchase amount for voucher redemption
                'terminalName' => 'Koppiku APP',
                'cardNo' => '', // Add missing cardNo field for Advocado API
                'transactionsTopup' => json_encode([]),
                'transactionsRedemption' => json_encode($transactionsRedemption),
                'salesDetails' => json_encode([]),
                'transactionsOffer' => json_encode([]),
            ];

            \Log::info('Redeeming Advocado voucher for itemized discount', [
                'customer_id' => $customerId,
                'discount_code' => $discountCode,
                'campaign_id' => $advocadoVoucher->campaign_id,
                'data' => $data
            ]);

            // Call Advocado API to redeem voucher
            $response = $advocadoService->transactRedemptionMulticommit($data);
            $responseArray = $response->json();

            if ($responseArray['code'] == 200 && $responseArray['status'] == 'success') {
                \Log::info('Advocado voucher redeemed successfully', [
                    'customer_id' => $customerId,
                    'discount_code' => $discountCode,
                    'response' => $responseArray
                ]);
            } else {
                \Log::error('Failed to redeem Advocado voucher', [
                    'customer_id' => $customerId,
                    'discount_code' => $discountCode,
                    'response' => $responseArray
                ]);
            }

        } catch (\Exception $e) {
            \Log::error('Error redeeming Advocado voucher: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'discount_code' => $discountCode,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Restore/refund a voucher on Advocado side to increase the count back
     * 
     * @param int $customerId
     * @param string $discountCode
     * @return void
     */
    private function restoreAdvocadoVoucher(int $customerId, string $discountCode)
    {
        try {
            // Get customer
            $customer = Customer::find($customerId);
            if (!$customer) {
                \Log::error("Customer not found for voucher restoration: {$customerId}");
                return;
            }

            // Find the Advocado voucher by discount code
            $advocadoVoucher = \App\Models\AdvocadoVouchers::whereHas('zdiscount.zq_vouchers', function($query) use ($discountCode) {
                $query->where('code', $discountCode);
            })->first();

            if (!$advocadoVoucher) {
                \Log::warning("Advocado voucher not found for restoration: {$discountCode}");
                return;
            }

            // Get Advocado service and generate required data
            $advocadoController = new AvocadoController(new AdvocadoService());
            $advocadoService = new AdvocadoService();
            
            $advocadoResponse = $advocadoService->getToken();
            $advocadoResponseArray = $advocadoResponse->json();
            $token = $advocadoResponseArray['access_token']['value'];

            // Generate multicommit ID
            $commit_data = ['token' => $token];
            $multicommit_id_request = $advocadoService->generateMulticommitID($commit_data);
            $multicommit_id = $multicommit_id_request['data'];

            // Get outlet ID
            $outletID = $advocadoController->getLocationsByCampaignId(
                $advocadoVoucher->campaign_id, 
                $commit_data, 
                @$customer->currentLocation->name ?? 'default'
            );

            // Prepare voucher restoration (top-up) data
            $top_up_data = is_string($advocadoVoucher->top_up) 
                ? json_decode($advocadoVoucher->top_up, true) 
                : $advocadoVoucher->top_up;
            $optionId = $top_up_data[0]['id'] ?? null;

            if (!$optionId) {
                \Log::error("No option ID found for voucher restoration: {$advocadoVoucher->id}");
                return;
            }

            $transactionsTopup = [[
                'campaignId' => $advocadoVoucher->campaign_id,
                'optionId' => $optionId,
                'campaignType' => 'voucher',
            ]];

            $data = [
                'token' => $token,
                'customerId' => $customer->crm_id,
                'multiCommitId' => $multicommit_id,
                'outletId' => $outletID,
                'cashierName' => 'Koppiku Cashier',
                'pin' => '8888',
                'receiptNo' => $customer->id . '_restore_' . time(),
                'salesDateTime' => now()->toISOString(),
                'total' => 0, // No actual purchase amount for voucher restoration
                'terminalName' => 'Koppiku APP',
                'transactionsTopup' => json_encode($transactionsTopup),
                'transactionsRedemption' => json_encode([]),
                'salesDetails' => json_encode([]),
                'transactionsOffer' => json_encode([]),
            ];

            \Log::info('Restoring Advocado voucher for removed itemized discount', [
                'customer_id' => $customerId,
                'discount_code' => $discountCode,
                'campaign_id' => $advocadoVoucher->campaign_id,
                'data' => $data
            ]);

            // Call Advocado API to restore voucher (using top-up to add it back)
            $response = $advocadoService->transactTopUpMulticommit($data);
            $responseArray = $response->json();

            if ($responseArray['code'] == 200 && $responseArray['status'] == 'success') {
                \Log::info('Advocado voucher restored successfully', [
                    'customer_id' => $customerId,
                    'discount_code' => $discountCode,
                    'response' => $responseArray
                ]);
            } else {
                \Log::error('Failed to restore Advocado voucher', [
                    'customer_id' => $customerId,
                    'discount_code' => $discountCode,
                    'response' => $responseArray
                ]);
            }

        } catch (\Exception $e) {
            \Log::error('Error restoring Advocado voucher: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'discount_code' => $discountCode,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Check the maximum discount amount allowed for this voucher
     * 
     * @param ZQVoucher $voucher
     * @param array $eligibleItems
     * @param ZDiscount $discount
     * @return array
     */
    public function checkMaximumDiscountAmount(ZQVoucher $voucher, array $eligibleItems, ZQVoucher $discount)
    {
        // For consistent handling, we'll work in cents throughout this method
        
        // Convert max_discount_amount from RM to cents (multiply by 100)
        $maxDiscountAmount = $voucher->max_discount_amount * 100;
        
        // Calculate the total value of eligible items (already in cents)
        $eligibleItemsTotal = 0;
        foreach ($eligibleItems as $item) {
            $eligibleItemsTotal += $item['total_price'];
        }
        
        // Get discount method from ZQVoucher instead of ZDiscount
        $discountMethod = $voucher->disc_method; // P, V, N, or Q from Zeoniq
        $discountValue = $voucher->discount_value; // Actual value from voucher configuration (in cents for V, N, Q)
        
        // Calculate potential discount amount based on method
        $potentialDiscountAmount = 0;
        switch ($discountMethod) {
            case 'P': // Percentage
                $potentialDiscountAmount = (($discountValue / 100) * $eligibleItemsTotal);
                break;
                
            case 'V': // Fixed Value (already in cents)
                $potentialDiscountAmount = $discountValue;
                // For fixed amount, ensure we don't discount more than the total
                if ($potentialDiscountAmount > $eligibleItemsTotal) {
                    $potentialDiscountAmount = $eligibleItemsTotal;
                }
                break;
                
            case 'N': // Net price per qty (net price in cents)
                // For net price, we calculate how much discount to give to reach the net price
                $totalQty = array_sum(array_column($eligibleItems, 'quantity'));
                if ($totalQty > 0) {
                    $regularPricePerUnit = ($eligibleItemsTotal / $totalQty);
                    $netPricePerUnit = $discountValue; // The net price we want to reach (in cents)
                    
                    // If net price is 0 or null, set a reasonable discount (e.g., 50% off)
                    if ($netPricePerUnit <= 0) {
                        $netPricePerUnit = $regularPricePerUnit * 0.5; // 50% of regular price
                    }
                    
                    $discountPerUnit = max(0, $regularPricePerUnit - $netPricePerUnit);
                    $potentialDiscountAmount = $discountPerUnit * $totalQty;
                }
                break;
                
            case 'Q': // Value per qty (discount value in cents)
                $totalQty = array_sum(array_column($eligibleItems, 'quantity'));
                $potentialDiscountAmount = $discountValue * $totalQty;
                break;
                
            case 'F': // Free item
                // Find the most expensive eligible item and make it free
                // Default to one free item only
                if (count($eligibleItems) > 0) {
                    // Sort items by price (highest first)
                    $sortedItems = $eligibleItems;
                    usort($sortedItems, function($a, $b) {
                        return $b['total_price'] <=> $a['total_price'];
                    });
                    
                    // Get the highest priced item's value - this will be the discount
                    // For free item, we always make the item free regardless of max_discount
                    $potentialDiscountAmount = $sortedItems[0]['total_price'];
                    
                    // For Free Item, we should bypass the max_discount_amount limit
                    // We'll handle this after the switch statement
                }
                break;
                
            case 'U': // Free Upsize
                $potentialDiscountAmount = 0;
                foreach ($eligibleItems as &$item) {  
                    $sizeModifier = null;
                    // Ensure 'modifiers' key exists and is an array
                    if (isset($item['modifiers']) && $item['modifiers'] instanceof \Illuminate\Database\Eloquent\Collection) {
                        $item['modifiers'] = $item['modifiers']->toArray(); // Convert to array
                    }
                    foreach ($item['modifiers'] as $modifier) {
                        if (stripos($modifier['modifier_group_title'] ?? '', "Size") !== false) {
                            $sizeModifier = $modifier;
                            break;
                        }
                    }                    
            
                    if ($sizeModifier) {
                        // Get upsize price difference
                        $upsizeDifference = $this->getUpsizePriceDifference($sizeModifier['modifier_code']) / 100;
                        if (!is_numeric($upsizeDifference) || $upsizeDifference <= 0) {
                            continue;
                        }
            
                        // Convert to cents and multiply by quantity
                        $discountAmount = $upsizeDifference * $item['quantity']; // Already in cents
                        $item['discount_amount'] = $discountAmount; 
                        $potentialDiscountAmount += $discountAmount;
                    }
                }
                
                break;                 
                
            default:
                $potentialDiscountAmount = 0;
        }
        
        // Apply maximum discount if necessary, except for Free Item and Free Upsize discount methods
        $finalDiscountAmount = $potentialDiscountAmount;
        $maxApplied = false;
        
        // Check if max discount should be applied (skip for Free Item and Free Upsize)
        $bypassMaxDiscount = in_array($discountMethod, ['F', 'U']);
        if (!$bypassMaxDiscount && $maxDiscountAmount > 0 && $potentialDiscountAmount > $maxDiscountAmount) {
            $finalDiscountAmount = $maxDiscountAmount;
            $maxApplied = true;
        }
        
        // Format values for response - ensure consistent formatting
        $formattedOriginalDiscount = $this->formatDiscountMethodValue($discountMethod, $discountValue);
        
        // When returning values in the response, convert max_discount_amount back to RM format for display
        $displayMaxDiscountAmount = $maxDiscountAmount / 100;
        
        // Ensure final_discount_amount is the actual cents amount for calculations
        return [
            'discount_method' => $discountMethod,
            'discount_value' => $discountValue,
            'formatted_discount' => $formattedOriginalDiscount,
            'eligible_items_total' => $eligibleItemsTotal, // Convert to RM
            'potential_discount_amount' => $potentialDiscountAmount, // Convert to RM
            'max_discount_amount' => $maxDiscountAmount > 0 ? $displayMaxDiscountAmount : null, // Convert to RM
            'max_discount_applied' => $maxApplied,
            'final_discount_amount' => $finalDiscountAmount, // Convert to RM
            'final_price_after_discount' => ($eligibleItemsTotal - $finalDiscountAmount), // Convert to RM
            'display_final_discount_amount' => $finalDiscountAmount // Convert to RM
        ];                
    }

    /**
     * Format the discount method and value for display
     * 
     * @param string $discountMethod
     * @param float|null $discountValue
     * @return string
     */
    private function formatDiscountMethodValue(?string $discountMethod, ?int $discountValue)
    {
        if (!$discountValue) {
            if ($discountMethod === 'F') return 'Free Item';
            if ($discountMethod === 'U') return 'Free Upsize';
            return 'N/A';
        }

        switch ($discountMethod) {
            case 'P':
                return "{$discountValue}%";
            case 'V':
                return "RM " . $this->formatPrice($discountValue);
            case 'N':
                return "RM " . $this->formatPrice($discountValue) . " net price per unit";
            case 'Q':
                return "RM " . $this->formatPrice($discountValue) . " off per unit";
            case 'F':
                return "Free Item";
            case 'U':
                return "Free Upsize (RM " . $this->formatPrice($discountValue) . " value)";
            default:
                return 'N/A';
        }
    }

    /**
     * Apply discount with ordering based on voucher configuration
     * 
     * @param ZQVoucher $voucher
     * @param array $eligibleItems
     * @param ZDiscount $discount
     * @param float $maxDiscountAmount
     * @return array
     */
    public function applyDiscountWithOrdering(ZQVoucher $voucher, array $eligibleItems, ZQVoucher $discount, float $maxDiscountAmount)
    {
        // Get the application order and method
        $applicationOrder = $voucher->apply_order ?? 'highest_to_lowest'; // Default to highest first
        
        // Map apply_method from database values to internal values
        $applyMethodMap = [
            'I' => 'item',
            'T' => 'transaction'
        ];
        $applyMethod = $applyMethodMap[$voucher->apply_method] ?? 'item'; // Default to item level
        
        // Sort items based on the application order
        $sortedItems = $this->sortItemsByPrice($eligibleItems, $applicationOrder);
        // Apply the discount based on the method
        if ($applyMethod === 'transaction') {
            return $this->applyTransactionLevelDiscount(
                $sortedItems, 
                $voucher, // Pass voucher instead of discount
                $maxDiscountAmount,
                $applicationOrder
            );
        } else {
            return $this->applyItemLevelDiscount(
                $sortedItems, 
                $voucher, // Pass voucher instead of discount
                $maxDiscountAmount,
                $applicationOrder
            );
        }
    }
    
    /**
     * Sort items by price based on application order
     * 
     * @param array $items
     * @param string $applicationOrder
     * @return array
     */
    private function sortItemsByPrice(array $items, string $applicationOrder)
    {
        // Create a copy of the items array
        $sortedItems = $items;
        
        // Sort the items
        usort($sortedItems, function($a, $b) use ($applicationOrder) {
            if ($applicationOrder === 'lowest_to_highest') {
                return $a['total_price'] <=> $b['total_price'];
            } else {
                return $b['total_price'] <=> $a['total_price'];
            }
        });
        
        return $sortedItems;
    }
    
    /**
     * Apply discount at the transaction level
     * 
     * @param array $sortedItems
     * @param ZQVoucher $voucher
     * @param float $maxDiscountAmount
     * @param string $applicationOrder
     * @return array
     */
    private function applyTransactionLevelDiscount(array $sortedItems, ZQVoucher $voucher, float $maxDiscountAmount, string $applicationOrder)
    {
        // Calculate total for all eligible items
        $totalValue = 0;
        foreach ($sortedItems as $item) {
            $totalValue += $item['total_price'];
        }
        
        // Get discount parameters
        $discountType = $voucher->discount_type; // Use the voucher's discount_type directly
        $discountValue = $voucher->discount_value;
        $discountMethod = $voucher->disc_method;
        
        // Calculate total discount amount
        $totalDiscountAmount = 0;
        
        switch ($discountMethod) {
            case 'P': // Percentage discount (discount_value is the percentage)
                $totalDiscountAmount = ($discountValue / 100) * $totalValue;
                break;
                
            case 'V': // Fixed Value (already in cents)
                $totalDiscountAmount = $discountValue; // Assuming $discountValue is already in RM (10.00)
                // Ensure discount doesn't exceed cart total
                $totalDiscountAmount = min($totalDiscountAmount, $totalValue);
                
                // Apply max discount cap if exists (e.g., RM10 max)
                if ($maxDiscountAmount > 0) {
                    $totalDiscountAmount = min($totalDiscountAmount, $maxDiscountAmount);
                }
                break;
                
            case 'N': // Net price per qty (net price in cents)
                // For net price, we calculate how much discount to give to reach the net price
                $totalQty = array_sum(array_column($sortedItems, 'quantity'));
                if ($totalQty > 0) {
                    $regularPricePerUnit = ($totalValue / $totalQty);
                    $netPricePerUnit = $discountValue; // The net price we want to reach (in cents)
                    
                    // If net price is 0 or null, set a reasonable discount (e.g., 50% off)
                    if ($netPricePerUnit <= 0) {
                        $netPricePerUnit = $regularPricePerUnit * 0.5; // 50% of regular price
                    }
                    
                    $discountPerUnit = max(0, $regularPricePerUnit - $netPricePerUnit);
                    $totalDiscountAmount = $discountPerUnit * $totalQty;
                }
                break;
                
            case 'Q': // Value per qty (discount value in cents)
                $totalQty = array_sum(array_column($sortedItems, 'quantity'));
                $totalDiscountAmount = $discountValue * $totalQty;
                break;
                
            case 'F': // Free item
                // Find the most expensive eligible item and make it free
                // Default to one free item only
                if (count($sortedItems) > 0) {
                    // Sort items by price (highest first)
                    $sortedItems = $sortedItems;
                    usort($sortedItems, function($a, $b) {
                        return $b['total_price'] <=> $a['total_price'];
                    });
                    
                    // Get the highest priced item's value - this will be the discount
                    // For free item, we always make the item free regardless of max_discount
                    $totalDiscountAmount = $sortedItems[0]['total_price'];
                    
                    // For Free Item, we should bypass the max_discount_amount limit
                    // We'll handle this after the switch statement
                }
                break;
                
                case 'U': // Free Upsize
                    $totalDiscountAmount = 0;
                    foreach ($sortedItems as &$item) {
                        $upsizeDifference = 0; // Default
                
                        // Get all modifiers
                        $modifiers = collect($item['modifiers'] ?? []);
                
                        // Find the 'Large Size' modifier (NM002)
                        $largeModifier = $modifiers->firstWhere('modifier_code', 'NM002');
                
                        if ($largeModifier) {
                            $largePriceAdjustment = (float) ($largeModifier['price'] ?? 0);
                
                            // Upsize discount is only the extra cost of the large
                            $upsizeDifference = $largePriceAdjustment;
                        }
                
                        $totalItemDiscount = $upsizeDifference * $item['quantity'];
                        $totalDiscountAmount += $totalItemDiscount;
                
                        // Apply the discount amount at the item level
                        $item['discount_amount'] = $totalItemDiscount;
                    }
                
                    $finalDiscountAmount = max($totalDiscountAmount, 0);
                
                    break;
                
            default:
                $totalDiscountAmount = 0;
        }
        
        // Apply maximum discount if necessary, except for Free Item and Free Upsize discount methods
        $finalDiscountAmount = $totalDiscountAmount;
        $maxApplied = false;
        
        // Check if max discount should be applied (skip for Free Item and Free Upsize)
        $bypassMaxDiscount = in_array($discountMethod, ['F', 'U']);
        if (!$bypassMaxDiscount && $maxDiscountAmount > 0 && $totalDiscountAmount > $maxDiscountAmount) {
            $finalDiscountAmount = $maxDiscountAmount;
            $maxApplied = true;
        }
        
        // Format values for response - ensure consistent formatting
        $formattedOriginalDiscount = $this->formatDiscountMethodValue($discountMethod, $discountValue);
        
        // When returning values in the response, convert max_discount_amount back to RM format for display
        $displayMaxDiscountAmount = $maxDiscountAmount / 100;
        // Calculate the discount distribution for each item (for compatibility)
        $itemsWithDiscount = [];
        
        // SPECIAL HANDLING FOR PERCENTAGE DISCOUNTS WITH MAX CAP
        if ($discountMethod === 'P' && $maxDiscountAmount > 0 && $totalDiscountAmount > $maxDiscountAmount) {
            // Sort items high-to-low first
            usort($sortedItems, function($a, $b) {
                return $b['total_price'] <=> $a['total_price'];
            });

            // Calculate in cents to avoid floating point errors
            $remainingCapCents = $maxDiscountAmount * 100;
            $totalValueCents = $totalValue * 100;

            foreach ($sortedItems as $item) {
                if ($remainingCapCents <= 0) break;
                
                $itemValueCents = $item['total_price'] * 100;
                $itemShare = (int)round(($itemValueCents / $totalValueCents) * $remainingCapCents);
                
                // Ensure we don't exceed remaining cap or item value
                $itemDiscountCents = min($itemShare, $remainingCapCents, $itemValueCents);
                
                $itemsWithDiscount[] = [
                    'cart_id' => $item['cart_id'],
                    'item_code' => $item['item_code'],
                    'item_title' => $item['item_title'],
                    'original_price' => $item['total_price'],
                    'discount_amount' => $itemDiscountCents / 100,
                    'final_price' => $item['total_price'] - ($itemDiscountCents / 100),
                    'discount_applied' => true,
                    'discount_type' => 'percentage_capped',
                    'is_free' => false,
                    'is_partial' => ($itemDiscount < $idealDiscounts[$item['cart_id']]),
                    'quantity' => $item['quantity']
                ];
                
                $remainingCapCents -= $itemDiscountCents;
            }
            
            $finalDiscountAmount = ($maxDiscountAmount * 100 - $remainingCapCents) / 100;
            $maxApplied = true;
        } 
        // ORIGINAL LOGIC FOR OTHER CASES
        else {
            for ($i = 0; $i < count($sortedItems); $i++) {
            // }
            // foreach ($sortedItems as $key => $item) {
                // echo $item['cart_id'];
                $itemProportion = $sortedItems[$i]['total_price'] / $totalValue;
                $itemDiscountAmount = ($finalDiscountAmount * $itemProportion);
                $itemsWithDiscount[] = [
                    'cart_id' => $sortedItems[$i]['cart_id'],
                    'item_code' => $sortedItems[$i]['item_code'],
                    'item_title' => $sortedItems[$i]['item_title'],
                    'original_price' => $sortedItems[$i]['total_price'],
                    'discount_amount' => $itemDiscountAmount,
                    'final_price' => $sortedItems[$i]['total_price'] - $itemDiscountAmount,
                    'discount_applied' => $itemDiscountAmount > 0,
                    'discount_type' => $voucher->discount_type === 'percentage' ? 'percentage' : 'fixed',
                    'is_free' => false,
                    'is_partial' => false,
                    'quantity' => $sortedItems[$i]['quantity']
                ];
            }
        }

        $totalOriginalPrice = array_sum(array_column($itemsWithDiscount, 'original_price'));
        $totalDiscountApplied = array_sum(array_column($itemsWithDiscount, 'discount_amount'));
        $totalFinalPrice = $totalOriginalPrice - $totalDiscountApplied;
        
        // Ensure final_discount_amount is the actual cents amount for calculations
        return [
            'application_method' => 'transaction',
            'application_order' => $applicationOrder,
            'discount_method' => $discountMethod,
            'discount_value' => $this->formatPrice($discountValue),
            'formatted_discount' => $formattedOriginalDiscount,
            'eligible_items_total' => $totalValue,
            'total_original_price' => $totalValue,
            'total_final_price' => in_array($discountMethod, ['U'])
                                ? $totalValue 
                                : $totalValue - $finalDiscountAmount,
            'potential_discount_amount' => $this->formatPrice($totalDiscountAmount / 100),
            'max_discount_amount' => $maxDiscountAmount > 0 ? $this->formatPrice($displayMaxDiscountAmount) : null,
            'max_discount_applied' => $maxApplied,
            'final_discount_amount' => $finalDiscountAmount,
            'total_discount_amount' => $finalDiscountAmount,
            'final_price_after_discount' => $this->formatPrice(($totalValue - $finalDiscountAmount) / 100),
            'display_final_discount_amount' => $this->formatPrice($finalDiscountAmount / 100),
            'items' => $itemsWithDiscount
        ];
    }
    
    /**
     * Apply discount at the item level
     * 
     * @param array $sortedItems
     * @param ZQVoucher $voucher
     * @param float $maxDiscountAmount
     * @param string $applicationOrder
     * @return array
     */
    private function applyItemLevelDiscount(array $sortedItems, ZQVoucher $voucher, float $maxDiscountAmount, string $applicationOrder)
    {
        // Get discount parameters
        $discountType = $voucher->discount_type; // Use the voucher's discount_type directly
        $discountValue = $voucher->discount_value;
        $discountMethod = $voucher->disc_method;
        
        // Apply discount to each item in order
        $itemsWithDiscount = [];
        $totalOriginalPrice = 0;
        $totalDiscountAmount = 0;
        $remainingMaxDiscount = $maxDiscountAmount;
        
        // For Free Item, specifically select the item based on the application order
        $freeItemSelected = false;
        
        if ($discountMethod === 'F') {
            // Sort based on the application order
            if ($applicationOrder === 'lowest_to_highest') {
                // Sort by price (lowest first)
                usort($sortedItems, function($a, $b) {
                    return $a['total_price'] <=> $b['total_price'];
                });
            } else {
                // Default to highest_to_lowest
                usort($sortedItems, function($a, $b) {
                    return $b['total_price'] <=> $a['total_price'];
                });
            }
        }
        
        foreach ($sortedItems as $item) {
            $totalOriginalPrice += $item['total_price'];
            
            // Calculate discount for this item
            $itemDiscount = 0;
            $discountType = 'regular';
            $isFullyDiscounted = false;
            
            // Special handling for Free Item discount - apply to highest priced item only
            if ($discountMethod === 'F' && !$freeItemSelected) {
                // Calculate the price per unit (important for items with quantity > 1)
                $pricePerUnit = $item['total_price'] / $item['quantity'];
                
                // For free item, make one unit free (even if there are multiple units)
                $itemDiscount = $pricePerUnit; 
                $discountType = 'free_item';
                $isFullyDiscounted = ($item['quantity'] == 1); // Only mark as fully free if quantity is 1
                $freeItemSelected = true;
            } 
            // Special handling for Free Upsize
            else if ($discountMethod === 'U') {
                $itemDiscount = min($discountValue, $item['total_price']);
                $discountType = 'upsize';
            }
            // Special handling for Net price per quantity
            else if ($discountMethod === 'N') {
                // Calculate the regular price per unit
                $regularPricePerUnit = $item['total_price'] / $item['quantity'];
                
                // The target net price per unit
                $netPricePerUnit = $discountValue;
                
                // If net price is 0 or very low, use 50% of regular price
                if ($netPricePerUnit <= 0) {
                    $netPricePerUnit = $regularPricePerUnit * 0.5; // 50% of regular price
                }
                
                // Calculate discount per unit (how much to reduce from regular price)
                $discountPerUnit = max(0, $regularPricePerUnit - $netPricePerUnit);
                
                // Total discount for all units of this item
                $potentialItemDiscount = $discountPerUnit * $item['quantity'];
                
                // Respect the maximum discount cap - items are already sorted by price based on apply_order
                // so we prioritize them in that order
                if ($potentialItemDiscount <= $remainingMaxDiscount) {
                    // Full discount for this item
                    $itemDiscount = $potentialItemDiscount;
                    $isPartial = false;
                } 
                else if ($remainingMaxDiscount > 0) {
                    // Partial discount (up to the remaining cap)
                    $itemDiscount = $remainingMaxDiscount;
                    $isPartial = true;
                }
                else {
                    // No discount left to apply
                    $itemDiscount = 0;
                    $isPartial = false;
                }
                
                // Update the remaining discount available
                $remainingMaxDiscount -= $itemDiscount;
                
                $discountType = 'net_price';
            }
            // Standard percentage or fixed discounts
            else if ($discountMethod !== 'F') {
                if ($voucher->discount_type === 'percentage') {
                    // Calculate potential discount for this item
                    $potentialItemDiscount = ($discountValue / 100) * $item['total_price'];
                    
                    // Respect the maximum discount cap - items are already sorted by price based on apply_order
                    if ($potentialItemDiscount <= $remainingMaxDiscount) {
                        // Full percentage discount for this item
                        $itemDiscount = $potentialItemDiscount;
                        $isPartial = false;
                    } 
                    else if ($remainingMaxDiscount > 0) {
                        // Partial discount (up to the remaining cap)
                        $itemDiscount = $remainingMaxDiscount;
                        $isPartial = true;
                        
                        // Calculate effective percentage for logging
                        $effectivePercentage = ($itemDiscount / $item['total_price']) * 100;
                    }
                    else {
                        // No discount left to apply
                        $itemDiscount = 0;
                        $isPartial = false;
                    }
                    
                    // Update the remaining discount available
                    $remainingMaxDiscount -= $itemDiscount;
                } else { // fixed, net_per_qty, value_per_qty
                    // Calculate potential discount for this item
                    $potentialItemDiscount = min($discountValue, $item['total_price']);
                    
                    // Respect the maximum discount cap - items are already sorted by price based on apply_order
                    if ($potentialItemDiscount <= $remainingMaxDiscount) {
                        // Full fixed discount for this item
                        $itemDiscount = $potentialItemDiscount;
                        $isPartial = false;
                    } 
                    else if ($remainingMaxDiscount > 0) {
                        // Partial discount (up to the remaining cap)
                        $itemDiscount = $remainingMaxDiscount;
                        $isPartial = true;
                    }
                    else {
                        // No discount left to apply
                        $itemDiscount = 0;
                        $isPartial = false;
                    }
                    
                    // Update the remaining discount available
                    $remainingMaxDiscount -= $itemDiscount;
                }
            }
            
            // Cap at remaining maximum discount
            if ($discountMethod !== 'F' && $discountMethod !== 'U') {
                $itemDiscount = min($itemDiscount, $remainingMaxDiscount);
            }
            
            // Add item with its discount
            $itemsWithDiscount[] = [
                'cart_id' => $item['cart_id'],
                'item_code' => $item['item_code'],
                'item_title' => $item['item_title'],
                'original_price' => $item['total_price'],
                'discount_amount' => $itemDiscount,
                'final_price' => $item['total_price'] - $itemDiscount,
                'discount_applied' => $itemDiscount > 0,
                'discount_type' => $discountType,
                'is_free' => $isFullyDiscounted,
                'is_partial' => $discountType === 'net_price' && isset($isPartial) ? $isPartial : 
                              (isset($isPartial) && ($voucher->discount_type === 'percentage' || $voucher->discount_type === 'fixed') ? $isPartial : false),
                'quantity' => $item['quantity']
            ];
            
            // Update totals
            $totalDiscountAmount += $itemDiscount;
            $remainingMaxDiscount -= $itemDiscount;
            
            // Stop if we've used all the available discount
            if ($remainingMaxDiscount <= 0 && $discountMethod !== 'F' && $discountMethod !== 'U') {
                break;
            }
        }
        
        // Calculate total discount from individual item discounts
        $sumDiscounts = 0;
        foreach ($itemsWithDiscount as $item) {
            $sumDiscounts += $item['discount_amount'];
        }
        
        // One last check to make absolutely sure we don't exceed the maximum discount
        if ($sumDiscounts > $maxDiscountAmount && $maxDiscountAmount > 0) {
            $ratio = $maxDiscountAmount / $sumDiscounts;
            $newSumDiscounts = 0;
            
            // Recalculate all discount amounts proportionally
            foreach ($itemsWithDiscount as &$item) {
                $item['discount_amount'] = ($item['discount_amount'] * $ratio);
                $item['final_price'] = $item['original_price'] - $item['discount_amount'];
                $newSumDiscounts += $item['discount_amount'];
            }
            
            // Update the total discount amount
            $sumDiscounts = $newSumDiscounts;
        }
        
        return [
            'application_method' => 'item',
            'application_order' => $applicationOrder,
            'total_original_price' => $totalOriginalPrice,
            'total_discount_amount' => $sumDiscounts,
            'total_final_price' => $totalOriginalPrice - $sumDiscounts,
            'items' => $itemsWithDiscount
        ];
    }

    /**
     * Get a human-readable description of the discount method
     * 
     * @param string $discountMethod
     * @return string
     */
    public function getDiscountMethodDescription(string $discountMethod)
    {
        switch ($discountMethod) {
            case 'P':
                return 'Percentage discount';
            case 'V':
                return 'Fixed amount discount';
            case 'N':
                return 'Net price per quantity';
            case 'Q':
                return 'Value per quantity discount';
            case 'F':
                return 'Free item';
            case 'U':
                return 'Free upsize';
            default:
                return 'Discount';
        }
    }

    /**
     * Record a discount redemption
     * 
     * @param int $customerId
     * @param ZQVoucher $voucher
     * @param float $appliedDiscount
     * @param array $discountApplication
     * @param int|null $orderId
     * @return ZQVoucherRedemption
     */
    public function recordRedemption(int $customerId, ZQVoucher $voucher, float $appliedDiscount, array $discountApplication, ?int $orderId = null)
    {
        // Remove any previous redemption(s) for this customer/voucher when recalculating
        // If an orderId is provided, clear both old pending and confirmed for this order
        // Otherwise, clear pending (no order) for this voucher
        try {
            $existing = ZQVoucherRedemption::where('customer_id', $customerId)
                ->where('voucher_id', $voucher->id);
            if (!is_null($orderId)) {
                $existing->where(function ($q) use ($orderId) {
                    $q->whereNull('order_id')->orWhere('order_id', $orderId);
                });
            } else {
                $existing->whereNull('order_id');
            }
            $existing->delete();
        } catch (\Throwable $t) {
            // non-blocking cleanup
        }

        // Create the redemption record
        $redemption = ZQVoucherRedemption::create([
            'voucher_id' => $voucher->id,
            'customer_id' => $customerId,
            'status' => 'confirmed',
            'order_id' => $orderId,
            'applied_discount' => $appliedDiscount,
            'discount_method' => $voucher->disc_method,
            'discount_type' => $voucher->discount_type,
            'affected_items' => $discountApplication['items']
        ]);
        
        return $redemption;
    }

    /**
     * Record a pending voucher redemption
     * 
     * @param int $customerId
     * @param ZQVoucher $voucher
     * @param float $appliedDiscount
     * @param array $discountApplication
     * @param int|null $cartId
     * @return ZQVoucherRedemption|null
     */
    public function recordPendingRedemption(int $customerId, ZQVoucher $voucher, float $appliedDiscount, array $discountApplication, ?int $cartId = null)
    {
        try {
            // Remove any existing pending redemption for this customer and voucher before recording a new one
            // try {
            //     ZQVoucherRedemption::where('customer_id', $customerId)
            //         ->where('voucher_id', $voucher->id)
            //         ->where('status', 'pending')
            //         ->whereNull('order_id')
            //         ->delete();
            // } catch (\Throwable $t) { /* ignore */ }

            // CRITICAL ENFORCEMENT: Ensure applied discount doesn't exceed maximum cap
            $originalAppliedDiscount = $appliedDiscount;
            
            if ($voucher->max_discount_amount > 0) {
                $maxDiscountCents = ($voucher->max_discount_amount * 100);
                
                if ($appliedDiscount > $maxDiscountCents) {
                    $appliedDiscount = $maxDiscountCents;
                }
            }

            // Extract just the items from the discount application
            $affectedItems = isset($discountApplication['items']) ? $discountApplication['items'] : [];
            
            // Prepare data for creation
            $data = [
                'voucher_id' => $voucher->id,
                'customer_id' => $customerId,
                'status' => 'pending',
                'order_id' => null, // Explicitly set to null for pending redemptions
                'cart_id' => $cartId,
                'applied_discount' => $appliedDiscount,
                'discount_method' => $voucher->disc_method,
                'discount_type' => $voucher->discount_type ?? 'discount',
                'affected_items' => json_encode($affectedItems)
            ];

            // Create a new redemption record in the database
            $redemption = ZQVoucherRedemption::create($data);
            
            return $redemption;
            
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Record a voucher redemption for a completed order
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function recordOrderRedemption(Request $request)
    {
        // Validate the request
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'order_id' => 'required|integer',
            'cart_ids' => 'sometimes|array',
            'voucher_id' => 'sometimes|exists:zq_vouchers,id',
            'applied_discount' => 'sometimes|numeric',
            'discount_data' => 'sometimes|array'
        ]);

        try {
            $customerId = $validated['customer_id'];
            $orderId = $validated['order_id'];
            $redemptions = [];
            
            // First, try to find any pending redemptions for this customer
            $pendingRedemptions = ZQVoucherRedemption::where('customer_id', $customerId)
                ->where('status', 'pending')
                ->whereNull('order_id')
                ->get();
                
            // If there are pending redemptions, update them
            if ($pendingRedemptions->isNotEmpty()) {
                foreach ($pendingRedemptions as $redemption) {
                    // Update the redemption with the order ID and change status to confirmed
                    $redemption->update([
                        'order_id' => $orderId,
                        'status' => 'confirmed'
                    ]);
                    
                    $redemptions[] = $redemption;
                }
                
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pending voucher redemptions confirmed successfully',
                    'data' => [
                        'redemption_count' => count($redemptions),
                        'redemptions' => $redemptions
                    ]
                ]);
            }
            
            // If no pending redemptions found but we have voucher details, create a new direct redemption
            if (isset($validated['voucher_id']) && isset($validated['applied_discount']) && isset($validated['discount_data'])) {
                // Get the voucher
                $voucher = ZQVoucher::findOrFail($validated['voucher_id']);
                
                // Record the redemption
                $redemption = $this->recordRedemption(
                    $validated['customer_id'],
                    $voucher,
                    $validated['applied_discount'],
                    $validated['discount_data'],
                    $validated['order_id']
                );
                
                return response()->json([
                    'status' => 'success',
                    'message' => 'Voucher redemption recorded successfully',
                    'data' => [
                        'redemption_id' => $redemption->id,
                        'voucher_code' => $voucher->code,
                        'applied_discount' => $redemption->applied_discount
                    ]
                ]);
            }
            
            // If neither pending redemptions nor direct voucher details found
            return response()->json([
                'status' => 'success',
                'message' => 'No voucher redemptions to record for this order',
                'data' => [
                    'order_id' => $orderId,
                    'customer_id' => $customerId
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error recording voucher redemption: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create default voucher rules for a ZDiscount
     * 
     * @param ZDiscount $discount
     * @return array
     */
    public function createDefaultVoucherRules(ZDiscount $discount)
    {
        try {
            // Map discount method to discount type
            $discountTypeMap = [
                'P' => 'percentage',
                'V' => 'fixed',
                'N' => 'net_per_qty',
                'Q' => 'value_per_qty',
                'F' => 'fixed', // Free item uses fixed discount logic
                'U' => 'fixed'  // Upsize uses fixed discount logic
            ];
            
            $discountType = $discountTypeMap[$discount->disc_method] ?? 'fixed';
            
            // Default value
            $discountValue = $discount->disc_value ?? 0;
            
            // For N (Net price per qty), if disc_value is null or 0, set a reasonable default
            // For this discount type, discountValue is the target net price, not the discount amount
            if ($discount->disc_method === 'N' && ($discountValue === 0 || $discountValue === null)) {
                // Set a default net price per quantity (e.g., 50% of regular price)
                // This is just a placeholder - you'd want to set this based on business rules
                $discountValue = 250; // Default to 2.50 RM net price for items
            }
            
            // Create voucher with default settings
            $voucher = ZQVoucher::create([
                'code' => $discount->disc_code,
                'description' => $discount->disc_desc,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'max_discount_amount' => 1000, // Default to 10 RM (1000 cents)
                'usage_limit' => null, // Unlimited by default
                'start_date' => now(),
                'end_date' => now()->addYear(),
                'status' => 'active',
                'apply_order' => 'highest_to_lowest',
                'source_flag' => $discount->source_flag,
                'apply_method' => $discount->apply_method,
                'disc_method' => $discount->disc_method,
                'base_flag' => $discount->base_flag,
                'member_flag' => $discount->member_flag,
            ]);
            
            // Create default rule for all products
            $voucher->products()->create([
                'product_id' => null // null means all products
            ]);
            
            // Create default rule for all locations
            $voucher->locations()->create([
                'location_type' => 'all'
            ]);
            
            return [
                'success' => true,
                'data' => $voucher
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to create voucher rules: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Apply discount to cart items
     * 
     * @param int $customerId
     * @param ZQVoucher $voucher
     * @param array $discountApplication
     * @return bool
     */
    public function applyDiscountToCart(int $customerId, ZQVoucher $voucher, array $discountApplication)
    {
        try {
            $applyStart = microtime(true);
            $this->logZeoniqPerf('apply_discount_to_cart_start', [
                'customer_id' => $customerId,
                'items_count' => count($discountApplication['items'] ?? []),
            ]);
            $maxDiscountRM = null;
            $maxDiscountCents = null;
            
            if ($voucher->max_discount_amount > 0) {
                $maxDiscountRM = $voucher->max_discount_amount;
                $maxDiscountCents = floor($maxDiscountRM * 100);
            }
    
            $cartIds = [];
            $cartItems = [];
            $totalDiscountableAmount = 0;
    
            // First pass: Calculate total potential discount and collect cart items
            foreach ($discountApplication['items'] as $item) {
                if (!isset($item['cart_id']) || !isset($item['discount_amount'])) {
                    continue;
                }
                
                $cartItem = Cart::without(['modifiers', 'product.images'])
                    ->where('user_id', $customerId)
                    ->where('id', $item['cart_id'])
                    ->first();
                
                if (!$cartItem) {
                    continue;
                }
                if ($voucher->disc_method === 'U') {
                    $cartItem->load('modifiers');
                }
                
                $cartIds[] = $cartItem->id;
                $itemDiscountAmount = 0;
                
                // Calculate base price total (excluding modifiers/add-ons/upsize)
                $basePriceTotal = $cartItem->base_price * $cartItem->quantity;
                $basePriceTotalCents = floor($basePriceTotal * 100);
    
                if ($voucher->disc_method === 'V') {
                    $fixedDiscountValue = $voucher->discount_value;
                    // Only discount the base price, not modifiers
                    $calculatedDiscount = min($fixedDiscountValue * 100, $basePriceTotalCents);
                    $itemDiscountAmount = $calculatedDiscount;
    
                    \Log::info('Fixed discount calculated', [
                        'cart_id' => $cartItem->id,
                        'basePriceTotal' => $basePriceTotal,
                        'fixedDiscount' => $fixedDiscountValue,
                        'calculatedDiscount' => $calculatedDiscount
                    ]);
                }
                else if ($voucher->disc_method === 'U') {
                    // Fixed: Improved modifier detection to handle both Collection and Array formats
                    $hasLargeSize = false;
                    
                    // Handle both Collection and Array formats for modifiers
                    $modifiersToCheck = $cartItem->modifiers;
                    if (is_a($modifiersToCheck, 'Illuminate\Database\Eloquent\Collection')) {
                        // Database collection format
                        $hasLargeSize = $modifiersToCheck->contains(function ($modifier) {
                            return ($modifier->modifier_group_code === 'NM01' || $modifier->modifier_group_title === 'Size Selection') &&
                                   ($modifier->modifier_code === 'NM002' || $modifier->modifier_title === 'Large');
                        });
                    } else {
                        // Array format - check using collect() helper
                        $hasLargeSize = collect($modifiersToCheck)->contains(function ($modifier) {
                            $modifierArray = is_array($modifier) ? $modifier : (is_object($modifier) ? $modifier->toArray() : $modifier);
                            return (($modifierArray['modifier_group_code'] ?? '') === 'NM01' || ($modifierArray['modifier_group_title'] ?? '') === 'Size Selection') &&
                                   (($modifierArray['modifier_code'] ?? '') === 'NM002' || ($modifierArray['modifier_title'] ?? '') === 'Large');
                        });
                    }
    
                    $upsizeDiscount = $hasLargeSize ? (float) ((\App\Models\Modifier::where('code', 'NM002')->first()->price_adjustment) ?? 0) : 0.00;
                    // Upsize discount is applied to the modifier price, not base price
                    $itemDiscountAmount = $upsizeDiscount * $cartItem->quantity * 100;
    
                    \Log::info('Upsize discount calculated', [
                        'cart_id' => $cartItem->id,
                        'hasLargeSize' => $hasLargeSize,
                        'upsizeDiscount' => $upsizeDiscount,
                        'itemDiscountAmount' => $itemDiscountAmount
                    ]);
                }
                else if ($voucher->disc_method === 'P') {
                    $percentageValue = $voucher->discount_value; // example: 30.00
                    // Only discount the base price, not modifiers
                    $calculatedDiscount = $basePriceTotalCents * ($percentageValue / 100);
                    $itemDiscountAmount = $calculatedDiscount;
    
                    \Log::info('Percentage discount calculated', [
                        'cart_id' => $cartItem->id,
                        'basePriceTotal' => $basePriceTotal,
                        'percentage' => $percentageValue,
                        'basePriceTotalCents' => $basePriceTotalCents,
                        'calculatedDiscount' => $calculatedDiscount
                    ]);
                }
    
                if ($item['is_free'] || ($item['discount_type'] === 'free_item')) {
                    if ($item['is_free']) {
                        // For free items, only discount the base price
                        $itemDiscountAmount = $basePriceTotalCents;
                    }
                }
    
                $cartItems[] = [
                    'cart_item' => $cartItem,
                    'original_discount' => $itemDiscountAmount,
                    'item_data' => $item
                ];
    
                $totalDiscountableAmount += $itemDiscountAmount;
            }
    
            // Check if total discount exceeds the limit and calculate distribution
            $finalTotalDiscount = $totalDiscountableAmount;
            if ($maxDiscountCents !== null && $totalDiscountableAmount > $maxDiscountCents) {
                $finalTotalDiscount = $maxDiscountCents;
            }
    
            \Log::info('Discount calculation summary', [
                'total_discountable' => $totalDiscountableAmount / 100,
                'max_discount_limit' => $maxDiscountCents ? $maxDiscountCents / 100 : 'No limit',
                'final_total_discount' => $finalTotalDiscount / 100,
                'cart_items_count' => count($cartItems)
            ]);
    
            // Distribute the final discount across cart items with spillover handling
            $remainingDiscount = $finalTotalDiscount;
            $distributedDiscounts = [];
    
            for ($i = 0; $i < count($cartItems); $i++) {
                $cartItemData = $cartItems[$i];
                $cartItem = $cartItemData['cart_item'];
                
                if ($remainingDiscount <= 0) {
                    $distributedDiscounts[$i] = 0;
                    continue;
                }
    
                // Calculate proportional discount for this item
                $proportionalDiscount = 0;
                // Fixed: For upsize discounts, use original discount amount directly instead of proportional distribution
                if ($voucher->disc_method === 'U') {
                    $proportionalDiscount = $cartItemData['original_discount'];
                } else {
                    if ($totalDiscountableAmount > 0) {
                        $proportionalDiscount = ($cartItemData['original_discount'] / $totalDiscountableAmount) * $finalTotalDiscount;
                    } else {
                        // If no discountable amount, distribute equally
                        $proportionalDiscount = $finalTotalDiscount / count($cartItems);
                    }
                }
    
                // Ensure we don't exceed the item's base price total (excluding modifiers)
                $basePriceTotalCents = round($cartItem->base_price * $cartItem->quantity * 100);
                $actualDiscount = min($proportionalDiscount, $basePriceTotalCents, $remainingDiscount);
                
                $distributedDiscounts[$i] = $actualDiscount;
                $remainingDiscount -= $actualDiscount;
            }
    
            // Handle spillover - distribute remaining discount to items that can accommodate it
            // Fixed: Skip spillover logic for upsize discounts as they are item-specific
            if ($voucher->disc_method !== 'U') {
                while ($remainingDiscount > 0) {
                    $spilloverDistributed = false;
                    
                    for ($i = 0; $i < count($cartItems); $i++) {
                        if ($remainingDiscount <= 0) break;
                        
                        $cartItem = $cartItems[$i]['cart_item'];
                        // Only check against base price total, not including modifiers
                        $basePriceTotalCents = round($cartItem->base_price * $cartItem->quantity * 100);
                        $currentDiscount = $distributedDiscounts[$i];
                        
                        // Check if this item can take more discount (only on base price)
                        $availableCapacity = $basePriceTotalCents - $currentDiscount;
                        if ($availableCapacity > 0) {
                            $spilloverAmount = min($remainingDiscount, $availableCapacity);
                            $distributedDiscounts[$i] += $spilloverAmount;
                            $remainingDiscount -= $spilloverAmount;
                            $spilloverDistributed = true;
                        }
                    }
                    
                    // If no spillover was distributed, break to avoid infinite loop
                    if (!$spilloverDistributed) {
                        break;
                    }
                }
            }
    
            // Apply the distributed discounts to cart items
            foreach ($cartItems as $index => $cartItemData) {
                $cartItem = $cartItemData['cart_item'];
                $item = $cartItemData['item_data'];
                $discountAmountCents = $distributedDiscounts[$index];
                $discountAmount = floor($discountAmountCents) / 100;
                
                // Get modifier total (add-ons/upsize) - these are NOT discounted
                $modifiers = \App\Models\CartModifier::where('cart_id', $cartItem->id)->get();
                $modifierTotal = $modifiers->sum('price');
                
                // Handle special upsize logic
                if ($voucher->disc_method === 'U') {
                    // Fixed: Improved modifier detection for updating cart modifiers
                    foreach ($modifiers as $cModifier) {
                        if (($cModifier->modifier_group_code === 'NM01' || $cModifier->modifier_group_title === 'Size Selection') && 
                            ($cModifier->modifier_code === 'NM002' || $cModifier->modifier_title === 'Large')) {
                            \App\Models\CartModifier::where('id', $cModifier->id)->update([
                                'modifier_before_redeem' => $cModifier->modifier_title,
                                'price' => 0.00
                            ]);
                        }
                    }
    
                    // Recalculate modifier total after upsize discount
                    $modifiers = \App\Models\CartModifier::where('cart_id', $cartItem->id)->get();
                    $modifierTotal = $modifiers->sum('price');
                    
                    // Total price = (base_price + modifiers) * quantity (upsize already handled in modifier price)
                    $totalPrice = number_format(($cartItem->base_price + $modifierTotal) * $cartItem->quantity, 2, '.', '');
    
                    \Log::info('Upsize total price adjusted', [
                        'cart_id' => $cartItem->id,
                        'newTotalPrice' => $totalPrice
                    ]);
                } else {
                    // For non-upsize discounts: total_price = (base_price * quantity - discount) + (modifier_total * quantity)
                    // Discount only applies to base price, modifiers remain unchanged
                    $basePriceTotal = $cartItem->base_price * $cartItem->quantity;
                    $discountedBaseTotal = max(0, $basePriceTotal - $discountAmount);
                    $totalPrice = number_format($discountedBaseTotal + ($modifierTotal * $cartItem->quantity), 2, '.', '');
                }
    
                // Calculate discounted price (base price only, excluding modifiers)
                $basePriceTotal = $cartItem->base_price * $cartItem->quantity;
                $discountedBaseTotal = max(0, $basePriceTotal - $discountAmount);
                $discountedPrice = $voucher->disc_method === 'U' ? 
                    $cartItem->base_price : 
                    number_format($discountedBaseTotal / $cartItem->quantity, 2, '.', '');
                $discountedPrice = max(0, $discountedPrice);
    
                \Log::info('Applying discount to cart item', [
                    'cart_id' => $cartItem->id,
                    'base_price' => $cartItem->base_price,
                    'base_price_total' => $cartItem->base_price * $cartItem->quantity,
                    'modifier_total' => $modifierTotal,
                    'original_total_price' => $cartItem->total_price,
                    'discount_amount' => $discountAmount,
                    'discounted_base_price' => $discountedPrice,
                    'final_total_price' => $totalPrice
                ]);
    
                // Check if this is an Item Level discount
                if ($voucher->apply_method === 'I') {
                    // For Item Level, use item-specific discount fields
                    $cartItem->update([
                        'item_voucher_id' => $voucher->id,
                        'item_discount_code' => $voucher->code,
                        'item_saved_discount_code' => $voucher->code,
                        'item_discount_type' => $voucher->discount_type,
                        'item_discount_amount' => $discountAmount,
                        // 'item_discounted_price' => $discountedPrice,
                        'total_price' => $totalPrice
                    ]);
                } else {
                    // For Transaction Level, use regular discount fields
                    $cartItem->update([
                        'voucher_id' => $voucher->id,
                        'discount_code' => $voucher->code,
                        'saved_discount_code' => $voucher->code,
                        'discount_type' => $voucher->discount_type,
                        'discount_amount' => $discountAmount,
                        // 'discounted_price' => $discountedPrice,
                        'total_price' => $totalPrice
                    ]);
                }
            }
    
            \Log::debug('FINAL_DISCOUNT_APPLICATION', [
                'voucher_code' => $voucher->code,
                'total_discount_cents' => $finalTotalDiscount,
                'total_discount_rm' => floor($finalTotalDiscount) / 100,
                'max_discount_cents' => $maxDiscountCents,
                'max_discount_rm' => $maxDiscountRM,
                'remaining_undistributed' => $remainingDiscount
            ]);
    
            $cartId = !empty($cartIds) ? $cartIds[0] : null;
    
            $this->recordPendingRedemption(
                $customerId,
                $voucher,
                $finalTotalDiscount,
                $discountApplication,
                $cartId
            );
            $this->logZeoniqPerf('apply_discount_to_cart_done', [
                'customer_id' => $customerId,
                'elapsed_ms' => (int) round((microtime(true) - $applyStart) * 1000),
            ]);
    
            return true;
            
        } catch (\Exception $e) {
            $this->logZeoniqPerf('apply_discount_to_cart_exception', [
                'customer_id' => $customerId,
                'message' => $e->getMessage(),
            ]);
            \Log::error('applyDiscountToCart error', ['exception' => $e]);
            return false;
        }
    }

    /**
     * Get existing transaction-level discount code applied on any cart item for a user
     */
    public function getExistingTransactionDiscountCode(int $customerId): ?string
    {
        try {
            $cartItemWithTxn = \App\Models\Cart::without(['modifiers', 'product.images'])
                ->where('user_id', $customerId)
                ->where(function ($q) {
                    $q->whereNotNull('discount_code')
                      ->orWhereNotNull('saved_discount_code')
                      ->orWhereNotNull('voucher_id');
                })
                ->first();

            if ($cartItemWithTxn) {
                if (!empty($cartItemWithTxn->discount_code)) {
                    return $cartItemWithTxn->discount_code;
                }
                if (!empty($cartItemWithTxn->saved_discount_code)) {
                    return $cartItemWithTxn->saved_discount_code;
                }
            }
        } catch (\Throwable $t) {
            // ignore and fall through
        }
        return null;
    }

    /**
     * Remove any transaction-level discounts and restore cart totals to an itemized-only baseline.
     * Keeps item-level discounts intact. Use before recalculating transactional discounts.
     */
    public function resetTransactionDiscountsToItemizedBaseline(int $customerId): void
    {
        try {
            $segmentStart = microtime(true);
            $cartItems = \App\Models\Cart::without(['modifiers', 'product.images'])
                ->where('user_id', $customerId)
                ->where(function ($q) {
                    $q->whereNotNull('discount_code')
                      ->orWhereNotNull('saved_discount_code')
                      ->orWhereNotNull('voucher_id');
                })
                ->get();
            $this->logZeoniqPerf('reset_transaction_baseline_loaded', [
                'customer_id' => $customerId,
                'rows' => $cartItems->count(),
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
            ]);

            foreach ($cartItems as $cartItem) {
                // Compute baseline total: non-discounted minus item-level discount (if any)
                $baselineTotal = (float) $cartItem->total_price_non_discounted;
                if (!empty($cartItem->item_discount_code)) {
                    $baselineTotal = max(0, ($baselineTotal - (float) $cartItem->item_discount_amount));
                }

                $baselineTotal = number_format($baselineTotal, 2, '.', '');

                $cartItem->update([
                    'voucher_id' => null,
                    'discount_code' => null,
                    'saved_discount_code' => null,
                    'discount_type' => null,
                    'discount_amount' => 0,
                    'discounted_price' => $baselineTotal,
                    'total_price' => $baselineTotal,
                ]);
            }
        } catch (\Throwable $t) {
            $this->logZeoniqPerf('reset_transaction_baseline_exception', [
                'customer_id' => $customerId,
                'message' => $t->getMessage(),
            ]);
            // swallow errors to avoid blocking discount flow
        }
    }

    /**
     * Re-apply all itemized discounts based on each cart item's saved itemized code.
     * This ensures itemized is up-to-date before applying transactional.
     */
    public function reapplyAllItemizedDiscounts(int $customerId): void
    {
        try {
            $segmentStart = microtime(true);
            $cartItems = \App\Models\Cart::without(['modifiers', 'product.images'])
                ->where('user_id', $customerId)
                ->whereNotNull('item_saved_discount_code')
                ->get();
            $this->logZeoniqPerf('reapply_itemized_loaded', [
                'customer_id' => $customerId,
                'rows' => $cartItems->count(),
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
            ]);

            foreach ($cartItems as $cartItem) {
                $code = trim((string) $cartItem->item_saved_discount_code);
                if ($code === '') { continue; }

                // Clean out old item-level fields before re-applying
                $cartItem->update([
                    'item_voucher_id' => null,
                    'item_discount_code' => null,
                    'item_discount_type' => null,
                    'item_discount_amount' => 0,
                    'item_discounted_price' => null,
                    'total_price' => $cartItem->total_price_non_discounted,
                ]);

                $req = new \Illuminate\Http\Request([
                    'customer_id' => $customerId,
                    'discount_code' => $code,
                    'cart_item_id' => $cartItem->id,
                ]);

                // Call the itemized flow; ignore response and errors to keep going
                try { $this->itemized_redeem($req); } catch (\Throwable $t) { /* continue */ }
            }
        } catch (\Throwable $t) {
            $this->logZeoniqPerf('reapply_itemized_exception', [
                'customer_id' => $customerId,
                'message' => $t->getMessage(),
            ]);
            // ignore
        }
    }

    /**
     * Remove discount from cart
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeDiscount(Request $request)
    {
        try {
            $removeStart = microtime(true);
            // Get customer ID from request or auth
            $customerId = $request->input('customer_id') ?? $request->user()->id ?? null;
            
            if (!$customerId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Customer ID is required'
                ], 400);
            }
    
            // Get ONLY cart items with transactional discounts
            $cartItems = \App\Models\Cart::without(['modifiers', 'product.images'])
                ->where('user_id', $customerId)
                ->where(function($query) {
                    $query->whereNotNull('voucher_id')
                          ->orWhereNotNull('discount_code')
                          ->orWhereNotNull('saved_discount_code');
                })
                ->get();
            $this->logZeoniqPerf('remove_discount_loaded', [
                'customer_id' => $customerId,
                'rows' => $cartItems->count(),
                'elapsed_ms' => (int) round((microtime(true) - $removeStart) * 1000),
            ]);
            
            if ($cartItems->isEmpty()) {
                return response()->json([
                    'status' => 'warning',
                    'message' => 'No transactional discount found in cart'
                ]);
            }
            
            // Gather all transactional voucher ids and codes on the cart
            $txnVoucherIds = $cartItems->pluck('voucher_id')->filter()->unique()->values()->all();
            $txnDiscountCodes = $cartItems->pluck('discount_code')->filter()->unique()->values()->all();
    
            $customer_check = \App\Models\Customer::where('id', $customerId)->first();
            $customer_check->advocado_active_voucher_id = null;
            $customer_check->save();
    
            // Clear saved transactional codes only
            \App\Models\Cart::where('user_id', $customerId)
                ->whereNotNull('saved_discount_code')
                ->update(['saved_discount_code' => null]);
        
            
            $totalDiscountAmount = 0;
            $updatedItems = [];
            
            // Remove transactional discount from each affected cart item ONLY
            foreach ($cartItems as $cartItem) {
                // compute baseline: original total minus existing itemized discount (if any)
                $baselineTotal = (float) $cartItem->total_price_non_discounted;
                if (!empty($cartItem->item_discount_code)) {
                    //goes to if
                    \Log::info('item_discount_amount total: ' . $cartItem->item_discount_amount);
                    $baselineTotal = max(0, $baselineTotal - (float) $cartItem->item_discount_amount);
                }
                $baselineTotal = number_format($baselineTotal, 2, '.', '');

                // total transactional discount being removed from this item
                $txnDiscountAmount = (float) $cartItem->discount_amount;
                $totalDiscountAmount += $txnDiscountAmount;

                //log baseline
                \Log::info('baselineTotal total: ' . $baselineTotal);

                // Update only transactional fields if there is discount_code
                if($cartItem->discount_code != null){
                    $cartItem->update([
                        'voucher_id' => null,
                        'discount_code' => null,
                        'saved_discount_code' => null,
                        'discount_type' => null,
                        'discount_amount' => 0,
                        'discounted_price' => $baselineTotal,
                            'total_price' => $baselineTotal,
                        ]);

                        $updatedItems[] = [
                            'cart_id' => $cartItem->id,
                            'item_title' => $cartItem->item_title,
                            'previous_txn_discount_amount' => $txnDiscountAmount,
                            'restored_price' => $baselineTotal,
                        ];
                }
                else{
                    $updatedItems[] = [
                        'cart_id' => $cartItem->id,
                        'item_title' => $cartItem->item_title,
                        'previous_txn_discount_amount' => $txnDiscountAmount,
                        'restored_price' => $cartItem->total_price_non_discounted,
                    ];
                }
             
            }
            
            // Find and delete any pending redemption records
            $pendingRedemptions = \App\Models\ZQVoucherRedemption::where('customer_id', $customerId)
                ->whereIn('voucher_id', $txnVoucherIds)
                ->where('status', 'pending')
                ->get();
            
            foreach ($pendingRedemptions as $redemption) {
                $redemption->delete();
            }
            
            // No re-application here; state is now itemized-only baseline
            return response()->json([
                'status' => 'success',
                'message' => 'Transactional discount removed from cart',
                'data' => [
                    'removed_voucher_ids' => $txnVoucherIds,
                    'removed_discount_codes' => $txnDiscountCodes,
                    'total_discount_removed' => $totalDiscountAmount,
                    'updated_items' => $updatedItems,
                    'redemptions_removed' => $pendingRedemptions->count()
                ]
            ]);
            
        } catch (\Exception $e) {
            $this->logZeoniqPerf('remove_discount_exception', [
                'customer_id' => $request->input('customer_id'),
                'message' => $e->getMessage(),
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to remove discount: ' . $e->getMessage()
            ], 500);
        }
    }

    public function removeDiscountItemized(Request $request)
    {
 
        // Validate the request
        $validated = $request->validate([
            'customer_id' => 'required',
            'cart_item_id' => 'required',
        ]);

        try {
            // Get customer ID from request or auth
            $customerId = $validated['customer_id'];
            $cartItemId = $validated['cart_item_id'];

            //check if there is item_discount_code
            $cartItem = \App\Models\Cart::where('id', $cartItemId)->first();
            if($cartItem->item_discount_code == null){
                return response()->json([
                    'status' => 'error',
                    'message' => 'No discount found'
                ], 404);
            }

            if (!$cartItem) {

                return response()->json([
                    'status' => 'error',
                    'message' => 'Cart item not found'
                ], 404);
            }
            
            // Get voucher information before removal
            $voucherInfo = [
                'voucher_id' => $cartItem->item_voucher_id,
                'discount_code' => $cartItem->item_discount_code
            ];

            // Restore voucher count on Advocado side before removing from cart
            // $this->restoreAdvocadoVoucher($customerId, $voucherInfo['discount_code']);
            
            // Calculate total discount amount being removed (both transaction and item level)
            $totalDiscountAmount = $cartItem->discount_amount + $cartItem->item_discount_amount;
                
            $product = ProductItem::where('code', $cartItem->item_code)->first();
            $menuItem = MenuItem::where('product_item_id', $product->id)->first();
    
            $totalPrice = $cartItem->total_price_non_discounted;

            if ($cartItem->item_voucher->disc_method == 'U') {

                $hasSizeSelection = collect($cartItem->modifiers)
                    ->firstWhere('modifier_group_code', 'NM01');
            
                if ($hasSizeSelection) {
                    if ($hasSizeSelection['modifier_code'] === 'NM002') {
                        $modifier = \App\Models\Modifier::where('code', 'NM002')->first();
                        
                        if ($modifier && $modifier->price_adjustment == $hasSizeSelection['price']) {
                            $totalPrice = ($cartItem->base_price * $cartItem->quantity);
                            
                        } else {
                            $totalPrice = (float) $cartItem->total_price + (($modifier->price_adjustment / 100) * $cartItem->quantity);
                        }
                    } elseif ($hasSizeSelection['modifier_code'] === 'NM001') {
                        $totalPrice = $cartItem->base_price * $cartItem->quantity;
                    }
                } else {
                    $totalPrice = $cartItem->base_price * $cartItem->quantity;
                }

            }

            if ($cartItem->item_voucher->disc_method == 'P') {
                $totalPrice = $cartItem->total_price_non_discounted;
            }

            if ($cartItem->item_voucher->disc_method == 'V') {
                $totalPrice = $cartItem->total_price_non_discounted;
            }

            // Clear only itemized discount fields for this item; leave transactional fields intact
            // If there is an active transactional discount, we keep its effect
            $cartItem->item_saved_discount_code = null;
            $cartItem->item_voucher_id = null;
            $cartItem->item_discount_code = null;
            $cartItem->item_discount_type = null;
            $cartItem->item_discount_amount = 0;
            $cartItem->item_discounted_price = null;

            // Recompute total_price for the item:
            // If there is a transactional discount present, keep current total_price as baseline (txn applies at cart/item level already)
            // Otherwise, revert to non-discounted
            if (!empty($cartItem->voucher_id) || !empty($cartItem->discount_code) || !empty($cartItem->saved_discount_code)) {
                // keep current total_price as is
            } else {
                $cartItem->total_price = $cartItem->total_price_non_discounted;
            }
            $cartItem->save();

            // Find and delete any pending redemption records for this specific itemized voucher only
            $pendingRedemptions = \App\Models\ZQVoucherRedemption::where('customer_id', $customerId)
                ->where('voucher_id', $voucherInfo['voucher_id'])
                ->where('status', 'pending')
                ->get();
            
            foreach ($pendingRedemptions as $redemption) {
                $redemption->delete();
            }
            
            return response()->json([
                'status' => 'success',
                'message' => 'Discount removed from cart',
                'data' => [
                    'removed_voucher_code' => $voucherInfo['discount_code'],
                    'total_discount_removed' => $totalDiscountAmount,
                    'updated_items' => $cartItem,
                    'redemptions_removed' => $pendingRedemptions->count()
                ]
            ]);
            
        } catch (\Exception $e) {
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to remove discount: ' . $e->getMessage() . ' on line ' . $e->getLine()
            ], 500);
        }
    }

    /**
     * Get the price difference between Regular and Large sizes
     *
     * @param array $product
     * @return float
     */
    private function getSizePriceDifference($product)
    {
        $regularPrice = 0;
        $largePrice = 0;
        $basePrice = floatval($product['price']);
        
        // Look for Size Selection modifier group
        foreach ($product['modifier_groups'] as $modifierGroup) {
            if ($modifierGroup['title'] === 'Size Selection') {
                // Find Regular and Large modifiers
                foreach ($modifierGroup['modifiers'] as $modifier) {
                    if ($modifier['title'] === 'Regular') {
                        $regularPrice = $basePrice + floatval($modifier['price_adjustment']);
                    } else if ($modifier['title'] === 'Large') {
                        $largePrice = $basePrice + floatval($modifier['price_adjustment']);
                    }
                }
                break; // Found the right modifier group, stop searching
            }
        }
        
        // Return the price difference between Large and Regular
        return ($largePrice - $regularPrice);
    }

    /**
     * Get eligible product IDs for the voucher
     * 
     * @param ZQVoucher $voucher
     * @return array Array of eligible product IDs, empty if all products are eligible
     */
    private function getEligibleProductIds($voucher)
    {
        $eligibleProductIds = [];
        
        // Check if voucher is for specific products
        if ($voucher->eligible_for_all_products == 0) {
            // Get eligible product IDs from voucher
            $eligibleProductIds = $voucher->eligibleProducts()->pluck('product_id')->toArray();
        }
        
        return $eligibleProductIds;
    }

    /**
     * Calculate discount based on voucher type and cart items
     *
     * @param ZQVoucher $voucher
     * @param array $cartItems
     * @return float
     */
    public function calculateDiscount($voucher, $cartItems)
    {
        // IMPORTANT: Early exit for free upsize discount
        if ($voucher->discount_method === 'U') {
            // Only use this logic, completely skip any other discount calculation
            $freeUpsizeDiscount = $this->calculateFreeUpsizeDiscount($cartItems);
            
            return $freeUpsizeDiscount;
        }
        
        // Existing percentage and fixed discount logic below
        // This should NOT run when discount_method is 'U'
        // ... existing code ...
    }

    /**
     * Calculate free upsize discount - the difference between Regular and Large prices
     * 
     * @param array $cartItems
     * @return float
     */
    private function calculateFreeUpsizeDiscount($cartItems)
    {
        $totalDiscount = 0;
        
        foreach ($cartItems as $item) {
            // Find price difference between Regular and Large sizes
            $priceDifference = 0;
            foreach ($item['product']['modifier_groups'] as $group) {
                if ($group['title'] === 'Size Selection') {
                    foreach ($group['modifiers'] as $mod) {
                        if ($mod['title'] === 'Large') {
                            // Found the Large price adjustment
                            $priceDifference = floatval($mod['price_adjustment']) * 100; // Convert to cents
                            break 2; // Exit both loops
                        }
                    }
                }
            }
            
            // Apply the discount (price difference * quantity)
            $totalDiscount += $priceDifference * $item['quantity'];
            
        }
        
        return $totalDiscount;
    }

    // Add this method to your controller
    public function applyFreeUpsizeDiscount($voucher, $cartItems)
    {
        
        $totalDiscount = 0;
        
        foreach ($cartItems as $item) {
            // Find Large price adjustment
            foreach ($item['product']['modifier_groups'] as $group) {
                if ($group['title'] === 'Size Selection') {
                    // Find the Large modifier
                    foreach ($group['modifiers'] as $mod) {
                        if ($mod['title'] === 'Large') {
                            // Calculate discount: large price adjustment * quantity
                            $largeAdjustment = floatval($mod['price_adjustment']) * 100; // Convert to cents
                            $itemDiscount = $largeAdjustment * $item['quantity'];
                            $totalDiscount += $itemDiscount;
                        }
                    }
                }
            }
        }
        
        return $totalDiscount;
    }
} 