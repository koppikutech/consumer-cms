<?php

namespace App\Console\Commands;

use App\Models\Location;
use App\Services\ZeoniqService;
use Illuminate\Console\Command;
use Exception;

class SyncZeoniqLocations extends Command
{
    protected $signature = 'zeoniq:sync-locations';
    protected $description = 'Sync locations from Zeoniq API';

    public function handle(ZeoniqService $zeoniqService)
    {
        try {
            $this->info('Starting location sync...');

            $locations = $zeoniqService->getLocations();

            if (empty($locations['Result'])) {
                $this->warn('No locations found in Zeoniq');
                return;
            }

            $updateCount = 0;
            $insertCount = 0;

            //update all location status_flag to 0 and is_active to 0
            Location::where('status_flag', 1)->where('is_active', 1)->update(['status_flag' => 0, 'is_active' => 0]);

            foreach ($locations['Result'] as $zeoniqLocation) {
                try {
                    $location = Location::where('loc_code', $zeoniqLocation['LocCode'])->first();
                    
                    $locationData = [
                        'name' => $zeoniqLocation['LocDesc'],
                        'address' => $zeoniqLocation['Address1'],
                        'address2' => $zeoniqLocation['Address2'] ?? null,
                        'address3' => $zeoniqLocation['Address3'] ?? null,
                        'city' => $zeoniqLocation['AddCity'],
                        'postal_code' => $zeoniqLocation['AddPostal'],
                        'country_code' => $zeoniqLocation['CountryCode'] ?? 'MYS',
                        'state_code' => $zeoniqLocation['StateCode'],
                        'region_code' => $zeoniqLocation['RegionCode'],
                        'area_code' => $zeoniqLocation['AreaCode'],
                        'loc_group_code' => $zeoniqLocation['LocGrpCode'],
                        'loc_size' => $zeoniqLocation['LocSize'],
                        'loc_rental' => $zeoniqLocation['LocRental'],
                        'loc_catg_code' => $zeoniqLocation['LocCatgCode'],
                        'loc_catg2_code' => $zeoniqLocation['LocCatg2Code'],
                        'loc_catg3_code' => $zeoniqLocation['LocCatg3Code'],
                        'email' => $zeoniqLocation['Email'],
                        'phone' => $zeoniqLocation['PhoneNo'],
                        'mobile' => $zeoniqLocation['MobileNo'],
                        'status_flag' => $zeoniqLocation['StatusFlag'],
                        'is_active' => $zeoniqLocation['StatusFlag'] === 1,
                        'latitude' => (string)$zeoniqLocation['Latitude'],
                        'longitude' => (string)$zeoniqLocation['Longitude'],
                        'pos_spt_code' => $zeoniqLocation['POSSPTCode'],
                        'pos_spt_tag' => $zeoniqLocation['POSSPTTag'],
                        'tax_cond_code' => $zeoniqLocation['TaxCondCode'],
                        'session_method' => $zeoniqLocation['SessionMethod'],
                        'stock_mode_flag' => $zeoniqLocation['StockModeFlag'],
                        'stock_control_flag' => $zeoniqLocation['StockControlFlag'],
                        'stock_start_date' => $zeoniqLocation['StockStartDate'],
                        'interface_data1' => $zeoniqLocation['InterfaceData1'],
                        'interface_data2' => $zeoniqLocation['InterfaceData2'],
                        'biz_hours' => $zeoniqLocation['BizHours'],
                        'timezone' => $zeoniqLocation['TimeZone'],
                        'suspend_online_flag' => $zeoniqLocation['SuspendOnlineFlag'],
                        'blk_order_type_list' => $zeoniqLocation['BlkOrderTypeList'],
                        'hide_go_flag' => $zeoniqLocation['HideGoFlag'],
                        'row_version' => $zeoniqLocation['RowVersion']
                    ];

                    if ($location) {
                        // Check if any data has changed
                        $hasChanges = false;
                        foreach ($locationData as $key => $value) {
                            if ($location->{$key} != $value) {
                                $hasChanges = true;
                                break;
                            }
                        }

                        if ($hasChanges) {
                            $location->update($locationData);
                            $updateCount++;
                            $this->info("Updated existing location: {$zeoniqLocation['LocCode']} ({$zeoniqLocation['LocDesc']})");
                        } else {
                            $this->info("No changes for location: {$zeoniqLocation['LocCode']} ({$zeoniqLocation['LocDesc']})");
                        }
                    } else {
                        Location::create(array_merge(
                            ['loc_code' => $zeoniqLocation['LocCode']], 
                            $locationData
                        ));
                        $insertCount++;
                        $this->info("Created new location: {$zeoniqLocation['LocCode']} ({$zeoniqLocation['LocDesc']})");
                    }

                } catch (Exception $e) {
                    $this->error("Failed to sync location {$zeoniqLocation['LocCode']}: " . $e->getMessage());
                    \Log::error('Location Sync Error', [
                        'location' => $zeoniqLocation,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $this->info("\nSync Summary:");
            $this->info("- New locations created: {$insertCount}");
            $this->info("- Existing locations updated: {$updateCount}");
            $this->info("- Total locations processed: " . ($insertCount + $updateCount));

        } catch (Exception $e) {
            $this->error('Failed to sync locations: ' . $e->getMessage());
            \Log::error('Location Sync Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
} 