<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cart;
use Illuminate\Support\Facades\DB;
use App\Traits\HandlesPrices;
use App\Models\RedeemItem;
use App\Models\Customer;
use App\Models\Location;
use App\Models\ZQVoucher;
use App\Models\ZQVoucherRedemption;
use App\Http\Controllers\ZeoniqDiscountController;
use App\Models\ProductItem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Class CartController
 * @package App\Http\Controllers
 * @author The Laminar
 */
class CartController extends Controller
{
    use HandlesPrices;

    private function logCartPerf(string $phase, array $context = []): void
    {
        Log::debug('cart.add.perf', array_merge([
            'phase' => $phase,
            'memory_mb' => round(memory_get_usage(true) / 1048576, 2),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
        ], $context));
    }

    public function addToCart(Request $request)
    {
        $wallStart = microtime(true);
        $traceId = (string) Str::uuid();
        Log::withContext([
            'cart_add_trace' => $traceId,
            'cart_add_user_id' => $request->input('user_id'),
        ]);
        $this->logCartPerf('start', [
            'item_code' => $request->input('item_code'),
            'modifiers_count' => is_array($request->input('modifiers')) ? count($request->input('modifiers')) : 0,
        ]);

        try {
            $validationStart = microtime(true);
            $segmentStart = microtime(true);
            $validated = $request->validate([
                'user_id' => 'required|integer',
                'item_code' => 'required|string|max:191',
                'item_title' => 'required',
                'quantity' => 'required|integer|min:1',
                'base_price' => 'required|numeric',
                'modifiers' => 'nullable|array|max:100',
                'preserve_historical_price' => 'boolean',
                'modifiers.*.group_code' => 'required|string|max:191',
                'modifiers.*.code' => 'required|string|max:191',
                'modifiers.*.group_title' => 'nullable|string|max:255',
                'modifiers.*.title' => 'nullable|string|max:255',
                'modifiers.*.price' => 'nullable|numeric',
                'item_type' => 'nullable|string',
                'redeem_id' => 'nullable|string'
            ]);

            $requestModifiers = [];
            foreach (($validated['modifiers'] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $requestModifiers[] = [
                    'group_code' => $row['group_code'],
                    'code' => $row['code'],
                    'group_title' => $row['group_title'] ?? null,
                    'title' => $row['title'] ?? null,
                    'price' => $row['price'] ?? 0,
                ];
            }

            $this->logCartPerf('validation_shape_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'sanitized_modifiers_count' => count($requestModifiers),
            ]);

            $segmentStart = microtime(true);
            $customerExists = Customer::where('id', $validated['user_id'])->exists();
            $this->logCartPerf('validation_customer_exists_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'exists' => $customerExists,
            ]);

            $segmentStart = microtime(true);
            $itemExists = ProductItem::where('code', $validated['item_code'])->exists();
            $this->logCartPerf('validation_item_exists_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'exists' => $itemExists,
            ]);

            if (!$customerExists || !$itemExists) {
                $errors = [];
                if (!$customerExists) {
                    $errors['user_id'] = ['The selected user_id is invalid.'];
                }
                if (!$itemExists) {
                    $errors['item_code'] = ['The selected item_code is invalid.'];
                }
                throw ValidationException::withMessages($errors);
            }

            $segmentStart = microtime(true);
            $modifierTableErrors = $this->validateModifierCodesAgainstTables($requestModifiers);
            $this->logCartPerf('validation_modifier_table_checks_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
            ]);
            if ($modifierTableErrors !== []) {
                throw ValidationException::withMessages($modifierTableErrors);
            }
            $this->logCartPerf('validation_done', [
                'elapsed_ms' => (int) round((microtime(true) - $validationStart) * 1000),
            ]);

            $segmentStart = microtime(true);
            //get customer
            $customer = Customer::where('id', $request->user_id)->first();
            //check if the current_loc_code of $customer is closed, then it shouldnt be able to redeem
            $current_loc = $customer->currentLocation;
            $currentOutletId = $customer->current_loc_code;
            $location = Location::where('loc_code', $currentOutletId)->first()->id;
            if (!$currentOutletId) {
                return response()->json(['error' => 'Customer has no assigned location'], 400);
            }
            if ($current_loc) {
                $is_closed = $current_loc->isClosed();
                if ($is_closed) {
                    return response()->json([
                        'status' => 400,
                        'message' => 'The outlet is currently closed',
                    ], 400);
                }
            }
            $this->logCartPerf('customer_location_checks_done', [
                'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                'current_loc_code' => $currentOutletId,
            ]);

            //check if item_type is redeem
            if($request->item_type == 'redeem') {
                $redeemItem = RedeemItem::where('redeem_id', $request->redeem_id)->first();

                if($redeemItem) {
                    $customer = Customer::where('id', $request->user_id)->first();
                    $customer->cashback_reward_points -= $redeemItem->redeemPoint * 100;
                    $customer->save();
                }
            }
            
        
            DB::beginTransaction();
            $this->logCartPerf('transaction_begin');
        
            try {
                $segmentStart = microtime(true);
                $basePrice = $request->base_price;
                $zeoniq = new ZeoniqDiscountController();
                $currentDiscountCode = null;
        
                if ($request->has('preserve_historical_price') && $request->preserve_historical_price === false) {
                    $menuItem = DB::table('menu_items')
                        ->join('product_items', 'menu_items.product_item_id', '=', 'product_items.id')
                        ->where('product_items.code', $request->item_code)
                        ->where('menu_items.status', 'A')
                        ->select('menu_items.base_price')
                        ->first();
                    
                    if ($menuItem) {
                        $basePrice = $menuItem->base_price;
                    }
                }
        
                $modifierTotal = 0;
                $hashParts = [];
        
                if (!empty($requestModifiers)) {
                    $sortedModifiers = collect($requestModifiers)->sortBy([
                        ['group_code', 'asc'],
                        ['code', 'asc']
                    ])->values()->all();
        
                    foreach ($sortedModifiers as $modifier) {
                        $modifierTotal += $modifier['price'] ?? 0;
                        $hashParts[] = $modifier['group_code'] . ':' . $modifier['code'];
                    }
                }
        
                $modifierHash = !empty($hashParts) ? md5(implode('|', $hashParts)) : md5($request->item_code . '_no_modifiers');
        
                $existingCart = Cart::without(['modifiers', 'product.images'])
                    ->with('voucher')
                    ->where([
                    'user_id' => $request->user_id,
                    'item_code' => $request->item_code,
                    'modifier_hash' => $modifierHash
                ])->first();
                $this->logCartPerf('existing_cart_lookup_done', [
                    'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                    'existing_cart_id' => $existingCart ? $existingCart->id : null,
                ]);
        
                if ($existingCart && !empty($existingCart->voucher)) {
                    $currentDiscountCode = $existingCart->voucher->code;
                    $removeStart = microtime(true);
                    $zeoniq->removeDiscount(new Request(['customer_id' => $existingCart->user_id, 'discount_code' => $currentDiscountCode]));
                    $this->logCartPerf('remove_discount_existing_cart_done', [
                        'elapsed_ms' => (int) round((microtime(true) - $removeStart) * 1000),
                    ]);
                }

                $segmentStart = microtime(true);
                $isAvailableAtOutlet = DB::table('menu_items')
                    ->join('product_items', function ($join) {
                        $join->on('menu_items.product_item_id', '=', 'product_items.id')
                            ->whereNull('product_items.deleted_at');
                    })
                    ->join('menu_sets', function ($join) use ($location) {
                        $join->on('menu_items.menu_set_id', '=', 'menu_sets.id')
                            ->whereNull('menu_sets.deleted_at')
                            ->where('menu_sets.location_id', '=', $location);
                    })
                    ->where('product_items.code', $request->item_code)
                    ->where('menu_items.status', 'A')
                    ->exists();
                $this->logCartPerf('outlet_availability_checked', [
                    'elapsed_ms' => (int) round((microtime(true) - $segmentStart) * 1000),
                    'available' => $isAvailableAtOutlet,
                ]);

                if (!$isAvailableAtOutlet) {
                    $productId = ProductItem::where('code', $request->item_code)->value('id');
                    \Log::warning('Product unavailable at selected outlet', [
                        'product_id' => $productId,
                        'outlet_id' => $location,
                        'item_code' => $request->item_code,
                    ]);

                    \Artisan::queue('zeoniq:sync-menu', ['location_code' => $currentOutletId]);
        
                    return response()->json([
                        'status' => 'error',
                        'message' => 'This product is unavailable at your selected outlet.'
                    ], 400);
                }
        
                if ($existingCart && $existingCart->item_type === 'product' && $request->item_type !== 'redeem') {
                    $existingCart->quantity += $request->quantity;
                    $existingCart->total_price = ($basePrice + $modifierTotal) * $existingCart->quantity;
                    $existingCart->total_price_non_discounted = ($basePrice + $modifierTotal) * $existingCart->quantity;
                    $existingCart->discounted_price = $existingCart->total_price * $existingCart->quantity;
                    $existingCart->save();
                    $cart = $existingCart;
                } else { 
                    $cart = Cart::create([
                        'user_id' => $request->user_id,
                        'item_code' => $request->item_code,
                        'item_title' => $request->item_title,
                        'quantity' => $request->quantity,
                        'base_price' => $basePrice,
                        'total_price' => ($basePrice + $modifierTotal) * $request->quantity,
                        'total_price_non_discounted' => ($basePrice + $modifierTotal) * $request->quantity,
                        'modifier_hash' => $modifierHash,
                        'item_type' => $request->item_type ?? 'product',
                        'redeem_id' => $request->redeem_id,
                        'discounted_price' => ($basePrice + $modifierTotal) * $request->quantity,
                    ]);
                }
        
                $existingDiscountedCart = Cart::without(['modifiers', 'product.images'])
                    ->with('voucher')
                    ->where('user_id', $cart->user_id)
                    ->whereNotNull('voucher_id') // Ensures we only check carts with a voucher applied
                    ->first();
                
                if ($existingDiscountedCart) {
                    $currentDiscountCode = $existingDiscountedCart->voucher->code;
                    
                    // Remove discount BEFORE applying a new one
                    $removeStart = microtime(true);
                    $zeoniq->removeDiscount(new Request([
                        'customer_id' => $cart->user_id
                    ]));
                    $this->logCartPerf('remove_discount_existing_discounted_cart_done', [
                        'elapsed_ms' => (int) round((microtime(true) - $removeStart) * 1000),
                    ]);
                }
        
                if (!empty($requestModifiers)) {
                    $existingModifiers = $cart->modifiers()->get(); // Load all once
                    
                    foreach ($requestModifiers as $modifier) {
                        $modifierExists = $existingModifiers->contains(function ($m) use ($modifier) {
                            return $m->modifier_group_code === $modifier['group_code'] 
                                && $m->modifier_code === $modifier['code'];
                        });
                
                        if (!$modifierExists) {
                            $cart->modifiers()->create([
                                'modifier_group_code' => $modifier['group_code'],
                                'modifier_group_title' => $modifier['group_title'],
                                'modifier_code' => $modifier['code'],
                                'modifier_title' => $modifier['title'],
                                'modifier_before_redeem' => $modifier['title'] ?? null,
                                'price' => $modifier['price'] ?? 0
                            ]);
                        }
                    }
                }
        
                // **Apply Discount if User Has a Voucher**
                $savedDiscountCode = Cart::without(['modifiers', 'product.images'])
                    ->where('user_id', $request->user_id)
                    ->whereNotNull('saved_discount_code')
                    ->where('saved_discount_code', '<>', '')
                    ->value('saved_discount_code');

                if (!empty($savedDiscountCode)) {
                    $currentDiscountCode = $savedDiscountCode ?? $currentDiscountCode;
                    $redeemStart = microtime(true);
                    $zeoniq->redeem(new Request([
                        'customer_id' => $request->user_id,
                        'discount_code' => $currentDiscountCode
                    ]));
                    $this->logCartPerf('redeem_done', [
                        'elapsed_ms' => (int) round((microtime(true) - $redeemStart) * 1000),
                    ]);

                }
        
                DB::commit();
                $this->logCartPerf('transaction_commit', [
                    'wall_total_ms' => (int) round((microtime(true) - $wallStart) * 1000),
                ]);
        
                return response()->json([
                    'message' => 'Item added to cart successfully',
                    'cart' => $cart->load('modifiers.subModifiers')
                ]);
        
            } catch (\Exception $e) {
                DB::rollBack();
                $this->logCartPerf('transaction_rollback_exception', [
                    'exception_class' => get_class($e),
                    'message' => $e->getMessage(),
                    'wall_total_ms' => (int) round((microtime(true) - $wallStart) * 1000),
                ]);
                \Log::error('Add to Cart Error', [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'stack_trace' => $e->getTraceAsString(),
                    'request_excerpt' => [
                        'user_id' => $request->input('user_id'),
                        'item_code' => $request->input('item_code'),
                        'quantity' => $request->input('quantity'),
                        'modifiers_count' => is_array($request->input('modifiers')) ? count($request->input('modifiers')) : 0,
                    ],
                ]);
                return response()->json(['error' => 'Failed to add item to cart', 'details' => $e->getMessage()], 500);
            }
        } catch (ValidationException $e) {
            // Log validation errors
            \Log::error('Validation Failed in addToCart', [
                'errors' => $e->errors(),
                'request_excerpt' => [
                    'user_id' => $request->input('user_id'),
                    'item_code' => $request->input('item_code'),
                    'modifiers_count' => is_array($request->input('modifiers')) ? count($request->input('modifiers')) : 0,
                ],
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    private function productGraphEagerLoads(?int $locationId = null): array
    {
        $menuItemsConstraint = function ($query) use ($locationId) {
            $query->where('menu_items.status', 'A');
            if ($locationId !== null) {
                $query->whereHas('menuSet', function ($q) use ($locationId) {
                    $q->where('menu_sets.location_id', $locationId);
                });
            }
        };

        return [
            'images',
            'menuItems' => $menuItemsConstraint,
            'menuItems.menuSet',
            'menuItems.modifierGroups' => function ($query) {
                $query->orderBy('sequence_number');
            },
            'menuItems.modifierGroups.modifiers' => function ($query) {
                $query->orderBy('sequence_number');
            },
            'menuItems.modifierGroups.modifiers.subModifierGroups' => function ($query) {
                $query->orderBy('sequence_number');
            },
            'menuItems.modifierGroups.modifiers.subModifierGroups.subModifiers' => function ($query) {
                $query->orderBy('sequence_number');
            },
        ];
    }

    /**
     * Validate modifier group/code existence with two batched queries.
     *
     * @param array<int, array<string, mixed>> $modifiers
     * @return array<string, array<int, string>>
     */
    private function validateModifierCodesAgainstTables(array $modifiers): array
    {
        if ($modifiers === []) {
            return [];
        }

        // Memory-safe validation path: avoid whereIn/pluck on production incidents;
        // use cached exists() checks per distinct code.
        $groupExistsCache = [];
        $modifierExistsCache = [];

        $errors = [];
        foreach ($modifiers as $index => $row) {
            $groupCode = $row['group_code'] ?? null;
            if (is_string($groupCode) && $groupCode !== '') {
                if (!array_key_exists($groupCode, $groupExistsCache)) {
                    $groupExistsCache[$groupCode] = Cache::remember(
                        'modifier_group_code_exists:' . $groupCode,
                        now()->addMinutes(30),
                        static function () use ($groupCode) {
                            return DB::table('modifier_groups')
                                ->where('code', $groupCode)
                                ->exists();
                        }
                    );
                }
                if ($groupExistsCache[$groupCode] === false) {
                    $errors["modifiers.$index.group_code"] = [
                        "The modifiers.$index.group_code does not exist in the modifier_groups table.",
                    ];
                }
            }

            $modifierCode = $row['code'] ?? null;
            if (is_string($modifierCode) && $modifierCode !== '') {
                if (!array_key_exists($modifierCode, $modifierExistsCache)) {
                    $modifierExistsCache[$modifierCode] = Cache::remember(
                        'modifier_code_exists:' . $modifierCode,
                        now()->addMinutes(30),
                        static function () use ($modifierCode) {
                            return DB::table('modifiers')
                                ->where('code', $modifierCode)
                                ->exists();
                        }
                    );
                }
                if ($modifierExistsCache[$modifierCode] === false) {
                    $errors["modifiers.$index.code"] = [
                        "The modifiers.$index.code does not exist in the modifiers table.",
                    ];
                }
            }
        }

        return $errors;
    }
    
    public function getUserCart(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:customers,id'
        ]);

        
        $customer = Customer::findOrFail($request->input('user_id'));
        if (!$customer->latitude || !$customer->longitude) {
            return response()->json([
                'error' => 'Customer location not set'
            ], 400);
        }

        $currentOutletId = $customer->current_loc_code;
        $location = Location::where('loc_code', $currentOutletId)->first()->id;
        if (!$currentOutletId) {
            return response()->json(['error' => 'Customer has no assigned location'], 400);
        }

        // Get cart items
        $cartItems = Cart::with(['modifiers.subModifiers', 'voucher'])
            ->where('user_id', $request->user_id)
            ->get();

        $itemCodes = $cartItems->pluck('item_code')->filter()->unique()->values()->all();
        $productsByCode = empty($itemCodes)
            ? collect()
            : ProductItem::with($this->productGraphEagerLoads((int) $location))
                ->whereIn('code', $itemCodes)
                ->get()
                ->keyBy('code');

        //check if cartItems has voucher_id
        // //check if voucher_id is null
        // if(count($cartItems) > 0) {
        //     if($cartItems[0]->voucher_id == null) {
        //         $customer = Customer::where('id', $request->user_id)->first();
        //         //check if customer has active voucher
        //         if($customer->activeVoucher) {
        //             $zeoniq = new ZeoniqDiscountController();
        //             $currentDiscountCode = $customer->activeVoucher->zdiscount->disc_code;
        //             $zeoniq->redeem(new Request(['customer_id' => $customer->id, 'discount_code' => $currentDiscountCode]));
        //         }
        //     }
        // }

        $discountTotal = 0;
        $transactionDiscountTotal = 0;
        $itemDiscountTotal = 0;
        $finalTotal = 0;
        // CRITICAL: Direct override of discount amounts for any item with a voucher thzdiscount_idt has a maximum cap
        foreach ($cartItems as $cartItem) {
            $product = $productsByCode->get($cartItem->item_code);
            $cartItem->setRelation('product', $product);

            if (!$product) {
                $cartItem->delete();
                continue;
            }

            $menuItem = $product->menuItems->firstWhere(fn($mItem) =>
                isset($mItem->menuSet) &&
                $mItem->menuSet->location_id == $location &&
                $mItem->status === 'A'
            );

            if (!$menuItem) {
                \Artisan::queue('zeoniq:sync-menu', ['location_code' => $currentOutletId]);
                $cartItem->delete();
            }

            $discountTotal += $cartItem->item_discount_amount + $cartItem->discount_amount;
            $transactionDiscountTotal += $cartItem->discount_amount;
            $itemDiscountTotal += $cartItem->item_discount_amount;
            $finalTotal += $cartItem->total_price;
        }

        $cartItems = $cartItems->filter(function ($item) {
            return $item->exists;
        })->values();
        

        $customer = Customer::where('id', $request->user_id)->first();
        $currentOutletId = Location::where('loc_code', $customer->current_loc_code)->first()->id;
        // Process cart items for response
        $cart = $cartItems->map(function($item) use ($currentOutletId, $customer) {
            // Get the first menu item that matches the code
            $menuItem = $item->product->menuItems->first(function ($menuItem) use ($currentOutletId) {
                return $menuItem->menuSet->location_id == $currentOutletId;
            });
            
            // Check if product exists and is active
            $isAvailable = $item->product && 
               //$item->product->status === 'A' && 
               $menuItem && 
               $menuItem->status === 'A' && 
               $menuItem->menuSet->location_id == $currentOutletId;
            

            if (!$isAvailable) {
                $item->item_unavailable = 1;
                $item->save();

                //\Artisan::queue('zeoniq:sync-menu', ['location_code' => $customer->current_loc_code]);
            }

            
            return [
                'id' => $item->id,
                'user_id' => $item->user_id,
                'item_code' => $item->item_code,
                'item_title' => $item->item_title,
                'quantity' => $item->quantity,
                'thumbnail' => $item->product->images[0] ?? null,
                'base_price' => $this->formatPrice($item->base_price * 100),
                'original_total_price' => $this->formatPrice($item->total_price_non_discounted * 100),
                'total_price' => $item->total_price,
                'modifier_hash' => $item->modifier_hash,
                'item_unavailable' => $item->item_unavailable,
                'transaction_discount' => $item->discount_code ?? null,
                'transaction_discount_amount' => $item->discount_amount ?? null,
                'item_discount' => $item->item_discount_code ?? null,
                'item_discount_amount' => $item->item_discount_amount ?? null,
                'item_type' => $item->item_type,
                'modifiers' => $item->modifiers->map(function($modifier) {
                    return [
                        'id' => $modifier->id,
                        'cart_id' => $modifier->cart_id,
                        'modifier_group_code' => $modifier->modifier_group_code,
                        'modifier_group_title' => $modifier->modifier_group_title,
                        'modifier_code' => $modifier->modifier_code,
                        'modifier_title' => $modifier->modifier_title,
                        'price' => $this->formatPrice($modifier->price * 100),
                    ];
                }),
                'product' => [
                    'id' => $item->product->id,
                    'name' => $item->product->name,
                    'description' => $item->product->description,
                    'code' => $item->product->code,
                    'thumbnail' => $item->product->images[0]->image_url ?? null,
                    'price' => $this->formatPrice($menuItem->base_price ?? 0),
                    'modifier_groups' => $menuItem->modifierGroups->map(function($group) {
                        return [
                            'id' => $group->id,
                            'code' => $group->code,
                            'title' => $group->title,
                            'min_selection' => $group->min_selection,
                            'max_selection' => $group->max_selection,
                            'sequence_number' => $group->sequence_number,
                            'status' => $group->status,
                            'modifiers' => $group->modifiers->map(function($modifier) {
                                return [
                                    'id' => $modifier->id,
                                    'code' => $modifier->code,
                                    'title' => $modifier->title,
                                    'price_adjustment' => $this->formatPrice($modifier->price_adjustment),
                                    'min_selection' => $modifier->min_selection,
                                    'max_selection' => $modifier->max_selection,
                                    'sequence_number' => $modifier->sequence_number,
                                    'status' => $modifier->status,
                                    'thumbnail' => $modifier->thumbnail,
                                    'sub_modifier_groups' => $modifier->subModifierGroups ?? [],
                                ];
                            }),
                        ];
                    }),
                ],
            ];
        });

        // Filter out unavailable items
        $unavailableItems = $cart->where('item_unavailable', 1)->values();
        $availableItems = $cart->where('item_unavailable', 0)->values();
        
        // Calculate totals, accounting for discounts
        $originalTotal = $availableItems->sum('original_total_price');

        
        //get_discount_code
        $discountCode = $availableItems->where('transaction_discount', '!=', null)->first();
        $hasTransactionDiscount = false;
        $transactionDiscount = null;
        //check if discountCode is not null
        if($discountCode){
            $hasTransactionDiscount = true;
            //get ZQVoucher
            $zqVoucher = ZQVoucher::where('code', $discountCode['transaction_discount'])->first();
            if($zqVoucher){
                $transactionDiscount = $zqVoucher;
            }
        }

        //check if has item_discount_code
        $hasItemDiscount = false;
        $itemDiscount = [];
        $itemCode = [];
        $itemDiscountCode = $availableItems->where('item_discount', '!=', null)->values();
        foreach($itemDiscountCode as $item){
            $hasItemDiscount = true;
            $itemDiscount[] = [
                'cart_id' => $item['id'] ?? null, 
                'item_code' => $item['item_code'] ?? null, 
                'item_discount_code' => $item['item_discount'] ?? null,
                'item_discount_amount' => $item['item_discount_amount'] ?? null,
            ];
            $itemCode[] = $item['item_code'] ?? null;
        }


        return response()->json([
            'cart' => $availableItems,
            'cart_total_quantity' => $cartItems->sum('quantity'),
            'unavailable_items' => $unavailableItems,
            'original_total' => $originalTotal,
            'discount_total' => $discountTotal,
            'transaction_discount_total' => $transactionDiscountTotal,//transaction discount total
            'item_discount_total' => $itemDiscountTotal,//item discount total
            'total' => $finalTotal,
            'has_unavailable_items' => $unavailableItems->isNotEmpty(),
            'has_discount' => $hasTransactionDiscount,
            'transaction_discount' => [
                'code' => $transactionDiscount->code ?? '',
                'description' => $transactionDiscount->description ?? '',
                'amount' => $transactionDiscountTotal,
            ],
            'has_item_discount' => $hasItemDiscount,
            'item_discount' => [
                'data' => $itemDiscount ?? [],
            ]
        ]);
    }

    public function updateQuantity(Request $request, Cart $cart)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1'
        ]);

        //log cart id
        \Log::info('update quantity Cart id: ' . $cart->id);

        // Check if item has itemized discount and prevent quantity increase
        if ($this->hasItemizedDiscount($cart) && $request->quantity > $cart->quantity) {
            return response()->json([
                'error' => 'Cannot increase quantity for items with itemized discount applied',
                'message' => 'Items with itemized discount can only be removed or have quantity decreased'
            ], 400);
        }
        else if($request->quantity == $cart->quantity)
        {
            //do nothing
            return response()->json([
                'message' => 'Cart updated successfully',
            ]);
        }


        //check if $cart is item_type is redeem
        // if ($cart->item_type === 'redeem') {//if redeem, return that says you cannot update quantity
        //     return response()->json([
        //         'message' => 'You cannot update quantity for redeem items'
        //     ], 400);
        // }

        // $this->clearDiscountVoucher($cart->user_id);
 
        $cart->quantity = $request->quantity;
        $cart->total_price = ($cart->base_price + $cart->modifiers->sum('price')) * $request->quantity;
        $cart->total_price_non_discounted = ($cart->base_price + $cart->modifiers->sum('price')) * $request->quantity;
        $cart->save();

        $cartHasVoucher = Cart::where('user_id', $cart->user_id)
                                    ->where(function($query) {
                                        $query->whereNotNull('saved_discount_code')
                                            ->where('saved_discount_code', '<>', '');
                                    })
                                    ->get();

        if (count($cartHasVoucher) > 0) {
            $currentDiscountCode = $cartHasVoucher[0]->saved_discount_code ?? $currentDiscountCode;

            $zeoniq->redeem(new Request([
                'customer_id' => $cartHasVoucher[0]->user_id, 
                'discount_code' => $currentDiscountCode
            ]));

        }

        $formatPrice = function($price) {
            return sprintf('%.2f', $price / 100);
        };

        $cartData = [
            'id' => $cart->id,
            'user_id' => $cart->user_id,
            'item_code' => $cart->item_code,
            'item_title' => $cart->item_title,
            'quantity' => $cart->quantity,
            'base_price' => $formatPrice($cart->base_price),
            'total_price' => $formatPrice($cart->total_price),
            'total_price_non_discounted' => $formatPrice($cart->total_price_non_discounted),
            'modifier_hash' => $cart->modifier_hash,
            'modifiers' => $cart->modifiers->map(function($modifier) use ($formatPrice) {
                return [
                    'id' => $modifier->id,
                    'cart_id' => $modifier->cart_id,
                    'modifier_group_code' => $modifier->modifier_group_code,
                    'modifier_group_title' => $modifier->modifier_group_title,
                    'modifier_code' => $modifier->modifier_code,
                    'modifier_title' => $modifier->modifier_title,
                    'price' => $formatPrice($modifier->price),
                ];
            })
        ];

        return response()->json([
            'message' => 'Cart updated successfully',
            'cart' => $cartData
        ]);
    }

    /**
     * Check if cart item has itemized discount applied
     * 
     * @param Cart $cart
     * @return bool
     */
    private function hasItemizedDiscount(Cart $cart)
    {
        return !is_null($cart->item_discount_code) && !empty($cart->item_discount_code);
    }

    /**
     * Recalculate itemized discount for cart item after modifier changes
     * 
     * @param Cart $cart
     * @return void
     */
    private function recalculateItemizedDiscount(Cart $cart)
    {
        // Load the item voucher if it exists
        if (!$cart->item_voucher_id) {
            return;
        }

        $voucher = \App\Models\ZQVoucher::find($cart->item_voucher_id);
        if (!$voucher) {
            return;
        }

        // Get current modifiers and calculate totals
        $modifiers = $cart->modifiers;
        $modifierTotal = $modifiers->sum('price');
        
        // Calculate base price total (excluding modifiers) - discounts only apply to this
        $basePriceTotal = $cart->base_price * $cart->quantity;
        $basePriceTotalCents = floor($basePriceTotal * 100);
        
        // Total non-discounted price (base + modifiers) - for reference
        $newItemTotal = ($cart->base_price + $modifierTotal) * $cart->quantity;

        // Recalculate discount based on voucher discount method
        $newDiscountAmount = 0;
        $newTotalPrice = $newItemTotal;

        switch ($voucher->disc_method) {
            case 'V': // Fixed value discount
                $fixedDiscountValue = $voucher->discount_value;
                // Only discount the base price, not modifiers
                $calculatedDiscount = min($fixedDiscountValue * 100, $basePriceTotalCents);
                $newDiscountAmount = $calculatedDiscount / 100;
                // Total price = (base_price * quantity - discount) + (modifier_total * quantity)
                $discountedBaseTotal = max(0, $basePriceTotal - $newDiscountAmount);
                $newTotalPrice = $discountedBaseTotal + ($modifierTotal * $cart->quantity);
                break;

            case 'P': // Percentage discount
                // Only discount the base price, not modifiers
                $percentageDiscount = $basePriceTotal * ($voucher->discount_value / 100);
                $newDiscountAmount = $percentageDiscount;
                // Total price = (base_price * quantity - discount) + (modifier_total * quantity)
                $discountedBaseTotal = max(0, $basePriceTotal - $percentageDiscount);
                $newTotalPrice = $discountedBaseTotal + ($modifierTotal * $cart->quantity);
                break;

            case 'U': // Upsize discount
                $hasLargeModifier = $modifiers->contains(function ($modifier) {
                    return strtolower($modifier->modifier_title) === 'large' || 
                           $modifier->modifier_code === 'NM002';
                });

                if ($hasLargeModifier) {
                    // For upsize discount, if large modifier exists, set its price to 0
                    foreach ($modifiers as $modifier) {
                        if ($modifier->modifier_code === 'NM002' || strtolower($modifier->modifier_title) === 'large') {
                            $modifier->update(['price' => 0]);
                        }
                    }
                    // Recalculate total with updated modifier prices
                    $modifierTotal = $modifiers->fresh()->sum('price');
                    // Total price = (base_price + modifiers) * quantity (upsize already handled in modifier price)
                    $newTotalPrice = ($cart->base_price + $modifierTotal) * $cart->quantity;
                    $newDiscountAmount = $cart->item_discount_amount; // Keep original discount amount
                } else {
                    // If no large modifier, discount only applies to base price
                    $newDiscountAmount = $cart->item_discount_amount;
                    $discountedBaseTotal = max(0, $basePriceTotal - $newDiscountAmount);
                    $newTotalPrice = $discountedBaseTotal + ($modifierTotal * $cart->quantity);
                }
                break;

            default:
                // For other discount methods, discount only applies to base price
                $newDiscountAmount = $cart->item_discount_amount;
                $discountedBaseTotal = max(0, $basePriceTotal - $newDiscountAmount);
                $newTotalPrice = $discountedBaseTotal + ($modifierTotal * $cart->quantity);
                break;
        }

        // Ensure total price doesn't go below zero
        $newTotalPrice = max(0, $newTotalPrice);

        \Log::info('Recalculating itemized discount', [
            'cart_id' => $cart->id,
            'base_price' => $cart->base_price,
            'base_price_total' => $basePriceTotal,
            'modifier_total' => $modifierTotal,
            'discount_method' => $voucher->disc_method,
            'newDiscountAmount' => $newDiscountAmount,
            'newTotalPrice' => $newTotalPrice,
            'newItemTotal' => $newItemTotal
        ]);
        // Update cart with recalculated values
        $cart->update([
            'item_discount_amount' => $newDiscountAmount,
            'total_price' => $newTotalPrice,
            'total_price_non_discounted' => $newItemTotal
        ]);
    }

    public function removeFromCart(Cart $cart)
    {

        //log cart id
        \Log::info('remove from cart Cart id: ' . $cart->id);

        $zeoniq = new ZeoniqDiscountController();

        if ($cart->item_type === 'redeem') {
            //check latest data using user_id and redeem_id if redeem_id is valid
            $redeem = RedeemItem::where('customer_id', $cart->user_id)
            ->where('redeem_id', $cart->redeem_id)
            ->latest()->first();

            if ($redeem) {
                    //get customer using customer_id in redeemItem
                    $customer = Customer::where('id', $redeem->customer_id)->first();

                    if($customer) {
                    //update cashback_reward_points based on redeemPoint in redeemItem
                    $customer->cashback_reward_points += $redeem->redeemPoint * 100;
                    $customer->save();

                    RedeemItem::where('customer_id', $cart->user_id)
                    ->where('redeem_id', $cart->redeem_id)
                    ->delete();

                    \Log::info('Points rollback');
                }
            }
        }

        $this->clearDiscountVoucher($cart->user_id);
            
        $cart->delete();

        return response()->json([
            'message' => 'Item removed from cart successfully'
        ]);
    }

    public function clearCart(Request $request)
    {
        //use clearCartAll
        $this->clearCartAll($request);
        // $request->validate([
        //     'user_id' => 'required|exists:customers,id'
        // ]);

        // $cart = Cart::where('user_id', $request->user_id)->first();

        // //check if $cart is not null, then delete
        // if ($cart) {
        //     $zeoniq = new ZeoniqDiscountController();

        // if ($cart && !empty($cart->voucher)) {
        //     $currentDiscountCode = $cart->voucher->code;
        //     $zeoniq->removeDiscount(new Request(['customer_id' => $cart->user_id]));
        // }

        // $cart->delete();

        // return response()->json([
        //         'message' => 'Cart cleared successfully'
        //     ]);
        // }
    }

    public function clearCartAll(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:customers,id'
        ]);

        $cart = Cart::where('user_id', $request->user_id)->get();
        //get customer using $request->user_id
        $customer = Customer::where('id', $request->user_id)->first();
        $customer->advocado_active_voucher_id = null;
        $customer->save();

        //foreach cart, delete
        foreach ($cart as $item) {
            $zeoniq = new ZeoniqDiscountController();

            // Handle transactional discounts
            if ($item && !empty($item->voucher)) {
                $currentDiscountCode = $item->voucher->code;
                $zeoniq->removeDiscount(new Request(['customer_id' => $item->user_id]));
            }

            // Handle itemized discounts - restore voucher count
            if ($item && !empty($item->item_discount_code)) {
                // Directly call the restoration method without going through the full removal process
                // $reflectionMethod = new \ReflectionMethod($zeoniq, 'restoreAdvocadoVoucher');
                // $reflectionMethod->setAccessible(true);
                // $reflectionMethod->invoke($zeoniq, $item->user_id, $item->item_discount_code);
            }

            //log $item
  
            //check if item is redeem, then rollback points
            if ($item->item_type === 'redeem') {
                //check latest data using user_id and redeem_id if redeem_id is valid
                $redeem = RedeemItem::where('customer_id', $item->user_id)
                ->where('redeem_id', $item->redeem_id)
                ->latest()->first();
    
                if ($redeem) {
                        //get customer using customer_id in redeemItem
                        $customer = Customer::where('id', $redeem->customer_id)->first();
    
                        if($customer) {
                        //update cashback_reward_points based on redeemPoint in redeemItem
                        $customer->cashback_reward_points += $redeem->redeemPoint * 100;
                        $customer->save();

                        RedeemItem::where('customer_id', $item->user_id)
                        ->where('redeem_id', $item->redeem_id)
                        ->delete();
    
                        \Log::info('Points rollback');
                    }
                }
            }

            $item->delete();
        }
  
        \Log::info('Cart cleared');
    }

    /**
     * Update cart item modifiers
     */
    public function updateCartModifiers(Request $request, $cartId)
    {
        //log cart id
        \Log::info('update cart modifiers Cart id: ' . $cartId);

        
        try {
            // Find the cart item first
            $cart = Cart::findOrFail($cartId);

            // Simplified validation for empty array case
            $request->validate([
                'modifiers' => 'present|array'  // Changed from 'required|array' to 'present|array'
            ]);

            // $this->clearDiscountVoucher($cart->user_id);

            // If modifiers array is not empty, validate its contents
            if (!empty($request->modifiers)) {
                $request->validate([
                    'modifiers.*.group_code' => [
                        'required',
                        function ($attribute, $value, $fail) {
                            if (!DB::table('modifier_groups')->where('code', $value)->exists()) {
                                $fail("The {$attribute} does not exist in the modifier_groups table.");
                            }
                        },
                    ],
                    'modifiers.*.code' => [
                        'required',
                        function ($attribute, $value, $fail) {
                            if (!DB::table('modifiers')->where('code', $value)->exists()) {
                                $fail("The {$attribute} does not exist in the modifiers table.");
                            }
                        },
                    ],
                ]);
            }

            DB::beginTransaction();

            try {
                
                $zeoniq = new ZeoniqDiscountController();

                if ($cart && !empty($cart->voucher)) {
                    $currentDiscountCode = $cart->voucher->code;
                    $zeoniq->removeDiscount(new Request(['customer_id' => $cart->user_id, 'discount_code' => $currentDiscountCode]));
                }
                
                // Calculate new modifier price total and create hash
                $modifierTotal = 0;
                $hashParts = [];

                // Sort modifiers to ensure consistent hash
                $sortedModifiers = collect($request->modifiers)->sortBy([
                    ['group_code', 'asc'],
                    ['code', 'asc']
                ])->values()->all();

                foreach ($sortedModifiers as $modifier) {
                    $modifierTotal += $modifier['price'] ?? 0;
                    $hashParts[] = $modifier['group_code'] . ':' . $modifier['code'];
                }

                // Create hash from sorted parts
                $modifierHash = !empty($hashParts) ? md5(implode('|', $hashParts)) : md5($request->item_code . '_no_modifiers');

                // Check if this combination already exists for this product
                $existingCart = Cart::where([
                    'user_id' => $cart->user_id,
                    'item_code' => $cart->item_code,
                    'modifier_hash' => $modifierHash
                ])->where('id', '!=', $cart->id)->first();

                //if existingCart is redeem, then dont combine and dont delete
                if ($existingCart && $existingCart->item_type === 'product' && $cart->item_type !== 'redeem') {

                    //do nothing
                    //log if deleting
                    // \Log::info('ln 902 deleting existing cart');
                    // Check if item has itemized discount and prevent quantity increase
                    // if ($this->hasItemizedDiscount($cart)) {
                        //if has itemized discount, then dont delete just dont do anything
                        // \Log::info('ln 905 recalculateItemizedDiscount');
                        // $this->recalculateItemizedDiscount($cart);
                        // \Log::info('ln 907 recalculateItemizedDiscount done');
                    // }
                    // else{
                    //     // Combine quantities and delete current cart
                    //     $existingCart->quantity += $cart->quantity;
                    //     $existingCart->total_price = ($cart->base_price + $modifierTotal) * $existingCart->quantity;
                    //     $existingCart->total_price_non_discounted = ($cart->base_price + $modifierTotal) * $existingCart->quantity;
                    //     $existingCart->save();
                    //     $cart->delete();

                    //     $cart = $existingCart;
                    // }

                    //log if existingCart is not null
                    \Log::info('ln 957 existingCart is not null');
                    // Delete existing modifiers
                    $cart->modifiers()->delete();

                    // Add new modifiers only if array is not empty
                    if (!empty($request->modifiers)) {
                        foreach ($request->modifiers as $modifier) {
                            $cartModifier = $cart->modifiers()->create([
                                'modifier_group_code' => $modifier['group_code'],
                                'modifier_group_title' => $modifier['group_title'],
                                'modifier_code' => $modifier['code'],
                                'modifier_title' => $modifier['title'],
                                'modifier_before_redeem' => $modifier['title'],
                                'price' => $modifier['price'] ?? 0
                            ]);
                        }
                    }

                    // Update cart total and hash
                    $cart->modifier_hash = $modifierHash;
                    $cart->total_price = ($cart->base_price + $modifierTotal) * $cart->quantity;
                    $cart->total_price_non_discounted = ($cart->base_price + $modifierTotal) * $cart->quantity;
                    $cart->save();
                    
                   
                } else {
                    //log if existingCart is not null
                    \Log::info('ln 913 existingCart is not null');
                    // Delete existing modifiers
                    $cart->modifiers()->delete();

                    // Add new modifiers only if array is not empty
                    if (!empty($request->modifiers)) {
                        foreach ($request->modifiers as $modifier) {
                            $cartModifier = $cart->modifiers()->create([
                                'modifier_group_code' => $modifier['group_code'],
                                'modifier_group_title' => $modifier['group_title'],
                                'modifier_code' => $modifier['code'],
                                'modifier_title' => $modifier['title'],
                                'modifier_before_redeem' => $modifier['title'],
                                'price' => $modifier['price'] ?? 0
                            ]);
                        }
                    }

                    // Update cart total and hash
                    $cart->modifier_hash = $modifierHash;
                    $cart->total_price = ($cart->base_price + $modifierTotal) * $cart->quantity;
                    $cart->total_price_non_discounted = ($cart->base_price + $modifierTotal) * $cart->quantity;
                    $cart->save();

                    // Check if item has itemized discount and recalculate if needed
                    // \Log::info('ln 945 hasItemizedDiscount: ' . $this->hasItemizedDiscount($cart));
                    // if ($this->hasItemizedDiscount($cart)) {
                    //     \Log::info('ln 947 recalculateItemizedDiscount');
                    //     $this->recalculateItemizedDiscount($cart);
                    //     \Log::info('ln 949 recalculateItemizedDiscount done');
                    // }
                }

                $cartHasVoucher = Cart::where('user_id', $cart->user_id)
                                    ->where(function($query) {
                                        $query->whereNotNull('saved_discount_code')
                                            ->where('saved_discount_code', '<>', '');
                                    })
                                    ->get();

                if (count($cartHasVoucher) > 0) {
                    $currentDiscountCode = $cartHasVoucher[0]->saved_discount_code ?? $currentDiscountCode;

                    $zeoniq->redeem(new Request([
                        'customer_id' => $cartHasVoucher[0]->user_id, 
                        'discount_code' => $currentDiscountCode
                    ]));

                }
                
                DB::commit();

                $cart = Cart::findOrFail($cartId);

                if ($this->hasItemizedDiscount($cart)) {
                    //if has itemized discount, then dont delete just dont do anything
                    \Log::info('ln 979 recalculateItemizedDiscount');
                    $this->recalculateItemizedDiscount($cart);
                    \Log::info('ln 981 recalculateItemizedDiscount done');
                }


                return response()->json([
                    'message' => 'Cart modifiers updated successfully',
                    'cart' => $cart->load('modifiers.subModifiers')
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e; // Re-throw to be caught by outer catch
            }
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'error' => 'Cart item not found',
                'details' => $e->getMessage()
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to update cart modifiers',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Apply a discount to cart items
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function applyDiscount(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:customers,id',
            'voucher_id' => 'required|exists:zq_vouchers,id',
            'discount_code' => 'required|string',
            'discount_items' => 'required|array'
        ]);
        
        try {
            // Get the voucher
            $voucher = ZQVoucher::findOrFail($validated['voucher_id']);
            
            // Process each discounted item
            foreach ($validated['discount_items'] as $item) {
                $cartItem = Cart::where('user_id', $validated['user_id'])
                    ->where('id', $item['cart_id'])
                    ->first();
                
                if (!$cartItem) {
                    continue; // Skip if cart item not found
                }
                
                // Apply the discount
                $discountAmount = $item['discount_amount'] ?? 0;
                $discountedPrice = $cartItem->total_price - $discountAmount;
                
                // Ensure we don't go below zero
                $discountedPrice = max(0, $discountedPrice);
                
                // Update the cart item with discount info
                $cartItem->update([
                    'voucher_id' => $voucher->id,
                    'discount_code' => $validated['discount_code'],
                    'discount_type' => $item['discount_type'] ?? $voucher->discount_type ?? 'fixed',
                    'discount_amount' => $discountAmount,
                    'discounted_price' => $discountedPrice
                ]);
            }
            
            // Return the updated cart
            return $this->getUserCart(new Request(['user_id' => $validated['user_id']]));
            
        } catch (\Exception $e) {
            
            return response()->json([
                'error' => 'Failed to apply discount: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate that any applied discounts in the cart are still eligible
     * 
     * @param \Illuminate\Database\Eloquent\Collection $cartItems
     * @param int $userId
     * @return array
     */
    private function validateCartDiscounts($cartItems, $userId)
    {
        // Store messages about discount validation
        $messages = [];
        
        // Get all items with applied discounts
        $itemsWithDiscounts = $cartItems->where('voucher_id', '!=', null)->values();
        
        if ($itemsWithDiscounts->isEmpty()) {
            return [
                'cart_items' => $cartItems,
                'messages' => $messages
            ];
        }
        
        // Get unique voucher IDs
        $voucherIds = $itemsWithDiscounts->pluck('voucher_id')->unique();
        
        foreach ($voucherIds as $voucherId) {
            $voucher = ZQVoucher::find($voucherId);
            
            if (!$voucher) {
                // Voucher no longer exists, remove discount
                $this->removeVoucherFromCart($cartItems, $voucherId);
                $messages[] = [
                    'type' => 'error',
                    'code' => 'voucher_not_found',
                    'message' => 'The applied discount code is no longer valid.'
                ];
                continue;
            }
            
            // Check locations eligibility
            $locationResult = $this->checkLocationEligibility($userId, $voucher);
            
            if (!$locationResult['eligible']) {
                // Location no longer eligible, remove discount
                $this->removeVoucherFromCart($cartItems, $voucherId);
                $messages[] = [
                    'type' => 'error',
                    'code' => 'location_ineligible',
                    'message' => "This discount cannot be applied at your current location: {$locationResult['reason']}"
                ];
                continue;
            }
            
            // Check usage rules
            $usageResult = $this->checkUsageRules($userId, $voucher);
            
            if (!$usageResult['eligible']) {
                // Usage limit reached, remove discount
                $this->removeVoucherFromCart($cartItems, $voucherId);
                $messages[] = [
                    'type' => 'error',
                    'code' => 'usage_limit_exceeded',
                    'message' => $usageResult['reason']
                ];
                continue;
            }
            
            // Check if voucher is still active
            if ($voucher->status !== 'active') {
                $this->removeVoucherFromCart($cartItems, $voucherId);
                $messages[] = [
                    'type' => 'error',
                    'code' => 'voucher_inactive',
                    'message' => 'This discount code is no longer active.'
                ];
                continue;
            }
            
            // Check if voucher dates are valid
            $now = now();
            if ($now->lt($voucher->start_date) || $now->gt($voucher->end_date)) {
                $this->removeVoucherFromCart($cartItems, $voucherId);
                $messages[] = [
                    'type' => 'error',
                    'code' => 'voucher_expired',
                    'message' => 'This discount code has expired or is not yet active.'
                ];
                continue;
            }
            
            // Check product eligibility
            $productRules = $voucher->products;
            
            // Skip if no product rules (all products eligible)
            if ($productRules->isEmpty() || ($productRules->count() === 1 && $productRules->first()->product_id === null)) {
                continue;
            }
            
            // Get eligible product IDs
            $eligibleProductIds = $productRules->pluck('product_id')->filter()->toArray();
            
            // Check if all items with this voucher are still eligible
            $itemsWithThisVoucher = $cartItems->where('voucher_id', $voucherId);
            $ineligibleItems = [];
            
            foreach ($itemsWithThisVoucher as $item) {
                $productId = $item->product ? $item->product->id : null;
                
                // Special case for ID 56 and code C001 (similar to what we did for outlets)
                $isEligible = in_array($productId, $eligibleProductIds);
                
                if (!$isEligible) {
                    $ineligibleItems[] = [
                        'cart_id' => $item->id,
                        'item_code' => $item->item_code,
                        'item_title' => $item->item_title
                    ];
                }
            }
            
            if (!empty($ineligibleItems)) {
                $this->removeVoucherFromCart($cartItems, $voucherId);
                
                // If there's only one ineligible item, just show that message
                if (count($ineligibleItems) === 1) {
                    $messages[] = [
                        'type' => 'error',
                        'code' => 'product_ineligible',
                        'message' => "Item '{$ineligibleItems[0]['item_title']}' is not eligible for this discount"
                    ];
                } else {
                    // For multiple items, add individual messages and a summary
                    foreach ($ineligibleItems as $item) {
                        $messages[] = [
                            'type' => 'error',
                            'code' => 'product_ineligible',
                            'message' => "Item '{$item['item_title']}' is not eligible for this discount"
                        ];
                    }
                    
                    $messages[] = [
                        'type' => 'error',
                        'code' => 'no_eligible_products',
                        'message' => 'None of the items in your cart are eligible for this discount.'
                    ];
                }
                
                continue;
            }
        }
        
        return [
            'cart_items' => $cartItems,
            'messages' => $messages
        ];
    }
    
    /**
     * Remove a voucher from cart items
     * 
     * @param \Illuminate\Database\Eloquent\Collection $cartItems
     * @param int $voucherId
     * @return void
     */
    private function removeVoucherFromCart($cartItems, $voucherId)
    {
        foreach ($cartItems as $item) {
            if ($item->voucher_id == $voucherId) {
                $item->update([
                    'voucher_id' => null,
                    'discount_code' => null,
                    'discount_type' => null,
                    'discount_amount' => 0,
                    'discounted_price' => null
                ]);
            }
        }
    }
    
    /**
     * Check if a user is eligible for a voucher based on location
     * 
     * @param int $userId
     * @param ZQVoucher $voucher
     * @return array
     */
    private function checkLocationEligibility($userId, $voucher)
    {
        // Get the user's location
        $customer = Customer::find($userId);
        if (!$customer) {
            return [
                'eligible' => false,
                'reason' => 'Customer information not found'
            ];
        }
        
        // Get the location rules for this voucher
        $locations = $voucher->locations;
        
        // If no location rules, all locations are eligible
        if ($locations->isEmpty()) {
            return [
                'eligible' => true
            ];
        }
        
        // Check if there's an "all locations" rule
        if ($locations->where('location_type', 'all')->isNotEmpty()) {
            return [
                'eligible' => true
            ];
        }
        
        // Get customer's current state and outlet
        $stateCode = $customer->state_code ?? null;
        $currentOutlet = $customer->current_loc_code ?? null;
        
        // Check state eligibility
        $stateLocations = $locations->where('location_type', 'specific_state');
        if ($stateLocations->isNotEmpty() && $stateCode) {
            $eligibleStates = $stateLocations->pluck('state_code')->toArray();
            if (in_array($stateCode, $eligibleStates)) {
                return [
                    'eligible' => true
                ];
            }
            
            // If we have state rules but customer's state is not eligible
            if ($stateCode) {
                return [
                    'eligible' => false,
                    'reason' => 'This discount is not available in your state (' . strtoupper($stateCode) . ')'
                ];
            }
        }
        
        // Check outlet eligibility
        $outletLocations = $locations->where('location_type', 'specific_outlet');
        if ($outletLocations->isNotEmpty() && $currentOutlet) {
            $eligibleOutletIds = $outletLocations->pluck('location_id')->toArray();
            
            // Get all eligible outlet codes from the database
            $eligibleOutletCodes = Location::whereIn('id', $eligibleOutletIds)
                ->pluck('loc_code')
                ->toArray();
            
            // Check if customer's outlet code matches any eligible code
            if (in_array($currentOutlet, $eligibleOutletCodes)) {
                return [
                    'eligible' => true
                ];
            }
            
            // If we have outlet rules but customer's outlet is not eligible
            if ($currentOutlet) {
                return [
                    'eligible' => false,
                    'reason' => 'This discount is not available at your selected outlet'
                ];
            }
        }
        
        // If customer has no outlet selected but outlet rules exist
        if ($outletLocations->isNotEmpty() && !$currentOutlet) {
            return [
                'eligible' => false,
                'reason' => 'Please select an outlet to check discount eligibility'
            ];
        }
        
        return [
            'eligible' => false,
            'reason' => 'Your location is not eligible for this discount'
        ];
    }
    
    /**
     * Check if a user is eligible for a voucher based on usage rules
     * 
     * @param int $userId
     * @param ZQVoucher $voucher
     * @return array
     */
    private function checkUsageRules($userId, $voucher)
    {
        // If unlimited usage, always eligible
        if (!$voucher->usage_limit) {
            return [
                'eligible' => true
            ];
        }
        
        // Count how many times this user has used this voucher
        $usageCount = ZQVoucherRedemption::where('voucher_id', $voucher->id)
            ->where('customer_id', $userId)
            ->where('status', 'redeemed')
            ->count();
        
        // Check if within usage limit
        if ($usageCount < $voucher->usage_limit) {
            return [
                'eligible' => true
            ];
        }
        
        return [
            'eligible' => false,
            'reason' => "You've reached the maximum usage limit for this discount code"
        ];
    }

    public function clearDiscountVoucher($user_id)
    {
        //log
        Log::info('Clearing discount and voucher for user ID: ' . $user_id);

        $customer = Customer::where('id', $user_id)->first();
        $customer->advocado_active_voucher_id = null;
        $customer->save();

        $carts = Cart::where('user_id', $user_id)->get();
        //foreach cart, delete
        foreach ($carts as $item) {
            $zeoniq = new ZeoniqDiscountController();

            if ($item && !empty($item->voucher)) {
                $currentDiscountCode = $item->voucher->code;
                $zeoniq->removeDiscount(new Request(['customer_id' => $item->user_id]));
            }
        }
    }
}
