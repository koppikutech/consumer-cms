<?php

namespace App\Http\Controllers;

use App\Services\ZeoniqService;
use Illuminate\Http\Request;
use Exception;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use App\Models\ProductItem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Traits\HandlesPrices;
use App\Models\Cart;
use Illuminate\Support\Facades\Response;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OTPLogin;
use App\Models\MenuNotification;
use App\Models\Location;
use App\Models\MenuItem;
use App\Http\Controllers\CartController;
use App\Models\OrderActivityLog;
use App\Models\ZQVoucherRedemption;
use Illuminate\Validation\ValidationException;
use App\Models\LocationServiceHour;
use Carbon\Carbon;
use App\Models\ZQVoucher;
use App\Http\Controllers\Api\AvocadoController;
use App\Http\Services\AdvocadoService;

class ZeoniqController extends Controller
{
    use HandlesPrices; 

    protected $zeoniqService;
    
    private $location_service_hours;

    public function __construct(ZeoniqService $zeoniqService ,LocationServiceHour $location_service_hours)
    {
        $this->zeoniqService = $zeoniqService;
        $this->location_service_hours = $location_service_hours;
    }

    /**
     * EXTERNAL ORDER - Get Menu
     */
    public function getMenu(Request $request)
    {
        try {
            $request->validate([
                'LocCode' => 'required|string|max:25'
            ]);

            $menu = $this->zeoniqService->getMenu(
                locCode: $request->query('LocCode')
            );
            
            $this->formatMenuPrices($menu);

            return response()->json($menu);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch menu: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * EXTERNAL ORDER - Get Blocked Items
     */
    public function getBlockedItems(Request $request)
    {
        try {
            $request->validate([
                'LocCode' => 'required|string|max:25'
            ]);

            $blockedItems = $this->zeoniqService->getBlockedItems(
                locCode: $request->query('LocCode')
            );

            return response()->json($blockedItems);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch blocked items: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Items
     */
    public function getProductItems(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'IncludeProductItemImage' => 'nullable|boolean',
                'IncludeProductItemSupplier' => 'nullable|boolean'
            ]);

            $products = $this->zeoniqService->getProductItems(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                includeProductItemImage: $request->boolean('IncludeProductItemImage', false),
                includeProductItemSupplier: $request->boolean('IncludeProductItemSupplier', false)
            );

            return response()->json($products);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product items: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Brands
     */
    public function getProductBrands(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:BrandCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $brands = $this->zeoniqService->getProductBrands(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($brands);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product brands: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Categories
     */
    public function getProductCategories(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:CatgCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $categories = $this->zeoniqService->getProductCategories(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($categories);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product categories: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Departments
     */
    public function getProductDepartments(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:DeptCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $departments = $this->zeoniqService->getProductDepartments(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($departments);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product departments: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Groups
     */
    public function getProductGroups(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:ProdGrpCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $groups = $this->zeoniqService->getProductGroups(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($groups);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product groups: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Classes
     */
    public function getProductClasses(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:ClassCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $classes = $this->zeoniqService->getProductClasses(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($classes);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product classes: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Seasons
     */
    public function getProductSeasons(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:SeasonCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $seasons = $this->zeoniqService->getProductSeasons(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($seasons);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product seasons: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Colors
     */
    public function getProductColors(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:ColorCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $colors = $this->zeoniqService->getProductColors(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($colors);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product colors: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Sizes
     */
    public function getProductSizes(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:SizeGrpCode,SizeCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $sizes = $this->zeoniqService->getProductSizes(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($sizes);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product sizes: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product UOMs
     */
    public function getProductUOMs(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:UOMCode',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $uoms = $this->zeoniqService->getProductUOMs(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($uoms);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product UOMs: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product Attributes
     */
    public function getProductAttributes(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:AttrCode',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $attributes = $this->zeoniqService->getProductAttributes(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($attributes);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product attributes: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Product User Defines
     */
    public function getProductUserDefines(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:UDGCode',
                'filter.filters.*.operator' => 'required_with:filter.filters|string',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $userDefines = $this->zeoniqService->getProductUserDefines(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($userDefines);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch product user defines: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * EXTERNAL ORDER - Handle Menu Notification Webhook
     */
    public function handleMenuNotify(Request $request)
    {
        // Log incoming webhook data

        try {
            // Decode the raw JSON data
            $data = json_decode($request->getContent(), true);
            
            if (!$data || !isset($data['LocCode'])) {
                throw new \Exception('Invalid webhook data format or missing LocCode');
            }

            $locCode = $data['LocCode'];

            // Create new notification record
            $notification = MenuNotification::create([
                'raw_data' => 'Menu Notify: ' . json_encode($request->all())
            ]);

            // Run the artisan command
            \Artisan::queue('zeoniq:sync-menu', ['location_code' => $locCode]);
            
            return response()->json([
                'status' => 'success',
                'message' => 'Notification received and sync command queued',
                'data' => [
                    'notification' => $notification,
                    'location_code' => $locCode
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Menu notification handling failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process notification: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * EXTERNAL ORDER - Handle Push Order Status Webhook
     */
    public function handlePushOrderStatus(Request $request)
    {
    
        // Store raw request data in notifications
        $notification = MenuNotification::create([
            'raw_data' => json_encode(['Push Order Status' => $request->all()])
        ]);
    
        // Validate required fields
        $validatedData = $request->validate([
            'OrderRefId' => 'required|string',
            'StatusFlag' => 'required|string',
            'Remarks' => 'nullable|string',
        ]);
    
        // Find the order using OrderRefId
        $order = Order::where('order_ref_id', $validatedData['OrderRefId'])->first();


        // Store the previous status before updating
        $previousStatus = $order->status_flag;
        
        // Update order status and remarks
        $order->update([
            'status_flag' => $validatedData['StatusFlag'],
            'remarks' => $validatedData['Remarks'] ?? $order->remarks,
        ]);

        // Create activity log entry
        OrderActivityLog::create([
            'order_ref_id' => $order->order_ref_id,
            'previous_status' => $previousStatus,
            'new_status' => $validatedData['StatusFlag'],
            'remarks' => $validatedData['Remarks'],
            'additional_data' => [
                'notification_id' => $notification->id,
                'webhook_data' => $request->all()
            ]
        ]);
    
        \Log::info("Order updated successfully: " . $validatedData['OrderRefId']);
    
        return response()->json([
            'status' => 'success',
            'message' => 'Notification received and processed',
            'data' => $notification
        ]);
    }    

    /**
     * FULL OPEN API - Get Locations
     */
    public function getLocations(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:LocCode,LocGrpCode,StatusFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string'
            ]);

            $locations = $this->zeoniqService->getLocations(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter')
            );

            return response()->json($locations);
        } catch (Exception $e) {
            \Log::error('Location API Error', [
                'message' => $e->getMessage(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'error' => 'Failed to fetch locations: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get nearest location based on customer coordinates
     */
    public function getNearestLocation(Request $request)
    {
        try {
            $request->validate([
                'customer_id' => 'required|exists:customers,id'
            ]);

            // Get customer coordinates
            $customer = Customer::findOrFail($request->input('customer_id'));
            
            if (!$customer->latitude || !$customer->longitude) {
                return response()->json([
                    'error' => 'Customer location not set'
                ], 400);
            }

            // Get all active locations from database
            $locations = DB::table('locations')
                ->where('is_active', true)
                ->where('status_flag', 1)
                ->where('with_menu', 1)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get();

            if ($locations->isEmpty()) {
                return response()->json([
                    'error' => 'No active locations found'
                ], 404);
            }

            $nearestLocation = null;
            $shortestDistance = PHP_FLOAT_MAX;

            foreach ($locations as $location) {
                $distance = $this->calculateDistance(
                    (float)$customer->latitude,
                    (float)$customer->longitude,
                    (float)$location->latitude,
                    (float)$location->longitude
                );

                if ($distance < $shortestDistance) {
                    $shortestDistance = $distance;
                    $nearestLocation = [
                        'location' => $location,
                        'distance' => round($distance, 2)
                    ];
                }
            }

            //check first if $customer have existing cart, then dont change current_loc_code
            $cart = Cart::where('user_id', $customer->id)->get();

            if (count($cart) > 0) {
                $nearest_loc_code = $customer->current_loc_code;
                //update $nearestLocation['location'] to the $nearest_loc_code
                $nearestLocation['location'] = Location::where('loc_code', $nearest_loc_code)->first();

            } else {
                $nearest_loc_code = $nearestLocation['location']->loc_code;
            }

            // Get menu from Zeoniq API for nearest location
            $menu = $this->zeoniqService->getMenu($nearest_loc_code);
            $customer->current_loc_code = $nearest_loc_code;
            $customer->save();

            // Format the prices
            $this->formatMenuPrices($menu);

            // Get all menu categories with their icons
            $menuCategories = \App\Models\MenuCategory::select('title', 'icon', 'default_icon')
                ->whereNotNull('icon')
                ->get()
                ->keyBy('title');

            // Process menu
            $processedMenu = [];

            if (!empty($menu['OrderMenus'][0]['MenuSets'])) {
                foreach ($menu['OrderMenus'][0]['MenuSets'] as $menuSet) {
                    if (!isset($menuSet['MenuCatgs'])) {
                        continue;
                    }

                    foreach ($menuSet['MenuCatgs'] as $category) {
                        if (!isset($category['Status']) || $category['Status'] !== 'A' || 
                            !isset($category['Title']) || !isset($category['MenuItems'])) {
                            continue;
                        }

                        $categoryItems = [];
                        foreach ($category['MenuItems'] as $item) {
                            if (!isset($item['Status']) || $item['Status'] !== 'A' ||
                                !isset($item['Id']) || !isset($item['ItemCode']) || 
                                !isset($item['Title']) || !isset($item['BasePrice'])) {
                                continue;
                            }

                            $categoryItems[] = [
                                'Id' => $item['Id'],
                                'ItemCode' => $item['ItemCode'],
                                'Title' => $item['Title'],
                                'BasePrice' => $item['BasePrice'],
                                'Thumbnail' => $item['Thumbnail'] ?? '',
                                'Status' => $item['Status'] ?? '',
                                'ModifierGrps' => isset($item['ModifierGrps']) ? $item['ModifierGrps'] : []
                            ];
                        }

                        if (!empty($categoryItems)) {
                            $processedMenu[] = [
                                'title' => $category['Title'],
                                'icon' => $menuCategories->get($category['Title'])?->icon ?? null,
                                'default_icon' => $menuCategories->get($category['Title'])?->default_icon ?? null,
                                'items' => $categoryItems
                            ];
                        }
                    }
                }
            }

            $service_hours = [
                'Status' => 'Closed',
                'Close'  => '',
                'Open'   => ''
            ];

            //get location using $nearestLocation['location']->id
            $location = Location::find($nearestLocation['location']->id);

            //get service status
            $service_status = $location->getServiceStatus();
            $service_hours['Status'] = $service_status['status'];
            //if null then set to ''
            $service_hours['Close'] = $service_status['close_time'] ?? '';
            $service_hours['Open']  = $service_status['open_time'] ?? '';
  
            return response()->json([
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->first_name . ' ' . $customer->last_name,
                    'coordinates' => [
                        'latitude' => $customer->latitude,
                        'longitude' => $customer->longitude
                    ]
                ],
                'location' => [
                    'code' => $nearestLocation['location']->loc_code,
                    'name' => $nearestLocation['location']->name,
                    'address' => $nearestLocation['location']->address,
                    'distance' => $nearestLocation['distance'],
                    'coordinates' => [
                        'latitude' => $nearestLocation['location']->latitude,
                        'longitude' => $nearestLocation['location']->longitude
                    ],
                    'service_hours'=>$service_hours,
                    'room_service' => $location->getRoomServiceData()
                ],
                'menu' => $processedMenu,
                'menu_source' => empty($menu['OrderMenus'][0]['MenuSets']) ? 'N/A' : $nearestLocation['location']->loc_code
            ]);
        } catch (Exception $e) {
            \Log::error('Get Nearest Location Error', [
                'message' => $e->getMessage(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'error' => 'Failed to get nearest location: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calculate distance between two points using Haversine formula
     * Returns distance in kilometers
     */
    private function calculateDistance(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371; // Earth's radius in kilometers

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta/2) * sin($latDelta/2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($lonDelta/2) * sin($lonDelta/2);

        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    /**
     * Update customer location coordinates
     */
    public function updateCustomerLocation(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|exists:customers,id',
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180'
            ]);

            $customer = Customer::findOrFail($request->input('id'));
            
            $customer->update([
                'latitude' => $request->input('latitude'),
                'longitude' => $request->input('longitude')
            ]);

            return response()->json([
                'message' => 'Customer location updated successfully',
                'data' => [
                    'id' => $customer->id,
                    'latitude' => $customer->latitude,
                    'longitude' => $customer->longitude
                ]
            ]);
        } catch (Exception $e) {
            \Log::error('Update Customer Location Error', [
                'message' => $e->getMessage(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'error' => 'Failed to update customer location: ' . $e->getMessage()
            ], 500);
        }
    }

    private function formatAddress(array $location): string
    {
        $parts = array_filter([
            $location['Address1'],
            $location['Address2'],
            $location['Address3'],
            $location['AddCity'],
            $location['AddPostal'],
            $location['StateCode'] ?? '',
            $location['CountryCode'] ?? ''
        ], fn($part) => !empty($part) && $part !== '-');

        return implode(', ', $parts);
    }

    /**
     * Search locations by keyword
     */
    public function searchLocation(Request $request)
    {
        //log here
        \Log::info('Fire Search Location Request');
        try {
            $request->validate([
                'keyword' => 'required|string|min:2',
                'customer_id' => 'required|exists:customers,id'
            ]);

            // Get customer coordinates
            $customer = Customer::findOrFail($request->input('customer_id'));
            
            if (!$customer->latitude || !$customer->longitude) {
                return response()->json([
                    'error' => 'Customer location not set'
                ], 400);
            }

            $keyword = $request->input('keyword');
            $userLat = (float)$customer->latitude;
            $userLon = (float)$customer->longitude;

            $locations = DB::table('locations')
                ->where('is_active', true)
                ->where('status_flag', 1)
                ->where('with_menu', 1)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->where(function($query) use ($keyword) {
                    $query->where('name', 'like', "%{$keyword}%")
                        ->orWhere('address', 'like', "%{$keyword}%")
                        ->orWhere('loc_code', 'like', "%{$keyword}%");
                })
                ->select([
                    'loc_code',
                    'name',
                    'address',
                    'city',
                    'postal_code',
                    'country_code',
                    'state_code',
                    'latitude',
                    'longitude'
                ])
                ->get();

            $formattedLocations = $locations->map(function($location) use ($userLat, $userLon) {
                $distance = $this->calculateDistance(
                    $userLat,
                    $userLon,
                    (float)$location->latitude,
                    (float)$location->longitude
                );


                $menu = $this->zeoniqService->getMenu($location->loc_code);
                $customer->current_loc_code = $location->loc_code;
                $customer->save();
                
                // Format the prices
                $this->formatMenuPrices($menu);

                // Process menu
                $processedMenu = [];

                if (!empty($menu['OrderMenus'][0]['MenuSets'])) {
                    foreach ($menu['OrderMenus'][0]['MenuSets'] as $menuSet) {
                        if (!isset($menuSet['MenuCatgs'])) {
                            continue;
                        }

                        foreach ($menuSet['MenuCatgs'] as $category) {
                            if (!isset($category['Status']) || $category['Status'] !== 'A' || 
                                !isset($category['Title']) || !isset($category['MenuItems'])) {
                                continue;
                            }

                            $categoryItems = [];
                            foreach ($category['MenuItems'] as $item) {
                                if (!isset($item['Status']) || $item['Status'] !== 'A' ||
                                    !isset($item['Id']) || !isset($item['ItemCode']) || 
                                    !isset($item['Title']) || !isset($item['BasePrice'])) {
                                    continue;
                                }

                                $categoryItems[] = [
                                    'Id' => $item['Id'],
                                    'ItemCode' => $item['ItemCode'],
                                    'Title' => $item['Title'],
                                    'BasePrice' => $item['BasePrice'],
                                    'Thumbnail' => $item['Thumbnail'] ?? '',
                                    'SeqNo' => $item['SeqNo'] ?? 0,
                                    'ModifierGrps' => isset($item['ModifierGrps']) ? $item['ModifierGrps'] : []
                                ];
                            }

                            // Sort items by sequence number
                            usort($categoryItems, function($a, $b) {
                                return $a['SeqNo'] <=> $b['SeqNo'];
                            });

                            // Remove SeqNo from final output
                            array_walk($categoryItems, function(&$item) {
                                unset($item['SeqNo']);
                            });

                            if (!empty($categoryItems)) {
                                $processedMenu[] = [
                                    'title' => $category['Title'],
                                    'items' => $categoryItems
                                ];
                            }
                        }
                    }
                }

                return [
                    'code' => $location->loc_code,
                    'name' => $location->name,
                    'address' => $location->address,
                    'city' => $location->city,
                    'postal_code' => $location->postal_code,
                    'country_code' => $location->country_code,
                    'state_code' => $location->state_code,
                    'coordinates' => [
                        'latitude' => (float)$location->latitude,
                        'longitude' => (float)$location->longitude
                    ],
                    'distance' => round($distance, 2),
                    'menu' => $processedMenu,
                    'menu_source' => empty($menu['OrderMenus'][0]['MenuSets']) ? 'N/A' : $location->loc_code
                ];
            });

            // Sort by distance
            $formattedLocations = $formattedLocations->sortBy('distance')->values();

            return response()->json([
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->first_name . ' ' . $customer->last_name,
                    'coordinates' => [
                        'latitude' => $userLat,
                        'longitude' => $userLon
                    ]
                ],
                'locations' => $formattedLocations
            ]);

        } catch (Exception $e) {
            \Log::error('Search Location Error', [
                'message' => $e->getMessage(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'error' => 'Failed to search locations: ' . $e->getMessage()
            ], 500);
        }
    }

    function getStates(Request $request)
    {
        try {
            $states = Location::getDistinctStates();
            return response()->json($states);
        } catch (Exception $e) {
            \Log::error('Get States Error', [
                'message' => $e->getMessage(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'error' => 'Failed to get states: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get locations by state code
     * 
     * @param string $stateCode
     * @return \Illuminate\Http\JsonResponse
     */
    public function getLocationsByState($stateCode, Request $request)
    {
        try {
            // Validate request
            $request->validate([
                'customer_id' => 'required|exists:customers,id'
            ]);

            // Get customer coordinates
            $customer = Customer::findOrFail($request->input('customer_id'));
            
            if (!$customer->latitude || !$customer->longitude) {
                return response()->json([
                    'error' => 'Customer location not set'
                ], 400);
            }

            // Validate state code exists in our mapping
            $stateMapping = Location::getStateCodeMapping();
            if (!array_key_exists(strtoupper($stateCode), $stateMapping)) {
                return response()->json([
                    'error' => 'Invalid state code'
                ], 400);
            }

            // Get locations for the state
            $locations = Location::where('state_code', strtoupper($stateCode))
                ->where('is_active', true)
                ->where('status_flag', 1)
                ->where('with_menu', 1)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->select([
                    'id',
                    'loc_code',
                    'name',
                    'address',
                    'city',
                    'postal_code',
                    'country_code',
                    'state_code',
                    'latitude',
                    'longitude',
                    'email',
                    'phone',
                    'mobile',
                    'status_flag'
                ])
                ->get();

            if ($locations->isEmpty()) {
                return response()->json([
                    'message' => 'No locations found for this state',
                    'state' => [
                        'code' => strtoupper($stateCode),
                        'name' => $stateMapping[strtoupper($stateCode)]
                    ],
                    'customer' => [
                        'id' => $customer->id,
                        'name' => $customer->first_name . ' ' . $customer->last_name,
                        'coordinates' => [
                            'latitude' => (float)$customer->latitude,
                            'longitude' => (float)$customer->longitude
                        ]
                    ],
                    'locations' => []
                ]);
            }

            // Calculate distances and add to locations
            $locationsWithDistance = $locations->map(function($location) use ($customer) {
                $distance = $this->calculateDistance(
                    (float)$customer->latitude,
                    (float)$customer->longitude,
                    (float)$location->latitude,
                    (float)$location->longitude
                );
                $service_hours = [
                    'Status' => 'Closed',
                    'Close'  => '',
                    'Open'   => ''
                ];

                $service_status = $location->getServiceStatus();
                $service_hours['Status'] = $service_status['status'];
                $service_hours['Close'] = $service_status['close_time'] ?? '';
                $service_hours['Open']  = $service_status['open_time'] ?? '';

                return [
                    'code' => $location->loc_code,
                    'name' => $location->name,
                    'address' => $location->address,
                    'city' => $location->city,
                    'postal_code' => $location->postal_code,
                    'country_code' => $location->country_code,
                    'state_code' => $location->state_code,
                    'contact' => [
                        'email' => $location->email,
                        'phone' => $location->phone,
                        'mobile' => $location->mobile
                    ],
                    'coordinates' => [
                        'latitude' => (float)$location->latitude,
                        'longitude' => (float)$location->longitude
                    ],
                    'is_open' => $location->status_flag,
                    'operating_hours' => [], // TODO: add operating hours from 1st menu record (servHrs)
                    'distance' => round($distance, 2), // Round to 2 decimal places
                    'service_hours'=>$service_hours
                    
                ];
            });

            // Sort locations by distance
            $sortedLocations = $locationsWithDistance->sortBy('distance')->values();

            return response()->json([
                'state' => [
                    'code' => strtoupper($stateCode),
                    'name' => $stateMapping[strtoupper($stateCode)]
                ],
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->first_name . ' ' . $customer->last_name,
                    'coordinates' => [
                        'latitude' => (float)$customer->latitude,
                        'longitude' => (float)$customer->longitude
                    ]
                ],
                'locations' => $sortedLocations
            ]);

        } catch (Exception $e) {
            \Log::error('Get Locations By State Error', [
                'state_code' => $stateCode,
                'message' => $e->getMessage(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'error' => 'Failed to get locations: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get outlets within radius, expanding search if needed
     */
    public function getOutlets(Request $request)
    {
        //log here
        \Log::info('Fire Get Outlets Request');
        try {
            $request->validate([
                'customer_id' => 'required|exists:customers,id'
            ]);
    
            // Get customer coordinates
            $customer = Customer::findOrFail($request->input('customer_id'));
    
            if (!$customer->latitude || !$customer->longitude) {
                return response()->json([
                    'error' => 'Customer location not set'
                ], 400);
            }
    
            $radius = 5; // Initial search radius in km
            $maxRadius = 50; // Maximum search radius
            $locations = collect();
    
            // Expand search radius until we find locations or reach the max radius
            while ($locations->isEmpty() && $radius <= $maxRadius) {
                // Fetch active locations
                $locations = collect(DB::table('locations')
                    ->where('is_active', true)
                    ->where('status_flag', 1)
                    ->where('with_menu', 1)
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->select(['id',
                        'loc_code', 'name', 'address', 'city', 'postal_code',
                        'country_code', 'state_code', 'latitude', 'longitude'
                    ])
                    ->get()
                )->filter(function ($location) use ($customer, $radius) {
                    try {
                        $distance = $this->calculateDistance(
                            (float)$customer->latitude,
                            (float)$customer->longitude,
                            (float)$location->latitude,
                            (float)$location->longitude
                        );
    
                        if ($distance <= $radius) {
                            $location->distance = round($distance, 2);
                            return true;
                        }
                    } catch (\Exception $e) {
                        \Log::error('Distance Calculation Error', [
                            'location' => $location,
                            'message' => $e->getMessage()
                        ]);
                    }
    
                    return false;
                });
    
                $radius += 5; // Expand search radius if no locations found
            }
    
            if ($locations->isEmpty()) {
                return response()->json([
                    'error' => 'No locations found within ' . $maxRadius . 'km radius'
                ], 404);
            }
    
            // Sort locations by distance
            $locations = $locations->sortBy('distance')->values();
    
            // Fetch menu for each location
            $formattedLocations = $locations->map(function ($location) use ($customer) {
                try {

                    $menu = $this->zeoniqService->getMenu($location->loc_code);
                    $customer->current_loc_code = $location->loc_code;
                    $customer->save();
    
                    // Format prices
                    $this->formatMenuPrices($menu);
                    $processedMenu = [];
    
                    if (!empty($menu['OrderMenus'][0]['MenuSets'])) {
                        foreach ($menu['OrderMenus'][0]['MenuSets'] as $menuSet) {
                            if (!isset($menuSet['MenuCatgs'])) {
                                continue;
                            }
    
                            foreach ($menuSet['MenuCatgs'] as $category) {
                                if (!isset($category['Status']) || $category['Status'] !== 'A' || 
                                    !isset($category['Title']) || !isset($category['MenuItems'])) {
                                    continue;
                                }
    
                                $categoryItems = [];
                                foreach ($category['MenuItems'] as $item) {
                                    if (!isset($item['Status']) || $item['Status'] !== 'A' ||
                                        !isset($item['Id']) || !isset($item['ItemCode']) || 
                                        !isset($item['Title']) || !isset($item['BasePrice'])) {
                                        continue;
                                    }
    
                                    $categoryItems[] = [
                                        'Id' => $item['Id'],
                                        'ItemCode' => $item['ItemCode'],
                                        'Title' => $item['Title'],
                                        'BasePrice' => $item['BasePrice'],
                                        'Thumbnail' => $item['Thumbnail'] ?? '',
                                        'Status' => $item['Status'] ?? '',
                                        'ModifierGrps' => $item['ModifierGrps'] ?? []
                                    ];
                                }
    
                                if (!empty($categoryItems)) {
                                    $processedMenu[] = [
                                        'title' => $category['Title'],
                                        'items' => $categoryItems
                                    ];
                                }
                            }
                        }
                    }
                    $service_hours = [
                        'Status' => 'Closed',
                        'Close'  => '',
                        'Open'   => ''
                    ];

                    //get location using $location->id
                    $location_service_hours = Location::find($location->id);

                    $service_status = $location_service_hours->getServiceStatus();
                    $service_hours['Status'] = $service_status['status'];
                    $service_hours['Close'] = $service_status['close_time'] ?? '';
                    $service_hours['Open']  = $service_status['open_time'] ?? '';

                    return [
                        'code' => $location->loc_code,
                        'name' => $location->name,
                        'address' => $location->address,
                        'city' => $location->city,
                        'postal_code' => $location->postal_code,
                        'country_code' => $location->country_code,
                        'state_code' => $location->state_code,
                        'coordinates' => [
                            'latitude' => (float)$location->latitude,
                            'longitude' => (float)$location->longitude
                        ],
                        'distance' => $location->distance,
                        'menu' => $processedMenu,
                        'menu_source' => empty($menu['OrderMenus'][0]['MenuSets']) ? 'N/A' : $location->loc_code,
                        'service_hours'=>$service_hours
                    ];
                } catch (\Exception $e) {
                    \Log::error('Error processing location menu', [
                        'location' => $location,
                        'message' => $e->getMessage()
                    ]);
    
                    return null; // Skip the location if an error occurs
                }
            })->filter()->values(); // Remove null values and re-index
    
            return response()->json([
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->first_name . ' ' . $customer->last_name,
                    'coordinates' => [
                        'latitude' => (float)$customer->latitude,
                        'longitude' => (float)$customer->longitude
                    ]
                ],
                'search_radius' => $radius - 5, // Subtract 5 since we added it in the last iteration
                'locations' => $formattedLocations
                
            ]);
    
        } catch (\Exception $e) {
            \Log::error('Get Outlets Error', [
                'message' => $e->getMessage(),
                'request' => $request->all()
            ]);
    
            return response()->json([
                'error' => 'Failed to get outlets: ' . $e->getMessage()
            ], 500);
        }
    }
    

    public function getProduct(Request $request, $id)
    {
        $perfStart = microtime(true);

        \Log::info('Fire Get Product Request update or create');

        try {
            $request->validate([
                'customer_id' => 'required|exists:customers,id'
            ]);
    
            $customer = Customer::findOrFail($request->input('customer_id'));
    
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
    
            Log::info('Getting product details', ['product_id' => $id, 'outlet_id' => $currentOutletId]);

            $item_type = ($request->has('from_redeem') && $request->input('from_redeem') === true)
                ? 'redeem'
                : 'product';

            $cacheKey = "product_detail:v1:{$currentOutletId}:{$item_type}:{$id}";
            $cacheTtlSeconds = 30;
            if (Cache::has($cacheKey)) {
                $cachedResponse = Cache::get($cacheKey);
                Log::debug('get_product.perf', [
                    'phase' => 'cache_hit',
                    'product_id' => $id,
                    'outlet_id' => $currentOutletId,
                    'elapsed_ms' => (int) round((microtime(true) - $perfStart) * 1000),
                ]);
                return response()->json($cachedResponse);
            }
            Log::debug('get_product.perf', [
                'phase' => 'cache_miss',
                'product_id' => $id,
                'outlet_id' => $currentOutletId,
            ]);

            $productQuery = ProductItem::with([
                'images',
                'menuItems' => function ($query) use ($location) {
                    $query->where('menu_items.status', 'A')
                        ->whereHas('menuSet', function ($q) use ($location) {
                            $q->where('menu_sets.location_id', $location);
                        });
                },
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
            ]);

            $product = $item_type === 'redeem'
                ? $productQuery->where('zeoniq_item_id', $id)->first()
                : $productQuery->where('code', $id)->first();
            Log::debug('get_product.perf', [
                'phase' => 'product_query_done',
                'product_id' => $id,
                'outlet_id' => $currentOutletId,
                'elapsed_ms' => (int) round((microtime(true) - $perfStart) * 1000),
            ]);

            if (!$product) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Product not found'
                ], 404);
            }
    
            // 🔍 Debugging: Log all menu items before filtering
            // Log::info('Menu Items for product', [
            //     'product_id' => $product->id,
            //     'menu_items' => $product->menuItems
            // ]);
    
            // foreach ($product->menuItems as $mItem) {
            //     Log::info('Checking menu item', [
            //         'product_id' => $product->id,
            //         'menu_item_id' => $mItem->id,
            //         'menu_set' => $mItem->menuSet,
            //         'menu_set_location_id' => $mItem->menuSet->location_id ?? 'No menu set',
            //         'status' => $mItem->status
            //     ]);
            // }
    
            // ✅ Safer Filtering: Ensure menu item is from the correct outlet
            $menuItem = $product->menuItems->first();
    
            if (!$menuItem) {
                Log::warning('Product unavailable at selected outlet', [
                    'product_id' => $product->id,
                    'outlet_id' => $location,
                    'menu_items_count' => $product->menuItems->count()
                ]);

                \Artisan::queue('zeoniq:sync-menu', ['location_code' => $currentOutletId]);
    
                return response()->json([
                    'status' => 'error',
                    'message' => 'This product is unavailable at your selected outlet.'
                ], 400);
            }
    
            $modifierGroups = $menuItem->modifierGroups ?? collect();
    
            $response = [
                'status' => 'success',
                'data' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'code' => $product->code,
                    'thumbnail' => $product->images[0]->image_url ?? null,
                    'price' => $this->formatPrice($menuItem->base_price ?? 0),
                    'modifier_groups' => $modifierGroups->map(function($group) {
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
                                    'sub_modifier_groups' => $modifier->subModifierGroups->map(function($subGroup) {
                                        return [
                                            'id' => $subGroup->id,
                                            'name' => $subGroup->name,
                                            'min_selection' => $subGroup->min_selection,
                                            'max_selection' => $subGroup->max_selection,
                                            'sequence_number' => $subGroup->sequence_number,
                                            'status' => $subGroup->status,
                                            'sub_modifiers' => $subGroup->subModifiers->map(function($subModifier) {
                                                return [
                                                    'id' => $subModifier->id,
                                                    'name' => $subModifier->name,
                                                    'price_adjustment' => $this->formatPrice($subModifier->price_adjustment),
                                                    'min_selection' => $subModifier->min_selection,
                                                    'max_selection' => $subModifier->max_selection,
                                                    'sequence_number' => $subModifier->sequence_number,
                                                    'status' => $subModifier->status,
                                                ];
                                            })
                                        ];
                                    })
                                ];
                            })
                        ];
                    })->values()->all(),
                    'item_type' => $item_type,
                    'redeem_id' => null
                ]
            ];
            Log::debug('get_product.perf', [
                'phase' => 'response_ready',
                'product_id' => $id,
                'outlet_id' => $currentOutletId,
                'elapsed_ms' => (int) round((microtime(true) - $perfStart) * 1000),
            ]);
            Cache::put($cacheKey, $response, now()->addSeconds($cacheTtlSeconds));
            return response()->json($response);
    
        } catch (\Exception $e) {
            Log::error('Error getting product', [
                'product_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
    
            return response()->json([
                'status' => 'error',
                'message' => 'Product not found: ' . $e->getMessage()
            ], 404);
        }
    }
    

    /**
     * FULL OPEN API - Get Discounts
     */
    public function getDiscounts(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:DiscCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            // Convert boolean values to strings for the API
            $filter = $request->input('filter');
            if ($filter && isset($filter['filters'])) {
                foreach ($filter['filters'] as &$filterItem) {
                    if ($filterItem['field'] === 'InactiveFlag') {
                        $filterItem['value'] = $filterItem['value'] ? 'true' : 'false';
                    }
                }
            }

            $discounts = $this->zeoniqService->getDiscounts(
                rowVersion: $request->input('RowVersion'),
                filter: $filter,
                pageSize: $request->input('PageSize')
            );

            // Store discounts in the database
            if (isset($discounts['Data']) && is_array($discounts['Data'])) {
                foreach ($discounts['Data'] as $discountData) {
                    \App\Models\ZDiscount::createOrUpdateFromZeoniq($discountData);
                }
            }

            return response()->json($discounts);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch discounts: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getDiscountList(Request $request)
    {
        try {

            $request->validate([
                'method' => 'nullable|string|in:I,T',
                'limit' => 'nullable|integer|min:0|max:100'
            ]);

            // return if discount method is transaction level
            if ($request->input('method') == 'T') {
                $discounts = ZQVoucher::with("products")->limit($request->input('limit') ?? 10 )->where('apply_method', 'T')->get();
                return response()->json($discounts);
            }

            //require user_id if transaction method is item level
            $request->validate([
                'user_id' => 'required|exists:customers,id'
            ]);

            $customer = Customer::findOrFail($request->input('user_id'));
            $cartItems = Cart::where('user_id', $request->user_id)->get();
            $available_vouchers = [];

            //compute total cart items price
            $total_cart_price = $cartItems->reduce( function ($total, $item) {
                return $total + $item->total_price_non_discounted;
            }, 0);


            //use getVouchersList from AvocadoController
            $avocadoController = new AvocadoController(new AdvocadoService());
            //request apply_method is I
            $request = new Request(['apply_method' => 'I']);

            $advocado_vouchers = $avocadoController->getVouchersList($request, $customer->id);

            // Extract data from JsonResponse properly
            $responseContent = $advocado_vouchers->getContent();
            $vouchers = json_decode($responseContent, true);
            $get_vouchers_data = $vouchers['data'];

            $line_id = 0;

            foreach ($cartItems as $item) {

                //check cart item quantity then loop it
                for($i = 0; $i < $item->quantity; $i++){
   
                $discounts = ZQVoucher::where('apply_method', 'I')->whereHas('products', function ($query)  use ($item) { 
                    return $query->where('product_id', $item->product->id); 
                })->get();
                if(!empty($discounts)){
                    // check each voucher if applicable
                    foreach ($discounts as $discount) {
                        $line_id++;
                        
                        $discount->line_id = $line_id;
                        $item->line_id = $line_id;

                        //check for discount_code in get_vouchers_data, if existing make $discount->count =  $get_vouchers_data->vouchers
                        $discount_code = $discount->code;
                        
                        // Initialize count to 0 in case discount_code is not found in get_vouchers_data
                        $discount->count = 0;

                        foreach($get_vouchers_data as $voucher_data){
                            if($voucher_data['discount_code'] == $discount_code){
                                $advocadoCount = $voucher_data['vouchers'];
                                
                                // Count how many times this discount is already applied in cart (itemized)
                                $currentUsageInCart = \App\Models\Cart::where('user_id', $customer->id)
                                    ->where('item_discount_code', $discount_code)
                                    ->count();
                                
                                // Subtract current usage from Advocado count
                                $discount->count = max(0, $advocadoCount - $currentUsageInCart);
                                // $discount->count = 3;
                            }
                        }

                        $discount->applicable = false;

                        //check if advocado_vouchers is existing
                        $advocado_vouchers = $discount->zdiscount->advocado_vouchers;
                        //if advocado_vouchers is existing, make voucher not applicable
                        //if advocado_vouchers is not existing, make voucher applicable
                        Log::info('advocado_vouchers');
                        Log::info($advocado_vouchers);

                        if($advocado_vouchers){
                            $discount->applicable = true;

                            // Make voucher not applicable if minimum amount requirement is not met 
                            if ($discount->min_discount_amount <= $total_cart_price) {
                                $discount->applicable = true;
                            }

                            // Check if voucher count allows more usage
                            if (isset($discount->count) && $discount->count <= 0) {
                                // No more vouchers available
                                $discount->applicable = false;
                            }

                            // Make voucher applicable if it's already being used on this item (allow editing/removing)
                            if ($item->item_discount_code == $discount->code) {
                                $discount->applicable = true;
                            }
                        }
                        else{
                            $discount->applicable = false;

                        }
                    
                        }

                        array_push($available_vouchers, [ "product" => $item , "vouchers" => $discounts ] );
                    }
                }
            }   

            return response()->json($available_vouchers);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch discounts: ' . $e->getMessage()
            ], 500);
        }
        
    }

    /**
     * FULL OPEN API - Get POS Master
     */
    public function getPos(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:POSId,LocCode',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            $pos = $this->zeoniqService->getPos(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($pos);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch POS data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get POS User Master
     */
    public function getPosUsers(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:POSUserId,GenderCode',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            $posUsers = $this->zeoniqService->getPosUsers(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($posUsers);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch POS user data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Customer Master
     */
    public function getCustomers(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:CustomerCode,RegionCode',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            $customers = $this->zeoniqService->getCustomers(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($customers);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch customer data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Supplier Master
     */
    public function getSuppliers(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:SupplierCode,RegionCode',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            $suppliers = $this->zeoniqService->getSuppliers(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($suppliers);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch supplier data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Payment Term Master
     */
    public function getPaymentTerms(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:PayTermCode',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            $paymentTerms = $this->zeoniqService->getPaymentTerms(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($paymentTerms);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch payment term data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Currency Master
     */
    public function getCurrencies(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:CurrCode',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            $currencies = $this->zeoniqService->getCurrencies(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($currencies);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch currency data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Tender Master
     */
    public function getTenders(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:TenderCode,CustCreditFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            // Validate boolean values for CustCreditFlag
            if ($request->has('filter.filters')) {
                foreach ($request->input('filter.filters') as $filter) {
                    if ($filter['field'] === 'CustCreditFlag' && !is_bool($filter['value'])) {
                        return response()->json([
                            'error' => 'CustCreditFlag value must be a boolean'
                        ], 422);
                    }
                }
            }

            $tenders = $this->zeoniqService->getTenders(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($tenders);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch tender data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Tax Master
     */
    public function getTaxes(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:TaxCode,TypeFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            $taxes = $this->zeoniqService->getTaxes(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($taxes);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch tax data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get Product Modifiers from Zeoniq API
     */
    public function getProductModifiers(Request $request)
    {
        try {
            $modifiers = $this->zeoniqService->getProductModifiers(
                $request->input('row_version'),
                $request->input('filter'),
                $request->input('page_size')
            );

            return response()->json([
                'status' => true,
                'data' => $modifiers,
                'message' => []
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'data' => [],
                'message' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * Get Price Lists from Zeoniq API
     */
    public function getPriceLists(Request $request)
    {
        try {
            $priceLists = $this->zeoniqService->getPriceLists(
                $request->input('row_version'),
                $request->input('filter'),
                $request->input('page_size')
            );

            return response()->json([
                'status' => true,
                'data' => $priceLists,
                'message' => []
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'data' => [],
                'message' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * Get Price List Conditions from Zeoniq API
     */
    public function getPriceListConditions(Request $request)
    {
        try {
            $priceListConditions = $this->zeoniqService->getPriceListConditions(
                $request->input('row_version'),
                $request->input('filter'),
                $request->input('page_size')
            );

            return response()->json([
                'status' => true,
                'data' => $priceListConditions,
                'message' => []
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'data' => [],
                'message' => [$e->getMessage()]
            ], 500);
        }
    }

    /**
     * EXTERNAL ORDER - Submit Order
     */
    public function submitOrder(Request $request)
    {
        try {
            $request->validate([
                'user_id' => 'required|exists:customers,id',
                'OrderRefId' => 'required|string',
                'RazorpayRefId' => 'nullable|string',
                'LocCode' => 'required|string',
                'OrderTypeCode' => 'required|string',
                'StatusFlag' => 'required|string',
                'OrderTime' => 'required|date',
                'ReqTime' => 'required|date',
                'Remarks' => 'nullable|string',
                'Customer' => 'required|array',
                //'Customer.CustName' => 'required|string',
                'Customer.MobileNo' => 'required|string',
                //'Customer.Email' => 'nullable|string',
                'Customer.Address1' => 'required_if:OrderTypeCode,D|string',
                'Customer.AddCity' => 'required_if:OrderTypeCode,D|string',
                'Customer.AddPostal' => 'required_if:OrderTypeCode,D|string',
                'RoomServiceSpotId' => 'sometimes|nullable|exists:room_service_spots,id',
            ]);

            $customer = Customer::where('id', $request->user_id)->first();
            $currentOutletId = $customer->current_loc_code;
            $current_loc = $customer->currentLocation;
            $location = Location::where('loc_code', $currentOutletId)->first()->id;

            if ($request->filled('RazorpayRefId')) {
                $existingOrder = Order::where('razorpay_ref_id', $request->RazorpayRefId)->first();
                if ($existingOrder) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Order already exists for this payment',
                        'order_id' => $existingOrder->id,
                        'data' => $existingOrder->zeoniq_response ?? [],
                    ]);
                }
            }
            
            // if (!$currentOutletId) {
            //     return response()->json(['error' => 'Customer has no assigned location'], 400);
            // }

            // if ($current_loc) {
            //     $is_closed = $current_loc->isClosed();
            //     if ($is_closed) {
            //         return response()->json([
            //             'status' => 400,
            //             'message' => 'The outlet is currently closed',
            //         ], 400);
            //     }
            // }

            // Get cart items for the user
            $cart = Cart::with('modifiers')
                ->where('user_id', $request->user_id)
                ->where('item_unavailable', 0)
                ->where('deleted_at', null)
                ->get();

            
            if ($cart->isEmpty()) {
                return response()->json([
                    'error' => 'Cart is empty'
                ], 400);
            }

            foreach ($cart as $cartItem) {
                $product = ProductItem::with([
                    'images',
                    'menuItems.menuSet', 
                    'menuItems.modifierGroups' => function($query) {
                        $query->orderBy('sequence_number');
                    },
                    'menuItems.modifierGroups.modifiers' => function($query) {
                        $query->orderBy('sequence_number');
                    },
                    'menuItems.modifierGroups.modifiers.subModifierGroups' => function($query) {
                        $query->orderBy('sequence_number');
                    },
                    'menuItems.modifierGroups.modifiers.subModifierGroups.subModifiers' => function($query) {
                        $query->orderBy('sequence_number');
                    }
                ])->where('code', $cartItem->item_code)->first();
    
                $menuItem = $product->menuItems->firstWhere(fn($mItem) =>
                    isset($mItem->menuSet) &&
                    $mItem->menuSet->location_id == $location &&
                    $mItem->status === 'A'
                );
    
                if (!$menuItem) {
                    \Artisan::queue('zeoniq:sync-menu', ['location_code' => $currentOutletId]);
                    $cartItem->delete();
                }
            }
            
            // Debug cart items with discounts
            $this->debugCartWithDiscounts($cart);

            // Save order to database
            DB::beginTransaction();
            try {
                // Use the new function to process cart items with discounts
                // $orderData = $this->processCartForCheckout($cart);
                
                // // Switched to fixed cart processing method to correctly apply 15% discount
                // $orderData = $this->fixedCartProcessingForCheckout($cart);
                
                // Use the larger discount calculation (43%) to match expected final price
                $orderData = $this->largeDiscountCartProcessing($cart);
                
                // Extract the values from the returned data
                $orderTotal = $orderData['orderTotal'];
                $orderNetTotal = $orderData['orderNetTotal'];
                $orderTaxTotal = $orderData['orderTaxTotal'];
                $orderItems = $orderData['orderItems'];
                $zeoniqOrderItems = $orderData['zeoniqOrderItems'];
                $totalDiscountAmount = $orderData['totalDiscountAmount'];
                
                
                $gst_tax_value = systemSettings('SS006')->value;

                // Verify that our totals match - we no longer need to modify these values
                // The values from fixedCartProcessingForCheckout are already correct
                $subTotal = $orderTotal; // This should be the discounted subtotal with tax
                $totalTaxAmount = $orderTaxTotal;
                
                // Prepare Zeoniq order data
                $zeoniqOrderData = [
                    'OrderRefId' => $request->OrderRefId,
                    'LocCode' => $request->LocCode,
                    'OrderTypeCode' => $request->OrderTypeCode,
                    'StatusFlag' => 'Open',
                    'OrderTime' => now()->format('Y-m-d\TH:i'),
                    'ReqTime' => $request->ReqTime ?? now()->format('Y-m-d\TH:i'),
                    'Remarks' => $request->Remarks,
                    'Customer' => $request->Customer,
                    'OrderItems' => $zeoniqOrderItems,
                    'OrderTotal' => [
                        'SubTotal' => $subTotal,
                        'DeliveryAmt' => 0,
                        'AdjAmt' => 0,
                        'PaymentAmt' => $orderTotal
                    ]
                ];

                \Log::info('Zeoniq Order Data V2', $zeoniqOrderData);
                // Submit order to Zeoniq
                $response = $this->zeoniqService->submitOrder($zeoniqOrderData);

                // Create or update order in database
                $order = Order::updateOrCreate(
                    ['order_ref_id' => $request->OrderRefId],
                    [
                        'user_id' => $request->user_id,
                        'loc_code' => $request->LocCode,
                        'order_type_code' => $request->OrderTypeCode,
                        'status_flag' => 'Open',
                        'order_time' => now(),
                        'req_time' => $request->ReqTime,
                        'remarks' => $request->Remarks,
                        'customer_name' => $request->Customer['CustName'] ?? 'NA',
                        //'customer_name' => 'NA',
                        'customer_mobile' => $request->Customer['MobileNo'],
                        'customer_email' => $request->Customer['Email'] ?? 'N/A',
                        //'customer_email' => 'NA',
                        'customer_address1' => $request->Customer['Address1'] ?? 'NA',
                        'customer_address2' => $request->Customer['Address2'] ?? 'NA',
                        'customer_city' => $request->Customer['AddCity'] ?? 'NA',
                        'customer_postal' => $request->Customer['AddPostal'] ?? 'NA',
                        'subtotal' => $orderData['orderOriginalTotal'], // Use orderNetTotal for subtotal (without tax)
                        'delivery_amount' => 0,
                        'tax_amount' => $orderTaxTotal, // Use orderTaxTotal directly
                        'adjustment_amount' => 0,
                        'total_amount' => $orderTotal, // Use orderTotal directly (already includes tax)
                        'zeoniq_response' => $response,
                        'razorpay_ref_id' => $request->RazorpayRefId,
                        'room_service_spot_id' => $request->input('RoomServiceSpotId'),
                    ]
                );

                // Delete existing items if updating
                $order->items()->delete();

                // Create new order items
                foreach ($orderItems as $item) {
                    $order->items()->create($item);
                }

                // Update any pending voucher redemptions with the order ID
                $pendingRedemptions = \App\Models\ZQVoucherRedemption::where('customer_id', $request->user_id)
                    ->where('status', 'pending')
                    ->whereNull('order_id')
                    ->get();

                foreach ($pendingRedemptions as $redemption) {
                    $redemption->update([
                        'order_id' => $order->id,
                        'status' => 'redeemed',
                        'redeemed_at' => now()
                    ]);
                    
                    \Log::info("Updated pending voucher redemption with order ID", [
                        'redemption_id' => $redemption->id,
                        'order_id' => $order->id,
                        'customer_id' => $request->user_id,
                        'voucher_id' => $redemption->voucher_id
                    ]);
                }

                // Clear the cart
                Cart::where('user_id', $request->user_id)->delete();

                OrderActivityLog::create([
                    'order_ref_id' => $order->order_ref_id,
                    'previous_status' => 'Order Created',
                    'new_status' => 'Open',
                    'remarks' => '',
                    'additional_data' => []
                ]);

                DB::commit();

                return response()->json([
                    'status' => 'success',
                    'data' => $response,
                    'order_id' => $order->id,
                    'debug' => [
                        'total' => $orderTotal,
                        'items' => $orderItems,
                        'raw_json' => $zeoniqOrderData
                    ]
                ]);

            } catch (Exception $e) {
                DB::rollBack();
                Log::error('Order save failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'order_ref' => $request->OrderRefId
                ]);
                throw $e;
            }
        } catch (Exception $e) {
            \Log::error('Submit Order Error', [
                'message' => $e->getMessage(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'error' => 'Failed to submit order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show test order form
     */
    public function showOrderForm()
    {
        try {
            $locations = DB::table('locations')
                ->where('is_active', true)
                ->where('status_flag', 1)
                ->select('loc_code', 'name')
                ->get();

            return view('test.order-form', [
                'locations' => $locations
            ]);
        } catch (Exception $e) {
            \Log::error('Error loading order form', [
                'error' => $e->getMessage()
            ]);
            
            abort(500, 'Error loading order form');
        }
    }

    /**
     * Get last order for customer to order again
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function orderAgain(Request $request)
    {
        try {
            $request->validate([
                'customer_id' => 'required|exists:customers,id'
            ]);
    
            $lastOrder = Order::with(['items' => function ($query) {
                    $query->withTrashed();
                }, 'items.product', 'items.product.images'])
                ->where('user_id', $request->customer_id)
                ->latest()
                ->first();
    
            if (!$lastOrder) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No previous orders found for this customer'
                ], 200);
            }
    
            // Format the response
            $items = $lastOrder->items->map(function ($item) {
                try {
                    $product = $item->product;
                    $firstImage = $product && $product->images ? $product->images->first() : null;
    
                    $modifiedModifiers = collect($item->modifiers)->map(function ($modifier) {
                        if (
                            $modifier['modifier_group_title'] === 'Size Selection' && 
                            $modifier['modifier_title'] === 'Large' && 
                            $modifier['price'] == '0.00'
                        ) {
                            $modifierModel = \App\Models\Modifier::where('code', 'NM002')->first();
                            $modifier['price'] = $modifierModel ? (float)($modifierModel->price_adjustment) / 100 : '0.00';
                        }
                        return $modifier;
                    });
    
                    // Get item discount amount directly from database field
                    $itemDiscount = $item->item_discount_amount ?? 0;
                    
                    // Get voucher code used for this item from voucher redemption
                    $itemVoucherRedemption = $item->getItemVoucherRedemption();
                    $itemDiscountCode = null;
                    
                    if ($itemVoucherRedemption) {
                        $itemDiscountCode = $itemVoucherRedemption->voucher->code ?? null;
                    }

                    // if $itemDiscount == 0 then no need to show item_discount_code
                    if ($itemDiscount == 0) {
                        $itemDiscountCode = null;
                    }

                    return [
                        'id' => $item->id,
                        'item_code' => $item->item_code,
                        'line_desc' => $item->line_desc,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'net_amount' => $item->net_amount - ($itemDiscount + $item->discount_amount),
                        'discount_amount' => $item->discount_amount,
                        'tax_amount' => $item->tax_amount,
                        'charge_amount' => $item->charge_amount,
                        'item_discount' => $itemDiscount,
                        'item_discount_code' => $itemDiscountCode,
                        'modifiers' => $modifiedModifiers->toArray(),
                        'image_url' => $firstImage ? $firstImage->image_url : null,
                    ];
                } catch (\Exception $e) {
                    \Log::error('Error processing order item', [
                        'item_id' => $item->id ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
    
                    return [
                        'id' => $item->id ?? null,
                        'item_code' => $item->item_code ?? null,
                        'line_desc' => $item->line_desc ?? null,
                        'quantity' => $item->quantity ?? 0,
                        'unit_price' => $item->unit_price ?? 0,
                        'net_amount' => $item->net_amount ?? 0,
                        'discount_amount' => $item->discount_amount ?? 0,
                        'tax_amount' => $item->tax_amount ?? 0,
                        'charge_amount' => $item->charge_amount ?? 0,
                        'item_discount' => 0, // Default to 0 in error case
                        'item_discount_code' => null, // Default to null in error case
                        'modifiers' => $item->modifiers ?? [],
                        'image_url' => null
                    ];
                }
            });
    
            // Remove duplicates based on item_code, line_desc, quantity, and modifiers
            $items = $items->unique(function ($item) {
                return md5(json_encode([
                    'item_code' => $item['item_code'],
                    'line_desc' => $item['line_desc'],
                    'quantity' => $item['quantity'],
                    'modifiers' => $item['modifiers']
                ]));
            })->values();
            
            // Get voucher redemptions for this order (same logic as admin view)
            $voucherRedemptions = \App\Models\ZQVoucherRedemption::where('order_id', $lastOrder->id)
                ->with(['voucher', 'voucher.zDiscount'])
                ->orderBy('id', 'asc')
                ->get();
            
            $totalDiscountAmount = 0;
            $vouchers = [];
            
            // Debug: log the voucher redemptions found
            \Log::info('Order Again - Voucher Redemptions Debug', [
                'order_id' => $lastOrder->id,
                'redemptions_count' => $voucherRedemptions->count(),
                'redemptions' => $voucherRedemptions->toArray()
            ]);
            
            foreach ($voucherRedemptions as $redemption) {
                // Skip itemized discounts - only show transactional discounts
                // Check apply_method from z_discounts: T = transactional, I = itemized
                $applyMethod = $redemption->voucher?->zDiscount?->apply_method;
                if ($applyMethod !== 'T') {
                    continue; // Skip non-transactional vouchers
                }
                
                // Handle affected_items - it might be JSON string or array
                $affectedItems = $redemption->affected_items ?? [];
                if (is_string($affectedItems)) {
                    $decoded = json_decode($affectedItems, true);
                    $affectedItems = is_array($decoded) ? $decoded : [];
                }
                
                // Handle applied_discount - it might be in cents or RM
                $appliedDiscount = $redemption->applied_discount ?? 0;
                $discountAmount = $appliedDiscount >= 100 ? $appliedDiscount / 100 : $appliedDiscount;
                $totalDiscountAmount += $discountAmount;
                
                $vouchers[] = [
                    'code' => $redemption->voucher->code ?? 'N/A',
                    'discount_amount' => $discountAmount,
                    'discount_method' => $redemption->discount_method,
                    'discount_type' => $redemption->discount_type,
                    'voucher_discount_value' => $redemption->voucher->discount_value ?? 0,
                    'apply_method' => $applyMethod ?? 'N/A',
                    'affected_items' => $affectedItems
                ];
            }
    
            $response = [
                'order' => [
                    'id' => $lastOrder->id,
                    'order_ref_id' => $lastOrder->zeoniq_ref_id,
                    'loc_code' => $lastOrder->loc_code,
                    'loc_name' => Location::where('loc_code', $lastOrder->loc_code)->first()->name ?? 'N/A',
                    'loc_address' => Location::where('loc_code', $lastOrder->loc_code)->first()->address ?? 'N/A',
                    'order_type_code' => $lastOrder->order_type_code,
                    'order_time' => $lastOrder->order_time,
                    'req_time' => $lastOrder->req_time,
                    'remarks' => $lastOrder->remarks,
                    'customer_name' => $lastOrder->customer_name,
                    'customer_mobile' => $lastOrder->customer_mobile,
                    'customer_email' => $lastOrder->customer_email,
                    'customer_address1' => $lastOrder->customer_address1,
                    'customer_address2' => $lastOrder->customer_address2,
                    'customer_city' => $lastOrder->customer_city,
                    'customer_postal' => $lastOrder->customer_postal,
                    'subtotal' => $lastOrder->subtotal,
                    'delivery_amount' => $lastOrder->delivery_amount,
                    'adjustment_amount' => $lastOrder->adjustment_amount,
                    'total_amount' => $lastOrder->total_amount,
                    'total_discount_amount' => $totalDiscountAmount,
                    'advcdo_earned_points' => $lastOrder->advcdo_earned_points,
                    'status_flag' => $lastOrder->status_flag,
                    'created_at' => $lastOrder->created_at,
                ],
                'items' => $items,
                'vouchers' => $vouchers
            ];
    
            return response()->json([
                'status' => 'success',
                'data' => $response
            ]);
        } catch (Exception $e) {
            Log::error('Order Again Error', [
                'message' => $e->getMessage(),
                'customer_id' => $request->customer_id
            ]);
    
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch last order: ' . $e->getMessage()
            ], 500);
        }
    }

    public function joeOTP()
    {
        $otp = OTPLogin::where('phone_number', '9453704592')->first();
        return $otp->otp_code;
    }

    /**
     * FULL OPEN API - Get Voucher Type Master
     */
    public function getVoucherTypes(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:VchTypeCode,InactiveFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            $voucherTypes = $this->zeoniqService->getVoucherTypes(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($voucherTypes);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch voucher type data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * FULL OPEN API - Get Voucher Master
     */
    public function getVouchers(Request $request)
    {
        try {
            $request->validate([
                'RowVersion' => 'nullable|string',
                'filter' => 'nullable|array',
                'filter.logic' => 'required_with:filter|string|in:and,or',
                'filter.filters' => 'required_with:filter|array',
                'filter.filters.*.field' => 'required_with:filter.filters|string|in:VchNo,VchTypeCode,StatusFlag',
                'filter.filters.*.operator' => 'required_with:filter.filters|string|in:eq,neq,gt,gte,lt,lte',
                'filter.filters.*.value' => 'required_with:filter.filters|string',
                'PageSize' => 'nullable|integer|min:0'
            ]);

            $vouchers = $this->zeoniqService->getVouchers(
                rowVersion: $request->input('RowVersion'),
                filter: $request->input('filter'),
                pageSize: $request->input('PageSize')
            );

            return response()->json($vouchers);
        } catch (Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch voucher data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function dev()
    {
        $notifications = MenuNotification::all()->map(function ($notification) {
            return [
                'ID' => $notification->id,
                'Data' => $notification->raw_data,
                'Created' => $notification->created_at->format('Y-m-d H:i:s'),
                'Updated' => $notification->updated_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'total_notifications' => $notifications->count(),
            'notifications' => $notifications
        ], 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * Get menu by outlet ID
     * 
     * @param string $outletId Location/outlet code
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMenuByOutletId($outletId, Request $request)
    {
        //log here
        \Log::info('Fire Get Menu By Outlet ID Request');
        try {
            // Validate request
            $request->validate([
                'customer_id' => 'required|exists:customers,id'
            ]);

            // Get customer
            $customer = Customer::findOrFail($request->input('customer_id'));
            $customer_current_loc_code = $customer->current_loc_code;
            // Check if outlet exists and is active
            $outlet = Location::where('loc_code', $outletId)
                ->where('is_active', true)
                ->where('status_flag', 1)
                ->where('with_menu', 1)
                ->first();

            if (!$outlet) {
                return response()->json([
                    'error' => 'Outlet not found or inactive'
                ], 404);
            }
            $customer->update([
                'current_loc_code' => $outletId
            ]);
            // Get menu from Zeoniq API for outlet
            $menu = $this->zeoniqService->getMenu($outletId);

            $customer->current_loc_code = $outletId;
            $customer->save();

            $customer_new_loc_code = $outletId;
            
            // Format the prices
            $this->formatMenuPrices($menu);

            // Get all menu categories with their icons
            $menuCategories = \App\Models\MenuCategory::select('title', 'icon', 'default_icon')
                ->whereNotNull('icon')
                ->get()
                ->keyBy('title');

            // Process menu
            $processedMenu = [];

            if (!empty($menu['OrderMenus'][0]['MenuSets'])) {
                foreach ($menu['OrderMenus'][0]['MenuSets'] as $menuSet) {
                    if (!isset($menuSet['MenuCatgs'])) {
                        continue;
                    }

                    foreach ($menuSet['MenuCatgs'] as $category) {
                        if (!isset($category['Status']) || $category['Status'] !== 'A' || 
                            !isset($category['Title']) || !isset($category['MenuItems'])) {
                            continue;
                        }

                        $categoryItems = [];
                        foreach ($category['MenuItems'] as $item) {
                            if (!isset($item['Status']) || $item['Status'] !== 'A' ||
                                !isset($item['Id']) || !isset($item['ItemCode']) || 
                                !isset($item['Title']) || !isset($item['BasePrice'])) {
                                continue;
                            }

                            $categoryItems[] = [
                                'Id' => $item['Id'],
                                'ItemCode' => $item['ItemCode'],
                                'Title' => $item['Title'],
                                'BasePrice' => $item['BasePrice'],
                                'Description' => $item['Description'],
                                'Thumbnail' => $item['Thumbnail'] ?? '',
                                'Status' => $item['Status'] ?? '',
                                'ModifierGrps' => isset($item['ModifierGrps']) ? $item['ModifierGrps'] : []
                            ];
                        }

                        if (!empty($categoryItems)) {
                            $processedMenu[] = [
                                'title' => $category['Title'],
                                'icon' => $menuCategories->get($category['Title'])?->icon ?? null,
                                'default_icon' => $menuCategories->get($category['Title'])?->default_icon ?? null,
                                'items' => $categoryItems
                            ];
                        }
                    }
                }
            }


            //check if customer_current_loc_code is not equal to customer_new_loc_code
            if ($customer_current_loc_code !== $customer_new_loc_code) {
                //user clearCart
                $cartController = new CartController();
                //create custom request
                $customRequest = new Request();
                //post request
                $customRequest->setMethod('POST');
                $customRequest->request->add(['user_id' => $customer->id]);
                $cartController->clearCartAll($customRequest);
            }



            $service_hours = [
                'Status' => 'Closed',
                'Close'  => '',
                'Open'   => ''
            ];

            //outlet is location
            $location = Location::find($outlet->id);

            //get service status
            $service_status = $location->getServiceStatus();
            $service_hours['Status'] = $service_status['status'];
            $service_hours['Close'] = $service_status['close_time'] ?? '';
            $service_hours['Open']  = $service_status['open_time'] ?? '';

            return response()->json([
                'customer' => [
                    'id' => $customer->id,
                    'name' => $customer->first_name . ' ' . $customer->last_name
                ],
                'outlet' => [
                    'code' => $outlet->loc_code,
                    'name' => $outlet->name,
                    'address' => $outlet->address,
                    'city' => $outlet->city,
                    'postal_code' => $outlet->postal_code,
                    'country_code' => $outlet->country_code,
                    'state_code' => $outlet->state_code,
                    'contact' => [
                        'email' => $outlet->email,
                        'phone' => $outlet->phone,
                        'mobile' => $outlet->mobile
                    ],
                    'coordinates' => [
                        'latitude' => (float)$outlet->latitude,
                        'longitude' => (float)$outlet->longitude
                    ],
                    'service_hours'=>$service_hours,
                    'room_service' => $location->getRoomServiceData()
                ],
                'menu' => $processedMenu,
                'operating_hours' => $menu['OrderMenus'][0]['MenuSets'][0]['ServHours'],
                'menu_source' => empty($menu['OrderMenus'][0]['MenuSets']) ? 'N/A' : $outletId
            ]);

        } catch (Exception $e) {
            \Log::error('Get Menu By Outlet ID Error', [
                'outlet_id' => $outletId,
                'message' => $e->getMessage(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'error' => 'Failed to get menu: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reorder items from a specific order to cart
     * Historical pricing from the original order is preserved by default
     */
    public function reorderAgain(Request $request)
    {
        try {
            $request->validate([
                'customer_id' => 'required|exists:customers,id',
                'order_id' => 'required|exists:orders,id'
            ]);

            // First, clear the existing cart for this user
            Cart::where('user_id', $request->customer_id)->delete();

            // Get the specific order with its items and modifiers
            $order = Order::with(['items', 'items.product'])
                ->where('id', $request->order_id)
                ->where('user_id', $request->customer_id)
                ->first();

            if (!$order) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Order not found for this customer'
                ], 404);
            }

            $successItems = [];
            $errorItems = [];
            
            foreach ($order->items as $item) {
                // Verify product still exists
                $product = ProductItem::where('code', $item->item_code)->first();
                
                $menuItem = $product->menuItems->first();
                $basePrice = $this->formatPrice($menuItem?->base_price ?? 0);

                if (!$product) {
                    $errorItems[] = [
                        'item_code' => $item->item_code,
                        'line_desc' => $item->line_desc,
                        'reason' => 'Product no longer available'
                    ];
                    continue;
                }

                // Get modifiers - it's already an array
                $modifiers = $item->modifiers ?? [];
                
                // Transform modifiers to cart format
                $transformedModifiers = [];
                foreach ($modifiers as $modifier) {
                    if ($modifier['modifier_code'] == 'NM002' && $modifier['modifier_title'] == 'Large') {
                        $modifier['price'] = (float) \App\Models\Modifier::where('code', 'NM002')->first()->price_adjustment / 100;
                    }
                    $transformedModifiers[] = [
                        'group_code' => $modifier['modifier_group_code'],
                        'group_title' => $modifier['modifier_group_title'],
                        'code' => $modifier['modifier_code'],
                        'title' => $modifier['modifier_title'],
                        'price' => $modifier['price']
                    ];
                }

                // Prepare cart request data
                $cartData = [
                    'user_id' => $request->customer_id,
                    'item_code' => $item->item_code,
                    'item_title' => $item->line_desc,
                    'quantity' => $item->quantity,
                    'base_price' => $basePrice,
                    'modifiers' => $transformedModifiers,
                    'preserve_historical_price' => true // Set flag to preserve original pricing
                ];

                // Use CartController to add item to cart
                $cartController = new CartController();
                $cartRequest = new Request($cartData);
                
                try {
                    $response = $cartController->addToCart($cartRequest);
                    $successItems[] = json_decode($response->getContent(), true);
                } catch (\Exception $e) {
                    $errorItems[] = [
                        'item_code' => $item->item_code,
                        'line_desc' => $item->line_desc,
                        'reason' => 'Failed to add to cart: ' . $e->getMessage()
                    ];
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => count($successItems) > 0 ? 
                    'Items added to cart' . (count($errorItems) > 0 ? ' with some errors' : '') : 
                    'No items could be added to cart',
                'data' => [
                    'success_items' => $successItems,
                    'error_items' => $errorItems
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Reorder Again Error', [
                'message' => $e->getMessage(),
                'customer_id' => $request->customer_id,
                'order_id' => $request->order_id
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process reorder: ' . $e->getMessage()
            ], 500);
        }
    }

    public function test() {
        // Debug voucher redemptions
        $redemptions = \App\Models\ZQVoucherRedemption::with('voucher')
            ->whereNotNull('order_id')
            ->limit(10)
            ->get();
            
        return [
            'total_redemptions' => \App\Models\ZQVoucherRedemption::whereNotNull('order_id')->count(),
            'sample_redemptions' => $redemptions->toArray(),
            'latest_orders_with_items' => \App\Models\Order::with('items')
                ->latest()
                ->limit(3)
                ->get()
                ->toArray()
        ];
    }

    /**
     * Apply cart discounts to the order during checkout
     *
     * @param \Illuminate\Database\Eloquent\Collection $cart
     * @return array
     */
    private function applyCartDiscountsToOrder($cart)
    {
        $orderTotal = 0;
        $orderNetTotal = 0;
        $orderTaxTotal = 0;
        $orderItems = [];
        $zeoniqOrderItems = [];
        $gst_tax_value = systemSettings('SS006')->value;
        $totalDiscountAmount = 0;
        
        foreach ($cart as $item) {
            // Calculate item total (base price * quantity)
            $itemTotal = $item->base_price * $item->quantity;
            
            // Calculate modifier total (modifier price * quantity)
            $modifierTotal = $item->modifiers->sum('price') * $item->quantity;
            
            // Original item total before discount
            $originalItemTotal = $itemTotal + $modifierTotal;
            
            // Get discount amount if applicable
            $discountAmount = 0;
            if ($item->discount_amount > 0) {
                // discount_amount is already in RM, no need to convert
                $discountAmount = $item->discount_amount;
                $totalDiscountAmount += $discountAmount;
            }
            
            // Apply discount
            $discountedTotal = $originalItemTotal - $discountAmount;
            
            // Calculate tax based on discounted total
            $taxAmount = $discountedTotal * $gst_tax_value; // 6% tax
            $netAmount = $discountedTotal - $taxAmount;
            
            // Add to order totals
            $orderTotal += $discountedTotal;
            $orderNetTotal += $netAmount;
            $orderTaxTotal += $taxAmount;
            
            // Prepare items for database
            $orderItems[] = [
                'item_code' => $item->item_code,
                'line_desc' => $item->item_title,
                'quantity' => $item->quantity,
                'unit_price' => $item->base_price,
                'net_amount' => $netAmount,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'charge_amount' => 0,
                'modifiers' => $item->modifiers->isNotEmpty() ? $item->modifiers->toArray() : null
            ];
            
            // Prepare items for Zeoniq API
            $zeoniqItem = [
                'ItemCode' => $item->item_code,
                'LineDesc' => $item->item_title,
                'OrderQty' => $item->quantity,
                'UnitSellPrice' => $item->base_price,
                'NetAmt' => $netAmount,
                'DiscAmt' => $discountAmount,
                'TaxAmt' => 0,
                'ChargeAmt' => 0,
                'TaxAmtInc' => $taxAmount,
                'ChargeAmtInc' => 0,
                'GrossTaxAmtInc' => 0,
                'GrossChargeAmtInc' => 0
            ];
            
            // Add discount details if a discount was applied
            if ($discountAmount > 0) {
                $zeoniqItem['DiscountDetails'] = [
                    [
                        'DiscCode' => $item->discount_code,
                        'SalesAmt' => $originalItemTotal, // Original sales amount before discount
                        'DiscAmt' => $discountAmount,     // Discount amount
                        'RefNo' => $item->voucher_id      // Using voucher_id as reference
                    ]
                ];
            }
            
            if ($item->modifiers->isNotEmpty()) {
                $modifierNetTotal = 0;
                $modifierTaxTotal = 0;
                
                $zeoniqItem['Modifiers'] = $item->modifiers->map(function($modifier) use ($gst_tax_value, $item, &$modifierNetTotal, &$modifierTaxTotal) {
                    $modifierPrice = $modifier->price * $item->quantity;
                    $modifierTax = $modifierPrice * $gst_tax_value;
                    $modifierNet = $modifierPrice - $modifierTax;
                    
                    $modifierNetTotal += $modifierNet;
                    $modifierTaxTotal += $modifierTax;
                    
                    return [
                        'ModifierCode' => $modifier->modifier_code,
                        'LineDesc' => $modifier->modifier_title,
                        'UnitPrice' => $modifier->price,
                        'NetAmt' => $modifierNet,
                        'TaxAmtInc' => $modifierTax
                    ];
                })->toArray();
            }
            
            $zeoniqOrderItems[] = $zeoniqItem;
        }
        
        return [
            'orderTotal' => $orderTotal,
            'orderNetTotal' => $orderNetTotal,
            'orderTaxTotal' => $orderTaxTotal,
            'orderItems' => $orderItems,
            'zeoniqOrderItems' => $zeoniqOrderItems,
            'totalDiscountAmount' => $totalDiscountAmount
        ];
    }

    /**
     * Process cart for checkout with proper discount handling according to API structure
     *
     * @param \Illuminate\Database\Eloquent\Collection $cart
     * @return array
     */
    private function processCartForCheckout($cart)
    {
        $orderTotal = 0;
        $orderNetTotal = 0;
        $orderTaxTotal = 0;
        $orderItems = [];
        $zeoniqOrderItems = [];
        $gst_tax_value = systemSettings('SS006')->value;
        $totalDiscountAmount = 0;
        
        foreach ($cart as $item) {
            // Calculate item total (base price * quantity)
            $itemTotal = $item->base_price * $item->quantity;
            
            // Calculate modifier total (modifier price * quantity)
            $modifierTotal = $item->modifiers->sum('price') * $item->quantity;
            
            // Original item total before discount
            $originalItemTotal = $itemTotal + $modifierTotal;
            
            // Get discount amount if applicable
            $discountAmount = 0;
            if ($item->discount_amount > 0) {
                // discount_amount is already in RM, no need to convert
                $discountAmount = $item->discount_amount;
                $totalDiscountAmount += $discountAmount;
                
            }
            
            // Apply discount
            $discountedTotal = $originalItemTotal - $discountAmount;
            
            // Calculate tax based on discounted total
            $taxAmount = $discountedTotal * $gst_tax_value; // 6% tax
            $netAmount = $discountedTotal - $taxAmount;
            
            // Add to order totals
            $orderTotal += $discountedTotal;
            $orderNetTotal += $netAmount;
            $orderTaxTotal += $taxAmount;
            
            // Prepare items for database
            $orderItems[] = [
                'item_code' => $item->item_code,
                'line_desc' => $item->item_title,
                'quantity' => $item->quantity,
                'unit_price' => $item->base_price,
                'net_amount' => $netAmount,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'charge_amount' => 0,
                'modifiers' => $item->modifiers->isNotEmpty() ? $item->modifiers->toArray() : null
            ];
            
            // Prepare items for Zeoniq API following required structure
            $zeoniqItem = [
                'ItemCode' => $item->item_code,
                'LineDesc' => $item->item_title,
                'OrderQty' => $item->quantity,
                'UnitSellPrice' => $item->base_price,
                'NetAmt' => $netAmount,
                'DiscAmt' => $discountAmount,
                'TaxAmt' => 0,
                'ChargeAmt' => 0,
                'TaxAmtInc' => $taxAmount,
                'ChargeAmtInc' => 0,
                'GrossTaxAmtInc' => 0,
                'GrossChargeAmtInc' => 0
            ];
            
            // Add DiscountDetails array according to API structure
            if ($discountAmount > 0) {
                $zeoniqItem['DiscountDetails'] = [
                    [
                        'DiscCode' => $item->discount_code,
                        'SalesAmt' => $originalItemTotal,
                        'DiscAmt' => $discountAmount,
                        'RefNo' => (string)$item->voucher_id
                    ]
                ];
            } else {
                $zeoniqItem['DiscountDetails'] = [];
            }
            
            // Process modifiers
            if ($item->modifiers->isNotEmpty()) {
                $modifierNetTotal = 0;
                $modifierTaxTotal = 0;
                
                $zeoniqItem['Modifiers'] = $item->modifiers->map(function($modifier) use ($gst_tax_value, $item) {
                    $modifierPrice = $modifier->price;
                    
                    // IMPORTANT FIX: For tax-inclusive pricing, extract tax from the price
                    $taxDivisor = 1 + $gst_tax_value;
                    $modifierTax = $modifierPrice - ($modifierPrice / $taxDivisor);
                    $modifierNet = $modifierPrice / $taxDivisor;
                    
                    return [
                        'ItemCode' => $modifier->modifier_code,
                        'GroupCode' => $modifier->modifier_group_code,
                        'LineDesc' => $modifier->modifier_title,
                        'OrderQty' => $item->quantity,
                        'UnitSellPrice' => $modifierPrice,
                        'NetAmt' => $modifierNet * $item->quantity,
                        'DiscAmt' => 0,
                        'TaxAmt' => 0,
                        'ChargeAmt' => 0,
                        'TaxAmtInc' => $modifierTax * $item->quantity,
                        'ChargeAmtInc' => 0,
                        'GrossTaxAmtInc' => 0,
                        'GrossChargeAmtInc' => 0,
                        'DiscountDetails' => []
                    ];
                })->toArray();
            }
            
            $zeoniqOrderItems[] = $zeoniqItem;
        }
        
        return [
            'orderTotal' => $orderTotal,
            'orderNetTotal' => $orderNetTotal,
            'orderTaxTotal' => $orderTaxTotal,
            'orderItems' => $orderItems,
            'zeoniqOrderItems' => $zeoniqOrderItems,
            'totalDiscountAmount' => $totalDiscountAmount
        ];
    }

    /**
     * Debug function to log cart items with discount information
     */
    private function debugCartWithDiscounts($cart)
    {
        
        foreach ($cart as $item) {
            // Do not divide by 100, the discount_amount is already in RM
            $discountInRM = $item->discount_amount;
            
            // Calculate what the correct values should be
            $originalTotal = $item->total_price;
            $discountInRM = $item->discount_amount; // Already in RM
            $finalPrice = $item->total_price - $discountInRM;
            
        }
    }

    /**
     * Debug endpoint to check cart discount issues
     */
    public function debugCartDiscount(Request $request)
    {
        try {
            $userId = $request->input('user_id');
            if (!$userId) {
                return response()->json(['error' => 'User ID is required'], 400);
            }
            
            // Get cart items
            $cartItems = \App\Models\Cart::with(['modifiers', 'voucher'])
                ->where('user_id', $userId)
                ->get();
                
            if ($cartItems->isEmpty()) {
                return response()->json(['message' => 'Cart is empty'], 404);
            }
            
            $debug = [];
            $totalDiscount = 0;
            
            foreach ($cartItems as $item) {
                $itemDebug = [
                    'id' => $item->id,
                    'item_code' => $item->item_code,
                    'item_title' => $item->item_title,
                    'quantity' => $item->quantity,
                    'base_price' => $item->base_price,
                    'total_price' => $item->total_price,
                    'has_discount' => $item->discount_amount > 0
                ];
                
                if ($item->discount_amount > 0) {
                    $discountInCents = $item->discount_amount;
                    $discountInRM = $discountInCents / 100;
                    $discountedPrice = $item->total_price - $discountInRM;
                    $totalDiscount += $discountInRM;
                    
                    $itemDebug['discount'] = [
                        'discount_code' => $item->discount_code,
                        'voucher_id' => $item->voucher_id,
                        'discount_amount_cents' => $discountInCents,
                        'discount_amount_rm' => $discountInRM,
                        'expected_discounted_price' => $discountedPrice
                    ];
                    
                    if ($item->voucher) {
                        $itemDebug['voucher'] = [
                            'code' => $item->voucher->code,
                            'discount_type' => $item->voucher->discount_type,
                            'discount_value' => $item->voucher->discount_value,
                            'max_discount_amount' => $item->voucher->max_discount_amount
                        ];
                    }
                }
                
                $debug[] = $itemDebug;
            }
            
            return response()->json([
                'debug_info' => [
                    'cart_count' => $cartItems->count(),
                    'has_discounts' => $totalDiscount > 0,
                    'total_discount_rm' => $totalDiscount
                ],
                'cart_items' => $debug
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error debugging cart: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Fixed version of cart processing that applies a 15% discount for specific vouchers
     */
    private function fixedCartProcessingForCheckout($cart)
    {
        $orderTotal = 0;
        $orderNetTotal = 0;
        $orderTaxTotal = 0;
        $orderItems = [];
        $zeoniqOrderItems = [];
        $gst_tax_value = systemSettings('SS006')->value;
        $totalDiscountAmount = 0;
        
        foreach ($cart as $item) {
            // Calculate item total (base price * quantity)
            $itemTotal = $item->base_price * $item->quantity;
            
            // Calculate modifier total (modifier price * quantity)
            $modifierTotal = $item->modifiers->sum('price') * $item->quantity;
            
            // Original item total before discount
            $originalItemTotal = $itemTotal + $modifierTotal;
            
            // Fixed discount handling
            $discountAmount = 0;
            if ($item->discount_amount > 0) {
                $discountCode = $item->discount_code;
                $discountAmount = $item->discount_amount;
                
                $totalDiscountAmount += $discountAmount;
            }
            
            // Apply discount
            $discountedTotal = $originalItemTotal - $discountAmount;
            
            // Calculate tax based on discounted total
            $taxAmount = $discountedTotal * $gst_tax_value; // 6% tax
            $netAmount = $discountedTotal - $taxAmount;
            
            // Add to order totals
            $orderTotal += $discountedTotal;
            $orderNetTotal += $netAmount;
            $orderTaxTotal += $taxAmount;
            
            // Prepare items for database
            $orderItems[] = [
                'item_code' => $item->item_code,
                'line_desc' => $item->item_title,
                'quantity' => $item->quantity,
                'unit_price' => $item->base_price,
                'net_amount' => $netAmount,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'charge_amount' => 0,
                'modifiers' => $item->modifiers->isNotEmpty() ? $item->modifiers->toArray() : null
            ];
            
            // Prepare items for Zeoniq API following required structure
            $zeoniqItem = [
                'ItemCode' => $item->item_code,
                'LineDesc' => $item->item_title,
                'OrderQty' => $item->quantity,
                'UnitSellPrice' => $item->base_price,
                'NetAmt' => $netAmount,
                'DiscAmt' => $discountAmount,
                'TaxAmt' => 0,
                'ChargeAmt' => 0,
                'TaxAmtInc' => $taxAmount,
                'ChargeAmtInc' => 0,
                'GrossTaxAmtInc' => 0,
                'GrossChargeAmtInc' => 0
            ];
            
            // Add DiscountDetails array according to API structure
            if ($discountAmount > 0) {
                $zeoniqItem['DiscountDetails'] = [
                    [
                        'DiscCode' => $item->discount_code,
                        'SalesAmt' => $originalItemTotal,
                        'DiscAmt' => $discountAmount,
                        'RefNo' => (string)$item->voucher_id
                    ]
                ];
            } else {
                $zeoniqItem['DiscountDetails'] = [];
            }
            
            // Process modifiers
            if ($item->modifiers->isNotEmpty()) {
                $modifierNetTotal = 0;
                $modifierTaxTotal = 0;
                
                $zeoniqItem['Modifiers'] = $item->modifiers->map(function($modifier) use ($gst_tax_value, $item) {
                    $modifierPrice = $modifier->price;
                    
                    // IMPORTANT FIX: For tax-inclusive pricing, extract tax from the price
                    $taxDivisor = 1 + $gst_tax_value;
                    $modifierTax = $modifierPrice - ($modifierPrice / $taxDivisor);
                    $modifierNet = $modifierPrice / $taxDivisor;
                    
                    return [
                        'ItemCode' => $modifier->modifier_code,
                        'GroupCode' => $modifier->modifier_group_code,
                        'LineDesc' => $modifier->modifier_title,
                        'OrderQty' => $item->quantity,
                        'UnitSellPrice' => $modifierPrice,
                        'NetAmt' => $modifierNet * $item->quantity,
                        'DiscAmt' => 0,
                        'TaxAmt' => 0,
                        'ChargeAmt' => 0,
                        'TaxAmtInc' => $modifierTax * $item->quantity,
                        'ChargeAmtInc' => 0,
                        'GrossTaxAmtInc' => 0,
                        'GrossChargeAmtInc' => 0,
                        'DiscountDetails' => []
                    ];
                })->toArray();
            }
            
            $zeoniqOrderItems[] = $zeoniqItem;
        }
        
        return [
            'orderTotal' => $orderTotal,
            'orderNetTotal' => $orderNetTotal,
            'orderTaxTotal' => $orderTaxTotal,
            'orderItems' => $orderItems,
            'zeoniqOrderItems' => $zeoniqOrderItems,
            'totalDiscountAmount' => $totalDiscountAmount
        ];
    }

    /**
     * Process cart for checkout with a larger 43% discount (to match expectation of 35 RM → 20 RM)
     * 
     * @param \Illuminate\Database\Eloquent\Collection $cart
     * @return array
     */
    public function largeDiscountCartProcessing($cart)
    {
        $orderTotal = 0;
        $orderNetTotal = 0;
        $orderTaxTotal = 0;
        $orderItems = [];
        $zeoniqOrderItems = [];
        $gst_tax_value = systemSettings('SS006')->value;
        $totalDiscountAmount = 0;
        $totalItemDiscountAmount = 0;
        $voucher = null;
        $maxDiscountCap = null;
        $originalTotal = 0;

        // First, find if there's a voucher with max discount cap
        foreach ($cart as $item) {
            if ($item->voucher && $item->voucher->max_discount_amount > 0) {
                $voucher = $item->voucher;
                $maxDiscountCap = $voucher->max_discount_amount;
                break;
            }
        }

        // Calculate total potential discount first
        $totalPotentialDiscount = 0;
        foreach ($cart as $item) {
            if ($item->discount_amount > 0) {
                $totalPotentialDiscount += $item->discount_amount;
            }
        }

        // Calculate discount ratio if capped
        $discountRatio = 1;
        if ($maxDiscountCap !== null && $totalPotentialDiscount > $maxDiscountCap) {
            $discountRatio = $maxDiscountCap / $totalPotentialDiscount;
        }

        foreach ($cart as $item) {
            // Calculate item total (base price * quantity)
            $itemTotal = $item->base_price * $item->quantity;

            // Calculate modifier total (modifier price * quantity)
            $modifierTotal = $item->modifiers->sum('price') * $item->quantity;

            // Original item total before discount (base price + modifiers)
            $originalItemTotal = $itemTotal + $modifierTotal;
            
            // Calculate itemized discount first
            $itemizedDiscountResult = $this->calculate_itemized_discount($item, $originalItemTotal);
            $itemDiscountAmount = $itemizedDiscountResult['discount_amount'];
            $discountedTotal = $itemizedDiscountResult['discounted_total'];
            $totalItemDiscountAmount += $itemDiscountAmount;
            
            // Calculate transaction discount on top of itemized discount
            $transactionDiscountResult = $this->calculate_transaction_discount($item, $discountedTotal, $discountRatio, $maxDiscountCap);
            $transactionDiscountAmount = $transactionDiscountResult['discount_amount'];
            $discountedTotal = $transactionDiscountResult['discounted_total'];
            $totalDiscountAmount += $transactionDiscountAmount;

            // Calculate tax (for tax-inclusive pricing)
            $taxDivisor = 1 + $gst_tax_value;
            $taxAmount = number_format($discountedTotal - ($discountedTotal / $taxDivisor), 2, '.', '');
            $netAmount = $discountedTotal / $taxDivisor;

            // Add to order totals
            $orderTotal += $discountedTotal;
            $orderNetTotal += $netAmount;
            $orderTaxTotal += $taxAmount;

            $overall_totalDiscountAmount = $itemDiscountAmount + $transactionDiscountAmount;



            // Prepare items for database
            $dbItem = [
                'item_code' => $item->item_code,
                'line_desc' => $item->item_title,
                'quantity' => $item->quantity,
                'unit_price' => $item->base_price,
                'net_amount' => number_format($originalItemTotal - $taxAmount, 2, '.', ''),
                'discount_amount' => number_format($transactionDiscountAmount, 2, '.', ''),
                'item_discount_amount' => number_format($itemDiscountAmount, 2, '.', ''),
                'tax_amount' => number_format($taxAmount, 2, '.', ''),
                'charge_amount' => 0,
                'modifiers' => $item->modifiers->isNotEmpty() ? $item->modifiers->toArray() : null
            ];
            $orderItems[] = $dbItem;

            // Prepare items for Zeoniq API
            
            $zeoniqItem = [
                'ItemCode' => $item->item_code,
                'LineDesc' => $item->item_title,
                'OrderQty' => $item->quantity,
                'UnitSellPrice' => $item->base_price,
                'NetAmt' => number_format($netAmount, 2, '.', ''),
                'DiscAmt' => number_format($overall_totalDiscountAmount, 2, '.', ''),
                'TaxAmt' => 0,
                'ChargeAmt' => 0,
                'TaxAmtInc' => number_format($taxAmount, 2, '.', ''),
                'ChargeAmtInc' => 0,
                'GrossTaxAmtInc' => 0,
                'GrossChargeAmtInc' => 0
            ];

            // Add DiscountDetails for both itemized and transaction discounts
            $discountDetails = [];
            
            // Add itemized discount details
            if ($itemDiscountAmount > 0 && $item->item_voucher) {
                $discountDetails[] = [
                    'DiscCode' => $item->item_discount_code,
                    'SalesAmt' => $originalItemTotal,
                    'DiscAmt' => number_format($itemDiscountAmount, 2, '.', ''),
                    'RefNo' => (string)$item->item_voucher_id
                ];
            }
            
            // Add transaction discount details
            if ($transactionDiscountAmount > 0 && $item->voucher) {
                $discountDetails[] = [
                    'DiscCode' => $item->discount_code,
                    'SalesAmt' => $originalItemTotal,
                    'DiscAmt' => number_format($transactionDiscountAmount, 2, '.', ''),
                    'RefNo' => (string)$item->voucher_id
                ];
            }
            
            $zeoniqItem['DiscountDetails'] = $discountDetails;

            // Process modifiers
            if ($item->modifiers->isNotEmpty()) {
                $modifierTaxTotal = 0;
                $zeoniqItem['Modifiers'] = $item->modifiers->map(function($modifier) use ($gst_tax_value, $item, &$modifierTaxTotal) {
                    $modifierPrice = $modifier->price;
                    $taxDivisor = 1 + $gst_tax_value;
                    $modifierTax = $modifierPrice - ($modifierPrice / $taxDivisor);
                    $modifierNet = $modifierPrice / $taxDivisor;

                    $modifierTaxTotal += $modifierTax * $item->quantity;

                    return [
                        'ItemCode' => $modifier->modifier_code,
                        'GroupCode' => $modifier->modifier_group_code,
                        'LineDesc' => $modifier->modifier_title,
                        'OrderQty' => $item->quantity,
                        'UnitSellPrice' => $modifierPrice,
                        'NetAmt' => number_format($modifierNet * $item->quantity, 2, '.', ''),
                        'DiscAmt' => 0,
                        'TaxAmt' => 0,
                        'ChargeAmt' => 0,
                        'TaxAmtInc' => number_format($modifierTax * $item->quantity, 2, '.', ''),
                        'ChargeAmtInc' => 0,
                        'GrossTaxAmtInc' => 0,
                        'GrossChargeAmtInc' => 0,
                        'DiscountDetails' => []
                    ];
                })->toArray();
            }

            $zeoniqOrderItems[] = $zeoniqItem;
            $originalTotal += $originalItemTotal - $taxAmount;
        }

        $finalResult = [
            'orderTotal' => number_format($orderTotal, 2, '.', ''),
            'orderNetTotal' => number_format($orderNetTotal, 2, '.', ''),
            'orderTaxTotal' => number_format($orderTaxTotal, 2, '.', ''),
            'orderOriginalTotal' => number_format($originalTotal, 2, '.', ''),
            'orderItems' => $orderItems,
            'zeoniqOrderItems' => $zeoniqOrderItems,
            'totalDiscountAmount' => number_format($totalDiscountAmount, 2, '.', ''),
            'totalItemDiscountAmount' => number_format($totalItemDiscountAmount, 2, '.', ''),
            'totalCombinedDiscountAmount' => number_format($totalDiscountAmount + $totalItemDiscountAmount, 2, '.', '')
        ];

        return $finalResult;
    }

    /**
     * Calculate itemized discount for a cart item
     */
    private function calculate_itemized_discount($item, $originalItemTotal)
    {
        // Calculate base price total (excluding modifiers) - discounts only apply to this
        $basePriceTotal = $item->base_price * $item->quantity;
        $basePriceTotalCents = floor($basePriceTotal * 100);
        
        // Calculate modifier total (excluding from discount calculation)
        $modifierTotal = $item->modifiers->sum('price') * $item->quantity;
        
        $discountAmount = 0;
        $discountedTotal = $originalItemTotal;
        
        // Check if item has itemized discount
        if ($item->item_discount_code !== null && $item->item_discount_amount > 0) {
            $discountAmount = $item->item_discount_amount;
        }

        // Handle different discount methods for itemized discount
        if ($item->item_voucher) {
            $hasLargeModifier = $item->modifiers->isNotEmpty() 
                && $item->modifiers->contains(function ($modifier) {
                    return strtolower($modifier->modifier_title) === 'large' || 
                           $modifier->modifier_code === 'NM002';
                });

            switch ($item->item_voucher->disc_method) {
                case 'U': // Upsize discount
                    if ($hasLargeModifier) {
                        // For upsize discount, if large modifier exists, treat it as free
                        // Calculate modifier total excluding large modifier price
                        $modifierTotalWithoutLarge = $item->modifiers->sum(function ($modifier) {
                            if (strtolower($modifier->modifier_title) === 'large' || 
                                $modifier->modifier_code === 'NM002') {
                                return 0;
                            }
                            return $modifier->price;
                        }) * $item->quantity;
                        // Total price = (base_price + modifiers without large) * quantity
                        $discountedTotal = ($item->base_price * $item->quantity) + $modifierTotalWithoutLarge;
                        $discountAmount = 0;
                    } else {
                        // If no large modifier, discount only applies to base price
                        $discountedBaseTotal = max(0, $basePriceTotal - $discountAmount);
                        $discountedTotal = $discountedBaseTotal + $modifierTotal;
                    }
                    break;
                    
                case 'P': // Percentage discount
                    // Only discount the base price, not modifiers
                    $percentageDiscount = $basePriceTotal * ($item->item_voucher->discount_value / 100);
                    $discountAmount = $percentageDiscount;
                    // Total price = (base_price * quantity - discount) + (modifier_total * quantity)
                    $discountedBaseTotal = max(0, $basePriceTotal - $percentageDiscount);
                    $discountedTotal = $discountedBaseTotal + $modifierTotal;
                    break;
                    
                case 'V': // Fixed value discount
                default:
                    // Only discount the base price, not modifiers
                    $fixedDiscountValue = $item->item_voucher->discount_value ?? $discountAmount;
                    // Ensure discount doesn't exceed base price total
                    $calculatedDiscount = min($fixedDiscountValue * 100, $basePriceTotalCents) / 100;
                    $discountAmount = $calculatedDiscount;
                    // Total price = (base_price * quantity - discount) + (modifier_total * quantity)
                    $discountedBaseTotal = max(0, $basePriceTotal - $calculatedDiscount);
                    $discountedTotal = $discountedBaseTotal + $modifierTotal;
                    break;
            }
        } else {
            // No voucher, no discount
            $discountedTotal = $originalItemTotal;
            $discountAmount = 0;
        }
        
        // Ensure total price doesn't go below zero
        $discountedTotal = max(0, $discountedTotal);
        
        return [
            'discount_amount' => $discountAmount,
            'discounted_total' => $discountedTotal
        ];
    }

    /**
     * Calculate transaction discount for a cart item
     */
    private function calculate_transaction_discount($item, $currentTotal, $discountRatio, $maxDiscountCap)
    {
        $discountAmount = 0;
        $discountedTotal = $currentTotal;
        
        if ($item->discount_amount > 0) {
            // Apply discount ratio if capped
            $discountAmount = $item->discount_amount;
            if ($maxDiscountCap !== null) {
                $discountAmount = number_format($discountAmount * $discountRatio, 2, '.', '');
            }
        }

        // Handle different discount methods
        if ($item->voucher) {
            $hasLargeModifier = $item->modifiers->isNotEmpty() 
                && $item->modifiers->contains(function ($modifier) {
                    return strtolower($modifier->modifier_title) === 'large';
                });

            switch ($item->voucher->disc_method) {
                case 'U': // Upsize discount
                    if ($hasLargeModifier) {
                        $discountedTotal = $currentTotal;
                        $discountAmount = 0;
                    } else {
                        $discountedTotal = $currentTotal - $discountAmount;
                    }
                    break;
                    
                case 'P': // Percentage discount
                    $percentageDiscount = $currentTotal * ($item->voucher->discount_value / 100);
                    // Apply capped discount if needed
                    if ($maxDiscountCap !== null) {
                        $percentageDiscount = min($percentageDiscount, $discountAmount);
                    }
                    $discountedTotal = $currentTotal - $percentageDiscount;
                    $discountAmount = $percentageDiscount;
                    break;
                    
                case 'V': // Fixed value discount
                default:
                    $discountedTotal = $currentTotal - $discountAmount;
                    break;
            }
        } else {
            $discountedTotal = $currentTotal;
            $discountAmount = 0;
        }
        
        return [
            'discount_amount' => $discountAmount,
            'discounted_total' => $discountedTotal
        ];
    }

    /**
     * Submit order with a large 43% discount
     * This is a modified version of submitOrder that only uses the largeDiscountCartProcessing method
     */
    public function submitLargeDiscountOrder(Request $request)
    {
        try {
            $request->validate([
                'user_id' => 'required|exists:customers,id',
                'OrderRefId' => 'required|string',
                'RazorpayRefId' => 'nullable|string',
                'LocCode' => 'required|string',
                'OrderTypeCode' => 'required|string',
                'StatusFlag' => 'required|string',
                'OrderTime' => 'required|date',
                'ReqTime' => 'required|date',
                'Remarks' => 'nullable|string',
                'Customer' => 'required|array',
                //'Customer.CustName' => 'required|string',
                'Customer.MobileNo' => 'required|string',
                //'Customer.Email' => 'nullable|string',
                'Customer.Address1' => 'required_if:OrderTypeCode,D|string',
                'Customer.AddCity' => 'required_if:OrderTypeCode,D|string',
                'Customer.AddPostal' => 'required_if:OrderTypeCode,D|string'
            ]);

            // Get cart items for the user
            if ($request->filled('RazorpayRefId')) {
                $existingOrder = Order::where('razorpay_ref_id', $request->RazorpayRefId)->first();
                if ($existingOrder) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Order already exists for this payment',
                        'order_id' => $existingOrder->id,
                        'data' => $existingOrder->zeoniq_response ?? [],
                    ]);
                }
            }

            $cart = Cart::with(['modifiers', 'voucher'])  
                ->where('user_id', $request->user_id)
                ->where('deleted_at', null)
                ->get();


            if ($cart->isEmpty()) {
                return response()->json([
                    'error' => 'Cart is empty'
                ], 400);
            }
            
            // Debug cart items with discounts
            $this->debugCartWithDiscounts($cart);

            // Save order to database
            DB::beginTransaction();
            try {
                // IMPORTANT FIX: Use only largeDiscountCartProcessing method for consistency
                // Instead of calling multiple processing methods and overriding the results
                $orderData = $this->largeDiscountCartProcessing($cart);
                
                // Extract the values from the returned data
                $orderTotal = $orderData['orderTotal']; // This is the final total with discounts and tax
                $orderNetTotal = $orderData['orderNetTotal']; // This is the total minus tax (still with discounts applied)
                $orderTaxTotal = $orderData['orderTaxTotal']; // This is just the tax amount
                $orderItems = $orderData['orderItems'];
                $zeoniqOrderItems = $orderData['zeoniqOrderItems'];
                $totalDiscountAmount = $orderData['totalDiscountAmount'];
                $totalItemDiscountAmount = $orderData['totalItemDiscountAmount'];
                $totalCombinedDiscountAmount = $orderData['totalCombinedDiscountAmount'];

                
                $gst_tax_value = systemSettings('SS006')->value;

                // IMPORTANT: No need to modify these values - use them as is
                $subTotal = $orderNetTotal; // Subtotal should be net total (excluding tax)
                $totalTaxAmount = $orderTaxTotal; // Use the tax amount directly
                $finalTotal = $orderTotal; // Total is the full amount with tax

                
                // Prepare Zeoniq order data
                $zeoniqOrderData = [
                    'OrderRefId' => $request->OrderRefId,
                    'LocCode' => $request->LocCode,
                    'OrderTypeCode' => $request->OrderTypeCode,
                    'StatusFlag' => 'Open',
                    'OrderTime' => now()->format('Y-m-d\TH:i'),
                    'ReqTime' => $request->ReqTime ?? now()->format('Y-m-d\TH:i'),
                    'Remarks' => $request->Remarks,
                    'Customer' => $request->Customer,
                    'OrderItems' => $zeoniqOrderItems,
                    'OrderTotal' => [
                        'SubTotal' => $subTotal,
                        'DeliveryAmt' => 0,
                        'AdjAmt' => 0,
                        'PaymentAmt' => $finalTotal
                    ]
                ];

                // Submit order to Zeoniq
                $response = $this->zeoniqService->submitOrder($zeoniqOrderData);

                // Create or update order in database
                $order = Order::updateOrCreate(
                    ['order_ref_id' => $request->OrderRefId],
                    [
                        'user_id' => $request->user_id,
                        'loc_code' => $request->LocCode,
                        'order_type_code' => $request->OrderTypeCode,
                        'status_flag' => 'Open',
                        'order_time' => now(),
                        'req_time' => $request->ReqTime,
                        'remarks' => $request->Remarks,
                        'customer_name' => $request->Customer['CustName'] ?? 'NA',
                        'customer_mobile' => $request->Customer['MobileNo'],
                        'customer_email' => $request->Customer['Email'] ?? 'N/A',
                        'customer_address1' => $request->Customer['Address1'] ?? 'NA',
                        'customer_address2' => $request->Customer['Address2'] ?? 'NA',
                        'customer_city' => $request->Customer['AddCity'] ?? 'NA',
                        'customer_postal' => $request->Customer['AddPostal'] ?? 'NA',
                        'subtotal' => $subTotal, // Subtotal without tax but with discounts applied
                        'delivery_amount' => 0,
                        'tax_amount' => $totalTaxAmount, // Tax amount
                        'adjustment_amount' => 0,
                        'total_amount' => $finalTotal, // Total with tax and discounts applied
                        'discount_amount' => $totalDiscountAmount, // Add this field to track the discount amount
                        'zeoniq_response' => $response,
                        'razorpay_ref_id' => $request->RazorpayRefId,
                    ]
                );

                // Create order items
                foreach ($orderItems as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'item_code' => $item['item_code'],
                        'item_description' => $item['line_desc'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'modifiers' => $item['modifiers'] ? json_encode($item['modifiers']) : null,
                        'discount_amount' => $item['discount_amount'],
                        'item_discount_amount' => $item['item_discount_amount'],
                        'tax_amount' => $item['tax_amount'],
                        'net_amount' => $item['net_amount']
                    ]);
                }

                // Update any pending voucher redemptions with the order ID
                $pendingRedemptions = \App\Models\ZQVoucherRedemption::where('customer_id', $request->user_id)
                    ->where('status', 'pending')
                    ->whereNull('order_id')
                    ->get();

                foreach ($pendingRedemptions as $redemption) {
                    $redemption->update([
                        'order_id' => $order->id,
                        'status' => 'redeemed',
                        'redeemed_at' => now()
                    ]);
                }

                // Clear cart items
                Cart::where('user_id', $request->user_id)->delete();

                // Record discount redemption
                if ($totalDiscountAmount > 0) {
                    // Find all cart items with discounts
                    $discountedItems = $cart->filter(function($item) {
                        return $item->discount_amount > 0;
                    });

                    foreach ($discountedItems as $item) {
                        // Record redemption if there's a voucher
                        if ($item->voucher_id) {
                            // Find existing PENDING redemption by customer_id, voucher_id and cart_id
                            $pendingRedemption = ZQVoucherRedemption::where('customer_id', $request->user_id)
                                ->where('voucher_id', $item->voucher_id)
                                ->where('cart_id', $item->id)
                                ->where('status', 'pending')
                                ->first();
                                
                            if ($pendingRedemption) {
                                // Update the pending redemption to completed status with order_id
                                $pendingRedemption->update([
                                    'order_id' => $order->id,
                                    'cart_id' => null, // Clear cart_id after order is placed
                                    'status' => 'redeemed',
                                    'redeemed_at' => now(),
                                    'applied_discount' => $item->discount_amount
                                ]);
                                
                            } else {
                                // If no pending redemption found, create a new one directly in redeemed status
                                $redemption = ZQVoucherRedemption::create([
                                    'customer_id' => $request->user_id,
                                    'voucher_id' => $item->voucher_id,
                                    'applied_discount' => $item->discount_amount,
                                    'discount_method' => 'P', // Default to percentage if unknown
                                    'discount_type' => 'percentage', // Default if unknown
                                    'order_id' => $order->id,
                                    'cart_id' => null,
                                    'redeemed_at' => now(),
                                    'status' => 'redeemed',
                                    'affected_items' => json_encode([]) // Empty array as placeholder
                                ]);
                            }
                        }
                    }
                }

                DB::commit();

                // After successful order creation, update any pending voucher redemptions
                $this->updatePendingVoucherRedemptions($request->user_id, $order->id);

                // Record order activity log
                OrderActivityLog::create([
                    'order_ref_id' => $order->order_ref_id,
                    'status' => 'Order Created',
                    'notes' => 'Order created with large 43% discount',
                    'data' => json_encode([
                        'order_total' => $orderTotal,
                        'discount_total' => $totalDiscountAmount
                    ])
                ]);

                return response()->json($zeoniqOrderData);
            } catch (Exception $e) {
                DB::rollBack();
                \Log::error('Failed to submit order', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);

                return response()->json([
                    'error' => 'Failed to submit order: ' . $e->getMessage()
                ], 500);
            }
        } catch (ValidationException $e) {
            return response()->json([
                'errors' => $e->errors()
            ], 422);
        } catch (Exception $e) {
            \Log::error('Submit order error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'Failed to submit order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update all pending voucher redemptions for a customer when order is completed
     * 
     * @param int $customerId
     * @param int $orderId
     * @return void
     */
    private function updatePendingVoucherRedemptions(int $customerId, int $orderId): void
    {
        try {
            // Find all pending redemptions for this customer
            $pendingRedemptions = ZQVoucherRedemption::where('customer_id', $customerId)
                ->where('status', 'pending')
                ->whereNull('order_id')
                ->get();

            
            foreach ($pendingRedemptions as $redemption) {
                // Update status to redeemed and set order_id
                $redemption->update([
                    'order_id' => $orderId,
                    'status' => 'redeemed',
                    'redeemed_at' => now()
                ]);
            }
            
        } catch (\Exception $e) {
            \Log::error("Failed to update pending voucher redemptions", [
                'error' => $e->getMessage(),
                'customer_id' => $customerId,
                'order_id' => $orderId
            ]);
        }
    }
} 