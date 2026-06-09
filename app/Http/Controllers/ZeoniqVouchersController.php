<?php

namespace App\Http\Controllers;

use App\Models\ZVoucherType;
use App\Models\ZVoucher;
use App\Models\ZQVoucher;
use App\Services\ZeoniqService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Exception;
use App\Models\ProductItem;
use App\Models\MenuCategory;
use App\Models\Location;
use App\Models\ZDiscount;

class ZeoniqVouchersController extends Controller
{
    protected $zeoniqService;
    private $z_voucher_type_model;
    private $z_voucher_model;
    private $z_discount_model;
    private $zq_voucher_model;

    public function __construct(ZeoniqService $zeoniqService, ZVoucherType $z_voucher_type_model, ZVoucher $z_voucher_model, ZDiscount $z_discount_model, ZQVoucher $zq_voucher_model)
    {
        $this->zeoniqService = $zeoniqService;
        $this->z_voucher_type_model = $z_voucher_type_model;
        $this->z_voucher_model = $z_voucher_model;
        $this->z_discount_model = $z_discount_model;
        $this->zq_voucher_model = $zq_voucher_model;
    }

    public function voucherTypesIndex(Request $request)
    {
        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->z_voucher_type_model->search($search);
        $query->orderBy($sortBy, $sortDirection);
        if($perPage == -1){
            $voucherTypes = $query->get();
        }else{  
            $voucherTypes = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.z_voucher_types.index', compact('voucherTypes', 'perPage'));
    }


    public function syncVoucherTypes()
    {
        try {
            // Get voucher types from Zeoniq API with specific filter format
            $response = $this->zeoniqService->getVoucherTypes(
                rowVersion: "12345678",  // As per your requirement
                filter: null,
                pageSize: 0
            );

            if (!isset($response['Result']) || !is_array($response['Result'])) {
                throw new Exception('Invalid response from Zeoniq API');
            }

            $count = 0;
            foreach ($response['Result'] as $voucherType) {
                ZVoucherType::updateOrCreate(
                    ['VchTypCode' => $voucherType['VchTypCode']],
                    [
                        'VchTypDesc' => $voucherType['VchTypDesc'],
                        'ApplyMethod' => $voucherType['ApplyMethod'],
                        'ValueType' => $voucherType['ValueType'],
                        'DefVchValue' => $voucherType['DefVchValue'],
                        'InterfaceCode' => $voucherType['InterfaceCode'],
                        'CreatedDate' => $voucherType['CreatedDate'],
                        'LastRevDate' => $voucherType['LastRevDate']
                    ]
                );
                $count++;
            }

            return redirect()->route('admin.z_voucher_types.index')
                ->with('success', "Successfully synced {$count} voucher types from Zeoniq");
        } catch (Exception $e) {
            \Log::error('Voucher Types Sync Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('admin.z_voucher_types.index')
                ->with('error', 'Failed to sync voucher types: ' . $e->getMessage());
        }
    }

    public function vouchersIndex(Request $request)
    {
        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->z_voucher_model->search($search);
        $query->orderBy($sortBy, $sortDirection);
        if($perPage == -1){
            $vouchers = $query->get();
        }else{  
            $vouchers = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.z_vouchers.index', compact('vouchers', 'perPage'));
    }

    public function syncVouchers()
    {
        try {
            // Get vouchers from Zeoniq API
            $response = $this->zeoniqService->getVouchers(
                rowVersion: "12345678",
                filter: null,
                pageSize: 0
            );

            if (!isset($response['Result']) || !is_array($response['Result'])) {
                throw new Exception('Invalid response from Zeoniq API');
            }

            $count = 0;
            foreach ($response['Result'] as $voucher) {
                ZVoucher::updateOrCreate(
                    ['VoucherNo' => $voucher['VoucherNo']],
                    [
                        'BarcodeNo' => $voucher['BarcodeNo'],
                        'VchTypCode' => $voucher['VchTypCode'],
                        'EffectiveDate' => $voucher['EffectiveDate'],
                        'ExpiryDate' => $voucher['ExpiryDate'],
                        'ApplyMethod' => $voucher['ApplyMethod'],
                        'ValueType' => $voucher['ValueType'],
                        'VchValue' => $voucher['VchValue'],
                        'StatusFlag' => $voucher['StatusFlag'],
                        'Remarks' => $voucher['Remarks'],
                        'CreatedDate' => $voucher['CreatedDate'],
                        'LastRevDate' => $voucher['LastRevDate']
                    ]
                );
                $count++;
            }

            return redirect()->route('admin.z_vouchers.index')
                ->with('success', "Successfully synced {$count} vouchers from Zeoniq");
        } catch (Exception $e) {
            \Log::error('Vouchers Sync Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('admin.z_vouchers.index')
                ->with('error', 'Failed to sync vouchers: ' . $e->getMessage());
        }
    }

    /* ZQ */
    

    public function zqvouchersIndex(Request $request)
    {
        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->zq_voucher_model->with(['products', 'locations', 'redemptions'])->search($search);
        $query->orderBy($sortBy, $sortDirection);
        if($perPage == -1){
            $vouchers = $query->get();
        }else{  
            $vouchers = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.zq_vouchers.index', compact('vouchers', 'perPage'));
    }

    public function zqeditVoucher(ZQVoucher $voucher)
    {
        // Eager load with specific columns
        $voucher->load(['locations' => function($query) {
            $query->select('id', 'voucher_id', 'location_type', 'state_code');
        }]);
        
        // Get states
        $states = Location::query()
            ->select('state_code')
            ->where('is_active', 1)
            ->whereNotNull('state_code')
            ->groupBy('state_code')
            ->orderBy('state_code')
            ->pluck('state_code')
            ->map(function($stateCode) {
                return [
                    'id' => $stateCode,
                    'name' => getStateName($stateCode)
                ];
            });
        
        
        // Get all available products and locations
        $products = ProductItem::where('status', 'A')
            ->orderBy('name')
            ->get();
        
        $locations = Location::where('is_active', 1)
            ->where('with_menu', 1)
            ->orderBy('name')
            ->get();

        return view('admin.pages.zq_vouchers.edit', compact('voucher', 'products', 'locations', 'states'));
    }

    public function zqupdateVoucher(Request $request, ZQVoucher $voucher)
    {
        // Add fallback for discount_type if it's missing
        if (!$request->has('discount_type') || empty($request->discount_type)) {
            // Map discount method to discount type
            $discountTypeMap = [
                'P' => 'percentage',
                'V' => 'fixed',
                'N' => 'net_per_qty',
                'Q' => 'value_per_qty',
                'F' => 'fixed', // Free item uses fixed discount logic
                'U' => 'fixed'  // Upsize uses fixed discount logic
            ];
            
            $discMethod = $request->input('disc_method', $voucher->disc_method);
            $discountType = $discountTypeMap[$discMethod] ?? 'fixed';
            $request->merge(['discount_type' => $discountType]);
        }
        
        $validated = $request->validate([
            'description' => 'nullable|string|max:1000',
            'discount_type' => [
                'nullable',
                Rule::in(['fixed', 'percentage', 'net_per_qty', 'value_per_qty', '']),
            ],
            'apply_method' => [
                'required',
                Rule::in(['T', 'I']),
            ],
            'disc_method' => [
                'required',
                Rule::in(['P', 'V', 'N', 'Q', 'F', 'U']),
            ],
            'is_stackable' => 'boolean',
            'discount_value' => 'nullable|numeric',  // Changed from required to nullable
            // 'max_discount_amount' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'required_if:apply_method,T|nullable|numeric|min:0',
            'min_discount_amount' => 'required_if:apply_method,I|nullable|numeric|min:0',
            'usage_type' => 'required|in:unlimited,once,limited',
            'per_user_limit' => 'required_if:usage_type,limited|nullable|integer|min:1',
            'start_date' => 'nullable|date',  // Changed from required to nullable
            'end_date' => 'nullable|date|after_or_equal:start_date',  // Changed validation rule
            'apply_order' => 'required|in:highest_to_lowest,lowest_to_highest',
            'product_type' => 'required|in:all,specific',  // Removed category option
            'product_ids' => 'required_if:product_type,specific|array',
            'location_type' => 'required|in:all,states,outlets',
            'state_ids' => 'required_if:location_type,states|array',
            'outlet_ids' => 'required_if:location_type,outlets|array',
        ]);

        try {
            DB::beginTransaction();

            // Determine usage limit based on usage type
            $usageLimit = null;
            if ($validated['usage_type'] === 'once') {
                $usageLimit = 1;
            } elseif ($validated['usage_type'] === 'limited') {
                $usageLimit = $validated['per_user_limit'];
            }

            // Create default values for required fields
            $discountValue = $validated['discount_value'] ?? 0;
            
            // Default dates if not provided
            $startDate = $validated['start_date'] ?? now()->format('Y-m-d');
            $endDate = $validated['end_date'] ?? now()->addYears(1)->format('Y-m-d');

            // Map discount method to discount type if not explicitly set
            $discountType = $validated['discount_type'] ?? '';
            if (empty($discountType)) {
                // Default mappings for discount methods
                $discountTypeMap = [
                    'P' => 'percentage',
                    'V' => 'fixed',
                    'N' => 'net_per_qty',
                    'Q' => 'value_per_qty',
                    'F' => 'fixed', // Free item uses fixed discount logic
                    'U' => 'fixed'  // Upsize uses fixed discount logic
                ];
                $discountType = $discountTypeMap[$validated['disc_method']] ?? 'fixed';
            }

      
            // Convert empty strings to null for decimal fields
            $maxDiscountAmount = $validated['max_discount_amount'];
            $minDiscountAmount = $validated['min_discount_amount'];
            
            // Convert empty strings to null for decimal fields
            if ($maxDiscountAmount === '') {
                $maxDiscountAmount = null;
            }
            if ($minDiscountAmount === '') {
                $minDiscountAmount = null;
            }
            
            // Update voucher - preserve the ZDiscount model fields
            $voucher->update([
                'description' => $validated['description'],
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'max_discount_amount' => $maxDiscountAmount,
                'min_discount_amount' => $minDiscountAmount,
                'is_stackable' => $validated['is_stackable'],
                'usage_limit' => $usageLimit,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'apply_order' => $validated['apply_order'],
                'apply_method' => $validated['apply_method'],
                'disc_method' => $validated['disc_method'],
                // Note: We're not updating source_flag, base_flag, member_flag
                // These should be preserved from the original ZDiscount record
            ]);

            // Delete existing rules before creating new ones
            $voucher->locations()->delete();
            $voucher->products()->delete();

            // Handle location rules
            if ($validated['location_type'] === 'all') {
                $voucher->locations()->create([
                    'location_type' => 'all'
                ]);
            } elseif ($validated['location_type'] === 'states' && !empty($validated['state_ids'])) {
                foreach ($validated['state_ids'] as $stateCode) {
                    $voucher->locations()->create([
                        'location_type' => 'specific_state',
                        'state_code' => $stateCode,
                        'location_id' => null
                    ]);
                }
            } elseif ($validated['location_type'] === 'outlets' && !empty($validated['outlet_ids'])) {
                foreach ($validated['outlet_ids'] as $outletId) {
                    $voucher->locations()->create([
                        'location_type' => 'specific_outlet',
                        'location_id' => $outletId,
                        'state_code' => null
                    ]);
                }
            }

            // Handle product rules
            if ($validated['product_type'] === 'all') {
                $voucher->products()->create([
                    'product_id' => null
                ]);
            } elseif ($validated['product_type'] === 'specific' && !empty($validated['product_ids'])) {
                foreach ($validated['product_ids'] as $productId) {
                    $voucher->products()->create([
                        'product_id' => $productId
                    ]);
                }
            }

            // Log the update
            \Log::info('Voucher rules updated', [
                'voucher_id' => $voucher->id,
                'old' => $voucher->getOriginal(),
                'new' => $voucher->getAttributes(),
                'updated_by' => auth()->id() // Optional: if you want to track who made the update
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Voucher rules updated successfully!',
                'redirect' => route('admin.zq_vouchers.index')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Voucher Update Error', [
                'message' => $e->getMessage(),
                'voucher_id' => $voucher->id,
                'data' => $validated
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update voucher rules: ' . $e->getMessage()
            ], 500);
        }
    }

    public function zqgetRedemptionStats(ZQVoucher $voucher)
    {
        $stats = [
            'total_redemptions' => $voucher->redemptions()->count(),
            'total_discount_amount' => $voucher->redemptions()->sum('applied_discount'),
            'unique_users' => $voucher->redemptions()->distinct('customer_id')->count(),
            'recent_redemptions' => $voucher->redemptions()
                ->with('customer')
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get()
        ];

        return response()->json($stats);
    }

    /**
     * Show the form for creating voucher rules.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function createRules(Request $request)
    {
        // Get vouchers from Zeoniq that don't have rules yet
        $vouchers = ZDiscount::whereNotIn('disc_code', function($query) {
            $query->select('code')
                  ->from('zq_vouchers')
                  ->whereNull('deleted_at');
        })->get();
        
        // Get active products
        $products = ProductItem::where('status', 'A')
            ->orderBy('name')
            ->get();
        
        // Get active categories
        $categories = MenuCategory::where('status', 'A')
            ->orderBy('title')
            ->get();
        
        // Get active locations
        $outlets = Location::where('is_active', 1)
            ->where('with_menu', 1)
            ->orderBy('name')
            ->get();
        
        // Get unique state codes from locations, excluding null values
        $states = Location::query()
                ->select('state_code')
                ->where('is_active', 1)
                ->whereNotNull('state_code')
                ->groupBy('state_code')  // This ensures true distinctness
                ->orderBy('state_code')
                ->pluck('state_code')  // Get only the state codes
                ->map(function($stateCode) {
                    return [
                        'id' => $stateCode,
                        'name' => getStateName($stateCode)  // Let's make it readable
                    ];
                });

        // Pre-select voucher if provided in query string
        $selectedVoucherId = $request->query('voucher_id');

        return view('admin.pages.zq_vouchers.create', compact(
            'vouchers',
            'selectedVoucherId',
            'products',
            'categories',
            'outlets',
            'states'
        ));
    }

    public function getVoucherDetails($voucherNo)
    {
        $voucher = ZDiscount::where('disc_code', $voucherNo)
            ->firstOrFail();

        return response()->json($voucher);
    }

    public function storeRules(Request $request)
    {
        $validated = $request->validate([
            'voucher_id' => 'required|string|exists:z_discounts,disc_code',
            'voucher_code' => [
                'required',
                'string',
                Rule::unique('zq_vouchers', 'code')->whereNull('deleted_at'),
            ],
            'description' => 'nullable|string|max:1000',
            'discount_type' => [
                'nullable',
                Rule::in(['fixed', 'percentage', 'net_per_qty', 'value_per_qty', '']),
            ],
            'apply_method' => [
                'required',
                Rule::in(['T', 'I']),
            ],
            'disc_method' => [
                'required',
                Rule::in(['P', 'V', 'N', 'Q', 'F', 'U']),
            ],
            'is_stackable' => 'boolean',
            'discount_value' => 'nullable|numeric',
            // 'max_discount_amount' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'required_if:apply_method,T|nullable|numeric|min:0',
            'min_discount_amount' => 'required_if:apply_method,I|nullable|numeric|min:0',
            'usage_type' => 'required|in:unlimited,once,limited',
            'per_user_limit' => 'required_if:usage_type,limited|nullable|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'apply_order' => 'required|in:highest_to_lowest,lowest_to_highest',
            'product_type' => 'required|in:all,specific',
            'product_ids' => 'required_if:product_type,specific|array',
            'location_type' => 'required|in:all,states,outlets',
            'state_ids' => 'required_if:location_type,states|array',
            'outlet_ids' => 'required_if:location_type,outlets|array',
        ]);

        try {
            DB::beginTransaction();

            // Get the ZDiscount model
            $zDiscount = ZDiscount::where('disc_code', $validated['voucher_id'])->first();
            if (!$zDiscount) {
                return redirect()->back()->with('error', 'Selected discount not found')->withInput();
            }

            // Determine usage limit based on usage type
            $usageLimit = null;
            if ($validated['usage_type'] === 'once') {
                $usageLimit = 1;
            } elseif ($validated['usage_type'] === 'limited') {
                $usageLimit = $validated['per_user_limit'];
            }

            // Create default values for required fields
            $discountValue = $validated['discount_value'] ?? 0;
            
            // Default dates if not provided
            $startDate = $validated['start_date'] ?? now()->format('Y-m-d');
            $endDate = $validated['end_date'] ?? now()->addYears(1)->format('Y-m-d');

            // Map discount method to discount type if not explicitly set
            $discountType = $validated['discount_type'] ?? '';
            if (empty($discountType)) {
                // Default mappings for discount methods
                $discountTypeMap = [
                    'P' => 'percentage',
                    'V' => 'fixed',
                    'N' => 'net_per_qty',
                    'Q' => 'value_per_qty',
                    'F' => 'fixed', // Free item uses fixed discount logic
                    'U' => 'fixed'  // Upsize uses fixed discount logic
                ];
                $discountType = $discountTypeMap[$validated['disc_method']] ?? 'fixed';
            }

            ZQVoucher::withTrashed()->where('code', $validated['voucher_code'])->forceDelete();
            
            // Create voucher rule
            $voucher = ZQVoucher::create([
                'code' => $validated['voucher_code'],
                'description' => $validated['description'],
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'max_discount_amount' => $validated['max_discount_amount'],
                'min_discount_amount' => $validated['min_discount_amount'],
                'is_stackable' => $validated['is_stackable'],
                'usage_limit' => $usageLimit,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => 'active',
                'apply_order' => $validated['apply_order'] ?? 'highest_to_lowest',
                'source_flag' => $zDiscount->source_flag,
                'apply_method' => $validated['apply_method'],
                'disc_method' => $validated['disc_method'],
                'base_flag' => $zDiscount->base_flag,
                'member_flag' => $zDiscount->member_flag,
            ]);


            // Handle location rules
            if ($validated['location_type'] === 'all') {
                $voucher->locations()->create([
                    'location_type' => 'all'
                ]);
            } elseif ($validated['location_type'] === 'states' && !empty($validated['state_ids'])) {
                foreach ($validated['state_ids'] as $stateCode) {
                    $voucher->locations()->create([
                        'location_type' => 'specific_state',
                        'state_code' => $stateCode,
                        'location_id' => null
                    ]);
                }
            } elseif ($validated['location_type'] === 'outlets' && !empty($validated['outlet_ids'])) {
                foreach ($validated['outlet_ids'] as $outletId) {
                    $voucher->locations()->create([
                        'location_type' => 'specific_outlet',
                        'location_id' => $outletId,
                        'state_code' => null
                    ]);
                }
            }

            // Handle product rules
            if ($validated['product_type'] === 'all') {
                // Create a record for 'all products'
                $voucher->products()->create([
                    'product_id' => null
                ]);
            } elseif ($validated['product_type'] === 'specific' && !empty($validated['product_ids'])) {
                foreach ($validated['product_ids'] as $productId) {
                    $voucher->products()->create([
                        'product_id' => $productId
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Voucher rules created successfully!',
                'redirect' => route('admin.zq_vouchers.index')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Voucher Rules Creation Error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create voucher rules: ' . $e->getMessage()
            ], 500);
        }
    }

    public function zqdestroy(ZQVoucher $voucher)
    {
        try {
            DB::beginTransaction();

            // Delete related records
            $voucher->locations()->delete();
            $voucher->products()->delete();
            
            // Delete the voucher
            $voucher->delete();


            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Voucher deleted successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Voucher deletion failed', [
                'voucher_id' => $voucher->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete voucher'
            ], 500);
        }
    }

    public function ZDiscountsIndex(Request $request)
    {
        $perPage = $request->input('per_page', 10); // default to 10
        $search = request('search');
        $sortBy = request('sort_by', 'id');
        $sortDirection = request('sort_direction', 'asc');

        $query = $this->z_discount_model->search($search);
        $query->orderBy($sortBy, $sortDirection);
        if($perPage == -1){
            $discounts = $query->get();
        }else{  
            $discounts = $query->paginate($perPage)->appends(request()->all());
        }

        return view('admin.pages.z_discount.index', compact('discounts', 'perPage'));
        
    }

    public function ZDiscountsSync()
    {
        try {
            // Capture the command output
            $output = new \Symfony\Component\Console\Output\BufferedOutput();
            $exitCode = \Artisan::call('zeoniq:sync-discounts', [], $output);
            $commandOutput = $output->fetch();
            
            if ($exitCode === 0) {
                // Extract summary information from the command output
                $summary = $this->extractSyncSummary($commandOutput);
                
                $message = 'Discounts synced successfully.';
                if ($summary) {
                    $message .= " {$summary['pages']} pages processed, {$summary['processed']} records processed, {$summary['created']} created, {$summary['updated']} updated.";
                }
                
                return redirect()->route('admin.z_discounts.index')->with('success', $message);
            } else {
                return redirect()->route('admin.z_discounts.index')->with('error', 'Failed to sync discounts. Check the logs for more details.');
            }
        } catch (\Exception $e) {
            return redirect()->route('admin.z_discounts.index')->with('error', 'Error syncing discounts: ' . $e->getMessage());
        }
    }
    
    /**
     * Extract summary information from command output
     *
     * @param string $output
     * @return array|null
     */
    private function extractSyncSummary($output)
    {
        // Look for the summary table in the output
        if (preg_match('/Pages Processed\s+\|\s+(\d+)/', $output, $pagesMatch) &&
            preg_match('/Total Processed\s+\|\s+(\d+)/', $output, $processedMatch) &&
            preg_match('/Total Created\s+\|\s+(\d+)/', $output, $createdMatch) &&
            preg_match('/Total Updated\s+\|\s+(\d+)/', $output, $updatedMatch)) {
            
            return [
                'pages' => (int) $pagesMatch[1],
                'processed' => (int) $processedMatch[1],
                'created' => (int) $createdMatch[1],
                'updated' => (int) $updatedMatch[1]
            ];
        }
        
        return null;
    }
} 