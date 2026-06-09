<?php

namespace App\Services;

use App\Models\{
    MenuSet, MenuCategory, MenuItem,
    ModifierGroup, Modifier, SubModifierGroup, SubModifier,
    ProductItem, ProductItemImage,
    ServiceHour, ServicePeriod,
    Location
};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ZeoniqSyncService
{
    protected $zeoniqService;

    public function __construct(ZeoniqService $zeoniqService)
    {
        $this->zeoniqService = $zeoniqService;
    }

    public function syncMenu(string $locationCode, bool $reset = false): array
    {
        try {
            if ($reset) {
                $this->resetMenuData();
            }

            $menuData = $this->zeoniqService->getMenu($locationCode);
            
            if (empty($menuData)) {
                throw new \Exception("No menu data received from API");
            }

            // Log all products with "W" in code or name for debugging
            $productsWithW = [];
            $allItemCodes = [];
            foreach ($menuData['OrderMenus'] ?? [] as $orderMenu) {
                if (!empty($orderMenu['MenuSets'])) {
                    foreach ($orderMenu['MenuSets'] as $menuSetData) {
                        if (!empty($menuSetData['MenuCatgs'])) {
                            foreach ($menuSetData['MenuCatgs'] as $categoryData) {
                                if (!empty($categoryData['MenuItems'])) {
                                    foreach ($categoryData['MenuItems'] as $itemData) {
                                        $itemCode = $itemData['ItemCode'] ?? '';
                                        $itemName = $itemData['Title'] ?? '';
                                        
                                        // Collect all item codes for summary
                                        $allItemCodes[] = $itemCode;
                                        
                                        // Check if code or name contains "W"
                                        if (stripos($itemCode, 'W') !== false || stripos($itemName, 'W') !== false || stripos($itemName, '(W)') !== false) {
                                            $productsWithW[] = [
                                                'item_code' => $itemCode,
                                                'name' => $itemName,
                                                'status' => $itemData['Status'] ?? 'U'
                                            ];
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            
            // Log summary of all item codes
            Log::info("API Response Summary", [
                'location_code' => $locationCode,
                'total_items' => count($allItemCodes),
                'item_codes' => $allItemCodes
            ]);
            
            if (!empty($productsWithW)) {
                Log::info("Products with 'W' detected in API response", [
                    'location_code' => $locationCode,
                    'count' => count($productsWithW),
                    'products' => $productsWithW
                ]);
            } else {
                Log::warning("No products with 'W' found in API response", [
                    'location_code' => $locationCode,
                    'total_items_received' => count($allItemCodes),
                    'sample_codes' => array_slice($allItemCodes, 0, 10) // Show first 10 codes as sample
                ]);
            }

            $location = $this->syncLocation($locationCode);
            
            $stats = [
                'menu_sets' => 0,
                'categories' => 0,
                'menu_items' => 0,
                'products_detected' => 0,
                'products_saved' => 0,
                'products_not_accepted' => 0
            ];

            DB::beginTransaction();

            foreach ($menuData['OrderMenus'] ?? [] as $orderMenu) {
                if (!empty($orderMenu['MenuSets'])) {
                    foreach ($orderMenu['MenuSets'] as $menuSetData) {
                        $menuSet = $this->syncMenuSet($menuSetData, $location->id);
                        $stats['menu_sets']++;
                        
                        if (!empty($menuSetData['MenuCatgs'])) {
                            foreach ($menuSetData['MenuCatgs'] as $categoryData) {
                                $category = $this->syncCategory($menuSet, $categoryData);
                                $stats['categories']++;
                                
                                if (!empty($categoryData['MenuItems'])) {
                                    foreach ($categoryData['MenuItems'] as $itemData) {
                                        $stats['products_detected']++;
                                        
                                        try {
                                            $this->syncMenuItem($category, $itemData);
                                            $stats['menu_items']++;
                                            
                                            // Check if product was saved with active status
                                            $itemStatus = $itemData['Status'] ?? 'U';
                                            if ($itemStatus === 'A') {
                                                $stats['products_saved']++;
                                            } else {
                                                $stats['products_not_accepted']++;
                                            }
                                        } catch (\Exception $e) {
                                            $stats['products_not_accepted']++;
                                            Log::error("Failed to sync menu item", [
                                                'item_code' => $itemData['ItemCode'] ?? 'UNKNOWN',
                                                'error' => $e->getMessage()
                                            ]);
                                            // Continue processing other items
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            $location->with_menu = $stats['menu_sets'] > 0 ? 1 : 0;
            $location->save();

            DB::commit();
            
            // Log summary
            Log::info("Menu sync completed", [
                'location_code' => $locationCode,
                'stats' => $stats
            ]);

            return $stats;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    protected function syncLocation(string $locCode): Location
    {
        return Location::firstOrCreate(
            ['loc_code' => $locCode],
            [
                'name' => "Location {$locCode}",
                'address' => '-',
                'city' => '-',
                'postal_code' => '-',
                'country_code' => 'MYS',
                'is_active' => 1,
                'status_flag' => 1,
            ]
        );
    }

    protected function syncMenuSet(array $menuSetData, int $locationId): MenuSet
    {
        $menuSet = MenuSet::firstOrNew([
            'location_id' => $locationId, 
            'name' => $menuSetData['Title']
        ]);
        
        $menuSet->fill([
            'location_id' => $locationId, 
            'description' => $menuSetData['Description'] ?? '',
            'status' => $menuSetData['Status'] ?? 'A',
            'menu_type' => $menuSetData['MenuTypes'][0] ?? 'D',
            'sequence_no' => $this->determineMenuSetSequence($menuSet, $menuSetData['SeqNo'] ?? null)
        ])->save();
        
        $this->syncServiceHours($menuSet, $menuSetData['ServHours'] ?? []);
        
        return $menuSet;
    }

    protected function determineMenuSetSequence(MenuSet $menuSet, ?int $apiSequence): int
    {
        if (!$menuSet->exists || $menuSet->sequence_no === null) {
            return (MenuSet::max('sequence_no') ?? 0) + 1;
        }

        if ($apiSequence !== $menuSet->sequence_no) {
            $exists = MenuSet::where('sequence_no', $apiSequence)
                ->where('id', '!=', $menuSet->id)
                ->exists();
                
            return $exists ? (MenuSet::max('sequence_no') ?? 0) + 1 : $apiSequence;
        }

        return $menuSet->sequence_no;
    }

    protected function syncServiceHours(MenuSet $menuSet, array $serviceHoursData): void
    {
        foreach ($serviceHoursData as $day => $serviceData) {
            $serviceHour = ServiceHour::updateOrCreate(
                ['menu_set_id' => $menuSet->id, 'day_of_week' => $day],
                ['period_type' => $serviceData['PeriodType']]
            );
            
            ServicePeriod::where('service_hours_id', $serviceHour->id)->delete();
            
            foreach ($serviceData['Periods'] ?? [] as $period) {
                ServicePeriod::create([
                    'service_hours_id' => $serviceHour->id,
                    'start_time' => $period['StartTime'],
                    'end_time' => $period['EndTime']
                ]);
            }
        }
    }

    protected function syncCategory(MenuSet $menuSet, array $categoryData): MenuCategory
    {
        return MenuCategory::updateOrCreate(
            ['menu_set_id' => $menuSet->id, 'code' => $categoryData['Code']],
            [
                'title' => $categoryData['Title'],
                'status' => $categoryData['Status'] ?? 'A',
                'sequence_number' => $categoryData['SeqNo'] ?? 0
            ]
        );
    }

    protected function syncMenuItem(MenuCategory $category, array $itemData): MenuItem
    {
        $productItem = $this->syncProductItem($itemData);
        
        $menuItem = MenuItem::firstOrNew([
            'menu_set_id' => $category->menu_set_id,
            'product_item_id' => $productItem->id
        ]);
        
        $menuItem->fill([
            'status' => $itemData['Status'],
            'base_price' => $itemData['BasePrice'],
            'thumbnail' => $itemData['Thumbnail'] ?? null,
            'sequence_number' => $itemData['SeqNo'] ?? 0
        ])->save();
        
        $this->syncModifiers($menuItem, $itemData['ModifierGrps'] ?? []);
        
        return $menuItem;
    }

    protected function syncProductItem(array $itemData): ProductItem
    {
        $itemCode = $itemData['ItemCode'] ?? 'UNKNOWN';
        $itemTitle = $itemData['Title'] ?? 'Untitled';
        $itemStatus = $itemData['Status'] ?? 'U';
        
        // Log product detected
        Log::info("Product detected", [
            'item_code' => $itemCode,
            'name' => $itemTitle,
            'status' => $itemStatus,
            'description' => $itemData['Description'] ?? ''
        ]);
        
        $productItem = ProductItem::firstOrNew(['code' => $itemCode]);
        $isNew = !$productItem->exists;
        
        $productItem->fill([
            'name' => $itemTitle,
            'description' => $itemData['Description'] ?? '',
            'status' => $itemStatus
        ]);
        
        try {
            $productItem->save();
            
            // Log product saved
            if ($itemStatus === 'A') {
                Log::info("Product saved (Active)", [
                    'item_code' => $itemCode,
                    'name' => $itemTitle,
                    'status' => $itemStatus,
                    'action' => $isNew ? 'created' : 'updated',
                    'product_id' => $productItem->id
                ]);
            } else {
                Log::warning("Product saved but not accepted (Inactive status)", [
                    'item_code' => $itemCode,
                    'name' => $itemTitle,
                    'status' => $itemStatus,
                    'action' => $isNew ? 'created' : 'updated',
                    'product_id' => $productItem->id,
                    'reason' => "Status is '{$itemStatus}' (not 'A')"
                ]);
            }
            
        } catch (\Exception $e) {
            // Log product not accepted due to error
            Log::error("Product not accepted (Save failed)", [
                'item_code' => $itemCode,
                'name' => $itemTitle,
                'status' => $itemStatus,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
        
        if (!empty($itemData['Thumbnail'])) {
            ProductItemImage::updateOrCreate(
                ['product_item_id' => $productItem->id],
                ['image_url' => $itemData['Thumbnail']]
            );
        }
        
        return $productItem;
    }

    protected function syncModifiers(MenuItem $menuItem, array $modifierGroupsData): void
    {
        ModifierGroup::where('menu_item_id', $menuItem->id)->delete();
        
        foreach ($modifierGroupsData as $groupData) {
            $modifierGroup = ModifierGroup::create([
                'menu_item_id' => $menuItem->id,
                'code' => $groupData['Code'],
                'title' => $groupData['Title'],
                'name' => $groupData['Title'],
                'status' => $groupData['Status'] ?? 'A',
                'min_selection' => $groupData['MinSelect'] ?? 0,
                'max_selection' => $groupData['MaxSelect'] ?? 0,
                'sequence_number' => $groupData['SeqNo'] ?? 0
            ]);
            
            foreach ($groupData['Modifiers'] ?? [] as $modifierData) {
                $this->syncModifier($modifierGroup, $modifierData);
            }
        }
    }

    protected function syncModifier(ModifierGroup $modifierGroup, array $modifierData): Modifier
    {
        $modifier = Modifier::create([
            'modifier_group_id' => $modifierGroup->id,
            'code' => $modifierData['ItemCode'],
            'title' => $modifierData['Title'],
            'name' => $modifierData['Title'],
            'status' => $modifierData['Status'] ?? 'A',
            'price_adjustment' => $modifierData['Price'] ?? 0,
            'min_selection' => $modifierData['MinSelect'] ?? 0,
            'max_selection' => $modifierData['MaxSelect'] ?? 0,
            'thumbnail' => $modifierData['Thumbnail'] ?? '',
            'sequence_number' => $modifierData['SeqNo'] ?? 0
        ]);
        
        foreach ($modifierData['SubModifierGrps'] ?? [] as $subGroupData) {
            $this->syncSubModifierGroup($modifier, $subGroupData);
        }
        
        return $modifier;
    }

    protected function syncSubModifierGroup(Modifier $modifier, array $subGroupData): SubModifierGroup
    {
        $subGroup = SubModifierGroup::create([
            'modifier_group_id' => $modifier->modifier_group_id,
            'code' => $subGroupData['Code'],
            'name' => $subGroupData['Title'],
            'status' => $subGroupData['Status'] ?? 'A',
            'min_selection' => $subGroupData['MinSelect'] ?? 0,
            'max_selection' => $subGroupData['MaxSelect'] ?? 0,
            'sequence_number' => $subGroupData['SeqNo'] ?? 0
        ]);
        
        foreach ($subGroupData['SubModifiers'] ?? [] as $subModifierData) {
            $this->syncSubModifier($subGroup, $subModifierData);
        }
        
        return $subGroup;
    }

    protected function syncSubModifier(SubModifierGroup $subGroup, array $subModifierData): SubModifier
    {
        return SubModifier::create([
            'submodifier_group_id' => $subGroup->id,
            'code' => $subModifierData['ItemCode'],
            'name' => $subModifierData['Title'],
            'price_adjustment' => $subModifierData['Price'] ?? 0,
            'status' => $subModifierData['Status'] ?? 'A',
            'min_selection' => $subModifierData['MinSelect'] ?? 0,
            'max_selection' => $subModifierData['MaxSelect'] ?? 0,
            'thumbnail' => $subModifierData['Thumbnail'] ?? '',
            'sequence_number' => $subModifierData['SeqNo'] ?? 0
        ]);
    }

    public function resetMenuData(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        
        SubModifier::query()->delete();
        SubModifierGroup::query()->delete();
        Modifier::query()->delete();
        ModifierGroup::query()->delete();
        ServicePeriod::query()->delete();
        ServiceHour::query()->delete();
        MenuItem::query()->delete();
        MenuCategory::query()->delete();
        MenuSet::query()->delete();
        ProductItemImage::query()->delete();
        ProductItem::query()->delete();
        
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
}