<?php

namespace App\Http\Controllers;

use App\Models\ZDiscount;
use App\Models\AdvocadoVouchers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ZDiscountsController extends Controller
{
    /**
     * Search for ZDiscounts with filtering for already assigned ones
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request)
    {
        try {
            $query = $request->input('q');
            $advocadoVoucherId = $request->input('advocadoVoucherId');
            $page = $request->input('page', 1);
            $perPage = 30;

            // Get all used discount IDs and codes (for better debugging)
            $usedDiscounts = DB::table('advocado_vouchers')
                ->join('z_discounts', 'advocado_vouchers.zdiscount_id', '=', 'z_discounts.id')
                ->whereNotNull('advocado_vouchers.zdiscount_id')
                ->select('advocado_vouchers.id as voucher_id', 'z_discounts.id as disc_id', 'z_discounts.disc_code')
                ->get();

            // Log the currently used discount codes for debugging
            Log::info('Currently mapped discount codes:', $usedDiscounts->pluck('disc_code', 'voucher_id')->toArray());
            
            // Get IDs of already assigned ZDiscounts
            $excludeIds = $usedDiscounts->pluck('disc_id')->toArray();
            
            // If editing, remove the current voucher's discount from the exclusion list
            if (!empty($advocadoVoucherId)) {
                $currentMapping = AdvocadoVouchers::find($advocadoVoucherId);
                if ($currentMapping && $currentMapping->zdiscount_id) {
                    $key = array_search($currentMapping->zdiscount_id, $excludeIds);
                    if ($key !== false) {
                        Log::info("Removing current discount ID {$currentMapping->zdiscount_id} from exclusion list for voucher {$advocadoVoucherId}");
                        unset($excludeIds[$key]);
                    }
                }
            }

            Log::info('Search query: ' . $query . ', Excluded discount IDs: ' . implode(', ', $excludeIds));

            // Get discounts not already mapped to vouchers
            $discounts = ZDiscount::where(function ($q) use ($query) {
                    $q->where('disc_code', 'like', "%{$query}%")
                      ->orWhere('disc_desc', 'like', "%{$query}%")
                      ->orWhere('disc_short_desc', 'like', "%{$query}%");
                })
                ->whereNotIn('id', $excludeIds)
                ->where('inactive_flag', 0) // Only active discounts
                ->orderBy('disc_code')
                ->paginate($perPage, ['*'], 'page', $page);

            // Get all discount codes in the results for debugging
            $resultDiscCodes = collect($discounts->items())->pluck('disc_code')->toArray();
            Log::info('Result discount codes: ' . implode(', ', $resultDiscCodes));

            $items = collect($discounts->items())->map(function ($discount) {
                return [
                    'id' => $discount->id,
                    'disc_code' => $discount->disc_code,
                    'disc_desc' => $discount->disc_desc,
                    'disc_short_desc' => $discount->disc_short_desc,
                ];
            });

            return response()->json([
                'items' => $items,
                'total_count' => $discounts->total(),
            ]);
        } catch (\Exception $e) {
            Log::error('Error in ZDiscount search: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'items' => [],
                'total_count' => 0,
                'error' => 'An error occurred while searching for discounts'
            ], 500);
        }
    }
} 